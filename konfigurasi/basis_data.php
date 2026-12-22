<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$hostDatabase = getenv('RAMS_DB_HOST');
$userDatabase = getenv('RAMS_DB_USER');
$passwordDatabase = getenv('RAMS_DB_PASSWORD');

$hostDatabase = $hostDatabase !== false && $hostDatabase !== '' ? $hostDatabase : '127.0.0.1';
$userDatabase = $userDatabase !== false && $userDatabase !== '' ? $userDatabase : 'root';
$passwordDatabase = $passwordDatabase !== false ? $passwordDatabase : '';

$koneksi = new mysqli($hostDatabase, $userDatabase, $passwordDatabase, 'rams');
$koneksi->set_charset('utf8mb4');
