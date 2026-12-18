# Uji endpoint API dan web untuk EquipmentController dan CategoryController.
# Catatan: bagian web mengasumsikan branch feat/api-single-endpoint (halaman form
# diproteksi admin). Di branch feat/api-full-consumption, shell form boleh dibuka viewer.
# Jalankan dari root repo saat server aktif:
#   php artisan serve --host=127.0.0.1 --port=8000
#   powershell -NoProfile -ExecutionPolicy Bypass -File .\docs\qa\api-endpoints.ps1

$ErrorActionPreference = 'Stop'

$base = 'http://127.0.0.1:8000'
$tmp = Join-Path $env:TEMP 'kk-endpoints'
New-Item -ItemType Directory -Force -Path $tmp | Out-Null
$bodyFile = Join-Path $tmp 'body.json'
$adminJar = Join-Path $tmp 'admin-web-cookies.txt'
$viewerJar = Join-Path $tmp 'viewer-web-cookies.txt'
Remove-Item $adminJar, $viewerJar -ErrorAction SilentlyContinue

$script:failures = 0
$script:findings = 0

function Check([string]$label, [string]$actual, [string]$expected) {
    if ($actual -eq $expected) {
        Write-Output "[PASS] $label = $actual"
    } else {
        Write-Output "[FAIL] $label = '$actual' (harusnya '$expected')"
        $script:failures++
    }
}

function Api([string]$method, [string]$path, [string]$token, [string]$body) {
    $curlArgs = @('-s', '-o', $bodyFile, '-w', '%{http_code}', '-X', $method, "$base$path", '-H', 'Accept: application/json')
    if ($token) { $curlArgs += @('-H', "Authorization: Bearer $token") }
    if ($body) {
        # Kirim lewat file agar tanda kutip JSON tidak dimangsa PowerShell.
        $requestFile = Join-Path $tmp 'request-body.json'
        [System.IO.File]::WriteAllText($requestFile, $body, (New-Object System.Text.UTF8Encoding($false)))
        $curlArgs += @('-H', 'Content-Type: application/json', '-d', "@$requestFile")
    }

    $status = ((& curl.exe @curlArgs) -join '').Trim()
    $content = if (Test-Path $bodyFile) { Get-Content $bodyFile -Raw } else { '' }
    Remove-Item $bodyFile -ErrorAction SilentlyContinue

    return [pscustomobject]@{ Status = $status; Body = $content }
}

function WebGet([string]$path, [string]$jar) {
    $raw = ((curl.exe -s -o $bodyFile -w '%{http_code} %{redirect_url}' -b $jar "$base$path") -join '').Trim()
    $parts = $raw -split ' ', 2
    $content = if (Test-Path $bodyFile) { Get-Content $bodyFile -Raw } else { '' }
    Remove-Item $bodyFile -ErrorAction SilentlyContinue

    return [pscustomobject]@{
        Status = $parts[0]
        Redirect = if ($parts.Count -gt 1) { $parts[1] } else { '' }
        Body = $content
    }
}

function Get-Csrf([string]$path, [string]$jar) {
    $html = (curl.exe -s -b $jar -c $jar "$base$path") -join "`n"
    $match = [regex]::Match($html, 'name="_token" value="([^"]+)"')
    if (-not $match.Success) { throw "CSRF token tidak ditemukan di $path" }
    return $match.Groups[1].Value
}

function WebLogin([string]$email, [string]$jar) {
    $csrf = Get-Csrf '/login' $jar
    return ((curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' -b $jar -c $jar -X POST "$base/login" `
        --data-urlencode "_token=$csrf" `
        --data-urlencode "email=$email" `
        --data-urlencode 'password=password') -join '').Trim()
}

Write-Output '== Login API =='
$adminLogin = Api 'POST' '/api/login' '' '{"email":"admin@kantor.com","password":"password"}'
Check 'POST /api/login admin' $adminLogin.Status '200'
$adminToken = ($adminLogin.Body | ConvertFrom-Json).access_token

$viewerLogin = Api 'POST' '/api/login' '' '{"email":"viewer@kantor.com","password":"password"}'
Check 'POST /api/login viewer' $viewerLogin.Status '200'
$viewerToken = ($viewerLogin.Body | ConvertFrom-Json).access_token

