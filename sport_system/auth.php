<?php
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function auth_user_id(): ?int
{
    $raw = $_SESSION['user_id'] ?? $_SESSION['id'] ?? $_SESSION['perdorus_id'] ?? null;
    if ($raw === null || $raw === '') {
        return null;
    }
    $id = (int)$raw;
    return $id > 0 ? $id : null;
}

function auth_is_logged_in(): bool
{
    return auth_user_id() !== null
        || !empty($_SESSION['username'])
        || !empty($_SESSION['email']);
}

function auth_role(): string
{
    return strtolower(trim((string)($_SESSION['roli'] ?? $_SESSION['role'] ?? '')));
}

function auth_is_admin(): bool
{
    return in_array(auth_role(), ['admin', 'administrator'], true);
}

function auth_display_name(): string
{
    $name = trim((string)(
        $_SESSION['emri_mbiemri']
        ?? $_SESSION['emri']
        ?? $_SESSION['username']
        ?? $_SESSION['email']
        ?? 'Përdorues'
    ));
    return $name !== '' ? $name : 'Përdorues';
}

function sanitize_redirect_target(?string $target, string $fallback = 'index.php'): string
{
    $target = trim((string)$target);
    if ($target === '') {
        return $fallback;
    }
    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $target)) {
        return $fallback;
    }
    if (str_contains($target, "\r") || str_contains($target, "\n")) {
        return $fallback;
    }

    $parts = parse_url($target);
    if ($parts === false || !empty($parts['host']) || !empty($parts['scheme'])) {
        return $fallback;
    }

    $path = basename((string)($parts['path'] ?? ''));
    $allowedPages = [
        'index.php',
        'rezervo.php',
        'trainers.php',
        'facilities.php',
        'admin.php',
    ];
    if (!in_array($path, $allowedPages, true)) {
        return $fallback;
    }

    $safe = $path;
    if (!empty($parts['query'])) {
        parse_str((string)$parts['query'], $q);
        $allowedKeys = ['tab', 'fusha_id', 'trainer_id', 'ora', 'kohezgjatja', 'data'];
        $filtered = [];
        foreach ($allowedKeys as $k) {
            if (isset($q[$k]) && !is_array($q[$k]) && trim((string)$q[$k]) !== '') {
                $filtered[$k] = trim((string)$q[$k]);
            }
        }
        if (!empty($filtered)) {
            $safe .= '?' . http_build_query($filtered);
        }
    }
    if (!empty($parts['fragment'])) {
        $frag = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$parts['fragment']);
        if ($frag !== '') {
            $safe .= '#' . $frag;
        }
    }

    return $safe;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

function verify_csrf(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function login_rate_limit_check(string $identifier): ?string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $key = hash('sha256', $ip . '|' . strtolower(trim($identifier)));
    $buckets = $_SESSION['login_attempts'] ?? [];
    if (!is_array($buckets)) {
        $buckets = [];
    }

    $now = time();
    $window = 900;
    $maxAttempts = 5;

    $entry = $buckets[$key] ?? ['count' => 0, 'first' => $now];
    if (($now - (int)($entry['first'] ?? $now)) > $window) {
        return null;
    }
    if ((int)($entry['count'] ?? 0) >= $maxAttempts) {
        $waitSec = max(1, $window - ($now - (int)$entry['first']));
        $waitMin = (int)ceil($waitSec / 60);
        return "Shumë tentativa të dështuara. Provoni përsëri pas {$waitMin} minutash.";
    }
    return null;
}

function login_rate_limit_record_failure(string $identifier): void
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $key = hash('sha256', $ip . '|' . strtolower(trim($identifier)));
    $now = time();
    $window = 900;

    if (!isset($_SESSION['login_attempts']) || !is_array($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    $entry = $_SESSION['login_attempts'][$key] ?? null;
    if (!$entry || ($now - (int)($entry['first'] ?? $now)) > $window) {
        $_SESSION['login_attempts'][$key] = ['count' => 1, 'first' => $now];
    } else {
        $_SESSION['login_attempts'][$key]['count'] = (int)$entry['count'] + 1;
    }
}

function login_rate_limit_clear(string $identifier): void
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $key = hash('sha256', $ip . '|' . strtolower(trim($identifier)));
    if (isset($_SESSION['login_attempts'][$key])) {
        unset($_SESSION['login_attempts'][$key]);
    }
}

function save_pending_booking(array $data): void
{
    $_SESSION['pending_booking'] = [
        'fusha_id'        => isset($data['fusha_id']) ? (int)$data['fusha_id'] : 0,
        'trainer_id'      => isset($data['trainer_id']) ? (int)$data['trainer_id'] : 0,
        'data_rezervimit' => substr(trim((string)($data['data_rezervimit'] ?? '')), 0, 10),
        'ora_rezervimit'  => substr(trim((string)($data['ora_rezervimit'] ?? '')), 0, 5),
        'kohezgjatja'     => isset($data['kohezgjatja']) ? (float)$data['kohezgjatja'] : 1.0,
        'emri_klientit'   => trim((string)($data['emri_klientit'] ?? '')),
        'saved_at'        => time(),
    ];
}

function consume_pending_booking(): ?array
{
    $draft = $_SESSION['pending_booking'] ?? null;
    unset($_SESSION['pending_booking']);
    if (!is_array($draft)) {
        return null;
    }
    if ((time() - (int)($draft['saved_at'] ?? 0)) > 1800) {
        return null;
    }
    return $draft;
}
