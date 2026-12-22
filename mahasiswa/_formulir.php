<?php
// Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 5
// Formulir pengajuan, dipakai oleh tambah_pengajuan.php dan ubah_pengajuan.php.
// Butuh dua variabel: $p (data lama; array kosong untuk pengajuan baru) dan $aksi (tujuan form).
// Kalau pengiriman sebelumnya gagal, tampilkan lagi isian yang tadi
$p = array_merge($p, $_SESSION['isian'] ?? []);
unset($_SESSION['isian']);
$nilai = fn(string $kolom): string => htmlspecialchars($p[$kolom] ?? '');
?>
<form method="post" action="<?= $aksi ?>" class="rams-card p-4">
    <?php if (!empty($p['id_pengajuan'])): ?>
        <input type="hidden" name="id_pengajuan" value="<?= (int) $p['id_pengajuan'] ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label for="judul" class="form-label">Judul prestasi</label>
        <input type="text" id="judul" name="judul" class="form-control" maxlength="255" required value="<?= $nilai('judul') ?>">
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="kategori" class="form-label">Kategori</label>
            <select id="kategori" name="kategori" class="form-select" required
                data-pilihan="<?= htmlspecialchars(json_encode(SUBKATEGORI)) ?>">
                <option value="">— pilih kategori —</option>
                <?php foreach (array_keys(SUBKATEGORI) as $kat): ?>
                    <option value="<?= $kat ?>" <?= ($p['kategori'] ?? '') === $kat ? 'selected' : '' ?>><?= ucfirst($kat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label for="subkategori" class="form-label">Subkategori</label>
            <select id="subkategori" name="subkategori" class="form-select" required
                data-terpilih="<?= $nilai('subkategori') ?>"></select>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="nama_kegiatan" class="form-label">Nama kegiatan</label>
            <input type="text" id="nama_kegiatan" name="nama_kegiatan" class="form-control" maxlength="255" required value="<?= $nilai('nama_kegiatan') ?>">
        </div>
        <div class="col-md-6 mb-3">
            <label for="penyelenggara" class="form-label">Penyelenggara</label>
            <input type="text" id="penyelenggara" name="penyelenggara" class="form-control" maxlength="150" required value="<?= $nilai('penyelenggara') ?>">
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="tanggal_kegiatan" class="form-label">Tanggal kegiatan</label>
            <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" class="form-control" required value="<?= $nilai('tanggal_kegiatan') ?>">
        </div>
        <div class="col-md-6 mb-3">
            <label for="lokasi" class="form-label">Lokasi <span class="text-secondary">(opsional)</span></label>
            <input type="text" id="lokasi" name="lokasi" class="form-control" maxlength="150" value="<?= $nilai('lokasi') ?>">
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="tingkat_kegiatan" class="form-label">Tingkat kegiatan</label>
            <select id="tingkat_kegiatan" name="tingkat_kegiatan" class="form-select" required>
                <option value="">— pilih tingkat —</option>
                <?php foreach (TINGKAT_KEGIATAN as $kode => $label): ?>
                    <option value="<?= $kode ?>" <?= ($p['tingkat_kegiatan'] ?? '') === $kode ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label for="capaian" class="form-label">Capaian</label>
            <input type="text" id="capaian" name="capaian" class="form-control" maxlength="150" required
                placeholder="mis. Juara I, Finalis" value="<?= $nilai('capaian') ?>">
        </div>
    </div>

    <div class="mb-3">
        <label for="deskripsi" class="form-label">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" class="form-control" rows="4" required><?= $nilai('deskripsi') ?></textarea>
    </div>

    <div class="mb-4">
        <label for="tautan_bukti" class="form-label">Tautan bukti <span class="text-secondary">(opsional)</span></label>
        <input type="url" id="tautan_bukti" name="tautan_bukti" class="form-control" maxlength="500"
            placeholder="https://..." value="<?= $nilai('tautan_bukti') ?>">
    </div>

    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Kirim</button>
    <a href="pengajuan.php" class="btn btn-outline-secondary">Batal</a>
</form>
