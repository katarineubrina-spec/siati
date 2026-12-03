<?php
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'ti-admin-panel' .
    DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'kepala-jurusan-signature-documents.php';

$jadwalRequiredColumns = [
    'pendaftaran_seminar_kp' => ['tgl_jadwal_seminar', 'waktu_jadwal_seminar', 'ruang_seminar', 'dosen_pembimbing'],
    'pendaftaran_seminar_ta1' => ['tgl_jadwal_seminar', 'waktu_jadwal_seminar', 'ruang_seminar', 'dosen_pembimbing', 'nama_pembimbing', 'judul', 'dosen_penguji_1', 'dosen_penguji_2', 'ketua_sidang'],
    'pendaftaran_seminar_ta2' => ['tgl_jadwal_seminar', 'waktu_jadwal_seminar', 'ruang_seminar', 'dosen_pembimbing_1', 'dosen_penguji_1', 'dosen_penguji_2', 'dosen_penguji_3', 'dosen_penguji_4', 'ketua_sidang']
];
$jadwalSchemaResult = mysqli_query(
    $koneksi,
    "SELECT TABLE_NAME, COLUMN_NAME
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN ('pendaftaran_seminar_kp', 'pendaftaran_seminar_ta1', 'pendaftaran_seminar_ta2')
       AND COLUMN_NAME IN (
           'tgl_jadwal_seminar', 'waktu_jadwal_seminar', 'ruang_seminar',
           'dosen_pembimbing', 'dosen_pembimbing_1', 'nama_pembimbing', 'judul',
           'dosen_penguji_1', 'dosen_penguji_2', 'dosen_penguji_3', 'dosen_penguji_4',
           'ketua_sidang'
       )"
);
$jadwalAvailableColumns = [];
if ($jadwalSchemaResult) {
    while ($jadwalColumn = mysqli_fetch_assoc($jadwalSchemaResult)) {
        $jadwalAvailableColumns[$jadwalColumn['TABLE_NAME']][] = $jadwalColumn['COLUMN_NAME'];
    }
}

$jadwalMissingColumns = [];
foreach ($jadwalRequiredColumns as $jadwalTable => $jadwalColumns) {
    foreach ($jadwalColumns as $jadwalColumn) {
        if (!in_array($jadwalColumn, $jadwalAvailableColumns[$jadwalTable] ?? [], true)) {
            $jadwalMissingColumns[] = $jadwalTable . '.' . $jadwalColumn;
        }
    }
}

$jadwalSeminarSql = "
    SELECT 'seminar_kp' AS document_type, id AS document_id,
           'Seminar Kerja Praktik' AS jenis, nama_mahasiswa, judul_kp AS judul,
           dosen_pembimbing AS nama_dosen_pembimbing,
           NULL AS dosen_penguji_1, NULL AS dosen_penguji_2,
           NULL AS dosen_penguji_3, NULL AS dosen_penguji_4,
           NULL AS ketua_sidang,
           tgl_jadwal_seminar AS tanggal, waktu_jadwal_seminar AS waktu, ruang_seminar AS ruang
    FROM pendaftaran_seminar_kp
    WHERE status = 'Disetujui' AND tgl_jadwal_seminar >= CURDATE()

    UNION ALL

    SELECT 'ta1' AS document_type, id AS document_id,
           'Seminar Tugas Akhir 1' AS jenis, nama_mahasiswa,
           COALESCE(NULLIF(judul_ta, ''), NULLIF(judul, '')) AS judul,
           COALESCE(NULLIF(dosen_pembimbing, ''), NULLIF(nama_pembimbing, '')) AS nama_dosen_pembimbing,
           dosen_penguji_1, dosen_penguji_2,
           NULL AS dosen_penguji_3, NULL AS dosen_penguji_4,
           ketua_sidang,
           tgl_jadwal_seminar AS tanggal, waktu_jadwal_seminar AS waktu, ruang_seminar AS ruang
    FROM pendaftaran_seminar_ta1
    WHERE status = 'Disetujui' AND tgl_jadwal_seminar >= CURDATE()

    UNION ALL

    SELECT 'ta2' AS document_type, id AS document_id,
           'Seminar Tugas Akhir 2' AS jenis, nama_mahasiswa, judul_ta AS judul,
           dosen_pembimbing_1 AS nama_dosen_pembimbing,
           dosen_penguji_1, dosen_penguji_2, dosen_penguji_3, dosen_penguji_4,
           ketua_sidang,
           tgl_jadwal_seminar AS tanggal, waktu_jadwal_seminar AS waktu, ruang_seminar AS ruang
    FROM pendaftaran_seminar_ta2
    WHERE status = 'Disetujui' AND tgl_jadwal_seminar >= CURDATE()

    ORDER BY tanggal, waktu, nama_mahasiswa
";

$jadwalSeminarResult = null;
$jadwalLoadError = '';
if (!$jadwalSchemaResult) {
    error_log('Gagal memeriksa skema jadwal seminar: ' . mysqli_error($koneksi));
    $jadwalLoadError = 'Jadwal seminar belum dapat dimuat. Silakan coba kembali nanti.';
} elseif ($jadwalMissingColumns) {
    error_log('Kolom jadwal seminar belum tersedia: ' . implode(', ', $jadwalMissingColumns));
    $jadwalLoadError = 'Jadwal seminar belum tersedia karena struktur database belum diperbarui.';
} else {
    $jadwalSeminarResult = mysqli_query($koneksi, $jadwalSeminarSql);
    if (!$jadwalSeminarResult) {
        error_log('Gagal memuat jadwal seminar web sarjana: ' . mysqli_error($koneksi));
        $jadwalLoadError = 'Jadwal seminar belum dapat dimuat. Silakan coba kembali nanti.';
    }
}

