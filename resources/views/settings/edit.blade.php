@extends('layouts.app')
@section('title', 'System Settings')

@section('content')
<form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">@csrf

<div class="card shadow-sm mb-3"><div class="card-header">ISP configuration</div><div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label small">Company name *</label><input name="company_name" value="{{ old('company_name', $setting->company_name) }}" class="form-control form-control-sm" required></div>
    <div class="col-md-3"><label class="form-label small">Email</label><input type="email" name="company_email" value="{{ old('company_email', $setting->company_email) }}" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="form-label small">Contact</label><input name="company_contact" value="{{ old('company_contact', $setting->company_contact) }}" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="form-label small">Support hours</label><input name="support_hours" value="{{ old('support_hours', $setting->support_hours) }}" class="form-control form-control-sm" placeholder="9am–10pm"></div>
    <div class="col-md-4"><label class="form-label small">Website</label><input name="website" value="{{ old('website', $setting->website) }}" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="form-label small">Currency</label><input name="currency_symbol" value="{{ old('currency_symbol', $setting->currency_symbol ?? 'BDT') }}" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="form-label small">VAT %</label><input type="number" step="0.01" name="vat_percent" value="{{ old('vat_percent', $setting->vat_percent ?? 0) }}" class="form-control form-control-sm"></div>
    <div class="col-12"><label class="form-label small">Location</label><textarea name="company_location" rows="2" class="form-control form-control-sm">{{ old('company_location', $setting->company_location) }}</textarea></div>
    <div class="col-md-4"><label class="form-label small">Theme accent</label><input name="theme_accent" value="{{ old('theme_accent', $setting->theme_accent) }}" class="form-control form-control-sm" placeholder="#4f46e5"></div>
    <div class="col-md-8"><label class="form-label small">Logo</label>
        @if($setting->logo_path)<div class="mb-1"><img src="{{ asset('storage/'.$setting->logo_path) }}" height="40" alt="logo"></div>@endif
        <input type="file" name="logo" class="form-control form-control-sm"></div>
</div></div>

<div class="card shadow-sm mb-3"><div class="card-header">Operation mode</div><div class="card-body row g-3">
    <div class="col-md-4"><label class="form-label small">Auth mode *</label>
        <select name="operation_mode" class="form-select form-select-sm">
            <option value="mikrotik" @selected(old('operation_mode', $setting->operation_mode ?? 'mikrotik')==='mikrotik')>MikroTik (local PPP)</option>
            <option value="radius" @selected(old('operation_mode', $setting->operation_mode)==='radius')>RADIUS mode</option>
        </select>
        <div class="form-text">Start with MikroTik mode for PPPoE secrets on the router.</div>
    </div>
    <div class="col-md-2"><label class="form-label small">Grace days</label><input type="number" name="grace_days" value="{{ old('grace_days', $setting->grace_days ?? 0) }}" class="form-control form-control-sm" min="0"></div>
    <div class="col-md-2"><label class="form-label small">Remind before (days)</label><input type="number" name="reminder_days_before" value="{{ old('reminder_days_before', $setting->reminder_days_before ?? 3) }}" class="form-control form-control-sm" min="0"></div>
    <div class="col-md-4 d-flex align-items-end gap-3">
        <div class="form-check"><input type="hidden" name="auto_suspend_on_due" value="0"><input class="form-check-input" type="checkbox" name="auto_suspend_on_due" value="1" id="asd" @checked(old('auto_suspend_on_due', $setting->auto_suspend_on_due ?? true))><label class="form-check-label small" for="asd">Auto suspend on due</label></div>
        <div class="form-check"><input type="hidden" name="auto_enable_on_payment" value="0"><input class="form-check-input" type="checkbox" name="auto_enable_on_payment" value="1" id="aep" @checked(old('auto_enable_on_payment', $setting->auto_enable_on_payment ?? true))><label class="form-check-label small" for="aep">Auto enable on payment</label></div>
    </div>
</div></div>

