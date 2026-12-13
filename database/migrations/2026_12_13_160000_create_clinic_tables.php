<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema utama Sistem Informasi Manajemen Praktik Bidan.
 * Seluruh data klinis berelasi ke patients dan memakai soft delete
 * agar rekam medis tidak hilang permanen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('str_number', 50)->nullable()->after('phone')->comment('Nomor STR bidan');
            $table->string('sip_number', 50)->nullable()->after('str_number')->comment('Nomor SIPB');
            $table->boolean('is_active')->default(true)->after('password');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_number', 30)->unique();
            $table->string('nik', 16)->nullable()->unique();
            $table->string('name');
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['P', 'L'])->default('P');
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->enum('blood_type', ['A', 'B', 'AB', 'O', '-'])->default('-');
            $table->string('occupation', 100)->nullable();
            $table->string('family_name')->nullable()->comment('Nama suami/keluarga');
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['name', 'is_active']);
        });

        Schema::create('pregnancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('gravida')->default(1);
            $table->unsignedTinyInteger('para')->default(0);
            $table->unsignedTinyInteger('abortus')->default(0);
            $table->date('lmp_date')->comment('HPHT');
            $table->date('edd_date')->comment('HPL');
            $table->enum('status', ['aktif', 'bersalin', 'keguguran', 'dirujuk'])->default('aktif');
            $table->enum('risk_level', ['rendah', 'tinggi', 'sangat_tinggi'])->default('rendah');
            $table->text('history_notes')->nullable()->comment('Riwayat kehamilan sebelumnya');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('anc_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('midwife_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('visit_date');
            $table->unsignedSmallInteger('gestational_age_days')->nullable();
            $table->unsignedSmallInteger('systolic')->nullable();
            $table->unsignedSmallInteger('diastolic')->nullable();
            $table->decimal('weight', 5, 1)->nullable();
            $table->decimal('fundal_height', 4, 1)->nullable()->comment('TFU cm');
            $table->decimal('muac', 4, 1)->nullable()->comment('LILA cm');
            $table->unsignedSmallInteger('fetal_heart_rate')->nullable()->comment('DJJ x/menit');
            $table->string('fetal_presentation', 50)->nullable();
            $table->text('complaint')->nullable();
            $table->text('examination_result')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('action')->nullable();
            $table->text('midwife_notes')->nullable();
            $table->date('next_visit_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('visit_date');
        });

        Schema::create('general_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('midwife_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('exam_date');
            $table->text('complaint')->nullable();
            $table->unsignedSmallInteger('systolic')->nullable();
            $table->unsignedSmallInteger('diastolic')->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->unsignedSmallInteger('respiration')->nullable();
            $table->decimal('temperature', 3, 1)->nullable();
            $table->decimal('weight', 5, 1)->nullable();
            $table->text('examination_result')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('action')->nullable();
            $table->text('midwife_notes')->nullable();
            $table->date('next_visit_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('exam_date');
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('pregnancy_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('midwife_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('delivered_at');
            $table->unsignedSmallInteger('gestational_age_days')->nullable();
            $table->enum('delivery_type', ['spontan', 'sungsang', 'vakum', 'rujuk_sc', 'lainnya'])->default('spontan');
            $table->string('birth_attendant')->nullable();
            $table->text('mother_condition')->nullable();
            $table->text('baby_condition')->nullable();
            $table->text('complications')->nullable();
            $table->text('medical_actions')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('delivered_at');
        });

        Schema::create('postnatal_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('midwife_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('visit_date');
            $table->enum('visit_stage', ['KF1', 'KF2', 'KF3', 'KF4'])->default('KF1');
            $table->unsignedSmallInteger('systolic')->nullable();
            $table->unsignedSmallInteger('diastolic')->nullable();
            $table->decimal('temperature', 3, 1)->nullable();
            $table->text('general_condition')->nullable();
            $table->string('wound_condition')->nullable();
            $table->string('uterine_involution')->nullable();
            $table->string('bleeding')->nullable()->comment('Pemantauan perdarahan / lokia');
            $table->boolean('breastfeeding_counseling')->default(false);
            $table->text('counseling_notes')->nullable();
            $table->date('next_control_date')->nullable();
            $table->text('midwife_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('visit_date');
        });

        Schema::create('family_planning_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('midwife_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('contraception_type', ['pil', 'suntik_1_bulan', 'suntik_3_bulan', 'implan', 'iud', 'kondom', 'lainnya']);
            $table->enum('service_type', ['pemasangan', 'kunjungan_ulang', 'pelepasan', 'ganti_cara'])->default('pemasangan');
            $table->date('service_date');
            $table->date('next_control_date')->nullable();
            $table->date('removal_date')->nullable();
            $table->text('complaint')->nullable();
            $table->text('side_effects')->nullable();
            $table->text('midwife_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('service_date');
        });

        Schema::create('babies', function (Blueprint $table) {
            $table->id();
            $table->string('identity_number', 30)->unique();
            $table->string('name');
            $table->foreignId('mother_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('birth_date');
            $table->enum('gender', ['L', 'P']);
            $table->unsignedSmallInteger('birth_weight')->nullable()->comment('gram');
            $table->decimal('birth_length', 4, 1)->nullable()->comment('cm');
            $table->decimal('head_circumference', 4, 1)->nullable()->comment('cm');
            $table->text('birth_condition')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('baby_checkups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('baby_id')->constrained()->restrictOnDelete();
            $table->foreignId('midwife_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('checkup_date');
            $table->decimal('weight', 5, 2)->nullable()->comment('kg');
            $table->decimal('length', 4, 1)->nullable()->comment('cm');
            $table->decimal('head_circumference', 4, 1)->nullable();
            $table->string('health_condition')->nullable();
            $table->text('complaint')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('growth_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('baby_id')->constrained()->cascadeOnDelete();
            $table->foreignId('baby_checkup_id')->nullable()->constrained()->nullOnDelete();
            $table->date('measured_at');
            $table->unsignedSmallInteger('age_months')->default(0);
            $table->decimal('weight', 5, 2)->nullable();
            $table->decimal('length', 4, 1)->nullable();
            $table->decimal('head_circumference', 4, 1)->nullable();
            $table->text('development_notes')->nullable();
            $table->timestamps();
            $table->index(['baby_id', 'measured_at']);
        });

        Schema::create('vaccines', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('recommended_age_months')->default(0);
            $table->unsignedTinyInteger('total_doses')->default(1);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('immunizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('baby_id')->constrained()->restrictOnDelete();
            $table->foreignId('vaccine_id')->constrained()->restrictOnDelete();
            $table->foreignId('administered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('dose_number')->default(1);
            $table->date('scheduled_date')->nullable();
            $table->date('given_date')->nullable();
            $table->enum('status', ['terjadwal', 'diberikan', 'terlewat', 'ditunda'])->default('terjadwal');
            $table->string('batch_number', 50)->nullable();
            $table->date('next_schedule_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'scheduled_date']);
        });

        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->decimal('price', 12, 0)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('baby_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('midwife_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->enum('status', ['scheduled', 'waiting', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
            $table->unsignedSmallInteger('queue_number')->nullable();
            $table->dateTime('checked_in_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['scheduled_at', 'status']);
        });

        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->foreignId('medicine_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('unit', 30)->default('tablet');
            $table->decimal('purchase_price', 12, 0)->default(0);
            $table->decimal('selling_price', 12, 0)->default(0);
            $table->integer('stock')->default(0);
            $table->unsignedInteger('minimum_stock')->default(10);
            $table->date('expiry_date')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('medicine_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['in', 'out']);
            $table->enum('reason', ['pembelian', 'pemakaian', 'penjualan', 'kedaluwarsa', 'rusak', 'penyesuaian', 'retur'])->default('pembelian');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 0)->default(0);
            $table->date('transaction_date');
            $table->string('batch_number', 50)->nullable();
            $table->date('expiry_date')->nullable();
            $table->nullableMorphs('source');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['type', 'transaction_date']);
        });

        // Obat yang diberikan di pemeriksaan (umum/ANC/nifas/KB) -> memotong stok otomatis
        Schema::create('medicine_usages', function (Blueprint $table) {
            $table->id();
            $table->morphs('usable');
            $table->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('dosage')->nullable();
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('source');
            $table->date('transaction_date');
            $table->decimal('service_total', 12, 0)->default(0);
            $table->decimal('medicine_total', 12, 0)->default(0);
            $table->decimal('discount', 12, 0)->default(0);
            $table->decimal('total', 12, 0)->default(0);
            $table->decimal('paid_amount', 12, 0)->default(0);
            $table->enum('payment_status', ['belum_lunas', 'lunas'])->default('belum_lunas');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['transaction_date', 'payment_status']);
        });

        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->enum('item_type', ['service', 'medicine']);
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 0)->default(0);
            $table->decimal('subtotal', 12, 0)->default(0);
            $table->boolean('stock_deducted')->default(false);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('receipt_number', 40)->unique();
            $table->decimal('amount', 12, 0);
            $table->enum('method', ['tunai', 'transfer']);
            $table->dateTime('paid_at');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        foreach ([
            'payments', 'transaction_items', 'transactions', 'medicine_usages', 'medicine_transactions',
            'medicines', 'suppliers', 'medicine_categories', 'appointments', 'services', 'service_categories',
            'immunizations', 'vaccines', 'growth_records', 'baby_checkups', 'babies', 'family_planning_visits',
            'postnatal_visits', 'deliveries', 'general_examinations', 'anc_visits', 'pregnancies', 'patients', 'settings',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'str_number', 'sip_number', 'is_active']);
        });
    }
};
