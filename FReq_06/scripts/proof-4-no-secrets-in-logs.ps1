. (Join-Path $PSScriptRoot 'lib.ps1')

$stamp = "$([DateTimeOffset]::UtcNow.ToUnixTimeSeconds())-$(Get-Random -Maximum 99999)"
$email = "proof-$stamp@example.com"
$password = "Pw-$stamp-Zq7"
$correlationId = "proof4-$stamp"
$startNs = Get-NowNs
$headers = @{ Accept = 'application/json'; 'X-Correlation-Id' = $correlationId }

Write-Host "Registering $email with a password nobody else uses"
$registerBody = @{ name = "Proof $stamp"; email = $email; password = $password; password_confirmation = $password } | ConvertTo-Json
Invoke-RestMethod -Method Post -Uri "$($script:Api)/auth/register" -Headers $headers -ContentType 'application/json' -Body $registerBody | Out-Null

Write-Host 'Logging in and using the token once'
$loginBody = @{ email = $email; password = $password } | ConvertTo-Json
$login = Invoke-RestMethod -Method Post -Uri "$($script:Api)/auth/login" -Headers $headers -ContentType 'application/json' -Body $loginBody
$token = $login.data.access_token

$meHeaders = @{ Authorization = "Bearer $token"; Accept = 'application/json'; 'X-Correlation-Id' = $correlationId }
Invoke-RestMethod -Uri "$($script:Api)/auth/me" -Headers $meHeaders | Out-Null

Write-Host 'Waiting for the logs to reach Loki'
Start-Sleep -Seconds 8

$control = @(Get-LokiRows (Invoke-LokiQuery "{service=~`".+`"} |= `"$correlationId`"" $startNs)).Count
$passwordHits = @(Get-LokiRows (Invoke-LokiQuery "{service=~`".+`"} |= `"$password`"" $startNs)).Count
$tokenHits = @(Get-LokiRows (Invoke-LokiQuery "{service=~`".+`"} |= `"$token`"" $startNs)).Count

Write-Host ''
Write-Host "  lines written for these three requests (control): $control"
Write-Host "  lines containing the password:                    $passwordHits"
Write-Host "  lines containing the token:                       $tokenHits"
Write-Host ''

if ($control -eq 0) {
    Write-Host 'INCONCLUSIVE: the control search found nothing, so Loki is not receiving logs yet.'
    exit 2
}

if ($passwordHits -eq 0 -and $tokenHits -eq 0) {
    Write-Host 'PASS: the requests were logged, and neither the password nor the token appears anywhere.'
    exit 0
}

Write-Host 'FAIL: a secret reached the logs.'
exit 1
