<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Livewire\Desk\Approvals;
use App\Livewire\Desk\RequestShow as DeskRequestShow;
use App\Livewire\Student\RequestForm;
use App\Livewire\Student\RequestShow;
use App\Models\ServiceRequest;
use App\Services\RequestService;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

class ServiceRequestTest extends LayananTestCase
{
    public function test_surat_aktif_kuliah_dari_pengajuan_sampai_terverifikasi_publik(): void
    {
        $s = $this->student();

        Livewire::actingAs($s->user)->test(RequestForm::class, ['code' => 'AKTIF'])
            ->set('data.purpose', 'tunjangan')
            ->set('attachment', UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'))
            ->call('submit')->assertRedirect();

        $r = ServiceRequest::firstOrFail();
        $this->assertSame(RequestStatus::Submitted, $r->status);
        $this->assertSame(today()->addWeekdays(2)->toDateString(), $r->due_on->toDateString());

        Livewire::actingAs($this->user('baak@kampus.test'))->test(DeskRequestShow::class, ['serviceRequest' => $r])
            ->call('take')->call('complete');

        $r->refresh();
        $this->assertSame(RequestStatus::Completed, $r->status);
        $this->assertMatchesRegularExpression('#^001/BAAK/AKTIF/[IVX]+/\d{4}$#', $r->letter_number);
        $this->assertSame(10, strlen($r->verification_code));

        $this->actingAs($s->user)->get(route('print.letter', $r))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('public.verify.show', $r->verification_code))->assertOk()->assertSee('Surat asli')->assertSee($r->letter_number);
        $this->get(route('public.verify', ['kode' => 'PALSU12345']))->assertOk()->assertSee('Kode tidak terdaftar');
    }

    public function test_isian_wajib_mengikuti_jenis_layanan(): void
    {
        $s = $this->student();

        Livewire::actingAs($s->user)->test(RequestForm::class, ['code' => 'PENELITIAN'])
            ->set('data.kind', 'penelitian')
            ->call('submit')
            ->assertHasErrors(['data.institution', 'data.institution_address', 'data.topic', 'data.start_date']);
    }

    public function test_legalisir_hanya_untuk_alumni_dan_biaya_per_lembar(): void
    {
        $this->expectExceptionMessage('hanya untuk mahasiswa berstatus Lulus');
        app(RequestService::class)->create($this->student(), $this->type('LEGALISIR'), ['document' => 'ijazah', 'copies' => 2, 'delivery' => 'ambil']);
    }

    public function test_legalisir_dibayar_qris_lalu_masuk_antrean(): void
    {
        $alumni = $this->student('graduated');
        $r = app(RequestService::class)->create($alumni, $this->type('LEGALISIR'), ['document' => 'keduanya', 'copies' => 4, 'delivery' => 'ambil']);
        $this->assertSame(40_000, $r->fee);
        $this->assertSame(RequestStatus::AwaitingPayment, $r->status);
        $this->assertNull($r->due_on);

        Livewire::actingAs($alumni->user)->test(RequestShow::class, ['serviceRequest' => $r])
            ->call('startQris')->call('simulateQris')->assertDispatched('print-receipt');

        $r->refresh();
        $this->assertSame(RequestStatus::Submitted, $r->status);
        $this->assertNotNull($r->due_on);
        $this->actingAs($alumni->user)->get(route('print.receipt', $r))->assertOk()->assertSee('LUNAS');
    }

    public function test_cuti_wajib_disetujui_kaprodi_prodinya_dan_mengubah_status(): void
    {
        $s = $this->student();
        $service = app(RequestService::class);
        $baak = $this->user('baak@kampus.test');
        $r = $service->create($s, $this->type('CUTI'), ['semester' => 'Genap 2026/2027', 'reason' => 'Sakit']);
        $service->take($r, $baak);

        try {
            $service->complete($r->fresh(), $baak);
            $this->fail('Seharusnya perlu persetujuan.');
        } catch (\App\Exceptions\BusinessRuleException $e) {
            $this->assertStringContainsString('perlu disetujui kaprodi', $e->getMessage());
        }

        $service->forward($r->fresh(), $baak);

        try {
            $service->approve($r->fresh(), $this->user('kaprodi.if@kampus.test'));
            $this->fail('Kaprodi prodi lain tidak boleh menyetujui.');
        } catch (\App\Exceptions\BusinessRuleException $e) {
            $this->assertStringContainsString('Hanya kaprodi', $e->getMessage());
        }

        Livewire::actingAs($this->user('kaprodi.si@kampus.test'))->test(Approvals::class)
            ->assertSee($s->name)->call('approve', $r->id);

        $service->complete($r->fresh(), $baak);
        $this->assertSame('leave', $s->fresh()->status);
    }

    public function test_penolakan_wajib_alasan(): void
    {
        $r = app(RequestService::class)->create($this->student(), $this->type('AKTIF'), ['purpose' => 'visa']);

        Livewire::actingAs($this->user('baak@kampus.test'))->test(DeskRequestShow::class, ['serviceRequest' => $r])
            ->call('reject')->assertHasErrors('note')
            ->set('note', 'Status UKT belum lunas.')->call('reject');

        $this->assertSame(RequestStatus::Rejected, $r->fresh()->status);
        $this->assertSame('Status UKT belum lunas.', $r->fresh()->rejection_reason);
    }

    public function test_tidak_bisa_mengajukan_layanan_sama_yang_masih_berjalan(): void
    {
        $s = $this->student();
        app(RequestService::class)->create($s, $this->type('AKTIF'), ['purpose' => 'visa']);

        $this->expectExceptionMessage('masih punya permohonan');
        app(RequestService::class)->create($s, $this->type('AKTIF'), ['purpose' => 'beasiswa']);
    }

    public function test_mahasiswa_bisa_membatalkan_sebelum_diproses(): void
    {
        $s = $this->student();
        $r = app(RequestService::class)->create($s, $this->type('AKTIF'), ['purpose' => 'visa']);

        Livewire::actingAs($s->user)->test(RequestShow::class, ['serviceRequest' => $r])->call('cancel');
        $this->assertSame(RequestStatus::Cancelled, $r->fresh()->status);

        $r2 = app(RequestService::class)->create($s, $this->type('AKTIF'), ['purpose' => 'visa']);
        app(RequestService::class)->take($r2, $this->user('baak@kampus.test'));
        $this->expectExceptionMessage('tidak bisa dilakukan');
        app(RequestService::class)->cancel($r2->fresh(), $s->user);
    }

    public function test_hak_akses_dokumen(): void
    {
        $s = $this->student();
        $other = $this->student();
        $r = app(RequestService::class)->create($s, $this->type('AKTIF'), ['purpose' => 'visa']);
        app(RequestService::class)->take($r, $this->user('baak@kampus.test'));
        app(RequestService::class)->complete($r->fresh(), $this->user('baak@kampus.test'));

        $this->actingAs($other->user)->get(route('print.letter', $r))->assertForbidden();
        $this->actingAs($other->user)->get(route('student.request', $r))->assertForbidden();
        $this->actingAs($this->user('kaprodi.si@kampus.test'))->get(route('print.letter', $r))->assertOk();
        $this->actingAs($this->user('kaprodi.if@kampus.test'))->get(route('print.letter', $r))->assertForbidden();
        $this->actingAs($s->user)->get('/meja/antrean')->assertForbidden();
    }
}
