<?php

namespace App\Support;

use App\Models\User;

class AppMenu
{
    public static function sections(): array
    {
        return [
            'Layanan Saya' => [
                ['label' => 'Ajukan layanan', 'route' => 'student.catalog', 'match' => 'student.catalog|student.create', 'can' => 'service.request', 'requires' => 'student', 'icon' => 'plus'],
                ['label' => 'Permohonan saya', 'route' => 'student.requests', 'match' => 'student.requests|student.request', 'can' => 'service.request', 'requires' => 'student', 'icon' => 'inbox', 'badge' => 'my_unpaid'],
            ],
            'Meja Layanan' => [
                ['label' => 'Antrean permohonan', 'route' => 'desk.queue', 'match' => 'desk.queue|desk.request', 'can' => 'service.process', 'icon' => 'inbox', 'badge' => 'queue'],
                ['label' => 'Persetujuan kaprodi', 'route' => 'desk.approvals', 'match' => 'desk.approvals', 'can' => 'service.approve', 'icon' => 'check', 'badge' => 'approvals'],
                ['label' => 'Laporan layanan', 'route' => 'desk.reports', 'match' => 'desk.reports', 'can' => 'reports.view', 'icon' => 'chart'],
            ],
            'Data Layanan' => [
                ['label' => 'Mahasiswa', 'route' => 'desk.students', 'match' => 'desk.students', 'can' => 'students.manage', 'icon' => 'id-card'],
                ['label' => 'Jenis layanan', 'route' => 'desk.types', 'match' => 'desk.types', 'can' => 'service.setup', 'icon' => 'list-check'],
            ],
        ];
    }

    public static function hasProfile(User $user, string $requires): bool
    {
        return $requires === 'student' ? $user->student !== null : true;
    }
}
