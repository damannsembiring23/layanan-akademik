<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\StudyProgram;
use App\Support\CampusInfo;
use App\Support\Pdf;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Lampiran, surat PDF ber-QR, bukti bayar, dan verifikasi surat publik. */
class RequestDocumentController extends Controller
{
    public function attachment(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeView($request, $serviceRequest);
        abort_unless($serviceRequest->attachment_path && Storage::disk('local')->exists($serviceRequest->attachment_path), 404);

        return Storage::disk('local')->response($serviceRequest->attachment_path, $serviceRequest->attachment_name);
    }

    public function letter(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeView($request, $serviceRequest);
        abort_unless($serviceRequest->status === RequestStatus::Completed && $serviceRequest->letter_number, 404, 'Surat terbit setelah permohonan selesai.');
        $serviceRequest->load('type', 'student.studyProgram.faculty');
        $url = route('public.verify.show', $serviceRequest->verification_code);

        return Pdf::stream('pdf.letter', [
            'r' => $serviceRequest,
            's' => $serviceRequest->student,
            'campus' => CampusInfo::get(),
            'qr' => 'data:image/svg+xml;base64,'.base64_encode(QrCode::svg($url, 160)),
            'verifyUrl' => $url,
            'targetProgram' => isset($serviceRequest->data['target_program']) ? StudyProgram::find($serviceRequest->data['target_program']) : null,
        ], 'surat-'.$serviceRequest->request_number.'.pdf');
    }

    public function receipt(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorizeView($request, $serviceRequest);
        abort_unless($serviceRequest->paid_at, 404, 'Bukti bayar tersedia setelah dibayar.');
        $serviceRequest->load('type', 'student', 'payments');

        return view('print.receipt', [
            'campus' => CampusInfo::get(),
            'title' => 'BUKTI BAYAR LAYANAN AKADEMIK',
            'number' => $serviceRequest->request_number,
            'rows' => ['Tanggal' => $serviceRequest->paid_at->format('d/m/Y H:i'), 'NIM' => $serviceRequest->student->nim, 'Nama' => $serviceRequest->student->name],
            'items' => [[$serviceRequest->type->name.(isset($serviceRequest->data['copies']) ? ' ('.$serviceRequest->data['copies'].' lembar)' : ''), $serviceRequest->fee]],
            'total' => $serviceRequest->fee,
            'payments' => $serviceRequest->payments->map(fn ($p) => ['method' => $p->method->label(), 'amount' => $p->amount, 'reference' => $p->reference]),
            'footer' => 'Pantau proses permohonan di portal layanan.',
            'auto' => $request->boolean('auto'),
        ]);
    }

    /** Halaman publik: periksa keaslian surat dari kode/QR. */
    public function verify(Request $request, ?string $code = null)
    {
        $code = strtoupper(trim((string) ($code ?? $request->query('kode', ''))));
        $found = null;
        if ($code !== '') {
            $found = ServiceRequest::with(['type', 'student.studyProgram'])->where('verification_code', $code)->where('status', RequestStatus::Completed->value)->first() ?? false;
        }

        return view('public.verify', ['campus' => CampusInfo::get(), 'code' => $code, 'found' => $found]);
    }

    private function authorizeView(Request $request, ServiceRequest $r): void
    {
        $user = $request->user();
        $r->loadMissing('student');
        $own = $user->student?->id === $r->student_id;
        $head = $user->can('service.approve') && $user->study_program_id === $r->student->study_program_id;
        abort_unless($own || $head || $user->can('service.process'), 403);
    }
}
