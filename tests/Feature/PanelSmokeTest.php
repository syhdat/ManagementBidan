<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Baby;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FreshDatabasePerClass;
use Tests\TestCase;

/**
 * Membuka setiap halaman panel sebagai setiap role dan memastikan
 * halaman tampil (200) atau ditolak (403) sesuai hak akses.
 */
class PanelSmokeTest extends TestCase
{
    use FreshDatabasePerClass, RefreshDatabase;

    protected bool $seed = true;


    protected function urls(): array
    {
        $patient = Patient::has('ancVisits')->first();
        $baby = Baby::first();
        $tx = Transaction::first();

        $urls = ['/admin', '/admin/kalender', '/admin/antrean', '/admin/laporan', '/admin/pengaturan', '/admin/backup'];
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $urls[] = $resource::getUrl('index');
            if ($resource::hasPage('create')) {
                $urls[] = $resource::getUrl('create');
            }
        }
        $urls[] = \App\Filament\Resources\Patients\PatientResource::getUrl('view', ['record' => $patient]);
        $urls[] = \App\Filament\Resources\Patients\PatientResource::getUrl('edit', ['record' => $patient]);
        $urls[] = \App\Filament\Resources\MedicalRecords\MedicalRecordResource::getUrl('view', ['record' => $patient]);
        $urls[] = \App\Filament\Resources\Babies\BabyResource::getUrl('view', ['record' => $baby]);
        $urls[] = \App\Filament\Resources\Transactions\TransactionResource::getUrl('view', ['record' => $tx]);
        $urls[] = \App\Filament\Resources\AncVisits\AncVisitResource::getUrl('view', ['record' => $patient->ancVisits()->first()]);
        $urls[] = \App\Filament\Resources\AncVisits\AncVisitResource::getUrl('edit', ['record' => $patient->ancVisits()->first()]);
        foreach (array_keys(\App\Services\ReportBuilder::TYPES) as $type) {
            $urls[] = '/admin/laporan?type='.$type;
        }

        return array_map(fn ($u) => str_replace(url('/'), '', $u), $urls);
    }

    public function test_every_page_renders_for_super_admin(): void
    {
        $this->actingAs(User::where('email', 'admin@bidan.test')->first());
        $failures = [];
        foreach ($this->urls() as $url) {
            $status = $this->get($url)->status();
            if ($status !== 200) {
                $failures[] = "$url → $status";
            }
        }
        $this->assertSame([], $failures);
    }

    public function test_roles_only_see_their_modules(): void
    {
        $expect = [
            'bidan@bidan.test' => ['/admin/anc' => 200, '/admin/transaksi' => 403, '/admin/pengguna' => 403, '/admin/obat-masuk' => 403, '/admin/rekam-medis' => 200],
            'resepsionis@bidan.test' => ['/admin/anc' => 403, '/admin/transaksi' => 200, '/admin/antrean' => 200, '/admin/rekam-medis' => 403, '/admin/pengaturan' => 403],
            'farmasi@bidan.test' => ['/admin/pasien' => 403, '/admin/obat' => 200, '/admin/obat-masuk' => 200, '/admin/stok-obat' => 200, '/admin/transaksi' => 403],
        ];
        $failures = [];
        foreach ($expect as $email => $pages) {
            $this->flushSession();
            auth()->forgetGuards();
            $this->actingAs(User::where('email', $email)->first());
            $this->get('/admin')->assertOk();
            foreach ($pages as $url => $code) {
                $got = $this->get($url)->status();
                if ($got !== $code) {
                    $failures[] = "$email $url expected $code got $got";
                }
            }
        }
        $this->assertSame([], $failures);
    }

    public function test_print_and_export_endpoints(): void
    {
        $this->actingAs(User::where('email', 'admin@bidan.test')->first());
        $this->get(route('print.medical-record', Patient::has('ancVisits')->first()))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('print.invoice', Transaction::first()))->assertOk();
        $this->get(route('print.receipt', Payment::first()))->assertOk();
        foreach (array_keys(\App\Services\ReportBuilder::TYPES) as $type) {
            $this->get(route('reports.export', ['format' => 'pdf', 'type' => $type]))->assertOk();
            $this->get(route('reports.export', ['format' => 'print', 'type' => $type]))->assertOk();
        }
        $this->get(route('reports.export', ['format' => 'excel', 'type' => 'revenue']))->assertOk();
    }

    public function test_guest_is_redirected_and_inactive_user_blocked(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get(route('print.invoice', Transaction::first()))->assertRedirect('/admin/login');

        $u = User::where('email', 'farmasi@bidan.test')->first();
        $u->update(['is_active' => false]);
        $this->actingAs($u)->get('/admin')->assertForbidden();
    }

    public function test_appointment_check_in_assigns_queue_number(): void
    {
        $a = Appointment::where('status', 'scheduled')->whereDate('scheduled_at', today())->first();
        $max = Appointment::whereDate('scheduled_at', today())->max('queue_number');
        $a->checkIn();
        $this->assertSame('waiting', $a->fresh()->status);
        $this->assertSame($max + 1, $a->fresh()->queue_number);
    }
}
