-- Opsional. Jalankan setelah data_awal.sql.
-- Berisi tiga contoh pengajuan: terkirim, tolak, dan terbit.
USE rams;

SET @mahasiswa = (SELECT id_pengguna FROM pengguna WHERE surel = 'mahasiswa@rams.test');
SET @media = (SELECT id_pengguna FROM pengguna WHERE surel = 'media@rams.test');

INSERT INTO pengajuan (id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara,
    tanggal_kegiatan, lokasi, tingkat_kegiatan, capaian, deskripsi, status) VALUES
(@mahasiswa, 'akademik', 'Kompetisi pemrograman', 'Juara Lomba Pemrograman', 'Lomba Pemrograman Web',
 'Contoh Penyelenggara', '2026-11-26', 'Singaraja', 'provinsi', 'Juara I', 'Contoh pengajuan terkirim.', 'terkirim');

INSERT INTO pengajuan (id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara,
    tanggal_kegiatan, tingkat_kegiatan, capaian, deskripsi, status) VALUES
(@mahasiswa, 'akademik', 'Karya tulis ilmiah', 'Finalis Lomba Esai', 'Lomba Esai Mahasiswa',
 'Contoh Penyelenggara', '2026-11-20', 'nasional', 'Finalis', 'Contoh pengajuan ditolak.', 'tolak');
INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan)
VALUES (LAST_INSERT_ID(), @media, 'tolak', 'Tautan bukti belum disertakan.');

INSERT INTO pengajuan (id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara,
    tanggal_kegiatan, tingkat_kegiatan, capaian, deskripsi, status) VALUES
(@mahasiswa, 'nonakademik', 'Seni dan budaya', 'Juara Lomba Tari', 'Festival Seni Mahasiswa',
 'Contoh Penyelenggara', '2026-11-10', 'kabupaten_kota', 'Juara II', 'Contoh pengajuan terbit.', 'terbit');
SET @terbit = LAST_INSERT_ID();
INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan) VALUES (@terbit, @media, 'terbit');
INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi)
VALUES (@terbit, @media, 'situs_web', 'https://example.com/juara-lomba-tari');
