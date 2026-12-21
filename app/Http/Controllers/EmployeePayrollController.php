<?php

namespace App\Http\Controllers;

use App\Models\PayrollItem;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class EmployeePayrollController extends Controller
{
    public function index(Request $request)
    {
        $items = PayrollItem::with('run')
            ->where('employee_id', $request->user()->id)
            ->whereHas('run', fn ($q) => $q->where('status', 'finalized'))
            ->latest('created_at')->paginate(12);

        return view('employee-payroll.index', compact('items'));
    }

    public function slip(Request $request, PayrollItem $item)
    {
        $this->authorizeSlip($request, $item);
        $item->loadMissing('run');

        return view('employee-payroll.slip', compact('item'));
    }

    public function preview(Request $request, PayrollItem $item)
    {
        $this->authorizeSlip($request, $item);
        $item->loadMissing('run');

        $pdf = Pdf::loadView('employee-payroll.pdf', compact('item'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream($this->filename($item));
    }

    public function download(Request $request, PayrollItem $item)
    {
        $this->authorizeSlip($request, $item);
        $item->loadMissing('run');

        $pdf = Pdf::loadView('employee-payroll.pdf', compact('item'))
            ->setPaper('a4', 'portrait');

        return $pdf->download($this->filename($item));
    }

    private function authorizeSlip(Request $request, PayrollItem $item): void
    {
        abort_unless((int) $item->employee_id === (int) $request->user()->id, 403);
        abort_unless($item->run?->status === 'finalized', 404);
    }

    private function filename(PayrollItem $item): string
    {
        return 'Slip-Gaji-'.$item->run->year.'-'.$item->run->month.'-'.$item->employee_code.'.pdf';
    }
}
