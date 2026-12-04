<div class="cart-page" data-cart-page>
    <div class="cart-page__container">

        <header class="cart-page__head">
            <h1 class="cart-page__title">
                Корзина
                <span class="cart-page__count" data-cart-count></span>
            </h1>
        </header>

        <div class="cart-page__loading" data-cart-loading>Загрузка…</div>

        <div class="cart-page__empty" data-cart-empty hidden>
            <div class="cart-page__empty-icon"><?= icon('cart', 32) ?></div>
            <h2 class="cart-page__empty-title">Корзина пуста</h2>
            <p class="cart-page__empty-text">Добавьте товары, чтобы оформить заказ. Нажмите на иконку корзины на карточке товара или на странице товара.</p>
            <a href="/" class="btn btn--primary">Перейти к покупкам</a>
        </div>

        <div class="cart-page__layout" data-cart-layout hidden>
            <ul class="cart-page__list" data-cart-items></ul>

            <aside class="cart-page__summary">
                <h2 class="cart-page__summary-title">Итого</h2>
                <div class="cart-page__summary-row">
                    <span>Товары (<span data-cart-items-count>0</span>)</span>
                    <span data-cart-subtotal>0 ₽</span>
                </div>
                <div class="cart-page__summary-row">
                    <span>Доставка</span>
                    <span class="cart-page__free">Бесплатно</span>
                </div>
                <div class="cart-page__summary-divider"></div>
                <div class="cart-page__summary-row cart-page__summary-total">
                    <span>К оплате</span>
                    <span data-cart-total>0 ₽</span>
                </div>
                <div style="margin-bottom: 16px;">
                    <label style="display:block; font-size:13px; color:var(--ym-text-3); margin-bottom:6px;">Телефон *</label>
                    <input type="tel" id="checkout-phone" class="field__input" style="width:100%;" placeholder="+7 (777) 123-45-67">
                </div>
                <div style="margin-bottom: 16px;">
                    <label style="display:block; font-size:13px; color:var(--ym-text-3); margin-bottom:6px;">Адрес доставки *</label>
                    <textarea id="checkout-address" class="field__input" style="width:100%; height:60px; padding-top:10px; resize:none;" placeholder="Город, улица, дом, квартира"></textarea>
                </div>
                <button type="button" class="cart-page__checkout" data-cart-checkout>Оформить заказ</button>
                <button type="button" class="cart-page__clear" data-cart-clear>Очистить корзину</button>
            </aside>
        </div>
    </div>
</div>