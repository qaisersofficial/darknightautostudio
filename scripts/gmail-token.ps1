<#
One-time sign-in that lets the website send email from a Gmail account.

It needs the client ID and client secret of a "Desktop app" OAuth client from
Google Cloud. A browser window opens; sign in with the sending account and
allow "Send email on your behalf". The refresh token is copied to the
clipboard for Render's GOOGLE_REFRESH_TOKEN box. It is never printed or saved.

    powershell -ExecutionPolicy Bypass -File scripts\gmail-token.ps1
#>
$ErrorActionPreference = 'Stop'

function ConvertTo-UrlBase64([byte[]] $Bytes) {
    [Convert]::ToBase64String($Bytes).TrimEnd('=').Replace('+', '-').Replace('/', '_')
}

function New-RandomText {
    $bytes = New-Object byte[] 48
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    ConvertTo-UrlBase64 $bytes
}

$clientId = (Read-Host 'Client ID').Trim()
$secure = Read-Host 'Client secret (hidden)' -AsSecureString
$clientSecret = [Net.NetworkCredential]::new('', $secure).Password.Trim()

if (-not $clientId -or -not $clientSecret) { throw 'Both the client ID and the client secret are needed.' }

$verifier = New-RandomText
$challenge = ConvertTo-UrlBase64 ([Security.Cryptography.SHA256]::Create().ComputeHash([Text.Encoding]::ASCII.GetBytes($verifier)))
$state = New-RandomText

$listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 0)
$listener.Start()

try {
    $redirect = "http://127.0.0.1:$($listener.LocalEndpoint.Port)"
    $query = @{
        client_id             = $clientId
        redirect_uri          = $redirect
        response_type         = 'code'
        scope                 = 'https://www.googleapis.com/auth/gmail.send'
        access_type           = 'offline'
        prompt                = 'consent'
        state                 = $state
        code_challenge        = $challenge
        code_challenge_method = 'S256'
    }
    $address = 'https://accounts.google.com/o/oauth2/v2/auth?' + (($query.GetEnumerator() | ForEach-Object { "$($_.Key)=$([Uri]::EscapeDataString($_.Value))" }) -join '&')

    Write-Host 'Opening your browser. If it does not open, visit:'
    Write-Host $address
    Start-Process $address

    $code = $null
    $deadline = (Get-Date).AddMinutes(5)

    while (-not $code) {
        while (-not $listener.Pending()) {
            if ((Get-Date) -gt $deadline) { throw 'No answer from the browser within 5 minutes.' }
            Start-Sleep -Milliseconds 200
        }

        $client = $listener.AcceptTcpClient()
        $client.ReceiveTimeout = 5000
        try {
            $stream = $client.GetStream()
            $line = [IO.StreamReader]::new($stream).ReadLine()

            if ($line -match '^GET /\?(\S+) ') {
                $answer = @{}
                foreach ($pair in $Matches[1].Split('&')) {
                    $name, $value = $pair.Split('=', 2)
                    $answer[$name] = [Uri]::UnescapeDataString([string] $value)
                }

                if ($answer.state -cne $state) { continue }
                if ($answer.error) { throw "Google refused: $($answer.error)" }
                $code = $answer.code
            }

            $page = [Text.Encoding]::UTF8.GetBytes("HTTP/1.1 200 OK`r`nContent-Type: text/plain`r`nConnection: close`r`n`r`nDone. You can close this tab and go back to the terminal.")
            $stream.Write($page, 0, $page.Length)
        } finally {
            $client.Close()
        }
    }
} finally {
    $listener.Stop()
}

$tokens = Invoke-RestMethod -Method Post -Uri 'https://oauth2.googleapis.com/token' -Body @{
    client_id     = $clientId
    client_secret = $clientSecret
    code          = $code
    code_verifier = $verifier
    redirect_uri  = $redirect
    grant_type    = 'authorization_code'
}

if (-not $tokens.refresh_token) { throw 'Google sent no refresh token. Run the script again.' }

Set-Clipboard -Value $tokens.refresh_token
Write-Host 'Done. The refresh token is on your clipboard: paste it into GOOGLE_REFRESH_TOKEN on Render, then copy something else.'
