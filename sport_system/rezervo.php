<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

$selectedFacilityId = isset($_GET['fusha_id']) ? (int)$_GET['fusha_id'] : 0;
$selectedTrainerId  = isset($_GET['trainer_id']) ? (int)$_GET['trainer_id'] : 0;

$facStmt = $pdo->query("SELECT * FROM facilities ORDER BY id ASC");
$facilities = $facStmt ? $facStmt->fetchAll(PDO::FETCH_ASSOC) : [];

$trainers = [];
$trNameCol = 'emri_mbiemri';
$trSportCol = 'lloji_sportit';
$trPriceCol = null;

try {
    $trColsStmt = $pdo->query("DESCRIBE trainers");
    $trCols = $trColsStmt ? array_map(static fn($r) => (string)($r['Field'] ?? ''), $trColsStmt->fetchAll(PDO::FETCH_ASSOC)) : [];

    foreach (['emri_mbiemri', 'emri', 'emri_trajnerit', 'full_name', 'name'] as $cand) {
        foreach ($trCols as $col) {
            if (strcasecmp($col, $cand) === 0) { $trNameCol = $col; break 2; }
        }
    }
    foreach (['lloji_sportit', 'sporti', 'sport', 'specializimi'] as $cand) {
        foreach ($trCols as $col) {
            if (strcasecmp($col, $cand) === 0) { $trSportCol = $col; break 2; }
        }
    }
    foreach (['cmimi_ore', 'cmimi', 'tarifa', 'price'] as $cand) {
        foreach ($trCols as $col) {
            if (strcasecmp($col, $cand) === 0) { $trPriceCol = $col; break 2; }
        }
    }

    $trStmt = $pdo->query("SELECT * FROM trainers ORDER BY id ASC");
    $trainers = $trStmt ? $trStmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $trainers = [];
}

if ($selectedFacilityId <= 0 && $selectedTrainerId > 0 && !empty($trainers)) {
    foreach ($trainers as $tr) {
        if ((int)($tr['id'] ?? 0) === $selectedTrainerId) {
            $trSportVal = strtolower(trim((string)($tr[$trSportCol] ?? '')));
            if ($trSportVal !== '') {
                foreach ($facilities as $f) {
                    if (strtolower(trim((string)($f['lloji_sportit'] ?? ''))) === $trSportVal) {
                        $selectedFacilityId = (int)$f['id'];
                        break;
                    }
                }
            }
            break;
        }
    }
}

if ($selectedFacilityId <= 0 && !empty($facilities)) {
    $selectedFacilityId = (int)$facilities[0]['id'];
}

$activeFacility = null;
foreach ($facilities as $f) {
    if ((int)$f['id'] === $selectedFacilityId) {
        $activeFacility = $f;
        break;
    }
}
if ($activeFacility === null && !empty($facilities)) {
    $activeFacility = $facilities[0];
}

$activeTrainer = null;
foreach ($trainers as $tr) {
    if ((int)($tr['id'] ?? 0) === $selectedTrainerId) {
        $activeTrainer = $tr;
        break;
    }
}

$defaultName = trim((string)($_SESSION['emri_mbiemri'] ?? $_SESSION['emri'] ?? $_SESSION['username'] ?? ''));
if ($defaultName === '' && !empty($_SESSION['user_id'])) {
    try {
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $uStmt->execute([':id' => (int)$_SESSION['user_id']]);
        $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
        if ($uRow) {
            foreach (['emri_mbiemri', 'emri_perdorusit', 'emri', 'full_name', 'name', 'username', 'email'] as $uCol) {
                if (!empty($uRow[$uCol])) {
                    $defaultName = trim((string)$uRow[$uCol]);
                    break;
                }
            }
        }
    } catch (Throwable $e) {
        // Injoro nëse tabela users ka strukturë tjetër
    }
}

$defaultDate = date('Y-m-d');
$workStartHour = 8;
$workEndHour   = 22;

