<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function index(): View
    {
        return view('hr.payroll.index', [
            'runs' => PayrollRun::query()->withCount('items')->latest('id')->paginate(20),
            'employees' => Employee::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeRun(Request $request): RedirectResponse
    {
        $data = $request->validate(['period' => ['required', 'string', 'max:20']]);
        $run = PayrollRun::query()->create([
            'period' => $data['period'],
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('payroll.show', $run)->with('success', 'Payroll run created.');
    }

    public function show(PayrollRun $run): View
    {
        $run->load(['items.employee']);

        return view('hr.payroll.show', compact('run'));
    }

    public function storeItem(Request $request, PayrollRun $run): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $net = (float) $data['basic_salary'] - (float) ($data['deductions'] ?? 0);
        PayrollItem::query()->create([
            'payroll_run_id' => $run->id,
            'employee_id' => $data['employee_id'],
            'basic_salary' => $data['basic_salary'],
            'deductions' => $data['deductions'] ?? 0,
            'net_pay' => max(0, $net),
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Payslip line added.');
    }
}