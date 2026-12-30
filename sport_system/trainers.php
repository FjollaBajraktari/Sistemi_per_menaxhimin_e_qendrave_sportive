<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

$sportFilter = trim((string)($_GET['sport'] ?? ''));

$sports = [];
$trainers = [];

$nameCol = 'emri_mbiemri';
$sportCol = 'lloji_sportit';
$expCol = null;
$priceCol = null;

try {
    $colsStmt = $pdo->query("DESCRIBE trainers");
    $cols = $colsStmt
        ? array_map(static fn($r) => (string)($r['Field'] ?? ''), $colsStmt->fetchAll(PDO::FETCH_ASSOC))
        : [];

    foreach (['emri_mbiemri', 'emri', 'emri_trajnerit', 'full_name', 'name'] as $cand) {
        foreach ($cols as $col) {
            if (strcasecmp($col, $cand) === 0) { $nameCol = $col; break 2; }
        }
    }
    foreach (['lloji_sportit', 'sporti', 'sport', 'specializimi'] as $cand) {
        foreach ($cols as $col) {
            if (strcasecmp($col, $cand) === 0) { $sportCol = $col; break 2; }
        }
    }
    foreach (['eksperienca', 'pervoja', 'vite_eksperience', 'experience'] as $cand) {
        foreach ($cols as $col) {
            if (strcasecmp($col, $cand) === 0) { $expCol = $col; break 2; }
        }
    }
    foreach (['cmimi_ore', 'cmimi', 'tarifa', 'price'] as $cand) {
        foreach ($cols as $col) {
            if (strcasecmp($col, $cand) === 0) { $priceCol = $col; break 2; }
        }
    }

    $spStmt = $pdo->query(
        "SELECT DISTINCT `{$sportCol}`
         FROM trainers
         WHERE TRIM(COALESCE(`{$sportCol}`, '')) <> ''
         ORDER BY `{$sportCol}` ASC"
    );
    $sports = $spStmt ? $spStmt->fetchAll(PDO::FETCH_COLUMN) : [];

    if ($sportFilter !== '') {
        $stmt = $pdo->prepare(
            "SELECT *
             FROM trainers
             WHERE LOWER(TRIM(`{$sportCol}`)) = LOWER(:sport)
             ORDER BY id ASC"
        );
        $stmt->execute([':sport' => $sportFilter]);
        $trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->query("SELECT * FROM trainers ORDER BY id ASC");
        $trainers = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }
} catch (Throwable $e) {
    $trainers = [];
}

function formatTrainerExperience(string $raw): string
{
    $clean = trim($raw);
    if ($clean === '') {
        return '';
    }
    $clean = preg_replace('/^eksperienca\s*:\s*/iu', '', $clean) ?? $clean;
    $clean = preg_replace('/^p[eë]rvoja\s*:\s*/iu', '', $clean) ?? $clean;
    if (is_numeric($clean)) {
        $years = (int)$clean;
        return $years === 1 ? '1 vit përvojë' : $years . ' vite përvojë';
    }
    return $clean;
}

/* Vitet për renditje; -1 kur nuk mund të lexohen */
function trainerYears(string $text): int
{
    return preg_match('/(\d+)\s*\+?\s*(vit|vjet|year)/iu', $text, $m) ? (int)$m[1] : -1;
}

/* Etiketa orientuese sipas sportit (nuk vijnë nga databaza) */
function trainerTags(string $sport): array
{
    $s = mb_strtolower($sport, 'UTF-8');
    $map = [
        'futsall'    => ['Kontroll topi', 'Lojë e shpejtë'],
        'futboll'    => ['Teknikë', 'Taktikë'],
        'basket'     => ['Gjuajtje', 'Lojë ekipore'],
        'volej'      => ['Servim', 'Pritje'],
        'tenis'      => ['Servim', 'Lëvizje'],
        'not'        => ['Teknikë noti', 'Frymëmarrje'],
        'fitnes'     => ['Forcë', 'Kondicion'],
        'yoga'       => ['Fleksibilitet', 'Ekuilibër'],
    ];
    foreach ($map as $key => $tags) {
        if (str_contains($s, $key)) {
            return $tags;
        }
    }
    return ['Teknikë', 'Kondicion'];
}

