<div>
    <x-page-header title="Persetujuan kaprodi" :subtitle="$program ? 'Mahasiswa '.$program->full_name : 'Akun ini belum dihubungkan ke program studi. Minta admin mengisinya di menu Pengguna.'" />
    <div class="card mb-6">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Menunggu persetujuan ({{ $waiting->count() }})</div>
        <ul class="divide-y divide-slate-100">
            @forelse ($waiting as $r)
                <li class="flex flex-wrap items-center gap-4 px-5 py-4" wire:key="w-{{ $r->id }}">
                    <div class="min-w-0 flex-1">
                        <div class="font-medium">{{ $r->type->name }} — {{ $r->student->name }}</div>
                        <div class="text-sm text-slate-500">{{ $r->request_number }} · {{ $r->student->nim }} · tenggat {{ $r->due_on?->format('d/m/Y') }}</div>
                    </div>
                    <button type="button" wire:click="$set('viewingId', {{ $r->id }})" class="btn-primary btn-sm">Periksa</button>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada permohonan yang menunggu persetujuan Anda.</li>
            @endforelse
        </ul>
    </div>
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Terakhir Anda setujui</div>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($history as $r)
                <li class="flex justify-between gap-3 px-5 py-2.5"><span>{{ $r->type->name }} — {{ $r->student->name }}</span><span class="text-slate-500">{{ $r->approved_at->format('d/m/Y') }}</span></li>
            @empty
                <li class="px-5 py-6 text-slate-500">Belum ada.</li>
            @endforelse
        </ul>
    </div>

    <x-modal :show="(bool) $viewing" :title="$viewing ? $viewing->type->name.' — '.$viewing->student->name : ''" close="$set('viewingId', null)" maxWidth="max-w-3xl">
        @if ($viewing)
            <div class="space-y-4">
                @include('livewire.partials.request-detail', ['r' => $viewing])
                <textarea wire:model="note" rows="2" class="input" placeholder="Catatan (wajib bila menolak)"></textarea>
                @error('note') <p class="error">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="reject({{ $viewing->id }})" class="btn-secondary text-rose-600">Tolak</button>
                    <button type="button" wire:click="approve({{ $viewing->id }})" class="btn-primary">Setujui</button>
                </div>
            </div>
        @endif
    </x-modal>
</div>
