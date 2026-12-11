@use('App\Support\Format')
<x-layouts.public title="Verifikasi surat" description="Periksa keaslian surat yang diterbitkan layanan akademik dengan kode verifikasi atau QR.">
    <section class="bg-[#1c2554] text-white">
        <div class="mx-auto max-w-3xl px-5 py-14">
            <h1 class="font-display text-4xl font-semibold tracking-tight sm:text-5xl">Verifikasi surat</h1>
            <p class="mt-3 text-lg text-[#cfd4f2]">Pindai QR di surat, atau masukkan kode verifikasi 10 karakter di bawah QR.</p>
            <form action="{{ route('public.verify') }}" method="get" class="mt-8 flex flex-col gap-3 sm:flex-row">
                <label for="kode" class="sr-only">Kode verifikasi</label>
                <input id="kode" name="kode" value="{{ $code }}" required maxlength="16" placeholder="Mis. 7KQ2M9XA4B" class="min-w-0 flex-1 rounded-full border-0 px-5 py-3 font-mono uppercase text-[#1f2a37] focus:ring-4 focus:ring-[#f2b63d]">
                <button type="submit" class="rounded-full bg-[#f2b63d] px-6 py-3 font-semibold text-[#1c2554] hover:bg-[#ffd27a]">Periksa</button>
            </form>
        </div>
    </section>
    <div class="mx-auto max-w-3xl px-5 py-12">
        @if ($found)
            <div class="rounded-2xl border-2 border-emerald-600 p-7">
                <div class="flex items-center gap-3 text-emerald-700">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100"><x-icon name="check" class="h-6 w-6" /></span>
                    <span class="font-display text-2xl font-semibold">Surat asli</span>
                </div>
                <dl class="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-[#6b7280]">Jenis surat</dt><dd class="font-semibold text-[#1c2554]">{{ $found->type->name }}</dd></div>
                    <div><dt class="text-sm text-[#6b7280]">Nomor surat</dt><dd class="font-mono font-semibold text-[#1c2554]">{{ $found->letter_number }}</dd></div>
                    <div><dt class="text-sm text-[#6b7280]">Atas nama</dt><dd class="font-semibold text-[#1c2554]">{{ $found->student->name }}</dd></div>
                    <div><dt class="text-sm text-[#6b7280]">Program studi</dt><dd class="font-medium">{{ $found->student->studyProgram->full_name }}</dd></div>
                    <div><dt class="text-sm text-[#6b7280]">Tanggal terbit</dt><dd class="font-medium">{{ Format::longDate($found->completed_at) }}</dd></div>
                    <div><dt class="text-sm text-[#6b7280]">NIM</dt><dd class="font-medium">{{ substr($found->student->nim, 0, 4).str_repeat('•', max(0, strlen($found->student->nim) - 7)).substr($found->student->nim, -3) }}</dd></div>
                </dl>
                <p class="mt-6 text-sm text-[#6b7280]">Cocokkan nomor surat dan nama dengan dokumen yang Anda terima. Bila berbeda, dokumen tersebut tidak diterbitkan kampus.</p>
            </div>
        @elseif ($found === false)
            <div class="rounded-2xl border-2 border-rose-500 p-7">
                <div class="font-display text-2xl font-semibold text-rose-700">Kode tidak terdaftar</div>
                <p class="mt-2 text-[#4b5563]">Tidak ada surat dengan kode “{{ $code }}”. Periksa penulisan kode, atau hubungi bagian akademik{{ $campus['email'] ? ' di '.$campus['email'] : '' }}.</p>
            </div>
        @endif
    </div>
</x-layouts.public>