function trainerInitials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['T'];
    $out = mb_substr($parts[0], 0, 1, 'UTF-8');
    if (count($parts) > 1) {
        $out .= mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8');
    }
    return mb_strtoupper($out, 'UTF-8');
}

$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$prices = [];
if ($priceCol !== null) {
    foreach ($trainers as $tr) {
        if (isset($tr[$priceCol]) && is_numeric($tr[$priceCol])) {
            $prices[] = (float)$tr[$priceCol];
        }
    }
}
$avgPrice = $prices ? array_sum($prices) / count($prices) : null;
$total = count($trainers);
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
        .trainers-page { --tr-card: #0e2a1c; --tr-soft: #9ca3af; }
        .trainers-page [hidden] { display: none !important; }
        .trainers-page :focus-visible { outline: 2px solid #bef264; outline-offset: 2px; }

        .trainers-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 18px; margin-bottom: 16px; }
        .trainers-title { margin: 0 0 6px; font-size: 1.75rem; font-weight: 800; }
        .trainers-sub { margin: 0; color: var(--text-muted); font-size: 0.94rem; }
        .tr-stats { display: flex; gap: 10px; margin: 0; }
        .tr-stat { display: flex; flex-direction: column-reverse; min-width: 104px; padding: 10px 14px; background: var(--tr-card); border: 1px solid var(--border-subtle); border-radius: 12px; }
        .tr-stat dt { color: var(--text-muted); font-size: 0.76rem; }
        .tr-stat dd { margin: 0; font-size: 1.3rem; font-weight: 800; white-space: nowrap; }

        .tr-note { margin: 0 0 16px; padding: 10px 14px; border-left: 3px solid var(--accent-emerald); border-radius: 8px; background: var(--bg-soft-emerald); font-size: 0.87rem; }
        .tr-note a { color: #bef264; font-weight: 700; text-decoration: underline !important; }

        .tr-toolbar { padding: 12px; margin-bottom: 18px; background: var(--tr-card); border: 1px solid var(--border-subtle); border-radius: 14px; }
        .filter-bar { display: flex; gap: 8px; overflow-x: auto; padding: 3px 3px 10px; margin-bottom: 8px; border-bottom: 1px solid var(--border-subtle); scrollbar-width: thin; }
        .filter-pill { flex: 0 0 auto; padding: 7px 14px; border-radius: 999px; border: 1px solid var(--border-subtle); color: #d1fae5; font-size: 0.84rem; font-weight: 600; }
        .filter-pill:hover { border-color: #86efac; color: #fff; }
        .filter-pill.active { background: var(--accent-emerald); border-color: #a3e635; color: #07170e; font-weight: 800; }
        .tr-controls { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .tr-controls input { flex: 1 1 220px; min-width: 0; }
        .tr-controls select { flex: 0 1 210px; }
        .tr-count { margin: 0 0 0 auto; color: var(--text-muted); font-size: 0.85rem; font-weight: 700; }

        .trainers-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 270px), 1fr)); grid-auto-rows: 1fr; gap: 16px; }
        .trainer-card { display: flex; flex-direction: column; gap: 14px; padding: 18px; background: var(--tr-card); border: 1px solid var(--border-subtle); border-radius: 15px; box-shadow: var(--shadow-card); transition: border-color 0.18s ease; }
        .trainer-card:hover { border-color: #86efac; }
        .tr-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
        .tr-avatar { display: grid; place-items: center; width: 54px; height: 54px; border-radius: 50%; background: var(--bg-muted); border: 2px solid var(--accent-emerald); color: #bef264; font-weight: 800; font-size: 1.05rem; }
        .tr-price { text-align: right; font-size: 1.15rem; font-weight: 800; color: #bef264; }
        .tr-price small { display: block; font-size: 0.74rem; font-weight: 600; color: var(--text-muted); }
        .trainer-sport-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--bg-soft-emerald); color: #86efac; font-size: 0.76rem; font-weight: 700; }
        .trainer-name { margin: 8px 0 4px; font-size: 1.15rem; font-weight: 700; line-height: 1.3; overflow-wrap: anywhere; }
        .trainer-exp { margin: 0; color: var(--tr-soft); font-size: 0.87rem; }
        .tr-tags { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 0; list-style: none; }
        .tr-tags li { padding: 3px 9px; border: 1px solid var(--border-strong); border-radius: 6px; color: #d1fae5; font-size: 0.76rem; }
        .btn-trainer-book { display: block; margin-top: auto; padding: 11px 14px; border-radius: 10px; border: 1px solid #2f7351; background: #143b28; color: #ecfdf5; text-align: center; font-size: 0.9rem; font-weight: 700; transition: background-color 0.15s ease, color 0.15s ease; }
        .btn-trainer-book:hover, .btn-trainer-book:focus-visible { background: var(--accent-emerald); border-color: #bef264; color: #07170e; }

        .empty-box { padding: 34px 20px; text-align: center; background: var(--tr-card); border: 1px dashed var(--border-strong); border-radius: 14px; }
        .empty-box h2 { margin: 0 0 6px; font-size: 1.1rem; }
        .empty-box p { margin: 0 0 16px; color: var(--text-muted); font-size: 0.9rem; }

        @media (max-width: 600px) {
            .tr-stats { width: 100%; }
            .tr-stat { flex: 1; min-width: 0; padding: 8px 10px; }
            .tr-stat dd { font-size: 1.05rem; }
            .tr-controls select { flex: 1 1 100%; }
            .trainers-grid { grid-auto-rows: auto; }
        }
        @media (prefers-reduced-motion: reduce) { .trainers-page * { transition: none !important; } }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navbar.php'; ?>

    <main class="page-wrap trainers-page">
        <div class="trainers-header">
            <div>
                <h1 class="trainers-title">Trajnerët e Qendrës Sportive</h1>
                <p class="trainers-sub">Zgjidhni trajnerin sipas sportit ose vazhdoni rezervimin pa trajner.</p>
            </div>
            <dl class="tr-stats">
                <div class="tr-stat"><dt>Trajnerë</dt><dd id="statTrainers"><?= $total ?></dd></div>
                <div class="tr-stat"><dt>Sporte</dt><dd><?= count($sports) ?></dd></div>
                <?php if ($avgPrice !== null): ?>
                    <div class="tr-stat"><dt>Mesatarja / orë</dt><dd><?= number_format($avgPrice, 2) ?> €</dd></div>
                <?php endif; ?>
            </dl>
        </div>

        <p class="tr-note">Trajneri është opsional. Mund të <a href="index.php?tab=fushat#panelFushat">rezervoni një fushë pa trajner</a>.</p>

        <div class="tr-toolbar">
            <nav class="filter-bar" aria-label="Filtro sipas sportit">
                <a href="trainers.php" class="filter-pill <?= $sportFilter === '' ? 'active' : '' ?>">Të gjithë</a>
                <?php foreach ($sports as $sp): ?>
                    <a href="trainers.php?sport=<?= urlencode((string)$sp) ?>"
                       class="filter-pill <?= strcasecmp($sportFilter, (string)$sp) === 0 ? 'active' : '' ?>"><?= $h($sp) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="tr-controls">
                <input type="search" id="trSearch" placeholder="Kërko trajner ose sport..." aria-label="Kërko trajner ose sport" autocomplete="off">
                <select id="trSort" aria-label="Rendit trajnerët">
                    <option value="default">Parazgjedhur</option>
                    <option value="exp">Përvoja: më e larta</option>
                    <option value="name">Emri A–Z</option>
                </select>
                <p class="tr-count" id="trCount" aria-live="polite"><?= $total ?> <?= $total === 1 ? 'rezultat' : 'rezultate' ?></p>
            </div>
        </div>

        <div class="trainers-grid" id="trGrid">
            <?php foreach ($trainers as $i => $tr): ?>
                <?php
                $tid = (int)($tr['id'] ?? 0);
                $name = trim((string)($tr[$nameCol] ?? 'Trajner'));
                $sport = trim((string)($tr[$sportCol] ?? 'Sport'));
                $expText = $expCol !== null ? formatTrainerExperience((string)($tr[$expCol] ?? '')) : '';
                $hasPrice = $priceCol !== null && isset($tr[$priceCol]) && is_numeric($tr[$priceCol]);
                ?>
                <article class="trainer-card"
                         data-order="<?= (int)$i ?>"
                         data-name="<?= $h($name) ?>"
                         data-sport="<?= $h($sport) ?>"
                         data-years="<?= trainerYears($expText) ?>">
                    <div class="tr-top">
                        <span class="tr-avatar" aria-hidden="true"><?= $h(trainerInitials($name)) ?></span>
                        <?php if ($hasPrice): ?>
                            <div class="tr-price"><?= number_format((float)$tr[$priceCol], 2) ?> €<small>për orë</small></div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span class="trainer-sport-badge"><?= $h($sport) ?></span>
                        <h2 class="trainer-name"><?= $h($name) ?></h2>
                        <?php if ($expText !== ''): ?>
                            <p class="trainer-exp"><?= $h($expText) ?></p>
                        <?php endif; ?>
                    </div>
                    <ul class="tr-tags" aria-label="Fokusi">
                        <?php foreach (trainerTags($sport) as $tag): ?>
                            <li><?= $h($tag) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="rezervo.php?trainer_id=<?= $tid ?>" class="btn-trainer-book">Rezervo me Trajnerin</a>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="empty-box" id="trEmpty" <?= $total > 0 ? 'hidden' : '' ?>>
            <h2>Nuk u gjet asnjë trajner</h2>
            <p>Provoni një emër ose sport tjetër, ose pastroni filtrat.</p>
            <button type="button" class="btn-primary" id="trReset">Pastro filtrat</button>
        </div>
    </main>

    <script>
    (function () {
        const grid = document.getElementById('trGrid');
        const cards = Array.from(grid.children);
        const search = document.getElementById('trSearch');
        const sort = document.getElementById('trSort');
        const count = document.getElementById('trCount');
        const stat = document.getElementById('statTrainers');
        const empty = document.getElementById('trEmpty');
        const hasSportFilter = <?= $sportFilter !== '' ? 'true' : 'false' ?>;

        // Injoron shkronjat e mëdha dhe shenjat: "perparim" gjen "Përparim"
        const norm = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();

        function filter() {
            const q = norm(search.value);
            let shown = 0;
            cards.forEach((card) => {
                const match = norm(card.dataset.name + ' ' + card.dataset.sport).includes(q);
                card.hidden = !match;
                if (match) shown++;
            });
            count.textContent = shown + (shown === 1 ? ' rezultat' : ' rezultate');
            stat.textContent = shown;
            empty.hidden = shown > 0;
        }

        function reorder() {
            const byOrder = (a, b) => a.dataset.order - b.dataset.order;
            const rules = {
                default: byOrder,
                exp: (a, b) => (b.dataset.years - a.dataset.years) || byOrder(a, b),
                name: (a, b) => a.dataset.name.localeCompare(b.dataset.name, 'sq')
            };
            cards.slice().sort(rules[sort.value]).forEach((card) => grid.appendChild(card));
        }

        search.addEventListener('input', filter);
        sort.addEventListener('change', reorder);
        document.getElementById('trReset').addEventListener('click', () => {
            if (hasSportFilter) {
                window.location.href = 'trainers.php';
                return;
            }
            search.value = '';
            sort.value = 'default';
            reorder();
            filter();
            search.focus();
        });

        const active = document.querySelector('.filter-pill.active');
        if (active) {
            const bar = active.parentElement;
            bar.scrollLeft = active.offsetLeft - bar.offsetLeft - 8;
        }

        // Rikthen gjendjen kur shfletuesi ruan vlerat pas "Back"
        window.addEventListener('pageshow', () => { reorder(); filter(); });
    })();
    </script>
</body>
</html>