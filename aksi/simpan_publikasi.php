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

$mediaPublikasi = $_POST['media_publikasi'] ?? '';
$tautanPublikasi = $_POST['tautan_publikasi'] ?? '';
$mediaDiizinkan = ['instagram', 'situs_web', 'facebook', 'lainnya'];
if (!is_string($mediaPublikasi) || !in_array($mediaPublikasi, $mediaDiizinkan, true)) {
    $_SESSION['pesan_gagal'] = 'Pilih media publikasi yang valid.';
    header('Location: ' . $urlKembali);
    exit;
}

if (!is_string($tautanPublikasi)) {
    $tautanPublikasi = '';
}
$tautanPublikasi = trim($tautanPublikasi);
$skemaTautan = strtolower((string) parse_url($tautanPublikasi, PHP_URL_SCHEME));
if (
    strlen($tautanPublikasi) > 500
    || filter_var($tautanPublikasi, FILTER_VALIDATE_URL) === false
    || !in_array($skemaTautan, ['http', 'https'], true)
) {
    $_SESSION['pesan_gagal'] = 'Masukkan URL publikasi HTTP atau HTTPS yang valid (maksimal 500 karakter).';
    header('Location: ' . $urlKembali);
    exit;
}

$transaksiAktif = false;
$pesanBerhasil = '';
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

    if (!$pengajuanAda || !in_array($statusAktual, ['terkirim', 'terbit'], true)) {
        $koneksi->rollback();
        $transaksiAktif = false;
        $_SESSION['pesan_gagal'] = !$pengajuanAda
            ? 'Pengajuan tidak ditemukan.'
            : 'Pengajuan yang ditolak tidak dapat diterbitkan sebelum dikirim ulang mahasiswa.';
        header('Location: ' . $urlKembali);
        exit;
    }

    $idPenerbit = (int) $_SESSION['id_pengguna'];
    $pernyataanPublikasi = $koneksi->prepare(
        'INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi)
        VALUES (?, ?, ?, ?)'
    );
    $pernyataanPublikasi->bind_param(
        'iiss',
        $idPengajuan,
        $idPenerbit,
        $mediaPublikasi,
        $tautanPublikasi
    );
    $pernyataanPublikasi->execute();
    $pernyataanPublikasi->close();

    if ($statusAktual === 'terkirim') {
        $keputusan = 'terbit';
        $catatan = null;
        $pernyataanRiwayat = $koneksi->prepare(
            'INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan)
            VALUES (?, ?, ?, ?)'
        );
        $pernyataanRiwayat->bind_param('iiss', $idPengajuan, $idPenerbit, $keputusan, $catatan);
        $pernyataanRiwayat->execute();
        $pernyataanRiwayat->close();

        $pernyataanUbahStatus = $koneksi->prepare(
            "UPDATE pengajuan SET status = 'terbit' WHERE id_pengajuan = ? AND status = 'terkirim'"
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

        $pesanBerhasil = 'Pengajuan berhasil diterbitkan dan tautan publikasi telah disimpan.';
    } else {
        $pesanBerhasil = 'Tautan publikasi tambahan berhasil disimpan.';
    }

    $koneksi->commit();
    $transaksiAktif = false;
    $_SESSION['pesan_sukses'] = $pesanBerhasil;
} catch (mysqli_sql_exception $exception) {
    if ($transaksiAktif) {
        $koneksi->rollback();
    }
    error_log('Gagal menyimpan publikasi: ' . $exception->getMessage());
    $_SESSION['pesan_gagal'] = 'Publikasi gagal disimpan. Silakan coba lagi.';
}

header('Location: ' . $urlKembali);
exit;