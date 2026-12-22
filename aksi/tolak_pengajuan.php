<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';
require_once __DIR__ . '/../konfigurasi/basis_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../media/pengajuan.php');
    exit;
}

$idPengajuan = (int) ($_POST['id_pengajuan'] ?? 0);
$catatan = trim($_POST['catatan'] ?? '');
$idPemeriksa = (int) $_SESSION['id_pengguna'];
$urlKembali = '../media/detail_pengajuan.php?id_pengajuan=' . $idPengajuan;

// Periksa token dan alasan penolakan
$galat = '';
if (!hash_equals($_SESSION['token_csrf'] ?? '', $_POST['token_csrf'] ?? '') || empty($_POST['token_csrf'])) {
    $galat = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
} elseif ($catatan === '' || mb_strlen($catatan) > 2000) {
    $galat = 'Alasan penolakan wajib diisi dan maksimal 2.000 karakter.';
}
if ($galat !== '') {
    $_SESSION['pesan_gagal'] = $galat;
    header('Location: ' . $urlKembali);
    exit;
}

// Transaksi: riwayat dan status harus tersimpan dua-duanya, atau tidak sama sekali
$koneksi->begin_transaction();
try {
    // FOR UPDATE mengunci baris supaya tidak diubah orang lain saat diproses
    $stmt = $koneksi->prepare("SELECT status FROM pengajuan WHERE id_pengajuan = ? FOR UPDATE");
    $stmt->bind_param('i', $idPengajuan);
    $stmt->execute();
    $pengajuan = $stmt->get_result()->fetch_assoc();

    if (!$pengajuan || $pengajuan['status'] !== 'terkirim') {
        $koneksi->rollback();
        $_SESSION['pesan_gagal'] = 'Pengajuan tidak ditemukan atau sudah diperiksa.';
    } else {
        $stmt = $koneksi->prepare(
            "INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan)
             VALUES (?, ?, 'tolak', ?)"
        );
        $stmt->bind_param('iis', $idPengajuan, $idPemeriksa, $catatan);
        $stmt->execute();

        $stmt = $koneksi->prepare("UPDATE pengajuan SET status = 'tolak' WHERE id_pengajuan = ?");
        $stmt->bind_param('i', $idPengajuan);
        $stmt->execute();

        $koneksi->commit();
        $_SESSION['pesan_sukses'] = 'Pengajuan berhasil ditolak dan alasan pemeriksaan telah dicatat.';
    }
} catch (mysqli_sql_exception $exception) {
    $koneksi->rollback();
    error_log('Gagal menolak pengajuan: ' . $exception->getMessage());
    $_SESSION['pesan_gagal'] = 'Penolakan gagal disimpan. Silakan coba lagi.';
}

header('Location: ' . $urlKembali);
exit;
