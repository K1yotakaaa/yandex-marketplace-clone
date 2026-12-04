-- 1. Сводка по продажам (Выручка, Заказы, Средний чек) за всё время
-- Демонстрирует: Агрегаты, COUNT, SUM, AVG
SELECT
    COALESCE(SUM(total), 0) AS total_revenue,
    COUNT(id) AS total_orders,
    COALESCE(AVG(total), 0) AS avg_order_value
FROM orders
WHERE status != 'cancelled';

-- 2. Топ-5 самых продаваемых товаров
-- Демонстрирует: JOIN, GROUP BY, ORDER BY, LIMIT, SUM
SELECT
    p.title,
    p.osku_id,
    SUM(oi.qty) AS total_sold,
    SUM(oi.qty * oi.price_snapshot) AS total_revenue
FROM order_items oi
JOIN products p ON p.id = oi.product_id
JOIN orders o ON o.id = oi.order_id
WHERE o.status != 'cancelled'
GROUP BY p.id, p.title, p.osku_id
ORDER BY total_sold DESC
LIMIT 5;

-- 3. Выручка по дням (за последние 30 дней)
-- Демонстрирует: GROUP BY по дате, фильтрация по времени, работа с TIMESTAMPTZ
SELECT
    DATE(created_at) AS order_date,
    COUNT(id) AS daily_orders,
    SUM(total) AS daily_revenue
FROM orders
WHERE created_at >= NOW() - INTERVAL '30 days'
  AND status != 'cancelled'
GROUP BY DATE(created_at)
ORDER BY order_date DESC;

-- 4. Статистика по категориям (сколько товаров, средняя цена)
-- Демонстрирует: LEFT JOIN, подзапросы, агрегаты
SELECT
    c.name AS category_name,
    COUNT(p.id) AS product_count,
    COALESCE(AVG(p.price), 0) AS avg_price
FROM categories c
LEFT JOIN products p ON p.category_id = c.id
WHERE c.is_department = FALSE
GROUP BY c.id, c.name
ORDER BY product_count DESC;

-- 5. Активность пользователей (Топ покупателей)
-- Демонстрирует: JOIN, COUNT, SUM, GROUP BY, HAVING
SELECT
    u.username,
    u.email,
    COUNT(o.id) AS orders_count,
    SUM(o.total) AS total_spent
FROM users u
JOIN orders o ON o.user_id = u.id
GROUP BY u.id, u.username, u.email
HAVING SUM(o.total) > 0
ORDER BY total_spent DESC
LIMIT 10;

-- 6. Заказы по статусам
-- Демонстрирует: CASE, GROUP BY, COUNT
SELECT
    status,
    COUNT(*) AS count
FROM orders
GROUP BY status;

-- 7. Товары с нулевыми продажами (залежавшиеся)
-- Демонстрирует: LEFT JOIN, IS NULL
SELECT
    p.title,
    p.price,
    c.name AS category
FROM products p
JOIN categories c ON c.id = p.category_id
LEFT JOIN order_items oi ON oi.product_id = p.id
WHERE oi.id IS NULL
LIMIT 10;

-- 8. Средний рейтинг по брендам
-- Демонстрирует: JOIN, AVG, ROUND
SELECT
    b.name AS brand_name,
    COUNT(p.id) AS products_count,
    ROUND(AVG(p.rating), 2) AS avg_rating
FROM brands b
JOIN products p ON p.brand_id = b.id
WHERE p.rating IS NOT NULL
GROUP BY b.id, b.name
ORDER BY avg_rating DESC;

-- 9. Бонус: Распределение пользователей по ролям
SELECT role, COUNT(*) FROM users GROUP BY role;