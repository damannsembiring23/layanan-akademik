<?php

namespace App\Livewire\Desk;

use App\Enums\RequestStatus;
use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\ServiceRequest;
use App\Services\RequestService;
use Livewire\Component;

/** Kaprodi menyetujui atau menolak permohonan (cuti, pindah prodi, dll.) mahasiswa prodinya. */
class Approvals extends Component
{
    use HandlesBusinessRules;

    public ?int $viewingId = null;

    public string $note = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('service.approve'), 403);
    }

    private function find(int $id): ServiceRequest
    {
        return ServiceRequest::whereHas('student', fn ($q) => $q->where('study_program_id', auth()->user()->study_program_id))->findOrFail($id);
    }

    public function approve(int $id, RequestService $service): void
    {
        if ($this->attempt(fn () => $service->approve($this->find($id), auth()->user(), $this->note ?: null), 'Disetujui. BAAK akan menerbitkan suratnya.')) {
            $this->reset('viewingId', 'note');
        }
    }

    public function reject(int $id, RequestService $service): void
    {
        $this->validate(['note' => ['required', 'string', 'max:500']], ['note.required' => 'Tulis alasan penolakan.']);
        if ($this->attempt(fn () => $service->reject($this->find($id), auth()->user(), $this->note), 'Permohonan ditolak.')) {
            $this->reset('viewingId', 'note');
        }
    }

    public function render()
    {
        $user = auth()->user();
        $scope = fn ($q) => $q->whereHas('student', fn ($s) => $s->where('study_program_id', $user->study_program_id));

        return view('livewire.desk.approvals', [
            'waiting' => ServiceRequest::with(['type', 'student.studyProgram', 'logs.user'])->tap($scope)->where('status', RequestStatus::AwaitingApproval->value)->orderBy('due_on')->get(),
            'history' => ServiceRequest::with(['type', 'student'])->tap($scope)->where('approved_by', $user->id)->latest('approved_at')->take(10)->get(),
            'viewing' => $this->viewingId ? ServiceRequest::with(['type', 'student.studyProgram', 'logs.user'])->find($this->viewingId) : null,
            'program' => $user->studyProgram,
        ])->layout('components.layouts.app')->title('Persetujuan kaprodi');
    }
}
