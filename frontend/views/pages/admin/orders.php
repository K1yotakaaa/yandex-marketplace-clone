<div class="admin-page-header">
    <h1 class="admin-page-title">Заказы</h1>
    <p class="admin-page-subtitle">Управление статусами заказов</p>
</div>

<div class="admin-card" data-csrf="<?= csrf_token() ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Заказ</th>
                <th>Покупатель</th>
                <th>Сумма</th>
                <th>Дата</th>
                <th style="width: 180px;">Статус</th>
                <th>Детали</th>
            </tr>
        </thead>
        <tbody id="orders-tbody">
            <tr><td colspan="5" style="text-align:center;padding:40px">Загрузка...</td></tr>
        </tbody>
    </table>
</div>

<!-- МОДАЛКА ДЕТАЛЕЙ ЗАКАЗА -->
<div id="order-modal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.7); align-items:center; justify-content:center; backdrop-filter: blur(4px);">
    <div style="background:var(--admin-card); width:100%; max-width:600px; border-radius:16px; border:1px solid var(--admin-border); overflow:hidden; box-shadow: 0 24px 48px rgba(0,0,0,0.5);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:20px 24px; border-bottom:1px solid var(--admin-border);">
            <h2 id="order-modal-title" style="margin:0; font-size:18px; color:var(--admin-text);">Детали заказа</h2>
            <button onclick="document.getElementById('order-modal').style.display='none'" class="admin-btn" style="border:none; font-size:20px; padding:0 8px; color:var(--admin-text-muted);">✕</button>
        </div>
        <div id="order-modal-content" style="max-height: 70vh; overflow-y: auto;">
        </div>
    </div>
</div>

<div id="admin-icons" style="display:none;">
    <span data-icon="box"><?= icon('box', 20) ?></span>
    <span data-icon="truck"><?= icon('truck', 20) ?></span>
    <span data-icon="check"><?= icon('check', 20) ?></span>
</div>