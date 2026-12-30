<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

$sportFilter = trim((string)($_GET['sport'] ?? ''));
$requestedTab = strtolower(trim((string)($_GET['tab'] ?? '')));
$activeTab = ($requestedTab === 'fushat' || $sportFilter !== '') ? 'fushat' : 'ballina';

$sportsStmt = $pdo->query(
    "SELECT DISTINCT lloji_sportit
     FROM facilities
     WHERE TRIM(lloji_sportit) <> ''
     ORDER BY lloji_sportit ASC"
);
$sports = $sportsStmt->fetchAll(PDO::FETCH_COLUMN);

if ($sportFilter !== '') {
    $stmt = $pdo->prepare(
        "SELECT id, emri_fushes, lloji_sportit, kapaciteti, lokacioni
         FROM facilities
         WHERE LOWER(lloji_sportit) = LOWER(:sport)
         ORDER BY id ASC"
    );
    $stmt->execute([':sport' => $sportFilter]);
} else {
    $stmt = $pdo->query(
        "SELECT id, emri_fushes, lloji_sportit, kapaciteti, lokacioni
         FROM facilities
         ORDER BY id ASC"
    );
}
$facilities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalFacilities = count($facilities);
$totalSports = count($sports);

/* Grupe për Zone Map sipas lokacionit */
$zones = [];
foreach ($facilities as $fac) {
    $loc = trim((string)($fac['lokacioni'] ?? ''));
    $zoneKey = $loc !== '' ? $loc : 'Zonë e Përgjithshme';
    if (!isset($zones[$zoneKey])) {
        $zones[$zoneKey] = [
            'label' => $zoneKey,
            'count' => 0,
            'sports' => [],
        ];
    }
    $zones[$zoneKey]['count']++;
    $sp = trim((string)($fac['lloji_sportit'] ?? ''));
    if ($sp !== '' && !in_array($sp, $zones[$zoneKey]['sports'], true)) {
        $zones[$zoneKey]['sports'][] = $sp;
    }
}

/* Oraret e ditës për Lightbox (08:00 - 22:00) */
$timelineSlots = [];
for ($h = 8; $h <= 22; $h++) {
    $timelineSlots[] = sprintf('%02d:00', $h);
}

$bookedByFacility = [];
$today = date('Y-m-d');

try {
    $checkTable = $pdo->query("SHOW TABLES LIKE 'reservations'");
    if ($checkTable && $checkTable->fetchColumn()) {
        $colsStmt = $pdo->query("SHOW COLUMNS FROM reservations");
        $cols = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_COLUMN) : [];

        $fCol = in_array('fusha_id', $cols, true) ? 'fusha_id' : (in_array('facility_id', $cols, true) ? 'facility_id' : null);
        $dCol = in_array('data', $cols, true) ? 'data' : (in_array('date', $cols, true) ? 'date' : null);
        $tCol = in_array('ora_fillimit', $cols, true) ? 'ora_fillimit' : (in_array('ora', $cols, true) ? 'ora' : (in_array('start_time', $cols, true) ? 'start_time' : null));

        if ($fCol && $dCol && $tCol) {
            $resStmt = $pdo->prepare(
                "SELECT {$fCol} AS fid, {$tCol} AS slot_time
                 FROM reservations
                 WHERE {$dCol} = :today"
            );
            $resStmt->execute([':today' => $today]);
            foreach ($resStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $fid = (int)$row['fid'];
                $slot = substr(trim((string)$row['slot_time']), 0, 5);
                if ($slot !== '') {
                    $bookedByFacility[$fid][$slot] = true;
                }
            }
        }
    }
} catch (Throwable $e) {
    // Vazhdon pa bllokuar faqen nëse struktura e rezervimeve ndryshon.
}

$imgDirFull = __DIR__ . DIRECTORY_SEPARATOR . 'img';
$imgFiles = [];
if (is_dir($imgDirFull)) {
    $scanned = @scandir($imgDirFull);
    if (is_array($scanned)) {
        foreach ($scanned as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $full = $imgDirFull . DIRECTORY_SEPARATOR . $file;
            if (is_file($full)) {
                $imgFiles[] = $file;
            }
        }
    }
}

