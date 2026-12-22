<?php
date_default_timezone_set('Asia/Makassar');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hanya Tim Media yang boleh membuka halaman ini
if (($_SESSION['peran'] ?? '') !== 'media') {
    header('Location: ../masuk.php');
    exit;
}
