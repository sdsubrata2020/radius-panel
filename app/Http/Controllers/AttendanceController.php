<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $rows = Attendance::query()->with('employee')
            ->when($request->input('date'), fn ($q, $d) => $q->whereDate('date', $d), fn ($q) => $q->whereDate('date', now()))
            ->orderBy('employee_id')->get();

        return view('hr.attendance.index', [
            'rows' => $rows,
            'employees' => Employee::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'status' => ['nullable', 'string', 'max:20'],
        ]);
        Attendance::query()->updateOrCreate(
            ['employee_id' => $data['employee_id'], 'date' => $data['date']],
            $data
        );

        return back()->with('success', 'Attendance recorded.');
    }
}