function normalizeMatchText(string $text): string
{
    $t = strtolower(trim($text));
    $t = preg_replace('/[^a-z0-9]+/u', ' ', $t) ?? $t;
    return trim($t);
}

function findFacilityImage(string $facilityName, string $sport, array $imgFiles): ?string
{
    $exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $cleanName = trim($facilityName);

    if ($cleanName !== '') {
        foreach ($exts as $ext) {
            $candidate = 'img/' . $cleanName . '.' . $ext;
            if (file_exists(__DIR__ . '/' . str_replace('/', DIRECTORY_SEPARATOR, $candidate))) {
                return $candidate;
            }
        }

        $targetLower = strtolower($cleanName);
        foreach ($imgFiles as $file) {
            $baseNoExt = strtolower((string)pathinfo($file, PATHINFO_FILENAME));
            if ($baseNoExt === $targetLower) {
                return 'img/' . $file;
            }
        }
    }

    $candidates = [];
    $spLower = strtolower(trim($sport));
    if ($spLower !== '') {
        $candidates[] = $spLower;
        if (str_contains($spLower, 'gym') || str_contains($spLower, 'fitness')) {
            $candidates[] = 'gym';
            $candidates[] = 'fitness';
            $candidates[] = 'palester';
        }
        if (str_contains($spLower, 'ping')) {
            $candidates[] = 'ping pong';
            $candidates[] = 'pingpong';
            $candidates[] = 'table tennis';
        }
    }

    foreach ($imgFiles as $file) {
        $baseNoExt = strtolower((string)pathinfo($file, PATHINFO_FILENAME));
        $normFile = normalizeMatchText($baseNoExt);
        foreach ($candidates as $cand) {
            $normCand = normalizeMatchText($cand);
            if ($normCand !== '' && (str_contains($normFile, $normCand) || str_contains($normCand, $normFile))) {
                return 'img/' . $file;
            }
        }
    }

    return null;
}

