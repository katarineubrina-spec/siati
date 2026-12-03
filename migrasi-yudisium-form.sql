CREATE TABLE IF NOT EXISTS `pendaftaran_yudisium_form` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ringkasan_id` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `nomor_urut_ta` text NOT NULL,
  `nama_mahasiswa` text NOT NULL,
  `nim` text NOT NULL,
  `nik` text NOT NULL,
  `tempat_tanggal_lahir` text NOT NULL,
  `jenis_kelamin` varchar(30) NOT NULL,
  `no_hp` text NOT NULL,
  `judul_ta` text NOT NULL,
  `judul_ta_inggris` text DEFAULT NULL,
  `tanggal_masuk` text DEFAULT NULL,
  `tanggal_sidang` date DEFAULT NULL,
  `ipk` decimal(3,2) DEFAULT NULL,
  `jumlah_sks` int(11) DEFAULT NULL,
  `skor_toefl` int(11) DEFAULT NULL,
  `dosen_pa` text DEFAULT NULL,
  `jumlah_pembimbing_ta` int(11) DEFAULT NULL,
  `dosen_pembimbing` text DEFAULT NULL,
  `ketua_sidang` text DEFAULT NULL,
  `dosen_penguji_1` text NOT NULL,
  `dosen_penguji_2` text NOT NULL,
  `sekolah_asal` text DEFAULT NULL,
  `nama_ortu` text NOT NULL,
  `alamat_ortu` text NOT NULL,
  `pekerjaan_ortu` text NOT NULL,
  `alamat_yogyakarta` text NOT NULL,
  `persetujuan` tinyint(1) NOT NULL DEFAULT 0,
  `berkas_pendaftaran` varchar(255) NOT NULL,
  `berkas_penyelesaian_laporan` varchar(255) NOT NULL,
  `berkas_pengesahan` varchar(255) NOT NULL,
  `berkas_bebas_lab` varchar(255) NOT NULL,
  `berkas_transkrip` varchar(255) NOT NULL,
  `berkas_foto` varchar(255) NOT NULL,
  `berkas_ijazah_slta` varchar(255) NOT NULL,
  `berkas_akta` varchar(255) NOT NULL,
  `berkas_bebas_pustaka_pusat` varchar(255) NOT NULL,
  `berkas_bebas_pustaka_jurusan` varchar(255) NOT NULL,
  `berkas_toefl` varchar(255) NOT NULL,
  `berkas_ktp` varchar(255) NOT NULL,
  `berkas_penunjukan_pembimbing` varchar(255) NOT NULL,
  `status` enum('Pending','Terverifikasi','Ditolak') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_yudisium_form_summary` (`ringkasan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @yudisium_form_link_column_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'pendaftaran_yudisium_form'
     AND COLUMN_NAME = 'ringkasan_id') = 0,
  'ALTER TABLE `pendaftaran_yudisium_form` ADD COLUMN `ringkasan_id` int(11) DEFAULT NULL AFTER `id`',
  'SELECT 1'
);
PREPARE yudisium_form_link_column_stmt FROM @yudisium_form_link_column_sql;
EXECUTE yudisium_form_link_column_stmt;
DEALLOCATE PREPARE yudisium_form_link_column_stmt;

UPDATE `pendaftaran_yudisium_form` f
JOIN `pendaftaran_yudisium` p ON p.`nim` = f.`nim`
SET f.`ringkasan_id` = p.`id`
WHERE f.`ringkasan_id` IS NULL
  AND (SELECT COUNT(*) FROM `pendaftaran_yudisium` p2 WHERE p2.`nim` = f.`nim`) = 1
  AND (
    SELECT COUNT(*) FROM `pendaftaran_yudisium_form` f2
    WHERE f2.`nim` = f.`nim` AND f2.`ringkasan_id` IS NULL
  ) = 1;

SET @yudisium_form_link_index_sql = IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'pendaftaran_yudisium_form'
     AND INDEX_NAME = 'idx_yudisium_form_summary') = 0,
  'ALTER TABLE `pendaftaran_yudisium_form` ADD INDEX `idx_yudisium_form_summary` (`ringkasan_id`)',
  'SELECT 1'
);
PREPARE yudisium_form_link_index_stmt FROM @yudisium_form_link_index_sql;
EXECUTE yudisium_form_link_index_stmt;
DEALLOCATE PREPARE yudisium_form_link_index_stmt;
