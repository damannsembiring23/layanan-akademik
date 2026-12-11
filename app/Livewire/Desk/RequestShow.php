<?php

namespace App\Livewire\Desk;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\ServiceRequest;
use App\Services\PaymentService;
use App\Services\RequestService;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** BAAK memproses satu permohonan: ambil, teruskan ke kaprodi, selesaikan (terbitkan surat), tolak, catat bayar. */
class RequestShow extends Component
{
    use HandlesBusinessRules;

    public ServiceRequest $request;

    public string $note = '';

    public string $payMethod = 'cash';

    public string $payReference = '';

    public function mount(ServiceRequest $serviceRequest): void
    {
        abort_unless(auth()->user()->can('service.process'), 403);
        $this->request = $serviceRequest;
    }

    public function take(RequestService $service): void
    {
        $this->attempt(fn () => $service->take($this->request->fresh(), auth()->user()), 'Permohonan Anda proses.');
    }

    public function forward(RequestService $service): void
    {
        $this->attempt(fn () => $service->forward($this->request->fresh(), auth()->user(), $this->note ?: null), 'Diteruskan ke kaprodi.');
        $this->note = '';
    }

    public function complete(RequestService $service): void
    {
        $done = $this->attempt(fn () => $service->complete($this->request->fresh(), auth()->user(), $this->note ?: null), 'Permohonan selesai. Mahasiswa bisa mengunduh suratnya.');
        if ($done) {
            $this->note = '';
        }
    }

    public function reject(RequestService $service): void
    {
        $this->validate(['note' => ['required', 'string', 'max:500']], ['note.required' => 'Tulis alasan penolakan di kolom catatan.']);
        $this->attempt(fn () => $service->reject($this->request->fresh(), auth()->user(), $this->note), 'Permohonan ditolak.');
        $this->note = '';
    }

    public function pay(PaymentService $payments): void
    {
        $this->authorizePermission('service.payments');
        $this->validate([
            'payMethod' => ['required', Rule::in(['cash', 'transfer'])],
            'payReference' => [Rule::requiredIf($this->payMethod === 'transfer'), 'nullable', 'string', 'max:100'],
        ], ['payReference.required' => 'Isi nomor referensi dari bukti transfer.']);

        if ($this->attempt(fn () => $payments->pay($this->request->fresh(), PaymentMethod::from($this->payMethod), $this->payReference ?: null, auth()->id()), 'Pembayaran dicatat.')) {
            $this->dispatch('print-receipt', url: route('print.receipt', ['serviceRequest' => $this->request, 'auto' => 1]));
        }
    }

    public function render()
    {
        $r = $this->request->fresh(['type', 'student.studyProgram', 'logs.user', 'handler', 'approver']);

        return view('livewire.desk.request-show', ['r' => $r])->layout('components.layouts.app')->title($r->request_number);
    }
}
