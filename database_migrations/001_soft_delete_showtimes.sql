-- Run once on existing cinema databases. Do not re-import database.sql for this change.
ALTER TABLE jadwal_tayang
  ADD COLUMN deleted_at DATETIME NULL AFTER harga;

ALTER TABLE jadwal_tayang
  DROP INDEX uq_jadwal_ruangan_waktu,
  ADD COLUMN active_slot TINYINT
    GENERATED ALWAYS AS (IF(deleted_at IS NULL, 1, NULL)) STORED AFTER deleted_at,
  ADD UNIQUE KEY uq_jadwal_ruangan_waktu (ruangan_id, tanggal, jam_mulai, active_slot),
  ADD KEY idx_jadwal_deleted_date (deleted_at, tanggal, jam_mulai);
