<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

// PJESA 1: Shkruaj këtu email-in tënd të administratorit
$allowedAdminEmails = [
    'fjollamobil@gmail.com',
];

$normalizedAllowedAdmins = array_map(
    static fn($addr) => strtolower(trim((string)$addr)),
    $allowedAdminEmails
);

$errorMsg = '';
$successMsg = '';

$selectedRole = strtolower(trim((string)($_POST['roli'] ?? $_POST['role'] ?? 'klient')));
if (!in_array($selectedRole, ['klient', 'admin'], true)) {
    $selectedRole = 'klient';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string)($_POST['emri_mbiemri'] ?? $_POST['emri'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? $_POST['fjalekalimi'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? $_POST['konfirmo_fjalekalimin'] ?? '');

    // PJESA 2: Kontrollo në server nëse email-i ka të drejtë për rolin admin
    $emailNormalized = strtolower($email);
    $isAllowedAdmin  = ($emailNormalized !== '') && in_array($emailNormalized, $normalizedAllowedAdmins, true);

    if ($fullName === '' || $email === '' || $password === '' || $confirm === '') {
        $errorMsg = 'Ju lutem plotësoni të gjitha fushat.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Ju lutem shkruani një adresë email-i të vlefshme.';
    } elseif ($selectedRole === 'admin' && !$isAllowedAdmin) {
        $errorMsg = 'Ky email nuk ka autorizim për t’u regjistruar si Admin.';
        $selectedRole = 'klient';
    } elseif (strlen($password) < 4) {
        $errorMsg = 'Fjalëkalimi duhet të ketë të paktën 4 karaktere.';
    } elseif ($password !== $confirm) {
        $errorMsg = 'Fjalëkalimi dhe konfirmimi i fjalëkalimit nuk përputhen.';
    } else {
        $dbRole = ($selectedRole === 'admin' && $isAllowedAdmin) ? 'admin' : 'klient';

        try {
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1");
            $checkStmt->execute([':email' => $email]);

            if ($checkStmt->fetch()) {
                $errorMsg = 'Ky email është i regjistruar tashmë.';
            } else {
                $colsStmt = $pdo->query("DESCRIBE users");
                $cols = $colsStmt ? array_map(static fn($r) => (string)($r['Field'] ?? ''), $colsStmt->fetchAll(PDO::FETCH_ASSOC)) : [];

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insertMap = [];

                foreach ($cols as $col) {
                    $lc = strtolower($col);
                    if (in_array($lc, ['emri_mbiemri', 'emri', 'full_name', 'name'], true)) {
                        $insertMap[$col] = $fullName;
                    } elseif ($lc === 'email') {
                        $insertMap[$col] = $email;
                    } elseif (in_array($lc, ['password', 'fjalekalimi'], true)) {
                        $insertMap[$col] = $hash;
                    } elseif (in_array($lc, ['roli', 'role'], true)) {
                        $insertMap[$col] = $dbRole;
                    }
                }

                if (!empty($insertMap)) {
                    $colsSql = implode(', ', array_map(static fn($c) => "`{$c}`", array_keys($insertMap)));
                    $valsSql = implode(', ', array_fill(0, count($insertMap), '?'));
                    $insStmt = $pdo->prepare("INSERT INTO users ({$colsSql}) VALUES ({$valsSql})");
                    $insStmt->execute(array_values($insertMap));

                    $successMsg = 'Llogaria u krijua me sukses! Tani mund të kyçeni.';
                } else {
                    $errorMsg = 'Struktura e tabelës users nuk u njoh.';
                }
            }
        } catch (Throwable $e) {
            $errorMsg = 'Gabim gjatë regjistrimit: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Regjistrohu — Qendra Sportive</title>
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
            max-width: 460px;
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
            margin: 0 0 20px;
            font-size: 0.92rem;
            color: #686058;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.9rem;
            font-weight: 700;
            color: #292524;
        }

        .role-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            width: 100%;
        }

        .role-option {
            position: relative;
            display: block;
            width: 100%;
            min-width: 0;
            cursor: pointer;
            margin: 0;
        }

        .role-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }

        .role-box {
            display: flex;
            flex-direction: column;
            justify-content: center;
            width: 100%;
            min-height: 70px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1.5px solid #d5cec0;
            background-color: #f8f6f1;
            color: #292524;
            transition: all 0.15s ease;
        }

        .role-option:hover .role-box {
            background-color: #f1ede4;
        }

        .role-option input[type="radio"]:checked + .role-box {
            background-color: #e6f2ed;
            border-color: #1f6f54;
            box-shadow: 0 0 0 2px rgba(31, 111, 84, 0.16);
        }

        .role-title {
            display: block;
            font-size: 0.96rem;
            font-weight: 800;
            color: #1c1917;
            line-height: 1.3;
            margin-bottom: 3px;
        }

        .role-option input[type="radio"]:checked + .role-box .role-title {
            color: #1f6f54;
        }

        .role-desc {
            display: block;
            font-size: 0.8rem;
            color: #686058;
            line-height: 1.35;
        }

        .role-hint {
            margin-top: 6px;
            font-size: 0.8rem;
            color: #991b1b;
            font-weight: 600;
            min-height: 16px;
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
            margin-top: 6px;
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

        .alert-success {
            background-color: #e6f2ed;
            border: 1px solid #bfe0d3;
            color: #175641;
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

            <h1 class="auth-title">Krijo Llogari</h1>
            <p class="auth-subtitle">Zgjidhni rolin tuaj dhe regjistrohuni në sistem.</p>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert-error"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($successMsg !== ''): ?>
                <div class="alert-success">
                    <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
                    <a href="login.php" style="text-decoration: underline !important; margin-left: 6px;">Kyçu tani</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm">
                <div class="form-group">
                    <span class="form-label">Regjistrohu si</span>
                    <div class="role-grid">
                        <label class="role-option">
                            <input type="radio" name="roli" id="roleKlient" value="klient" <?= $selectedRole === 'klient' ? 'checked' : '' ?>>
                            <span class="role-box">
                                <span class="role-title">Klient</span>
                                <span class="role-desc">Rezervo fusha &amp; orare</span>
                            </span>
                        </label>

                        <label class="role-option">
                            <input type="radio" name="roli" id="roleAdmin" value="admin" <?= $selectedRole === 'admin' ? 'checked' : '' ?>>
                            <span class="role-box">
                                <span class="role-title">Admin</span>
                                <span class="role-desc">Menaxho fushat &amp; rezervimet</span>
                            </span>
                        </label>
                    </div>
                    <div id="roleHint" class="role-hint"></div>
                </div>

                <div class="form-group">
                    <label for="emri_mbiemri" class="form-label">Emri dhe Mbiemri</label>
                    <input
                        type="text"
                        id="emri_mbiemri"
                        name="emri_mbiemri"
                        class="form-control"
                        placeholder="Shkruaj këtu"
                        value="<?= htmlspecialchars((string)($_POST['emri_mbiemri'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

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
                        placeholder="Të paktën 4 karaktere"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Konfirmo Fjalëkalimin</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        class="form-control"
                        placeholder="Përsërit fjalëkalimin"
                        required
                    >
                </div>

                <button type="submit" class="btn-submit">Regjistrohu</button>
            </form>

            <div class="auth-footer">
                Keni llogari? <a href="login.php">Kyçuni këtu</a>
            </div>
        </div>
    </div>

    <!-- PJESA 3: Kontrolli në frontend që mos të mbetet Admin pa email-in e autorizuar -->
    <script>
        (function () {
            const ALLOWED_ADMINS = <?= json_encode($normalizedAllowedAdmins, JSON_UNESCAPED_UNICODE) ?>;
            const roleKlient = document.getElementById('roleKlient');
            const roleAdmin = document.getElementById('roleAdmin');
            const emailInput = document.getElementById('email');
            const roleHint = document.getElementById('roleHint');

            function currentEmailIsAdmin() {
                const val = (emailInput?.value || '').trim().toLowerCase();
                return val !== '' && ALLOWED_ADMINS.includes(val);
            }

            function validateAdminSelection() {
                if (!roleAdmin || !roleKlient) return;
                if (roleAdmin.checked && !currentEmailIsAdmin()) {
                    roleKlient.checked = true;
                    if (roleHint) {
                        roleHint.textContent = 'Roli Admin lejohet vetëm me email-in e autorizuar të administratorit.';
                    }
                } else if (roleHint && currentEmailIsAdmin()) {
                    roleHint.textContent = '';
                }
            }

            if (roleAdmin) {
                roleAdmin.addEventListener('change', validateAdminSelection);
            }
            if (roleKlient) {
                roleKlient.addEventListener('change', function () {
                    if (roleHint) roleHint.textContent = '';
                });
            }
            if (emailInput) {
                emailInput.addEventListener('input', function () {
                    if (currentEmailIsAdmin() && roleHint) {
                        roleHint.textContent = '';
                    } else if (roleAdmin && roleAdmin.checked) {
                        validateAdminSelection();
                    }
                });
            }
        })();
    </script>
</body>
</html>