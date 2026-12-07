$ErrorActionPreference = 'Stop'

function Get-Setting([string]$Name, [string]$Default) {
    $value = [Environment]::GetEnvironmentVariable($Name)
    if ([string]::IsNullOrEmpty($value)) { return $Default }
    return $value
}

$script:BaseUrl = Get-Setting 'BASE_URL' 'http://localhost:8000'
$script:ApiVersion = Get-Setting 'API_VERSION' 'v6'
$script:Mode = Get-Setting 'MODE' 'async'
$script:LokiPort = Get-Setting 'LOKI_PORT' '3100'
$script:PrometheusPort = Get-Setting 'PROMETHEUS_PORT' '9090'
$script:AlertmanagerPort = Get-Setting 'ALERTMANAGER_PORT' '9093'
$script:GrafanaPort = Get-Setting 'GRAFANA_PORT' '3000'
$script:MailpitPort = Get-Setting 'MAILPIT_UI_PORT' '8025'
$script:Api = "$($script:BaseUrl)/api/$($script:ApiVersion)/$($script:Mode)"
$script:JsonHeaders = @{ Accept = 'application/json' }

function Get-NowNs {
    return [long]([DateTimeOffset]::UtcNow.ToUnixTimeMilliseconds()) * 1000000
}

function Invoke-Login([string]$Email, [string]$Password) {
    $body = @{ email = $Email; password = $Password } | ConvertTo-Json
    $response = Invoke-RestMethod -Method Post -Uri "$($script:Api)/auth/login" -ContentType 'application/json' -Headers $script:JsonHeaders -Body $body
    return $response.data.access_token
}

function Invoke-LokiQuery([string]$Query, [long]$StartNs, [int]$Limit = 500) {
    $uri = "http://localhost:$($script:LokiPort)/loki/api/v1/query_range?query=$([uri]::EscapeDataString($Query))&start=$StartNs&end=$(Get-NowNs)&limit=$Limit&direction=forward"
    return Invoke-RestMethod -Uri $uri
}

function Get-LokiRows($Result) {
    $rows = @()
    foreach ($stream in $Result.data.result) {
        foreach ($entry in $stream.values) {
            try {
                $body = $entry[1] | ConvertFrom-Json
            } catch {
                $body = [pscustomobject]@{ message = $entry[1] }
            }
            $rows += [pscustomobject]@{ Ns = [decimal]$entry[0]; Service = $stream.stream.service; Body = $body }
        }
    }
    return @($rows | Sort-Object Ns)
}

function Show-Timeline($Rows) {
    foreach ($row in $Rows) {
        $when = [DateTimeOffset]::FromUnixTimeMilliseconds([long][math]::Floor($row.Ns / 1000000)).LocalDateTime.ToString('HH:mm:ss.fff')
        $detail = @()
        foreach ($key in 'method', 'path', 'status', 'rpc', 'order_id', 'kind', 'alertname', 'instance') {
            if ($null -ne $row.Body.$key) { $detail += "$key=$($row.Body.$key)" }
        }
        '{0}  {1,-18} {2,-8} {3}  {4}' -f $when, $row.Service, $row.Body.level, $row.Body.message, ($detail -join ' ')
    }
}

function Test-ServicePresent($Rows, [string]$Prefix) {
    return @($Rows | Where-Object { $_.Service -like "$Prefix*" }).Count -gt 0
}
