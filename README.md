# Sistem Informasi Inventaris Laboratorium Komputer
Project UAS Basis Data (KTI620111) — PHP + MySQL/MariaDB + Bootstrap 5.

## Cara Menjalankan (XAMPP)
1. Salin folder `uas_inventaris_lab` ke `C:\xampp\htdocs\`.
2. Buka XAMPP Control Panel, Start **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `database/inventaris_lab.sql` → **Import**.
   (Database `db_inventaris_lab` dibuat otomatis.)
4. Buka `http://localhost/uas_inventaris_lab/`.

Jika nama folder diganti, ubah `BASE_URL` di `config/koneksi.php`.
Jika MySQL memakai password, ubah `$db_pass` di file yang sama.
Bootstrap dimuat lewat CDN, jadi butuh koneksi internet saat membuka aplikasi.

## Struktur Folder
```
uas_inventaris_lab/
├── index.php              Dashboard
├── laporan.php            Laporan & rekapitulasi (bisa dicetak)
├── config/koneksi.php     Koneksi database (PDO)
├── includes/              header, footer, fungsi bantu
├── assets/css/style.css
├── database/
│   ├── inventaris_lab.sql Struktur + data uji (file ekspor untuk dikumpulkan)
│   └── query_sql.sql      Query demo: SELECT, WHERE, ORDER BY, JOIN, GROUP BY, agregat, UPDATE, DELETE
├── kategori/  lokasi/  peminjam/  perangkat/  perawatan/   (index, form, hapus)
└── peminjaman/            (index, form, detail, kembali, hapus)
```

## Rancangan Database (7 tabel)
```
kategori (PK id_kategori)            lokasi (PK id_lokasi)
        \                              /
         perangkat (PK id_perangkat, FK id_kategori, FK id_lokasi)
              |                         |
   detail_peminjaman                perawatan (FK id_perangkat)
   (PK id_detail, FK id_peminjaman, FK id_perangkat)
              |
         peminjaman (PK id_peminjaman, FK id_peminjam)
              |
         peminjam (PK id_peminjam)
```
Relasi: kategori 1–N perangkat · lokasi 1–N perangkat · peminjam 1–N peminjaman ·
peminjaman 1–N detail_peminjaman · perangkat 1–N detail_peminjaman · perangkat 1–N perawatan.
(peminjaman–perangkat adalah M–N, dipecah oleh `detail_peminjaman`.)

## Normalisasi singkat
- **1NF**: semua atribut atomik; satu peminjaman dengan banyak perangkat dipecah ke `detail_peminjaman`.
- **2NF**: tidak ada atribut yang bergantung pada sebagian kunci (tabel detail hanya berisi `jumlah` yang bergantung pada pasangan peminjaman+perangkat).
- **3NF**: tidak ada ketergantungan transitif. Nama kategori, nama lokasi, dan data peminjam dipisah ke tabelnya sendiri; stok "tersedia" tidak disimpan, melainkan dihitung dari `jumlah` dikurangi peminjaman berstatus *Dipinjam*.

## Fitur
- Dashboard ringkasan (total unit, rusak, peminjaman aktif/terlambat, per kategori, paling sering dipinjam).
- CRUD untuk semua tabel; hapus data yang masih dipakai ditolak dengan pesan (foreign key `RESTRICT`).
- Pencarian dan filter di setiap daftar data.
- Peminjaman multi-perangkat dengan validasi stok, tombol "Kembalikan", dan penanda terlambat.
- Laporan: total perangkat, perangkat rusak, per kategori, peminjaman berlangsung, paling sering dipinjam, rekap per bulan, riwayat perawatan.
- Keamanan dasar: prepared statements (PDO) dan escape output (`h()`).
