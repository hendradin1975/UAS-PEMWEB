<?php
session_start();

// Hapus semua data sesi, lalu kembali ke halaman masuk
session_unset();
session_destroy();

header('Location: masuk.php');
exit;
