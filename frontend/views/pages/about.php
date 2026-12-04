<?php $activePage = 'about'; ?>
<div class="about-page" data-about-page>
    <!-- Навигация (Scroll-spy) -->
    <nav class="about-nav" data-about-nav>
        <div class="about-nav__inner">
            <a href="#mission" class="about-nav__link is-active" data-target="mission">Миссия</a>
            <a href="#numbers" class="about-nav__link" data-target="numbers">Цифры</a>
            <a href="#directions" class="about-nav__link" data-target="directions">Направления</a>
            <a href="#history" class="about-nav__link" data-target="history">История</a>
            <a href="#partners" class="about-nav__link" data-target="partners">Партнёры</a>
            <a href="#contacts" class="about-nav__link" data-target="contacts">Контакты</a>
        </div>
    </nav>

    <div class="about-container">
        <!-- Секция 1: Миссия (Hero) -->
        <section id="mission" class="about-section">
            <h1 class="about-title">Маркет, где удобно <span class="text-accent">покупать и продавать</span></h1>
            <p class="about-subtitle">Помогаем людям быстро находить нужные товары по честной цене, а продавцам — выходить к покупателям по всей стране.</p>
        </section>

        <!-- Секция 2: Цифры -->
        <section id="numbers" class="about-section">
            <h2 class="about-section__title">Маркет сегодня</h2>
            <div class="about-stats-grid">
                <div class="about-stat-card">
                    <span class="about-stat-card__value">12</span>
                    <span class="about-stat-card__label">лет на рынке</span>
                </div>
                <div class="about-stat-card">
                    <span class="about-stat-card__value">50 млн</span>
                    <span class="about-stat-card__label">покупателей в месяц</span>
                </div>
                <div class="about-stat-card">
                    <span class="about-stat-card__value">80 тыс.</span>
                    <span class="about-stat-card__label">продавцов на площадке</span>
                </div>
                <div class="about-stat-card">
                    <span class="about-stat-card__value">1 200</span>
                    <span class="about-stat-card__label">пунктов выдачи</span>
                </div>
            </div>
        </section>

        <!-- Секция 3: Направления -->
        <section id="directions" class="about-section">
            <h2 class="about-section__title">Чем мы занимаемся</h2>
            <div class="about-directions-grid">
                <div class="about-direction-card">
                    <h3>Маркетплейс</h3>
                    <p>Каталог из миллионов товаров, отзывы покупателей и сравнение цен.</p>
                </div>
                <div class="about-direction-card">
                    <h3>Логистика</h3>
                    <p>Свои склады и пункты выдачи. Большую часть заказов привозим за 1–2 дня.</p>
                </div>
                <div class="about-direction-card">
                    <h3>Для бизнеса</h3>
                    <p>Личный кабинет продавца со статистикой и быстрыми выплатами.</p>
                </div>
                <div class="about-direction-card">
                    <h3>Технологии</h3>
                    <p>Персональные рекомендации и поиск по фото.</p>
                </div>
            </div>
        </section>

        <!-- Секция 4: История -->
        <section id="history" class="about-section">
            <h2 class="about-section__title">Как мы росли</h2>
            <div class="about-timeline">
                <div class="about-timeline__item">
                    <span class="about-timeline__year">2014</span>
                    <p class="about-timeline__text">Первая версия сервиса для сравнения цен.</p>
                </div>
                <div class="about-timeline__item">
                    <span class="about-timeline__year">2018</span>
                    <p class="about-timeline__text">Продавцы начали размещать товары напрямую.</p>
                </div>
                <div class="about-timeline__item">
                    <span class="about-timeline__year">2021</span>
                    <p class="about-timeline__text">Открыли первые склады и сеть пунктов выдачи.</p>
                </div>
                <div class="about-timeline__item">
                    <span class="about-timeline__year">2026</span>
                    <p class="about-timeline__text">Перевели сайт на микрофронтенды.</p>
                </div>
            </div>
        </section>

        <!-- Секция 5: Партнёры -->
        <section id="partners" class="about-section">
            <h2 class="about-section__title">С нами работают</h2>
            <div class="about-partners-grid">
                <?php foreach (['Nordline', 'Kobalt', 'Vesna', 'Orbita', 'Polaris', 'Mirra', 'Tundra', 'Lumen'] as $partner): ?>
                    <div class="about-partner-item"><?= $partner ?></div>
                <?php endforeach ?>
            </div>
        </section>

        <!-- Секция 6: Контакты -->
        <section id="contacts" class="about-section">
            <h2 class="about-section__title">Связь</h2>
            <div class="about-contacts">
                <div class="about-contacts__info">
                    <p>Почта: <a href="mailto:team@market-clone.dev" class="text-accent">team@market-clone.dev</a></p>
                    <p>Телефон: +7 (700) 123-45-67</p>
                    <p>Адрес: Алматы, ул. Толе би, 59</p>
                </div>
                <div class="about-team">
                    <h3>Команда проекта</h3>
                    <ul>
                        <li><b>IZ</b> — izyjin (About · дизайн и вёрстка)</li>
                        <li><b>K</b> — Kuro (Backend · логика)</li>
                    </ul>
                </div>
            </div>
        </section>
    </div>
</div>