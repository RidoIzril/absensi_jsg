<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index()
    {
        $departments = Department::with('workSchedules')
            ->withCount('users')->orderBy('name')->paginate(12);

        return view('departments.index', compact('departments'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:20|unique:departments,code',
            'description' => 'nullable|string|max:255',
            'schedule_mode' => ['required', Rule::in(['single', 'multi'])],
        ]);

        Department::create($data + ['is_active' => true]);

        return back()->with('success', 'Departemen berhasil ditambahkan.');
    }

    public function update(Request $request, Department $department)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($department->id)],
            'description' => 'nullable|string|max:255',
            'schedule_mode' => ['required', Rule::in(['single', 'multi'])],
        ]);

        if ($data['schedule_mode'] === 'single' && !$department->workSchedules()->exists()) {
            return back()->withErrors(['schedule_mode' => 'Buat minimal satu shift reguler terlebih dahulu sebelum memilih Single Shift.'])->withInput();
        }

        $department->update($data);

        return back()->with('success', 'Data dan mode jadwal departemen berhasil diperbarui.');
    }

    public function destroy(Department $department)
    {
        if ($department->users()->exists()) {
            return back()->withErrors(['department' => 'Departemen masih memiliki karyawan.']);
        }

        $department->update(['is_active' => false]);

        return back()->with('success', 'Departemen dinonaktifkan.');
    }
}
