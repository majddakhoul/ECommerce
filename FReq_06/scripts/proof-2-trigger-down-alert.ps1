. (Join-Path $PSScriptRoot 'lib.ps1')

$adminEmail = Get-Setting 'ADMIN_EMAIL' 'admin@example.com'
$adminPassword = Get-Setting 'ADMIN_PASSWORD' 'password'
$target = Get-Setting 'TARGET' 'app2'
$waitSeconds = [int](Get-Setting 'WAIT_SECONDS' '150')
$startNs = Get-NowNs

$token = Invoke-Login $adminEmail $adminPassword
$auth = @{ Authorization = "Bearer $token"; Accept = 'application/json' }

function Get-FiringNames {
    $feed = Invoke-RestMethod -Uri "$($script:Api)/admin/alerts?limit=20" -Headers $auth
    return @($feed.data.firing | ForEach-Object { "$($_.alertname)/$($_.instance)" })
}

Write-Host "Stopping $target to trigger ServiceDown (it fires after 30 seconds of failed scrapes)"
docker compose stop $target

$expected = "ServiceDown/$target"
$fired = @()
for ($i = 0; $i -lt [math]::Floor($waitSeconds / 5); $i++) {
    Start-Sleep -Seconds 5
    $fired = Get-FiringNames
    if ($fired -contains $expected) { break }
    Write-Host '  not firing yet'
}

Write-Host ''
Write-Host 'Prometheus alerts:'
$prometheus = Invoke-RestMethod -Uri "http://localhost:$($script:PrometheusPort)/api/v1/alerts"
foreach ($alert in $prometheus.data.alerts) { Write-Host "   $($alert.state) $($alert.labels.alertname) $($alert.labels.instance)" }

Write-Host ''
Write-Host "Alertmanager (http://localhost:$($script:AlertmanagerPort)) holds:"
$manager = Invoke-RestMethod -Uri "http://localhost:$($script:AlertmanagerPort)/api/v2/alerts"
foreach ($alert in $manager) { Write-Host "   $($alert.status.state) $($alert.labels.alertname) $($alert.labels.instance)" }

Write-Host ''
Write-Host "Admin feed (GET $($script:Api)/admin/alerts), firing now: $($fired -join ', ')"

Write-Host ''
Write-Host 'The application log (Loki):'
Show-Timeline (Get-LokiRows (Invoke-LokiQuery '{service=~"app[0-9]+"} |= "alert firing"' $startNs))

$result = 0
Write-Host ''
if ($fired -contains $expected) {
    Write-Host "PASS: ServiceDown for $target reached the admin feed and the log."
} else {
    Write-Host "FAIL: ServiceDown for $target did not arrive within $waitSeconds seconds."
    $result = 1
}

Write-Host ''
Write-Host "Alert mail in Mailpit (http://localhost:$($script:MailpitPort)):"
$mails = 0
for ($i = 0; $i -lt 12; $i++) {
    try {
        $found = Invoke-RestMethod -Uri "http://localhost:$($script:MailpitPort)/api/v1/search?query=ServiceDown"
        $mails = @($found.messages).Count
    } catch {
        $mails = 0
    }
    if ($mails -gt 0) { break }
    Start-Sleep -Seconds 5
}
if ($mails -gt 0) {
    Write-Host "  $mails mail(s) about ServiceDown reached Mailpit."
} else {
    Write-Host '  No ServiceDown mail in Mailpit. The email receiver may be off, see docs/alerting.md.'
}

Write-Host ''
Write-Host "Starting $target again"
docker compose start $target

Write-Host 'Waiting for the alert to resolve'
for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Seconds 5
    if (-not ((Get-FiringNames) -contains $expected)) {
        Write-Host 'Resolved.'
        break
    }
}

exit $result
