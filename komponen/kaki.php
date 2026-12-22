<?php
$daftarSkripTambahan = $skripTambahan ?? [];
if (is_string($daftarSkripTambahan)) {
    $daftarSkripTambahan = [$daftarSkripTambahan];
}
if (!is_array($daftarSkripTambahan)) {
    $daftarSkripTambahan = [];
}
?>
<footer class="rams-footer border-top bg-white px-3 px-md-4 py-3">
    <div class="container-fluid text-center text-md-start">
        <small class="text-secondary">
            &copy; <?= date('Y') ?> RAMS (Recognition and Achievement Management System) -
            Program Studi Sistem Informasi
        </small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"
    crossorigin="anonymous"></script>
<script src="<?= htmlspecialchars($jalurAkar, ENT_QUOTES, 'UTF-8') ?>/aset/js/skrip.js"></script>
<?php foreach ($daftarSkripTambahan as $skrip): ?>
    <?php if (is_string($skrip) && trim($skrip) !== ''): ?>
        <?php
        $skrip = trim($skrip);
        $sumberSkrip = preg_match('~^https?://~i', $skrip)
            ? $skrip
            : rtrim($jalurAkar, '/') . '/' . ltrim($skrip, '/');
        ?>
        <script src="<?= htmlspecialchars($sumberSkrip, ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
<?php endforeach; ?>

</body>
</html>
