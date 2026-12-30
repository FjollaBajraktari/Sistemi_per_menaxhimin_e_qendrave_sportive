<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['roli'] ?? 'klient') !== 'admin') {
    header('Location: index.php');
    exit;
}

$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['admin_action'] ?? ''));

    try {
        if ($action === 'add_facility') {
            $emriFushes = trim((string)($_POST['emri_fushes'] ?? ''));
            $llojiSportit = trim((string)($_POST['lloji_sportit'] ?? ''));
            $kapaciteti = (int)($_POST['kapaciteti'] ?? 0);
            $lokacioni = trim((string)($_POST['lokacioni'] ?? ''));

            if ($emriFushes === '' || $llojiSportit === '' || $kapaciteti <= 0 || $lokacioni === '') {
                $error = 'Ju lutem plotësoni të gjitha fushat e formularit.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO facilities (emri_fushes, lloji_sportit, kapaciteti, lokacioni)
                     VALUES (:emri, :lloji, :kap, :lok)'
                );
                $stmt->execute([
                    ':emri' => $emriFushes,
                    ':lloji' => $llojiSportit,
                    ':kap' => $kapaciteti,
                    ':lok' => $lokacioni,
                ]);
                $notice = 'Fusha "' . $emriFushes . '" u shtua me sukses.';
            }
        } elseif ($action === 'delete_facility') {
            $facilityId = (int)($_POST['facility_id'] ?? 0);
            if ($facilityId > 0) {
                $stmt = $pdo->prepare('DELETE FROM facilities WHERE id = :id');
                $stmt->execute([':id' => $facilityId]);
                $notice = 'Fusha u fshi me sukses.';
            }
        } elseif ($action === 'add_trainer') {
            $emriTrajnerit = trim((string)($_POST['emri_trajnerit'] ?? ''));
            $sportiTrajnerit = trim((string)($_POST['sporti_trajnerit'] ?? ''));
            $eksperienca = trim((string)($_POST['eksperienca'] ?? ''));
            $cmimiOra = (float)($_POST['cmimi_ora'] ?? 0);

            if ($emriTrajnerit === '' || $sportiTrajnerit === '') {
                $error = 'Ju lutem shkruani emrin dhe sportin e trajnerit.';
            } elseif ($cmimiOra < 0) {
                $error = 'Çmimi për orë nuk mund të jetë negativ.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO trainers (emri_mbiemri, sporti, eksperienca, cmimi_ora, aktiv)
                     VALUES (:emri, :sporti, :eksp, :cmimi, 1)'
                );
                $stmt->execute([
                    ':emri' => $emriTrajnerit,
                    ':sporti' => $sportiTrajnerit,
                    ':eksp' => $eksperienca,
                    ':cmimi' => $cmimiOra,
                ]);
                $notice = 'Trajneri "' . $emriTrajnerit . '" u shtua me sukses.';
            }
        } elseif ($action === 'toggle_trainer') {
            $trainerId = (int)($_POST['trainer_id'] ?? 0);
            $aktiv = (int)($_POST['aktiv'] ?? 1) === 1 ? 1 : 0;
            if ($trainerId > 0) {
                $stmt = $pdo->prepare('UPDATE trainers SET aktiv = :aktiv WHERE id = :id');
                $stmt->execute([
                    ':aktiv' => $aktiv,
                    ':id' => $trainerId,
                ]);
                $notice = $aktiv === 1 ? 'Trajneri u aktivizua.' : 'Trajneri u çaktivizua.';
            }
        } elseif ($action === 'delete_trainer') {
            $trainerId = (int)($_POST['trainer_id'] ?? 0);
            if ($trainerId > 0) {
                $stmt = $pdo->prepare('DELETE FROM trainers WHERE id = :id');
                $stmt->execute([':id' => $trainerId]);
                $notice = 'Trajneri u fshi me sukses.';
            }
        } elseif ($action === 'toggle_reservation') {
            $resId = (int)($_POST['reservation_id'] ?? 0);
            $newStatus = trim((string)($_POST['new_status'] ?? 'Konfirmuar'));
            if ($resId > 0 && in_array($newStatus, ['Konfirmuar', 'Anuluar'], true)) {
                $stmt = $pdo->prepare('UPDATE reservations SET statusi = :statusi WHERE id = :id');
                $stmt->execute([
                    ':statusi' => $newStatus,
                    ':id' => $resId,
                ]);
                $notice = 'Statusi i rezervimit u përditësua në "' . $newStatus . '".';
            }
        } elseif ($action === 'delete_reservation') {
            $resId = (int)($_POST['reservation_id'] ?? 0);
            if ($resId > 0) {
                $stmt = $pdo->prepare('DELETE FROM reservations WHERE id = :id LIMIT 1');
                $stmt->execute([':id' => $resId]);
                $notice = 'Rezervimi u fshi plotësisht.';
            }
        }
    } catch (Throwable $e) {
        $error = 'Gabim gjatë veprimit: ' . $e->getMessage();
    }
}