$categories = Api 'GET' '/api/categories' $adminToken ''
$categoryInUse = ($categories.Body | ConvertFrom-Json).data | Where-Object { $_.equipments_count -gt 0 } | Select-Object -First 1
$categoryId = [string]$categoryInUse.id
$equipments = Api 'GET' '/api/equipments' $adminToken ''
$equipmentId = [string](($equipments.Body | ConvertFrom-Json).data[0].id)

Write-Output ''
Write-Output '== EquipmentController (API) =='
Check 'GET /api/equipments guest' (Api 'GET' '/api/equipments' '' '').Status '401'
Check 'GET /api/equipments viewer' (Api 'GET' '/api/equipments' $viewerToken '').Status '200'
Check 'GET /api/equipments admin' (Api 'GET' '/api/equipments' $adminToken '').Status '200'

$code = 'EP-' + (Get-Date -Format 'HHmmss')
$createBody = '{"category_id":' + $categoryId + ',"code":"' + $code + '","name":"Endpoint Test","status":"aktif"}'
Check 'POST /api/equipments viewer' (Api 'POST' '/api/equipments' $viewerToken $createBody).Status '403'

$created = Api 'POST' '/api/equipments' $adminToken $createBody
Check 'POST /api/equipments admin valid' $created.Status '201'
$newEquipmentId = [string](($created.Body | ConvertFrom-Json).data.id)

Check 'POST /api/equipments kode duplikat' (Api 'POST' '/api/equipments' $adminToken $createBody).Status '422'
Check 'POST /api/equipments field kosong' (Api 'POST' '/api/equipments' $adminToken '{}').Status '422'
Check 'GET /api/equipments/{id} admin' (Api 'GET' "/api/equipments/$newEquipmentId" $adminToken '').Status '200'
Check 'GET /api/equipments/{id} tidak ada' (Api 'GET' '/api/equipments/999999' $adminToken '').Status '404'
Check 'PUT /api/equipments/{id} kode sama' (Api 'PUT' "/api/equipments/$newEquipmentId" $adminToken $createBody).Status '200'
Check 'PUT /api/equipments/{id} viewer' (Api 'PUT' "/api/equipments/$newEquipmentId" $viewerToken '{"name":"Ditolak"}').Status '403'
Check 'DELETE /api/equipments/{id} viewer' (Api 'DELETE' "/api/equipments/$newEquipmentId" $viewerToken '').Status '403'
Check 'DELETE /api/equipments/{id} admin' (Api 'DELETE' "/api/equipments/$newEquipmentId" $adminToken '').Status '200'
Check 'DELETE /api/equipments/{id} ulang' (Api 'DELETE' "/api/equipments/$newEquipmentId" $adminToken '').Status '404'

Write-Output ''
Write-Output '== CategoryController (API) =='
Check 'GET /api/categories guest' (Api 'GET' '/api/categories' '' '').Status '401'
Check 'GET /api/categories viewer' (Api 'GET' '/api/categories' $viewerToken '').Status '200'
Check 'GET /api/categories admin' (Api 'GET' '/api/categories' $adminToken '').Status '200'

$catName = 'Kategori Endpoint ' + (Get-Date -Format 'HHmmss')
$catBody = '{"name":"' + $catName + '"}'
Check 'POST /api/categories viewer' (Api 'POST' '/api/categories' $viewerToken $catBody).Status '403'

$catCreated = Api 'POST' '/api/categories' $adminToken $catBody
Check 'POST /api/categories admin valid' $catCreated.Status '201'
$newCategoryId = [string](($catCreated.Body | ConvertFrom-Json).data.id)

Check 'POST /api/categories nama duplikat' (Api 'POST' '/api/categories' $adminToken $catBody).Status '422'
Check 'PUT /api/categories/{id} admin' (Api 'PUT' "/api/categories/$newCategoryId" $adminToken ($catBody -replace 'Kategori Endpoint', 'Kategori Endpoint Ubah')).Status '200'
Check 'PUT /api/categories/{id} nama duplikat' (Api 'PUT' "/api/categories/$newCategoryId" $adminToken '{"name":"Elektronik & Komputer"}').Status '422'
Check 'DELETE /api/categories/{id} viewer' (Api 'DELETE' "/api/categories/$newCategoryId" $viewerToken '').Status '403'
Check 'DELETE /api/categories/{id} admin' (Api 'DELETE' "/api/categories/$newCategoryId" $adminToken '').Status '200'
Check 'DELETE /api/categories/{id} masih dipakai' (Api 'DELETE' "/api/categories/$categoryId" $adminToken '').Status '409'

