# API Documentation

Все запросы, кроме публичных (помечены `Public`), требуют активной сессии (Cookie).
Для методов, изменяющих данные (POST), требуется CSRF-токен (передается в заголовке `X-CSRF-Token`).

## 🔐 Authentication
| Method | Endpoint | Description | Access |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Регистрация пользователя | Public |
| `POST` | `/api/auth/login` | Авторизация и создание сессии | Public |
| `POST` | `/api/auth/logout` | Выход, уничтожение сессии | User |
| `GET` | `/api/auth/me` | Получить данные текущего пользователя | Public |
| `POST` | `/api/auth/avatar` | Загрузка аватара (base64) | User |
| `POST` | `/api/auth/avatar/remove` | Удаление аватара | User |

## 🛍️ Catalog & Products
| Method | Endpoint | Description | Access |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/products` | Список товаров (с пагинацией) | Public |
| `GET` | `/api/products/{id}` | Один товар по ID или OSKU | Public |
| `POST` | `/api/products/by-osku` | Получить массив товаров по списку OSKU | Public |
| `GET` | `/api/categories` | Список департаментов | Public |
| `GET` | `/api/categories/strip` | Элементы верхней панели | Public |
| `GET` | `/api/banners` | Рекламные баннеры | Public |
| `GET` | `/api/search` | Подсказки при поиске (AJAX) | Public |
| `GET` | `/api/search/results` | Результаты поиска (фильтры/сортировка) | Public |

## 🛒 Cart & Checkout
| Method | Endpoint | Description | Access |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/cart` | Получить корзину | User |
| `GET` | `/api/cart/count` | Получить количество товаров (для хедера) | User |
| `POST` | `/api/cart/add` | Добавить товар в корзину | User |
| `POST` | `/api/cart/set-qty` | Изменить количество товара | User |
| `POST` | `/api/cart/remove` | Удалить товар из корзины | User |
| `POST` | `/api/cart/clear` | Очистить корзину | User |
| `POST` | `/api/checkout` | Оформить заказ (Транзакция) | User |
| `GET` | `/api/orders` | История заказов пользователя | User |

## ❤️ Favorites
| Method | Endpoint | Description | Access |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/favorites/list` | Получить список избранного | Public (Сессия) |
| `POST` | `/api/favorites/toggle` | Добавить/удалить из избранного | Public (Сессия) |
| `POST` | `/api/favorites/migrate` | Перенос избранного из LocalStorage в БД | User |

## 👑 Admin API (Все требуют роль `admin`)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/admin/api/dashboard` | Статистика для графиков |
| `GET` | `/admin/api/products` | Список товаров для таблицы |
| `POST` | `/admin/api/products/create` | Создать товар |
| `POST` | `/admin/api/products/update` | Обновить товар |
| `POST` | `/admin/api/products/delete` | Удалить товар |
| `POST` | `/admin/api/upload-image` | Загрузка картинки товара |
| `GET` | `/admin/api/users` | Список пользователей |
| `POST` | `/admin/api/users/role` | Сменить роль пользователя |
| `POST` | `/admin/api/users/delete` | Удалить пользователя |
| `GET` | `/admin/api/orders` | Список всех заказов |
| `POST` | `/admin/api/orders/status` | Изменить статус заказа (State Machine) |
| `GET` | `/admin/api/reports` | Сложные SQL-отчеты |