$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientName = trim((string)($_POST['emri_klientit'] ?? $_POST['emri_perdorusit'] ?? $_POST['emri_mbiemri'] ?? $_POST['emri'] ?? ''));
    if ($clientName === '' && $defaultName !== '') {
        $clientName = $defaultName;
    }
    $fushaId    = (int)($_POST['fusha_id'] ?? $selectedFacilityId);
    $trainerId  = !empty($_POST['trainer_id']) ? (int)$_POST['trainer_id'] : null;
    $dataRez    = trim((string)($_POST['data_rezervimit'] ?? $_POST['data'] ?? $defaultDate));
    $oraRez     = trim((string)($_POST['ora_rezervimit'] ?? $_POST['ora'] ?? ''));

    if ($clientName === '') {
        $errorMsg = 'Ju lutem shkruani emrin dhe mbiemrin.';
    } elseif ($fushaId <= 0) {
        $errorMsg = 'Ju lutem zgjidhni një fushë sportive.';
    } elseif ($dataRez === '') {
        $errorMsg = 'Ju lutem zgjidhni datën e rezervimit.';
    } elseif ($oraRez === '') {
        $errorMsg = 'Ju lutem zgjidhni orën e rezervimit.';
    } else {
        try {
            $resColsStmt = $pdo->query("DESCRIBE reservations");
            $resCols = $resColsStmt
                ? array_map(static fn($r) => (string)($r['Field'] ?? ''), $resColsStmt->fetchAll(PDO::FETCH_ASSOC))
                : [];

            $resColsLower = array_map('strtolower', $resCols);

            // Kod determinist bazuar në kombinimin e plotë të rezervimit:
            // Nëse të gjitha këto janë të njëjta -> i njëjti kod (nuk bëhet duplikat).
            // Nëse ndryshon fusha, trajneri, data ose ora -> gjenerohet kod i ri (ruhet versioni i ri).
            $signature = implode('|', [
                mb_strtolower($clientName, 'UTF-8'),
                (string)$fushaId,
                (string)($trainerId ?? 0),
                $dataRez,
                substr($oraRez, 0, 5),
            ]);
            $bookingCode = 'REZ-' . strtoupper(substr(hash('sha256', $signature), 0, 10));

            $codeCol = null;
            foreach (['kodi', 'kodi_rezervimit', 'code', 'reservation_code'] as $candCode) {
                $idx = array_search($candCode, $resColsLower, true);
                if ($idx !== false) {
                    $codeCol = $resCols[$idx];
                    break;
                }
            }

            // Kontrollojmë nëse ekziston tashmë i njëjti rezervim (përmes kodit ose fushave kryesore)
            $alreadyExists = false;
            if ($codeCol !== null) {
                $chkStmt = $pdo->prepare("SELECT id FROM reservations WHERE `{$codeCol}` = :code LIMIT 1");
                $chkStmt->execute([':code' => $bookingCode]);
                $alreadyExists = (bool)$chkStmt->fetchColumn();
            } else {
                $fushaCol = null;
                foreach (['fusha_id', 'facility_id', 'id_fushes'] as $c) {
                    $i = array_search($c, $resColsLower, true);
                    if ($i !== false) { $fushaCol = $resCols[$i]; break; }
                }
                $dataCol = null;
                foreach (['data_rezervimit', 'data', 'date'] as $c) {
                    $i = array_search($c, $resColsLower, true);
                    if ($i !== false) { $dataCol = $resCols[$i]; break; }
                }
                $oraCol = null;
                foreach (['ora_rezervimit', 'ora', 'time'] as $c) {
                    $i = array_search($c, $resColsLower, true);
                    if ($i !== false) { $oraCol = $resCols[$i]; break; }
                }
                $nameCol = null;
                foreach (['emri_klientit', 'emri_perdorusit', 'emri_mbiemri', 'klienti', 'emri'] as $c) {
                    $i = array_search($c, $resColsLower, true);
                    if ($i !== false) { $nameCol = $resCols[$i]; break; }
                }

                if ($fushaCol && $dataCol && $oraCol) {
                    $sql = "SELECT id FROM reservations WHERE `{$fushaCol}` = ? AND `{$dataCol}` = ? AND LEFT(`{$oraCol}`, 5) = ?";
                    $params = [$fushaId, $dataRez, substr($oraRez, 0, 5)];
                    if ($nameCol) {
                        $sql .= " AND LOWER(TRIM(`{$nameCol}`)) = LOWER(TRIM(?))";
                        $params[] = $clientName;
                    }
                    $sql .= " LIMIT 1";
                    $chkStmt = $pdo->prepare($sql);
                    $chkStmt->execute($params);
                    $alreadyExists = (bool)$chkStmt->fetchColumn();
                }
            }

            if ($alreadyExists) {
                $successMsg = 'Ky rezervim është tashmë i regjistruar (nuk u krijua duplikat).';
            } else {
                $insertMap = [];
                foreach ($resCols as $col) {
                    $lc = strtolower($col);
                    if (in_array($lc, ['emri_klientit', 'emri_perdorusit', 'emri_mbiemri', 'klienti', 'emri'], true)) {
                        $insertMap[$col] = $clientName;
                    } elseif (in_array($lc, ['fusha_id', 'facility_id', 'id_fushes'], true)) {
                        $insertMap[$col] = $fushaId;
                    } elseif (in_array($lc, ['trainer_id', 'trajneri_id', 'id_trajnerit'], true) && $trainerId !== null) {
                        $insertMap[$col] = $trainerId;
                    } elseif (in_array($lc, ['data_rezervimit', 'data', 'date'], true)) {
                        $insertMap[$col] = $dataRez;
                    } elseif (in_array($lc, ['ora_rezervimit', 'ora', 'time'], true) && $oraRez !== '') {
                        $insertMap[$col] = $oraRez;
                    } elseif (in_array($lc, ['kodi', 'kodi_rezervimit', 'code', 'reservation_code'], true)) {
                        $insertMap[$col] = $bookingCode;
                    } elseif ($lc === 'statusi' || $lc === 'status') {
                        $insertMap[$col] = 'Në pritje';
                    } elseif ($lc === 'user_id' && !empty($_SESSION['user_id'])) {
                        $insertMap[$col] = (int)$_SESSION['user_id'];
                    }
                }

                if (!empty($insertMap)) {
                    $colsSql = implode(', ', array_map(static fn($c) => "`{$c}`", array_keys($insertMap)));
                    $valsSql = implode(', ', array_fill(0, count($insertMap), '?'));
                    $insStmt = $pdo->prepare("INSERT INTO reservations ({$colsSql}) VALUES ({$valsSql})");
                    $insStmt->execute(array_values($insertMap));
                    $successMsg = 'Rezervimi u regjistrua me sukses!';
                } else {
                    $errorMsg = 'Struktura e tabelës reservations nuk u njoh.';
                }
            }
        } catch (Throwable $e) {
            $errorMsg = 'Gabim gjatë ruajtjes së rezervimit: ' . $e->getMessage();
        }
    }
}

