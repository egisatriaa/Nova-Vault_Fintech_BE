$ErrorActionPreference = "Stop"
$baseUrl = "http://127.0.0.1:8080/api"

function Test-Endpoint {
    param([string]$Name, [string]$Uri, [string]$Method, [string]$Body, $Session)
    
    Write-Host "========================================="
    Write-Host "TEST: $Name"
    Write-Host "METHOD: $Method $Uri"
    if ($Body) { Write-Host "PAYLOAD: $Body" }
    
    try {
        if ($Method -eq "GET") {
            if ($Session) {
                $resp = Invoke-WebRequest -Uri $Uri -Method Get -Headers @{"Accept"="application/json"} -WebSession $Session
            } else {
                $resp = Invoke-WebRequest -Uri $Uri -Method Get -Headers @{"Accept"="application/json"}
            }
        } else {
            if ($Session) {
                $resp = Invoke-WebRequest -Uri $Uri -Method Post -Headers @{"Accept"="application/json"} -ContentType "application/json" -Body $Body -WebSession $Session
            } else {
                $resp = Invoke-WebRequest -Uri $Uri -Method Post -Headers @{"Accept"="application/json"} -ContentType "application/json" -Body $Body
            }
        }
        Write-Host "STATUS: $($resp.StatusCode)"
        $json = $resp.Content | ConvertFrom-Json | ConvertTo-Json -Depth 10
        Write-Host "RESPONSE: `n$json"
        return $resp.Content | ConvertFrom-Json
    } catch {
        Write-Host "STATUS: $($_.Exception.Response.StatusCode)"
        $errResp = $_.Exception.Response.GetResponseStream() | %{ (New-Object IO.StreamReader($_)).ReadToEnd() }
        $json = $errResp | ConvertFrom-Json | ConvertTo-Json -Depth 10
        Write-Host "RESPONSE: `n$json"
        return $null
    }
}

# Clear DB first
Write-Host "Migrating DB..."
cmd /c "php artisan migrate:fresh --seed --seeder=SystemUserSeeder > NUL"

$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession

# 1. Register Success (Positive)
$regPayload = @{ full_name="User Test 1"; username="usertest1"; email="user1@test.com"; phone="08111111111"; password="password123"; pin="123456" } | ConvertTo-Json
$u1 = Test-Endpoint -Name "1.1 Register Success" -Uri "$baseUrl/register" -Method "POST" -Body $regPayload

# 2. Register Failures (Negative)
$regFail1 = @{ full_name="User Test 2"; username="usertest2"; email="invalid-email"; phone="08111111112"; password="password123"; pin="123456" } | ConvertTo-Json
$null = Test-Endpoint -Name "1.2 Register Invalid Email" -Uri "$baseUrl/register" -Method "POST" -Body $regFail1

# 3. Login 
$loginPayload = @{ email="user1@test.com"; password="password123" } | ConvertTo-Json
$null = Test-Endpoint -Name "2.1 Login Success" -Uri "$baseUrl/login" -Method "POST" -Body $loginPayload -Session $session

# 4. GET Wallet
$null = Test-Endpoint -Name "3.1 Get Wallet" -Uri "$baseUrl/wallet" -Method "GET" -Session $session

# 5. Topup Success
$idemp1 = [guid]::NewGuid().ToString()
$topupPayload = @{ amount=100000; idempotency_key=$idemp1 } | ConvertTo-Json
$null = Test-Endpoint -Name "4.1 Topup Success" -Uri "$baseUrl/topup" -Method "POST" -Body $topupPayload -Session $session

# 6. Topup Negative (Invalid amount)
$idemp2 = [guid]::NewGuid().ToString()
$topupFailPayload = @{ amount="abc"; idempotency_key=$idemp2 } | ConvertTo-Json
$null = Test-Endpoint -Name "4.2 Topup Invalid Amount" -Uri "$baseUrl/topup" -Method "POST" -Body $topupFailPayload -Session $session

# 7. Register 2nd user for transfer
$session2 = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$regPayload2 = @{ full_name="User Target"; username="usertarget"; email="target@test.com"; phone="08222222222"; password="password123"; pin="654321" } | ConvertTo-Json
$u2 = Test-Endpoint -Name "5.0 Register Target User" -Uri "$baseUrl/register" -Method "POST" -Body $regPayload2 -Session $session2
$targetAccount = $u2.data.user.account_number

# 8. Transfer Success
$idemp3 = [guid]::NewGuid().ToString()
$tfPayload = @{ to_account_number=$targetAccount; amount=25000; idempotency_key=$idemp3; description="Bayar utang" } | ConvertTo-Json
$null = Test-Endpoint -Name "5.1 Transfer Success" -Uri "$baseUrl/transfer" -Method "POST" -Body $tfPayload -Session $session

# 9. Transfer Insufficient Balance
$idemp4 = [guid]::NewGuid().ToString()
$tfFailPayload = @{ to_account_number=$targetAccount; amount=9000000; idempotency_key=$idemp4; description="Gagal" } | ConvertTo-Json
$null = Test-Endpoint -Name "5.2 Transfer Insufficient Balance" -Uri "$baseUrl/transfer" -Method "POST" -Body $tfFailPayload -Session $session

# 10. Get Transactions
$null = Test-Endpoint -Name "6.1 Get Transactions" -Uri "$baseUrl/transactions" -Method "GET" -Session $session

Write-Host "DONE"
