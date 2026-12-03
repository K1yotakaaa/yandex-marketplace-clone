<?php
$primaryImage  = $product['images'][0]['url'] ?? '';
$discountBadge = null;
$originalBadge = null;
foreach ($product['badges'] ?? [] as $b) {
    if (($b['type'] ?? '') === 'SIMPLEDiscountTokenType') $discountBadge = $b;
    if (($b['type'] ?? '') === 'Original')              $originalBadge = $b;
}
$yaBankPrice   = $product['ya_bank_price'];
$price         = (float)$product['price'];
$displayPrice  = $yaBankPrice !== null ? (float)$yaBankPrice : $price;
$hasDiscount   = $discountBadge !== null || $yaBankPrice !== null;
$crossBorder   = (bool)($product['is_cross_border'] ?? false);
?>
<article
    class="product-card"
    data-osku="<?= e($product['osku_id']) ?>"
>
    <div class="product-card__image-wrap">
        <?php if ($primaryImage): ?>
            <img
                src="<?= e($primaryImage) ?>"
                alt="<?= e($product['title']) ?>"
                class="product-card__image"
                loading="lazy"
            >
        <?php endif ?>
        <?php if ($discountBadge): ?>
            <span class="product-card__badge"><?= e($discountBadge['title']) ?></span>
        <?php endif ?>
        <button
            type="button"
            class="product-card__fav"
            data-action="fav"
            aria-label="В избранное"
            aria-pressed="false"
        >
            <?= icon('heart', 30) ?>
        </button>
    </div>
    <div class="product-card__body">
        <h3 class="product-card__title"><?= e($product['title']) ?></h3>
        <div class="product-card__prices">
            <span class="product-card__price"><?= number_format($displayPrice, 0, '.', ' ') ?> ₽</span>
            <?php if ($yaBankPrice !== null): ?>
                <span class="product-card__price-struck"><?= number_format($price, 0, '.', ' ') ?> ₽</span>
            <?php endif ?>
        </div>
        <div class="product-card__footer">
            <div class="product-card__meta">
                <?php if ($originalBadge): ?>
                    <span class="product-card__tag product-card__tag--gold"><?= e($originalBadge['title']) ?></span>
                <?php elseif ($hasDiscount): ?>
                    <span class="product-card__tag">Скидка</span>
                <?php endif ?>
                <?php if ($crossBorder): ?>
                    <span class="product-card__tag">Из-за рубежа</span>
                <?php endif ?>
            </div>
            <button
                type="button"
                class="product-card__cart"
                data-action="cart"
                aria-label="В корзину"
            >
                <?= icon('cart', 18) ?>
            </button>
        </div>
    </div>
</article>