Write-Output ''
Write-Output '== Login web untuk halaman =='
Check 'Login web admin' ((WebLogin 'admin@kantor.com' $adminJar) -split ' ')[0] '302'
Check 'Login web viewer' ((WebLogin 'viewer@kantor.com' $viewerJar) -split ' ')[0] '302'

Write-Output ''
Write-Output '== EquipmentController (Web) =='
Check 'GET /equipments guest' ((curl.exe -s -o NUL -w '%{http_code}' "$base/equipments") -join '').Trim() '302'
Check 'GET /equipments admin' (WebGet '/equipments' $adminJar).Status '200'
Check 'GET /equipments viewer' (WebGet '/equipments' $viewerJar).Status '200'
Check 'GET /equipments/create admin' (WebGet '/equipments/create' $adminJar).Status '200'
Check 'GET /equipments/create viewer' (WebGet '/equipments/create' $viewerJar).Status '403'
Check 'GET /equipments/{id} admin' (WebGet "/equipments/$equipmentId" $adminJar).Status '200'
Check 'GET /equipments/{id}/edit admin' (WebGet "/equipments/$equipmentId/edit" $adminJar).Status '200'
Check 'GET /equipments/{id}/edit viewer' (WebGet "/equipments/$equipmentId/edit" $viewerJar).Status '403'

Write-Output ''
Write-Output '== CategoryController (Web) =='
Check 'GET /categories admin' (WebGet '/categories' $adminJar).Status '200'
Check 'GET /categories viewer' (WebGet '/categories' $viewerJar).Status '200'
Check 'GET /categories/create admin' (WebGet '/categories/create' $adminJar).Status '200'
Check 'GET /categories/create viewer' (WebGet '/categories/create' $viewerJar).Status '403'
Check 'GET /categories/{id}/edit admin' (WebGet "/categories/$categoryId/edit" $adminJar).Status '200'
Check 'GET /categories/{id}/edit viewer' (WebGet "/categories/$categoryId/edit" $viewerJar).Status '403'

Write-Output ''
Write-Output '== Investigasi: kategori dengan peralatan yang sudah di-soft-delete =='
$edgeCat = Api 'POST' '/api/categories' $adminToken ('{"name":"Kategori Edge ' + (Get-Date -Format 'HHmmss') + '"}')
$edgeCatId = [string](($edgeCat.Body | ConvertFrom-Json).data.id)
$edgeCode = 'EDGE-' + (Get-Date -Format 'HHmmss')
$edgeEq = Api 'POST' '/api/equipments' $adminToken ('{"category_id":' + $edgeCatId + ',"code":"' + $edgeCode + '","name":"Edge Equipment","status":"aktif"}')
$edgeEqId = [string](($edgeEq.Body | ConvertFrom-Json).data.id)
Api 'DELETE' "/api/equipments/$edgeEqId" $adminToken '' | Out-Null
$edgeDelete = Api 'DELETE' "/api/categories/$edgeCatId" $adminToken ''
$reuse = Api 'POST' '/api/equipments' $adminToken ('{"category_id":' + $categoryId + ',"code":"' + $edgeCode + '","name":"Reuse Setelah Kategori Dihapus","status":"aktif"}')

Write-Output ("DELETE kategori (peralatan hanya soft-deleted) = " + $edgeDelete.Status)
if ($reuse.Status -eq '201') {
    Write-Output '[TEMUAN] Peralatan soft-deleted ikut terhapus permanen oleh cascade kategori; kodenya bisa dipakai ulang.'
    $script:findings++
    Api 'DELETE' ("/api/equipments/" + [string](($reuse.Body | ConvertFrom-Json).data.id)) $adminToken '' | Out-Null
} else {
    Write-Output ("[AMAN] Kode tidak bisa dipakai ulang (status " + $reuse.Status + '); data soft-deleted masih ada.')
}

Write-Output ''
if ($script:failures -eq 0) {
    Write-Output ("SEMUA ENDPOINT MERESPONS SESUAI HARAPAN. Temuan tambahan: " + $script:findings)
} else {
    Write-Output ("GAGAL: " + $script:failures + " pemeriksaan. Temuan tambahan: " + $script:findings)
}

exit $script:failures
