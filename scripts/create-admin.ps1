<#
Creates a staff account for the admin in the live database, or resets one that is
locked out. Everything secret is typed here, hidden, and is never written to a
file or a command line.

In Supabase, click Connect, choose "Session pooler" and copy the address. Keep
the [YOUR-PASSWORD] or [YOUR-DATABASE-PASSWORD] placeholder in it. Then run, in
your own terminal, from the project folder:

    powershell -ExecutionPolicy Bypass -File scripts\create-admin.ps1
#>
param(
    [string] $Template
)

$ErrorActionPreference = 'Stop'

if (-not $Template) {
    $Template = Read-Host 'Paste the Session pooler address (with the [YOUR-...] placeholder still in it)'
}

$Template = $Template.Trim() -replace '^\s*\w+\s*=\s*', ''
$Template = $Template.Trim().Trim('"').Trim("'")
$Template = $Template -replace '\[YOUR-[A-Z-]*PASSWORD\]', '[YOUR-PASSWORD]'

if ($Template -notmatch '^postgres(ql)?://[^:@/]+:\[YOUR-PASSWORD\]@[^@/]+:5432/\w+') {
    throw 'Paste the session pooler address: it starts with postgresql://, uses port 5432 and still holds the [YOUR-...] placeholder.'
}

$secure = Read-Host 'Database password (hidden)' -AsSecureString
$password = [Net.NetworkCredential]::new('', $secure).Password
if (-not $password) { throw 'No password was typed.' }

$url = $Template.Replace('[YOUR-PASSWORD]', [Uri]::EscapeDataString($password))

# Set for this run only, and put back afterwards. They override .env.
$names = 'DB_URL', 'DB_CONNECTION', 'DB_SSLMODE'
$before = @{}
foreach ($name in $names) { $before[$name] = [Environment]::GetEnvironmentVariable($name) }

try {
    $env:DB_URL = $url
    $env:DB_CONNECTION = 'pgsql'
    $env:DB_SSLMODE = 'require'
    & php (Join-Path $PSScriptRoot '..\artisan') admin:create
    if ($LASTEXITCODE -ne 0) { throw 'No account was saved.' }
} finally {
    foreach ($name in $names) { [Environment]::SetEnvironmentVariable($name, $before[$name]) }
}
