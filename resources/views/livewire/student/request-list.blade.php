<div>
    <x-page-header title="Permohonan saya">
        <x-slot:actions><a href="{{ route('student.catalog') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Ajukan layanan</a></x-slot:actions>
    </x-page-header>
    <div class="card">
        <ul class="divide-y divide-slate-100">
            @forelse ($requests as $r)
                <li>
                    <a href="{{ route('student.request', $r) }}" wire:navigate class="flex flex-wrap items-center gap-4 px-5 py-4 hover:bg-slate-50">
                        <div class="min-w-0 flex-1">
                            <div class="font-medium">{{ $r->type->name }}</div>
                            <div class="text-sm text-slate-500">{{ $r->request_number }} · {{ $r->created_at->format('d/m/Y H:i') }}{{ $r->due_on && $r->status->isOpen() ? ' · perkiraan selesai '.$r->due_on->format('d/m/Y') : '' }}</div>
                        </div>
                        <x-status-badge :status="$r->status" />
                        <x-icon name="chevron-right" class="h-4 w-4 text-slate-400" />
                    </a>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada permohonan. <a href="{{ route('student.catalog') }}" wire:navigate class="text-indigo-700 hover:underline">Ajukan layanan</a></li>
            @endforelse
        </ul>
    </div>
</div>
