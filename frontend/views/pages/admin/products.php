<div class="admin-page-header" style="display:flex; justify-content:space-between; align-items:flex-end;">
    <div>
        <h1 class="admin-page-title">Товары</h1>
        <p class="admin-page-subtitle">Управление каталогом</p>
    </div>
    <button class="admin-btn admin-btn--primary" id="btn-add-product">+ Добавить товар</button>
</div>

<div class="admin-card">
    <div class="admin-table-controls">
        <input type="text" class="admin-input" placeholder="Поиск по названию или SKU..." id="search-products" data-csrf="<?= csrf_token() ?>">
    </div>
    
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>SKU</th>
                <th>Название</th>
                <th>Бренд</th>
                <th>Цена</th>
                <th>Статус</th>
                <th style="text-align:right">Действия</th>
            </tr>
        </thead>
        <tbody id="products-tbody">
            <tr><td colspan="7" style="text-align:center;padding:40px">Загрузка...</td></tr>
        </tbody>
    </table>
</div>