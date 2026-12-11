@use('App\Support\Format')
@use('App\Enums\RequestStatus')
<div>
    <x-page-header :title="$r->type->name" :subtitle="$r->request_number.' · '.$r->student->name">
        <x-slot:actions>
            <a href="{{ route('desk.queue') }}" wire:navigate class="btn-secondary">Kembali</a>
            @if ($r->letter_number)<a href="{{ route('print.letter', $r) }}" target="_blank" class="btn-secondary"><x-icon name="file-text" class="h-4 w-4" /> Surat</a>@endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">@include('livewire.partials.request-detail')</div>

        <div class="space-y-6 lg:col-span-2">
            @if ($r->status === RequestStatus::AwaitingPayment)
                @can('service.payments')
                    <form wire:submit="pay" class="card card-body space-y-3">
                        <div class="font-semibold">Catat pembayaran di loket · {{ Format::rupiah($r->amountDue()) }}</div>
                        <select wire:model.live="payMethod" class="input"><option value="cash">Tunai</option><option value="transfer">Transfer (konfirmasi)</option></select>
                        @if ($payMethod === 'transfer')
                            <input wire:model="payReference" class="input" placeholder="No. referensi transfer">
                            @error('payReference') <p class="error">{{ $message }}</p> @enderror
                        @endif
                        <button type="submit" class="btn-primary w-full">Simpan pembayaran</button>
                        <p class="text-xs text-slate-500">Mahasiswa juga bisa membayar sendiri dengan QRIS dari portalnya.</p>
                    </form>
                @endcan
            @elseif ($r->status->isOpen())
                <div class="card card-body space-y-3">
                    <div class="font-semibold">Tindakan</div>
                    <textarea wire:model="note" rows="2" class="input" placeholder="Catatan (wajib bila menolak)"></textarea>
                    @error('note') <p class="error">{{ $message }}</p> @enderror

                    @if ($r->status === RequestStatus::Submitted)
                        <button type="button" wire:click="take" class="btn-primary w-full">Proses permohonan ini</button>
                    @elseif ($r->status === RequestStatus::InProcess)
                        @if ($r->type->requires_head_approval && ! $r->approved_at)
                            <button type="button" wire:click="forward" class="btn-primary w-full">Teruskan ke kaprodi {{ $r->student->studyProgram->name }}</button>
                        @else
                            <button type="button" wire:click="complete" wire:confirm="Selesaikan? {{ $r->type->produces_letter ? 'Nomor surat dan kode verifikasi terbit, dan tidak bisa dibatalkan.' : '' }}" class="btn-primary w-full">
                                {{ $r->type->produces_letter ? 'Terbitkan surat & selesaikan' : 'Tandai selesai' }}
                            </button>
                            @if ($r->approved_at)<p class="text-xs text-emerald-700">Disetujui {{ $r->approver?->name }} pada {{ $r->approved_at->format('d/m/Y H:i') }}.</p>@endif
                        @endif
                    @else
                        <p class="text-sm text-violet-700">Menunggu persetujuan kaprodi {{ $r->student->studyProgram->name }}.</p>
                    @endif

                    @if ($r->status !== RequestStatus::AwaitingApproval)
                        <button type="button" wire:click="reject" wire:confirm="Tolak permohonan ini?" class="btn-secondary w-full text-rose-600">Tolak</button>
                    @endif
                </div>
            @endif

            <div class="card card-body text-sm">
                <div class="font-semibold">Data mahasiswa</div>
                <dl class="mt-2 space-y-1.5">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd>{{ $r->student->status_label }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Angkatan</dt><dd>{{ $r->student->entry_year }} (semester {{ $r->student->currentSemester() }})</dd></div>
                    @if ($r->student->certificate_number)<div class="flex justify-between gap-3"><dt class="text-slate-500">No. ijazah</dt><dd>{{ $r->student->certificate_number }}</dd></div>@endif
                </dl>
            </div>
        </div>
    </div>
</div>