$facilities = $pdo
    ->query('SELECT id, emri_fushes, lloji_sportit, kapaciteti, lokacioni FROM facilities ORDER BY id ASC')
    ->fetchAll(PDO::FETCH_ASSOC);

$trainers = $pdo
    ->query('SELECT id, emri_mbiemri, sporti, eksperienca, cmimi_ora, aktiv FROM trainers ORDER BY id ASC')
    ->fetchAll(PDO::FETCH_ASSOC);

$resColsStmt = $pdo->query('DESCRIBE reservations');
$resCols = $resColsStmt
    ? array_map(static fn($r) => (string)($r['Field'] ?? ''), $resColsStmt->fetchAll(PDO::FETCH_ASSOC))
    : [];

$resNameCols = [];
foreach (['emri_klientit', 'emri_perdorusit', 'emri_mbiemri', 'klienti', 'emri'] as $cand) {
    foreach ($resCols as $col) {
        if (strcasecmp($col, $cand) === 0) {
            $resNameCols[] = $col;
        }
    }
}

$hasUserIdCol = false;
foreach ($resCols as $col) {
    if (strcasecmp($col, 'user_id') === 0) {
        $hasUserIdCol = true;
        break;
    }
}

$userJoinSql = '';
$userNameExpr = '';
if ($hasUserIdCol) {
    try {
        $uColsStmt = $pdo->query('DESCRIBE users');
        $uCols = $uColsStmt
            ? array_map(static fn($r) => (string)($r['Field'] ?? ''), $uColsStmt->fetchAll(PDO::FETCH_ASSOC))
            : [];
        $uCandidates = [];
        foreach (['emri_mbiemri', 'emri_perdorusit', 'emri', 'full_name', 'name', 'username', 'email'] as $cand) {
            foreach ($uCols as $col) {
                if (strcasecmp($col, $cand) === 0) {
                    $uCandidates[] = "NULLIF(TRIM(u.`{$col}`), '')";
                }
            }
        }
        if (!empty($uCandidates)) {
            $userJoinSql = ' LEFT JOIN users u ON u.id = r.user_id ';
            $userNameExpr = ', COALESCE(' . implode(', ', $uCandidates) . ') AS emri_nga_user';
        }
    } catch (Throwable $e) {
        $userJoinSql = '';
        $userNameExpr = '';
    }
}

$extraSelectCols = '';
if (!empty($resNameCols)) {
    $extraSelectCols = ', ' . implode(', ', array_map(static fn($c) => "r.`{$c}`", $resNameCols));
}

