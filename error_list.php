<?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
        <strong>Data belum bisa disimpan:</strong>
        <ul>
            <?php foreach ($errors as $pesan): ?>
                <li><?= e($pesan) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
