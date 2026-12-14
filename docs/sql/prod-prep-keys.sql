-- Persiapan DB produksi haadhir.id sebelum `php artisan migrate` pertama (jalankan SEKALI).
-- Di dump prod 15-12-2026, 4 tabel ini tidak punya PRIMARY KEY / AUTO_INCREMENT,
-- sehingga Laravel gagal mencatat migrasi ("Field 'id' doesn't have a default value").
-- Semua tabel ini kosong kecuali `migrations` (31 baris, id unik), jadi aman.

ALTER TABLE `migrations`
  MODIFY `id` int unsigned NOT NULL AUTO_INCREMENT,
  ADD PRIMARY KEY (`id`);

ALTER TABLE `failed_jobs`
  MODIFY `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

ALTER TABLE `hak_karyawans`
  MODIFY `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  ADD PRIMARY KEY (`id`);

ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

-- Tandai migrasi yang tabelnya SUDAH ADA di prod (dibuat manual, belum tercatat).
-- `karyawans_without_users` sengaja tidak ditandai: migrasinya CREATE OR REPLACE VIEW, aman dijalankan.
SET @b = (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations);
INSERT INTO migrations (migration, batch)
SELECT m, @b FROM (
            SELECT '2025_10_27_161212_create_jenis_kontraks_table' AS m
  UNION ALL SELECT '2025_11_11_134619_create_absensi_cuti_setengah_haris_table'
  UNION ALL SELECT '2025_11_13_134648_create_izin_pulang_cepats_table'
  UNION ALL SELECT '2025_11_13_171051_create_task_list_progress_table'
  UNION ALL SELECT '2025_11_18_093603_create_kesehatans_table'
  UNION ALL SELECT '2025_11_19_141948_create_calon_karyawans_table'
  UNION ALL SELECT '2025_11_28_101239_create_balance_cutis_table'
  UNION ALL SELECT '2026_01_02_135221_create_list_ptkps_table'
  UNION ALL SELECT '2026_01_06_135627_create_karyawan_ptkp_histories_table'
  UNION ALL SELECT '2026_01_08_092423_create_jenis_ters_table'
  UNION ALL SELECT '2026_01_08_102049_create_range_brutos_table'
  UNION ALL SELECT '2026_02_19_095740_create_schedule_overrides_table'
  UNION ALL SELECT '2026_03_10_193421_create_announcements_table'
) x
WHERE m NOT IN (SELECT migration FROM migrations);
