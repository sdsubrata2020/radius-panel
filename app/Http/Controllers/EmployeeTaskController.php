<?php

namespace App\Http\Controllers;

use App\Models\EmployeeTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeTaskController extends Controller
{
    public function index(): View
    {
        $tasks = EmployeeTask::query()->with(['customer', 'assignee'])->latest('id')->paginate(25);

        return view('support.tasks.index', compact('tasks'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['open', 'in_progress', 'done', 'cancelled'])],
        ]);
        EmployeeTask::query()->create($data + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Task created.');
    }

    public function update(Request $request, EmployeeTask $task): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'done', 'cancelled'])],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);
        $task->update($data);

        return back()->with('success', 'Task updated.');
    }
}