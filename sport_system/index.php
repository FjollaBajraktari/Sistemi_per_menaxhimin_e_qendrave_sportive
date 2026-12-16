<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

$sportFilter = trim((string)($_GET['sport'] ?? ''));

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

    $spLower = strtolower(trim($sport));
    foreach ($imgFiles as $file) {
        $baseNoExt = strtolower((string)pathinfo($file, PATHINFO_FILENAME));
        if ($spLower !== '' && (str_contains($baseNoExt, $spLower) || str_contains($spLower, $baseNoExt))) {
            return 'img/' . $file;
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
    <title>Fushat Sportive — Qendra Sportive</title>
    <?php require_once __DIR__ . '/style.php'; ?>
    <style>
        .filter-bar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 24px; }
        .filter-pill {
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid #dfd8ca;
            background-color: #ffffff;
            color: #44403c;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.15s ease;
        }
        .filter-pill:hover {
            background-color: #ede8dd;
            color: #1c1917;
        }
        .filter-pill.active {
            background-color: #1f6f54;
            border-color: #1f6f54;
            color: #ffffff;
            font-weight: 700;
        }
        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(265px, 1fr));
            gap: 18px;
        }
        .facility-card {
            background-color: #ffffff;
            border: 1px solid #e5dfd3;
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 4px 14px rgba(41, 37, 36, 0.05);
        }
        .facility-thumb {
            height: 155px;
            background: linear-gradient(135deg, #eae4d7 0%, #dcd4c4 100%);
            border-bottom: 1px solid #e5dfd3;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .facility-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .facility-thumb-code {
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #1f6f54;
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
            background-color: #e6f2ed;
            border: 1px solid #bfe0d3;
            color: #1f6f54;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .facility-name { margin: 8px 0 6px; font-size: 1.12rem; font-weight: 700; color: #1c1917; }
        .facility-meta { font-size: 0.86rem; color: #686058; }
        .btn-reserve-card {
            display: block;
            text-align: center;
            padding: 10px 14px;
            border-radius: 10px;
            background-color: #1f6f54;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .btn-reserve-card:hover {
            background-color: #175641;
            color: #ffffff;
        }
        .empty-box {
            background-color: #ffffff;
            border: 1px solid #e5dfd3;
            border-radius: 14px;
            padding: 28px;
            text-align: center;
            color: #686058;
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navbar.php'; ?>

    <main class="page-wrap">
        <div class="page-header">
            <div>
                <h1 class="page-title">Fushat dhe Sallat Sportive</h1>
                <p class="page-subtitle">Zgjidhni fushën ose hapësirën dhe rezervoni terminin tuaj.</p>
            </div>
        </div>

        <div class="filter-bar">
            <a href="index.php" class="filter-pill <?= $sportFilter === '' ? 'active' : '' ?>">Të gjitha</a>
            <?php foreach ($sports as $sp): ?>
                <?php $active = strcasecmp($sportFilter, (string)$sp) === 0; ?>
                <a href="index.php?sport=<?= urlencode((string)$sp) ?>" class="filter-pill <?= $active ? 'active' : '' ?>">
                    <?= htmlspecialchars((string)$sp, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($facilities)): ?>
            <div class="empty-box">Nuk u gjetën fusha për këtë filtër.</div>
        <?php else: ?>
            <div class="facilities-grid">
                <?php foreach ($facilities as $fac): ?>
                    <?php $imgSrc = findFacilityImage((string)$fac['emri_fushes'], (string)$fac['lloji_sportit'], $imgFiles); ?>
                    <article class="facility-card">
                        <div class="facility-thumb">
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
                                <h2 class="facility-name"><?= htmlspecialchars((string)$fac['emri_fushes'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="facility-meta">
                                    Kap: <?= (int)$fac['kapaciteti'] ?> &bull; <?= htmlspecialchars((string)$fac['lokacioni'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                            <a href="rezervo.php?fusha_id=<?= (int)$fac['id'] ?>" class="btn-reserve-card">
                                Rezervo
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>