{{-- Isi permohonan + riwayat. Butuh: $r --}}
@use('App\Support\Format')
<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
        <span class="font-semibold">Isi permohonan</span>
        <x-status-badge :status="$r->status" />
    </div>
    <dl class="grid gap-x-6 gap-y-3 p-5 text-sm sm:grid-cols-2">
        <div><dt class="text-slate-500">Mahasiswa</dt><dd class="font-medium">{{ $r->student->name }} · {{ $r->student->nim }}</dd></div>
        <div><dt class="text-slate-500">Program studi</dt><dd class="font-medium">{{ $r->student->studyProgram->full_name }}</dd></div>
        @foreach ($r->type->fields as $f)
            @php
                $value = $r->data[$f['key']] ?? null;
                $value = match ($f['type']) {
                    'program' => \App\Models\StudyProgram::find($value)?->full_name,
                    'select' => $f['options'][$value] ?? $value,
                    'date' => $value ? Format::longDate($value) : null,
                    default => $value,
                };
            @endphp
            <div class="{{ $f['type'] === 'textarea' ? 'sm:col-span-2' : '' }}"><dt class="text-slate-500">{{ $f['label'] }}</dt><dd class="whitespace-pre-line font-medium">{{ $value ?: '—' }}</dd></div>
        @endforeach
        @if ($r->attachment_path)
            <div><dt class="text-slate-500">Lampiran</dt><dd><a href="{{ route('attachments.show', $r) }}" target="_blank" class="font-medium text-indigo-700 hover:underline">{{ $r->attachment_name }}</a></dd></div>
        @endif
        <div><dt class="text-slate-500">Biaya</dt><dd class="font-medium">{{ $r->fee ? Format::rupiah($r->fee).($r->paid_at ? ' · lunas '.$r->paid_at->format('d/m/Y') : ' · belum dibayar') : 'Gratis' }}</dd></div>
        @if ($r->due_on)
            <div><dt class="text-slate-500">Perkiraan selesai</dt><dd class="font-medium {{ $r->isOverdue() ? 'text-rose-600' : '' }}">{{ Format::longDate($r->due_on) }}{{ $r->isOverdue() ? ' (lewat tenggat)' : '' }}</dd></div>
        @endif
        @if ($r->letter_number)
            <div><dt class="text-slate-500">Nomor surat</dt><dd class="font-mono font-medium">{{ $r->letter_number }}</dd></div>
        @endif
    </dl>
    @if ($r->rejection_reason)
        <div class="mx-5 mb-5 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"><span class="font-semibold">Alasan ditolak:</span> {{ $r->rejection_reason }}</div>
    @endif
</div>

<div class="card">
    <div class="border-b border-slate-200 px-5 py-3 font-semibold">Riwayat</div>
    <ol class="relative ml-5 space-y-4 border-l-2 border-slate-200 py-5 pl-6 pr-5">
        @foreach ($r->logs as $log)
            <li class="relative">
                <span class="absolute -left-[33px] top-1 h-4 w-4 rounded-full border-2 border-white {{ $loop->last ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                <div class="text-sm"><x-status-badge :status="$log->status" /> <span class="text-slate-500">{{ $log->created_at->format('d/m/Y H:i') }}{{ $log->user ? ' · '.$log->user->name : '' }}</span></div>
                @if ($log->note)<p class="mt-1 text-sm text-slate-700">{{ $log->note }}</p>@endif
            </li>
        @endforeach
    </ol>
</div>
