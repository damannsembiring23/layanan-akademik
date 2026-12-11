@use('App\Support\Format')
<div>
    <x-page-header title="Laporan layanan" subtitle="Jumlah permohonan, ketepatan waktu, dan rata-rata lama proses per layanan.">
        <x-slot:actions>
            <input type="date" wire:model.live="from" class="input w-auto" aria-label="Dari">
            <input type="date" wire:model.live="to" class="input w-auto" aria-label="Sampai">
        </x-slot:actions>
    </x-page-header>
    <div class="card mb-6">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Layanan</th><th class="text-right">Masuk</th><th class="text-right">Selesai</th><th class="text-right">Berjalan</th><th class="text-right">Ditolak</th><th class="text-right">Tepat waktu</th><th class="text-right">Rata-rata proses</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($rows as $r)
                    <tr>
                        <td class="font-medium">{{ $r['name'] }}</td>
                        <td class="text-right tabular-nums">{{ $r['total'] }}</td>
                        <td class="text-right tabular-nums">{{ $r['completed'] }}</td>
                        <td class="text-right tabular-nums">{{ $r['open'] }}</td>
                        <td class="text-right tabular-nums">{{ $r['rejected'] }}</td>
                        <td class="text-right tabular-nums">{{ $r['completed'] ? round($r['on_time'] / $r['completed'] * 100).'%' : '—' }}</td>
                        <td class="text-right tabular-nums">{{ $r['avg_days'] !== null ? Format::decimal($r['avg_days'], 1).' hari' : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="border-t-2 border-slate-200 font-semibold"><tr><td>Total</td><td class="text-right">{{ $rows->sum('total') }}</td><td class="text-right">{{ $rows->sum('completed') }}</td><td class="text-right">{{ $rows->sum('open') }}</td><td class="text-right">{{ $rows->sum('rejected') }}</td><td colspan="2"></td></tr></tfoot>
            </table>
        </div>
    </div>
    <div class="card max-w-lg">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Penerimaan biaya layanan</div>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($income as $i)
                <li class="flex justify-between px-5 py-2.5"><span>{{ $i->method->label() }} ({{ $i->n }} transaksi)</span><span class="tabular-nums">{{ Format::rupiah($i->total) }}</span></li>
            @empty
                <li class="px-5 py-6 text-slate-500">Belum ada pembayaran pada periode ini.</li>
            @endforelse
            @if ($income->isNotEmpty())<li class="flex justify-between px-5 py-2.5 font-semibold"><span>Total</span><span class="tabular-nums">{{ Format::rupiah($income->sum('total')) }}</span></li>@endif
        </ul>
    </div>
</div>
