<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Leave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(): View
    {
        return view('hr.leaves.index', [
            'leaves' => Leave::query()->with('employee')->latest('id')->paginate(25),
            'employees' => Employee::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'type' => ['nullable', 'string', 'max:30'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        Leave::query()->create($data + ['status' => 'pending']);

        return back()->with('success', 'Leave request saved.');
    }

    public function update(Request $request, Leave $leave): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['pending', 'approved', 'rejected'])]]);
        $leave->update($data);

        return back()->with('success', 'Leave updated.');
    }
}