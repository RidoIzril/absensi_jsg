<?php

namespace App\Http\Controllers;

use App\Models\PayrollRun;
use App\Models\PayrollItem;
use App\Models\User;
use App\Notifications\PayrollFinalizedNotification;
use App\Services\PayrollCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PayrollController extends Controller
{
    public function index()
    {
        $runs = PayrollRun::withCount('items')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(12);

        return view('payroll.index', compact('runs'));
    }

    public function show(PayrollRun $payroll)
    {
        $payroll->load('items');

        return view('payroll.show', compact('payroll'));
    }

    public function components(PayrollRun $payroll)
    {
        $payroll->load([
            'items' => fn ($query) => $query->orderBy('employee_name'),
        ]);

        return view('payroll.components', compact('payroll'));
    }

    /**
     * Export hanya item milik satu periode payroll yang dipilih.
     */
    public function exportExcel(PayrollRun $payroll)
    {
        $items = PayrollItem::query()
            ->where('payroll_run_id', $payroll->id)
            ->orderBy('employee_name')
            ->get();

        abort_if($items->isEmpty(), 404, 'Tidak ada data karyawan untuk periode payroll ini.');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Payroll');

        $periodLabel = \Carbon\Carbon::create($payroll->year, $payroll->month, 1)
            ->locale('id')
            ->translatedFormat('F Y');

        $headers = [
            'No',
            'NIK / Kode Karyawan',
            'Nama Karyawan',
            'Departemen',
            'Gaji Pokok',
            'Tunjangan Jabatan',
            'Lembur',
            'Total Pendapatan',
            'Hari Terjadwal',
            'Hadir',
            'Tidak Hadir',
            'Potongan per Hari',
            'Potongan Ketidakhadiran',
            'BPJS Kesehatan (1%)',
            'BPJS JHT (2%)',
            'Total Potongan',
            'Gaji Bersih',
        ];

        $sheet->mergeCells('A1:Q1');
        $sheet->setCellValue('A1', 'LAPORAN PAYROLL KARYAWAN - JSG');
        $sheet->mergeCells('A2:Q2');
        $sheet->setCellValue('A2', 'Periode: ' . $periodLabel);
        $sheet->mergeCells('A3:Q3');
        $sheet->setCellValue(
            'A3',
            'Status: ' . ($payroll->status === 'finalized' ? 'Final' : 'Draft')
        );

        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($column . '5', $header);
        }

        $row = 6;
        $number = 1;
        foreach ($items as $item) {
            $absenceDeduction = round(
                (float) $item->daily_deduction * (int) $item->absence_days,
                2
            );

            $sheet->fromArray([
                $number++,
                $item->employee_code ?: '-',
                $item->employee_name,
                $item->department_name ?: '-',
                (float) $item->monthly_salary,
                (float) ($item->position_allowance ?? 0),
                (float) ($item->overtime_amount ?? 0),
                (float) $item->gross_salary,
                (int) $item->scheduled_workdays,
                (int) $item->present_days,
                (int) $item->absence_days,
                (float) $item->daily_deduction,
                $absenceDeduction,
                (float) ($item->bpjs_health_deduction ?? 0),
                (float) ($item->bpjs_jht_deduction ?? 0),
                (float) $item->total_deduction,
                (float) $item->net_salary,
            ], null, 'A' . $row);

            $row++;
        }

        $lastDataRow = $row - 1;
        $totalRow = $row;
        $sheet->mergeCells("A{$totalRow}:D{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL');

        foreach (['E', 'F', 'G', 'H', 'M', 'N', 'O', 'P', 'Q'] as $column) {
            $sheet->setCellValue(
                "{$column}{$totalRow}",
                "=SUM({$column}6:{$column}{$lastDataRow})"
            );
        }

        // Format judul dan metadata.
        $sheet->getStyle('A1:Q1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '12304A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('A2:Q3')->getFont()->setItalic(true)->getColor()->setRGB('475569');

        // Format header tabel.
        $sheet->getStyle('A5:Q5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D7E0EA']],
            ],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(34);

        if ($lastDataRow >= 6) {
            $sheet->getStyle("A6:Q{$lastDataRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);

            // Angka rupiah: nilai tetap numerik agar bisa dihitung di Excel.
            $sheet->getStyle("E6:H{$totalRow}")
                ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
            $sheet->getStyle("L6:Q{$totalRow}")
                ->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);-');
            $sheet->getStyle("I6:K{$lastDataRow}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle("A{$totalRow}:Q{$totalRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '12304A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '1D4ED8']],
            ],
        ]);

        $widths = [
            'A' => 6, 'B' => 20, 'C' => 26, 'D' => 22, 'E' => 18, 'F' => 20,
            'G' => 16, 'H' => 20, 'I' => 15, 'J' => 12, 'K' => 15, 'L' => 20,
            'M' => 25, 'N' => 22, 'O' => 18, 'P' => 20, 'Q' => 20,
        ];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->freezePane('A6');
        $sheet->setAutoFilter("A5:Q{$lastDataRow}");
        $sheet->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageSetup()->setFitToPage(true);

        $filename = sprintf(
            'Payroll_%s_%d.xlsx',
            \Illuminate\Support\Str::slug($periodLabel, '_'),
            $payroll->id
        );

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, must-revalidate',
        ]);
    }

    public function updateComponents(Request $request, PayrollRun $payroll)
    {
        abort_if($payroll->status === 'finalized', 403, 'Payroll sudah final dan terkunci.');

        $data = $request->validate([
            'items' => 'required|array',
            'items.*.position_allowance' => 'required|numeric|min:0|max:999999999999.99',
            'items.*.overtime_amount' => 'required|numeric|min:0|max:999999999999.99',
            'items.*.bpjs_health_active' => 'nullable|boolean',
            'items.*.bpjs_employment_active' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($payroll, $data) {
            $locked = PayrollRun::whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status === 'finalized', 403, 'Payroll sudah final dan terkunci.');

            foreach ($data['items'] as $id => $values) {
                $item = $locked->items()->whereKey($id)->first();
                if (!$item) {
                    continue;
                }

                $item->position_allowance = (float) $values['position_allowance'];
                $item->overtime_amount = (float) $values['overtime_amount'];
                $item->bpjs_health_active = (bool) ($values['bpjs_health_active'] ?? false);
                $item->bpjs_employment_active = (bool) ($values['bpjs_employment_active'] ?? false);

                $this->recalculateItem($item);
                $item->save();
            }
        });

        return redirect()->route('payroll.components', $payroll)
            ->with('success', 'Komponen payroll berhasil disimpan.');
    }

    public function generate(Request $request, PayrollCalculator $calculator)
    {
        $data = $request->validate([
            'year' => 'required|integer|min:2000|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ]);

        $existing = PayrollRun::where('year', $data['year'])
            ->where('month', $data['month'])
            ->first();

        if ($existing?->status === 'finalized') {
            return back()->withErrors([
                'payroll' => 'Payroll bulan tersebut sudah difinalisasi dan tidak dapat dibuat ulang.',
            ]);
        }

        DB::transaction(function () use ($data, $calculator, $request, &$run) {
            $run = PayrollRun::firstOrCreate(
                ['year' => $data['year'], 'month' => $data['month']],
                ['status' => 'draft', 'created_by' => $request->user()->id]
            );

            $run->items()->delete();

            User::with(['department', 'workSchedule', 'weeklyShifts.workSchedule'])
                ->where('role', 'karyawan')
                ->where('is_active', true)
                ->orderBy('id')
                ->chunk(100, function ($employees) use ($run, $calculator, $data) {
                    foreach ($employees as $employee) {
                        $result = $calculator->calculate(
                            $employee,
                            (int) $data['year'],
                            (int) $data['month']
                        );

                        $run->items()->create(array_merge($result, [
                            'employee_id' => $employee->id,
                            'employee_name' => $employee->name,
                            'employee_code' => $employee->employee_code,
                            'department_name' => $employee->department?->name,
                        ]));
                    }
                });
        });

        return redirect()->route('payroll.show', $run)
            ->with('success', 'Draft payroll berhasil dihitung untuk satu bulan kalender penuh.');
    }

    public function updateItem(Request $request, PayrollRun $payroll, PayrollItem $item)
    {
        abort_unless($item->payroll_run_id === $payroll->id, 404);
        abort_if($payroll->status === 'finalized', 403, 'Payroll sudah final dan terkunci.');

        $data = $request->validate([
            'overtime_amount' => 'required|numeric|min:0|max:999999999999.99',
        ]);

        $item->overtime_amount = round((float) $data['overtime_amount'], 2);
        $this->recalculateItem($item);
        $item->save();

        return back()->with('success', 'Nominal lembur berhasil diperbarui.');
    }

    private function recalculateItem(PayrollItem $item): void
    {
        $gross = (float) $item->monthly_salary
            + (float) $item->position_allowance
            + (float) $item->overtime_amount;

        $absence = round((float) $item->daily_deduction * (int) $item->absence_days, 2);
        $health = $item->bpjs_health_active
            ? round((float) $item->monthly_salary * .01, 2)
            : 0;
        $jht = $item->bpjs_employment_active
            ? round((float) $item->monthly_salary * .02, 2)
            : 0;

        $item->bpjs_health_deduction = $health;
        $item->bpjs_jht_deduction = $jht;
        $item->total_deduction = $absence + $health + $jht;
        $item->gross_salary = $gross;
        $item->net_salary = max(0, round($gross - $item->total_deduction, 2));
    }

    public function finalize(PayrollRun $payroll)
    {
        DB::transaction(function () use ($payroll) {
            $locked = PayrollRun::whereKey($payroll->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'finalized') {
                return;
            }

            $locked->load('items');

            foreach ($locked->items as $item) {
                $this->recalculateItem($item);
                $item->save();
            }

            $locked->update([
                'status' => 'finalized',
                'finalized_at' => now(),
            ]);

            foreach ($locked->items as $item) {
                $employee = User::find($item->employee_id);
                if ($employee) {
                    $employee->notify(new PayrollFinalizedNotification($item->load('run')));
                }
            }
        });

        return back()->with(
            'success',
            'Payroll difinalisasi. Slip gaji telah tersedia di akun karyawan yang masih terdaftar.'
        );
    }
}
