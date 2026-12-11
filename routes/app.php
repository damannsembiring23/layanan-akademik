<?php

use App\Http\Controllers\RequestDocumentController;
use App\Livewire\Desk\Approvals;
use App\Livewire\Desk\Queue;
use App\Livewire\Desk\Reports;
use App\Livewire\Desk\RequestShow as DeskRequestShow;
use App\Livewire\Desk\StudentManager;
use App\Livewire\Desk\TypeManager;
use App\Livewire\Student\Catalog;
use App\Livewire\Student\RequestForm;
use App\Livewire\Student\RequestList;
use App\Livewire\Student\RequestShow;
use Illuminate\Support\Facades\Route;

Route::get('/verifikasi-surat/{code?}', [RequestDocumentController::class, 'verify'])->middleware('throttle:30,1')->name('public.verify');
Route::get('/v/{code}', [RequestDocumentController::class, 'verify'])->middleware('throttle:30,1')->name('public.verify.show');

Route::middleware(['auth', 'active'])->group(function () {
    Route::prefix('layanan')->name('student.')->middleware('permission:service.request')->group(function () {
        Route::get('/', Catalog::class)->name('catalog');
        Route::get('/ajukan/{code}', RequestForm::class)->name('create');
        Route::get('/permohonan', RequestList::class)->name('requests');
        Route::get('/permohonan/{serviceRequest}', RequestShow::class)->name('request');
    });

    Route::prefix('meja')->name('desk.')->group(function () {
        Route::get('/antrean', Queue::class)->middleware('permission:service.process')->name('queue');
        Route::get('/permohonan/{serviceRequest}', DeskRequestShow::class)->middleware('permission:service.process')->name('request');
        Route::get('/persetujuan', Approvals::class)->middleware('permission:service.approve')->name('approvals');
        Route::get('/laporan', Reports::class)->middleware('permission:reports.view')->name('reports');
        Route::get('/mahasiswa', StudentManager::class)->middleware('permission:students.manage')->name('students');
        Route::get('/jenis-layanan', TypeManager::class)->middleware('permission:service.setup')->name('types');
    });

    Route::get('/lampiran/{serviceRequest}', [RequestDocumentController::class, 'attachment'])->name('attachments.show');
    Route::get('/surat/{serviceRequest}', [RequestDocumentController::class, 'letter'])->name('print.letter');
    Route::get('/bukti-bayar/{serviceRequest}', [RequestDocumentController::class, 'receipt'])->name('print.receipt');
});
