<div class="admin-page-header">
    <h1 class="admin-page-title">Пользователи</h1>
    <p class="admin-page-subtitle">Управление доступом и ролями</p>
</div>

<div class="admin-card" data-csrf="<?= csrf_token() ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Пользователь</th>
                <th>Email</th>
                <th>Роль</th>
                <th>Заказов</th>
                <th>Дата рег.</th>
                <th style="text-align:right">Действия</th>
            </tr>
        </thead>
        <tbody id="users-tbody">
            <tr><td colspan="6" style="text-align:center;padding:40px">Загрузка...</td></tr>
        </tbody>
    </table>
</div>