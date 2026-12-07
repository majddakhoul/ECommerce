. (Join-Path $PSScriptRoot 'lib.ps1')

$email = Get-Setting 'DEMO_EMAIL' 'user@example.com'
$password = Get-Setting 'DEMO_PASSWORD' 'password'
$services = 'nginx|app[0-9]+|inventory-service|worker[0-9]+|consumer'
$correlationId = "proof-$([DateTimeOffset]::UtcNow.ToUnixTimeSeconds())-$(Get-Random -Maximum 99999)"
$startNs = Get-NowNs

Write-Host "Logging in as $email"
$token = Invoke-Login $email $password
$auth = @{ Authorization = "Bearer $token"; Accept = 'application/json' }

Write-Host 'Choosing a product that is in stock'
$products = Invoke-RestMethod -Uri "$($script:Api)/products?per_page=20" -Headers $auth
$productId = ($products.data | Where-Object { $_.stock -gt 0 } | Select-Object -First 1).id

Write-Host "Placing one order with X-Correlation-Id: $correlationId"
$orderHeaders = @{ Authorization = "Bearer $token"; Accept = 'application/json'; 'X-Correlation-Id' = $correlationId }
$orderBody = @{ items = @(@{ product_id = $productId; quantity = 1 }) } | ConvertTo-Json -Depth 5
Invoke-RestMethod -Method Post -Uri "$($script:Api)/orders" -Headers $orderHeaders -ContentType 'application/json' -Body $orderBody | Out-Null

$query = "{service=~`"$services`"} |= `"$correlationId`""
Write-Host 'Waiting for the worker to send the mail and for Alloy to ship the logs'

$rows = @()
for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Seconds 2
    $rows = Get-LokiRows (Invoke-LokiQuery $query $startNs)
    if (Test-ServicePresent $rows 'worker') { break }
}

Write-Host ''
Write-Host "Every line that carries $correlationId, oldest first:"
Write-Host ''
Show-Timeline $rows

Write-Host ''
$failed = $false
foreach ($hop in 'nginx', 'app', 'inventory-service', 'worker') {
    if (Test-ServicePresent $rows $hop) {
        Write-Host "  found  $hop"
    } else {
        Write-Host "  MISSING  $hop"
        $failed = $true
    }
}

Write-Host ''
if ($failed) {
    Write-Host 'FAIL: at least one hop did not log the id. See docs/troubleshooting.md.'
    exit 1
}

Write-Host 'PASS: one id followed the request through the edge, the application, gRPC and the queue.'
Write-Host "The same search in Grafana: http://localhost:$($script:GrafanaPort)/d/ecommerce-logs-trace?var-correlation_id=$correlationId"
