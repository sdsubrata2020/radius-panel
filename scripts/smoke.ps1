# Live smoke test: logs in and requests every list page. Usage: .\scripts\smoke.ps1 -Password '...'
param(
    [string]$Base = 'http://127.0.0.1:8088',
    [string]$Email = 'admin@radius.local',
    [Parameter(Mandatory = $true)][string]$Password
)
$ErrorActionPreference = 'Stop'
$s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$page = Invoke-WebRequest "$Base/admin/login" -WebSession $s -UseBasicParsing
$token = [regex]::Match($page.Content, 'name="_token" value="([^"]+)"').Groups[1].Value
Invoke-WebRequest "$Base/admin/login" -Method Post -WebSession $s -UseBasicParsing -Body @{ _token = $token; email = $Email; password = $Password } -MaximumRedirection 5 | Out-Null

$paths = @('dashboard', 'customers', 'customers/create', 'customers/active', 'customers/pending', 'customers/expired', 'customers/closed', 'customers/online', 'customer-search?q=demo',
    'package-change?pop=1', 'pops', 'packages', 'sub-packages', 'onu-information', 'support-home?type=username&value=demo1', 'login-attempts', 'radius-logs',
    'bill-collection?q=demo2', 'payment-history', 'bkash-report', 'balance-log', 'recharge-report', 'income', 'expense', 'income-report', 'expense-report', 'payment-issues', 'settings', 'routers')
$bad = 0
foreach ($p in $paths) {
    try {
        $r = Invoke-WebRequest "$Base/admin/$p" -WebSession $s -UseBasicParsing
        '{0,-45} {1}' -f $p, $r.StatusCode
    } catch {
        $bad++
        '{0,-45} FAIL {1}' -f $p, $_.Exception.Response.StatusCode.value__
    }
}
"failures: $bad"