function facilityBannerLabel(string $sport): string
{
    $s = strtolower(trim($sport));
    if (str_contains($s, 'volejboll')) return 'VOLEJBOLL';
    if (str_contains($s, 'arte') || str_contains($s, 'marcial')) return 'ARTE MARCIALE';
    if (str_contains($s, 'pilates')) return 'PILATES';
    if (str_contains($s, 'ping')) return 'PING PONG';
    if (str_contains($s, 'bilardo')) return 'BILARDO';
    if (str_contains($s, 'futboll') || str_contains($s, 'volta')) return 'FUTBOLL';
    if (str_contains($s, 'futsall')) return 'FUTSALL';
    if (str_contains($s, 'basketboll')) return 'BASKETBOLL';
    if (str_contains($s, 'padel')) return 'PADEL';
    if (str_contains($s, 'tenis')) return 'TENIS';
    if (str_contains($s, 'gym') || str_contains($s, 'fitness')) return 'GYM';
    return strtoupper($sport !== '' ? $sport : 'SPORT');
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ballina — Qendra Sportive</title>
    <?php require_once __DIR__ . '/style.php'; ?>
    <style>
        html {
            scroll-behavior: smooth;
        }
        .tab-panel {
            display: none;
            scroll-margin-top: 86px;
        }
        .tab-panel.active {
            display: block;
        }

        .hero-box {
            background: linear-gradient(135deg, #123524 0%, #0d291c 100%);
            border: 1px solid #235c40;
            border-radius: 18px;
            padding: 28px;
            margin-bottom: 18px;
            box-shadow: 0 12px 30px rgba(3, 12, 7, 0.45);
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 22px;
            align-items: center;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            background-color: rgba(134, 239, 172, 0.14);
            border: 1px solid rgba(134, 239, 172, 0.55);
            color: #86efac;
            font-size: 0.8rem;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .hero-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #84cc16;
        }
        .hero-title {
            margin: 0 0 10px;
            font-size: 1.9rem;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.2;
        }
        .hero-text {
            margin: 0;
            color: #86efac;
            font-size: 0.96rem;
            line-height: 1.55;
        }
        .hero-cta-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-top: 16px;
        }
        .hero-cta-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            background-color: rgba(132, 204, 22, 0.16);
            border: 1px solid #84cc16;
            color: #d9f99d;
            font-size: 0.86rem;
            font-weight: 800;
            text-decoration: none !important;
            transition: all 0.15s ease;
        }
        .hero-cta-link:hover {
            background-color: #84cc16;
            border-color: #a3e635;
            color: #07170e;
        }
        .hero-cta-note {
            font-size: 0.82rem;
            color: #86efac;
            font-weight: 600;
        }
        .hero-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .hero-stat {
            background-color: #0a2216;
            border: 1px solid #235c40;
            border-radius: 14px;
            padding: 16px;
        }
        .hero-stat-num {
            font-size: 1.45rem;
            font-weight: 800;
            color: #a3e635;
            line-height: 1.1;
        }
        .hero-stat-label {
            margin-top: 5px;
            font-size: 0.82rem;
            color: #86efac;
            font-weight: 600;
        }

        .ballina-highlights {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }
        .highlight-card {
            background-color: #0e2a1c;
            border: 1px solid #235c40;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 8px 22px rgba(3, 12, 7, 0.35);
        }
        .highlight-step {
            display: inline-block;
            font-size: 0.78rem;
            font-weight: 800;
            color: #07170e;
            background-color: #84cc16;
            border-radius: 8px;
            padding: 3px 9px;
            margin-bottom: 12px;
        }
        .highlight-title {
            margin: 0 0 6px;
            font-size: 1.05rem;
            font-weight: 800;
            color: #ffffff;
        }
        .highlight-desc {
            margin: 0;
            font-size: 0.88rem;
            color: #86efac;
            line-height: 1.5;
        }

        /* Zone Map */
        .zone-map-box {
            background-color: #0e2a1c;
            border: 1px solid #235c40;
            border-radius: 16px;
            padding: 18px 20px;
            margin-bottom: 22px;
            box-shadow: 0 8px 24px rgba(3, 12, 7, 0.35);
        }
        .zone-map-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }
        .zone-map-title {
            margin: 0;
            font-size: 1.08rem;
            font-weight: 800;
            color: #ffffff;
        }
        .zone-map-sub {
            font-size: 0.83rem;
            color: #86efac;
        }
        .zone-reset-btn {
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid #235c40;
            background-color: #123524;
            color: #86efac;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .zone-reset-btn:hover,
        .zone-reset-btn.active {
            background-color: #84cc16;
            border-color: #a3e635;
            color: #07170e;
        }
        .zone-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
            gap: 12px;
        }
        .zone-tile {
            text-align: left;
            padding: 14px 15px;
            border-radius: 13px;
            border: 1px solid #235c40;
            background: linear-gradient(160deg, #123524 0%, #0a2216 100%);
            color: #ffffff;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .zone-tile:hover {
            border-color: #86efac;
            transform: translateY(-2px);
        }
        .zone-tile.active {
            border-color: #a3e635;
            background: linear-gradient(160deg, rgba(132, 204, 22, 0.22) 0%, #0d291c 100%);
            box-shadow: 0 0 0 1px rgba(163, 230, 53, 0.45);
        }
        .zone-tile-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }
        .zone-tile-name {
            font-weight: 800;
            font-size: 0.94rem;
            color: #ffffff;
        }
        .zone-tile-count {
            padding: 2px 8px;
            border-radius: 999px;
            background-color: rgba(132, 204, 22, 0.18);
            border: 1px solid #84cc16;
            color: #a3e635;
            font-size: 0.74rem;
            font-weight: 800;
        }
        .zone-tile-sports {
            font-size: 0.78rem;
            color: #86efac;
            line-height: 1.35;
        }

        .section-heading-row {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .section-title {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 800;
            color: #ffffff;
        }
        .section-sub {
            margin: 4px 0 0;
            font-size: 0.9rem;
            color: #86efac;
        }

        .filter-bar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 22px; }
        .filter-pill {
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid #235c40;
            background-color: #123524;
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.16s ease;
        }
        .filter-pill:hover {
            background-color: rgba(134, 239, 172, 0.18);
            border-color: #86efac;
            color: #86efac;
        }
        .filter-pill.active {
            background-color: #84cc16;
            border-color: #a3e635;
            color: #07170e;
            font-weight: 800;
        }
        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(275px, 1fr));
            gap: 18px;
        }
        .facility-card {
            background-color: #123524;
            border: 1px solid #235c40;
            border-radius: 15px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 8px 22px rgba(3, 12, 7, 0.42);
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .facility-card:hover {
            transform: translateY(-3px);
            border-color: rgba(134, 239, 172, 0.55);
            box-shadow: 0 14px 30px rgba(3, 12, 7, 0.58);
        }
        .facility-thumb {
            height: 158px;
            background: linear-gradient(135deg, #081b12 0%, #1d4b34 100%);
            border-bottom: 1px solid #235c40;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }
        .facility-thumb[data-lightbox-src] {
            cursor: pointer;
        }
        .facility-thumb[data-lightbox-src]::after {
            content: "⤢  Shiko";
            position: absolute;
            right: 10px;
            bottom: 10px;
            padding: 5px 10px;
            border-radius: 999px;
            background: rgba(8, 27, 18, 0.72);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(134, 239, 172, 0.55);
            color: #f0fdf4;
            font-size: 0.74rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            opacity: 0;
            transform: translateY(5px);
            transition: opacity 0.2s ease, transform 0.2s ease;
            pointer-events: none;
        }
        .facility-thumb[data-lightbox-src]:hover::after {
            opacity: 1;
            transform: translateY(0);
        }
        .facility-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .facility-thumb[data-lightbox-src]:hover img {
            transform: scale(1.06);
        }
        .facility-thumb-code {
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #86efac;
            padding: 14px;
            text-align: center;
        }
        .facility-body {
            padding: 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 14px;
            flex: 1;
        }
        .facility-sport-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            background-color: rgba(134, 239, 172, 0.14);
            border: 1px solid rgba(134, 239, 172, 0.55);
            color: #86efac;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .facility-name { margin: 8px 0 6px; font-size: 1.12rem; font-weight: 700; color: #ffffff; }
        .facility-meta { font-size: 0.86rem; color: #86efac; }

        /* Mini Timeline (përdoret vetëm brenda Lightbox-it) */
        .mini-timeline-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.73rem;
            color: #86efac;
            margin-bottom: 7px;
            font-weight: 700;
        }
        .timeline-track {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 4px;
        }
        .timeline-slot {
            text-align: center;
            padding: 4px 2px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 700;
            border: 1px solid transparent;
            transition: all 0.14s ease;
        }
        .timeline-slot.free {
            background-color: rgba(132, 204, 22, 0.14);
            border-color: rgba(163, 230, 53, 0.45);
            color: #d9f99d;
        }
        .timeline-slot.free:hover {
            background-color: #84cc16;
            color: #07170e;
        }
        .timeline-slot.busy {
            background-color: rgba(239, 68, 68, 0.16);
            border-color: rgba(248, 113, 113, 0.35);
            color: #fca5a5;
            cursor: not-allowed;
        }

        .btn-reserve-card {
            display: block;
            text-align: center;
            padding: 10px 14px;
            border-radius: 10px;
            background-color: #84cc16;
            border: 1px solid #a3e635;
            color: #07170e;
            font-weight: 800;
            font-size: 0.9rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .btn-reserve-card:hover {
            background-color: #65a30d;
            border-color: #bef264;
            color: #ffffff;
        }
        .empty-box {
            background-color: #123524;
            border: 1px solid #235c40;
            border-radius: 14px;
            padding: 28px;
            text-align: center;
            color: #86efac;
        }

        /* Lightbox elegant */
        .photo-lightbox {
            position: fixed;
            inset: 0;
            z-index: 10000;
            background: rgba(3, 12, 7, 0.78);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 22px;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.22s ease, visibility 0.22s ease;
        }
        .photo-lightbox.open {
            opacity: 1;
            visibility: visible;
        }
        .photo-lightbox-dialog {
            position: relative;
            width: min(880px, 95vw);
            background-color: #0e2a1c;
            border: 1px solid rgba(134, 239, 172, 0.55);
            border-radius: 18px;
            padding: 16px;
            box-shadow: 0 28px 80px rgba(0, 0, 0, 0.72);
            transform: translateY(10px) scale(0.98);
            transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .photo-lightbox.open .photo-lightbox-dialog {
            transform: translateY(0) scale(1);
        }
        .photo-lightbox-close {
            position: absolute;
            top: 26px;
            right: 26px;
            width: 38px;
            height: 38px;
            border-radius: 999px;
            border: 1px solid rgba(134, 239, 172, 0.55);
            background-color: rgba(8, 27, 18, 0.78);
            backdrop-filter: blur(6px);
            color: #ffffff;
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .photo-lightbox-close:hover {
            background-color: #84cc16;
            border-color: #a3e635;
            color: #07170e;
        }
        .photo-lightbox img {
            width: 100%;
            max-height: 62vh;
            object-fit: contain;
            border-radius: 12px;
            background-color: #07170e;
            display: block;
        }
        .photo-lightbox-timeline {
            margin-top: 12px;
            background-color: #0a2216;
            border: 1px solid #235c40;
            border-radius: 12px;
            padding: 10px 12px;
        }
        .photo-lightbox-footer {
            margin-top: 14px;
            padding: 4px 4px 2px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .photo-lightbox-title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
            color: #ffffff;
        }
        .photo-lightbox-meta {
            margin-top: 2px;
            font-size: 0.86rem;
            color: #86efac;
            font-weight: 600;
        }
        .photo-lightbox-cta {
            padding: 9px 16px;
            border-radius: 10px;
            background-color: #84cc16;
            border: 1px solid #a3e635;
            color: #07170e;
            font-size: 0.88rem;
            font-weight: 800;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .photo-lightbox-cta:hover {
            background-color: #65a30d;
            color: #ffffff;
        }

        @media (max-width: 820px) {
            .hero-box {
                grid-template-columns: 1fr;
                padding: 20px;
            }
            .hero-title {
                font-size: 1.5rem;
            }
            .ballina-highlights {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navbar.php'; ?>

    <main class="page-wrap">
        <!-- TAB 1: VETËM BALLINA -->
        <section id="panelBallina" class="tab-panel <?= $activeTab === 'ballina' ? 'active' : '' ?>" role="tabpanel">
            <div class="hero-box">
                <div>
                    <div class="hero-badge">
                        <span class="hero-dot"></span>
                        <span>Ballina &middot; Faqja Kryesore</span>
                    </div>
                    <h1 class="hero-title">Ballina — Fushat, sallat dhe trajnerët</h1>
                    <p class="hero-text">
                        Mirësevini në qendrën sportive. Klikoni <strong>Zone Map &amp; Fushat</strong> në shiritin e navigimit për të parë hartën e zonave, oraret e sotme dhe rezervimin e fushave.
                    </p>

                    <div class="hero-cta-row">
                        <a href="index.php?tab=fushat#panelFushat" class="hero-cta-link">
                            Shiko fushat &amp; Zone Map &rarr;
                        </a>
                        <span class="hero-cta-note">
                            Sot (<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>) &middot; 08:00–22:00
                        </span>
                    </div>
                </div>

                <div class="hero-stats">
                    <div class="hero-stat">
                        <div class="hero-stat-num"><?= $totalFacilities ?></div>
                        <div class="hero-stat-label">Fusha &amp; salla aktive</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-num"><?= $totalSports ?></div>
                        <div class="hero-stat-label">Disiplina sportive</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-num"><?= count($zones) ?></div>
                        <div class="hero-stat-label">Zona në qendër</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-num">08–22</div>
                        <div class="hero-stat-label">Orari i ditës</div>
                    </div>
                </div>
            </div>

            <div class="ballina-highlights">
                <div class="highlight-card">
                    <span class="highlight-step">01</span>
                    <h2 class="highlight-title">Zgjidh zonën</h2>
                    <p class="highlight-desc">Oriëntohu shpejt sipas lokacionit të fushës ose sallës brenda qendrës.</p>
                </div>
                <div class="highlight-card">
                    <span class="highlight-step">02</span>
                    <h2 class="highlight-title">Shiko oraret e sotme</h2>
                    <p class="highlight-desc">Hap foton e fushës për të parë oraret e lira dhe ato të zëna (<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>).</p>
                </div>
                <div class="highlight-card">
                    <span class="highlight-step">03</span>
                    <h2 class="highlight-title">Rezervo pa vonesë</h2>
                    <p class="highlight-desc">Kliko Rezervo për të zgjedhur kohëzgjatjen dhe terminin te faqja e rezervimit.</p>
                </div>
            </div>
        </section>

        <!-- TAB 2: ZONE MAP + FUSHAT -->
        <section id="panelFushat" class="tab-panel <?= $activeTab === 'fushat' ? 'active' : '' ?>" role="tabpanel">
            <?php if (!empty($zones)): ?>
                <div class="zone-map-box" aria-label="Harta e zonave">
                    <div class="zone-map-header">
                        <div>
                            <h2 class="zone-map-title">Zone Map — Zgjidh zonën e qendrës</h2>
                            <div class="zone-map-sub">Kliko një zonë për të filtruar menjëherë fushat përkatëse.</div>
                        </div>
                        <button type="button" id="zoneResetBtn" class="zone-reset-btn active" data-zone="">Të gjitha zonat</button>
                    </div>
                    <div class="zone-grid">
                        <?php foreach ($zones as $zoneKey => $zoneInfo): ?>
                            <button
                                type="button"
                                class="zone-tile"
                                data-zone="<?= htmlspecialchars($zoneKey, ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <div class="zone-tile-top">
                                    <span class="zone-tile-name"><?= htmlspecialchars($zoneInfo['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="zone-tile-count"><?= (int)$zoneInfo['count'] ?></span>
                                </div>
                                <div class="zone-tile-sports">
                                    <?= htmlspecialchars(implode(' • ', array_slice($zoneInfo['sports'], 0, 3)), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div id="fushat" class="section-heading-row">
                <div>
                    <h2 class="section-title">Fushat dhe Sallat Sportive</h2>
                    <p class="section-sub">Kliko Rezervo për të zgjedhur kohëzgjatjen dhe terminin (<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>).</p>
                </div>
            </div>

            <div class="filter-bar">
                <a href="index.php?tab=fushat#panelFushat" class="filter-pill <?= $sportFilter === '' ? 'active' : '' ?>">Të gjitha</a>
                <?php foreach ($sports as $sp): ?>
                    <?php $active = strcasecmp($sportFilter, (string)$sp) === 0; ?>
                    <a href="index.php?tab=fushat&amp;sport=<?= urlencode((string)$sp) ?>#panelFushat" class="filter-pill <?= $active ? 'active' : '' ?>">
                        <?= htmlspecialchars((string)$sp, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($facilities)): ?>
                <div class="empty-box">Nuk u gjetën fusha për këtë filtër.</div>
            <?php else: ?>
                <div class="facilities-grid">
                    <?php foreach ($facilities as $fac): ?>
                        <?php
                        $fid = (int)$fac['id'];
                        $zoneVal = trim((string)($fac['lokacioni'] ?? 'Zonë e Përgjithshme'));
                        $imgSrc = findFacilityImage((string)$fac['emri_fushes'], (string)$fac['lloji_sportit'], $imgFiles);
                        $busyMap = $bookedByFacility[$fid] ?? [];

                        $slotPayload = [];
                        foreach ($timelineSlots as $slot) {
                            $slotPayload[] = [
                                'time' => $slot,
                                'busy' => isset($busyMap[$slot]),
                                'url'  => 'rezervo.php?fusha_id=' . $fid . '&ora=' . urlencode($slot),
                            ];
                        }
                        ?>
                        <article
                            class="facility-card"
                            data-facility-zone="<?= htmlspecialchars($zoneVal, ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <div
                                class="facility-thumb"
                                <?php if ($imgSrc !== null): ?>
                                    data-lightbox-src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                                    data-lightbox-title="<?= htmlspecialchars((string)$fac['emri_fushes'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-lightbox-meta="<?= htmlspecialchars((string)$fac['lloji_sportit'] . ' • Kap: ' . (int)$fac['kapaciteti'] . ' • ' . $zoneVal, ENT_QUOTES, 'UTF-8') ?>"
                                    data-lightbox-url="rezervo.php?fusha_id=<?= $fid ?>"
                                    data-lightbox-slots="<?= htmlspecialchars(json_encode($slotPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
                                <?php endif; ?>
                            >
                                <?php if ($imgSrc !== null): ?>
                                    <img
                                        src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars((string)$fac['emri_fushes'], ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                <?php else: ?>
                                    <span class="facility-thumb-code"><?= htmlspecialchars(facilityBannerLabel((string)$fac['lloji_sportit']), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="facility-body">
                                <div>
                                    <span class="facility-sport-pill"><?= htmlspecialchars((string)$fac['lloji_sportit'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <h3 class="facility-name"><?= htmlspecialchars((string)$fac['emri_fushes'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <div class="facility-meta">
                                        Kap: <?= (int)$fac['kapaciteti'] ?> &bull; <?= htmlspecialchars($zoneVal, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>

                                <a href="rezervo.php?fusha_id=<?= $fid ?>" class="btn-reserve-card">
                                    Rezervo
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <div id="photoLightbox" class="photo-lightbox" aria-hidden="true">
        <div class="photo-lightbox-dialog" role="dialog" aria-modal="true">
            <button type="button" id="photoLightboxClose" class="photo-lightbox-close" aria-label="Mbylle">&times;</button>
            <img id="photoLightboxImg" src="" alt="">
            <div id="photoLightboxTimeline" class="photo-lightbox-timeline"></div>
            <div class="photo-lightbox-footer">
                <div>
                    <h3 id="photoLightboxTitle" class="photo-lightbox-title"></h3>
                    <div id="photoLightboxMeta" class="photo-lightbox-meta"></div>
                </div>
                <a id="photoLightboxCta" href="rezervo.php" class="photo-lightbox-cta">Rezervo tani</a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const panelBallina = document.getElementById('panelBallina');
            const panelFushat = document.getElementById('panelFushat');
            const navBallina = document.getElementById('navBallina');
            const navFushat = document.getElementById('navFushat');
            const brandTagLabel = document.querySelector('#navBrandTag span:last-child');

            function escapeHtml(val) {
                return String(val ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function setTab(tabName, updateUrl, scrollTop) {
                const isFushat = tabName === 'fushat';
                if (panelBallina) panelBallina.classList.toggle('active', !isFushat);
                if (panelFushat) panelFushat.classList.toggle('active', isFushat);

                if (navBallina) navBallina.classList.toggle('active', !isFushat);
                if (navFushat) navFushat.classList.toggle('active', isFushat);
                if (brandTagLabel) brandTagLabel.textContent = isFushat ? 'Zone Map & Fushat' : 'Ballina';

                if (updateUrl && window.history && window.history.replaceState) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', isFushat ? 'fushat' : 'ballina');
                    url.hash = isFushat ? 'panelFushat' : '';
                    window.history.replaceState({}, '', url.toString());
                }

                if (scrollTop) {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }

            setTab('<?= $activeTab ?>', false, false);

            if (navBallina) {
                navBallina.addEventListener('click', function (e) {
                    if (window.location.pathname.endsWith('index.php') || window.location.pathname.endsWith('/')) {
                        e.preventDefault();
                        setTab('ballina', true, true);
                    }
                });
            }

            if (navFushat) {
                navFushat.addEventListener('click', function (e) {
                    if (window.location.pathname.endsWith('index.php') || window.location.pathname.endsWith('/')) {
                        e.preventDefault();
                        setTab('fushat', true, true);
                    }
                });
            }

            document.querySelectorAll('a[href*="tab=fushat"]').forEach((link) => {
                if (link === navFushat) return;
                link.addEventListener('click', function (e) {
                    if (this.search.includes('sport=')) return;
                    if (window.location.pathname.endsWith('index.php') || window.location.pathname.endsWith('/')) {
                        e.preventDefault();
                        setTab('fushat', true, true);
                    }
                });
            });

            window.addEventListener('hashchange', function () {
                if (window.location.hash === '#panelFushat' || window.location.hash === '#fushat') {
                    setTab('fushat', false, true);
                }
            });

            /* Zone Map filtering */
            const zoneTiles = Array.from(document.querySelectorAll('.zone-tile'));
            const zoneResetBtn = document.getElementById('zoneResetBtn');
            const cards = Array.from(document.querySelectorAll('.facility-card'));

            function applyZoneFilter(zoneName) {
                const target = (zoneName || '').trim();
                zoneTiles.forEach((tile) => {
                    tile.classList.toggle('active', target !== '' && tile.dataset.zone === target);
                });
                if (zoneResetBtn) {
                    zoneResetBtn.classList.toggle('active', target === '');
                }
                cards.forEach((card) => {
                    const cardZone = (card.dataset.facilityZone || '').trim();
                    const show = target === '' || cardZone === target;
                    card.style.display = show ? '' : 'none';
                });
            }

            zoneTiles.forEach((tile) => {
                tile.addEventListener('click', function () {
                    const nextZone = this.classList.contains('active') ? '' : (this.dataset.zone || '');
                    applyZoneFilter(nextZone);
                });
            });

            if (zoneResetBtn) {
                zoneResetBtn.addEventListener('click', function () {
                    applyZoneFilter('');
                });
            }

            /* Lightbox + Timeline sync */
            const lightbox = document.getElementById('photoLightbox');
            const lbImg = document.getElementById('photoLightboxImg');
            const lbTitle = document.getElementById('photoLightboxTitle');
            const lbMeta = document.getElementById('photoLightboxMeta');
            const lbCta = document.getElementById('photoLightboxCta');
            const lbTimeline = document.getElementById('photoLightboxTimeline');
            const lbClose = document.getElementById('photoLightboxClose');
            if (!lightbox || !lbImg) return;

            function renderLightboxSlots(slotsJson) {
                if (!lbTimeline) return;
                let slots = [];
                try {
                    slots = JSON.parse(slotsJson || '[]');
                } catch (e) {
                    slots = [];
                }
                if (!Array.isArray(slots) || slots.length === 0) {
                    lbTimeline.style.display = 'none';
                    return;
                }
                lbTimeline.style.display = '';
                const itemsHtml = slots.map((s) => {
                    const t = escapeHtml(s.time);
                    if (s.busy) {
                        return `<span class="timeline-slot busy">${t}</span>`;
                    }
                    return `<a href="${escapeHtml(s.url)}" class="timeline-slot free">${t}</a>`;
                }).join('');
                lbTimeline.innerHTML = `
                    <div class="mini-timeline-head">
                        <span>Oraret e lira sot</span>
                        <span>Kliko një orë për rezervim</span>
                    </div>
                    <div class="timeline-track">${itemsHtml}</div>
                `;
            }

            function openLightbox(src, title, meta, reserveUrl, slotsJson) {
                lbImg.src = src;
                lbImg.alt = title || '';
                if (lbTitle) lbTitle.textContent = title || '';
                if (lbMeta) lbMeta.textContent = meta || '';
                if (lbCta && reserveUrl) lbCta.href = reserveUrl;
                renderLightboxSlots(slotsJson);
                lightbox.classList.add('open');
                lightbox.setAttribute('aria-hidden', 'false');
            }

            function closeLightbox() {
                lightbox.classList.remove('open');
                lightbox.setAttribute('aria-hidden', 'true');
                setTimeout(() => {
                    if (!lightbox.classList.contains('open')) lbImg.src = '';
                }, 220);
            }

            document.querySelectorAll('.facility-thumb[data-lightbox-src]').forEach((thumb) => {
                thumb.addEventListener('click', function () {
                    const src = this.getAttribute('data-lightbox-src');
                    if (!src) return;
                    openLightbox(
                        src,
                        this.getAttribute('data-lightbox-title') || '',
                        this.getAttribute('data-lightbox-meta') || '',
                        this.getAttribute('data-lightbox-url') || 'rezervo.php',
                        this.getAttribute('data-lightbox-slots') || '[]'
                    );
                });
            });

            if (lbClose) lbClose.addEventListener('click', closeLightbox);

            lightbox.addEventListener('click', function (e) {
                if (e.target === lightbox) closeLightbox();
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && lightbox.classList.contains('open')) closeLightbox();
            });
        })();
    </script>
</body>
</html>
