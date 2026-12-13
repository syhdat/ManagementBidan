<?php

namespace Tests\Feature;

use App\Models\AncVisit;
use App\Models\GeneralExamination;
use App\Models\Medicine;
use App\Models\MedicineTransaction;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Pregnancy;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Obstetrics;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\FreshDatabasePerClass;
use Tests\TestCase;

class DomainRulesTest extends TestCase
{
    use FreshDatabasePerClass, RefreshDatabase {
        FreshDatabasePerClass::setUp as setUpFreshDatabase;
    }

    protected function setUp(): void
    {
        $this->setUpFreshDatabase();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        $this->actingAs(User::where('email', 'bidan@bidan.test')->first());
    }

    protected function medicine(int $stock = 20): Medicine
    {
        $m = Medicine::create(['code' => 'T-'.uniqid(), 'name' => 'Obat uji', 'unit' => 'tablet', 'selling_price' => 1000, 'purchase_price' => 500, 'minimum_stock' => 5]);
        MedicineTransaction::create(['medicine_id' => $m->id, 'type' => 'in', 'reason' => 'pembelian', 'quantity' => $stock, 'transaction_date' => today(), 'expiry_date' => today()->addYear()]);

        return $m->fresh();
    }

    public function test_medical_record_numbers_are_unique_and_sequential(): void
    {
        $a = Patient::create(['name' => 'A']);
        $b = Patient::create(['name' => 'B']);
        $prefix = Settings::get('mrn_prefix').'-'.now()->format('ym').'-';
        $this->assertSame($prefix.'0001', $a->medical_record_number);
        $this->assertSame($prefix.'0002', $b->medical_record_number);
        $b->delete(); // soft delete: nomor tidak boleh dipakai ulang
        $this->assertSame($prefix.'0003', Patient::create(['name' => 'C'])->medical_record_number);
    }

    public function test_edd_and_gestational_age_are_computed(): void
    {
        $p = Patient::create(['name' => 'Ibu']);
        $preg = Pregnancy::create(['patient_id' => $p->id, 'lmp_date' => '2026-01-01']);
        $this->assertSame('2026-10-08', $preg->edd_date->toDateString());
        $visit = AncVisit::create(['pregnancy_id' => $preg->id, 'visit_date' => '2026-03-12']);
        $this->assertSame(70, $visit->gestational_age_days);
        $this->assertSame($p->id, $visit->patient_id);
        $this->assertSame('10 mgg 0 hr', Obstetrics::format(70));
    }

    public function test_medicine_usage_deducts_and_restores_stock(): void
    {
        $m = $this->medicine(20);
        $exam = GeneralExamination::create(['patient_id' => Patient::create(['name' => 'X'])->id, 'exam_date' => today()]);
        $usage = $exam->medicineUsages()->create(['medicine_id' => $m->id, 'quantity' => 6]);
        $this->assertSame(14, $m->fresh()->stock);
        $usage->update(['quantity' => 10]);
        $this->assertSame(10, $m->fresh()->stock);
        $usage->delete();
        $this->assertSame(20, $m->fresh()->stock);
    }

    public function test_stock_cannot_go_negative(): void
    {
        $m = $this->medicine(3);
        $this->expectException(ValidationException::class);
        MedicineTransaction::create(['medicine_id' => $m->id, 'type' => 'out', 'reason' => 'pemakaian', 'quantity' => 4, 'transaction_date' => today()]);
    }

    public function test_transaction_totals_payment_status_and_stock(): void
    {
        $m = $this->medicine(10);
        $t = Transaction::create(['patient_id' => Patient::create(['name' => 'Y'])->id, 'discount' => 5000]);
        $this->assertStringStartsWith('INV/', $t->invoice_number);
        $t->items()->create(['item_type' => 'service', 'description' => 'ANC', 'quantity' => 1, 'unit_price' => 50000]);
        $t->items()->create(['item_type' => 'medicine', 'medicine_id' => $m->id, 'description' => 'Obat', 'quantity' => 3, 'unit_price' => 1000]);
        $t->refresh();
        $this->assertSame(48000, $t->total);
        $this->assertSame(7, $m->fresh()->stock);

        Payment::create(['transaction_id' => $t->id, 'amount' => 20000, 'method' => 'tunai']);
        $this->assertSame('belum_lunas', $t->fresh()->payment_status);
        Payment::create(['transaction_id' => $t->id, 'amount' => 28000, 'method' => 'transfer']);
        $this->assertSame('lunas', $t->fresh()->payment_status);
    }

    public function test_changes_to_medical_records_are_audited(): void
    {
        $p = Patient::create(['name' => 'Z']);
        $exam = GeneralExamination::create(['patient_id' => $p->id, 'exam_date' => today(), 'diagnosis' => 'A']);
        $exam->update(['diagnosis' => 'B']);
        $log = \Spatie\Activitylog\Models\Activity::where('subject_type', GeneralExamination::class)->where('event', 'updated')->latest('id')->first();
        $this->assertSame('rekam_medis', $log->log_name);
        $this->assertSame('A', $log->properties['old']['diagnosis']);
        $this->assertSame(auth()->id(), $log->causer_id);
    }
}
