<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

$sportFilter = trim((string)($_GET['sport'] ?? ''));

// Zbulojmë automatikisht kolonat ekzistuese të tabelës `trainers`
$columnsStmt = $pdo->query("DESCRIBE trainers");
$colsRows = $columnsStmt ? $columnsStmt->fetchAll(PDO::FETCH_ASSOC) : [];
$columns = array_map(static fn($r) => (string)($r['Field'] ?? ''), $colsRows);

$pickCol = static function (array $candidates) use ($columns): ?string {
    foreach ($candidates as $cand) {
        foreach ($columns as $col) {
            if (strcasecmp($col, $cand) === 0) {
                return $col;
            }
        }
    }
    return null;
};

$sportCol = $pickCol(['lloji_sportit', 'sporti', 'sport', 'specializimi', 'kategoria']);
$nameCol  = $pickCol(['emri_mbiemri', 'emri', 'emri_trajnerit', 'full_name', 'name']);
$expCol   = $pickCol(['eksperienca', 'vite_eksperience', 'pervoja', 'experience']);
$priceCol = $pickCol(['cmimi_ore', 'cmimi', 'tarifa', 'price']);
$idCol    = $pickCol(['id']) ?? ($columns[0] ?? 'id');

$sports = [];
if ($sportCol !== null) {
    $sportsStmt = $pdo->query(
        "SELECT DISTINCT `{$sportCol}`
         FROM trainers
         WHERE TRIM(CAST(`{$sportCol}` AS CHAR)) <> ''
         ORDER BY `{$sportCol}` ASC"
    );
    $sports = $sportsStmt ? $sportsStmt->fetchAll(PDO::FETCH_COLUMN) : [];
}

if ($sportFilter !== '' && $sportCol !== null) {
    $stmt = $pdo->prepare(
        "SELECT *
         FROM trainers
         WHERE LOWER(CAST(`{$sportCol}` AS CHAR)) = LOWER(:sport)
         ORDER BY `{$idCol}` ASC"
    );
    $stmt->execute([':sport' => $sportFilter]);
} else {
    $stmt = $pdo->query(
        "SELECT *
         FROM trainers
         ORDER BY `{$idCol}` ASC"
    );
}
$trainers = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trajnerët — Qendra Sportive</title>
    <?php require_once __DIR__ . '/style.php'; ?>
    <style>
        a { text-decoration: none !important; }

        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 24px;
        }

        .filter-pill {
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid #dfd8ca;
            background-color: #ffffff;
            color: #292524;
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

        .trainers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(255px, 1fr));
            gap: 18px;
        }

        .trainer-card {
            background-color: #ffffff;
            border: 1px solid #e5dfd3;
            border-radius: 14px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
            box-shadow: 0 4px 14px rgba(41, 37, 36, 0.05);
        }

        .trainer-sport-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            background-color: #e6f2ed;
            border: 1px solid #bfe0d3;
            color: #1f6f54;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .trainer-name {
            margin: 10px 0 6px;
            font-size: 1.15rem;
            font-weight: 700;
            color: #1c1917;
        }

        .trainer-meta {
            font-size: 0.88rem;
            color: #686058;
            margin-bottom: 6px;
        }

        .trainer-price {
            font-size: 0.98rem;
            font-weight: 800;
            color: #1f6f54;
            margin-top: 4px;
        }

        .btn-reserve-trainer {
            display: block;
            text-align: center;
            padding: 10px 14px;
            border-radius: 10px;
            background-color: #1f6f54;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.9rem;
            transition: background-color 0.15s ease;
        }

        .btn-reserve-trainer:hover {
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
                <h1 class="page-title">Trajnerët e Qendrës Sportive</h1>
                <p class="page-subtitle">Zgjidhni trajnerin sipas sportit ose vazhdoni rezervimin pa trajner.</p>
            </div>
        </div>

        <?php if (!empty($sports)): ?>
            <div class="filter-bar">
                <a href="trainers.php" class="filter-pill <?= $sportFilter === '' ? 'active' : '' ?>">Të gjithë</a>
                <?php foreach ($sports as $sp): ?>
                    <?php $active = strcasecmp($sportFilter, (string)$sp) === 0; ?>
                    <a href="trainers.php?sport=<?= urlencode((string)$sp) ?>" class="filter-pill <?= $active ? 'active' : '' ?>">
                        <?= htmlspecialchars((string)$sp, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($trainers)): ?>
            <div class="empty-box">Nuk u gjetën trajnerë për këtë filtër.</div>
        <?php else: ?>
            <div class="trainers-grid">
                <?php foreach ($trainers as $tr): ?>
                    <?php
                        $id = (int)($tr[$idCol] ?? $tr['id'] ?? 0);
                        $sport = ($sportCol !== null && isset($tr[$sportCol])) ? (string)$tr[$sportCol] : 'Sport';
                        $fullName = ($nameCol !== null && isset($tr[$nameCol])) ? (string)$tr[$nameCol] : 'Trajner';
                        $exp = ($expCol !== null && isset($tr[$expCol])) ? $tr[$expCol] : null;
                        $price = ($priceCol !== null && isset($tr[$priceCol])) ? $tr[$priceCol] : null;
                    ?>
                    <article class="trainer-card">
                        <div>
                            <span class="trainer-sport-pill"><?= htmlspecialchars($sport, ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="trainer-name"><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></h2>

                            <?php if ($exp !== null && $exp !== ''): ?>
                                <div class="trainer-meta">
                                    Eksperienca: <?= htmlspecialchars((string)$exp, ENT_QUOTES, 'UTF-8') ?>
                                    <?= is_numeric($exp) ? ' vite eksperiencë' : '' ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($price !== null && $price !== ''): ?>
                                <div class="trainer-price">
                                    <?= is_numeric($price) ? number_format((float)$price, 2) . ' € / orë' : htmlspecialchars((string)$price, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <a href="rezervo.php?trainer_id=<?= $id ?>" class="btn-reserve-trainer">
                            Rezervo me Trajnerin
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>