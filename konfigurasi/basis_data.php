<?php
// Kesalahan MySQL dilempar sebagai exception
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Pengaturan bawaan Laragon: pengguna root tanpa kata sandi
$host = getenv('RAMS_DB_HOST') ?: '127.0.0.1';
$user = getenv('RAMS_DB_USER') ?: 'root';
$password = getenv('RAMS_DB_PASSWORD') ?: '';

$koneksi = new mysqli($host, $user, $password, 'rams');
$koneksi->set_charset('utf8mb4');
