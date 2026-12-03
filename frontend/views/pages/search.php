<?php
$sortLabels = [
    'popular'    => 'Популярные',
    'price_asc'  => 'Сначала дешёвые',
    'price_desc' => 'Сначала дорогие',
];
$currentSortLabel = $sortLabels[$filters['sort']] ?? 'Популярные';
$hasItems = !empty($result['items']);
?>
<div class="search-page" data-search-page>
    <div class="search-page__container">

        <div class="search-page__toolbar">
            <h1 class="search-page__title">
                <span data-search-title><?= e($filters['q'] !== '' ? $filters['q'] : 'Все товары') ?></span>
                <span class="search-page__count" data-search-count><?= (int)$result['total'] ?></span>
            </h1>

            <div class="search-page__sort">
                <button type="button" class="search-page__sort-trigger" data-sort-toggle>
                    <span data-sort-label><?= e($currentSortLabel) ?></span>
                    <?= icon('chevron-down', 16) ?>
                </button>
                <ul class="search-page__sort-menu" data-sort-menu hidden>
                    <?php foreach ($sortLabels as $val => $label): ?>
                        <li>
                            <button type="button"
                                    class="search-page__sort-item<?= $filters['sort'] === $val ? ' is-active' : '' ?>"
                                    data-sort-value="<?= e($val) ?>"><?= e($label) ?></button>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>

        <div class="search-page__layout">
            <?php require __DIR__ . '/../partials/filter-sidebar.php' ?>

            <div class="search-page__results">
                <ul class="search-results" data-search-results <?= $hasItems ? '' : 'hidden' ?>>
                    <?php foreach ($result['items'] as $product): ?>
                        <?php require __DIR__ . '/../partials/result-row.php' ?>
                    <?php endforeach ?>
                </ul>

                <div class="search-page__empty" data-search-empty <?= $hasItems ? 'hidden' : '' ?>>
                    <p class="search-page__empty-title">Ничего не найдено</p>
                    <p class="search-page__empty-text">Попробуйте изменить запрос или сбросить фильтры</p>
                </div>

                <div class="search-page__pagination" data-search-pagination
                     <?= $result['total_pages'] > 1 ? '' : 'hidden' ?>>
                    <?php for ($i = 1; $i <= $result['total_pages']; $i++): ?>
                        <button type="button"
                                class="search-page__page<?= $i === $result['page'] ? ' is-active' : '' ?>"
                                data-page="<?= $i ?>"><?= $i ?></button>
                    <?php endfor ?>
                </div>
            </div>
        </div>

    </div>
</div>