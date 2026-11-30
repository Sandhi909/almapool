-- ============================================================
-- Migrasi: pengelompokan tiket (Internal / Eksternal / Khusus / Voucher)
-- DB: db_kolam_renang
-- Aman dijalankan berulang (kolom dicek dulu).
--
-- Sub-grup yang dipakai (kolom ticket_types.ticket_group):
--   INTERNAL_YAB, INTERNAL_PSAM, INTERNAL_KARYAWAN
--   EKSTERNAL_UMUM, EKSTERNAL_ROMBONGAN, EKSTERNAL_PENGANTAR
--   KHUSUS_EKSTERNAL, KHUSUS_GURU, KHUSUS_SILVER
--   VOUCHER
-- ============================================================

USE db_kolam_renang;

-- 1. Tambah kolom ticket_group bila belum ada
SET @has_col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ticket_types' AND COLUMN_NAME = 'ticket_group'
);
SET @sql := IF(@has_col = 0,
  'ALTER TABLE ticket_types ADD COLUMN ticket_group VARCHAR(30) NOT NULL DEFAULT '''' AFTER is_internal',
  'DO 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. Pemetaan berdasarkan ID (data standar)
UPDATE ticket_types SET ticket_group = 'EKSTERNAL_UMUM'      WHERE id = 1;
UPDATE ticket_types SET ticket_group = 'INTERNAL_YAB'        WHERE id = 2;
UPDATE ticket_types SET ticket_group = 'EKSTERNAL_ROMBONGAN' WHERE id IN (3, 13, 16);
UPDATE ticket_types SET ticket_group = 'INTERNAL_PSAM'       WHERE id = 4;
UPDATE ticket_types SET ticket_group = 'INTERNAL_KARYAWAN'   WHERE id = 5;
UPDATE ticket_types SET ticket_group = 'EKSTERNAL_PENGANTAR' WHERE id = 6;
UPDATE ticket_types SET ticket_group = 'VOUCHER'             WHERE id = 7;
UPDATE ticket_types SET ticket_group = 'KHUSUS_EKSTERNAL'    WHERE id = 14;
UPDATE ticket_types SET ticket_group = 'INTERNAL_YAB'        WHERE id IN (15, 17, 18);
UPDATE ticket_types SET ticket_group = 'INTERNAL_PSAM'       WHERE id IN (19, 20);

-- 3. Fallback berdasarkan nama untuk tiket lain / ID berbeda di server
UPDATE ticket_types SET ticket_group = 'VOUCHER'             WHERE ticket_group = '' AND name LIKE '%Voucher%';
UPDATE ticket_types SET ticket_group = 'INTERNAL_PSAM'       WHERE ticket_group = '' AND (name LIKE '%PSAM%' OR name LIKE '%Santri%');
UPDATE ticket_types SET ticket_group = 'INTERNAL_KARYAWAN'   WHERE ticket_group = '' AND name LIKE '%Karyawan%';
UPDATE ticket_types SET ticket_group = 'INTERNAL_YAB'        WHERE ticket_group = '' AND (name LIKE '%Internal%' OR name LIKE '%Mahasiswa%');
UPDATE ticket_types SET ticket_group = 'KHUSUS_EKSTERNAL'    WHERE ticket_group = '' AND name LIKE '%Khusus%';
UPDATE ticket_types SET ticket_group = 'EKSTERNAL_PENGANTAR' WHERE ticket_group = '' AND name LIKE '%Pengantar%';
UPDATE ticket_types SET ticket_group = 'EKSTERNAL_ROMBONGAN' WHERE ticket_group = '' AND name LIKE '%Rombongan%';
UPDATE ticket_types SET ticket_group = 'EKSTERNAL_UMUM'      WHERE ticket_group = '';

-- 4. Verifikasi
SELECT id, name, is_internal, ticket_group, is_active
FROM ticket_types ORDER BY ticket_group, id;

-- Cara pakai di server:
--   scp database/migrate_ticket_group_vm.sql user@IP_VM:/tmp/
--   mysql -u root -p db_kolam_renang < /tmp/migrate_ticket_group_vm.sql