$jadwalSeminarRows = [];
if ($jadwalSeminarResult) {
    $signatureRequests = getKepalaJurusanSignatureDocuments($koneksi);
    $approvedDocumentHashes = getKepalaJurusanApprovedDocumentHashes($koneksi);
    $signedScheduleIds = [];

    foreach (['seminar_kp', 'ta1', 'ta2'] as $documentType) {
        foreach ($signatureRequests[$documentType]['documents'] as $document) {
            $referenceId = (string) $document['reference_id'];
            $approvedHash = $approvedDocumentHashes[$documentType][$referenceId] ?? null;
            if ($approvedHash === null || !hash_equals($document['hash'], $approvedHash)) {
                continue;
            }

            if (isset($document['member_ids'])) {
                foreach ($document['member_ids'] as $memberId) {
                    $signedScheduleIds[$documentType][(string) $memberId] = true;
                }
            } elseif (isset($document['data']['id'])) {
                $signedScheduleIds[$documentType][(string) $document['data']['id']] = true;
            }
        }
    }

    while ($row = mysqli_fetch_assoc($jadwalSeminarResult)) {
        $documentType = $row['document_type'];
        $documentId = (string) $row['document_id'];
        if (!isset($signedScheduleIds[$documentType][$documentId])) {
            continue;
        }
        unset($row['document_type'], $row['document_id']);
        $jadwalSeminarRows[] = $row;
    }
}

?>
<div class="schedule-table-container">
<?php if ($jadwalLoadError !== '') { ?>
    <p role="alert"><?php echo htmlspecialchars($jadwalLoadError, ENT_QUOTES, 'UTF-8'); ?></p>
<?php } elseif (!$jadwalSeminarRows) {
    ?>
    <p class="schedule-empty-state">Belum ada jadwal seminar atau sidang yang akan dilaksanakan.</p>
    <?php
} elseif ($jadwalSeminarResult) {
    $hariSeminar = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    ?>
    <div class="schedule-table-scroll">
    <table class="schedule-table">
        <thead>
            <tr>
                <th scope="col">Tanggal &amp; Waktu</th>
                <th scope="col">Jenis</th>
                <th scope="col">Mahasiswa</th>
                <th scope="col">Judul</th>
                <th scope="col">Dosen Pembimbing</th>
                <th scope="col">Dosen Penguji</th>
                <th scope="col">Ketua Sidang</th>
                <th scope="col">Ruang</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($jadwalSeminarRows as $jadwalSeminar) { ?>
                <?php
                $tanggalSeminar = $jadwalSeminar['tanggal'];
                $tanggalWaktuSeminar = strtotime($tanggalSeminar);
                $namaHariSeminar = $hariSeminar[(int) date('w', $tanggalWaktuSeminar)];
                $dosenPenguji = array_values(array_filter([
                    trim((string) ($jadwalSeminar['dosen_penguji_1'] ?? '')),
                    trim((string) ($jadwalSeminar['dosen_penguji_2'] ?? '')),
                    trim((string) ($jadwalSeminar['dosen_penguji_3'] ?? '')),
                    trim((string) ($jadwalSeminar['dosen_penguji_4'] ?? ''))
                ], function ($nama) {
                    return $nama !== '';
                }));
                ?>
                <tr>
                    <td class="schedule-date-cell" data-label="Tanggal &amp; Waktu">
                        <?php echo htmlspecialchars($namaHariSeminar . ', ' . date('d-m-Y', $tanggalWaktuSeminar), ENT_QUOTES, 'UTF-8'); ?>
                        <br>
                        <?php echo htmlspecialchars(substr((string) $jadwalSeminar['waktu'], 0, 5), ENT_QUOTES, 'UTF-8'); ?> WIB
                    </td>
                    <td data-label="Jenis"><?php echo htmlspecialchars($jadwalSeminar['jenis'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td data-label="Mahasiswa"><?php echo htmlspecialchars($jadwalSeminar['nama_mahasiswa'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td data-label="Judul"><?php echo htmlspecialchars($jadwalSeminar['judul'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td data-label="Dosen Pembimbing"><?php echo htmlspecialchars($jadwalSeminar['nama_dosen_pembimbing'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td data-label="Dosen Penguji">
                        <?php if ($dosenPenguji) { ?>
                            <ul class="schedule-examiner-list">
                                <?php foreach ($dosenPenguji as $namaPenguji) { ?>
                                    <li><?php echo htmlspecialchars($namaPenguji, ENT_QUOTES, 'UTF-8'); ?></li>
                                <?php } ?>
                            </ul>
                        <?php } else { ?>
                            -
                        <?php } ?>
                    </td>
                    <td data-label="Ketua Sidang"><?php echo htmlspecialchars($jadwalSeminar['ketua_sidang'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td data-label="Ruang"><?php echo htmlspecialchars($jadwalSeminar['ruang'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
    </div>
    <?php
}
?>
</div>
