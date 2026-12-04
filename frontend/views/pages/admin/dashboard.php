<div class="admin-page-header">
    <h1 class="admin-page-title">Обзор</h1>
    <p class="admin-page-subtitle">Ключевые метрики вашего магазина</p>
</div>

<div class="admin-stats-grid" data-dashboard-stats>
    <!-- Скелетоны, пока грузится -->
    <div class="admin-card skeleton" style="height:120px"></div>
    <div class="admin-card skeleton" style="height:120px"></div>
    <div class="admin-card skeleton" style="height:120px"></div>
</div>

<div class="admin-dashboard-layout">
    <!-- ЛЕВАЯ КОЛОНКА (Большой график) -->
    <div class="admin-card admin-chart-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title">Выручка (14 дней)</h2>
        </div>
        <div data-dashboard-chart style="height: 220px; width: 100%;">
            <div class="skeleton" style="height:200px;width:100%"></div>
        </div>
    </div>

    <!-- ПРАВАЯ КОЛОНКА (Топы) -->
    <div class="admin-side-column">
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">Топ товаров</h2>
            </div>
            <ul class="admin-list" data-dashboard-top-products>
                <li class="skeleton" style="height:40px;margin-bottom:8px"></li>
                <li class="skeleton" style="height:40px;margin-bottom:8px"></li>
            </ul>
        </div>
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">Топ клиентов</h2>
            </div>
            <ul class="admin-list" data-dashboard-top-users>
                <li class="skeleton" style="height:40px;margin-bottom:8px"></li>
                <li class="skeleton" style="height:40px;margin-bottom:8px"></li>
            </ul>
        </div>
    </div>
</div>

<!-- НОВЫЕ ОТЧЕТЫ -->
<div style="margin-top: 40px;">
    <h2 style="font-size: 24px; font-weight: 800; margin-bottom: 24px;">Аналитика и отчёты</h2>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
        
        <!-- 1. График: Выручка по категориям -->
        <div class="admin-card">
            <h3 class="admin-card-title" style="margin-bottom:24px;">Топ категорий по выручке</h3>
            <div data-report-sales-categories style="height: 220px; width: 100%;"></div>
        </div>

        <!-- 2. Список: Заказы по статусам -->
        <div class="admin-card">
            <h3 class="admin-card-title" style="margin-bottom:16px;">Заказы по статусам</h3>
            <ul class="admin-list" data-report-orders-status></ul>
        </div>

        <!-- 3. График: Средний чек (Теперь в левой колонке) -->
        <div class="admin-card">
            <h3 class="admin-card-title" style="margin-bottom:24px;">Средний чек (14 дней)</h3>
            <div data-report-avg-check style="height: 220px; width: 100%;"></div>
        </div>

        <!-- 4. Список: Залежавшиеся товары (Теперь в правой колонке) -->
        <div class="admin-card">
            <h3 class="admin-card-title" style="margin-bottom:16px;">Залежавшиеся товары</h3>
            <ul class="admin-list" data-report-zero-sales></ul>
        </div>
    </div>
</div>