<?php if (str_starts_with($view, 'admin/')): ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> — Админка</title>
    <link rel="stylesheet" href="<?= asset('/assets/css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('/assets/css/admin.css') ?>">
    <script>window.__USER__ = <?= json_encode(current_user()) ?>;</script>
</head>
<body class="admin-body">
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-sidebar__logo">
                <span class="admin-sidebar__logo-mark"></span>
                Market Admin
            </div>
            <nav class="admin-nav">
                <a href="/admin" class="admin-nav__link <?= $view === 'admin/dashboard' ? 'is-active' : '' ?>">
                    Дашборд
                </a>
                <a href="/admin/products" class="admin-nav__link <?= $view === 'admin/products' ? 'is-active' : '' ?>">
                    Товары
                </a>
                <a href="/admin/orders" class="admin-nav__link <?= $view === 'admin/orders' ? 'is-active' : '' ?>">
                    Заказы
                </a>
                <a href="/admin/users" class="admin-nav__link <?= $view === 'admin/users' ? 'is-active' : '' ?>">
                    Пользователи
                </a>
            </nav>
            <div class="admin-sidebar__footer">
                <a href="/" class="admin-nav__link">← На сайт</a>
            </div>
        </aside>

        <main class="admin-main">
            <?php require $viewFile ?>
        </main>
    </div>
    <script type="module" src="<?= asset('/assets/js/utils.js') ?>"></script>
    <?php if (is_file(__DIR__ . '/../../frontend/public/assets/js/' . $js . '.js')): ?>
        <script type="module" src="<?= asset('/assets/js/' . $js . '.js') ?>"></script>
    <?php endif ?>
</body>
</html>
<?php exit; endif; ?>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title ?? 'Marketplace') ?></title>
    <link rel="stylesheet" href="<?= asset('/assets/css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('/assets/css/header.css') ?>">
    <?php if (($showFooter ?? true)): ?>
        <link rel="stylesheet" href="<?= asset('/assets/css/footer.css') ?>">
    <?php endif ?>
    <?php
    $pageCss = __DIR__ . '/../../frontend/public/assets/css/' . $css . '.css';
    if (is_file($pageCss) && !in_array($css, ['base','header','footer'], true)):
    ?>
        <link rel="stylesheet" href="<?= asset('/assets/css/' . $css . '.css') ?>">
    <?php endif ?>
    <script>window.__USER__ = <?= json_encode(current_user()) ?>;</script>
</head>
<body>
    <?php if (($showHeader ?? true)): ?>
        <?php require __DIR__ . '/partials/header.php'; ?>
    <?php endif ?>

    <main id="app" class="app-main"><?php require $viewFile ?></main>

    <?php if (($showFooter ?? true)): ?>
        <?php require __DIR__ . '/partials/footer.php'; ?>
    <?php endif ?>

    <script type="module" src="<?= asset('/assets/js/utils.js') ?>"></script>
    <script type="module" src="<?= asset('/assets/js/api.js') ?>"></script>
    <?php
    $pageJs = __DIR__ . '/../../frontend/public/assets/js/' . $js . '.js';
    if (is_file($pageJs) && !in_array($js, ['utils','api'], true)):
    ?>
        <script type="module" src="<?= asset('/assets/js/' . $js . '.js') ?>"></script>
    <?php endif ?>
    <?php if (($showHeader ?? true)): ?>
        <script type="module" src="<?= asset('/assets/js/header.js') ?>"></script>
    <?php endif ?>
</body>
</html>