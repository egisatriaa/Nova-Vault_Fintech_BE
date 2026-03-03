$ErrorActionPreference = "Stop"

$baseUrl = "http://127.0.0.1:8080/api"

Write-Host "0. Testing Register..."
$registerPayload = @{
    full_name = "Test User"
    username = "testuser"
    email = "test@domain.com"
    password = "password123"
    pin = "123456"
} | ConvertTo-Json
try {
    Invoke-RestMethod -Uri "$baseUrl/register" -Method Post -Headers @{"Accept"="application/json"} -ContentType "application/json" -Body $registerPayload | Out-Null
    Write-Host "Test user registered successfully."
} catch {
    Write-Host "Test user might already exist."
}

Write-Host "`n1. Testing Login..."
$loginPayload = @{ email = "test@domain.com"; password = "password123" } | ConvertTo-Json
$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession

try {
    $loginResponse = Invoke-RestMethod -Uri "$baseUrl/login" -Method Post -Headers @{"Accept"="application/json"} -ContentType "application/json" -Body $loginPayload -WebSession $session
    Write-Host "Login Success: $($loginResponse.success)"
} catch {
    $msg = $_.Exception.Response.GetResponseStream() | %{ (New-Object IO.StreamReader($_)).ReadToEnd() }
    Write-Host "HTTP ERROR: $msg" -ForegroundColor Red
    throw $_
}

Write-Host "`n2. Testing /api/user..."
$userResponse = Invoke-RestMethod -Uri "$baseUrl/user" -Method Get -Headers @{"Accept"="application/json"} -WebSession $session
Write-Host "User ID: $($userResponse.data.id), Username: $($userResponse.data.username)"

Write-Host "`n3. Testing /api/wallet..."
$walletResponse = Invoke-RestMethod -Uri "$baseUrl/wallet" -Method Get -Headers @{"Accept"="application/json"} -WebSession $session
Write-Host "Initial Balance: $($walletResponse.data.wallet.balance)"

Write-Host "`n4. Testing /api/topup..."
$topupIdempotency = [guid]::NewGuid().ToString()
$topupPayload = @{ amount = 50000; idempotency_key = $topupIdempotency } | ConvertTo-Json
try {
    $topupResponse = Invoke-RestMethod -Uri "$baseUrl/topup" -Method Post -Headers @{"Accept"="application/json"} -ContentType "application/json" -Body $topupPayload -WebSession $session
    Write-Host "Topup Success: $($topupResponse.success), Amount: $($topupResponse.data.transaction.amount)"
} catch {
    $msg = $_.Exception.Response.GetResponseStream() | %{ (New-Object IO.StreamReader($_)).ReadToEnd() }
    Write-Host "HTTP ERROR: $msg" -ForegroundColor Red
    throw $_
}

Write-Host "`n5. Testing /api/wallet (After Topup)..."
$walletResponse2 = Invoke-RestMethod -Uri "$baseUrl/wallet" -Method Get -Headers @{"Accept"="application/json"} -WebSession $session
Write-Host "Balance After Topup: $($walletResponse2.data.wallet.balance)"

Write-Host "`n6. Registering second user for transfer..."
$register2Payload = @{
    full_name = "User Two"
    username = "usertwo"
    email = "two@domain.com"
    password = "password123"
    pin = "654321"
} | ConvertTo-Json
try {
    $regResponse = Invoke-RestMethod -Uri "$baseUrl/register" -Method Post -Headers @{"Accept"="application/json"} -ContentType "application/json" -Body $register2Payload
    $targetAccount = $regResponse.data.user.account_number
    Write-Host "Second user registered with Account Number: $targetAccount"
} catch {
    Write-Host "User might already be registered."
    $targetAccount = "0000000000" # dummy fallback
}

Write-Host "`n7. Testing /api/transfer..."
$transferIdempotency = [guid]::NewGuid().ToString()
$transferPayload = @{ to_account_number = $targetAccount; amount = 15000; idempotency_key = $transferIdempotency; description = "Test transfer" } | ConvertTo-Json
try {
    $transferResponse = Invoke-RestMethod -Uri "$baseUrl/transfer" -Method Post -Headers @{"Accept"="application/json"} -ContentType "application/json" -Body $transferPayload -WebSession $session
    Write-Host "Transfer Success: $($transferResponse.success), Amount: $($transferResponse.data.transaction.amount)"
} catch {
    $msg = $_.Exception.Response.GetResponseStream() | %{ (New-Object IO.StreamReader($_)).ReadToEnd() }
    Write-Host "HTTP ERROR: $msg" -ForegroundColor Red
    throw $_
}

Write-Host "`n8. Testing /api/wallet (After Transfer)..."
$walletResponse3 = Invoke-RestMethod -Uri "$baseUrl/wallet" -Method Get -Headers @{"Accept"="application/json"} -WebSession $session
Write-Host "Balance After Transfer: $($walletResponse3.data.wallet.balance)"

Write-Host "`n9. Testing /api/transactions..."
$transactionsResponse = Invoke-RestMethod -Uri "$baseUrl/transactions" -Method Get -Headers @{"Accept"="application/json"} -WebSession $session
Write-Host "Transactions Count: $($transactionsResponse.data.transactions.Count)"
foreach ($tx in $transactionsResponse.data.transactions) {
    Write-Host "- $($tx.type): $($tx.amount) ($($tx.status))"
}

Write-Host "`nAll tests completed successfully!"
