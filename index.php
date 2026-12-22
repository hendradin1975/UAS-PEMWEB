<?php
session_start();

// Arahkan pengguna ke halaman sesuai perannya
$peran = $_SESSION['peran'] ?? '';
if ($peran === 'media') {
    header('Location: media/dasbor.php');
} elseif ($peran === 'mahasiswa') {
    header('Location: mahasiswa/dasbor.php');
} else {
    header('Location: masuk.php');
}
exit;
