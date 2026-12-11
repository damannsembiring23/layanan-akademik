@use('App\Support\Format')
@use('App\Enums\RequestStatus')
<div>
    <x-page-header :title="$r->type->name" :subtitle="$r->request_number.' · diajukan '.$r->created_at->format('d/m/Y H:i')">
        <x-slot:actions>
            <a href="{{ route('student.requests') }}" wire:navigate class="btn-secondary">Kembali</a>
            @if ($r->status === RequestStatus::Completed && $r->letter_number)
                <a href="{{ route('print.letter', $r) }}" target="_blank" class="btn-primary"><x-icon name="file-text" class="h-4 w-4" /> Unduh surat</a>
            @endif
            @if ($r->paid_at)
                <a href="{{ route('print.receipt', $r) }}" target="_blank" class="btn-secondary">Bukti bayar</a>
            @endif
            @if (in_array($r->status, [RequestStatus::AwaitingPayment, RequestStatus::Submitted], true) && ! $r->paid_amount)
                <button type="button" wire:click="cancel" wire:confirm="Batalkan permohonan ini?" class="btn-secondary text-rose-600">Batalkan</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">
            @include('livewire.partials.request-detail')
        </div>
        <div class="lg:col-span-2">
            @if ($r->status === RequestStatus::AwaitingPayment)
                <div class="card">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <div class="text-sm text-slate-500">Biaya layanan</div>
                        <div class="mt-1 text-3xl font-bold tabular-nums">{{ Format::rupiah($r->amountDue()) }}</div>
                        <div class="mt-1 text-sm text-slate-500">Permohonan diproses setelah pembayaran diterima.</div>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 border-b border-slate-200 bg-slate-50 p-2" role="radiogroup" aria-label="Cara bayar">
                        @foreach (['qris' => ['QRIS', 'qr'], 'transfer' => ['Transfer bank', 'building']] as $value => [$label, $icon])
                            <button type="button" wire:click="$set('method', '{{ $value }}')" role="radio" aria-checked="{{ $method === $value ? 'true' : 'false' }}"
                                    class="flex items-center justify-center gap-2 rounded-lg px-2 py-2.5 text-sm font-medium {{ $method === $value ? 'bg-white text-indigo-800 shadow-sm ring-1 ring-indigo-600' : 'text-slate-600 hover:bg-white' }}">
                                <x-icon :name="$icon" class="h-5 w-5" /> {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <div class="card-body space-y-4">
                        @if ($method === 'qris')
                            @include('livewire.partials.qris-panel', ['outstanding' => $r->amountDue()])
                        @else
                            @include('livewire.partials.bank-card', ['amount' => $r->amountDue()])
                            <p class="text-sm text-slate-600">Tulis <strong>{{ $r->request_number }}</strong> di berita transfer, lalu tunjukkan bukti transfer di loket BAAK.</p>
                        @endif
                    </div>
                </div>
            @elseif ($r->status === RequestStatus::Completed)
                <div class="card card-body text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="check" class="h-6 w-6" /></span>
                    <div class="mt-3 font-semibold">Permohonan selesai</div>
                    @if ($r->letter_number)
                        <p class="mt-1 text-sm text-slate-500">Surat dapat diunduh dan diverifikasi siapa saja dengan kode <span class="font-mono font-semibold">{{ $r->verification_code }}</span>.</p>
                        <a href="{{ route('print.letter', $r) }}" target="_blank" class="btn-primary mt-4 justify-center">Unduh surat (PDF)</a>
                    @else
                        <p class="mt-1 text-sm text-slate-500">Ambil dokumen di loket BAAK dengan menunjukkan nomor permohonan.</p>
                    @endif
                </div>
            @elseif ($r->status->isOpen())
                <div class="card card-body text-sm text-slate-600">
                    <div class="font-semibold text-slate-900">Sedang diproses</div>
                    <p class="mt-1">Anda tidak perlu datang ke kampus. Status berubah otomatis di halaman ini{{ $r->due_on ? ', perkiraan selesai '.Format::longDate($r->due_on) : '' }}.</p>
                </div>
            @endif
        </div>
    </div>
</div>
