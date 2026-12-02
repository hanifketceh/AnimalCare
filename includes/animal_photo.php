<div class="animal-photo">
    <?php if (!empty($hewan['foto_path'])): ?>
        <img src="<?= h($hewan['foto_path']) ?>" alt="Foto <?= h($hewan['nama_hewan'] ?: $hewan['jenis_hewan']) ?>" loading="lazy">
    <?php else: ?>
        <div class="animal-photo-placeholder" role="img" aria-label="Foto <?= h($hewan['nama_hewan'] ?: $hewan['jenis_hewan']) ?> belum tersedia">
            <svg viewBox="0 0 64 64" aria-hidden="true" focusable="false">
                <circle cx="18" cy="18" r="6"></circle>
                <circle cx="31" cy="12" r="6"></circle>
                <circle cx="45" cy="17" r="6"></circle>
                <circle cx="12" cy="32" r="5"></circle>
                <circle cx="51" cy="31" r="5"></circle>
                <path d="M32 25c-9 0-17 8-17 17 0 6 5 9 10 6 3-2 5-2 7-2s4 0 7 2c5 3 10 0 10-6 0-9-8-17-17-17z"></path>
            </svg>
            <span>Foto belum tersedia</span>
        </div>
    <?php endif; ?>
</div>
