<?php
$user = current_user();
$avatar = $user['avatar_url'] ?? null;
?>
<header class="site-header">
    <div class="site-header__left">
        <a href="/" class="site-header__logo-link" aria-label="На главную">
            <img src="<?= asset('/assets/img/logo.png') ?>" alt="Яндекс Маркет" class="site-header__logo">
        </a>
        <button type="button" class="site-header__catalog">Каталог</button>
    </div>

    <div class="search" data-search>
        <span class="search__icon"><?= icon('search', 20) ?></span>
        <input
            type="text"
            class="search__input"
            placeholder="Найти товары"
            autocomplete="off"
            data-search-input
            aria-label="Поиск товаров"
        >
        <button type="button" class="search__clear" data-search-clear aria-label="Очистить" hidden>
            <?= icon('close', 16) ?>
        </button>
            <button type="button" class="search__submit" data-search-submit hidden>Найти</button>
        <ul class="search__dropdown" data-search-dropdown hidden></ul>
    </div>

    <nav class="site-header__actions" aria-label="Быстрые действия">
        <a href="/" class="header-action">
            <span class="header-action__icon"><?= icon('coin', 24) ?></span>
            <span class="header-action__label">Призы</span>
        </a>
        <a href="/orders" class="header-action">
            <span class="header-action__icon"><?= icon('package', 24) ?></span>
            <span class="header-action__label">Заказы</span>
        </a>
        <a href="/favorites" class="header-action">
            <span class="header-action__icon"><?= icon('heart', 24) ?></span>
            <span class="header-action__label" data-fav-label>Избранное</span>
        </a>
        <a href="/cart" class="header-action">
            <span class="header-action__icon"><?= icon('cart', 24) ?></span>
            <span class="header-action__label" data-cart-label>Корзина</span>
        </a>
        <a href="/about" class="header-action">
            <span class="header-action__icon"><?= icon('info', 24) ?></span>
            <span class="header-action__label">О компании</span>
        </a>
    </nav>

    <div class="site-header__right">
        <div class="lang-switcher" data-lang-switcher role="group" aria-label="Language">
            <button type="button" class="lang-switcher__btn is-active" data-lang="RU">RU</button>
            <button type="button" class="lang-switcher__btn" data-lang="EN">EN</button>
            <button type="button" class="lang-switcher__btn" data-lang="KK">KK</button>
        </div>

        <?php if ($user): ?>
            <a href="/profile" class="user-btn">
                <?php if ($avatar): ?>
                    <img src="<?= e($avatar) ?>" alt="" class="user-btn__avatar">
                <?php else: ?>
                    <span class="user-btn__initial"><?= e(mb_strtoupper(mb_substr($user['username'], 0, 1))) ?></span>
                <?php endif ?>
                <span class="user-btn__name"><?= e($user['username']) ?></span>
            </a>
        <?php else: ?>
            <a href="/auth" class="login-btn">Войти</a>
        <?php endif ?>
    </div>
</header>