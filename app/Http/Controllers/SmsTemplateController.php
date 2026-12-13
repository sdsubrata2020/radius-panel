<?php

namespace App\Http\Controllers;

use App\Models\SmsLog;
use App\Models\SmsTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsTemplateController extends Controller
{
    public function index(): View
    {
        return view('comms.sms.index', [
            'templates' => SmsTemplate::query()->orderBy('name')->get(),
            'logs' => SmsLog::query()->latest('id')->limit(30)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:1000'],
            'event_key' => ['nullable', 'string', 'max:40'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        SmsTemplate::query()->create([
            'name' => $data['name'],
            'body' => $data['body'],
            'event_key' => $data['event_key'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Template saved.');
    }

    public function destroy(SmsTemplate $template): RedirectResponse
    {
        $template->delete();

        return back()->with('success', 'Template deleted.');
    }
}