// Lexojmë oraret e zëna për të dhënë pamje realiste si në faqe terminesh
$bookedMap = [];
try {
    $bkStmt = $pdo->query("SELECT fusha_id, data_rezervimit, ora_rezervimit, statusi FROM reservations");
    if ($bkStmt) {
        foreach ($bkStmt->fetchAll(PDO::FETCH_ASSOC) as $bk) {
            $st = strtolower(trim((string)($bk['statusi'] ?? '')));
            if (str_contains($st, 'anul') || str_contains($st, 'cancel')) {
                continue;
            }
            $fid = (int)($bk['fusha_id'] ?? 0);
            $dt  = trim((string)($bk['data_rezervimit'] ?? ''));
            $tm  = substr(trim((string)($bk['ora_rezervimit'] ?? '')), 0, 5);
            if ($fid > 0 && $dt !== '' && $tm !== '') {
                $bookedMap[$fid][$dt][] = $tm;
            }
        }
    }
} catch (Throwable $e) {
    $bookedMap = [];
}

$trainersJson = array_map(static function ($tr) use ($trNameCol, $trSportCol, $trPriceCol) {
    $priceVal = ($trPriceCol !== null && isset($tr[$trPriceCol]) && is_numeric($tr[$trPriceCol]))
        ? number_format((float)$tr[$trPriceCol], 2) . ' €/orë'
        : '';
    return [
        'id'    => (int)($tr['id'] ?? 0),
        'name'  => (string)($tr[$trNameCol] ?? 'Trajner'),
        'sport' => (string)($tr[$trSportCol] ?? ''),
        'price' => $priceVal,
    ];
}, $trainers);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rezervo Terminin — Qendra Sportive</title>
    <?php require_once __DIR__ . '/style.php'; ?>
    <style>
        a { text-decoration: none !important; }
        .back-link-wrap { margin-bottom: 18px; }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            background-color: #ffffff;
            border: 1px solid #dfd8ca;
            color: #292524;
            font-size: 0.88rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(41, 37, 36, 0.04);
            transition: all 0.15s ease;
        }
        .btn-back:hover { background-color: #ebe5d8; color: #1c1917; }
        .booking-grid {
            display: grid;
            grid-template-columns: 1.35fr 0.9fr;
            gap: 22px;
            align-items: start;
        }
        @media (max-width: 900px) { .booking-grid { grid-template-columns: 1fr; } }
        .section-card {
            background-color: #ffffff;
            border: 1px solid #e5dfd3;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 4px 14px rgba(41, 37, 36, 0.05);
        }
        .card-title { margin: 0 0 18px; font-size: 1.35rem; font-weight: 800; color: #1c1917; }
        .form-group { margin-bottom: 18px; }
        .form-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 8px;
        }
        .form-label {
            margin: 0;
            font-size: 0.9rem;
            font-weight: 700;
            color: #292524;
        }
        .selected-slot-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #e6f2ed;
            color: #175641;
            font-size: 0.8rem;
            font-weight: 700;
        }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #d5cec0;
            background-color: #ffffff;
            color: #1c1917;
            font-size: 0.94rem;
        }
        .form-control:focus { outline: 2px solid rgba(31, 111, 84, 0.22); border-color: #1f6f54; }
        .form-hint { margin-top: 7px; font-size: 0.82rem; color: #686058; }

        .modern-time-box {
            border: 1px solid #e5dfd3;
            background: #fcfbf8;
            border-radius: 12px;
            padding: 15px;
        }
        .time-legend {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 0.78rem;
            color: #686058;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ece6da;
        }
        .legend-dot {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            margin-right: 5px;
        }
        .legend-dot.free { background: #ffffff; border: 1.5px solid #1f6f54; }
        .legend-dot.selected { background: #1f6f54; }
        .legend-dot.booked { background: #e5dfd3; }

        .time-period-block {
            margin-bottom: 13px;
        }
        .time-period-block:last-child {
            margin-bottom: 0;
        }
        .time-period-label {
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #686058;
            margin-bottom: 8px;
        }
        .time-slots-modern {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(76px, 1fr));
            gap: 8px;
        }
        .time-chip {
            padding: 9px 8px;
            border-radius: 10px;
            border: 1px solid #d8d0c2;
            background: #ffffff;
            color: #1c1917;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
            transition: all 0.14s ease;
            box-shadow: 0 1px 2px rgba(41, 37, 36, 0.04);
        }
        .time-chip:hover:not(:disabled) {
            border-color: #1f6f54;
            background: #eef7f3;
            color: #175641;
            transform: translateY(-1px);
        }
        .time-chip.active {
            background: #1f6f54;
            border-color: #1f6f54;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(31, 111, 84, 0.24);
        }
        .time-chip:disabled,
        .time-chip.booked {
            background: #f3efe6;
            border-color: #e5dfd3;
            color: #a8a29e;
            text-decoration: line-through;
            cursor: not-allowed;
            box-shadow: none;
        }
        .sr-time-select {
            display: none;
        }

        .coupon-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e5dfd3;
        }
        .coupon-badge {
            padding: 4px 10px;
            border-radius: 999px;
            background-color: #e6f2ed;
            border: 1px solid #bfe0d3;
            color: #1f6f54;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .coupon-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px dashed #e5dfd3;
            font-size: 0.92rem;
        }
        .coupon-row:last-child { border-bottom: none; }
        .coupon-label { color: #686058; font-weight: 600; }
        .coupon-val { color: #1c1917; font-weight: 700; text-align: right; }
        .status-pending { color: #b45309; font-weight: 800; }
        .alert-success {
            background-color: #e6f2ed;
            border: 1px solid #bfe0d3;
            color: #175641;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-weight: 700;
        }
        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navbar.php'; ?>

    <main class="page-wrap">
        <div class="back-link-wrap">
            <a href="index.php" class="btn-back">&larr; Kthehu te Fushat</a>
        </div>

        <?php if ($successMsg !== ''): ?>
            <div class="alert-success"><?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($errorMsg !== ''): ?>
            <div class="alert-error"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="booking-grid">
            <section class="section-card">
                <h1 class="card-title">Rezervo Terminin</h1>

                <form method="POST" action="" id="bookingForm">
                    <div class="form-group">
                        <label for="emri_klientit" class="form-label">Emri dhe Mbiemri</label>
                        <input
                            type="text"
                            id="emri_klientit"
                            name="emri_klientit"
                            class="form-control"
                            placeholder="Shkruaj këtu"
                            value="<?= htmlspecialchars($defaultName, ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="fusha_id" class="form-label">Fusha Sportive / Hapësira</label>
                        <select id="fusha_id" name="fusha_id" class="form-control">
                            <?php foreach ($facilities as $fac): ?>
                                <?php $fid = (int)$fac['id']; ?>
                                <option
                                    value="<?= $fid ?>"
                                    data-sport="<?= htmlspecialchars((string)($fac['lloji_sportit'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    data-cap="<?= (int)($fac['kapaciteti'] ?? 0) ?>"
                                    data-loc="<?= htmlspecialchars((string)($fac['lokacioni'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    <?= ($activeFacility && (int)$activeFacility['id'] === $fid) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars((string)$fac['emri_fushes'], ENT_QUOTES, 'UTF-8') ?>
                                    (<?= htmlspecialchars((string)$fac['lloji_sportit'], ENT_QUOTES, 'UTF-8') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($activeFacility): ?>
                            <div class="form-hint" id="facilityHint">
                                <?= htmlspecialchars((string)$activeFacility['lloji_sportit'], ENT_QUOTES, 'UTF-8') ?>
                                &bull; Kapaciteti: <?= (int)$activeFacility['kapaciteti'] ?> persona
                                &bull; Lokacioni: <?= htmlspecialchars((string)$activeFacility['lokacioni'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="trainer_id" class="form-label">Trajneri</label>
                        <select id="trainer_id" name="trainer_id" class="form-control">
                            <option value="">-- Pa trajner --</option>
                        </select>
                        <div class="form-hint" id="trainerHint">Shfaqen vetëm trajnerët e sportit të zgjedhur.</div>
                    </div>

                    <div class="form-group">
                        <label for="data_rezervimit" class="form-label">Data e Rezervimit</label>
                        <input
                            type="date"
                            id="data_rezervimit"
                            name="data_rezervimit"
                            class="form-control"
                            value="<?= htmlspecialchars($defaultDate, ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <div class="form-label-row">
                            <label class="form-label">Zgjidh Terminin (<?= sprintf('%02d:00', $workStartHour) ?> – <?= sprintf('%02d:00', $workEndHour) ?>)</label>
                            <span class="selected-slot-pill" id="activeSlotBadge">Termini: —</span>
                        </div>
                        <select id="ora_rezervimit" name="ora_rezervimit" class="sr-time-select" required>
                            <option value="">-- Zgjidh orën --</option>
                        </select>
                        <div id="timeSlotsContainer" class="modern-time-box"></div>
                        <div class="form-hint" id="timeHint">Klikoni mbi një orë të lirë për ta përzgjedhur terminin.</div>
                    </div>

                    <button type="submit" class="btn-primary">Konfirmo Rezervimin</button>
                </form>
            </section>

            <aside class="section-card">
                <div class="coupon-header">
                    <h2 class="card-title" style="margin:0;">Kuponi i Rezervimit</h2>
                    <span class="coupon-badge">Përmbledhje</span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Përdoruesi</span>
                    <span class="coupon-val" id="couponUser"><?= $defaultName !== '' ? htmlspecialchars($defaultName, ENT_QUOTES, 'UTF-8') : '&mdash;' ?></span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Fusha</span>
                    <span class="coupon-val" id="couponFacility"><?= $activeFacility ? htmlspecialchars((string)$activeFacility['emri_fushes'], ENT_QUOTES, 'UTF-8') : '&mdash;' ?></span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Trajneri</span>
                    <span class="coupon-val" id="couponTrainer">Pa trajner</span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Detaje</span>
                    <span class="coupon-val" id="couponDetails">
                        <?php if ($activeFacility): ?>
                            <?= htmlspecialchars((string)$activeFacility['lloji_sportit'], ENT_QUOTES, 'UTF-8') ?>
                            &bull; Kap: <?= (int)$activeFacility['kapaciteti'] ?>
                            &bull; <?= htmlspecialchars((string)$activeFacility['lokacioni'], ENT_QUOTES, 'UTF-8') ?>
                        <?php else: ?>
                            &mdash;
                        <?php endif; ?>
                    </span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Data</span>
                    <span class="coupon-val" id="couponDate"><?= htmlspecialchars($defaultDate, ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Ora</span>
                    <span class="coupon-val" id="couponTime">&mdash;</span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Statusi</span>
                    <span class="status-pending">Në pritje</span>
                </div>
            </aside>
        </div>
    </main>

    <script>
        (function () {
            const ALL_TRAINERS = <?= json_encode($trainersJson, JSON_UNESCAPED_UNICODE) ?>;
            const BOOKED_MAP = <?= json_encode($bookedMap, JSON_UNESCAPED_UNICODE) ?>;
            const INITIAL_TRAINER_ID = <?= (int)$selectedTrainerId ?>;
            const WORK_START = <?= (int)$workStartHour ?>;
            const WORK_END = <?= (int)$workEndHour ?>;

            const nameInput = document.getElementById('emri_klientit');
            const facSelect = document.getElementById('fusha_id');
            const trSelect = document.getElementById('trainer_id');
            const trHint = document.getElementById('trainerHint');
            const dateInput = document.getElementById('data_rezervimit');
            const timeSelect = document.getElementById('ora_rezervimit');
            const timeBoxEl = document.getElementById('timeSlotsContainer');
            const timeHintEl = document.getElementById('timeHint');
            const activeSlotBadge = document.getElementById('activeSlotBadge');

            const cUser = document.getElementById('couponUser');
            const cFac = document.getElementById('couponFacility');
            const cTr = document.getElementById('couponTrainer');
            const cDet = document.getElementById('couponDetails');
            const cDate = document.getElementById('couponDate');
            const cTime = document.getElementById('couponTime');
            const fHint = document.getElementById('facilityHint');

            function normalizeSport(val) {
                return String(val || '').toLowerCase().trim();
            }

            function populateTrainersForSport(sportName, preferredTrainerId) {
                if (!trSelect) return;
                const targetSport = normalizeSport(sportName);
                const prevSelected = preferredTrainerId || Number(trSelect.value || 0);

                const matching = ALL_TRAINERS.filter((tr) => {
                    if (!targetSport) return true;
                    const trSport = normalizeSport(tr.sport);
                    return trSport === targetSport || trSport.includes(targetSport) || targetSport.includes(trSport);
                });

                trSelect.innerHTML = '<option value="">-- Pa trajner --</option>';
                matching.forEach((tr) => {
                    const opt = document.createElement('option');
                    opt.value = String(tr.id);
                    opt.setAttribute('data-trainer-name', tr.name);
                    let label = tr.name;
                    if (tr.sport) label += ' (' + tr.sport + ')';
                    if (tr.price) label += ' - ' + tr.price;
                    opt.textContent = label;
                    if (prevSelected && Number(tr.id) === Number(prevSelected)) {
                        opt.selected = true;
                    }
                    trSelect.appendChild(opt);
                });

                if (trHint) {
                    if (!sportName) {
                        trHint.textContent = 'Opsionale: mund të zgjidhni një trajner ose ta lini pa trajner.';
                    } else if (matching.length > 0) {
                        trHint.textContent = 'Po shfaqen ' + matching.length + ' trajnerë për sportin: ' + sportName + '.';
                    } else {
                        trHint.textContent = 'Nuk ka trajnerë të regjistruar për sportin: ' + sportName + '.';
                    }
                }
            }

            function getPeriodLabel(hour) {
                if (hour < 12) return 'Mëngjes';
                if (hour < 17) return 'Pasdite';
                return 'Mbrëmje';
            }

            function getBookedSlotsForCurrent() {
                const fid = facSelect ? String(facSelect.value || '') : '';
                const dt = dateInput ? String(dateInput.value || '') : '';
                if (!fid || !dt) return [];
                const byFac = BOOKED_MAP[fid];
                if (!byFac || !Array.isArray(byFac[dt])) return [];
                return byFac[dt];
            }

            function buildWorkdayHours(bookedList) {
                const items = [];
                for (let h = WORK_START; h <= WORK_END; h++) {
                    const label = String(h).padStart(2, '0') + ':00';
                    const isBooked = bookedList.some((b) => String(b).startsWith(label));
                    items.push({
                        hour: h,
                        label: label,
                        period: getPeriodLabel(h),
                        booked: isBooked
                    });
                }
                return items;
            }

            function formatReadableDate(isoDate) {
                if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) return isoDate || '—';
                const parts = isoDate.split('-');
                const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
                if (Number.isNaN(d.getTime())) return isoDate;
                return d.toLocaleDateString('sq-AL', {
                    weekday: 'short',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            }

            function updateSlotBadge() {
                const dtText = formatReadableDate(dateInput ? dateInput.value : '');
                const tmText = timeSelect && timeSelect.value ? timeSelect.value : '—';
                if (activeSlotBadge) {
                    activeSlotBadge.textContent = dtText + ' • ' + tmText;
                }
            }

            function refreshTimeOptions(keepCurrentIfValid) {
                if (!timeSelect || !timeBoxEl) return;
                const bookedList = getBookedSlotsForCurrent();
                const currentVal = keepCurrentIfValid ? timeSelect.value : '';
                const items = buildWorkdayHours(bookedList);

                const freeItems = items.filter((x) => !x.booked);
                const freeLabels = freeItems.map((x) => x.label);
                const chosen = freeLabels.includes(currentVal)
                    ? currentVal
                    : (freeLabels.length > 0 ? freeLabels[0] : '');

                timeSelect.innerHTML = '<option value="">-- Zgjidh orën --</option>';
                items.forEach((item) => {
                    if (!item.booked) {
                        const opt = document.createElement('option');
                        opt.value = item.label;
                        opt.textContent = item.label;
                        if (item.label === chosen) opt.selected = true;
                        timeSelect.appendChild(opt);
                    }
                });

                timeBoxEl.innerHTML = '';

                const legend = document.createElement('div');
                legend.className = 'time-legend';
                legend.innerHTML =
                    '<span><i class="legend-dot free"></i>E lirë</span>' +
                    '<span><i class="legend-dot selected"></i>E zgjedhur</span>' +
                    '<span><i class="legend-dot booked"></i>E zënë</span>';
                timeBoxEl.appendChild(legend);

                const grouped = {
                    'Mëngjes': [],
                    'Pasdite': [],
                    'Mbrëmje': []
                };
                items.forEach((item) => grouped[item.period].push(item));

                Object.keys(grouped).forEach((periodName) => {
                    const slots = grouped[periodName];
                    if (!slots.length) return;

                    const block = document.createElement('div');
                    block.className = 'time-period-block';

                    const pLabel = document.createElement('div');
                    pLabel.className = 'time-period-label';
                    pLabel.textContent = periodName;
                    block.appendChild(pLabel);

                    const grid = document.createElement('div');
                    grid.className = 'time-slots-modern';

                    slots.forEach((slotObj) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        const isActive = !slotObj.booked && slotObj.label === chosen;
                        btn.className =
                            'time-chip' +
                            (slotObj.booked ? ' booked' : '') +
                            (isActive ? ' active' : '');
                        btn.textContent = slotObj.label;
                        btn.disabled = slotObj.booked;
                        btn.title = slotObj.booked ? 'Termin i zënë' : ('Zgjidh orën ' + slotObj.label);

                        if (!slotObj.booked) {
                            btn.addEventListener('click', () => {
                                timeSelect.value = slotObj.label;
                                timeBoxEl.querySelectorAll('.time-chip').forEach((chip) => {
                                    chip.classList.toggle('active', !chip.disabled && chip.textContent === slotObj.label);
                                });
                                updateSlotBadge();
                                refreshCoupon(false);
                            });
                        }

                        grid.appendChild(btn);
                    });

                    block.appendChild(grid);
                    timeBoxEl.appendChild(block);
                });

                if (timeHintEl) {
                    timeHintEl.textContent =
                        'Orari i punës: ' +
                        String(WORK_START).padStart(2, '0') +
                        ':00 – ' +
                        String(WORK_END).padStart(2, '0') +
                        ':00 (' +
                        freeItems.length +
                        ' termine të lira).';
                }

                updateSlotBadge();
            }

            function refreshCoupon(isFacilityChange, preferredTrainerId) {
                if (nameInput && cUser) {
                    const v = nameInput.value.trim();
                    cUser.textContent = v !== '' ? v : '—';
                }

                let selectedSport = '';
                if (facSelect) {
                    const opt = facSelect.options[facSelect.selectedIndex];
                    if (opt) {
                        const fullText = opt.textContent.trim();
                        const cleanFacName = fullText.replace(/\s*\([^)]*\)\s*$/, '');
                        if (cFac) cFac.textContent = cleanFacName || fullText;

                        selectedSport = opt.getAttribute('data-sport') || '';
                        const cap = opt.getAttribute('data-cap') || '';
                        const loc = opt.getAttribute('data-loc') || '';
                        if (cDet) {
                            const parts = [];
                            if (selectedSport) parts.push(selectedSport);
                            if (cap) parts.push('Kap: ' + cap);
                            if (loc) parts.push(loc);
                            cDet.textContent = parts.length ? parts.join(' • ') : '—';
                        }
                        if (fHint) {
                            const hParts = [];
                            if (selectedSport) hParts.push(selectedSport);
                            if (cap) hParts.push('Kapaciteti: ' + cap + ' persona');
                            if (loc) hParts.push('Lokacioni: ' + loc);
                            fHint.textContent = hParts.join(' • ');
                        }
                    }
                }

                if (isFacilityChange) {
                    populateTrainersForSport(selectedSport, preferredTrainerId || 0);
                }

                if (trSelect && cTr) {
                    const tOpt = trSelect.options[trSelect.selectedIndex];
                    if (!tOpt || !tOpt.value) {
                        cTr.textContent = 'Pa trajner';
                    } else {
                        cTr.textContent = tOpt.getAttribute('data-trainer-name') || tOpt.textContent.trim();
                    }
                }

                if (dateInput && cDate) {
                    cDate.textContent = dateInput.value || '—';
                }

                if (timeSelect && cTime) {
                    cTime.textContent = timeSelect.value ? timeSelect.value : '—';
                }
            }

            if (nameInput) {
                nameInput.addEventListener('input', () => refreshCoupon(false));
            }

            if (facSelect) {
                facSelect.addEventListener('change', () => {
                    refreshCoupon(true, 0);
                    refreshTimeOptions(false);
                    refreshCoupon(false);
                });
            }

            if (trSelect) {
                trSelect.addEventListener('change', () => refreshCoupon(false));
            }

            if (dateInput) {
                dateInput.addEventListener('change', () => {
                    refreshTimeOptions(false);
                    refreshCoupon(false);
                });
            }

            refreshCoupon(true, INITIAL_TRAINER_ID);
            refreshTimeOptions(false);
            refreshCoupon(false);
        })();
    </script>
    <?php if (file_exists(__DIR__ . '/app.js')): ?>
        <script src="app.js"></script>
    <?php endif; ?>
</body>
</html>