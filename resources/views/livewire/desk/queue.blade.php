<div>
    <x-page-header title="Antrean permohonan" subtitle="Urut dari tenggat paling dekat. Tenggat dihitung dalam hari kerja sejak permohonan masuk." />
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($statuses as $s)
            <button type="button" wire:click="$set('status', '{{ $s->value }}')" class="rounded-full border px-3 py-1.5 text-sm font-medium {{ $status === $s->value ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                {{ $s->label() }} <span class="tabular-nums opacity-80">{{ $counts[$s->value] ?? 0 }}</span>
            </button>
        @endforeach
        <button type="button" wire:click="$set('status', '')" class="rounded-full border px-3 py-1.5 text-sm font-medium {{ $status === '' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">Semua</button>
    </div>
    <div class="card">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 p-4">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nomor permohonan, nama, NIM…" class="input max-w-xs">
            <select wire:model.live="typeId" class="input w-auto" aria-label="Jenis layanan">
                <option value="">Semua layanan</option>
                @foreach ($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
            </select>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="overdue" class="rounded border-slate-300"> Hanya yang lewat tenggat</label>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Nomor</th><th>Layanan</th><th>Mahasiswa</th><th>Tenggat</th><th>Petugas</th><th>Status</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($requests as $r)
                    <tr wire:key="r-{{ $r->id }}">
                        <td><a href="{{ route('desk.request', $r) }}" wire:navigate class="font-mono text-xs text-indigo-700 hover:underline">{{ $r->request_number }}</a></td>
                        <td class="font-medium">{{ $r->type->name }}</td>
                        <td>{{ $r->student->name }}<div class="text-xs text-slate-500">{{ $r->student->nim }} · {{ $r->student->studyProgram->name }}</div></td>
                        <td class="{{ $r->isOverdue() ? 'font-semibold text-rose-600' : '' }}">{{ $r->due_on?->format('d/m/Y') ?? '—' }}</td>
                        <td class="text-sm">{{ $r->handler?->name ?? '—' }}</td>
                        <td><x-status-badge :status="$r->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-slate-500">Tidak ada permohonan pada pilihan ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $requests->links() }}</div>
    </div>
</div>
