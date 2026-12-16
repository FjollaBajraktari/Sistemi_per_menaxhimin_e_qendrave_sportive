<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? $_POST['fjalekalimi'] ?? '');

    if ($email === '' || $password === '') {
        $errorMsg = 'Ju lutem plotësoni email-in dhe fjalëkalimin.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            $storedHash = (string)($user['password'] ?? $user['fjalekalimi'] ?? '');
            $passwordValid = false;

            if ($user && $storedHash !== '') {
                if (password_verify($password, $storedHash) || hash_equals($storedHash, $password)) {
                    $passwordValid = true;
                }
            }

            if ($user && $passwordValid) {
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

                if ($role === 'admin' || $role === 'administrator') {
                    header('Location: admin.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            } else {
                $errorMsg = 'Email-i ose fjalëkalimi është gabim.';
            }
        } catch (Throwable $e) {
            $errorMsg = 'Gabim gjatë kyçjes: ' . $e->getMessage();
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
            background-color: #ffffff;
            border: 1px solid #e5dfd3;
            border-radius: 16px;
            padding: 28px 26px;
            box-shadow: 0 8px 24px rgba(41, 37, 36, 0.06);
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            background-color: #e6f2ed;
            border: 1px solid #bfe0d3;
            color: #1f6f54;
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .brand-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #1f6f54;
        }

        .auth-title {
            margin: 0 0 6px;
            font-size: 1.55rem;
            font-weight: 800;
            color: #1c1917;
        }

        .auth-subtitle {
            margin: 0 0 22px;
            font-size: 0.92rem;
            color: #686058;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.9rem;
            font-weight: 700;
            color: #292524;
        }

        .form-control {
            width: 100%;
            padding: 10px 13px;
            border-radius: 10px;
            border: 1px solid #d5cec0;
            background-color: #ffffff;
            color: #1c1917;
            font-size: 0.95rem;
        }

        .form-control::placeholder {
            color: #8f867d;
        }

        .form-control:focus {
            outline: 2px solid rgba(31, 111, 84, 0.22);
            border-color: #1f6f54;
        }

        .btn-submit {
            width: 100%;
            padding: 11px 16px;
            border-radius: 10px;
            border: 1px solid #1f6f54;
            background-color: #1f6f54;
            color: #ffffff;
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 4px;
            transition: background-color 0.15s ease;
        }

        .btn-submit:hover {
            background-color: #175641;
            border-color: #175641;
        }

        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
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
            color: #686058;
        }

        .auth-footer a {
            color: #1f6f54;
            font-weight: 700;
        }

        .auth-footer a:hover {
            color: #175641;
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
                Nuk keni llogari? <a href="register.php">Regjistrohuni këtu</a>
            </div>
        </div>
    </div>
</body>
</html>