<div class="orders-page" data-orders-page>
    <div class="orders-page__container">

        <header class="orders-page__head">
            <h1 class="orders-page__title">
                Мои заказы
                <span class="orders-page__count" data-orders-count></span>
            </h1>
        </header>

        <div class="orders-page__loading" data-orders-loading>Загрузка…</div>

        <div class="orders-page__empty" data-orders-empty hidden>
            <div class="orders-page__empty-icon"><?= icon('package', 32) ?></div>
            <h2 class="orders-page__empty-title">У вас пока нет заказов</h2>
            <p class="orders-page__empty-text">Ваши заказы появятся здесь после оформления.</p>
            <a href="/" class="orders-page__browse-btn">Перейти к покупкам</a>
        </div>

        <ul class="orders-page__list" data-orders-list hidden></ul>
    </div>
</div>