BEGIN;

DROP TABLE IF EXISTS audit_log        CASCADE;
DROP TABLE IF EXISTS reviews          CASCADE;
DROP TABLE IF EXISTS order_items      CASCADE;
DROP TABLE IF EXISTS orders           CASCADE;
DROP TABLE IF EXISTS favorites        CASCADE;
DROP TABLE IF EXISTS cart_items       CASCADE;
DROP TABLE IF EXISTS product_badges   CASCADE;
DROP TABLE IF EXISTS product_specs    CASCADE;
DROP TABLE IF EXISTS product_images   CASCADE;
DROP TABLE IF EXISTS products         CASCADE;
DROP TABLE IF EXISTS brands           CASCADE;
DROP TABLE IF EXISTS category_strip   CASCADE;
DROP TABLE IF EXISTS banners          CASCADE;
DROP TABLE IF EXISTS categories       CASCADE;
DROP TABLE IF EXISTS sessions         CASCADE;
DROP TABLE IF EXISTS users            CASCADE;

-- ============================================================ users
CREATE TABLE users (
    id            BIGSERIAL PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar_url    VARCHAR(500),
    role          VARCHAR(20)  NOT NULL DEFAULT 'user'
                  CHECK (role IN ('user', 'admin')),
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_users_role ON users(role);

-- ============================================================ sessions
CREATE TABLE sessions (
    id         BIGSERIAL PRIMARY KEY,
    user_id    BIGINT      REFERENCES users(id) ON DELETE CASCADE,
    token      VARCHAR(64) NOT NULL UNIQUE,
    user_agent VARCHAR(255),
    ip         INET,
    expires_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_sessions_token   ON sessions(token);
CREATE INDEX idx_sessions_user    ON sessions(user_id);
CREATE INDEX idx_sessions_expires ON sessions(expires_at);

-- ============================================================ categories
CREATE TABLE categories (
    id            SERIAL PRIMARY KEY,
    parent_id     INT REFERENCES categories(id) ON DELETE CASCADE,
    name          VARCHAR(100) NOT NULL,
    slug          VARCHAR(120) NOT NULL UNIQUE,
    navnode_id    INT,
    hid           INT,
    is_department BOOLEAN      NOT NULL DEFAULT FALSE,
    position      INT          NOT NULL DEFAULT 0,
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_categories_parent ON categories(parent_id);

-- ============================================================ brands
CREATE TABLE brands (
    id   SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE
);

-- ============================================================ products
CREATE TABLE products (
    id               BIGSERIAL PRIMARY KEY,
    osku_id          VARCHAR(50)  NOT NULL UNIQUE,
    market_sku       VARCHAR(50),
    ware_id          VARCHAR(100),
    model_id         BIGINT,
    omodel_id        BIGINT,
    title            VARCHAR(500) NOT NULL,
    description      TEXT,
    price            NUMERIC(12,2) NOT NULL CHECK (price >= 0),
    old_price        NUMERIC(12,2)          CHECK (old_price >= 0),
    ya_bank_price    NUMERIC(12,2)          CHECK (ya_bank_price >= 0),
    brand_id         INT REFERENCES brands(id)     ON DELETE SET NULL,
    category_id      INT REFERENCES categories(id) ON DELETE SET NULL,
    rating           NUMERIC(3,2) CHECK (rating >= 0 AND rating <= 5),
    review_count     INT NOT NULL DEFAULT 0,
    sold_count       INT NOT NULL DEFAULT 0,
    color            VARCHAR(50),
    material         VARCHAR(50),
    warranty         VARCHAR(50),
    vat              VARCHAR(20),
    delivery_methods JSONB NOT NULL DEFAULT '[]'::jsonb,
    is_express       BOOLEAN NOT NULL DEFAULT FALSE,
    is_ultima        BOOLEAN NOT NULL DEFAULT FALSE,
    is_cross_border  BOOLEAN NOT NULL DEFAULT FALSE,
    is_available     BOOLEAN NOT NULL DEFAULT TRUE,
    is_sponsored     BOOLEAN NOT NULL DEFAULT FALSE,
    attributes       JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at       TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at       TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_products_brand     ON products(brand_id);
CREATE INDEX idx_products_category  ON products(category_id);
CREATE INDEX idx_products_price     ON products(price);
CREATE INDEX idx_products_available ON products(is_available);
CREATE INDEX idx_products_rating    ON products(rating DESC NULLS LAST);

-- ============================================================ product_images
CREATE TABLE product_images (
    id         BIGSERIAL PRIMARY KEY,
    product_id BIGINT       NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    url        VARCHAR(1000) NOT NULL,
    position   INT          NOT NULL DEFAULT 0
);
CREATE INDEX idx_product_images_product ON product_images(product_id, position);

-- ============================================================ product_specs
CREATE TABLE product_specs (
    id         BIGSERIAL PRIMARY KEY,
    product_id BIGINT      NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    group_name VARCHAR(100) NOT NULL,
    label      VARCHAR(200) NOT NULL,
    value      VARCHAR(500) NOT NULL,
    position   INT          NOT NULL DEFAULT 0
);
CREATE INDEX idx_product_specs_product ON product_specs(product_id, position);

-- ============================================================ product_badges
CREATE TABLE product_badges (
    id          BIGSERIAL PRIMARY KEY,
    product_id  BIGINT      NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    badge_type  VARCHAR(50) NOT NULL,
    badge_title VARCHAR(100) NOT NULL
);
CREATE INDEX idx_product_badges_product ON product_badges(product_id);
CREATE INDEX idx_product_badges_type    ON product_badges(badge_type);

-- ============================================================ cart_items
CREATE TABLE cart_items (
    id         BIGSERIAL PRIMARY KEY,
    user_id    BIGINT REFERENCES users(id) ON DELETE CASCADE,
    session_id VARCHAR(64),
    product_id BIGINT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    qty        INT    NOT NULL CHECK (qty > 0 AND qty <= 999),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT cart_owner_check CHECK (user_id IS NOT NULL OR session_id IS NOT NULL),
    CONSTRAINT cart_unique_user    UNIQUE (user_id, product_id),
    CONSTRAINT cart_unique_session UNIQUE (session_id, product_id)
);
CREATE INDEX idx_cart_user    ON cart_items(user_id);
CREATE INDEX idx_cart_session ON cart_items(session_id);

-- ============================================================ favorites
CREATE TABLE favorites (
    id         BIGSERIAL PRIMARY KEY,
    user_id    BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    product_id BIGINT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, product_id)
);
CREATE INDEX idx_favorites_user ON favorites(user_id);

-- ============================================================ orders
CREATE TABLE orders (
    id              BIGSERIAL PRIMARY KEY,
    order_number    VARCHAR(20) NOT NULL UNIQUE,
    user_id         BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    status          VARCHAR(20) NOT NULL DEFAULT 'processing'
                    CHECK (status IN ('processing','shipped','delivered','cancelled')),
    total           NUMERIC(12,2) NOT NULL CHECK (total >= 0),
    delivery_method VARCHAR(20) NOT NULL DEFAULT 'courier'
                    CHECK (delivery_method IN ('courier','pickup','post')),
    address         TEXT,
    phone           VARCHAR(20),
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_orders_user    ON orders(user_id);
CREATE INDEX idx_orders_status  ON orders(status);
CREATE INDEX idx_orders_created ON orders(created_at);

-- ============================================================ order_items
CREATE TABLE order_items (
    id             BIGSERIAL PRIMARY KEY,
    order_id       BIGINT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id     BIGINT REFERENCES products(id) ON DELETE SET NULL,
    title_snapshot VARCHAR(500)  NOT NULL,
    price_snapshot NUMERIC(12,2) NOT NULL CHECK (price_snapshot >= 0),
    qty            INT NOT NULL CHECK (qty > 0 AND qty <= 999)
);
CREATE INDEX idx_order_items_order   ON order_items(order_id);
CREATE INDEX idx_order_items_product ON order_items(product_id);

-- ============================================================ reviews
CREATE TABLE reviews (
    id         BIGSERIAL PRIMARY KEY,
    product_id BIGINT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    user_id    BIGINT NOT NULL REFERENCES users(id)    ON DELETE CASCADE,
    rating     INT    NOT NULL CHECK (rating BETWEEN 1 AND 5),
    text       TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (product_id, user_id)
);
CREATE INDEX idx_reviews_product ON reviews(product_id);
CREATE INDEX idx_reviews_user    ON reviews(user_id);

-- ============================================================ audit_log
CREATE TABLE audit_log (
    id         BIGSERIAL PRIMARY KEY,
    user_id    BIGINT REFERENCES users(id) ON DELETE SET NULL,
    action     VARCHAR(50)  NOT NULL,
    entity     VARCHAR(50),
    entity_id  VARCHAR(100),
    meta       JSONB,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX idx_audit_user    ON audit_log(user_id);
CREATE INDEX idx_audit_created ON audit_log(created_at);

-- ============================================================ banners
CREATE TABLE banners (
    id         SERIAL PRIMARY KEY,
    title      VARCHAR(300) NOT NULL,
    subtitle   VARCHAR(300),
    image_url  VARCHAR(1000),
    background VARCHAR(500),
    accent     VARCHAR(20),
    position   INT NOT NULL DEFAULT 0,
    is_active  BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================ category_strip
CREATE TABLE category_strip (
    id        SERIAL PRIMARY KEY,
    name      VARCHAR(100) NOT NULL UNIQUE,
    label     VARCHAR(200) NOT NULL,
    variant   VARCHAR(20),
    position  INT NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE
);

-- ============================================================ updated_at trigger
CREATE OR REPLACE FUNCTION set_updated_at() RETURNS TRIGGER AS $$
BEGIN NEW.updated_at = NOW(); RETURN NEW; END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_products_updated BEFORE UPDATE ON products
    FOR EACH ROW EXECUTE FUNCTION set_updated_at();
CREATE TRIGGER trg_orders_updated   BEFORE UPDATE ON orders
    FOR EACH ROW EXECUTE FUNCTION set_updated_at();

COMMIT;