<div class="card shadow-sm mb-3"><div class="card-header">Email (SMTP)</div><div class="card-body row g-3">
    <div class="col-md-4"><label class="form-label small">Host</label><input name="smtp_host" value="{{ old('smtp_host', $setting->smtp_host) }}" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="form-label small">Port</label><input type="number" name="smtp_port" value="{{ old('smtp_port', $setting->smtp_port) }}" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="form-label small">Encryption</label><select name="smtp_encryption" class="form-select form-select-sm"><option value="">None</option><option value="tls" @selected(old('smtp_encryption', $setting->smtp_encryption)==='tls')>TLS</option><option value="ssl" @selected(old('smtp_encryption', $setting->smtp_encryption)==='ssl')>SSL</option></select></div>
    <div class="col-md-4"><label class="form-label small">From address</label><input type="email" name="smtp_from_address" value="{{ old('smtp_from_address', $setting->smtp_from_address) }}" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="form-label small">Username</label><input name="smtp_username" value="{{ old('smtp_username', $setting->smtp_username) }}" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="form-label small">Password</label><input type="password" name="smtp_password" class="form-control form-control-sm" placeholder="Leave blank to keep"></div>
</div></div>

<div class="card shadow-sm mb-3"><div class="card-header">SMS / Telegram / AI</div><div class="card-body row g-3">
    <div class="col-md-3"><div class="form-check mt-4"><input type="hidden" name="sms_enabled" value="0"><input class="form-check-input" type="checkbox" name="sms_enabled" value="1" id="smsen" @checked(old('sms_enabled', $setting->sms_enabled))><label class="form-check-label" for="smsen">SMS enabled</label></div></div>
    <div class="col-md-3"><label class="form-label small">SMS gateway URL</label><input name="sms_gateway_url" value="{{ old('sms_gateway_url', $setting->sms_gateway_url) }}" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="form-label small">SMS API key</label><input name="sms_api_key" value="{{ old('sms_api_key', $setting->sms_api_key) }}" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="form-label small">SMS sender</label><input name="sms_sender" value="{{ old('sms_sender', $setting->sms_sender) }}" class="form-control form-control-sm"></div>
    <div class="col-md-3"><div class="form-check mt-4"><input type="hidden" name="telegram_enabled" value="0"><input class="form-check-input" type="checkbox" name="telegram_enabled" value="1" id="tgen" @checked(old('telegram_enabled', $setting->telegram_enabled))><label class="form-check-label" for="tgen">Telegram enabled</label></div></div>
    <div class="col-md-5"><label class="form-label small">Bot token</label><input name="telegram_bot_token" value="{{ old('telegram_bot_token', $setting->telegram_bot_token) }}" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="form-label small">Operator chat ID</label><input name="telegram_operator_chat_id" value="{{ old('telegram_operator_chat_id', $setting->telegram_operator_chat_id) }}" class="form-control form-control-sm"></div>
    <div class="col-md-3"><div class="form-check mt-4"><input type="hidden" name="ai_enabled" value="0"><input class="form-check-input" type="checkbox" name="ai_enabled" value="1" id="aien" @checked(old('ai_enabled', $setting->ai_enabled))><label class="form-check-label" for="aien">AI assistant</label></div></div>
    <div class="col-md-3"><label class="form-label small">Provider</label><input name="ai_provider" value="{{ old('ai_provider', $setting->ai_provider) }}" class="form-control form-control-sm" placeholder="openai / gemini"></div>
    <div class="col-md-6"><label class="form-label small">API key</label><input type="password" name="ai_api_key" class="form-control form-control-sm" placeholder="Leave blank to keep"></div>
</div></div>

<div class="card shadow-sm mb-3"><div class="card-header">Subscription / capacity (self-host)</div><div class="card-body row g-3">
    <div class="col-md-3"><label class="form-label small">Plan</label><input name="subscription_plan" value="{{ old('subscription_plan', $setting->subscription_plan) }}" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="form-label small">Renews on</label><input type="date" name="subscription_renews_on" value="{{ old('subscription_renews_on', optional($setting->subscription_renews_on)->format('Y-m-d')) }}" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="form-label small">Max routers</label><input type="number" name="capacity_routers" value="{{ old('capacity_routers', $setting->capacity_routers) }}" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="form-label small">Max users</label><input type="number" name="capacity_users" value="{{ old('capacity_users', $setting->capacity_users) }}" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="form-label small">App connect code</label><input name="app_connect_code" value="{{ old('app_connect_code', $setting->app_connect_code) }}" class="form-control form-control-sm" maxlength="12"></div>
</div></div>

<button class="btn btn-primary">Save all settings</button>
</form>
@endsection
