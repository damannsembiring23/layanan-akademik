@use('App\Support\Format')
<div>
    <x-page-header :title="$type->name" :subtitle="$student->name.' · '.$student->nim.' · '.$student->studyProgram->full_name" />

    <div class="grid gap-6 lg:grid-cols-3">
        <form wire:submit="submit" class="card lg:col-span-2">
            <div class="space-y-4 p-5">
                @foreach ($type->fields as $f)
                    @php $id = 'f-'.$f['key']; @endphp
                    <div>
                        <label for="{{ $id }}" class="label">{{ $f['label'] }} @unless ($f['required'] ?? true)<span class="font-normal text-slate-400">(opsional)</span>@endunless</label>
                        @switch($f['type'])
                            @case('textarea')
                                <textarea id="{{ $id }}" wire:model="data.{{ $f['key'] }}" rows="3" class="input"></textarea>
                                @break
                            @case('select')
                                <select id="{{ $id }}" wire:model.live="data.{{ $f['key'] }}" class="input"><option value="">— Pilih —</option>@foreach ($f['options'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                                @break
                            @case('program')
                                <select id="{{ $id }}" wire:model="data.{{ $f['key'] }}" class="input"><option value="">— Pilih —</option>@foreach ($programs as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach</select>
                                @break
                            @default
                                <input id="{{ $id }}" type="{{ $f['type'] }}" wire:model.live.debounce.400ms="data.{{ $f['key'] }}" class="input" @isset($f['min']) min="{{ $f['min'] }}" @endisset @isset($f['max']) max="{{ $f['max'] }}" @endisset>
                        @endswitch
                        @if (! empty($f['hint']))<p class="mt-1 text-xs text-slate-500">{{ $f['hint'] }}</p>@endif
                        @error('data.'.$f['key']) <p class="error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div>
                    <label for="attachment" class="label">Lampiran pendukung <span class="font-normal text-slate-400">(opsional, PDF/JPG, maks. 2 MB)</span></label>
                    <input id="attachment" type="file" wire:model="attachment" accept="application/pdf,image/jpeg,image/png" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    @error('attachment') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-4">
                <div class="text-sm">Biaya: <span class="text-lg font-semibold tabular-nums">{{ $fee ? Format::rupiah($fee) : 'Gratis' }}</span></div>
                <div class="flex gap-2">
                    <a href="{{ route('student.catalog') }}" wire:navigate class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">{{ $fee ? 'Ajukan & bayar' : 'Ajukan' }}</button>
                </div>
            </div>
        </form>
        <div class="card card-body self-start text-sm">
            <div class="font-semibold">Tentang layanan ini</div>
            <p class="mt-2 text-slate-600">{{ $type->description }}</p>
            @if ($type->requirements)
                <div class="mt-4 font-semibold">Syarat</div>
                <p class="mt-1 whitespace-pre-line text-slate-600">{{ $type->requirements }}</p>
            @endif
            <div class="mt-4 text-slate-500">Waktu proses ± {{ $type->sla_days }} hari kerja{{ $type->requires_head_approval ? ', termasuk persetujuan kaprodi' : '' }}.</div>
        </div>
    </div>
</div>
