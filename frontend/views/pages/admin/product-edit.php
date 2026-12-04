<?php
$isEdit = !empty($productId);
?>
<div class="admin-page-header" style="display:flex; justify-content:space-between; align-items:flex-end;">
    <div>
        <h1 class="admin-page-title"><?= $isEdit ? 'Редактирование товара' : 'Новый товар' ?></h1>
        <p class="admin-page-subtitle">ID: <?= $isEdit ? $productId : 'Автогенерация' ?></p>
    </div>
    <div style="display:flex; gap:12px;">
        <a href="/admin/products" class="admin-btn" style="text-decoration:none; display:inline-flex; align-items:center;">Отмена</a>
        <button type="submit" form="product-form" class="admin-btn admin-btn--primary"><?= $isEdit ? 'Сохранить' : 'Создать' ?></button>
    </div>
</div>

<!-- ВКЛАДКИ -->
<div style="display:flex; gap:8px; margin-bottom:24px; border-bottom:1px solid var(--admin-border); padding-bottom:12px;">
    <button type="button" class="admin-btn tab-btn is-active" data-tab="main">Основное</button>
    <button type="button" class="admin-btn tab-btn" data-tab="media">Медиа</button>
    <button type="button" class="admin-btn tab-btn" data-tab="specs">Характеристики</button>
    <button type="button" class="admin-btn tab-btn" data-tab="attrs">JSON Атрибуты</button>
</div>

