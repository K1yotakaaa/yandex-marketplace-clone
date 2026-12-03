<?php
declare(strict_types=1);

function user_find_by_username(string $username): ?array {
    $stmt = get_pdo()->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $username]);
    return $stmt->fetch() ?: null;
}

function user_find_by_email(string $email): ?array {
    $stmt = get_pdo()->prepare("SELECT * FROM users WHERE email = :e LIMIT 1");
    $stmt->execute([':e' => $email]);
    return $stmt->fetch() ?: null;
}

function user_find_by_id(int $id): ?array {
    $stmt = get_pdo()->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

function user_create(string $username, string $email, string $passwordHash, string $role = 'user'): array {
    $stmt = get_pdo()->prepare(
        "INSERT INTO users (username, email, password_hash, role)
         VALUES (:u, :e, :p, :r)
         RETURNING id, username, email, role, avatar_url, created_at"
    );
    $stmt->execute([':u' => $username, ':e' => $email, ':p' => $passwordHash, ':r' => $role]);
    return $stmt->fetch();
}

function user_update_avatar(int $id, ?string $avatarUrl): void {
    $stmt = get_pdo()->prepare("UPDATE users SET avatar_url = :a WHERE id = :id");
    $stmt->execute([':a' => $avatarUrl, ':id' => $id]);
}