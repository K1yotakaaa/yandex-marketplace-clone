<?php
$particles = [];
for ($i = 0; $i < 40; $i++) {
    $particles[] = [
        'left'     => mt_rand(0, 100),
        'delay'    => -mt_rand(0, 14),
        'duration' => mt_rand(8, 16),
        'size'     => mt_rand(10, 30) / 10,
    ];
}
?>
<div class="auth-page">
    <div class="auth-page__bg" aria-hidden="true">
        <div class="auth-page__sphere auth-page__sphere--1"></div>
        <div class="auth-page__sphere auth-page__sphere--2"></div>
        <div class="auth-page__sphere auth-page__sphere--3"></div>
        <div class="auth-page__particles">
            <?php foreach ($particles as $p): ?>
                <span class="auth-page__particle" style="
                    left: <?= $p['left'] ?>%;
                    animation-delay: <?= $p['delay'] ?>s;
                    animation-duration: <?= $p['duration'] ?>s;
                    width: <?= $p['size'] ?>px;
                    height: <?= $p['size'] ?>px;
                "></span>
            <?php endforeach ?>
        </div>
    </div>

    <a href="/" class="auth-page__back">← На главную</a>

    <div class="auth-card" data-auth-card>

        <!-- Login view -->
        <div class="auth-view" data-auth-view="login">
            <header class="auth-card__header">
                <h1>Welcome Back</h1>
                <p>Log in to continue your journey</p>
            </header>
            <form class="auth-form" data-auth-form="login" novalidate>
                <div class="auth-field">
                    <input class="auth-field__input" type="text" placeholder="Username"
                           autocomplete="username" data-field="username">
                    <span class="auth-field__icon"><?= icon('user', 18) ?></span>
                    <p class="auth-field__error" data-error-for="username" hidden></p>
                </div>
                <div class="auth-field">
                    <input class="auth-field__input" type="password" placeholder="Password"
                           autocomplete="current-password" data-field="password">
                    <span class="auth-field__icon"><?= icon('lock', 18) ?></span>
                    <p class="auth-field__error" data-error-for="password" hidden></p>
                </div>
                <button type="submit" class="auth-form__submit">Log In</button>
                <p class="auth-form__error" data-form-error hidden></p>

                <div class="auth-form__divider"><span>or continue with</span></div>
                <div class="auth-form__socials">
                    <button type="button" class="auth-form__social" aria-label="Google"><?= icon('google', 20) ?></button>
                    <button type="button" class="auth-form__social" aria-label="Apple"><?= icon('apple', 20) ?></button>
                    <button type="button" class="auth-form__social" aria-label="GitHub"><?= icon('github', 20) ?></button>
                </div>

                <div class="auth-form__footer">
                    <a class="auth-form__link" data-goto="forgot">Forgot password?</a>
                    <p class="auth-form__footer-text">
                        Don&apos;t have an account?
                        <a class="auth-form__link" data-goto="register">Sign up</a>
                    </p>
                </div>
            </form>
        </div>

        <!-- Register view -->
        <div class="auth-view" data-auth-view="register" hidden>
            <header class="auth-card__header">
                <h1>Create Account</h1>
                <p>Join us and start shopping!</p>
            </header>
            <form class="auth-form" data-auth-form="register" novalidate>
                <div class="auth-field">
                    <input class="auth-field__input" type="text" placeholder="Username"
                           autocomplete="username" data-field="username">
                    <span class="auth-field__icon"><?= icon('user', 18) ?></span>
                    <p class="auth-field__error" data-error-for="username" hidden></p>
                </div>
                <div class="auth-field">
                    <input class="auth-field__input" type="email" placeholder="Email"
                           autocomplete="email" data-field="email">
                    <span class="auth-field__icon"><?= icon('mail', 18) ?></span>
                    <p class="auth-field__error" data-error-for="email" hidden></p>
                </div>
                <div>
                    <div class="auth-field">
                        <input class="auth-field__input" type="password" placeholder="Password"
                               autocomplete="new-password" data-field="password">
                        <span class="auth-field__icon"><?= icon('lock', 18) ?></span>
                        <p class="auth-field__error" data-error-for="password" hidden></p>
                    </div>
                    <div class="auth-strength" data-strength hidden>
                        <div class="auth-strength__bars">
                            <span class="auth-strength__bar" data-bar="1"></span>
                            <span class="auth-strength__bar" data-bar="2"></span>
                            <span class="auth-strength__bar" data-bar="3"></span>
                        </div>
                        <span class="auth-strength__label" data-strength-label></span>
                    </div>
                </div>
                <div class="auth-field">
                    <input class="auth-field__input" type="password" placeholder="Confirm"
                           autocomplete="new-password" data-field="confirm">
                    <span class="auth-field__icon"><?= icon('lock', 18) ?></span>
                    <p class="auth-field__error" data-error-for="confirm" hidden></p>
                </div>
                <button type="submit" class="auth-form__submit">Sign Up</button>
                <p class="auth-form__error" data-form-error hidden></p>

                <p class="auth-form__footer-text">
                    Already have an account?
                    <a class="auth-form__link" data-goto="login">Log in</a>
                </p>
            </form>
        </div>

        <!-- Forgot view -->
        <div class="auth-view" data-auth-view="forgot" hidden>
            <header class="auth-card__header">
                <h1>Reset Password</h1>
                <p>Enter your email and we'll send a reset link</p>
            </header>
            <form class="auth-form" data-auth-form="forgot" novalidate>
                <div class="auth-field">
                    <input class="auth-field__input" type="email" placeholder="Email"
                           autocomplete="email" data-field="email">
                    <span class="auth-field__icon"><?= icon('mail', 18) ?></span>
                    <p class="auth-field__error" data-error-for="email" hidden></p>
                </div>
                <button type="submit" class="auth-form__submit">Send reset link</button>
                <p class="auth-form__footer-text">
                    <a class="auth-form__link" data-goto="login">Back to login</a>
                </p>
            </form>
            <div class="auth-success" data-forgot-success hidden>
                <p>If an account with <b data-forgot-email></b> exists, a reset link has been sent.</p>
                <button class="auth-form__submit" data-goto="login">Back to login</button>
            </div>
        </div>

    </div>
</div>