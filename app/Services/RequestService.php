<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\Student;
use App\Models\User;
use App\Support\NumberGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alur permohonan layanan:
 * diajukan (bayar dulu bila berbayar) → diproses BAAK → [persetujuan kaprodi] → selesai (surat bernomor + kode verifikasi) / ditolak.
 */
class RequestService
{
    public function create(Student $student, ServiceType $type, array $data, ?UploadedFile $attachment = null): ServiceRequest
    {
        if (! $type->is_active) {
            throw new BusinessRuleException('Layanan ini sedang tidak dibuka.');
        }
        if (! in_array($student->status, $type->allowed_statuses, true)) {
            throw new BusinessRuleException($type->name.' hanya untuk mahasiswa berstatus '.collect($type->allowed_statuses)->map(fn ($s) => Student::STATUSES[$s])->implode(' / ').'. Status Anda: '.$student->status_label.'.');
        }
        $open = ServiceRequest::where('student_id', $student->id)->where('service_type_id', $type->id)
            ->whereIn('status', array_map(fn ($s) => $s->value, array_filter(RequestStatus::cases(), fn ($s) => $s->isOpen())))->first();
        if ($open) {
            throw new BusinessRuleException('Anda masih punya permohonan '.$type->name.' yang sedang berjalan ('.$open->request_number.').');
        }

        return DB::transaction(function () use ($student, $type, $data, $attachment) {
            $fee = $type->feeFor($data);
            $request = ServiceRequest::create([
                'request_number' => NumberGenerator::yearly('LYN', (int) now()->format('Y')),
                'student_id' => $student->id,
                'service_type_id' => $type->id,
                'data' => $data,
                'status' => $fee > 0 ? RequestStatus::AwaitingPayment : RequestStatus::Submitted,
                'fee' => $fee,
            ]);

            if ($attachment) {
                $request->update([
                    'attachment_path' => $attachment->store('lampiran/'.$request->id, 'local'),
                    'attachment_name' => $attachment->getClientOriginalName(),
                ]);
            }

            if ($fee > 0) {
                $this->log($request, $student->user_id, 'Permohonan dibuat. Silakan bayar biaya layanan.');
            } else {
                $this->markSubmitted($request, $student->user_id, 'Permohonan diajukan.');
            }

            return $request;
        });
    }

    /** Masuk antrean BAAK; tenggat dihitung dari hari kerja. */
    public function markSubmitted(ServiceRequest $request, ?int $userId, string $note): void
    {
        $request->loadMissing('type');
        $request->update([
            'status' => RequestStatus::Submitted,
            'submitted_at' => now(),
            'due_on' => today()->addWeekdays($request->type->sla_days),
        ]);
        $this->log($request, $userId, $note);
    }

    public function take(ServiceRequest $request, User $staff): ServiceRequest
    {
        $this->expect($request, [RequestStatus::Submitted]);
        $request->update(['status' => RequestStatus::InProcess, 'handled_by' => $staff->id]);
        $this->log($request, $staff->id, 'Diproses oleh '.$staff->name.'.');

        return $request;
    }

    public function forward(ServiceRequest $request, User $staff, ?string $note = null): ServiceRequest
    {
        $this->expect($request, [RequestStatus::InProcess]);
        if (! $request->type->requires_head_approval) {
            throw new BusinessRuleException('Layanan ini tidak memerlukan persetujuan kaprodi.');
        }
        $request->update(['status' => RequestStatus::AwaitingApproval]);
        $this->log($request, $staff->id, $note ?: 'Diteruskan ke kaprodi untuk persetujuan.');

        return $request;
    }

    public function approve(ServiceRequest $request, User $head, ?string $note = null): ServiceRequest
    {
        $this->expect($request, [RequestStatus::AwaitingApproval]);
        $this->ensureHead($request, $head);
        $request->update(['status' => RequestStatus::InProcess, 'approved_by' => $head->id, 'approved_at' => now()]);
        $this->log($request, $head->id, 'Disetujui kaprodi.'.($note ? ' '.$note : ''));

        return $request;
    }

