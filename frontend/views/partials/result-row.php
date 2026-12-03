<?php
$primaryImage  = $product['images'][0]['url'] ?? '';
$discountBadge = null;
$originalBadge = null;
foreach ($product['badges'] ?? [] as $b) {
    if (($b['type'] ?? '') === 'SIMPLEDiscountTokenType') $discountBadge = $b;
    if (($b['type'] ?? '') === 'Original')               $originalBadge  = $b;
}
$price     = (float)$product['price'];
$yaBank    = $product['ya_bank_price'] !== null ? (float)$product['ya_bank_price'] : null;
$current   = $yaBank ?? $price;
$hasOld    = $yaBank !== null;
$cross     = (bool)($product['is_cross_border'] ?? false);
$osku      = $product['osku_id'];
$title     = $product['title'];
$brand     = $product['brand_name'] ?? '';
$rating    = $product['rating'] !== null ? (float)$product['rating'] : null;
$reviewCnt = (int)$product['review_count'];
$soldCnt   = (int)$product['sold_count'];
$isExpress = (bool)$product['is_express'];
$isUltima  = (bool)$product['is_ultima'];
$color     = $product['color'] ?? '';
?>
<article class="result-row" data-result-osku="<?= e($osku) ?>">
    <div class="result-row__image-wrap">
        <?php if ($primaryImage): ?>
            <img src="<?= e($primaryImage) ?>" alt="<?= e($title) ?>" class="result-row__image" loading="lazy">
        <?php endif ?>
        <?php if ($discountBadge): ?>
            <span class="result-row__discount-badge"><?= e($discountBadge['title']) ?></span>
        <?php endif ?>
    </div>

    <div class="result-row__body">
        <?php if ($brand): ?>
            <span class="result-row__brand"><?= e($brand) ?></span>
        <?php endif ?>
        <h3 class="result-row__title"><?= e($title) ?></h3>

        <?php if ($rating !== null): ?>
            <div class="result-row__rating-row">
                <span class="result-row__rating">
                    <?= icon('star', 14) ?>
                    <?= e(number_format($rating, 1)) ?>
                </span>
                <?php if ($reviewCnt > 0): ?>
                    <span class="result-row__review-count">(<?= number_format($reviewCnt, 0, '.', ' ') ?>)</span>
                <?php endif ?>
                <?php if ($soldCnt > 0): ?>
                    <span class="result-row__dot">·</span>
                    <span class="result-row__sold-count"><?= number_format($soldCnt, 0, '.', ' ') ?> купили</span>
                <?php endif ?>
            </div>
        <?php endif ?>

        <div class="result-row__tags">
            <?php if ($originalBadge): ?>
                <span class="result-row__tag result-row__tag--gold"><?= e($originalBadge['title']) ?></span>
            <?php endif ?>
            <?php if ($isExpress): ?><span class="result-row__tag">Экспресс</span><?php endif ?>
            <?php if ($isUltima):  ?><span class="result-row__tag">Ultima</span><?php endif ?>
            <?php if ($cross):     ?><span class="result-row__tag">Из-за рубежа</span><?php endif ?>
            <?php if ($color):     ?><span class="result-row__tag"><?= e($color) ?></span><?php endif ?>
        </div>

        <?php if ($isExpress): ?>
            <span class="result-row__delivery-info">Завтра, курьер</span>
        <?php endif ?>
    </div>

    <div class="result-row__right">
        <div class="result-row__prices">
            <span class="result-row__price"><?= number_format($current, 0, '.', ' ') ?> ₽</span>
            <?php if ($hasOld): ?>
                <span class="result-row__old-price"><?= number_format($price, 0, '.', ' ') ?> ₽</span>
            <?php endif ?>
        </div>

        <div class="result-row__actions">
            <button type="button" class="result-row__fav-btn" data-action="fav" aria-label="В избранное" aria-pressed="false">
                <?= icon('heart', 20) ?>
            </button>
            <button type="button" class="result-row__cart-btn" data-action="cart" aria-label="В корзину">
                <span class="result-row__cart-icon"><?= icon('cart', 20) ?></span>
                <span class="result-row__cart-text">В корзине</span>
            </button>
        </div>
    </div>
</article>