<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Bangun ulang v_daily_attendance_log dengan collation teks yang seragam.
     * Tanpa ini view error "Illegal mix of collations for operation 'UNION'"
     * pada koneksi utf8mb4_unicode_ci.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
CREATE OR REPLACE SQL SECURITY INVOKER VIEW v_daily_attendance_log AS
SELECT
    `u`.`karyawan_id` AS `karyawan_id`,
    (`k`.`nik`) COLLATE utf8mb4_unicode_ci AS `nik`,
    (`k`.`nama_lengkap`) COLLATE utf8mb4_unicode_ci AS `nama_lengkap`,
    cast(`a`.`time_in` as date) AS `tanggal`,
    ('attendance') COLLATE utf8mb4_unicode_ci AS `tipe_log`,
    `a`.`id` AS `reference_id`,
    ('Hadir') COLLATE utf8mb4_unicode_ci AS `status_kehadiran`,
    (concat('Check In: ',convert(date_format(`a`.`time_in`,'%H:%i') using utf8mb4),(case when (`a`.`time_out` is not null) then concat(' | Check Out: ',convert(date_format(`a`.`time_out`,'%H:%i') using utf8mb4)) else '' end))) COLLATE utf8mb4_unicode_ci AS `keterangan`,
    `a`.`created_at` AS `created_at`
from ((`attendances` `a` join `users` `u` on((`a`.`user_id` = `u`.`id`))) left join `karyawans` `k` on((`u`.`karyawan_id` = `k`.`id`))) where ((`u`.`karyawan_id` is not null) and (`a`.`time_in` is not null) and (cast(`a`.`time_in` as date) >= (curdate() - interval 2 month)))
UNION ALL
SELECT
    `pc`.`karyawan_id` AS `karyawan_id`,
    (`k`.`nik`) COLLATE utf8mb4_unicode_ci AS `nik`,
    (`k`.`nama_lengkap`) COLLATE utf8mb4_unicode_ci AS `nama_lengkap`,
    cast((`pc`.`start_date` + interval `numbers`.`n` day) as date) AS `tanggal`,
    ('cuti') COLLATE utf8mb4_unicode_ci AS `tipe_log`,
    `pc`.`id` AS `reference_id`,
    (concat('Cuti - ',coalesce(`mc`.`kategori_cuti`,'Umum'))) COLLATE utf8mb4_unicode_ci AS `status_kehadiran`,
    (coalesce(`pc`.`alasan_cuti`,'-')) COLLATE utf8mb4_unicode_ci AS `keterangan`,
    `pc`.`created_at` AS `created_at`
from (((`pengajuan_cutis` `pc` left join `karyawans` `k` on((`pc`.`karyawan_id` = `k`.`id`))) left join `cutis` `mc` on((`pc`.`cuti_id` = `mc`.`id`))) join (select ((`a`.`N` + (`b`.`N` * 10)) + (`c`.`N` * 100)) AS `n` from (((select 0 AS `N` union select 1 AS `1` union select 2 AS `2` union select 3 AS `3` union select 4 AS `4` union select 5 AS `5` union select 6 AS `6` union select 7 AS `7` union select 8 AS `8` union select 9 AS `9`) `a` join (select 0 AS `N` union select 1 AS `1` union select 2 AS `2` union select 3 AS `3` union select 4 AS `4` union select 5 AS `5` union select 6 AS `6` union select 7 AS `7` union select 8 AS `8` union select 9 AS `9`) `b`) join (select 0 AS `N` union select 1 AS `1` union select 2 AS `2` union select 3 AS `3` union select 4 AS `4`) `c`)) `numbers`) where ((`pc`.`status` = 'approved') and (`pc`.`karyawan_id` is not null) and ((`pc`.`start_date` + interval `numbers`.`n` day) <= `pc`.`end_date`) and ((`pc`.`start_date` + interval `numbers`.`n` day) >= (curdate() - interval 2 month)))
UNION ALL
SELECT
    `ps`.`karyawan_id` AS `karyawan_id`,
    (`k`.`nik`) COLLATE utf8mb4_unicode_ci AS `nik`,
    (`k`.`nama_lengkap`) COLLATE utf8mb4_unicode_ci AS `nama_lengkap`,
    cast((`ps`.`start_date` + interval `numbers`.`n` day) as date) AS `tanggal`,
    ('sakit') COLLATE utf8mb4_unicode_ci AS `tipe_log`,
    `ps`.`id` AS `reference_id`,
    ('Sakit/Izin') COLLATE utf8mb4_unicode_ci AS `status_kehadiran`,
    ((case when (`ps`.`upload` is not null) then 'Ada Surat Dokter' else 'Tanpa Surat Dokter' end)) COLLATE utf8mb4_unicode_ci AS `keterangan`,
    `ps`.`created_at` AS `created_at`
from ((`pengajuan_sakits` `ps` left join `karyawans` `k` on((`ps`.`karyawan_id` = `k`.`id`))) join (select ((`a`.`N` + (`b`.`N` * 10)) + (`c`.`N` * 100)) AS `n` from (((select 0 AS `N` union select 1 AS `1` union select 2 AS `2` union select 3 AS `3` union select 4 AS `4` union select 5 AS `5` union select 6 AS `6` union select 7 AS `7` union select 8 AS `8` union select 9 AS `9`) `a` join (select 0 AS `N` union select 1 AS `1` union select 2 AS `2` union select 3 AS `3` union select 4 AS `4` union select 5 AS `5` union select 6 AS `6` union select 7 AS `7` union select 8 AS `8` union select 9 AS `9`) `b`) join (select 0 AS `N` union select 1 AS `1` union select 2 AS `2` union select 3 AS `3` union select 4 AS `4`) `c`)) `numbers`) where ((`ps`.`status` = 'approved') and (`ps`.`karyawan_id` is not null) and ((`ps`.`start_date` + interval `numbers`.`n` day) <= `ps`.`end_date`) and ((`ps`.`start_date` + interval `numbers`.`n` day) >= (curdate() - interval 2 month)))
UNION ALL
SELECT
    `wfh`.`karyawan_id` AS `karyawan_id`,
    (`k`.`nik`) COLLATE utf8mb4_unicode_ci AS `nik`,
    (`k`.`nama_lengkap`) COLLATE utf8mb4_unicode_ci AS `nama_lengkap`,
    `wfh`.`date` AS `tanggal`,
    ('wfh') COLLATE utf8mb4_unicode_ci AS `tipe_log`,
    `wfh`.`id` AS `reference_id`,
    ('Work From Home') COLLATE utf8mb4_unicode_ci AS `status_kehadiran`,
    (`wfh`.`alasan`) COLLATE utf8mb4_unicode_ci AS `keterangan`,
    `wfh`.`created_at` AS `created_at`
from (`pengajuan_work_from_homes` `wfh` left join `karyawans` `k` on((`wfh`.`karyawan_id` = `k`.`id`))) where ((`wfh`.`karyawan_id` is not null) and (`wfh`.`date` >= (curdate() - interval 2 month))) order by `karyawan_id`,`tanggal` desc,`created_at` desc
SQL);
    }

    public function down(): void
    {
        // Tidak dikembalikan ke definisi lama yang error.
    }
};
