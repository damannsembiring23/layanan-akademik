<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Announcement;
use App\Models\ServiceType;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\RequestService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Data contoh layanan online (fiktif): jenis layanan, mahasiswa & alumni, permohonan berbagai status. */
class DemoSeeder extends Seeder
{
    public const TYPES = [
        ['AKTIF', 'Surat Keterangan Aktif Kuliah', 'Untuk tunjangan anak orang tua, beasiswa, visa, atau keperluan lain yang meminta bukti masih kuliah.', "Status mahasiswa Aktif.\nUKT semester berjalan sudah lunas.", 0, false, ['active'], false, 2, true, [
            ['key' => 'purpose', 'label' => 'Keperluan', 'type' => 'select', 'options' => ['tunjangan' => 'Tunjangan anak (orang tua PNS/BUMN/swasta)', 'beasiswa' => 'Pengajuan beasiswa', 'visa' => 'Visa / paspor', 'lainnya' => 'Lainnya'], 'required' => true],
            ['key' => 'purpose_detail', 'label' => 'Keterangan keperluan lainnya', 'type' => 'text', 'required' => false, 'hint' => 'Isi bila memilih "Lainnya".'],
        ]],
        ['PENELITIAN', 'Surat Pengantar Penelitian / Magang', 'Surat pengantar resmi dari kampus ke instansi tempat penelitian skripsi atau magang.', 'Status mahasiswa Aktif. Untuk penelitian skripsi, judul sudah disetujui pembimbing.', 0, false, ['active'], false, 3, true, [
            ['key' => 'kind', 'label' => 'Jenis', 'type' => 'select', 'options' => ['penelitian' => 'Penelitian skripsi', 'magang' => 'Magang / kerja praktik'], 'required' => true],
            ['key' => 'institution', 'label' => 'Nama instansi tujuan', 'type' => 'text', 'required' => true],
            ['key' => 'institution_address', 'label' => 'Alamat instansi', 'type' => 'textarea', 'required' => true],
            ['key' => 'topic', 'label' => 'Judul / topik', 'type' => 'text', 'required' => true],
            ['key' => 'start_date', 'label' => 'Rencana mulai', 'type' => 'date', 'required' => true],
        ]],
        ['LEGALISIR', 'Legalisir Ijazah & Transkrip', 'Pengesahan salinan ijazah dan/atau transkrip untuk melamar kerja atau melanjutkan studi.', "Alumni dengan nomor ijazah terdaftar.\nBawa fotokopi yang akan dilegalisir saat mengambil.", 10_000, true, ['graduated'], false, 3, false, [
            ['key' => 'document', 'label' => 'Dokumen', 'type' => 'select', 'options' => ['ijazah' => 'Ijazah', 'transkrip' => 'Transkrip', 'keduanya' => 'Ijazah dan transkrip'], 'required' => true],
            ['key' => 'copies', 'label' => 'Jumlah lembar', 'type' => 'number', 'min' => 1, 'max' => 20, 'required' => true, 'default' => 3, 'hint' => 'Rp10.000 per lembar.'],
            ['key' => 'delivery', 'label' => 'Pengambilan', 'type' => 'select', 'options' => ['ambil' => 'Ambil di loket BAAK', 'kirim' => 'Dikirim (ongkos kirim ditanggung penerima)'], 'required' => true],
        ]],
        ['CUTI', 'Cuti Akademik', 'Berhenti kuliah sementara satu semester tanpa kehilangan status mahasiswa. Selama cuti tidak dikenai UKT.', "Sudah menempuh minimal 2 semester.\nTidak sedang punya tunggakan UKT.\nDisetujui kaprodi.", 0, false, ['active'], true, 5, true, [
            ['key' => 'semester', 'label' => 'Semester yang diajukan cuti', 'type' => 'text', 'required' => true, 'hint' => 'Mis. Genap 2026/2027'],
            ['key' => 'reason', 'label' => 'Alasan', 'type' => 'textarea', 'required' => true],
        ]],
        ['PINDAH', 'Pindah Program Studi', 'Pindah ke program studi lain di kampus ini mulai semester berikutnya.', "Paling lambat semester 4.\nDisetujui kaprodi asal.\nKuota prodi tujuan masih tersedia.", 0, false, ['active'], true, 7, true, [
            ['key' => 'target_program', 'label' => 'Program studi tujuan', 'type' => 'program', 'required' => true],
            ['key' => 'reason', 'label' => 'Alasan pindah', 'type' => 'textarea', 'required' => true],
        ]],
        ['SKL', 'Surat Keterangan Lulus', 'Pengganti ijazah sementara untuk melamar kerja sebelum ijazah diterbitkan.', 'Sudah dinyatakan lulus (yudisium).', 0, false, ['graduated'], false, 2, true, [
            ['key' => 'purpose', 'label' => 'Keperluan', 'type' => 'text', 'required' => true, 'default' => 'melamar pekerjaan'],
        ]],
    ];

