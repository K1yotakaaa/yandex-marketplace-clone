<section class="container" style="padding:64px 24px;text-align:center">
    <div style="max-width:560px;margin:0 auto;padding:48px 32px;background:var(--ym-surface);border-radius:20px">
        <div style="display:grid;place-items:center;width:72px;height:72px;margin:0 auto 12px;border-radius:50%;background:rgba(76,175,80,.15);color:var(--ym-success)">
            <?= icon('cart', 32) ?>
        </div>
        <h1 style="font-size:26px;font-weight:800;margin:0 0 8px">Заказ оформлен</h1>
        <p style="color:var(--ym-text-2);margin:0 0 4px">Номер заказа: <b style="color:var(--ym-yellow)">#<?= e($orderNumber) ?></b></p>
        <p style="color:var(--ym-text-3);font-size:14px;line-height:1.5;margin:8px 0 20px">
            Мы отправили детали на ваш email. Отслеживать статус можно в личном кабинете.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
            <a href="/orders" class="btn btn--primary">Мои заказы</a>
            <a href="/" class="btn btn--ghost">На главную</a>
        </div>
    </div>
</section>