<?php

namespace Tests\Feature;

use App\Models\ServiceType;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Storage;

abstract class LayananTestCase extends KampusTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        UserSeeder::make('baak@kampus.test', 'Petugas BAAK', 'petugas-akademik');
        UserSeeder::make('kaprodi.si@kampus.test', 'Kaprodi SI', 'kaprodi')->update(['study_program_id' => $this->program('57201')->id]);
        UserSeeder::make('kaprodi.if@kampus.test', 'Kaprodi IF', 'kaprodi')->update(['study_program_id' => $this->program('55201')->id]);
        foreach (DemoSeeder::TYPES as [$code, $name, $desc, $req, $fee, $perCopy, $allowed, $approval, $sla, $letter, $fields]) {
            ServiceType::create(['code' => $code, 'name' => $name, 'description' => $desc, 'requirements' => $req, 'fee' => $fee, 'fee_per_copy' => $perCopy,
                'allowed_statuses' => $allowed, 'requires_head_approval' => $approval, 'sla_days' => $sla, 'produces_letter' => $letter, 'fields' => $fields]);
        }
    }

    protected function program(string $code): StudyProgram
    {
        return StudyProgram::where('code', $code)->firstOrFail();
    }

    protected function type(string $code): ServiceType
    {
        return ServiceType::where('code', $code)->firstOrFail();
    }

    protected function student(string $status = 'active', string $program = '57201'): Student
    {
        static $n = 0;
        $n++;
        $user = User::create(['name' => 'Mahasiswa '.$n, 'email' => "mhs{$n}@student.kampus.test", 'password' => 'Rahasia123', 'is_active' => true]);
        $user->assignRole('mahasiswa');

        return Student::create([
            'user_id' => $user->id, 'study_program_id' => $this->program($program)->id, 'nim' => '2457201'.sprintf('%03d', $n),
            'name' => 'MAHASISWA '.$n, 'gender' => 'P', 'birth_place' => 'Medan', 'birth_date' => '2006-02-03', 'entry_year' => 2024, 'status' => $status,
            'graduated_on' => $status === 'graduated' ? '2025-09-20' : null, 'certificate_number' => $status === 'graduated' ? 'UCN/57201/2025/'.$n : null,
        ]);
    }
}
