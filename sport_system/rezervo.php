<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$userId = auth_user_id();
$isLoggedIn = auth_is_logged_in();

$currentUrl = basename((string)($_SERVER['PHP_SELF'] ?? 'rezervo.php'));
if (!empty($_SERVER['QUERY_STRING'])) {
    $currentUrl .= '?' . $_SERVER['QUERY_STRING'];
}
$safeRedirect = sanitize_redirect_target($currentUrl, 'rezervo.php');
$loginUrl     = 'login.php?redirect=' . urlencode($safeRedirect);
$registerUrl  = 'register.php?redirect=' . urlencode($safeRedirect);

$allowedDurations = [1, 1.5, 2, 3];
$pendingDraft = $isLoggedIn ? consume_pending_booking() : null;

$selectedFacilityId = isset($_GET['fusha_id']) ? (int)$_GET['fusha_id'] : (int)($pendingDraft['fusha_id'] ?? 0);
$selectedTrainerId  = isset($_GET['trainer_id']) ? (int)$_GET['trainer_id'] : (int)($pendingDraft['trainer_id'] ?? 0);
$selectedTime       = isset($_GET['ora']) ? substr(trim((string)$_GET['ora']), 0, 5) : (string)($pendingDraft['ora_rezervimit'] ?? '');
$selectedDuration   = isset($_GET['kohezgjatja']) ? (float)$_GET['kohezgjatja'] : (float)($pendingDraft['kohezgjatja'] ?? 1.0);
if (!in_array($selectedDuration, $allowedDurations, true)) {
    $selectedDuration = 1.0;
}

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

$defaultName = trim((string)($pendingDraft['emri_klientit'] ?? ''));
if ($defaultName === '') {
    $defaultName = $isLoggedIn ? auth_display_name() : '';
}
if ($defaultName === '' && $userId !== null) {
    try {
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $uStmt->execute([':id' => $userId]);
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
if (!empty($pendingDraft['data_rezervimit']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$pendingDraft['data_rezervimit'])) {
    $defaultDate = (string)$pendingDraft['data_rezervimit'];
}
$workStartHour = 8;
$workEndHour   = 22;

if (!function_exists('parseTimeToMinutes')) {
    function parseTimeToMinutes(string $hhmm): ?int
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})/', trim($hhmm), $m)) {
            return null;
        }
        $h = (int)$m[1];
        $min = (int)$m[2];
        if ($h < 0 || $h > 23 || $min < 0 || $min > 59) {
            return null;
        }
        return $h * 60 + $min;
    }
}

