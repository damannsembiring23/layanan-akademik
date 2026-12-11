@use('App\Support\Format')
@php
    $d = $r->data;
    $titles = [
        'AKTIF' => 'SURAT KETERANGAN AKTIF KULIAH', 'PENELITIAN' => 'SURAT PENGANTAR', 'CUTI' => 'SURAT KETERANGAN CUTI AKADEMIK',
        'PINDAH' => 'SURAT KETERANGAN PINDAH PROGRAM STUDI', 'SKL' => 'SURAT KETERANGAN LULUS', 'LEGALISIR' => 'TANDA TERIMA LEGALISIR',
    ];
    $purposes = ['tunjangan' => 'kelengkapan tunjangan anak orang tua', 'beasiswa' => 'pengajuan beasiswa', 'visa' => 'pengurusan visa/paspor', 'lainnya' => $d['purpose_detail'] ?? 'keperluan lainnya'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8">@include('pdf.partials.style')<style>body { font-size: 10.5pt; line-height: 1.5; } p { margin: 0 0 3mm; text-align: justify; }</style></head>
<body>
@include('pdf.partials.kop')
<h1 class="center" style="text-decoration: underline;">{{ $titles[$r->type->code] ?? strtoupper($r->type->name) }}</h1>
<p class="center small">Nomor: {{ $r->letter_number }}</p>

@if ($r->type->code === 'PENELITIAN')
    <p>Kepada Yth.<br>Pimpinan {{ $d['institution'] }}<br>{{ $d['institution_address'] }}</p>
    <p>Dengan hormat, kami mohon kesediaan Bapak/Ibu memberikan izin {{ $d['kind'] === 'magang' ? 'magang' : 'penelitian' }} kepada mahasiswa kami:</p>
@else
    <p>Yang bertanda tangan di bawah ini, {{ config('kampus.signer_title') }} {{ $campus['name'] }}, menerangkan bahwa:</p>
@endif

<table class="grid" style="margin: 0 0 3mm 8mm; width: auto;">
    <tr><td style="width: 42mm;">Nama</td><td>: <span class="bold">{{ $s->name }}</span></td></tr>
    <tr><td>NIM</td><td>: {{ $s->nim }}</td></tr>
    @if ($s->birth_date)<tr><td>Tempat, tanggal lahir</td><td>: {{ $s->birth_place }}, {{ Format::longDate($s->birth_date) }}</td></tr>@endif
    <tr><td>Program studi</td><td>: {{ $s->studyProgram->full_name }}</td></tr>
    <tr><td>Fakultas</td><td>: {{ $s->studyProgram->faculty->name }}</td></tr>
    @if ($r->type->code === 'SKL')<tr><td>Tanggal lulus</td><td>: {{ Format::longDate($s->graduated_on) }}</td></tr>@endif
</table>

@switch($r->type->code)
    @case('AKTIF')
        <p>adalah benar mahasiswa {{ $campus['name'] }} yang <span class="bold">aktif mengikuti perkuliahan</span> pada semester {{ $s->currentSemester() }} tahun akademik {{ now()->month >= 8 ? now()->year.'/'.(now()->year + 1) : (now()->year - 1).'/'.now()->year }}.</p>
        <p>Surat keterangan ini dibuat untuk {{ $purposes[$d['purpose']] ?? $d['purpose'] }}.</p>
        @break
    @case('PENELITIAN')
        <p>untuk melaksanakan {{ $d['kind'] === 'magang' ? 'magang' : 'penelitian' }} dengan topik <span class="bold">“{{ $d['topic'] }}”</span> mulai {{ Format::longDate($d['start_date']) }}. Data yang diperoleh hanya digunakan untuk kepentingan akademik.</p>
        <p>Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.</p>
        @break
    @case('CUTI')
        <p>telah disetujui untuk <span class="bold">cuti akademik</span> pada semester {{ $d['semester'] }}. Selama cuti, mahasiswa tidak mengikuti perkuliahan dan tidak dikenai UKT, dan masa cuti tidak dihitung dalam masa studi. Mahasiswa wajib mengaktifkan kembali statusnya sebelum masa KRS semester berikutnya.</p>
        @break
    @case('PINDAH')
        <p>telah disetujui untuk <span class="bold">pindah program studi</span> ke {{ $targetProgram?->full_name }} mulai semester berikutnya. Mata kuliah yang sudah lulus akan dievaluasi untuk konversi oleh program studi tujuan.</p>
        @break
    @case('SKL')
        <p>telah <span class="bold">lulus</span> dan menyelesaikan seluruh kewajiban akademik pada program studi tersebut. Surat ini berlaku sebagai pengganti ijazah sementara sampai ijazah diterbitkan, untuk {{ $d['purpose'] }}.</p>
        @break
@endswitch

<p>Demikian surat ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

<table style="margin-top: 6mm;">
    <tr>
        <td style="width: 55%; vertical-align: bottom;">
            <img src="{{ $qr }}" style="width: 26mm; height: 26mm;">
            <div class="small muted">Pindai untuk memeriksa keaslian surat,<br>atau buka {{ $verifyUrl }}<br>Kode verifikasi: <span class="bold">{{ $r->verification_code }}</span></div>
        </td>
        <td class="center" style="vertical-align: top;">
            {{ \Illuminate\Support\Str::of($campus['address'])->after(', ')->before(',') ?: 'Medan' }}, {{ Format::longDate($r->completed_at) }}<br>
            {{ config('kampus.signer_title') }},<br>
            <span class="small muted">ditandatangani secara elektronik</span><br><br><br>
            <span class="bold">{{ config('kampus.signer_name') }}</span><br>
            <span class="small">{{ config('kampus.signer_id') }}</span>
        </td>
    </tr>
</table>
</body>
</html>
