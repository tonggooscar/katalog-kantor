# Uji CRUD lewat HTTP terhadap server yang berjalan di http://127.0.0.1:8000
# Catatan: skrip ini untuk branch feat/api-single-endpoint (form web + session).
# Jalankan dari root repo: php artisan serve --host=127.0.0.1 --port=8000
# Lalu: & .\docs\qa\manual-crud.ps1 | Tee-Object docs\qa\manual-crud-raw.txt

$ErrorActionPreference = 'Stop'

$base = 'http://127.0.0.1:8000'
$tmp = Join-Path $env:TEMP 'kk-qa'
New-Item -ItemType Directory -Force -Path $tmp | Out-Null

$adminJar = Join-Path $tmp 'admin-cookies.txt'
$viewerJar = Join-Path $tmp 'viewer-cookies.txt'
Remove-Item $adminJar, $viewerJar -ErrorAction SilentlyContinue

$script:failures = 0

function Check([string]$label, [string]$actual, [string]$expected) {
    if ($actual -eq $expected) {
        Write-Output "[PASS] $label = $actual"
    } else {
        Write-Output "[FAIL] $label = '$actual' (harusnya '$expected')"
        $script:failures++
    }
}

function CheckContains([string]$label, [string]$haystack, [string]$needle) {
    if ($haystack.Contains($needle)) {
        Write-Output "[PASS] $label (mengandung '$needle')"
    } else {
        Write-Output "[FAIL] $label (tidak mengandung '$needle')"
        $script:failures++
    }
}

function CheckNotContains([string]$label, [string]$haystack, [string]$needle) {
    if (-not $haystack.Contains($needle)) {
        Write-Output "[PASS] $label (tidak mengandung '$needle')"
    } else {
        Write-Output "[FAIL] $label (justru mengandung '$needle')"
        $script:failures++
    }
}

function CheckTrue([string]$label, [bool]$condition, [string]$detail) {
    if ($condition) {
        Write-Output "[PASS] $label ($detail)"
    } else {
        Write-Output "[FAIL] $label ($detail)"
        $script:failures++
    }
}

function Get-Csrf([string]$path, [string]$jar) {
    $html = (curl.exe -s -b $jar -c $jar "$base$path") -join "`n"
    $match = [regex]::Match($html, 'name="_token" value="([^"]+)"')
    if (-not $match.Success) {
        throw "CSRF token tidak ditemukan di $path"
    }
    return $match.Groups[1].Value
}

function StatusOf([string]$raw) {
    return (($raw -split ' ', 2)[0]).Trim()
}

function RedirectOf([string]$raw) {
    $parts = $raw -split ' ', 2
    if ($parts.Count -gt 1) { return $parts[1].Trim() }
    return ''
}

Write-Output '== Akses tamu =='
$guestWeb = curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' "$base/equipments"
Check 'Guest web /equipments' (StatusOf $guestWeb) '302'
CheckContains 'Guest web diarahkan ke login' (RedirectOf $guestWeb) '/login'

$guestApi = curl.exe -s -o NUL -w '%{http_code}' -H 'Accept: application/json' "$base/api/equipments"
Check 'Guest API /api/equipments' $guestApi '401'

Write-Output ''
Write-Output '== Login admin =='
$adminLoginCsrf = Get-Csrf '/login' $adminJar
$adminLogin = curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' -b $adminJar -c $adminJar -X POST "$base/login" `
    --data-urlencode "_token=$adminLoginCsrf" `
    --data-urlencode 'email=admin@kantor.com' `
    --data-urlencode 'password=password'
Check 'Login admin' (StatusOf $adminLogin) '302'
CheckContains 'Redirect setelah login' (RedirectOf $adminLogin) '/equipments'

$adminCsrf = Get-Csrf '/equipments' $adminJar

Write-Output ''
Write-Output '== Halaman daftar dan session API =='
$sessionApi = curl.exe -s -o NUL -w '%{http_code}' -b $adminJar -e "$base/equipments" -H 'Accept: application/json' "$base/api/equipments"
Check 'GET /api/equipments dengan session web' $sessionApi '200'

$adminPage = (curl.exe -s -b $adminJar "$base/equipments") -join "`n"
CheckContains 'Halaman daftar punya root fetch' $adminPage 'data-equipment-index'
CheckContains 'Role admin dikirim ke UI' $adminPage 'data-is-admin="1"'
CheckContains 'Script fetch dimuat' $adminPage 'js/equipment-list.js'

$categories = curl.exe -s -b $adminJar -e "$base/equipments" -H 'Accept: application/json' "$base/api/categories" | ConvertFrom-Json
$categoryId = [string]$categories.data[0].id

Write-Output ''
Write-Output '== Create =='
$code = 'QA-' + (Get-Date -Format 'HHmmss')
$create = curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' -b $adminJar -c $adminJar -e "$base/equipments/create" -X POST "$base/equipments" `
    --data-urlencode "_token=$adminCsrf" `
    --data-urlencode "category_id=$categoryId" `
    --data-urlencode "code=$code" `
    --data-urlencode 'name=QA Laptop' `
    --data-urlencode 'status=aktif'
Check 'POST /equipments' (StatusOf $create) '302'

$equipmentId = [regex]::Match((RedirectOf $create), '/equipments/(\d+)').Groups[1].Value
CheckTrue 'ID peralatan baru didapat' ($equipmentId -ne '') "id=$equipmentId"

