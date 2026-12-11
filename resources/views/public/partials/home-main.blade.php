@use('App\Support\Format')
@php $types = \App\Models\ServiceType::where('is_active', true)->orderBy('name')->get(); @endphp
<section id="layanan" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-20">
    <h2 class="font-display text-3xl font-semibold tracking-tight text-[#1c2554] sm:text-4xl">Daftar layanan</h2>
    <p class="mt-3 max-w-2xl text-lg text-[#4b5563]">Ajukan dari portal dengan akun mahasiswa. Waktu proses dihitung dalam hari kerja setelah permohonan (dan pembayaran, bila berbayar) diterima.</p>
    <div class="mt-10 overflow-x-auto rounded-2xl border border-[#d9dcf2]">
        <table class="w-full text-left">
            <thead class="bg-[#eef0fb] text-sm text-[#1c2554]"><tr><th class="px-5 py-3">Layanan</th><th class="px-5 py-3">Untuk</th><th class="px-5 py-3 text-right">Biaya</th><th class="px-5 py-3 text-right">Waktu proses</th></tr></thead>
            <tbody class="divide-y divide-[#e5e7f5]">
                @foreach ($types as $t)
                    <tr class="align-top">
                        <td class="px-5 py-4"><div class="font-semibold text-[#1c2554]">{{ $t->name }}</div><div class="mt-1 text-sm text-[#4b5563]">{{ $t->description }}</div></td>
                        <td class="px-5 py-4 text-sm">{{ collect($t->allowed_statuses)->map(fn ($s) => ['active' => 'Mahasiswa aktif', 'leave' => 'Mahasiswa cuti', 'graduated' => 'Alumni'][$s])->implode(', ') }}</td>
                        <td class="px-5 py-4 text-right tabular-nums">{{ $t->fee ? Format::rupiah($t->fee).($t->fee_per_copy ? '/lembar' : '') : 'Gratis' }}</td>
                        <td class="px-5 py-4 text-right tabular-nums">{{ $t->sla_days }} hari kerja</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
