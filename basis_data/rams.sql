CREATE DATABASE rams CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE rams;

CREATE TABLE pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(150) NOT NULL,
    nomor_identitas VARCHAR(30) UNIQUE,
    surel VARCHAR(150) NOT NULL UNIQUE,
    kata_sandi VARCHAR(255) NOT NULL,
    peran ENUM('mahasiswa','media') NOT NULL,
    dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pengajuan (
    id_pengajuan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    kategori ENUM('akademik','nonakademik') NOT NULL,
    subkategori VARCHAR(100) NOT NULL,
    judul VARCHAR(255) NOT NULL,
    nama_kegiatan VARCHAR(255) NOT NULL,
    penyelenggara VARCHAR(150) NOT NULL,
    tanggal_kegiatan DATE NOT NULL,
    lokasi VARCHAR(150),
    tingkat_kegiatan ENUM('institusi','kabupaten_kota',
        'provinsi','nasional','internasional') NOT NULL,
    capaian VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    tautan_bukti VARCHAR(500),
    status ENUM('terkirim','tolak','terbit')
        NOT NULL DEFAULT 'terkirim',
    dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
    diubah_pada DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(id_pengguna) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

CREATE TABLE riwayat_verifikasi (
    id_verifikasi INT AUTO_INCREMENT PRIMARY KEY,
    id_pengajuan INT NOT NULL,
    id_pemeriksa INT NOT NULL,
    keputusan ENUM('tolak','terbit') NOT NULL,
    catatan TEXT,
    diperiksa_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(id_pengajuan)
        REFERENCES pengajuan(id_pengajuan),
    FOREIGN KEY(id_pemeriksa) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

CREATE TABLE publikasi (
    id_publikasi INT AUTO_INCREMENT PRIMARY KEY,
    id_pengajuan INT NOT NULL,
    id_penerbit INT NOT NULL,
    media_publikasi ENUM('instagram','situs_web',
        'facebook','lainnya') NOT NULL,
    tautan_publikasi VARCHAR(500) NOT NULL,
    diterbitkan_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(id_pengajuan)
        REFERENCES pengajuan(id_pengajuan),
    FOREIGN KEY(id_penerbit) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;
