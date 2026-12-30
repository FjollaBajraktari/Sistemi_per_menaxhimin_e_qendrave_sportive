<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$redirectTarget = sanitize_redirect_target($_POST['redirect'] ?? $_GET['redirect'] ?? '', '');
$loginHref = 'login.php' . ($redirectTarget !== '' ? '?redirect=' . urlencode($redirectTarget) : '');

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
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Seanca e formularit ka skaduar. Rifreskoni faqen dhe provoni përsëri.';
    } else {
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
                error_log('Register error: ' . $e->getMessage());
                $errorMsg = 'Ndodhi një gabim gjatë regjistrimit. Provoni përsëri.';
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
            margin: 0 0 20px;
            font-size: 0.92rem;
            color: #86efac;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.9rem;
            font-weight: 700;
            color: #ffffff;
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
            border: 1.5px solid #235c40;
            background-color: #0a2216;
            color: #ffffff;
            transition: all 0.16s ease;
        }

        .role-option:hover .role-box {
            border-color: rgba(134, 239, 172, 0.55);
            background-color: #0f2c1d;
        }

        .role-option input[type="radio"]:checked + .role-box {
            background-color: rgba(132, 204, 22, 0.14);
            border-color: #84cc16;
            box-shadow: 0 0 0 2px rgba(132, 204, 22, 0.25);
        }

        .role-title {
            display: block;
            font-size: 0.96rem;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.3;
            margin-bottom: 3px;
        }

        .role-option input[type="radio"]:checked + .role-box .role-title {
            color: #a3e635;
        }

        .role-desc {
            display: block;
            font-size: 0.8rem;
            color: #86efac;
            line-height: 1.35;
        }

        .role-hint {
            margin-top: 6px;
            font-size: 0.8rem;
            color: #fca5a5;
            font-weight: 600;
            min-height: 16px;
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
            margin-top: 6px;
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

        .alert-success {
            background-color: rgba(132, 204, 22, 0.16);
            border: 1px solid #86efac;
            color: #dcfce7;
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

            <h1 class="auth-title">Krijo Llogari</h1>
            <p class="auth-subtitle">Zgjidhni rolin tuaj dhe regjistrohuni në sistem.</p>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert-error"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($successMsg !== ''): ?>
                <div class="alert-success">
                    <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
                    <a href="<?= htmlspecialchars($loginHref, ENT_QUOTES, 'UTF-8') ?>" style="text-decoration: underline !important; margin-left: 6px; color: #a3e635;">Kyçu tani</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm">
                <?= csrf_field() ?>
                <?php if ($redirectTarget !== ''): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectTarget, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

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
                Keni llogari? <a href="<?= htmlspecialchars($loginHref, ENT_QUOTES, 'UTF-8') ?>">Kyçuni këtu</a>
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
