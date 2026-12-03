<div class="favorites-page" data-favorites-page>
    <div class="favorites-page__container">

        <header class="favorites-page__head">
            <h1 class="favorites-page__title">
                Избранное
                <span class="favorites-page__count" data-favorites-count></span>
            </h1>
            <button
                type="button"
                class="favorites-page__add-all"
                data-favorites-add-all
                hidden
            >Добавить всё в корзину</button>
        </header>

        <div class="favorites-page__loading" data-favorites-loading>Загрузка…</div>

        <div class="favorites-page__empty" data-favorites-empty hidden>
            <div class="favorites-page__empty-icon"><?= icon('heart', 32) ?></div>
            <h2 class="favorites-page__empty-title">В избранном пусто</h2>
            <p class="favorites-page__empty-text">Нажимайте на сердечко на карточках товаров или на странице товара, чтобы сохранять их здесь.</p>
            <a href="/" class="favorites-page__browse-btn">Найти товары</a>
        </div>

        <ul class="favorites-page__grid" data-favorites-grid hidden></ul>
    </div>
</div>