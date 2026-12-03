<?php
session_start();

function redirectYudisiumForm(string $type, string $message, array $uploadedPaths = []): void
{
    foreach ($uploadedPaths as $path) {
        if (is_file($path) && !unlink($path)) {
            error_log('Gagal membersihkan berkas yudisium sementara: ' . $path);
        }
    }

    $_SESSION['yudisium_message'] = [
        'type' => $type,
        'text' => $message
    ];
    header('Location: form-yudisium.php');
    exit;
}

function bindAndExecuteYudisiumInsert(mysqli_stmt $statement, array $values): bool
{
    $values = array_values($values);
    $parameters = [str_repeat('s', count($values))];
    foreach ($values as $index => $value) {
        $parameters[] = &$values[$index];
    }

    return call_user_func_array([$statement, 'bind_param'], $parameters)
        && mysqli_stmt_execute($statement);
}

function isValidYudisiumDate(string $date): bool
{
    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsedDate !== false && $parsedDate->format('Y-m-d') === $date;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

$sessionToken = $_SESSION['yudisium_csrf_token'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';
if (!is_string($sessionToken) || !is_string($submittedToken)
    || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    redirectYudisiumForm('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba kembali.');
}

$requiredFields = [
    'email',
    'nomor_urut_ta',
    'nama_mahasiswa',
    'nim',
    'nik',
    'tempat_tanggal_lahir',
    'jenis_kelamin',
    'no_hp',
    'judul_ta',
    'judul_ta_inggris',
    'tanggal_masuk',
    'tanggal_sidang',
    'ipk',
    'dosen_penguji_1',
    'dosen_penguji_2',
    'nama_ortu',
    'alamat_ortu',
    'pekerjaan_ortu',
    'alamat_yogyakarta'
];
$input = [];
foreach ($requiredFields as $field) {
    $value = $_POST[$field] ?? null;
    if (!is_string($value) || trim($value) === '') {
        redirectYudisiumForm('error', 'Mohon lengkapi semua data wajib pada formulir.');
    }
    $input[$field] = trim($value);
}

$optionalTextFields = [
    'dosen_pa',
    'dosen_pembimbing',
    'ketua_sidang',
    'sekolah_asal'
];
foreach ($optionalTextFields as $field) {
    $value = $_POST[$field] ?? '';
    if (!is_string($value)) {
        redirectYudisiumForm('error', 'Format data formulir tidak valid.');
    }
    $input[$field] = trim($value) === '' ? null : trim($value);
}

foreach (['jumlah_sks', 'skor_toefl', 'jumlah_pembimbing_ta'] as $field) {
    $value = $_POST[$field] ?? '';
    if (!is_string($value)) {
        redirectYudisiumForm('error', 'Format data formulir tidak valid.');
    }

    $value = trim($value);
    if ($value === '') {
        $input[$field] = null;
        continue;
    }

    $integer = filter_var($value, FILTER_VALIDATE_INT);
    if ($integer === false || $integer < 0
        || ($field === 'jumlah_pembimbing_ta' && $integer < 1)) {
        redirectYudisiumForm('error', 'Nilai jumlah SKS, skor TOEFL, atau jumlah pembimbing tidak valid.');
    }
    $input[$field] = $integer;
}

if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)
    || !preg_match('/^[0-9]{1,20}$/D', $input['nim'])
    || !in_array($input['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)
    || !isValidYudisiumDate($input['tanggal_masuk'])
    || !isValidYudisiumDate($input['tanggal_sidang'])
    || !is_numeric($input['ipk'])
    || (float) $input['ipk'] < 0
    || (float) $input['ipk'] > 4
    || (float) $input['ipk'] !== round((float) $input['ipk'], 2)) {
    redirectYudisiumForm('error', 'Email, NIM, tanggal, jenis kelamin, atau IPK tidak valid.');
}

if (($_POST['pernyataan_setuju'] ?? '') !== '1') {
    redirectYudisiumForm('error', 'Persetujuan pengajuan wajib dicentang.');
}

$fileFields = [
    'berkas_pendaftaran',
    'berkas_penyelesaian_laporan',
    'berkas_pengesahan',
    'berkas_bebas_lab',
    'berkas_transkrip',
    'berkas_foto',
    'berkas_ijazah_slta',
    'berkas_akta',
    'berkas_bebas_pustaka_pusat',
    'berkas_bebas_pustaka_jurusan',
    'berkas_toefl',
    'berkas_ktp',
    'berkas_penunjukan_pembimbing'
];
$uploadDirectory = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'berkas');
if ($uploadDirectory === false || !is_writable($uploadDirectory)) {
    error_log('Direktori berkas yudisium tidak tersedia atau tidak dapat ditulisi.');
    redirectYudisiumForm('error', 'Berkas belum dapat diproses. Silakan hubungi administrator.');
}

$fileInfo = finfo_open(FILEINFO_MIME_TYPE);
if ($fileInfo === false) {
    error_log('Ekstensi fileinfo tidak tersedia untuk validasi berkas yudisium.');
    redirectYudisiumForm('error', 'Berkas belum dapat diproses. Silakan hubungi administrator.');
}

$uploadedPaths = [];
$uploadedNames = [];
foreach ($fileFields as $field) {
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        finfo_close($fileInfo);
        redirectYudisiumForm('error', 'Pastikan semua berkas persyaratan sudah dipilih dan berhasil diunggah.', $uploadedPaths);
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    $fileSize = $file['size'] ?? 0;
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)
        || !is_int($fileSize) || $fileSize < 1 || $fileSize > 1024 * 1024
        || strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'pdf'
        || finfo_file($fileInfo, $temporaryPath) !== 'application/pdf') {
        finfo_close($fileInfo);
        redirectYudisiumForm('error', 'Setiap berkas wajib berupa PDF dan berukuran maksimal 1 MB.', $uploadedPaths);
    }

    $storedName = 'yudisium_' . $input['nim'] . '_' . bin2hex(random_bytes(16)) . '.pdf';
    $storedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $storedName;
    if (!move_uploaded_file($temporaryPath, $storedPath)) {
        finfo_close($fileInfo);
        redirectYudisiumForm('error', 'Berkas gagal disimpan. Silakan coba kembali.', $uploadedPaths);
    }

    $uploadedNames[$field] = $storedName;
    $uploadedPaths[] = $storedPath;
}
finfo_close($fileInfo);

