-- Jalankan sekali di phpMyAdmin > transistock_db > tab SQL.
ALTER TABLE transaksi
    ADD COLUMN uang_diterima DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER status,
    ADD COLUMN kembalian DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER uang_diterima;

UPDATE transaksi
SET uang_diterima = total, kembalian = 0
WHERE uang_diterima = 0 AND kembalian = 0;
