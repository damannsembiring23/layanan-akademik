<?php

namespace App\Livewire\Desk;

use App\Livewire\Core\ResourceManager;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Data mahasiswa untuk layanan. Mahasiswa baru otomatis mendapat akun (email NIM@student…, sandi awal = NIM). */
class StudentManager extends ResourceManager
{
    protected function model(): string
    {
        return Student::class;
    }

    protected function heading(): string
    {
        return 'Mahasiswa';
    }

    protected function subheading(): ?string
    {
        return 'Biasanya diimpor dari SIAKAD. Mahasiswa baru otomatis mendapat akun: email NIM@student…, kata sandi awal = NIM.';
    }

    protected function permission(): string
    {
        return 'students.manage';
    }

    protected function relations(): array
    {
        return ['studyProgram', 'user'];
    }

    protected function searchable(): array
    {
        return ['nim', 'name'];
    }

    protected function defaultSort(): string
    {
        return 'nim';
    }

    protected function columns(): array
    {
        return [
            'nim' => ['label' => 'NIM'],
            'name' => ['label' => 'Nama'],
            'studyProgram.name' => ['label' => 'Prodi'],
            'entry_year' => ['label' => 'Angkatan'],
            'status' => ['label' => 'Status'],
            'user.email' => ['label' => 'Akun login'],
        ];
    }

    public function cell(Model $row, string $key, array $column): string
    {
        return $key === 'status' ? $row->status_label : parent::cell($row, $key, $column);
    }

    protected function fields(): array
    {
        return [
            'nim' => ['label' => 'NIM', 'rules' => ['required', 'alpha_num', 'max:20', Rule::unique('students', 'nim')->ignore($this->editingId)]],
            'name' => ['label' => 'Nama lengkap', 'rules' => ['required', 'string', 'max:150']],
            'study_program_id' => ['label' => 'Program studi', 'type' => 'select', 'options' => StudyProgram::orderBy('name')->get()->pluck('full_name', 'id')->all(), 'rules' => ['required', 'exists:study_programs,id']],
            'entry_year' => ['label' => 'Angkatan', 'type' => 'number', 'default' => (int) date('Y'), 'rules' => ['required', 'integer', 'between:2000,2100']],
            'gender' => ['label' => 'Jenis kelamin', 'type' => 'select', 'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan'], 'rules' => ['required', 'in:L,P']],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => Student::STATUSES, 'default' => 'active', 'rules' => ['required', Rule::in(array_keys(Student::STATUSES))]],
            'birth_place' => ['label' => 'Tempat lahir', 'rules' => ['nullable', 'string', 'max:100']],
            'birth_date' => ['label' => 'Tanggal lahir', 'type' => 'date', 'rules' => ['nullable', 'date']],
            'graduated_on' => ['label' => 'Tanggal lulus', 'type' => 'date', 'rules' => ['nullable', 'required_if:form.status,graduated', 'date']],
            'certificate_number' => ['label' => 'Nomor ijazah', 'rules' => ['nullable', 'required_if:form.status,graduated', 'string', 'max:50']],
            'address' => ['label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:255']],
        ];
    }

    protected function beforeSave(array $data): array
    {
        $data['name'] = Str::upper(trim($data['name']));

        return $data;
    }

    protected function afterSave(Model $model, array $data, bool $created): void
    {
        if (! $model->user_id) {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'kampus.test';
            $host = in_array($host, ['localhost', '127.0.0.1'], true) ? 'kampus.test' : $host;
            $user = User::create(['name' => Str::title(mb_strtolower($model->name)), 'email' => $model->nim.'@student.'.$host, 'password' => $model->nim, 'is_active' => true]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('mahasiswa');
            $model->update(['user_id' => $user->id]);
        }
    }
}
