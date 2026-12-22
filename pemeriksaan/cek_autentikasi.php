<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Makassar');

// Belum masuk: kembali ke halaman masuk
if (!isset($_SESSION['id_pengguna'])) {
    header('Location: ../masuk.php');
    exit;
}
