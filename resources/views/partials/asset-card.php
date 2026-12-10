<?php
// Variabel yang diharapkan: $asset (array), $isPriority (bool, default false)
$isPriority = $isPriority ?? false;
$img        = asset_image_url($asset['thumbnail_path'] ?? '', true, 480, 75);
$loadAttrs  = $isPriority
    ? 'fetchpriority="high" decoding="async"'
    : 'loading="lazy" decoding="async"';
$price      = (int) ($asset['price'] ?? 0);
?>
<div class="col-12 col-sm-6 col-lg-3">
    <a href="/detail?slug=<?= urlencode((string) ($asset['slug'] ?? '')) ?>" class="card asset-card h-100 text-decoration-none">
        <div class="asset-card-thumb-wrapper">
            <img src="<?= htmlspecialchars($img['src'], ENT_QUOTES, 'UTF-8') ?>"
                 onerror="this.onerror=null;this.src='<?= htmlspecialchars($img['fallback'], ENT_QUOTES, 'UTF-8') ?>';"
                 alt="<?= htmlspecialchars((string) ($asset['title'] ?? 'Aset IndoFX'), ENT_QUOTES, 'UTF-8') ?>"
                 class="asset-card-thumb"
                 width="480"
                 height="300"
                 <?= $loadAttrs ?>>
        </div>
        <div class="card-body">
            <small class="text-muted d-block"><?= htmlspecialchars((string) ($asset['seller_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small>
            <h6 class="fw-bold text-dark mb-2"><?= htmlspecialchars((string) ($asset['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h6>
            <span class="fw-extrabold text-dark">
                <?= $price <= 0 ? 'Gratis' : 'Rp' . number_format($price, 0, ',', '.') ?>
            </span>
        </div>
    </a>
</div>