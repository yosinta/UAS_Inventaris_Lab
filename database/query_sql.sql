-- =====================================================================
-- KUMPULAN QUERY SQL UNTUK DEMONSTRASI UAS
-- Jalankan satu per satu di tab SQL phpMyAdmin (database db_inventaris_lab)
-- =====================================================================
USE db_inventaris_lab;

-- ---------- INSERT ----------
INSERT INTO kategori (nama_kategori) VALUES ('Kategori Uji');

-- ---------- UPDATE ----------
UPDATE kategori SET nama_kategori = 'Kategori Uji (Diubah)' WHERE nama_kategori = 'Kategori Uji';

-- ---------- DELETE ----------
DELETE FROM kategori WHERE nama_kategori = 'Kategori Uji (Diubah)';

-- ---------- SELECT + WHERE + ORDER BY ----------
SELECT kode_perangkat, nama_perangkat, kondisi, jumlah
FROM perangkat
WHERE kondisi <> 'Baik'
ORDER BY kondisi DESC, nama_perangkat ASC;

-- ---------- JOIN (perangkat + kategori + lokasi) ----------
SELECT p.kode_perangkat, p.nama_perangkat, k.nama_kategori, l.nama_lokasi, p.jumlah
FROM perangkat p
JOIN kategori k ON k.id_kategori = p.id_kategori
JOIN lokasi   l ON l.id_lokasi   = p.id_lokasi
ORDER BY k.nama_kategori, p.nama_perangkat;

-- =====================================================================
-- QUERY LAPORAN (sesuai informasi yang diminta soal)
-- =====================================================================

-- 1. Jumlah seluruh perangkat komputer yang dimiliki laboratorium
SELECT SUM(jumlah) AS total_unit, COUNT(*) AS jenis_perangkat FROM perangkat;

-- 2. Daftar perangkat yang mengalami kerusakan
SELECT p.kode_perangkat, p.nama_perangkat, k.nama_kategori, l.nama_lokasi, p.kondisi, p.jumlah
FROM perangkat p
JOIN kategori k ON k.id_kategori = p.id_kategori
JOIN lokasi   l ON l.id_lokasi   = p.id_lokasi
WHERE p.kondisi IN ('Rusak Ringan','Rusak Berat')
ORDER BY p.kondisi DESC;

-- 3. Jumlah perangkat berdasarkan kategori (GROUP BY + agregat)
SELECT k.nama_kategori, COUNT(p.id_perangkat) AS jenis, COALESCE(SUM(p.jumlah),0) AS total_unit
FROM kategori k
LEFT JOIN perangkat p ON p.id_kategori = k.id_kategori
GROUP BY k.id_kategori, k.nama_kategori
ORDER BY total_unit DESC;

-- 4. Daftar peminjaman perangkat yang masih berlangsung
SELECT m.id_peminjaman, pj.nama_peminjam, m.tanggal_pinjam, m.tanggal_kembali,
       p.nama_perangkat, d.jumlah
FROM peminjaman m
JOIN peminjam pj          ON pj.id_peminjam   = m.id_peminjam
JOIN detail_peminjaman d  ON d.id_peminjaman  = m.id_peminjaman
JOIN perangkat p          ON p.id_perangkat   = d.id_perangkat
WHERE m.status = 'Dipinjam'
ORDER BY m.tanggal_pinjam;

-- 5. Perangkat yang paling sering dipinjam
SELECT p.nama_perangkat, COUNT(d.id_detail) AS kali_dipinjam, SUM(d.jumlah) AS total_unit_dipinjam
FROM detail_peminjaman d
JOIN perangkat p ON p.id_perangkat = d.id_perangkat
GROUP BY p.id_perangkat, p.nama_perangkat
ORDER BY kali_dipinjam DESC, total_unit_dipinjam DESC
LIMIT 5;

-- 6. Riwayat perawatan perangkat
SELECT p.nama_perangkat, r.tanggal, r.keterangan, r.teknisi, r.biaya
FROM perawatan r
JOIN perangkat p ON p.id_perangkat = r.id_perangkat
ORDER BY r.tanggal DESC;

-- 7. Total biaya perawatan per perangkat (SUM, AVG, MIN, MAX)
SELECT p.nama_perangkat, COUNT(*) AS kali_dirawat, SUM(r.biaya) AS total_biaya,
       AVG(r.biaya) AS rata_rata, MIN(r.biaya) AS terkecil, MAX(r.biaya) AS terbesar
FROM perawatan r
JOIN perangkat p ON p.id_perangkat = r.id_perangkat
GROUP BY p.id_perangkat, p.nama_perangkat
ORDER BY total_biaya DESC;

-- 8. Stok perangkat yang tersedia (total - sedang dipinjam)
SELECT p.nama_perangkat, p.jumlah AS total,
       COALESCE(SUM(CASE WHEN m.status = 'Dipinjam' THEN d.jumlah END),0) AS sedang_dipinjam,
       p.jumlah - COALESCE(SUM(CASE WHEN m.status = 'Dipinjam' THEN d.jumlah END),0) AS tersedia
FROM perangkat p
LEFT JOIN detail_peminjaman d ON d.id_perangkat  = p.id_perangkat
LEFT JOIN peminjaman m        ON m.id_peminjaman = d.id_peminjaman
GROUP BY p.id_perangkat, p.nama_perangkat, p.jumlah
ORDER BY p.nama_perangkat;

-- 9. Peminjaman yang terlambat (melewati batas dan belum dikembalikan)
SELECT m.id_peminjaman, pj.nama_peminjam, m.tanggal_kembali,
       DATEDIFF(CURDATE(), m.tanggal_kembali) AS hari_terlambat
FROM peminjaman m
JOIN peminjam pj ON pj.id_peminjam = m.id_peminjam
WHERE m.status = 'Dipinjam' AND m.tanggal_kembali < CURDATE();
