<?php

namespace App\Support;

class PublicNav
{
    public static function items(): array
    {
        return [
            ['label' => 'Daftar layanan', 'href' => route('public.home').'#layanan', 'active' => false],
            ['label' => 'Verifikasi surat', 'href' => route('public.verify'), 'active' => request()->routeIs('public.verify')],
            ['label' => 'Pengumuman', 'href' => route('public.announcements'), 'active' => request()->routeIs('public.announcements', 'public.announcement')],
            ['label' => 'Kontak', 'href' => route('public.home').'#kontak', 'active' => false],
        ];
    }

    public static function sitemap(): array
    {
        return [route('public.verify')];
    }

    public static function cta(): array
    {
        return [['Ajukan layanan', route('login')], ['Verifikasi surat', route('public.verify')]];
    }
}
