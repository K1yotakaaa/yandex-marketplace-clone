<?php
declare(strict_types=1);

function validate_username(string $value): array {
    $v = trim($value);
    if ($v === '')            return ['ok' => false, 'error' => 'Введите имя пользователя'];
    if (mb_strlen($v) < 3)    return ['ok' => false, 'error' => 'Минимум 3 символа'];
    if (mb_strlen($v) > 20)   return ['ok' => false, 'error' => 'Максимум 20 символов'];
    if (!preg_match('/^[a-zA-Z]/', $v))            return ['ok' => false, 'error' => 'Должно начинаться с буквы'];
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $v))      return ['ok' => false, 'error' => 'Только буквы, цифры и _'];
    if (preg_match('/__/', $v))                    return ['ok' => false, 'error' => 'Два подряд идущих _ не допускаются'];
    return ['ok' => true];
}

function validate_email(string $value): array {
    $v = trim($value);
    if ($v === '')                 return ['ok' => false, 'error' => 'Введите email'];
    if (strlen($v) > 254)          return ['ok' => false, 'error' => 'Слишком длинный email'];
    if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $v)) return ['ok' => false, 'error' => 'Некорректный email'];
    return ['ok' => true];
}

function validate_password(string $value): array {
    if ($value === '')                    return ['ok' => false, 'error' => 'Введите пароль'];
    if (strlen($value) < 8)               return ['ok' => false, 'error' => 'Минимум 8 символов'];
    if (!preg_match('/[A-Z]/', $value))   return ['ok' => false, 'error' => 'Нужна заглавная буква'];
    if (!preg_match('/[a-z]/', $value))   return ['ok' => false, 'error' => 'Нужна строчная буква'];
    if (!preg_match('/\d/', $value))      return ['ok' => false, 'error' => 'Нужна цифра'];
    if (!preg_match('/[^a-zA-Z0-9]/', $value)) return ['ok' => false, 'error' => 'Нужен спецсимвол (!@#$…)'];
    return ['ok' => true];
}

function validate_confirm(string $password, string $confirm): array {
    if ($confirm === '') return ['ok' => false, 'error' => 'Повторите пароль'];
    if ($password !== $confirm) return ['ok' => false, 'error' => 'Пароли не совпадают'];
    return ['ok' => true];
}