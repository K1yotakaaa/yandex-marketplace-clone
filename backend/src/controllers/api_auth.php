<?php
declare(strict_types=1);

function api_auth_register(): void {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $username = trim((string)($body['username'] ?? ''));
    $email    = trim((string)($body['email']    ?? ''));
    $password = (string)($body['password']      ?? '');
    $confirm  = (string)($body['confirm']       ?? '');

    foreach ([
        ['username', validate_username($username)],
        ['email',    validate_email($email)],
        ['password', validate_password($password)],
        ['confirm',  validate_confirm($password, $confirm)],
    ] as [$field, $r]) {
        if (!$r['ok']) json_response(['ok' => false, 'field' => $field, 'error' => $r['error']], 400);
    }

    if (user_find_by_username($username)) {
        json_response(['ok' => false, 'field' => 'username', 'error' => 'Имя уже занято'], 409);
    }
    if (user_find_by_email($email)) {
        json_response(['ok' => false, 'field' => 'email', 'error' => 'Email уже используется'], 409);
    }

    $user = user_create($username, $email, password_hash($password, PASSWORD_DEFAULT), 'user');

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'         => (int)$user['id'],
        'username'   => $user['username'],
        'email'      => $user['email'],
        'role'       => $user['role'],
        'avatar_url' => $user['avatar_url'],
        'created_at' => $user['created_at'],
    ];

    if (!empty($_SESSION['guest_favorites']) && is_array($_SESSION['guest_favorites'])) {
        try {
            favorites_migrate_guest((int)$user['id'], $_SESSION['guest_favorites']);
        } catch (Throwable $e) {
            error_log('favorites migrate on register failed: ' . $e->getMessage());
        }
        unset($_SESSION['guest_favorites']);
    }

    json_response(['ok' => true, 'user' => $_SESSION['user']]);
}

function api_auth_login(): void {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $username = trim((string)($body['username'] ?? ''));
    $password = (string)($body['password'] ?? '');

    if ($username === '' || $password === '') {
        json_response(['ok' => false, 'error' => 'Введите имя и пароль'], 400);
    }

    $user = user_find_by_username($username);
    if (!$user) json_response(['ok' => false, 'error' => 'Пользователь с таким именем не найден'], 401);
    if (!password_verify($password, $user['password_hash'])) {
        json_response(['ok' => false, 'error' => 'Неверный пароль'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'         => (int)$user['id'],
        'username'   => $user['username'],
        'email'      => $user['email'],
        'role'       => $user['role'],
        'avatar_url' => $user['avatar_url'],
        'created_at' => $user['created_at'],
    ];

    if (!empty($_SESSION['guest_favorites']) && is_array($_SESSION['guest_favorites'])) {
        try {
            favorites_migrate_guest((int)$user['id'], $_SESSION['guest_favorites']);
        } catch (Throwable $e) {
            error_log('favorites migrate on login failed: ' . $e->getMessage());
        }
        unset($_SESSION['guest_favorites']);
    }

    json_response(['ok' => true, 'user' => $_SESSION['user']]);
}

function api_auth_logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    json_response(['ok' => true]);
}

function api_auth_me(): void {
    json_response(['ok' => true, 'user' => current_user()]);
}

function api_auth_avatar_upload(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Не авторизован'], 401);

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $dataUrl = (string)($body['dataUrl'] ?? '');

    if (!preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#', $dataUrl, $m)) {
        json_response(['ok' => false, 'error' => 'Некорректное изображение'], 400);
    }
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $data = base64_decode($m[2], true);
    if ($data === false || strlen($data) > 5 * 1024 * 1024) {
        json_response(['ok' => false, 'error' => 'Изображение слишком большое'], 400);
    }

    $user = current_user();
    $dir  = __DIR__ . '/../../../frontend/public/uploads/avatars';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $filename = 'u' . $user['id'] . '_' . time() . '.' . $ext;
    if (file_put_contents($dir . '/' . $filename, $data) === false) {
        json_response(['ok' => false, 'error' => 'Не удалось сохранить файл'], 500);
    }

    if (!empty($user['avatar_url'])) {
        $old = __DIR__ . '/../../../frontend/public' . $user['avatar_url'];
        if (is_file($old)) @unlink($old);
    }

    $url = '/uploads/avatars/' . $filename;
    user_update_avatar((int)$user['id'], $url);
    $_SESSION['user']['avatar_url'] = $url;

    json_response(['ok' => true, 'avatarUrl' => $url]);
}

function api_auth_avatar_remove(): void {
    if (!is_authenticated()) json_response(['ok' => false, 'error' => 'Не авторизован'], 401);

    $user = current_user();
    if (!empty($user['avatar_url'])) {
        $old = __DIR__ . '/../../../frontend/public' . $user['avatar_url'];
        if (is_file($old)) @unlink($old);
    }

    user_update_avatar((int)$user['id'], null);
    $_SESSION['user']['avatar_url'] = null;

    json_response(['ok' => true]);
}