if (!function_exists('minutesToHhMm')) {
    function minutesToHhMm(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return sprintf('%02d:%02d', $h, $m);
    }
}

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
    $oraRez     = substr(trim((string)($_POST['ora_rezervimit'] ?? $_POST['ora'] ?? '')), 0, 5);
    $duration   = isset($_POST['kohezgjatja']) ? (float)$_POST['kohezgjatja'] : $selectedDuration;
    if (!in_array($duration, $allowedDurations, true)) {
        $duration = 1.0;
    }
    $selectedDuration = $duration;
    $selectedTime = $oraRez;

    if (!$isLoggedIn) {
        save_pending_booking([
            'fusha_id'        => $fushaId,
            'trainer_id'      => $trainerId ?? 0,
            'data_rezervimit' => $dataRez,
            'ora_rezervimit'  => $oraRez,
            'kohezgjatja'     => $duration,
            'emri_klientit'   => $clientName,
        ]);
        header('Location: ' . $loginUrl);
        exit;
    }

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Seanca e formularit ka skaduar. Rifreskoni faqen dhe provoni përsëri.';
    } else {
        $startMin = parseTimeToMinutes($oraRez);
        $endMin   = $startMin !== null ? ($startMin + (int)round($duration * 60)) : null;
        $closeMin = ($workEndHour + 1) * 60;

        if ($clientName === '') {
            $errorMsg = 'Ju lutem shkruani emrin dhe mbiemrin.';
        } elseif ($fushaId <= 0) {
            $errorMsg = 'Ju lutem zgjidhni një fushë sportive.';
        } elseif ($dataRez === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataRez)) {
            $errorMsg = 'Ju lutem zgjidhni një datë të vlefshme.';
        } elseif ($startMin === null || $endMin === null) {
            $errorMsg = 'Ju lutem zgjidhni një orë të vlefshme.';
        } elseif ($startMin < $workStartHour * 60 || $endMin > $closeMin) {
            $errorMsg = 'Intervali i zgjedhur del jashtë orarit të punës (08:00 – 23:00).';
        } else {
            $inTx = false;
            try {
                $resColsStmt = $pdo->query("DESCRIBE reservations");
                $resCols = $resColsStmt
                    ? array_map(static fn($r) => (string)($r['Field'] ?? ''), $resColsStmt->fetchAll(PDO::FETCH_ASSOC))
                    : [];
                $resColsLower = array_map('strtolower', $resCols);

                $findCol = static function (array $candidates) use ($resCols, $resColsLower): ?string {
                    foreach ($candidates as $cand) {
                        $idx = array_search(strtolower($cand), $resColsLower, true);
                        if ($idx !== false) {
                            return $resCols[$idx];
                        }
                    }
                    return null;
                };

                $fushaCol  = $findCol(['fusha_id', 'facility_id', 'id_fushes']);
                $dataCol   = $findCol(['data_rezervimit', 'data', 'date']);
                $oraCol    = $findCol(['ora_rezervimit', 'ora_fillimit', 'ora', 'time']);
                $endCol    = $findCol(['ora_mbarimit', 'end_time']);
                $durCol    = $findCol(['kohezgjatja', 'ore', 'duration_hours']);
                $statusCol = $findCol(['statusi', 'status']);
                $codeCol   = $findCol(['kodi', 'kodi_rezervimit', 'code', 'reservation_code']);

                $oraFillSql = minutesToHhMm($startMin) . ':00';
                $oraMbarSql = minutesToHhMm($endMin) . ':00';

                $pdo->beginTransaction();
                $inTx = true;

                $hasOverlap = false;
                if ($fushaCol && $dataCol && $oraCol) {
                    if ($endCol) {
                        $sql = "SELECT id FROM reservations
                                WHERE `{$fushaCol}` = :fid
                                  AND `{$dataCol}` = :dt
                                  AND `{$oraCol}` < :end_t
                                  AND COALESCE(`{$endCol}`, ADDTIME(`{$oraCol}`, '01:00:00')) > :start_t";
                        if ($statusCol) {
                            $sql .= " AND LOWER(COALESCE(`{$statusCol}`, '')) NOT LIKE '%anul%'
                                      AND LOWER(COALESCE(`{$statusCol}`, '')) NOT LIKE '%cancel%'";
                        }
                        $sql .= " FOR UPDATE";
                        $ovStmt = $pdo->prepare($sql);
                        $ovStmt->execute([
                            ':fid'     => $fushaId,
                            ':dt'      => $dataRez,
                            ':end_t'   => $oraMbarSql,
                            ':start_t' => $oraFillSql,
                        ]);
                        $hasOverlap = (bool)$ovStmt->fetchColumn();
                    } else {
                        $sql = "SELECT `{$oraCol}` AS t_start" . ($durCol ? ", `{$durCol}` AS dur" : "") . "
                                FROM reservations
                                WHERE `{$fushaCol}` = :fid AND `{$dataCol}` = :dt";
                        if ($statusCol) {
                            $sql .= " AND LOWER(COALESCE(`{$statusCol}`, '')) NOT LIKE '%anul%'
                                      AND LOWER(COALESCE(`{$statusCol}`, '')) NOT LIKE '%cancel%'";
                        }
                        $sql .= " FOR UPDATE";
                        $ovStmt = $pdo->prepare($sql);
                        $ovStmt->execute([':fid' => $fushaId, ':dt' => $dataRez]);
                        foreach ($ovStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                            $exStart = parseTimeToMinutes((string)($r['t_start'] ?? ''));
                            if ($exStart === null) continue;
                            $exDur = isset($r['dur']) && is_numeric($r['dur']) ? (float)$r['dur'] : 1.0;
                            $exEnd = $exStart + (int)round($exDur * 60);
                            if ($exStart < $endMin && $exEnd > $startMin) {
                                $hasOverlap = true;
                                break;
                            }
                        }
                    }
                }

                if ($hasOverlap) {
                    $pdo->rollBack();
                    $inTx = false;
                    $errorMsg = 'Ky interval (' . minutesToHhMm($startMin) . ' – ' . minutesToHhMm($endMin) . ') bie ndesh me një rezervim ekzistues.';
                } else {
                    $signature = implode('|', [
                        mb_strtolower($clientName, 'UTF-8'),
                        (string)$fushaId,
                        (string)($trainerId ?? 0),
                        $dataRez,
                        minutesToHhMm($startMin),
                        (string)$duration,
                    ]);
                    $bookingCode = 'REZ-' . strtoupper(substr(hash('sha256', $signature), 0, 10));

                    $alreadyExists = false;
                    if ($codeCol !== null) {
                        $chkStmt = $pdo->prepare("SELECT id FROM reservations WHERE `{$codeCol}` = :code LIMIT 1 FOR UPDATE");
                        $chkStmt->execute([':code' => $bookingCode]);
                        $alreadyExists = (bool)$chkStmt->fetchColumn();
                    }

                    if ($alreadyExists) {
                        $pdo->commit();
                        $inTx = false;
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
                            } elseif (in_array($lc, ['ora_rezervimit', 'ora_fillimit', 'ora', 'time'], true)) {
                                $insertMap[$col] = $oraFillSql;
                            } elseif (in_array($lc, ['ora_mbarimit', 'end_time'], true)) {
                                $insertMap[$col] = $oraMbarSql;
                            } elseif (in_array($lc, ['kohezgjatja', 'ore', 'duration_hours'], true)) {
                                $insertMap[$col] = $duration;
                            } elseif (in_array($lc, ['kodi', 'kodi_rezervimit', 'code', 'reservation_code'], true)) {
                                $insertMap[$col] = $bookingCode;
                            } elseif ($lc === 'statusi' || $lc === 'status') {
                                $insertMap[$col] = 'Në pritje';
                            } elseif ($lc === 'user_id' && $userId !== null) {
                                $insertMap[$col] = $userId;
                            }
                        }

                        if (!empty($insertMap)) {
                            $colsSql = implode(', ', array_map(static fn($c) => "`{$c}`", array_keys($insertMap)));
                            $valsSql = implode(', ', array_fill(0, count($insertMap), '?'));
                            $insStmt = $pdo->prepare("INSERT INTO reservations ({$colsSql}) VALUES ({$valsSql})");
                            $insStmt->execute(array_values($insertMap));
                            $pdo->commit();
                            $inTx = false;
                            $successMsg = 'Rezervimi u regjistrua (' . minutesToHhMm($startMin) . ' – ' . minutesToHhMm($endMin) . ', ' . $duration . 'h)!';
                        } else {
                            $pdo->rollBack();
                            $inTx = false;
                            $errorMsg = 'Struktura e tabelës reservations nuk u njoh.';
                        }
                    }
                }
            } catch (Throwable $e) {
                if ($inTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Reservation error: ' . $e->getMessage());
                $errorMsg = 'Gabim gjatë ruajtjes së rezervimit. Provoni përsëri.';
            }
        }
    }
}

