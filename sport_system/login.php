<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$redirectTarget = sanitize_redirect_target($_POST['redirect'] ?? $_GET['redirect'] ?? '', '');
$registerHref = 'register.php' . ($redirectTarget !== '' ? '?redirect=' . urlencode($redirectTarget) : '');

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Seanca e formularit ka skaduar. Rifreskoni faqen dhe provoni përsëri.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? $_POST['fjalekalimi'] ?? '');

        $rateErr = login_rate_limit_check($email);
        if ($rateErr !== null) {
            $errorMsg = $rateErr;
        } elseif ($email === '' || $password === '') {
            $errorMsg = 'Ju lutem plotësoni email-in dhe fjalëkalimin.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1");
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                $storedHash = (string)($user['password'] ?? $user['fjalekalimi'] ?? $user['password_hash'] ?? '');
                $passwordValid = false;

                if ($user && $storedHash !== '') {
                    if (password_verify($password, $storedHash) || hash_equals($storedHash, $password)) {
                        $passwordValid = true;
                    }
                }

                if ($user && $passwordValid) {
                    login_rate_limit_clear($email);
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int)($user['id'] ?? 0);
                    $_SESSION['email']   = (string)($user['email'] ?? $email);

                    if (isset($user['emri_mbiemri'])) {
                        $_SESSION['emri_mbiemri'] = (string)$user['emri_mbiemri'];
                    }
                    if (isset($user['emri'])) {
                        $_SESSION['emri'] = (string)$user['emri'];
                    }
                    if (isset($user['username'])) {
                        $_SESSION['username'] = (string)$user['username'];
                    }

                    $role = strtolower(trim((string)($user['roli'] ?? $user['role'] ?? 'user')));
                    $_SESSION['roli'] = $role;
                    $_SESSION['role'] = $role;

                    if ($redirectTarget !== '') {
                        header('Location: ' . $redirectTarget);
                    } elseif ($role === 'admin' || $role === 'administrator') {
                        header('Location: admin.php');
                    } else {
                        header('Location: index.php');
                    }
                    exit;
                } else {
                    login_rate_limit_record_failure($email);
                    $errorMsg = 'Email-i ose fjalëkalimi është gabim.';
                }
            } catch (Throwable $e) {
                error_log('Login error: ' . $e->getMessage());
                $errorMsg = 'Ndodhi një gabim gjatë kyçjes. Provoni përsëri.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kyçu — Qendra Sportive</title>
    <?php require_once __DIR__ . '/style.php'; ?>
    <style>
        a { text-decoration: none !important; }

        .auth-wrapper {
            min-height: calc(100vh - 68px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 18px;
        }

        .auth-card {
            width: 100%;
            max-width: 430px;
            background-color: #123524;
            border: 1px solid #235c40;
            border-radius: 16px;
            padding: 28px 26px;
            box-shadow: 0 12px 32px rgba(3, 12, 7, 0.55);
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            background-color: rgba(134, 239, 172, 0.14);
            border: 1px solid rgba(134, 239, 172, 0.55);
            color: #86efac;
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .brand-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #84cc16;
        }

        .auth-title {
            margin: 0 0 6px;
            font-size: 1.55rem;
            font-weight: 800;
            color: #ffffff;
        }

        .auth-subtitle {
            margin: 0 0 22px;
            font-size: 0.92rem;
            color: #86efac;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.9rem;
            font-weight: 700;
            color: #ffffff;
        }

        .form-control {
            width: 100%;
            padding: 10px 13px;
            border-radius: 10px;
            border: 1px solid #235c40;
            background-color: #0a2216;
            color: #ffffff;
            font-size: 0.95rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .form-control::placeholder {
            color: rgba(134, 239, 172, 0.55);
        }

        .form-control:focus {
            outline: none;
            border-color: #86efac;
            box-shadow: 0 0 0 3px rgba(134, 239, 172, 0.18);
        }

        .btn-submit {
            width: 100%;
            padding: 11px 16px;
            border-radius: 10px;
            border: 1px solid #a3e635;
            background-color: #84cc16;
            color: #07170e;
            font-size: 0.96rem;
            font-weight: 800;
            cursor: pointer;
            margin-top: 4px;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }

        .btn-submit:hover {
            background-color: #65a30d;
            border-color: #bef264;
            color: #ffffff;
        }

        .alert-error {
            background-color: rgba(153, 27, 27, 0.25);
            border: 1px solid #f87171;
            color: #fecaca;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: 700;
        }

        .auth-footer {
            margin-top: 18px;
            text-align: center;
            font-size: 0.88rem;
            color: #86efac;
        }

        .auth-footer a {
            color: #ffffff;
            font-weight: 700;
            border-bottom: 1px solid rgba(134, 239, 172, 0.55);
            padding-bottom: 1px;
        }

        .auth-footer a:hover {
            color: #84cc16;
            border-bottom-color: #84cc16;
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navbar.php'; ?>

    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="brand-badge">
                <span class="brand-dot"></span>
                <span>Qendra Sportive</span>
            </div>

            <h1 class="auth-title">Kyçu në Sistem</h1>
            <p class="auth-subtitle">Hyni si Klient ose Admin për të vazhduar.</p>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert-error"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrf_field() ?>
                <?php if ($redirectTarget !== ''): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectTarget, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        placeholder="emri@shembull.com"
                        value="<?= htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Fjalëkalimi</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Shkruaj këtu"
                        required
                    >
                </div>

                <button type="submit" class="btn-submit">Kyçu</button>
            </form>

            <div class="auth-footer">
                Nuk keni llogari? <a href="<?= htmlspecialchars($registerHref, ENT_QUOTES, 'UTF-8') ?>">Krijo llogari</a>
            </div>
        </div>
    </div>
</body>
</html>
