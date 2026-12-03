<?php
$isActive = fn($arr, $val) => in_array($val, $arr, true);
$isAttr   = fn($key, $val) => in_array($val, $filters['attributes'][$key] ?? [], true);

$hasActive =
    $filters['min_price'] !== '' ||
    $filters['max_price'] !== '' ||
    $filters['brands'] ||
    $filters['colors'] ||
    $filters['materials'] ||
    $filters['min_rating'] !== '' ||
    $filters['badges'] ||
    $filters['services'] ||
    $filters['cross_border'] ||
    $filters['delivery'] ||
    array_filter($filters['attributes'], fn($v) => is_array($v) && !empty($v));
?>
<aside class="filter-sidebar" data-filter-sidebar>
    <?php if (!is_authenticated()): ?>
        <div class="filter-sidebar__login-card">
            <div class="filter-sidebar__login-row">
                <span class="filter-sidebar__login-icon"><?= icon('user', 18) ?></span>
                <div class="filter-sidebar__login-text">
                    <p class="filter-sidebar__login-title">Войдите, и станет дешевле</p>
                    <p class="filter-sidebar__login-sub">В аккаунте доступны скидки</p>
                </div>
            </div>
            <a href="/auth" class="filter-sidebar__login-btn">Войти</a>
        </div>
    <?php endif ?>

    <section class="filter-sidebar__section">
        <h3 class="filter-sidebar__title">Цена, ₽</h3>
        <div class="filter-sidebar__price-row">
            <input type="text" inputmode="numeric" class="filter-sidebar__price-input"
                   placeholder="От" value="<?= e($filters['min_price']) ?>" data-price="min_price">
            <input type="text" inputmode="numeric" class="filter-sidebar__price-input"
                   placeholder="До" value="<?= e($filters['max_price']) ?>" data-price="max_price">
        </div>
    </section>

    <?php if (!empty($facets['brands'])): ?>
        <section class="filter-sidebar__section">
            <h3 class="filter-sidebar__title">Бренд</h3>
            <div class="filter-sidebar__chips">
                <?php foreach ($facets['brands'] as $brand): ?>
                    <button type="button"
                            class="filter-sidebar__chip<?= $isActive($filters['brands'], $brand) ? ' is-active' : '' ?>"
                            data-filter="brands" data-value="<?= e($brand) ?>"><?= e($brand) ?></button>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>

    <?php if ($schema): foreach ($schema['fields'] as $field):
        $vals = $facets['attributes'][$field['key']] ?? [];
        if (empty($vals)) continue; ?>
        <section class="filter-sidebar__section">
            <h3 class="filter-sidebar__title"><?= e($field['label']) ?></h3>
            <div class="filter-sidebar__chips">
                <?php foreach ($vals as $v): ?>
                    <button type="button"
                            class="filter-sidebar__chip<?= $isAttr($field['key'], $v) ? ' is-active' : '' ?>"
                            data-filter="attributes" data-key="<?= e($field['key']) ?>"
                            data-value="<?= e($v) ?>"><?= e($v) ?></button>
                <?php endforeach ?>
            </div>
        </section>
    <?php endforeach; endif ?>

    <?php if (!empty($facets['colors'])): ?>
        <section class="filter-sidebar__section">
            <h3 class="filter-sidebar__title">Цвет</h3>
            <div class="filter-sidebar__chips">
                <?php foreach ($facets['colors'] as $c): ?>
                    <button type="button"
                            class="filter-sidebar__chip<?= $isActive($filters['colors'], $c) ? ' is-active' : '' ?>"
                            data-filter="colors" data-value="<?= e($c) ?>"><?= e($c) ?></button>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>

    <?php if (!empty($facets['materials'])): ?>
        <section class="filter-sidebar__section">
            <h3 class="filter-sidebar__title">Материал</h3>
            <div class="filter-sidebar__chips">
                <?php foreach ($facets['materials'] as $m): ?>
                    <button type="button"
                            class="filter-sidebar__chip<?= $isActive($filters['materials'], $m) ? ' is-active' : '' ?>"
                            data-filter="materials" data-value="<?= e($m) ?>"><?= e($m) ?></button>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>

    <section class="filter-sidebar__section">
        <h3 class="filter-sidebar__title">Рейтинг</h3>
        <div class="filter-sidebar__chips">
            <button type="button" class="filter-sidebar__chip<?= $filters['min_rating'] === '4' ? ' is-active' : '' ?>"
                    data-filter="min_rating" data-value="4">от 4.0</button>
            <button type="button" class="filter-sidebar__chip<?= $filters['min_rating'] === '4.5' ? ' is-active' : '' ?>"
                    data-filter="min_rating" data-value="4.5">от 4.5</button>
        </div>
    </section>

    <section class="filter-sidebar__section">
        <h3 class="filter-sidebar__title">Акции</h3>
        <div class="filter-sidebar__chips">
            <button type="button" class="filter-sidebar__chip<?= $isActive($filters['badges'], 'discount') ? ' is-active' : '' ?>"
                    data-filter="badges" data-value="discount">Ниже рынка</button>
            <button type="button" class="filter-sidebar__chip">Баллы за отзыв</button>
        </div>
    </section>

    <section class="filter-sidebar__section">
        <h3 class="filter-sidebar__title">Проверено Маркетом</h3>
        <div class="filter-sidebar__chips">
            <button type="button" class="filter-sidebar__chip<?= $isActive($filters['badges'], 'original') ? ' is-active' : '' ?>"
                    data-filter="badges" data-value="original">Оригинал</button>
        </div>
    </section>

    <section class="filter-sidebar__section">
        <h3 class="filter-sidebar__title">Сервис</h3>
        <div class="filter-sidebar__chips">
            <button type="button" class="filter-sidebar__chip<?= $isActive($filters['services'], 'ultima') ? ' is-active' : '' ?>"
                    data-filter="services" data-value="ultima">Ultima</button>
            <button type="button" class="filter-sidebar__chip<?= $isActive($filters['services'], 'express') ? ' is-active' : '' ?>"
                    data-filter="services" data-value="express">Экспресс</button>
        </div>
    </section>

    <?php
    $deliveryLabels = ['courier' => 'Курьером', 'pickup' => 'В пункт выдачи', 'post' => 'Почтой'];
    if (!empty($facets['delivery_methods'])): ?>
        <section class="filter-sidebar__section">
            <h3 class="filter-sidebar__title">Способ доставки</h3>
            <div class="filter-sidebar__chips">
                <?php foreach ($facets['delivery_methods'] as $m): ?>
                    <button type="button" class="filter-sidebar__chip<?= $isActive($filters['delivery'], $m) ? ' is-active' : '' ?>"
                            data-filter="delivery" data-value="<?= e($m) ?>"><?= e($deliveryLabels[$m] ?? $m) ?></button>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>

    <section class="filter-sidebar__section">
        <h3 class="filter-sidebar__title">Отправка</h3>
        <div class="filter-sidebar__chips">
            <button type="button" class="filter-sidebar__chip<?= $filters['cross_border'] ? ' is-active' : '' ?>"
                    data-filter="cross_border">Из-за рубежа</button>
        </div>
    </section>

    <?php if ($hasActive): ?>
        <button type="button" class="filter-sidebar__reset" data-filter-reset>Сбросить фильтры</button>
    <?php endif ?>
</aside>