$bookedIntervalsMap = [];
try {
    $resColsStmt = $pdo->query("DESCRIBE reservations");
    $resCols = $resColsStmt ? array_map(static fn($r) => (string)($r['Field'] ?? ''), $resColsStmt->fetchAll(PDO::FETCH_ASSOC)) : [];
    $resColsLower = array_map('strtolower', $resCols);

    $fCol = in_array('fusha_id', $resColsLower, true) ? $resCols[array_search('fusha_id', $resColsLower, true)] : (in_array('facility_id', $resColsLower, true) ? $resCols[array_search('facility_id', $resColsLower, true)] : null);
    $dCol = in_array('data_rezervimit', $resColsLower, true) ? $resCols[array_search('data_rezervimit', $resColsLower, true)] : (in_array('data', $resColsLower, true) ? $resCols[array_search('data', $resColsLower, true)] : null);
    $tCol = in_array('ora_rezervimit', $resColsLower, true) ? $resCols[array_search('ora_rezervimit', $resColsLower, true)] : (in_array('ora_fillimit', $resColsLower, true) ? $resCols[array_search('ora_fillimit', $resColsLower, true)] : (in_array('ora', $resColsLower, true) ? $resCols[array_search('ora', $resColsLower, true)] : null));
    $eCol = in_array('ora_mbarimit', $resColsLower, true) ? $resCols[array_search('ora_mbarimit', $resColsLower, true)] : null;
    $durCol = in_array('kohezgjatja', $resColsLower, true) ? $resCols[array_search('kohezgjatja', $resColsLower, true)] : null;
    $stCol = in_array('statusi', $resColsLower, true) ? $resCols[array_search('statusi', $resColsLower, true)] : (in_array('status', $resColsLower, true) ? $resCols[array_search('status', $resColsLower, true)] : null);

    if ($fCol && $dCol && $tCol) {
        $selectCols = "`{$fCol}` AS fid, `{$dCol}` AS dt, `{$tCol}` AS tm";
        if ($eCol) $selectCols .= ", `{$eCol}` AS end_tm";
        if ($durCol) $selectCols .= ", `{$durCol}` AS dur";
        if ($stCol) $selectCols .= ", `{$stCol}` AS st";

        $bkStmt = $pdo->query("SELECT {$selectCols} FROM reservations");
        if ($bkStmt) {
            foreach ($bkStmt->fetchAll(PDO::FETCH_ASSOC) as $bk) {
                $st = strtolower(trim((string)($bk['st'] ?? '')));
                if (str_contains($st, 'anul') || str_contains($st, 'cancel')) {
                    continue;
                }
                $fid = (int)($bk['fid'] ?? 0);
                $dt  = trim((string)($bk['dt'] ?? ''));
                $sMin = parseTimeToMinutes((string)($bk['tm'] ?? ''));
                if ($fid <= 0 || $dt === '' || $sMin === null) continue;

                $eMin = isset($bk['end_tm']) ? parseTimeToMinutes((string)$bk['end_tm']) : null;
                if ($eMin === null || $eMin <= $sMin) {
                    $dur = (isset($bk['dur']) && is_numeric($bk['dur'])) ? (float)$bk['dur'] : 1.0;
                    $eMin = $sMin + (int)round($dur * 60);
                }

                $durHours = round(($eMin - $sMin) / 60, 1);
                $bookedIntervalsMap[$fid][$dt][] = [
                    'startMin' => $sMin,
                    'endMin'   => $eMin,
                    'label'    => minutesToHhMm($sMin) . '–' . minutesToHhMm($eMin),
                    'duration' => $durHours,
                ];
            }
        }
    }
} catch (Throwable $e) {
    $bookedIntervalsMap = [];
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
            background-color: #123524;
            border: 1px solid #86efac;
            color: #ffffff;
            font-size: 0.88rem;
            font-weight: 700;
        }
        .btn-back:hover { background-color: #84cc16; border-color: #a3e635; color: #07170e; }

        .auth-banner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            background: rgba(220, 38, 38, 0.2);
            border: 1px solid #f87171;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 18px;
            color: #ffffff;
            font-weight: 700;
        }
        .auth-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        .btn-login-cta {
            display: inline-flex;
            align-items: center;
            padding: 9px 16px;
            border-radius: 10px;
            background: #84cc16;
            border: 1px solid #bef264;
            color: #07170e;
            font-weight: 800;
            font-size: 0.9rem;
        }
        .btn-login-cta:hover { background: #a3e635; }
        .btn-register-cta {
            display: inline-flex;
            align-items: center;
            padding: 9px 16px;
            border-radius: 10px;
            background: #123524;
            border: 1px solid #86efac;
            color: #ffffff;
            font-weight: 800;
            font-size: 0.9rem;
        }
        .btn-register-cta:hover {
            background: #84cc16;
            border-color: #bef264;
            color: #07170e;
        }

        .booking-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 0.85fr);
            gap: 22px;
            align-items: start;
        }
        @media (max-width: 900px) { .booking-grid { grid-template-columns: 1fr; } }

        .section-card {
            background-color: #123524;
            border: 1px solid #235c40;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 6px 18px rgba(3, 12, 7, 0.45);
        }
        .card-title { margin: 0 0 18px; font-size: 1.35rem; font-weight: 800; color: #ffffff; }
        .form-group { margin-bottom: 18px; }
        .form-label { display: block; margin-bottom: 8px; font-size: 0.9rem; font-weight: 700; color: #ffffff; }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #327d58;
            background-color: #081b12;
            color: #ffffff;
            font-size: 0.94rem;
        }
        .form-control:focus { outline: 2px solid rgba(132, 204, 22, 0.35); border-color: #84cc16; }
        .form-hint { margin-top: 7px; font-size: 0.82rem; color: #86efac; }

        .duration-pills-lg {
            display: grid;
            grid-template-columns: repeat(4, minmax(72px, 1fr));
            gap: 8px;
        }
        .dur-chip {
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid #327d58;
            background: #0a2216;
            color: #ffffff;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
        }
        .dur-chip.active {
            background: #84cc16;
            border-color: #bef264;
            color: #07170e;
            font-weight: 800;
        }

        .gantt-shell {
            background: linear-gradient(180deg, #092116 0%, #06160f 100%);
            border: 1px solid #255d42;
            border-radius: 16px;
            padding: 16px;
            box-shadow: inset 0 1px 0 rgba(190, 242, 100, 0.08);
        }
        .gantt-kpis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 12px;
        }
        .gantt-kpi {
            background: #0d271a;
            border: 1px solid #215239;
            border-radius: 10px;
            padding: 8px 10px;
        }
        .gantt-kpi-lbl { font-size: 0.7rem; text-transform: uppercase; color: #86efac; font-weight: 700; }
        .gantt-kpi-val { font-size: 0.96rem; color: #ffffff; font-weight: 800; margin-top: 2px; }

        .gantt-ruler {
            display: flex;
            justify-content: space-between;
            font-size: 0.74rem;
            color: #86efac;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .gantt-lane {
            position: relative;
            height: 58px;
            border-radius: 12px;
            background:
                repeating-linear-gradient(
                    to right,
                    rgba(134, 239, 172, 0.14) 0 1px,
                    transparent 1px calc(100% / 15)
                ),
                #0b2418;
            border: 1px solid #296346;
            overflow: hidden;
            cursor: crosshair;
        }
        .gantt-hover-block {
            position: absolute;
            top: 6px; bottom: 6px;
            border-radius: 8px;
            background: rgba(163, 230, 53, 0.22);
            border: 1px dashed #bef264;
            pointer-events: none;
            z-index: 2;
            display: none;
        }
        .gantt-booked-block {
            position: absolute;
            top: 6px; bottom: 6px;
            border-radius: 8px;
            background: repeating-linear-gradient(
                -45deg,
                rgba(239, 68, 68, 0.36),
                rgba(239, 68, 68, 0.36) 7px,
                rgba(127, 29, 29, 0.62) 7px,
                rgba(127, 29, 29, 0.62) 14px
            );
            border: 1px solid #f87171;
            color: #fee2e2;
            font-size: 0.73rem;
            font-weight: 800;
            display: flex; align-items: center; justify-content: center;
            pointer-events: none;
            z-index: 3;
        }
        .gantt-selection-block {
            position: absolute;
            top: 5px; bottom: 5px;
            border-radius: 8px;
            background: linear-gradient(135deg, #a3e635 0%, #84cc16 100%);
            border: 2px solid #f7fee7;
            color: #07170e;
            font-size: 0.78rem;
            font-weight: 900;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 6px 20px rgba(132, 204, 22, 0.35);
            pointer-events: none;
            z-index: 4;
        }

        .gantt-groups {
            margin-top: 14px;
            display: grid;
            gap: 10px;
        }
        .gantt-group-label {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #86efac;
            margin-bottom: 5px;
        }
        .gantt-group-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(62px, 1fr));
            gap: 6px;
        }
        .gantt-step-btn {
            padding: 7px 4px;
            border-radius: 8px;
            border: 1px solid #22543b;
            background: #0d281b;
            color: #d1fae5;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .gantt-step-btn:hover:not(:disabled) {
            border-color: #a3e635;
            color: #ecfccb;
        }
        .gantt-step-btn.is-active {
            background: #84cc16;
            color: #07170e;
            border-color: #f7fee7;
            font-weight: 900;
        }
        .gantt-step-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .sr-time-select { display: none; }

        .coupon-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #235c40;
        }
        .coupon-badge {
            padding: 4px 10px;
            border-radius: 999px;
            background-color: rgba(134, 239, 172, 0.16);
            border: 1px solid #86efac;
            color: #86efac;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .coupon-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px dashed #235c40;
            font-size: 0.92rem;
        }
        .coupon-row:last-child { border-bottom: none; }
        .coupon-label { color: #86efac; font-weight: 600; }
        .coupon-val { color: #ffffff; font-weight: 700; text-align: right; }
        .status-pending { color: #86efac; font-weight: 800; }
        .alert-success {
            background-color: rgba(132, 204, 22, 0.18);
            border: 1px solid #a3e635;
            color: #ffffff;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-weight: 700;
        }
        .alert-error {
            background-color: rgba(220, 38, 38, 0.22);
            border: 1px solid #f87171;
            color: #ffffff;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-weight: 700;
        }
        .btn-submit-disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navbar.php'; ?>

    <main class="page-wrap">
        <div class="back-link-wrap">
            <a href="index.php?tab=fushat#panelFushat" class="btn-back">&larr; Kthehu te Fushat</a>
        </div>

        <?php if (!$isLoggedIn): ?>
            <div class="auth-banner">
                <span>Nuk keni llogari ose nuk jeni të kyçur. Krijo llogari ose kyçu për të rezervuar një fushë sportive.</span>
                <div class="auth-actions">
                    <a href="<?= htmlspecialchars($registerUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-login-cta">Krijo llogari</a>
                    <a href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-register-cta">Kyçu tani</a>
                </div>
            </div>
        <?php endif; ?>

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
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label for="emri_klientit" class="form-label">Emri dhe Mbiemri</label>
                        <input
                            type="text"
                            id="emri_klientit"
                            name="emri_klientit"
                            class="form-control"
                            placeholder="Shkruaj këtu"
                            value="<?= htmlspecialchars($defaultName, ENT_QUOTES, 'UTF-8') ?>"
                            <?= !$isLoggedIn ? 'disabled' : 'required' ?>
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
                        <select id="trainer_id" name="trainer_id" class="form-control" <?= !$isLoggedIn ? 'disabled' : '' ?>>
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
                            <?= !$isLoggedIn ? 'disabled' : 'required' ?>
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label">Kohëzgjatja e Rezervimit</label>
                        <input type="hidden" id="kohezgjatja" name="kohezgjatja" value="<?= htmlspecialchars((string)$selectedDuration, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="duration-pills-lg" id="durationChips" role="group" aria-label="Kohëzgjatja">
                            <?php foreach ($allowedDurations as $dur): ?>
                                <button
                                    type="button"
                                    class="dur-chip <?= ($selectedDuration === (float)$dur) ? 'active' : '' ?>"
                                    data-hours="<?= $dur ?>"
                                ><?= $dur ?> orë</button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Shiriti i Termineve (08:00 – 23:00)</label>
                        <select id="ora_rezervimit" name="ora_rezervimit" class="sr-time-select" <?= !$isLoggedIn ? 'disabled' : 'required' ?>>
                            <option value="">-- Zgjidh orën --</option>
                        </select>
                        <div id="ganttContainer" class="gantt-shell"></div>
                        <div class="form-hint" id="timeHint">Klikoni ose lëvizni mbi pistë për të vendosur fillimin.</div>
                    </div>

                    <button
                        type="submit"
                        class="btn-primary <?= !$isLoggedIn ? 'btn-submit-disabled' : '' ?>"
                        <?= !$isLoggedIn ? 'disabled' : '' ?>
                    >Konfirmo Rezervimin</button>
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
                    <span class="coupon-label">Kohëzgjatja</span>
                    <span class="coupon-val" id="couponDuration"><?= htmlspecialchars((string)$selectedDuration, ENT_QUOTES, 'UTF-8') ?> orë</span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Ora</span>
                    <span class="coupon-val" id="couponTime">&mdash;</span>
                </div>

                <div class="coupon-row">
                    <span class="coupon-label">Statusi</span>
                    <span class="status-pending"><?= $isLoggedIn ? 'Në pritje' : 'Kërkohet llogari' ?></span>
                </div>
            </aside>
        </div>
    </main>

    <script>
        (function () {
            const IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;
            const ALL_TRAINERS = <?= json_encode($trainersJson, JSON_UNESCAPED_UNICODE) ?>;
            const BOOKED_INTERVALS = <?= json_encode($bookedIntervalsMap, JSON_UNESCAPED_UNICODE) ?>;
            const INITIAL_TRAINER_ID = <?= (int)$selectedTrainerId ?>;
            const INITIAL_TIME = <?= json_encode($selectedTime, JSON_UNESCAPED_UNICODE) ?>;
            const START_MIN = <?= (int)$workStartHour * 60 ?>;
            const END_MIN = <?= (int)($workEndHour + 1) * 60 ?>;
            const TOTAL_SPAN = END_MIN - START_MIN;

            const nameInput = document.getElementById('emri_klientit');
            const facSelect = document.getElementById('fusha_id');
            const trSelect = document.getElementById('trainer_id');
            const trHint = document.getElementById('trainerHint');
            const dateInput = document.getElementById('data_rezervimit');
            const durInput = document.getElementById('kohezgjatja');
            const durChips = Array.from(document.querySelectorAll('#durationChips .dur-chip'));
            const timeSelect = document.getElementById('ora_rezervimit');
            const ganttEl = document.getElementById('ganttContainer');
            const timeHintEl = document.getElementById('timeHint');

            const cUser = document.getElementById('couponUser');
            const cFac = document.getElementById('couponFacility');
            const cTr = document.getElementById('couponTrainer');
            const cDet = document.getElementById('couponDetails');
            const cDate = document.getElementById('couponDate');
            const cDur = document.getElementById('couponDuration');
            const cTime = document.getElementById('couponTime');
            const fHint = document.getElementById('facilityHint');

            let selectedHours = parseFloat(durInput ? durInput.value : '1') || 1;

            function toMinutes(hhmm) {
                const [h, m] = String(hhmm || '').split(':').map(Number);
                if (Number.isNaN(h)) return null;
                return h * 60 + (Number.isNaN(m) ? 0 : m);
            }

            function formatMinutes(totalMin) {
                const h = Math.floor(totalMin / 60);
                const m = totalMin % 60;
                return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
            }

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

            function getBookedIntervals() {
                const fid = facSelect ? String(facSelect.value || '') : '';
                const dt = dateInput ? String(dateInput.value || '') : '';
                if (!fid || !dt) return [];
                return (BOOKED_INTERVALS[fid] && BOOKED_INTERVALS[fid][dt]) ? BOOKED_INTERVALS[fid][dt] : [];
            }

            function canFit(startMin, hours, intervals) {
                const endMin = startMin + Math.round(hours * 60);
                if (endMin > END_MIN) return false;
                return !intervals.some((iv) => iv.startMin < endMin && iv.endMin > startMin);
            }

            function getRangeLabel() {
                if (!timeSelect || !timeSelect.value) return '—';
                const startMin = toMinutes(timeSelect.value);
                if (startMin === null) return timeSelect.value;
                return formatMinutes(startMin) + ' – ' + formatMinutes(startMin + Math.round(selectedHours * 60));
            }

            function renderGantt(keepCurrent, preferredTime) {
                const intervals = getBookedIntervals();
                let current = preferredTime || (keepCurrent ? timeSelect.value : '');
                const curMin = toMinutes(current);
                if (curMin === null || !canFit(curMin, selectedHours, intervals)) {
                    current = '';
                }

                timeSelect.innerHTML = '<option value="">-- Zgjidh orën --</option>';
                const steps = [];
                for (let m = START_MIN; m <= END_MIN - 30; m += 30) {
                    const lbl = formatMinutes(m);
                    const fits = canFit(m, selectedHours, intervals);
                    const opt = document.createElement('option');
                    opt.value = lbl;
                    opt.textContent = lbl;
                    opt.disabled = !fits;
                    if (current === lbl && fits) opt.selected = true;
                    timeSelect.appendChild(opt);
                    steps.push({ m, lbl, fits });
                }

                const selStart = timeSelect.value ? toMinutes(timeSelect.value) : null;
                const selEnd = selStart !== null ? selStart + Math.round(selectedHours * 60) : null;

                const bookedBlocksHtml = intervals.map((iv) => {
                    const leftPct = Math.max(0, ((iv.startMin - START_MIN) / TOTAL_SPAN) * 100);
                    const widthPct = Math.min(100 - leftPct, ((iv.endMin - iv.startMin) / TOTAL_SPAN) * 100);
                    return `<div class="gantt-booked-block" style="left:${leftPct}%;width:${widthPct}%">${iv.label}</div>`;
                }).join('');

                let selBlockHtml = '';
                if (selStart !== null && selEnd !== null) {
                    const leftPct = ((selStart - START_MIN) / TOTAL_SPAN) * 100;
                    const widthPct = ((selEnd - selStart) / TOTAL_SPAN) * 100;
                    selBlockHtml = `<div class="gantt-selection-block" style="left:${leftPct}%;width:${widthPct}%">${formatMinutes(selStart)} – ${formatMinutes(selEnd)}</div>`;
                }

                const rulerLabels = ['08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00', '22:00', '23:00'];
                const rulerHtml = rulerLabels.map((t) => `<span>${t}</span>`).join('');

                const groups = [
                    { title: 'Mëngjes (08:00 – 11:30)', items: steps.filter((s) => s.m < 12 * 60) },
                    { title: 'Pasdite (12:00 – 16:30)', items: steps.filter((s) => s.m >= 12 * 60 && s.m < 17 * 60) },
                    { title: 'Mbrëmje (17:00 – 22:30)', items: steps.filter((s) => s.m >= 17 * 60) },
                ];

                ganttEl.innerHTML = `
                    <div class="gantt-kpis">
                        <div class="gantt-kpi">
                            <div class="gantt-kpi-lbl">Fillimi</div>
                            <div class="gantt-kpi-val">${selStart !== null ? formatMinutes(selStart) : '—'}</div>
                        </div>
                        <div class="gantt-kpi">
                            <div class="gantt-kpi-lbl">Mbarimi</div>
                            <div class="gantt-kpi-val">${selEnd !== null ? formatMinutes(selEnd) : '—'}</div>
                        </div>
                        <div class="gantt-kpi">
                            <div class="gantt-kpi-lbl">Kohëzgjatja</div>
                            <div class="gantt-kpi-val">${selectedHours} orë</div>
                        </div>
                    </div>
                    <div class="gantt-ruler">${rulerHtml}</div>
                    <div class="gantt-lane">
                        ${bookedBlocksHtml}
                        ${selBlockHtml}
                    </div>
                    <div class="gantt-groups" id="ganttGroups"></div>
                `;

                const lane = ganttEl.querySelector('.gantt-lane');
                const hoverEl = document.createElement('div');
                hoverEl.className = 'gantt-hover-block';
                lane.appendChild(hoverEl);

                function snapMinutesFromClientX(clientX) {
                    const rect = lane.getBoundingClientRect();
                    const ratio = Math.max(0, Math.min(0.9999, (clientX - rect.left) / rect.width));
                    const rawMin = START_MIN + ratio * TOTAL_SPAN;
                    const snapped = Math.floor(rawMin / 30) * 30;
                    return Math.max(START_MIN, Math.min(END_MIN - 30, snapped));
                }

                lane.addEventListener('mousemove', function (e) {
                    if (!IS_LOGGED_IN) return;
                    const m = snapMinutesFromClientX(e.clientX);
                    if (!canFit(m, selectedHours, intervals)) {
                        hoverEl.style.display = 'none';
                        return;
                    }
                    const endM = m + Math.round(selectedHours * 60);
                    hoverEl.style.display = 'block';
                    hoverEl.style.left = (((m - START_MIN) / TOTAL_SPAN) * 100) + '%';
                    hoverEl.style.width = (((endM - m) / TOTAL_SPAN) * 100) + '%';
                });

                lane.addEventListener('mouseleave', function () {
                    hoverEl.style.display = 'none';
                });

                lane.addEventListener('click', function (e) {
                    if (!IS_LOGGED_IN) return;
                    const m = snapMinutesFromClientX(e.clientX);
                    if (!canFit(m, selectedHours, intervals)) return;
                    const lbl = formatMinutes(m);
                    timeSelect.value = lbl;
                    renderGantt(true, lbl);
                    syncCoupon();
                });

                const groupsWrap = document.getElementById('ganttGroups');
                groups.forEach((grp) => {
                    const box = document.createElement('div');
                    const lbl = document.createElement('div');
                    lbl.className = 'gantt-group-label';
                    lbl.textContent = grp.title;

                    const grid = document.createElement('div');
                    grid.className = 'gantt-group-grid';

                    grp.items.forEach((st) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'gantt-step-btn';
                        btn.textContent = st.lbl;
                        btn.disabled = !st.fits || !IS_LOGGED_IN;
                        if (selStart !== null && selEnd !== null && st.m >= selStart && st.m < selEnd) {
                            btn.classList.add('is-active');
                        }
                        btn.addEventListener('click', function () {
                            if (!IS_LOGGED_IN) return;
                            timeSelect.value = st.lbl;
                            renderGantt(true, st.lbl);
                            syncCoupon();
                        });
                        grid.appendChild(btn);
                    });

                    box.appendChild(lbl);
                    box.appendChild(grid);
                    groupsWrap.appendChild(box);
                });

                if (timeHintEl) {
                    if (!IS_LOGGED_IN) {
                        timeHintEl.textContent = 'Krijo llogari ose kyçu për të zgjedhur terminin dhe për të konfirmuar rezervimin.';
                    } else {
                        const count = steps.filter((s) => s.fits).length;
                        timeHintEl.textContent = count > 0
                            ? `${count} pika nisjeje të lira për ${selectedHours} orë. Rezervimet e kuqe tregojnë intervalin e saktë të zënë.`
                            : `Nuk ka intervale të lira për ${selectedHours} orë në këtë datë.`;
                    }
                }
            }

            function syncCoupon() {
                if (cUser) cUser.textContent = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : '—';
                if (facSelect) {
                    const opt = facSelect.options[facSelect.selectedIndex];
                    if (opt) {
                        const sport = opt.getAttribute('data-sport') || '';
                        const cap = opt.getAttribute('data-cap') || '0';
                        const loc = opt.getAttribute('data-loc') || '';
                        const cleanName = opt.textContent.replace(/\s*\([^)]*\)\s*$/, '').trim();
                        if (cFac) cFac.textContent = cleanName || '—';
                        if (cDet) cDet.textContent = [sport, cap ? 'Kap: ' + cap : '', loc].filter(Boolean).join(' • ') || '—';
                        if (fHint) fHint.textContent = [sport, cap ? 'Kapaciteti: ' + cap + ' persona' : '', loc ? 'Lokacioni: ' + loc : ''].filter(Boolean).join(' • ');
                    }
                }
                if (trSelect) {
                    const trOpt = trSelect.options[trSelect.selectedIndex];
                    if (cTr) cTr.textContent = (trSelect.value && trOpt) ? (trOpt.getAttribute('data-trainer-name') || trOpt.textContent) : 'Pa trajner';
                }
                if (cDate && dateInput) cDate.textContent = dateInput.value || '—';
                if (cDur) cDur.textContent = selectedHours + ' orë';
                if (cTime) cTime.textContent = getRangeLabel();
            }

            durChips.forEach((chip) => {
                chip.addEventListener('click', function () {
                    selectedHours = parseFloat(chip.getAttribute('data-hours') || '1') || 1;
                    if (durInput) durInput.value = String(selectedHours);
                    durChips.forEach((c) => c.classList.toggle('active', c === chip));
                    renderGantt(true, '');
                    syncCoupon();
                });
            });

            if (nameInput) nameInput.addEventListener('input', syncCoupon);
            if (trSelect) trSelect.addEventListener('change', syncCoupon);
            if (facSelect) {
                facSelect.addEventListener('change', function () {
                    const opt = facSelect.options[facSelect.selectedIndex];
                    populateTrainersForSport(opt ? (opt.getAttribute('data-sport') || '') : '', 0);
                    renderGantt(false, '');
                    syncCoupon();
                });
            }
            if (dateInput) {
                dateInput.addEventListener('change', function () {
                    renderGantt(true, '');
                    syncCoupon();
                });
            }

            const initialOpt = facSelect ? facSelect.options[facSelect.selectedIndex] : null;
            populateTrainersForSport(initialOpt ? (initialOpt.getAttribute('data-sport') || '') : '', INITIAL_TRAINER_ID);
            renderGantt(false, INITIAL_TIME);
            syncCoupon();
        })();
    </script>
</body>
</html>
