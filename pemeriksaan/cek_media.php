<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$idPenggunaSession = filter_var($_SESSION['id_pengguna'] ?? null, FILTER_VALIDATE_INT);
if (($_SESSION['peran'] ?? null) !== 'media' || $idPenggunaSession === false || $idPenggunaSession < 1) {
    $jalurSkrip = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $jalurAkar = dirname(dirname($jalurSkrip));
    $jalurAkar = rtrim($jalurAkar, '/');

    header('Location: ' . $jalurAkar . '/masuk.php');
    exit;
}
