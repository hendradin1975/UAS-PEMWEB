-- Jalankan setelah rams.sql. Berisi dua akun demo untuk mencoba aplikasi.
-- Tim Media : media@rams.test      kata sandi: media12345
-- Mahasiswa : mahasiswa@rams.test  kata sandi: mahasiswa12345
USE rams;

INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran) VALUES
('Tim Media Demo', NULL, 'media@rams.test',
 '$2y$10$SccTRq6u8NAeIldMJJ1E0eRZba4V7g9UJiRpCw2/ch0XWwZWfCiS.', 'media'),
('Mahasiswa Demo', '0000000001', 'mahasiswa@rams.test',
 '$2y$10$XetGBRt0xYsG1G/ZAG3aOOTEuoGojHJWqyc8TZUMTPUIXqHM5VYZ6', 'mahasiswa');