$reservations = $pdo
    ->query(
        "SELECT r.id, r.data_rezervimit, r.ora_rezervimit, r.statusi,
                f.emri_fushes, t.emri_mbiemri AS emri_trajnerit
                {$extraSelectCols}
                {$userNameExpr}
         FROM reservations r
         INNER JOIN facilities f ON f.id = r.fusha_id
         LEFT JOIN trainers t ON t.id = r.trainer_id
         {$userJoinSql}
         ORDER BY r.data_rezervimit DESC, r.ora_rezervimit DESC, r.id DESC"
    )
    ->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paneli Admin — Qendra Sportive</title>
    <style>
        body {
            background: #0a2216 !important;
            color: #ffffff;
            font-family: system-ui, -apple-system, sans-serif;
            margin: 0;
        }
        .container {
            max-width: 1180px;
            margin: 26px auto 60px;
            padding: 0 18px;
        }
        .card {
            background: #123524;
            border: 1px solid #235c40;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 14px 32px rgba(3, 12, 7, 0.45);
        }
        h2 {
            margin: 0 0 16px;
            font-size: 1.3rem;
            color: #ffffff;
        }
        .grid-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
            gap: 14px;
            align-items: end;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.86rem;
            color: #86efac;
            font-weight: 600;
        }
        input {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            border-radius: 9px;
            border: 1px solid #327d58;
            background: #081b12;
            color: #ffffff;
        }
        input:focus {
            outline: 2px solid rgba(132, 204, 22, 0.35);
            border-color: #84cc16;
        }
        .btn-add {
            padding: 11px 16px;
            border: 1px solid #a3e635;
            border-radius: 9px;
            background: #84cc16;
            color: #07170e;
            font-weight: 800;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .btn-add:hover {
            background: #65a30d;
            color: #ffffff;
        }
        .btn-del {
            padding: 6px 11px;
            border: 1px solid #f87171;
            border-radius: 7px;
            background: rgba(239, 68, 68, 0.25);
            color: #ffffff;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .btn-del:hover {
            background: #dc2626;
            color: #ffffff;
        }
        .btn-confirm {
            padding: 6px 11px;
            border: 1px solid #a3e635;
            border-radius: 7px;
            background: #84cc16;
            color: #07170e;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .btn-confirm:hover {
            background: #65a30d;
            color: #ffffff;
        }
        .btn-muted {
            padding: 6px 11px;
            border: 1px solid #86efac;
            border-radius: 7px;
            background: rgba(134, 239, 172, 0.16);
            color: #ffffff;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .btn-muted:hover {
            background: rgba(134, 239, 172, 0.28);
        }
        .alert-ok {
            padding: 11px 14px;
            border-radius: 10px;
            background: rgba(134, 239, 172, 0.18);
            border: 1px solid #86efac;
            color: #ffffff;
            margin-bottom: 18px;
            font-weight: 600;
        }
        .alert-err {
            padding: 11px 14px;
            border-radius: 10px;
            background: rgba(220, 38, 38, 0.22);
            border: 1px solid #f87171;
            color: #ffffff;
            margin-bottom: 18px;
            font-weight: 600;
        }
        .table-responsive { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        th, td {
            padding: 11px 10px;
            text-align: left;
            border-bottom: 1px solid #235c40;
        }
        th {
            color: #86efac;
            font-size: 0.8rem;
            text-transform: uppercase;
            background: rgba(134, 239, 172, 0.14);
        }
        .empty-msg {
            text-align: center;
            color: #86efac;
            padding: 18px;
        }
        .actions-cell {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navbar.php'; ?>

    <main class="container">
        <?php if ($notice !== ''): ?>
            <div class="alert-ok"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="card">
            <h2>Shto Fushë të Re</h2>
            <form method="POST" action="admin.php" class="grid-form">
                <input type="hidden" name="admin_action" value="add_facility">
                <div>
                    <label for="emri_fushes">Emri i Fushës</label>
                    <input type="text" id="emri_fushes" name="emri_fushes" placeholder="Shkruaj këtu" required>
                </div>
                <div>
                    <label for="lloji_sportit">Lloji i Sportit</label>
                    <input type="text" id="lloji_sportit" name="lloji_sportit" placeholder="p.sh. Futboll / GYM" required>
                </div>
                <div>
                    <label for="kapaciteti">Kapaciteti</label>
                    <input type="number" id="kapaciteti" name="kapaciteti" min="1" placeholder="14" required>
                </div>
                <div>
                    <label for="lokacioni">Lokacioni</label>
                    <input type="text" id="lokacioni" name="lokacioni" placeholder="Salla 1 / Brendshme" required>
                </div>
                <div>
                    <button type="submit" class="btn-add">Shto Fushën</button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Fushat Ekzistuese</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Emri</th>
                            <th>Sporti</th>
                            <th>Kapaciteti</th>
                            <th>Lokacioni</th>
                            <th>Veprim</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($facilities)): ?>
                            <tr>
                                <td colspan="6" class="empty-msg">Nuk ka fusha të regjistruara.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($facilities as $fac): ?>
                                <tr>
                                    <td><?= (int)$fac['id'] ?></td>
                                    <td><?= htmlspecialchars((string)$fac['emri_fushes'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)$fac['lloji_sportit'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int)$fac['kapaciteti'] ?></td>
                                    <td><?= htmlspecialchars((string)$fac['lokacioni'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('Ta fshij këtë fushë?');">
                                            <input type="hidden" name="admin_action" value="delete_facility">
                                            <input type="hidden" name="facility_id" value="<?= (int)$fac['id'] ?>">
                                            <button type="submit" class="btn-del">Fshij</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2>Shto Trajner të Ri (GYM &amp; Sporte)</h2>
            <form method="POST" action="admin.php" class="grid-form">
                <input type="hidden" name="admin_action" value="add_trainer">
                <div>
                    <label for="emri_trajnerit">Emri dhe Mbiemri</label>
                    <input type="text" id="emri_trajnerit" name="emri_trajnerit" placeholder="Shkruaj këtu" required>
                </div>
                <div>
                    <label for="sporti_trajnerit">Sporti / Specializimi</label>
                    <input type="text" id="sporti_trajnerit" name="sporti_trajnerit" placeholder="p.sh. GYM, Futboll, Tenis" required>
                </div>
                <div>
                    <label for="eksperienca">Eksperienca</label>
                    <input type="text" id="eksperienca" name="eksperienca" placeholder="p.sh. 5 vite">
                </div>
                <div>
                    <label for="cmimi_ora">Çmimi / Orë (€)</label>
                    <input type="number" id="cmimi_ora" name="cmimi_ora" min="0" step="0.50" placeholder="10.00">
                </div>
                <div>
                    <button type="submit" class="btn-add">Shto Trajnerin</button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Trajnerët e Regjistruar</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Trajneri</th>
                            <th>Sporti</th>
                            <th>Eksperienca</th>
                            <th>Çmimi/Orë</th>
                            <th>Statusi</th>
                            <th>Veprime</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($trainers)): ?>
                            <tr>
                                <td colspan="7" class="empty-msg">Nuk ka trajnerë të regjistruar.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($trainers as $tr): ?>
                                <?php $isActive = (int)$tr['aktiv'] === 1; ?>
                                <tr>
                                    <td><?= (int)$tr['id'] ?></td>
                                    <td><?= htmlspecialchars((string)$tr['emri_mbiemri'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)$tr['sporti'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)$tr['eksperienca'] !== '' ? (string)$tr['eksperienca'] : '—', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format((float)$tr['cmimi_ora'], 2) ?> €</td>
                                    <td><?= $isActive ? 'Aktiv' : 'Joaktiv' ?></td>
                                    <td class="actions-cell">
                                        <form method="POST" action="admin.php" style="display:inline;">
                                            <input type="hidden" name="admin_action" value="toggle_trainer">
                                            <input type="hidden" name="trainer_id" value="<?= (int)$tr['id'] ?>">
                                            <input type="hidden" name="aktiv" value="<?= $isActive ? 0 : 1 ?>">
                                            <button type="submit" class="btn-muted"><?= $isActive ? 'Çaktivizo' : 'Aktivizo' ?></button>
                                        </form>
                                        <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('Ta fshij këtë trajner?');">
                                            <input type="hidden" name="admin_action" value="delete_trainer">
                                            <input type="hidden" name="trainer_id" value="<?= (int)$tr['id'] ?>">
                                            <button type="submit" class="btn-del">Fshij</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2>Menaxhimi i Rezervimeve</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Përdoruesi</th>
                            <th>Fusha</th>
                            <th>Trajneri</th>
                            <th>Data</th>
                            <th>Ora</th>
                            <th>Statusi</th>
                            <th>Veprimet</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reservations)): ?>
                            <tr>
                                <td colspan="7" class="empty-msg">Nuk ka rezervime për t'u shfaqur.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reservations as $res): ?>
                                <?php
                                $emriPerdoruesit = '';
                                foreach ($resNameCols as $c) {
                                    $val = trim((string)($res[$c] ?? ''));
                                    if ($val !== '') {
                                        $emriPerdoruesit = $val;
                                        break;
                                    }
                                }
                                if ($emriPerdoruesit === '' && !empty($res['emri_nga_user'])) {
                                    $emriPerdoruesit = trim((string)$res['emri_nga_user']);
                                }
                                if ($emriPerdoruesit === '') {
                                    $emriPerdoruesit = '—';
                                }
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($emriPerdoruesit, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars((string)$res['emri_fushes'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)($res['emri_trajnerit'] ?? '') !== '' ? (string)$res['emri_trajnerit'] : 'Pa trajner', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)$res['data_rezervimit'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(substr((string)$res['ora_rezervimit'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)$res['statusi'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="actions-cell">
                                        <form method="POST" action="admin.php" style="display:inline;">
                                            <input type="hidden" name="admin_action" value="toggle_reservation">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$res['id'] ?>">
                                            <?php if (strtolower((string)$res['statusi']) !== 'konfirmuar'): ?>
                                                <input type="hidden" name="new_status" value="Konfirmuar">
                                                <button type="submit" class="btn-confirm">Konfirmo</button>
                                            <?php endif; ?>
                                        </form>

                                        <?php if (strtolower((string)$res['statusi']) !== 'anuluar'): ?>
                                            <form method="POST" action="admin.php" style="display:inline;">
                                                <input type="hidden" name="admin_action" value="toggle_reservation">
                                                <input type="hidden" name="reservation_id" value="<?= (int)$res['id'] ?>">
                                                <input type="hidden" name="new_status" value="Anuluar">
                                                <button type="submit" class="btn-muted">Anulo</button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('Ta fshij plotësisht këtë rezervim?');">
                                            <input type="hidden" name="admin_action" value="delete_reservation">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$res['id'] ?>">
                                            <button type="submit" class="btn-del">Fshij</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
