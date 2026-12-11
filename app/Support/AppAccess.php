<?php

namespace App\Support;

class AppAccess
{
    public const PERMISSIONS = [
        'service.request' => 'Mahasiswa: mengajukan layanan dan mengunduh surat',
        'service.process' => 'BAAK: memproses, menyelesaikan, dan menolak permohonan',
        'service.payments' => 'Mencatat pembayaran biaya layanan di loket',
        'service.approve' => 'Kaprodi: menyetujui permohonan mahasiswa prodinya',
        'service.setup' => 'Mengatur jenis layanan',
        'students.manage' => 'Mengelola data mahasiswa',
    ];

    public const ROLES = [
        'mahasiswa' => ['dashboard.view', 'service.request'],
        'petugas-akademik' => ['dashboard.view', 'service.process', 'service.payments', 'service.setup', 'students.manage', 'announcements.manage', 'reports.view'],
        'kaprodi' => ['dashboard.view', 'service.approve', 'reports.view'],
        'pimpinan' => ['dashboard.view', 'reports.view', 'audit.view'],
    ];
}
