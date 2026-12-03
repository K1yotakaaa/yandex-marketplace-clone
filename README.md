# Marketplace (Yandex Market Clone)

Учебный full-stack проект — клон Яндекс.Маркета, разработанный в рамках курса Web Programming (KBTU).

---

## Технологический стек

- **Backend:** PHP 8
- **База данных:** PostgreSQL
- **Frontend:** Vanilla JS, HTML5, CSS3
- **Архитектура:** MVC, Front Controller, Repository Pattern

---

## Реализованный функционал

- **Витрина:** главная страница (баннеры, категории, сетка товаров), поиск с фильтрами и сортировкой, карточка товара с галереей и характеристиками.
- **Пользователи:** регистрация и авторизация (сессии, `password_hash`), личный кабинет, загрузка аватара.
- **Корзина и заказы:** гостевая корзина, оформление заказа (транзакция БД), история заказов.
- **Избранное:** работает для гостей (`localStorage`) с автоматической миграцией в БД при авторизации.
- **Безопасность:** Prepared Statements (PDO), защита от XSS (`htmlspecialchars`), CSRF-токены, ролевая модель (admin/user).
- **In Progress:** админ-панель (CRUD товаров, заказов, пользователей, аналитические отчеты).

---

## Инструкция по локальному запуску

### 1. Требования

- PHP 8.1+
- PostgreSQL 14+
- Веб-сервер (Apache/Nginx) или встроенный PHP-сервер

### 2. Клонирование репозитория

```bash
git clone https://github.com/K1yotakaaa/yandex-marketplace-clone.git
cd yandex-marketplace-clone
```

### 3. Настройка базы данных

По умолчанию проект ожидает следующие параметры (см. `backend/src/config.php`):

- БД: `marketplace`
- Пользователь: `marketplace`
- Пароль: `marketplace_dev`

Создайте пользователя и БД в PostgreSQL:

```sql
CREATE USER marketplace WITH PASSWORD 'marketplace_dev';
CREATE DATABASE marketplace OWNER marketplace;
```

Примените схему и запустите сиды:

```bash
psql -U marketplace -d marketplace -f backend/database/schema.sql
php backend/database/seed.php
```

### 4. Запуск проекта

Из корневой папки проекта запустите встроенный сервер PHP:

```bash
php -S localhost:8000 -t frontend/public frontend/public/router.php
```

Откройте в браузере: <http://localhost:8000>

**Тестовые аккаунты (после сидов):**

| Роль | Логин | Пароль |
|---|---|---|
| Админ | `admin` | `Admin123!` |
| Пользователь | `testuser` | `User1234!` |

---

## Правила контрибьюта (GitHub Flow)

Мы используем GitHub Flow. Ветка `main` всегда стабильна и готова к деплою.

1. Создайте ветку под задачу от `main`:

   ```bash
   git checkout -b feat/your-feature-name
   ```

2. Внесите изменения и сделайте коммит (используем [Conventional Commits](https://www.conventionalcommits.org/)):

   ```bash
   git commit -m "feat(ui): add admin dashboard layout"
   ```

3. Отправьте ветку на GitHub:

   ```bash
   git push -u origin feat/your-feature-name
   ```

4. Откройте Pull Request в `main` на GitHub.
5. После проверки (Code Review) изменения сливаются в `main`.

---

## Структура проекта

```text
marketplace/
├── frontend/
│   ├── public/          # Webroot (точка входа, css, js, картинки)
│   └── views/           # PHP-шаблоны (layout, pages, partials)
├── backend/
│   ├── src/             # PHP-код (контроллеры, репозитории, хелперы)
│   └── database/        # Схема БД и скрипты наполнения (seed)
├── docs/                # Документация (тест-кейсы, API, архитектура)
└── README.md
```