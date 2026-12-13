<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', ['setting' => Setting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'company_contact' => ['nullable', 'string', 'max:30'],
            'company_location' => ['nullable', 'string', 'max:500'],
            'support_hours' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:200'],
            'operation_mode' => ['required', Rule::in(['mikrotik', 'radius'])],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'vat_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'theme_accent' => ['nullable', 'string', 'max:20'],
            'smtp_host' => ['nullable', 'string', 'max:150'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_username' => ['nullable', 'string', 'max:150'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_encryption' => ['nullable', Rule::in(['tls', 'ssl', ''])],
            'smtp_from_address' => ['nullable', 'email', 'max:150'],
            'auto_suspend_on_due' => ['nullable', 'boolean'],
            'auto_enable_on_payment' => ['nullable', 'boolean'],
            'grace_days' => ['nullable', 'integer', 'min:0', 'max:60'],
            'reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:30'],
            'ai_enabled' => ['nullable', 'boolean'],
            'ai_provider' => ['nullable', 'string', 'max:30'],
            'ai_api_key' => ['nullable', 'string', 'max:500'],
            'telegram_enabled' => ['nullable', 'boolean'],
            'telegram_bot_token' => ['nullable', 'string', 'max:200'],
            'telegram_operator_chat_id' => ['nullable', 'string', 'max:60'],
            'sms_enabled' => ['nullable', 'boolean'],
            'sms_gateway_url' => ['nullable', 'string', 'max:255'],
            'sms_api_key' => ['nullable', 'string', 'max:255'],
            'sms_sender' => ['nullable', 'string', 'max:40'],
            'app_connect_code' => ['nullable', 'string', 'max:12'],
            'capacity_routers' => ['nullable', 'integer', 'min:0'],
            'capacity_users' => ['nullable', 'integer', 'min:0'],
            'subscription_plan' => ['nullable', 'string', 'max:60'],
            'subscription_renews_on' => ['nullable', 'date'],
            'logo' => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
        ]);

        foreach ([
            'auto_suspend_on_due', 'auto_enable_on_payment', 'ai_enabled', 'telegram_enabled', 'sms_enabled',
        ] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        $setting = Setting::current();
        if ($request->hasFile('logo')) {
            if ($setting->logo_path) {
                Storage::disk('public')->delete($setting->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }
        unset($data['logo']);
        if (($data['smtp_password'] ?? '') === '') {
            unset($data['smtp_password']);
        }
        if (($data['ai_api_key'] ?? '') === '') {
            unset($data['ai_api_key']);
        }
        $setting->update($data);
        EventLog::record('settings', 'System settings updated');

        return back()->with('success', 'Settings saved.');
    }
}
