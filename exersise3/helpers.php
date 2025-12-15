<?php
function sanitize(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function validateRegistration(array $data): array
{
    $errors = [];
    $fullName = trim($data['full_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $confirm = $data['confirm_password'] ?? '';

    if (strlen($fullName) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    $hasUpper = preg_match('/[A-Z]/', $password);
    $hasDigit = preg_match('/[0-9]/', $password);
    if (strlen($password) < 8 || !$hasUpper || !$hasDigit) {
        $errors[] = 'Password must be at least 8 characters and include 1 uppercase letter and 1 digit.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    return [$errors, [
        'full_name' => $fullName,
        'email'     => $email,
        'password'  => $password,
    ]];
}

function startSecureSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function incrementLoginAttempts(): void
{
    startSecureSession();
    $now = time();
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    $_SESSION['login_attempts'][] = $now;
    $_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], fn($t) => ($now - $t) <= 300);
}

function loginAllowed(): bool
{
    startSecureSession();
    if (!isset($_SESSION['login_attempts'])) {
        return true;
    }
    $now = time();
    $_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], fn($t) => ($now - $t) <= 300);
    return count($_SESSION['login_attempts']) < 3;
}

function resetLoginAttempts(): void
{
    startSecureSession();
    $_SESSION['login_attempts'] = [];
}

function setPreferenceCookies(string $fontSize, string $theme, string $lang): void
{
    $expire = time() + 60 * 60 * 24 * 60;
    $options = [
        'expires'  => $expire,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    setcookie('user_font_size', $fontSize, $options);
    setcookie('user_theme', $theme, $options);
    setcookie('user_lang', $lang, $options);
}
