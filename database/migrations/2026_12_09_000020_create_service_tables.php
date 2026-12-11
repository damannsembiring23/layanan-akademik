<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Layanan online akademik: mahasiswa, jenis layanan, permohonan, riwayat, pembayaran. */
return new class extends Migration
{
    public function up(): void
    {
        // Kaprodi dibatasi ke prodinya sendiri.
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('study_program_id')->nullable()->after('email')->constrained()->nullOnDelete();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('study_program_id')->constrained()->restrictOnDelete();
            $table->string('nim', 20)->unique();
            $table->string('name');
            $table->char('gender', 1);
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('address')->nullable();
            $table->unsignedSmallInteger('entry_year');
            $table->string('status', 20)->default('active');      // active, leave, graduated
            $table->date('graduated_on')->nullable();
            $table->string('certificate_number', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('service_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->unsignedInteger('fee')->default(0);
            $table->boolean('fee_per_copy')->default(false);         // legalisir: biaya × jumlah lembar
            $table->json('fields');                                  // isian tambahan formulir
            $table->json('allowed_statuses');                        // status mahasiswa yang boleh mengajukan
            $table->boolean('requires_head_approval')->default(false);
            $table->unsignedTinyInteger('sla_days')->default(3);     // hari kerja
            $table->boolean('produces_letter')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 20)->unique();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete();
            $table->json('data');
            $table->string('status', 20);
            $table->unsignedInteger('fee')->default(0);
            $table->unsignedInteger('paid_amount')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('letter_number', 50)->nullable()->unique();
            $table->string('verification_code', 16)->nullable()->unique();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['status', 'due_on']);
        });

        Schema::create('service_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->text('note')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('service_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->string('payment_number', 20)->unique();
            $table->string('method', 20);
            $table->unsignedInteger('amount');
            $table->string('reference')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['service_payments', 'service_request_logs', 'service_requests', 'service_types', 'students'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('study_program_id'));
    }
};
