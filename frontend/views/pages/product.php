<?php
$imgs   = array_column($product['images'], 'url');
$badges = [];
foreach ($product['badges'] as $b) {
    $badges[$b['badge_type']] = $b['badge_title'];
}

$price     = (float)$product['price'];
$yaBank    = $product['ya_bank_price'] !== null ? (float)$product['ya_bank_price'] : null;
$discount  = $badges['SIMPLEDiscountTokenType'] ?? null;
$original  = $badges['Original'] ?? null;

$currentPrice = $yaBank ?? $price;
$strikePrice  = $yaBank !== null ? $price : null;
$discountPct  = $strikePrice !== null ? round((1 - $currentPrice / $strikePrice) * 100) : null;

$breadcrumbs = $product['breadcrumbs'] ?? [];

$specGroups = [];
foreach ($product['specs'] as $s) {
    $specGroups[$s['group_name']][] = $s;
}
?>
<div class="product-page">
    <div class="product-page__container">
        <div class="product-page__top">

            <div class="gallery" data-gallery data-count="<?= count($imgs) ?>">
                <?php if (count($imgs) > 1): ?>
                    <ul class="gallery__thumbs" data-gallery-thumbs>
                        <?php foreach ($imgs as $i => $url): ?>
                            <li>
                                <button type="button"
                                        class="gallery__thumb<?= $i === 0 ? ' is-active' : '' ?>"
                                        data-index="<?= $i ?>"
                                        aria-label="Фото <?= $i + 1 ?>">
                                    <img src="<?= e($url) ?>" alt="" loading="lazy">
                                </button>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>

                <div class="gallery__main" tabindex="<?= count($imgs) > 1 ? '0' : '-1' ?>">
                    <img src="<?= e($imgs[0] ?? '') ?>" alt="<?= e($product['title']) ?>" class="gallery__main-img" data-gallery-main>

                    <?php if (count($imgs) > 1): ?>
                        <button type="button" class="gallery__arrow gallery__arrow--left" data-gallery-prev aria-label="Предыдущее фото">
                            <?= icon('chevron-left', 20) ?>
                        </button>
                        <button type="button" class="gallery__arrow gallery__arrow--right" data-gallery-next aria-label="Следующее фото">
                            <?= icon('chevron-right', 20) ?>
                        </button>

                        <span class="gallery__counter">
                            <span data-gallery-current>1</span> / <?= count($imgs) ?>
                        </span>

                        <div class="gallery__dots">
                            <?php foreach ($imgs as $i => $url): ?>
                                <button type="button"
                                        class="gallery__dot<?= $i === 0 ? ' is-active' : '' ?>"
                                        data-index="<?= $i ?>"
                                        aria-label="Фото <?= $i + 1 ?>"></button>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </div>
            </div>

            <div class="product-info">
                <?php if (!empty($breadcrumbs)): ?>
                    <nav class="product-info__breadcrumbs" aria-label="Хлебные крошки">
                        <?php foreach ($breadcrumbs as $i => $crumb): ?>
                            <span class="product-info__crumb-wrap">
                                <span class="product-info__crumb<?= $i === count($breadcrumbs) - 1 ? ' is-active' : '' ?>"><?= e($crumb) ?></span>
                                <?php if ($i < count($breadcrumbs) - 1): ?>
                                    <span class="product-info__crumb-div">•</span>
                                <?php endif ?>
                            </span>
                        <?php endforeach ?>
                    </nav>
                <?php endif ?>

                <h1 class="product-info__title"><?= e($product['title']) ?></h1>

                <div class="product-info__meta">
                    <?php if ($product['rating'] !== null): ?>
                        <span class="product-info__rating">
                            <?= icon('star', 14) ?>
                            <?= e((string)$product['rating']) ?>
                        </span>
                    <?php endif ?>
                    <?php if ($product['review_count'] > 0): ?>
                        <span class="product-info__meta-item">(<?= (int)$product['review_count'] ?>)</span>
                    <?php endif ?>
                    <?php if ($product['sold_count'] > 0): ?>
                        <span class="product-info__meta-dot">·</span>
                        <span class="product-info__meta-item"><?= number_format($product['sold_count'], 0, '.', ' ') ?> купили</span>
                    <?php endif ?>
                </div>

                <?php if (!empty($product['description'])): ?>
                    <p class="product-info__description"><?= e($product['description']) ?></p>
                <?php endif ?>
            </div>

            <aside class="buy-panel" data-buy-panel data-osku="<?= e($product['osku_id']) ?>">
                <?php if ($discount): ?>
                    <div class="buy-panel__promo">
                        <span class="buy-panel__promo-title"><?= e($discount) ?></span>
                        <span class="buy-panel__promo-sub">Скидка недели</span>
                    </div>
                <?php endif ?>

                <div class="buy-panel__prices">
                    <div class="buy-panel__price-row">
                        <span class="buy-panel__price"><?= number_format($currentPrice, 0, '.', ' ') ?> ₽</span>
                        <?php if ($strikePrice !== null): ?>
                            <span class="buy-panel__strike"><?= number_format($strikePrice, 0, '.', ' ') ?> ₽</span>
                            <?php if ($discountPct !== null): ?>
                                <span class="buy-panel__discount">−<?= $discountPct ?>%</span>
                            <?php endif ?>
                        <?php endif ?>
                    </div>
                </div>

                <div class="buy-panel__actions">
                    <button type="button" class="buy-panel__buy-now" data-action="buy-now">Купить сейчас</button>
                    <button type="button" class="buy-panel__cart" data-action="add-cart">В корзину</button>
                </div>

                <div class="buy-panel__links">
                    <button type="button" class="buy-panel__link">
                        <?= icon('compare', 16) ?> Сравнить
                    </button>
                    <button type="button" class="buy-panel__link" data-action="fav">
                        <?= icon('heart', 16) ?> <span data-fav-text>В избранное</span>
                    </button>
                    <button type="button" class="buy-panel__link">
                        <?= icon('share', 16) ?> Поделиться
                    </button>
                </div>

                <div class="buy-panel__info">
                    <div class="buy-panel__info-row">
                        <span class="buy-panel__info-label">Доставка</span>
                        <span class="buy-panel__info-val">Завтра, курьер</span>
                    </div>
                    <?php if (!empty($product['warranty'])): ?>
                        <div class="buy-panel__info-row">
                            <span class="buy-panel__info-label">Гарантия</span>
                            <span class="buy-panel__info-val"><?= e($product['warranty']) ?></span>
                        </div>
                    <?php endif ?>
                    <div class="buy-panel__info-row">
                        <span class="buy-panel__info-label">Продавец</span>
                        <span class="buy-panel__info-val">Market Official</span>
                    </div>
                </div>
            </aside>

        </div>

        <?php if (!empty($specGroups)): ?>
            <section class="specs">
                <h2 class="specs__title">Характеристики</h2>
                <div class="specs__groups">
                    <?php foreach ($specGroups as $groupName => $items): ?>
                        <div class="specs__group">
                            <h3 class="specs__group-title"><?= e($groupName) ?></h3>
                            <dl class="specs__items">
                                <?php foreach ($items as $item): ?>
                                    <div class="specs__item">
                                        <dt class="specs__label"><?= e($item['label']) ?></dt>
                                        <dd class="specs__value"><?= e($item['value']) ?></dd>
                                    </div>
                                <?php endforeach ?>
                            </dl>
                        </div>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endif ?>

        <?php
        $attributes = [];
        if (!empty($product['attributes'])) {
            if (is_string($product['attributes'])) {
                $attributes = json_decode($product['attributes'], true) ?: [];
            } elseif (is_array($product['attributes'])) {
                $attributes = $product['attributes'];
            }
        }
        ?>
        <?php if (!empty($attributes)): ?>
            <section class="specs" style="margin-top: 24px;">
                <h2 class="specs__title">Дополнительные параметры</h2>
                <div class="specs__groups">
                    <div class="specs__group">
                        <h3 class="specs__group-title">Технические данные</h3>
                        <dl class="specs__items">
                            <?php foreach ($attributes as $key => $value): ?>
                                <?php if (is_array($value) || is_object($value)) continue; ?>
                                <div class="specs__item">
                                    <dt class="specs__label"><?= e(ucfirst(str_replace('_', ' ', $key))) ?></dt>
                                    <dd class="specs__value"><?= e((string)$value) ?></dd>
                                </div>
                            <?php endforeach ?>
                        </dl>
                    </div>
                </div>
            </section>
        <?php endif ?>
    </div>
</div>