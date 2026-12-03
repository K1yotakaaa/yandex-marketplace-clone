<?php
$avatar    = $user['avatar_url'] ?? '';
$name      = $user['username'];
$initial   = mb_strtoupper(mb_substr($name, 0, 1));
?>
<div class="profile-page" data-profile-page>
    <div class="profile-page__container">

        <div class="profile-header">
            <div class="profile-avatar-wrap">
                <button type="button" class="profile-avatar" data-avatar-pick aria-label="Изменить аватар">
                    <img src="<?= e($avatar) ?>" alt="" class="profile-avatar__img"
                         data-avatar-img <?= $avatar ? '' : 'hidden' ?>>
                    <span class="profile-avatar__placeholder" data-avatar-placeholder
                          <?= $avatar ? 'hidden' : '' ?>>
                        <?= icon('camera', 24) ?>
                    </span>
                    <span class="profile-avatar__overlay"><?= icon('camera', 20) ?></span>
                </button>
                <input type="file" accept="image/*" data-avatar-input hidden>
                <button type="button" class="profile-avatar__remove" data-avatar-remove
                        <?= $avatar ? '' : 'hidden' ?>>Удалить</button>
            </div>

            <div class="profile-identity">
                <h1 class="profile-identity__name"><?= e($name) ?></h1>
                <p class="profile-identity__email"><?= e($user['email']) ?></p>
                <p class="profile-identity__since">Member since <?= e($memberSince) ?></p>
            </div>

            <button type="button" class="profile-logout" data-logout>
                <?= icon('logout', 18) ?>
                Log out
            </button>
        </div>

        <div class="profile-stats">
            <button type="button" class="profile-stat" data-tab="favorites">
                <?= icon('heart', 20) ?>
                <span class="profile-stat__value" data-fav-count>0</span>
                <span class="profile-stat__label">Избранное</span>
            </button>
            <button type="button" class="profile-stat" data-tab="orders">
                <?= icon('package', 20) ?>
                <span class="profile-stat__value" data-order-count>0</span>
                <span class="profile-stat__label">Заказы</span>
            </button>
            <button type="button" class="profile-stat" data-tab="overview">
                <?= icon('user', 20) ?>
                <span class="profile-stat__value">Профиль</span>
                <span class="profile-stat__label">Аккаунт</span>
            </button>
        </div>

        <div class="profile-body">
            <div class="profile-panel" data-panel="overview">
                <h2 class="profile-panel__title">Информация об аккаунте</h2>
                <dl class="profile-info">
                    <div class="profile-info__row">
                        <dt>Имя пользователя</dt>
                        <dd><?= e($name) ?></dd>
                    </div>
                    <div class="profile-info__row">
                        <dt>Email</dt>
                        <dd><?= e($user['email']) ?></dd>
                    </div>
                    <div class="profile-info__row">
                        <dt>Дата регистрации</dt>
                        <dd><?= e($memberSince) ?></dd>
                    </div>
                    <div class="profile-info__row">
                        <dt>ID</dt>
                        <dd class="profile-info__mono">u_<?= (int)$user['id'] ?></dd>
                    </div>
                </dl>
            </div>

            <div class="profile-panel" data-panel="favorites" hidden>
                <h2 class="profile-panel__title">Избранное (<span data-fav-title-count>0</span>)</h2>
                <ul class="profile-fav-grid" data-fav-grid></ul>
                <div class="profile-empty" data-fav-empty hidden>
                    <?= icon('heart', 32) ?>
                    <p>Пока ничего не добавлено в избранное</p>
                    <span>Нажимайте на ♥ на карточках товаров, чтобы добавлять их сюда</span>
                </div>
            </div>

            <div class="profile-panel" data-panel="orders" hidden>
                <h2 class="profile-panel__title">Последние заказы</h2>
                <div class="profile-orders-preview" data-orders-preview>
                    <div class="profile-orders-preview__loading">Загрузка…</div>
                </div>
                <a href="/orders" class="profile-orders-preview__all">Все заказы →</a>
            </div>
        </div>

    </div>
</div>