Write-Output ''
Write-Output '== Kode duplikat =='
$duplicate = curl.exe -s -o NUL -w '%{http_code}' -b $adminJar -c $adminJar -e "$base/equipments/create" -X POST "$base/equipments" `
    --data-urlencode "_token=$adminCsrf" `
    --data-urlencode "category_id=$categoryId" `
    --data-urlencode "code=$code" `
    --data-urlencode 'name=QA Duplikat' `
    --data-urlencode 'status=aktif'
Check 'POST /equipments kode duplikat (redirect balik)' $duplicate '302'

$afterDuplicate = curl.exe -s -b $adminJar -e "$base/equipments" -H 'Accept: application/json' "$base/api/equipments?search=$code" | ConvertFrom-Json
Check 'Jumlah data dengan kode yang sama' ([string]@($afterDuplicate.data).Count) '1'

Write-Output ''
Write-Output '== Update tanpa ganti kode =='
$update = curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' -b $adminJar -c $adminJar -e "$base/equipments/$equipmentId/edit" -X POST "$base/equipments/$equipmentId" `
    --data-urlencode '_method=PUT' `
    --data-urlencode "_token=$adminCsrf" `
    --data-urlencode "category_id=$categoryId" `
    --data-urlencode "code=$code" `
    --data-urlencode 'name=QA Laptop Updated' `
    --data-urlencode 'status=nonaktif'
Check 'PUT /equipments/{id} tanpa ganti kode' (StatusOf $update) '302'
CheckContains 'Redirect ke detail setelah update' (RedirectOf $update) "/equipments/$equipmentId"

$afterUpdate = curl.exe -s -b $adminJar -e "$base/equipments" -H 'Accept: application/json' "$base/api/equipments?search=$code" | ConvertFrom-Json
Check 'Nama setelah update' ([string]@($afterUpdate.data)[0].name) 'QA Laptop Updated'
Check 'Status setelah update' ([string]@($afterUpdate.data)[0].status) 'nonaktif'

Write-Output ''
Write-Output '== Hapus =='
$delete = curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' -b $adminJar -c $adminJar -X POST "$base/equipments/$equipmentId" `
    --data-urlencode '_method=DELETE' `
    --data-urlencode "_token=$adminCsrf"
Check 'DELETE /equipments/{id}' (StatusOf $delete) '302'

$afterDelete = curl.exe -s -b $adminJar -e "$base/equipments" -H 'Accept: application/json' "$base/api/equipments?search=$code" | ConvertFrom-Json
Check 'Data hilang dari daftar setelah hapus' ([string]@($afterDelete.data).Count) '0'

Write-Output ''
Write-Output '== Viewer =='
$viewerLoginCsrf = Get-Csrf '/login' $viewerJar
$viewerLogin = curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' -b $viewerJar -c $viewerJar -X POST "$base/login" `
    --data-urlencode "_token=$viewerLoginCsrf" `
    --data-urlencode 'email=viewer@kantor.com' `
    --data-urlencode 'password=password'
Check 'Login viewer' (StatusOf $viewerLogin) '302'

$viewerCsrf = Get-Csrf '/equipments' $viewerJar
$viewerPage = (curl.exe -s -b $viewerJar "$base/equipments") -join "`n"
CheckContains 'Role viewer dikirim ke UI' $viewerPage 'data-is-admin="0"'
CheckNotContains 'Tombol tambah tidak tampil untuk viewer' $viewerPage '+ Tambah Peralatan'

$viewerPost = curl.exe -s -o NUL -w '%{http_code}' -b $viewerJar -X POST "$base/equipments" `
    --data-urlencode "_token=$viewerCsrf" `
    --data-urlencode "category_id=$categoryId" `
    --data-urlencode 'code=QA-VIEWER-WEB' `
    --data-urlencode 'name=Tidak Boleh' `
    --data-urlencode 'status=aktif'
Check 'Viewer POST web /equipments' $viewerPost '403'

$viewerApiBody = '{"category_id":' + $categoryId + ',"code":"QA-VIEWER-API","name":"Tidak Boleh","status":"aktif"}'
$viewerApiPost = curl.exe -s -o NUL -w '%{http_code}' -X POST "$base/api/equipments" `
    -b $viewerJar `
    -e "$base/equipments" `
    -H "X-CSRF-TOKEN: $viewerCsrf" `
    -H 'Accept: application/json' `
    -H 'Content-Type: application/json' `
    -d $viewerApiBody
Check 'Viewer POST API /api/equipments' $viewerApiPost '403'

Write-Output ''
Write-Output '== Empty state dan logout =='
$empty = curl.exe -s -b $adminJar -e "$base/equipments" -H 'Accept: application/json' "$base/api/equipments?search=ZZZ-TIDAK-ADA-999" | ConvertFrom-Json
Check 'API dengan filter tanpa hasil' ([string]@($empty.data).Count) '0'

$logout = curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' -b $adminJar -c $adminJar -X POST "$base/logout" --data-urlencode "_token=$adminCsrf"
Check 'Logout admin' (StatusOf $logout) '302'

$afterLogout = curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' -b $adminJar "$base/equipments"
Check 'Akses daftar setelah logout' (StatusOf $afterLogout) '302'
CheckContains 'Setelah logout diarahkan ke login' (RedirectOf $afterLogout) '/login'

Write-Output ''
if ($script:failures -eq 0) {
    Write-Output 'SEMUA SKENARIO LULUS'
} else {
    Write-Output ("GAGAL: $script:failures skenario")
}

exit $script:failures
