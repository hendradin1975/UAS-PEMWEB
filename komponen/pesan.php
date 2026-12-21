<?php // Penjelasan baris per baris: PANDUAN_MAHASISWA.md bagian 2 ?>
<?php foreach (['pesan' => 'success', 'galat' => 'danger'] as $kunci => $warna): ?>
    <?php if (!empty($_SESSION[$kunci])): ?>
        <div class="alert alert-<?= $warna ?>"><?= htmlspecialchars($_SESSION[$kunci]) ?></div>
        <?php unset($_SESSION[$kunci]); ?>
    <?php endif; ?>
<?php endforeach; ?>
