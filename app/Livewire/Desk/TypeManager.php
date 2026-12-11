<?php

namespace App\Livewire\Desk;

use App\Livewire\Core\ResourceManager;
use App\Models\ServiceType;
use App\Models\Student;

/** Jenis layanan: nama, penjelasan, syarat, biaya, waktu proses. Isian formulir per layanan diatur oleh pengembang. */
class TypeManager extends ResourceManager
{
    protected function model(): string
    {
        return ServiceType::class;
    }

    protected function heading(): string
    {
        return 'Jenis layanan';
    }

    protected function subheading(): ?string
    {
        return 'Biaya, waktu proses (hari kerja), siapa yang boleh mengajukan, dan perlu tidaknya persetujuan kaprodi.';
    }

    protected function permission(): string
    {
        return 'service.setup';
    }

    protected function searchable(): array
    {
        return ['code', 'name'];
    }

    protected function columns(): array
    {
        return [
            'code' => ['label' => 'Kode'],
            'name' => ['label' => 'Layanan'],
            'fee' => ['label' => 'Biaya', 'format' => 'money'],
            'sla_days' => ['label' => 'Hari kerja'],
            'requires_head_approval' => ['label' => 'Persetujuan kaprodi', 'format' => 'bool'],
            'is_active' => ['label' => 'Status', 'format' => 'bool'],
        ];
    }

    public function create(): void
    {
        $this->dispatch('notify', type: 'error', message: 'Jenis layanan baru butuh formulir dan templat surat, sehingga ditambahkan oleh pengembang. Di sini Anda bisa mengubah yang sudah ada.');
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Nama layanan', 'rules' => ['required', 'string', 'max:150'], 'span' => 2],
            'fee' => ['label' => 'Biaya (Rp)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
            'sla_days' => ['label' => 'Waktu proses (hari kerja)', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,30']],
            'allowed_statuses' => ['label' => 'Boleh diajukan mahasiswa berstatus', 'type' => 'multiselect', 'relation' => null, 'options' => Student::STATUSES, 'rules' => ['required', 'array', 'min:1']],
            'description' => ['label' => 'Penjelasan', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:1000']],
            'requirements' => ['label' => 'Syarat', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
            'requires_head_approval' => ['label' => 'Perlu persetujuan kaprodi', 'type' => 'checkbox', 'rules' => ['boolean']],
            'is_active' => ['label' => 'Dibuka', 'type' => 'checkbox', 'rules' => ['boolean']],
        ];
    }
}
