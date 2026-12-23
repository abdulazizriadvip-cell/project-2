<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): void
{
    if (!$token || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: auth.php');
        exit;
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('ليس لديك صلاحية للوصول إلى هذه الصفحة.');
    }
    return $user;
}

function flash(string $message, string $kind = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'kind' => $kind];
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function audit_log(PDO $pdo, int $userId, string $action, string $entity, ?int $entityId = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $action, $entity, $entityId, $_SERVER['REMOTE_ADDR'] ?? null]);
}

function notify(PDO $pdo, int $userId, string $type, string $message, ?int $appointmentId = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, type, message, appointment_id) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $type, $message, $appointmentId]);
}