include __DIR__ . DIRECTORY_SEPARATOR . 'koneksi.php';
if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    error_log('Koneksi database tidak tersedia saat menyimpan pendaftaran yudisium.');
    redirectYudisiumForm('error', 'Data belum dapat dikirim. Silakan hubungi administrator.', $uploadedPaths);
}

$formFields = [
    'email',
    'nomor_urut_ta',
    'nama_mahasiswa',
    'nim',
    'nik',
    'tempat_tanggal_lahir',
    'jenis_kelamin',
    'no_hp',
    'judul_ta',
    'judul_ta_inggris',
    'tanggal_masuk',
    'tanggal_sidang',
    'ipk',
    'jumlah_sks',
    'skor_toefl',
    'dosen_pa',
    'jumlah_pembimbing_ta',
    'dosen_pembimbing',
    'ketua_sidang',
    'dosen_penguji_1',
    'dosen_penguji_2',
    'sekolah_asal',
    'nama_ortu',
    'alamat_ortu',
    'pekerjaan_ortu',
    'alamat_yogyakarta',
    'persetujuan',
    'berkas_pendaftaran',
    'berkas_penyelesaian_laporan',
    'berkas_pengesahan',
    'berkas_bebas_lab',
    'berkas_transkrip',
    'berkas_foto',
    'berkas_ijazah_slta',
    'berkas_akta',
    'berkas_bebas_pustaka_pusat',
    'berkas_bebas_pustaka_jurusan',
    'berkas_toefl',
    'berkas_ktp',
    'berkas_penunjukan_pembimbing'
];
$input['persetujuan'] = 1;
$formValues = [];
foreach ($formFields as $field) {
    $formValues[] = array_key_exists($field, $uploadedNames)
        ? $uploadedNames[$field]
        : $input[$field];
}

$transactionStarted = false;
try {
    mysqli_begin_transaction($koneksi);
    $transactionStarted = true;

    $freeLibraryDocuments = $uploadedNames['berkas_bebas_pustaka_pusat'] . ','
        . $uploadedNames['berkas_bebas_pustaka_jurusan'];
    $summaryStatement = mysqli_prepare(
        $koneksi,
        'INSERT INTO pendaftaran_yudisium
            (nim, nama_mahasiswa, ipk, tgl_lulus_sidang, berkas_bebas_pustaka, berkas_ijazah_terakhir)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $summaryValues = [
        $input['nim'],
        $input['nama_mahasiswa'],
        $input['ipk'],
        $input['tanggal_sidang'],
        $freeLibraryDocuments,
        $uploadedNames['berkas_ijazah_slta']
    ];
    if (!$summaryStatement || !bindAndExecuteYudisiumInsert($summaryStatement, $summaryValues)) {
        throw new mysqli_sql_exception('Gagal menyimpan ringkasan pendaftaran yudisium.');
    }

    array_unshift($formFields, 'ringkasan_id');
    array_unshift($formValues, mysqli_insert_id($koneksi));
    $quotedFields = '`' . implode('`,`', $formFields) . '`';
    $placeholders = implode(',', array_fill(0, count($formFields), '?'));
    $formStatement = mysqli_prepare(
        $koneksi,
        "INSERT INTO pendaftaran_yudisium_form ({$quotedFields}) VALUES ({$placeholders})"
    );
    if (!$formStatement || !bindAndExecuteYudisiumInsert($formStatement, $formValues)) {
        throw new mysqli_sql_exception('Gagal menyimpan data lengkap pendaftaran yudisium.');
    }

    mysqli_stmt_close($formStatement);
    mysqli_stmt_close($summaryStatement);
    mysqli_commit($koneksi);
    $transactionStarted = false;
} catch (mysqli_sql_exception $exception) {
    if ($transactionStarted) {
        try {
            mysqli_rollback($koneksi);
        } catch (mysqli_sql_exception $rollbackException) {
            error_log('Rollback pendaftaran yudisium gagal: ' . $rollbackException->getMessage());
        }
    }
    error_log('Pendaftaran yudisium gagal disimpan: ' . $exception->getMessage());
    redirectYudisiumForm('error', 'Data belum dapat dikirim. Silakan coba kembali atau hubungi administrator.', $uploadedPaths);
}

$_SESSION['yudisium_csrf_token'] = bin2hex(random_bytes(32));
redirectYudisiumForm('success', 'Pendaftaran yudisium berhasil dikirim dan menunggu verifikasi.');
