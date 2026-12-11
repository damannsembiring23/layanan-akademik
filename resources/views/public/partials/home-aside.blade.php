<div class="self-center rounded-2xl bg-white p-6 text-[#1f2a37] shadow-2xl shadow-black/30 sm:p-8">
    <h2 class="font-display text-xl font-semibold text-[#1c2554]">Tiga langkah</h2>
    <ol class="mt-5 space-y-4">
        @foreach (['Masuk dengan akun mahasiswa, pilih layanan, isi formulir.', 'Bayar dengan QRIS bila layanannya berbayar.', 'Pantau proses dan unduh surat ber-QR saat selesai.'] as $i => $step)
            <li class="flex gap-4"><span class="font-display text-2xl font-semibold text-[#3730a3]">{{ $i + 1 }}</span><span class="pt-1">{{ $step }}</span></li>
        @endforeach
    </ol>
</div>
