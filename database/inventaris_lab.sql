-- =====================================================================
-- UAS BASIS DATA - Sistem Informasi Inventaris Laboratorium Komputer
-- DBMS : MySQL / MariaDB (XAMPP)
-- Cara : phpMyAdmin > Import > pilih file ini  (database dibuat otomatis)
-- =====================================================================

DROP DATABASE IF EXISTS db_inventaris_lab;
CREATE DATABASE db_inventaris_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_inventaris_lab;

-- ---------------------------------------------------------------------
-- 1. CREATE TABLE
-- ---------------------------------------------------------------------

CREATE TABLE kategori (
    id_kategori   INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE lokasi (
    id_lokasi   INT AUTO_INCREMENT PRIMARY KEY,
    nama_lokasi VARCHAR(60) NOT NULL UNIQUE,
    keterangan  VARCHAR(150) NULL
) ENGINE=InnoDB;

CREATE TABLE perangkat (
    id_perangkat   INT AUTO_INCREMENT PRIMARY KEY,
    kode_perangkat VARCHAR(20)  NOT NULL UNIQUE,
    nama_perangkat VARCHAR(100) NOT NULL,
    id_kategori    INT NOT NULL,
    id_lokasi      INT NOT NULL,
    kondisi        ENUM('Baik','Rusak Ringan','Rusak Berat') NOT NULL DEFAULT 'Baik',
    jumlah         INT NOT NULL DEFAULT 1,
    CONSTRAINT fk_perangkat_kategori FOREIGN KEY (id_kategori)
        REFERENCES kategori(id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_perangkat_lokasi FOREIGN KEY (id_lokasi)
        REFERENCES lokasi(id_lokasi) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE peminjam (
    id_peminjam     INT AUTO_INCREMENT PRIMARY KEY,
    nim_nip         VARCHAR(20)  NOT NULL UNIQUE,
    nama_peminjam   VARCHAR(100) NOT NULL,
    status_peminjam ENUM('Mahasiswa','Dosen','Staf') NOT NULL DEFAULT 'Mahasiswa',
    no_hp           VARCHAR(20) NULL
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
    id_peminjaman       INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjam         INT  NOT NULL,
    tanggal_pinjam      DATE NOT NULL,
    tanggal_kembali     DATE NOT NULL,          -- batas pengembalian
    tanggal_dikembalikan DATE NULL,             -- tanggal aktual dikembalikan
    keperluan           VARCHAR(150) NULL,
    status              ENUM('Dipinjam','Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
    CONSTRAINT fk_peminjaman_peminjam FOREIGN KEY (id_peminjam)
        REFERENCES peminjam(id_peminjam) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE detail_peminjaman (
    id_detail     INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjaman INT NOT NULL,
    id_perangkat  INT NOT NULL,
    jumlah        INT NOT NULL DEFAULT 1,
    UNIQUE KEY uq_detail (id_peminjaman, id_perangkat),
    CONSTRAINT fk_detail_peminjaman FOREIGN KEY (id_peminjaman)
        REFERENCES peminjaman(id_peminjaman) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_perangkat FOREIGN KEY (id_perangkat)
        REFERENCES perangkat(id_perangkat) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE perawatan (
    id_perawatan INT AUTO_INCREMENT PRIMARY KEY,
    id_perangkat INT  NOT NULL,
    tanggal      DATE NOT NULL,
    keterangan   VARCHAR(200) NOT NULL,
    teknisi      VARCHAR(60)  NULL,
    biaya        DECIMAL(12,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_perawatan_perangkat FOREIGN KEY (id_perangkat)
        REFERENCES perangkat(id_perangkat) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. ALTER TABLE (mengubah struktur tabel)
-- ---------------------------------------------------------------------
ALTER TABLE perangkat ADD COLUMN tahun_pengadaan YEAR NULL AFTER jumlah;
ALTER TABLE perangkat ADD INDEX idx_perangkat_kondisi (kondisi);
ALTER TABLE peminjaman ADD INDEX idx_peminjaman_status (status);

-- ---------------------------------------------------------------------
-- 3. INSERT (data uji)
-- ---------------------------------------------------------------------
INSERT INTO kategori (id_kategori, nama_kategori) VALUES
(1,'Komputer Desktop'),(2,'Laptop'),(3,'Monitor'),(4,'Keyboard'),(5,'Mouse'),
(6,'Proyektor'),(7,'Router'),(8,'Switch'),(9,'Printer'),(10,'Access Point');

INSERT INTO lokasi (id_lokasi, nama_lokasi, keterangan) VALUES
(1,'Lab Komputer 1','Praktikum pemrograman dasar'),
(2,'Lab Komputer 2','Praktikum pemrograman web'),
(3,'Lab Komputer 3','Praktikum rekayasa perangkat lunak'),
(4,'Lab Jaringan','Praktikum jaringan komputer'),
(5,'Lab Multimedia','Praktikum desain dan multimedia'),
(6,'Ruang Server','Penyimpanan server dan switch utama'),
(7,'Gudang Peralatan','Penyimpanan aksesori dan cadangan'),
(8,'Ruang Teknisi','Perbaikan dan perawatan perangkat'),
(9,'Ruang Dosen','Ruang kerja dosen'),
(10,'Ruang Praktikum Basis Data','Praktikum basis data');

INSERT INTO perangkat (id_perangkat, kode_perangkat, nama_perangkat, id_kategori, id_lokasi, kondisi, jumlah, tahun_pengadaan) VALUES
(1,'PC-001','PC Desktop Dell OptiPlex 3080',1,1,'Baik',20,2022),
(2,'PC-002','PC Desktop HP ProDesk 400',1,2,'Baik',18,2021),
(3,'PC-003','PC Desktop Lenovo ThinkCentre',1,3,'Rusak Ringan',5,2019),
(4,'LTP-001','Laptop Asus VivoBook 14',2,8,'Baik',6,2023),
(5,'LTP-002','Laptop Acer Aspire 5',2,5,'Rusak Berat',2,2018),
(6,'MON-001','Monitor LED 22 inci LG',3,1,'Baik',20,2022),
(7,'KBD-001','Keyboard Logitech K120',4,7,'Baik',30,2022),
(8,'MOU-001','Mouse Logitech B175 Wireless',5,7,'Rusak Ringan',8,2020),
(9,'PRJ-001','Proyektor Epson EB-X06',6,4,'Baik',3,2021),
(10,'RTR-001','Router MikroTik RB951',7,4,'Baik',6,2022),
(11,'SWT-001','Switch TP-Link 24 Port',8,6,'Baik',4,2021),
(12,'PRT-001','Printer Epson L3210',9,8,'Rusak Berat',1,2019),
(13,'AP-001','Access Point Ubiquiti UniFi AC',10,4,'Baik',5,2023);

INSERT INTO peminjam (id_peminjam, nim_nip, nama_peminjam, status_peminjam, no_hp) VALUES
(1,'2253023001','Ahmad Fauzi','Mahasiswa','081234560001'),
(2,'2253023002','Siti Nurhaliza','Mahasiswa','081234560002'),
(3,'2253023003','Budi Santoso','Mahasiswa','081234560003'),
(4,'2253023004','Dewi Lestari','Mahasiswa','081234560004'),
(5,'2253023005','Rizky Ramadhan','Mahasiswa','081234560005'),
(6,'198507122010011','Dr. Hendra Wijaya, M.Kom.','Dosen','081234560006'),
(7,'199002152015022','Maya Kusuma, M.T.','Dosen','081234560007'),
(8,'2253023006','Nadia Putri','Mahasiswa','081234560008'),
(9,'2253023007','Fajar Pratama','Mahasiswa','081234560009'),
(10,'P2018001','Eko Prasetyo','Staf','081234560010');

INSERT INTO peminjaman (id_peminjaman, id_peminjam, tanggal_pinjam, tanggal_kembali, tanggal_dikembalikan, keperluan, status) VALUES
(1,1,'2026-11-03','2026-11-05','2026-11-05','Praktikum jaringan','Dikembalikan'),
(2,2,'2026-11-05','2026-11-07','2026-11-07','Presentasi tugas akhir','Dikembalikan'),
(3,6,'2026-11-10','2026-11-12','2026-11-12','Pelatihan dosen','Dikembalikan'),
(4,3,'2026-11-12','2026-11-14','2026-11-14','Simulasi jaringan kelas','Dikembalikan'),
(5,4,'2026-11-17','2026-11-19','2026-11-20','Pengerjaan proyek kelompok','Dikembalikan'),
(6,7,'2026-11-24','2026-11-26','2026-11-26','Seminar prodi','Dikembalikan'),
(7,5,'2026-12-02','2026-12-09',NULL,'Proyek jaringan kampus','Dipinjam'),
(8,8,'2026-12-08','2026-12-12',NULL,'Praktikum basis data','Dipinjam'),
(9,9,'2026-12-09','2026-12-14',NULL,'Dokumentasi kegiatan','Dipinjam'),
(10,10,'2026-12-10','2026-12-15',NULL,'Kegiatan administrasi lab','Dipinjam');

INSERT INTO detail_peminjaman (id_peminjaman, id_perangkat, jumlah) VALUES
(1,9,1),(1,10,1),
(2,9,1),
(3,4,2),
(4,10,2),(4,11,1),
(5,4,1),(5,8,2),
(6,9,1),(6,4,1),
(7,10,2),(7,13,2),(7,11,1),
(8,4,3),
(9,9,1),
(10,7,2);

INSERT INTO perawatan (id_perawatan, id_perangkat, tanggal, keterangan, teknisi, biaya) VALUES
(1,3,'2026-10-05','Penggantian power supply','Eko Prasetyo',350000),
(2,5,'2026-09-12','Layar rusak, menunggu penggantian komponen','Rudi Hartono',150000),
(3,8,'2026-10-20','Penggantian receiver USB','Eko Prasetyo',120000),
(4,12,'2026-08-15','Head printer tersumbat, tidak dapat diperbaiki','Rudi Hartono',200000),
(5,1,'2026-07-10','Pembersihan debu dan penggantian thermal paste','Eko Prasetyo',250000),
(6,2,'2026-07-12','Instal ulang sistem operasi','Rudi Hartono',0),
(7,9,'2026-09-01','Penggantian lampu proyektor','Eko Prasetyo',1200000),
(8,10,'2026-10-02','Update firmware dan reset konfigurasi','Rudi Hartono',0),
(9,11,'2026-10-02','Pembersihan port dan pengecekan kabel','Rudi Hartono',50000),
(10,4,'2026-11-15','Penggantian baterai laptop','Eko Prasetyo',450000),
(11,6,'2026-08-20','Kalibrasi monitor dan penggantian kabel HDMI','Rudi Hartono',85000),
(12,3,'2026-11-20','Perbaikan lanjutan motherboard','Eko Prasetyo',500000);
