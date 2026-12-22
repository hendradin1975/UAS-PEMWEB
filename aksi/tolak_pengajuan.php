<?php
require_once __DIR__ . '/../pemeriksaan/cek_media.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode permintaan tidak diizinkan.');
}

$idPengajuan = filter_var($_POST['id_pengajuan'] ?? null, FILTER_VALIDATE_INT);
$jalurSkrip = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$jalurAkar = rtrim(dirname(dirname($jalurSkrip)), '/');
$urlKembali = $idPengajuan !== false && $idPengajuan > 0
    ? $jalurAkar . '/media/detail_pengajuan.php?id_pengajuan=' . $idPengajuan
    : $jalurAkar . '/media/pengajuan.php';

$tokenSession = $_SESSION['token_csrf'] ?? '';
$tokenForm = $_POST['token_csrf'] ?? '';
if (
    $idPengajuan === false || $idPengajuan < 1
    || !is_string($tokenSession) || $tokenSession === ''
    || !is_string($tokenForm) || !hash_equals($tokenSession, $tokenForm)
) {
    $_SESSION['pesan_gagal'] = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    header('Location: ' . $urlKembali);
    exit;
}

$catatan = $_POST['catatan'] ?? '';
if (!is_string($catatan)) {
    $catatan = '';
}
$catatan = trim($catatan);
if ($catatan === '' || strlen($catatan) > 8000) {
    $_SESSION['pesan_gagal'] = 'Alasan penolakan wajib diisi dan tidak boleh melebihi 2.000 karakter.';
    header('Location: ' . $urlKembali);
    exit;
}

$transaksiAktif = false;
try {
    require_once __DIR__ . '/../konfigurasi/basis_data.php';

    $koneksi->begin_transaction();
    $transaksiAktif = true;

    $pernyataanStatus = $koneksi->prepare(
        'SELECT status FROM pengajuan WHERE id_pengajuan = ? FOR UPDATE'
    );
    $pernyataanStatus->bind_param('i', $idPengajuan);
    $pernyataanStatus->execute();
    $pernyataanStatus->bind_result($statusAktual);
    $pengajuanAda = $pernyataanStatus->fetch();
    $pernyataanStatus->close();

    if (!$pengajuanAda || $statusAktual !== 'terkirim') {
        $koneksi->rollback();
        $transaksiAktif = false;
        $_SESSION['pesan_gagal'] = !$pengajuanAda
            ? 'Pengajuan tidak ditemukan.'
            : 'Pengajuan ini sudah diperiksa dan tidak dapat ditolak kembali.';
        header('Location: ' . $urlKembali);
        exit;
    }

    $idPemeriksa = (int) $_SESSION['id_pengguna'];
    $keputusan = 'tolak';
    $pernyataanRiwayat = $koneksi->prepare(
        'INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan)
        VALUES (?, ?, ?, ?)'
    );
    $pernyataanRiwayat->bind_param('iiss', $idPengajuan, $idPemeriksa, $keputusan, $catatan);
    $pernyataanRiwayat->execute();
    $pernyataanRiwayat->close();

    $pernyataanUbahStatus = $koneksi->prepare(
        "UPDATE pengajuan SET status = 'tolak' WHERE id_pengajuan = ? AND status = 'terkirim'"
    );
    $pernyataanUbahStatus->bind_param('i', $idPengajuan);
    $pernyataanUbahStatus->execute();
    $barisDiubah = $pernyataanUbahStatus->affected_rows;
    $pernyataanUbahStatus->close();

    if ($barisDiubah !== 1) {
        $koneksi->rollback();
        $transaksiAktif = false;
        $_SESSION['pesan_gagal'] = 'Status pengajuan berubah. Muat ulang halaman sebelum mencoba lagi.';
        header('Location: ' . $urlKembali);
        exit;
    }

    $koneksi->commit();
    $transaksiAktif = false;
    $_SESSION['pesan_sukses'] = 'Pengajuan berhasil ditolak dan alasan pemeriksaan telah dicatat.';
} catch (mysqli_sql_exception $exception) {
    if ($transaksiAktif) {
        $koneksi->rollback();
    }
    error_log('Gagal menolak pengajuan: ' . $exception->getMessage());
    $_SESSION['pesan_gagal'] = 'Penolakan gagal disimpan. Silakan coba lagi.';
}

header('Location: ' . $urlKembali);
exit;