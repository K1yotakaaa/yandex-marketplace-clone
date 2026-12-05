# Используем официальный образ PHP 8.3 с Apache
FROM php:8.3-apache

# =====================================================================
# 1. Установка системных пакетов и расширений
# libpq-dev - нужен для сборки драйвера PostgreSQL
# postgresql-client - устанавливает утилиту psql (чтобы мы могли залить schema.sql)
# =====================================================================
RUN apt-get update && apt-get install -y \
  libpq-dev \
  postgresql-client \
  && docker-php-ext-install pdo_pgsql pgsql \
  && rm -rf /var/lib/apt/lists/*

# =====================================================================
# 2. Включение модуля mod_rewrite для Apache
# Это необходимо, чтобы файл .htaccess перенаправлял все запросы на index.php
# =====================================================================
RUN a2enmod rewrite
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# =====================================================================
# 3. Настройка DocumentRoot
# Говорим Apache, что корень сайта — это папка frontend/public, а не корень проекта
# =====================================================================
ENV APACHE_DOCUMENT_ROOT=/var/www/html/frontend/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# =====================================================================
# 4. Копирование кода проекта в контейнер
# =====================================================================
WORKDIR /var/www/html
COPY . .

# =====================================================================
# 5. Права доступа
# Даем веб-серверу (www-data) права на запись в папку uploads для картинок и аватарок
# =====================================================================
RUN chown -R www-data:www-data /var/www/html/frontend/public/uploads

# Открываем 80 порт (стандартный для HTTP)
EXPOSE 80

# =====================================================================
# ИНСТРУКЦИЯ ДЛЯ РАЗРАБОТЧИКА (как запустить базу на Railway):
# 1. После успешного деплоя открой Terminal в Railway (иконка >_)
# 2. Выполни команду для создания таблиц:
#    psql $DATABASE_URL -f backend/database/schema.sql
# 3. Выполни команду для заполнения базы тестовыми данными (юзеры, товары):
#    php backend/database/seed.php
# =====================================================================