    public function reject(ServiceRequest $request, User $user, string $reason): ServiceRequest
    {
        $this->expect($request, [RequestStatus::Submitted, RequestStatus::InProcess, RequestStatus::AwaitingApproval]);
        if ($request->status === RequestStatus::AwaitingApproval) {
            $this->ensureHead($request, $user);
        } elseif (! $user->can('service.process')) {
            throw new BusinessRuleException('Anda tidak berwenang menolak permohonan ini.');
        }
        if (blank($reason)) {
            throw new BusinessRuleException('Tulis alasan penolakan.');
        }

        $request->update(['status' => RequestStatus::Rejected, 'rejection_reason' => $reason, 'completed_at' => now()]);
        $this->log($request, $user->id, 'Ditolak: '.$reason.($request->paid_amount > 0 ? ' Biaya layanan dikembalikan melalui bagian keuangan.' : ''));

        return $request;
    }

    public function complete(ServiceRequest $request, User $staff, ?string $note = null): ServiceRequest
    {
        $this->expect($request, [RequestStatus::InProcess]);
        if ($request->type->requires_head_approval && ! $request->approved_at) {
            throw new BusinessRuleException('Permohonan ini perlu disetujui kaprodi sebelum diselesaikan.');
        }

        return DB::transaction(function () use ($request, $staff, $note) {
            $year = (int) now()->format('Y');
            $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][now()->month - 1];
            $request->update([
                'status' => RequestStatus::Completed,
                'completed_at' => now(),
                'letter_number' => $request->type->produces_letter
                    ? sprintf('%03d/BAAK/%s/%s/%d', NumberGenerator::next('letter', (string) $year), $request->type->code, $roman, $year)
                    : null,
                'verification_code' => $request->type->produces_letter ? $this->uniqueCode() : null,
            ]);

            // Efek ke data mahasiswa.
            if ($request->type->code === 'CUTI') {
                $request->student->update(['status' => 'leave']);
            }

            $this->log($request, $staff->id, $note ?: ($request->type->produces_letter ? 'Selesai. Surat bisa diunduh.' : 'Selesai.'));

            return $request;
        });
    }

    public function cancel(ServiceRequest $request, User $student): ServiceRequest
    {
        if ($request->student->user_id !== $student->id) {
            throw new BusinessRuleException('Ini bukan permohonan Anda.');
        }
        $this->expect($request, [RequestStatus::AwaitingPayment, RequestStatus::Submitted]);
        if ($request->paid_amount > 0) {
            throw new BusinessRuleException('Permohonan yang sudah dibayar tidak bisa dibatalkan sendiri. Hubungi BAAK.');
        }

        foreach ($request->qrisPayments()->where('status', 'pending')->get() as $qris) {
            app(\App\Services\Payments\QrisPaymentService::class)->cancel($qris);
        }
        $request->update(['status' => RequestStatus::Cancelled, 'completed_at' => now()]);
        $this->log($request, $student->id, 'Dibatalkan oleh mahasiswa.');

        return $request;
    }

    private function ensureHead(ServiceRequest $request, User $user): void
    {
        $request->loadMissing('student');
        $isHead = $user->can('service.approve') && $user->study_program_id === $request->student->study_program_id;
        if (! $isHead) {
            throw new BusinessRuleException('Hanya kaprodi '.$request->student->studyProgram->name.' yang bisa menyetujui atau menolak di tahap ini.');
        }
    }

    /** @param list<RequestStatus> $allowed */
    private function expect(ServiceRequest $request, array $allowed): void
    {
        $request->loadMissing('type', 'student.studyProgram');
        if (! in_array($request->status, $allowed, true)) {
            throw new BusinessRuleException('Aksi ini tidak bisa dilakukan pada permohonan berstatus "'.$request->status->label().'".');
        }
    }

    private function log(ServiceRequest $request, ?int $userId, string $note): void
    {
        $request->logs()->create(['user_id' => $userId, 'status' => $request->status, 'note' => $note, 'created_at' => now()]);
    }

    private function uniqueCode(): string
    {
        do {
            $code = Str::upper(Str::random(10));
        } while (ServiceRequest::where('verification_code', $code)->exists());

        return $code;
    }
}