    public function run(RequestService $service, PaymentService $payments): void
    {
        mt_srand(77);
        $baak = UserSeeder::make('baak@kampus.test', 'Dra. Rina Marpaung, M.Si.', 'petugas-akademik');
        UserSeeder::make('rektor@kampus.test', 'Prof. Dr. Hendra Wijaya, M.Si.', 'pimpinan');
        $programs = StudyProgram::all()->keyBy('code');
        foreach (['57201' => ['kaprodi.si@kampus.test', 'Andi Saputra, S.Kom., M.Kom.'], '55201' => ['kaprodi.if@kampus.test', 'Rizky Ananda, S.T., M.Kom.'], '61201' => ['kaprodi.mj@kampus.test', 'Dr. Dewi Anggraini, S.E., M.M.']] as $code => [$email, $name]) {
            UserSeeder::make($email, $name, 'kaprodi')->update(['study_program_id' => $programs[$code]->id]);
        }

        foreach (self::TYPES as [$code, $name, $desc, $req, $fee, $perCopy, $allowed, $approval, $sla, $letter, $fields]) {
            ServiceType::create(['code' => $code, 'name' => $name, 'description' => $desc, 'requirements' => $req, 'fee' => $fee, 'fee_per_copy' => $perCopy,
                'allowed_statuses' => $allowed, 'requires_head_approval' => $approval, 'sla_days' => $sla, 'produces_letter' => $letter, 'fields' => $fields]);
        }
        $types = ServiceType::all()->keyBy('code');

        $names = ['Nadia Putri Siregar', 'Kevin Sitepu', 'Ahmad Fauzi', 'Bella Simanjuntak', 'Christian Tarigan', 'Dinda Ayu Lestari', 'Erwin Saragih', 'Fitri Handayani', 'Gilang Ramadhan', 'Hana Nasution', 'Irfan Hakim Lubis', 'Jessica Purba', 'Kurniawan Ginting', 'Larasati Dewi', 'Muhammad Rizki', 'Nurul Aini Harahap'];
        $students = collect();
        foreach ($names as $i => $name) {
            $code = ['57201', '57201', '55201', '61201'][$i % 4];
            $graduated = $i >= 13;
            $email = match ($i) { 0 => 'mahasiswa@kampus.test', 13 => 'alumni@kampus.test', default => null };
            $year = $graduated ? 2021 : [2023, 2024, 2025][$i % 3];
            $nim = substr((string) $year, -2).$code.sprintf('%03d', $i + 1);
            $user = User::create(['name' => $name, 'email' => $email ?? $nim.'@student.kampus.test', 'password' => $email ? 'password' : $nim, 'is_active' => true]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('mahasiswa');
            $students->push(Student::create([
                'user_id' => $user->id, 'study_program_id' => $programs[$code]->id, 'nim' => $nim, 'name' => Str::upper($name),
                'gender' => $i % 2 ? 'L' : 'P', 'birth_place' => 'Medan', 'birth_date' => Carbon::create($year - 18, mt_rand(1, 12), mt_rand(1, 28)),
                'entry_year' => $year, 'status' => $graduated ? 'graduated' : 'active',
                'graduated_on' => $graduated ? Carbon::create(2025, 9, 20) : null, 'certificate_number' => $graduated ? 'UCN/'.$code.'/2025/'.sprintf('%04d', $i) : null,
            ]));
        }

        // Permohonan dalam berbagai tahap (dibuat mundur beberapa hari agar riwayat terlihat wajar).
        $scenarios = [
            [1, 'AKTIF', ['purpose' => 'tunjangan'], 12, 'completed'],
            [2, 'AKTIF', ['purpose' => 'beasiswa'], 9, 'completed'],
            [3, 'PENELITIAN', ['kind' => 'magang', 'institution' => 'PT Telekomunikasi Contoh', 'institution_address' => 'Jl. Gatot Subroto No. 1, Medan', 'topic' => 'Sistem monitoring jaringan', 'start_date' => today()->addDays(20)->toDateString()], 6, 'completed'],
            [4, 'CUTI', ['semester' => 'Genap 2026/2027', 'reason' => 'Membantu usaha keluarga selama satu semester.'], 4, 'awaiting_approval'],
            [5, 'PINDAH', ['target_program' => $programs['55201']->id, 'reason' => 'Lebih berminat pada rekayasa perangkat lunak.'], 3, 'awaiting_approval'],
            [6, 'AKTIF', ['purpose' => 'visa'], 2, 'in_process'],
            [7, 'PENELITIAN', ['kind' => 'penelitian', 'institution' => 'Dinas Kominfo Kota Medan', 'institution_address' => 'Jl. Kapten Maulana Lubis No. 2, Medan', 'topic' => 'Evaluasi layanan e-government', 'start_date' => today()->addDays(14)->toDateString()], 6, 'submitted'],
            [8, 'AKTIF', ['purpose' => 'lainnya', 'purpose_detail' => 'Pendaftaran lomba'], 1, 'submitted'],
            [9, 'CUTI', ['semester' => 'Genap 2026/2027', 'reason' => 'Alasan kesehatan.'], 8, 'rejected'],
            [14, 'LEGALISIR', ['document' => 'keduanya', 'copies' => 5, 'delivery' => 'ambil'], 3, 'paid'],
            [15, 'LEGALISIR', ['document' => 'ijazah', 'copies' => 3, 'delivery' => 'ambil'], 0, 'unpaid'],
            [13, 'SKL', ['purpose' => 'melamar pekerjaan'], 5, 'completed'],
        ];

        foreach ($scenarios as [$i, $code, $data, $daysAgo, $target]) {
            Carbon::setTestNow(now()->subDays($daysAgo)->setTime(9, 15));
            $s = $students[$i];
            $r = $service->create($s, $types[$code], $data);
            if (in_array($target, ['paid'], true)) {
                $payments->pay($r, PaymentMethod::Transfer, 'TRF-'.$r->request_number, $baak->id);
            }
            Carbon::setTestNow(now()->addHours(3));
            if (in_array($target, ['in_process', 'awaiting_approval', 'completed', 'rejected'], true)) {
                $service->take($r, $baak);
            }
            if ($target === 'awaiting_approval' || ($target === 'rejected' && $code === 'CUTI')) {
                $service->forward($r, $baak);
            }
            if ($target === 'rejected') {
                Carbon::setTestNow(now()->addDay());
                $service->reject($r->fresh(), User::where('email', 'kaprodi.si@kampus.test')->first() ?? $baak, 'Cuti diajukan setelah masa KRS; ajukan kembali di awal semester depan.');
            }
            if ($target === 'completed') {
                Carbon::setTestNow(now()->addDay());
                $service->complete($r->fresh(), $baak);
            }
            Carbon::setTestNow();
        }

        foreach ([
            ['Legalisir kini bisa diajukan online', 'akademik', 6, "Alumni dapat mengajukan legalisir ijazah dan transkrip dari portal layanan, membayar dengan QRIS, lalu mengambil dokumen di loket BAAK tanpa antre formulir.\n\nBawa fotokopi ijazah/transkrip yang akan dilegalisir."],
            ['Jam layanan BAAK selama libur semester', 'umum', 15, "Selama libur semester, loket BAAK buka Senin–Jumat pukul 09.00–14.00. Permohonan online tetap diproses sesuai waktu layanan masing-masing."],
        ] as [$title, $category, $days, $body]) {
            Announcement::create(['title' => $title, 'category' => $category, 'body' => $body, 'is_published' => true, 'published_at' => now()->subDays($days)->setTime(9, 0)->min(now()->subMinute())]);
        }
    }
}
