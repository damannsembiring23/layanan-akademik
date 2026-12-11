@use('App\Support\Format')
<div>
    <x-page-header title="Ajukan layanan" :subtitle="$student->name.' · '.$student->nim.' · status '.$student->status_label" />
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($types as $t)
            @php $allowed = in_array($student->status, $t->allowed_statuses, true); @endphp
            <div class="card card-body flex flex-col {{ $allowed ? '' : 'opacity-60' }}">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="font-semibold text-slate-900">{{ $t->name }}</h2>
                    <span class="badge shrink-0 {{ $t->fee ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $t->fee ? Format::rupiah($t->fee).($t->fee_per_copy ? '/lembar' : '') : 'Gratis' }}</span>
                </div>
                <p class="mt-2 flex-1 text-sm text-slate-600">{{ $t->description }}</p>
                <div class="mt-3 text-xs text-slate-500">Selesai ± {{ $t->sla_days }} hari kerja{{ $t->requires_head_approval ? ' · perlu persetujuan kaprodi' : '' }}</div>
                @if ($allowed)
                    <a href="{{ route('student.create', $t->code) }}" wire:navigate class="btn-primary mt-4 justify-center">Ajukan</a>
                @else
                    <div class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">Hanya untuk mahasiswa berstatus {{ collect($t->allowed_statuses)->map(fn ($s) => \App\Models\Student::STATUSES[$s])->implode(' / ') }}.</div>
                @endif
            </div>
        @endforeach
    </div>
</div>
