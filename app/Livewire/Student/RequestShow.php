<?php

namespace App\Livewire\Student;

use App\Contracts\Payable;
use App\Enums\RequestStatus;
use App\Livewire\Concerns\ActsAsStudent;
use App\Livewire\Concerns\HandlesBusinessRules;
use App\Livewire\Concerns\ManagesQris;
use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Services\RequestService;
use Livewire\Component;

class RequestShow extends Component
{
    use ActsAsStudent, HandlesBusinessRules, ManagesQris;

    public ServiceRequest $request;

    public string $method = 'qris';

    public function mount(ServiceRequest $serviceRequest): void
    {
        abort_unless($serviceRequest->student_id === $this->student()->id, 403);
        $this->request = $serviceRequest;
        $this->resumePendingQris();
    }

    protected function qrisBill(): ?Payable
    {
        $r = $this->request->fresh();

        return $r->status === RequestStatus::AwaitingPayment ? $r : null;
    }

    protected function authorizeQris(): void
    {
        $this->student();
    }

    protected function qrisRecordedBy(): ?int
    {
        return null;
    }

    protected function afterQrisPaid(Payable $bill): void
    {
        $this->qrisId = null;
        $this->dispatch('print-receipt', url: route('print.receipt', ['serviceRequest' => $bill, 'auto' => 1]));
    }

    public function cancel(RequestService $service): void
    {
        $this->attempt(fn () => $service->cancel($this->request->fresh(), auth()->user()), 'Permohonan dibatalkan.');
    }

    public function render()
    {
        $r = $this->request->fresh(['type', 'student.studyProgram', 'logs.user']);

        return view('livewire.student.request-show', ['r' => $r, 'bank' => Setting::bank()] + $this->qrisViewData())
            ->layout('components.layouts.app')->title($r->request_number);
    }
}