<form id="product-form" data-id="<?= $isEdit ? $productId : '' ?>" data-csrf="<?= csrf_token() ?>">
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
        
        <!-- ЛЕВАЯ КОЛОНКА -->
        <div style="display: flex; flex-direction: column; gap: 24px;">
            
            <!-- ВКЛАДКА: ОСНОВНОЕ -->
            <div class="tab-content" data-tab-content="main">
                <div class="admin-card">
                    <h3 style="margin-top:0; margin-bottom:16px; font-size:16px;">Основная информация</h3>
                    <div style="display: grid; gap: 16px;">
                        <div>
                            <label class="admin-label">Название *</label>
                            <input type="text" name="title" class="admin-input" style="width:100%;" required>
                        </div>
                        <div>
                            <label class="admin-label">Описание</label>
                            <textarea name="description" class="admin-input" style="width:100%; height:120px; padding:12px; resize:vertical;"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ВКЛАДКА: МЕДИА -->
            <div class="tab-content" data-tab-content="media" style="display:none;">
                <div class="admin-card">
                    <h3 style="margin-top:0; margin-bottom:16px; font-size:16px;">Медиа (Файлы или URL)</h3>
                    <div style="margin-bottom: 16px;">
                        <input type="file" id="image-upload-input" accept="image/png, image/jpeg, image/webp" multiple style="display: none;">
                        <button type="button" id="trigger-upload-btn" class="admin-btn admin-btn--primary" style="font-size:13px;">
                            ⬆ Загрузить файлы с компьютера
                        </button>
                        <span id="upload-status" style="margin-left: 12px; font-size: 13px; color: var(--admin-text-muted);"></span>
                    </div>
                    <p style="font-size:12px; color:var(--admin-text-muted); margin-bottom: 12px;">Или вставьте прямые ссылки на картинки:</p>
                    <div id="images-container" style="display:flex; flex-direction:column; gap:8px;"></div>
                    <button type="button" id="add-image-btn" class="admin-btn" style="margin-top:12px; font-size:13px;">+ Добавить URL вручную</button>
                </div>
            </div>

            <!-- ВКЛАДКА: ХАРАКТЕРИСТИКИ (SPECS) -->
            <div class="tab-content" data-tab-content="specs" style="display:none;">
                <div class="admin-card">
                    <h3 style="margin-top:0; margin-bottom:16px; font-size:16px;">Характеристики товара</h3>
                    <p style="font-size:13px; color:var(--admin-text-muted); margin-bottom:12px;">Эти данные будут отображаться в таблице на странице товара.</p>
                    
                    <div id="specs-container" style="display:flex; flex-direction:column; gap:12px;"></div>
                    <button type="button" id="add-spec-btn" class="admin-btn" style="margin-top:12px; font-size:13px;">+ Добавить группу</button>
                    
                    <!-- Шаблон для новой группы -->
                    <template id="spec-group-template">
                        <div class="spec-group" style="background:var(--admin-bg); border:1px solid var(--admin-border); padding:16px; border-radius:8px; margin-bottom:12px;">
                            <div style="display:flex; gap:12px; margin-bottom:12px;">
                                <input type="text" class="admin-input spec-group-name" placeholder="Название группы (например, Экран)" style="flex:1;">
                                <button type="button" class="admin-btn admin-btn--danger remove-spec-group">✕</button>
                            </div>
                            <div class="spec-items-container" style="display:flex; flex-direction:column; gap:8px;"></div>
                            <button type="button" class="admin-btn add-spec-item" style="margin-top:8px; font-size:12px;">+ Добавить поле</button>
                        </div>
                    </template>
                    
                    <!-- Шаблон для поля внутри группы -->
                    <template id="spec-item-template">
                        <div style="display:flex; gap:8px;" class="spec-item-row">
                            <input type="text" class="admin-input spec-label" placeholder="Название (Диагональ)" style="flex:1;">
                            <input type="text" class="admin-input spec-value" placeholder="Значение (6.7&quot;)" style="flex:1;">
                            <button type="button" class="admin-btn admin-btn--danger remove-spec-item">✕</button>
                        </div>
                    </template>
                </div>
            </div>

            <!-- ВКЛАДКА: JSON АТРИБУТЫ -->
            <div class="tab-content" data-tab-content="attrs" style="display:none;">
                <div class="admin-card">
                    <h3 style="margin-top:0; margin-bottom:16px; font-size:16px;">Атрибуты (JSON)</h3>
                    <p style="font-size:13px; color:var(--admin-text-muted); margin-bottom:12px;">Используются для фильтров поиска. Например: <code>{"memory": "256 ГБ"}</code></p>
                    <textarea name="attributes_json" class="admin-input" style="width:100%; height:120px; padding:12px; font-family:monospace;"></textarea>
                </div>
            </div>

        </div>

        <!-- ПРАВАЯ КОЛОНКА -->
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <div class="admin-card">
                <h3 style="margin-top:0; margin-bottom:16px; font-size:16px;">Публикация</h3>
                <div style="display: grid; gap: 16px;">
                    <div>
                        <label class="admin-label">Цена (₽) *</label>
                        <input type="number" name="price" class="admin-input" style="width:100%;" required min="0">
                    </div>
                    <div>
                        <label class="admin-label">Категория</label>
                        <select name="category_id" class="admin-input" style="width:100%;">
                            <option value="">— Выберите —</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-label">OSKU (SKU)</label>
                        <input type="text" name="osku_id" class="admin-input" style="width:100%;" pattern="\d*">
                    </div>
                    <div>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" name="is_available" checked style="width:18px; height:18px;">
                            <span style="font-size:14px;">Опубликован</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <h3 style="margin-top:0; margin-bottom:16px; font-size:16px;">Характеристики (Кратко)</h3>
                <div style="display: grid; gap: 16px;">
                    <div>
                        <label class="admin-label">Бренд</label>
                        <select name="brand_id" class="admin-input" style="width:100%;">
                            <option value="">— Выберите —</option>
                        </select>
                    </div>
                    <div>
                        <label class="admin-label">Цвет</label>
                        <input type="text" name="color" class="admin-input" style="width:100%;">
                    </div>
                    <div>
                        <label class="admin-label">Материал</label>
                        <input type="text" name="material" class="admin-input" style="width:100%;">
                    </div>
                    <div>
                        <label class="admin-label">Гарантия</label>
                        <input type="text" name="warranty" class="admin-input" style="width:100%;">
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <h3 style="margin-top:0; margin-bottom:16px; font-size:16px;">Сервисы</h3>
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="is_express" style="width:18px; height:18px;">
                        <span style="font-size:14px;">Экспресс-доставка</span>
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="is_cross_border" style="width:18px; height:18px;">
                        <span style="font-size:14px;">Из-за рубежа</span>
                    </label>
                </div>
            </div>
        </div>
    </div>
</form>