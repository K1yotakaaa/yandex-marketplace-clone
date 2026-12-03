<?php
$primaryImage  = $product['images'][0]['url'] ?? '';
$isFav         = !empty($product['_is_fav']);
$inCart        = !empty($product['_in_cart']);
$price         = (float)$product['price'];
$title         = $product['title'];
$oskuId        = $product['osku_id'];
?>
<article class="product-mini-card" data-osku="<?= e($oskuId) ?>">
    <a href="/product/<?= e(rawurlencode($oskuId)) ?>" class="product-mini-card__link">
        <div class="product-mini-card__image-wrap">
            <?php if ($primaryImage): ?>
                <img
                    src="<?= e($primaryImage) ?>"
                    alt="<?= e($title) ?>"
                    class="product-mini-card__image"
                    loading="lazy"
                >
            <?php endif ?>
        </div>
    </a>

    <button
        type="button"
        class="product-mini-card__fav<?= $isFav ? ' is-active' : '' ?>"
        data-action="fav"
        aria-label="В избранное"
        aria-pressed="<?= $isFav ? 'true' : 'false' ?>"
    ><?= icon('heart', 18) ?></button>

    <div class="product-mini-card__body">
        <a href="/product/<?= e(rawurlencode($oskuId)) ?>" class="product-mini-card__title"><?= e($title) ?></a>
        <div class="product-mini-card__bottom">
            <span class="product-mini-card__price"><?= number_format($price, 0, '.', ' ') ?> ₽</span>
            <button
                type="button"
                class="product-mini-card__cart<?= $inCart ? ' is-in-cart' : '' ?>"
                data-action="cart"
                aria-label="<?= $inCart ? 'В корзине' : 'В корзину' ?>"
            ><?= icon('cart', 18) ?></button>
        </div>
    </div>
</article>