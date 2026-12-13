<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\MedicalHistory;
use App\Services\ReportBuilder;
use App\Support\Access;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class PrintController extends Controller
{
    protected function pdf(string $view, array $data, string $filename, string $orientation = 'portrait')
    {
        $data['settings'] = Settings::all();
        $data['printedBy'] = auth()->user()->name;
        $data['logo'] = $this->logoData($data['settings']['practice_logo'] ?? null);

        return Pdf::loadView($view, $data)->setPaper('a4', $orientation)->stream($filename);
    }

    protected function logoData(?string $path): ?string
    {
        if (! $path || ! \Storage::disk('public')->exists($path)) {
            return null;
        }

        return 'data:'.\Storage::disk('public')->mimeType($path).';base64,'.base64_encode(\Storage::disk('public')->get($path));
    }

    public function medicalRecord(Request $request, Patient $patient)
    {
        abort_unless(Access::can('medical_records'), 403);
        activity('rekam_medis')->causedBy(auth()->user())->performedOn($patient)->event('printed')->log('Rekam medis dicetak');

        return $this->pdf('pdf.medical-record', [
            'patient' => $patient,
            'items' => MedicalHistory::for($patient, $request->query('type'), $request->query('from'), $request->query('until')),
            'pregnancies' => $patient->pregnancies()->latest('lmp_date')->get(),
        ], "rekam-medis-{$patient->medical_record_number}.pdf");
    }

    public function invoice(Transaction $transaction)
    {
        abort_unless(Access::can('transactions'), 403);

        return $this->pdf('pdf.invoice', ['t' => $transaction->load(['items', 'patient', 'payments', 'cashier'])],
            str_replace('/', '-', $transaction->invoice_number).'.pdf');
    }

    public function receipt(Payment $payment)
    {
        abort_unless(Access::can('transactions'), 403);

        return $this->pdf('pdf.receipt', ['p' => $payment->load(['transaction.items', 'patient', 'receiver'])],
            str_replace('/', '-', $payment->receipt_number).'.pdf');
    }

    public function report(Request $request, string $format)
    {
        $data = $request->validate([
            'type' => ['required', 'string'],
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
            'service' => ['nullable', 'string', 'max:100'],
        ]);
        $report = ReportBuilder::build($data['type'], $data['from'] ?? null, $data['until'] ?? null, $data['service'] ?? null);
        $name = str($report['title'])->slug().'-'.now()->format('Ymd-His');

        if ($format === 'excel') {
            return response()->streamDownload(function () use ($report) {
                $writer = new Writer;
                $writer->openToFile('php://output');
                $bold = (new Style)->withFontBold(true);
                $writer->addRow(Row::fromValues([Settings::get('practice_name')], $bold));
                $writer->addRow(Row::fromValues([$report['title'].' · '.$report['period']]));
                $writer->addRow(Row::fromValues([]));
                $writer->addRow(Row::fromValues(['No', ...$report['columns']], $bold));
                foreach ($report['rows'] as $i => $row) {
                    $writer->addRow(Row::fromValues([$i + 1, ...$row]));
                }
                $writer->addRow(Row::fromValues([]));
                foreach ($report['summary'] as $k => $v) {
                    $writer->addRow(Row::fromValues([$k, $v], $bold));
                }
                $writer->close();
            }, "$name.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        $view = ['report' => $report, 'settings' => Settings::all(), 'printedBy' => auth()->user()->name, 'logo' => $this->logoData(Settings::get('practice_logo'))];

        if ($format === 'print') {
            return view('pdf.report', [...$view, 'autoPrint' => true]);
        }

        return Pdf::loadView('pdf.report', $view)->setPaper('a4', count($report['columns']) > 6 ? 'landscape' : 'portrait')->download("$name.pdf");
    }
}
