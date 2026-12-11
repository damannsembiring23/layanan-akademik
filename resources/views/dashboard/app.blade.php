@isset($app['mine'])
    <div class="card">
        <div class="flex items-baseline justify-between border-b border-slate-200 px-5 py-3">
            <span class="font-semibold">Permohonan terakhir</span>
            <a href="{{ route('student.catalog') }}" wire:navigate class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Ajukan layanan</a>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($app['mine'] as $r)
                <li><a href="{{ route('student.request', $r) }}" wire:navigate class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span><span class="font-medium">{{ $r->type->name }}</span> <span class="text-sm text-slate-500">· {{ $r->request_number }}</span></span><x-status-badge :status="$r->status" /></a></li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada permohonan. Surat aktif kuliah, legalisir, cuti, dan lainnya bisa diajukan dari sini.</li>
            @endforelse
        </ul>
    </div>
@endisset
@isset($app['stats'])
    @php $s = $app['stats']; @endphp
    @push('dashboard-stats')
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat icon="inbox" label="Permohonan berjalan" :value="$s['open']" />
        <x-stat icon="clock" label="Lewat tenggat" :value="$s['overdue']" />
        <x-stat icon="check" label="Selesai bulan ini" :value="$s['completed_month']" />
    </div>
    @endpush
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Permohonan 30 hari terakhir per layanan</div>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($s['by_type'] as $row)
                @php $max = $s['by_type']->max('n'); @endphp
                <li class="flex items-center gap-4 px-5 py-2.5">
                    <span class="w-64 shrink-0 truncate">{{ $row->name }}</span>
                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full bg-indigo-600" style="width: {{ round($row->n / $max * 100) }}%"></span></span>
                    <span class="w-8 text-right tabular-nums">{{ $row->n }}</span>
                </li>
            @empty
                <li class="px-5 py-6 text-slate-500">Belum ada permohonan.</li>
            @endforelse
        </ul>
    </div>
@endisset
