<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $query = Holiday::query();

        if ($request->filled('year')) {
            $query->whereYear('date', $request->year);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $holidays = $query
            ->orderBy('date')
            ->paginate(10)
            ->withQueryString();

        return view('holidays.index', compact('holidays'));
    }

    public function create()
    {
        return view('holidays.form', [
            'holiday' => new Holiday(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateHoliday($request);

        $validated['created_by'] = auth()->id();

        Holiday::create($validated);

        return redirect()
            ->route('holidays.index')
            ->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function edit(Holiday $holiday)
    {
        return view('holidays.form', compact('holiday'));
    }

    public function update(Request $request, Holiday $holiday)
    {
        $validated = $this->validateHoliday($request, $holiday);

        $holiday->update($validated);

        return redirect()
            ->route('holidays.index')
            ->with('success', 'Data hari libur berhasil diperbarui.');
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();

        return redirect()
            ->route('holidays.index')
            ->with('success', 'Hari libur berhasil dihapus.');
    }

    private function validateHoliday(
        Request $request,
        ?Holiday $holiday = null
    ): array {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'date' => [
                'required',
                'date',
                Rule::unique('holidays', 'date')
                    ->where('type', $request->input('type'))
                    ->ignore($holiday?->id),
            ],
            'type' => [
                'required',
                Rule::in([
                    'nasional',
                    'cuti_bersama',
                    'perusahaan',
                ]),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}