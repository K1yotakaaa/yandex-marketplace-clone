<div class="main-page">

    <!-- Category strip -->
    <div class="category-strip">
        <ul class="category-strip__list">
            <?php foreach ($strip as $item): ?>
                <li class="category-strip__item">
                    <a href="/search?q=<?= e($item['name']) ?>"
                       class="category-strip__pill<?= ($item['variant'] ?? '') === 'promo' ? ' category-strip__pill--promo' : '' ?>">
                        <?php if (($item['variant'] ?? '') === 'promo'): ?>
                            <span class="category-strip__dot" aria-hidden="true"></span>
                        <?php endif ?>
                        <?= e($item['label']) ?>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
        <div class="category-strip__right">
            <span class="category-strip__city">Москва</span>
            <span class="category-strip__divider">·</span>
            <a href="#" class="category-strip__city-link">Укажите адрес</a>
        </div>
    </div>

    <!-- Promo banners (3 copies for infinite scroll) -->
    <section class="promo-banners">
        <div class="promo-banners__scroller" data-banner-scroller>
            <?php for ($copy = 0; $copy < 3; $copy++): ?>
                <?php foreach ($banners as $b): ?>
                    <div class="promo-banners__slide" data-banner-slide>
                        <?php
                        $bg = $b['background'] ?? '#1a1a1a';
                        $styleBg = $b['image_url']
                            ? 'url(' . e($b['image_url']) . ') center/cover no-repeat, ' . e($bg)
                            : e($bg);
                        ?>
                        <a href="#" class="promo-banners__tile" style="background: <?= $styleBg ?>">
                            <div class="promo-banners__content">
                                <?php if (!empty($b['subtitle'])): ?>
                                    <p class="promo-banners__subtitle"><?= e($b['subtitle']) ?></p>
                                <?php endif ?>
                            </div>
                            <span class="promo-banners__ad">РЕКЛАМА</span>
                        </a>
                    </div>
                <?php endforeach ?>
            <?php endfor ?>
        </div>
    </section>

    <!-- Product grid -->
    <section class="product-grid">
        <div class="product-grid__grid" data-product-grid>
            <?php foreach ($products as $p): ?>
                <?php $product = $p; require __DIR__ . '/../partials/product-card.php'; ?>
            <?php endforeach ?>
        </div>
    </section>

</div>