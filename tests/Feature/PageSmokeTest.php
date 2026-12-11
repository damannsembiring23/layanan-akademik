<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Navigation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Semua halaman terbuka tanpa error untuk setiap akun contoh, dengan data contoh lengkap. */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['kampus.demo' => true]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_setiap_menu_terbuka_untuk_setiap_akun_contoh(): void
    {
        foreach (array_keys(config('kampus.quick_accounts')) as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->actingAs($user);
            foreach (Navigation::visibleFor($user) as $items) {
                foreach ($items as $item) {
                    $response = $this->get(route($item['route']));
                    $this->assertSame(200, $response->status(), "{$email} → {$item['route']}: ".($response->exception?->getMessage() ?? ''));
                }
            }
        }
    }

    public function test_detail_dan_cetak(): void
    {
        $this->actingAs(User::where('email', 'baak@kampus.test')->first());
        foreach (\App\Models\ServiceRequest::all() as $r) {
            $this->get(route('desk.request', $r))->assertOk();
            if ($r->letter_number) {
                $this->get(route('print.letter', $r))->assertOk();
            }
            if ($r->paid_at) {
                $this->get(route('print.receipt', $r))->assertOk();
            }
        }
        $student = User::where('email', 'mahasiswa@kampus.test')->first();
        $this->actingAs($student);
        foreach (\App\Models\ServiceType::all() as $t) {
            $this->get(route('student.create', $t->code))->assertOk();
        }
    }

    public function test_website_publik(): void
    {
        $this->get('/')->assertOk()->assertSee('Daftar layanan')->assertSee('Legalisir');
        $this->get('/verifikasi-surat')->assertOk();
        $code = \App\Models\ServiceRequest::whereNotNull('verification_code')->value('verification_code');
        $this->get('/v/'.$code)->assertOk()->assertSee('Surat asli');
        $this->get('/pengumuman')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
    }
}
