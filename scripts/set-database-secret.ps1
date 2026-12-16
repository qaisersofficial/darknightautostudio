<#
Stores the Supabase connection string as the BACKUP_DB_URL secret on GitHub and
copies it to the clipboard for Render's DB_URL box. The password is typed here,
hidden, and is never written to a file.

In Supabase, click Connect, choose "Session pooler" and copy the address. Keep
the [YOUR-PASSWORD] or [YOUR-DATABASE-PASSWORD] placeholder in it. Then run, in your own terminal:

    powershell -ExecutionPolicy Bypass -File scripts\set-database-secret.ps1
#>
param(
    [string] $Template,
    # For trying the script out: check the connection, store and copy nothing.
    [switch] $CheckOnly
)

$ErrorActionPreference = 'Stop'

if (-not $Template) {
    $Template = Read-Host 'Paste the Session pooler address (with the [YOUR-...] placeholder still in it)'
}

# Supabase may offer the address as a .env line, and names the placeholder
# [YOUR-PASSWORD] or [YOUR-DATABASE-PASSWORD].
$Template = $Template.Trim() -replace '^\s*\w+\s*=\s*', ''
$Template = $Template.Trim().Trim('"').Trim("'")
$Template = $Template -replace '\[YOUR-[A-Z-]*PASSWORD\]', '[YOUR-PASSWORD]'

if ($Template -match '^postgres(ql)?://[^:@/]+:(?!\[YOUR-PASSWORD\]@)[^@]+@') {
    throw 'That address already holds a password. Paste it with the [YOUR-...] placeholder; the script asks for the password separately, hidden.'
}

if ($Template -notmatch '^postgres(ql)?://[^:@/]+(:\[YOUR-PASSWORD\])?@[^@/]+:5432/\w+') {
    throw 'That is not a session pooler address. It starts with postgresql:// and uses port 5432.'
}

if ($env:SUPABASE_DB_PASSWORD) {
    $password = $env:SUPABASE_DB_PASSWORD
} else {
    $secure = Read-Host 'Database password (hidden)' -AsSecureString
    $password = [Net.NetworkCredential]::new('', $secure).Password
}

if (-not $password) { throw 'No password was typed.' }

# Symbols in a password must be encoded inside an address.
$encoded = [Uri]::EscapeDataString($password)

if ($Template.Contains('[YOUR-PASSWORD]')) {
    $url = $Template.Replace('[YOUR-PASSWORD]', $encoded)
} else {
    $url = $Template -replace '^(postgres(ql)?://[^:@/]+)@', ('$1:' + $encoded.Replace('$', '$$') + '@')
}

if ($url -notmatch '[?&]sslmode=') {
    $separator = if ($url.Contains('?')) { '&' } else { '?' }
    if ($url -match '@(127\.0\.0\.1|localhost):') { $mode = 'prefer' } else { $mode = 'require' }
    $url = "$url${separator}sslmode=$mode"
}

$psql = 'C:\Program Files\PostgreSQL\19\bin\psql.exe'
$env:PGCONNECT_TIMEOUT = '30'
$version = & $psql "--dbname=$url" -X -A -t -c 'show server_version'

if ($LASTEXITCODE -ne 0) { throw 'Could not connect. Check the password and try again.' }

Write-Host "Connected. The server runs PostgreSQL $version."

if ($CheckOnly) { return }

# Passed on standard input, so it never appears in a command line.
$url | & gh secret set BACKUP_DB_URL
if ($LASTEXITCODE -ne 0) { throw 'GitHub did not accept the secret. Run "gh auth status".' }

Set-Clipboard -Value $url
Write-Host 'Saved BACKUP_DB_URL on GitHub.'
Write-Host 'The same address is on your clipboard: paste it into DB_URL on Render, then copy something else.'
