<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, no-cache, must-revalidate');

function api_json(int $status, array $payload, array $extraHeaders = []): never
{
    http_response_code($status);
    foreach ($extraHeaders as $name => $value) {
        header($name . ': ' . $value);
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function api_request_id(): string
{
    try {
        return 'req_' . bin2hex(random_bytes(8));
    } catch (Throwable) {
        return 'req_' . uniqid('', true);
    }
}

$requestId = api_request_id();
header('X-Request-Id: ' . $requestId);

$allowedOrigins = array_filter(array_map(
    static fn(string $v): string => rtrim(trim($v), '/'),
    explode(',', (string)(getenv('SPORT_API_ALLOWED_ORIGINS') ?: ''))
));
$origin = rtrim((string)($_SERVER['HTTP_ORIGIN'] ?? ''), '/');
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, X-API-Key, Idempotency-Key');
    header('Vary: Origin');
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method === 'OPTIONS') {
    api_json(204, []);
}

function api_rate_limit(string $bucket, int $maxRequests, int $windowSeconds): bool
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $key = hash('sha256', $bucket . '|' . $ip);
    $file = sys_get_temp_dir() . '/sport_api_rl_' . $key . '.json';
    $now = time();

    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return true;
    }

    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $data = json_decode($raw ?: '[]', true);
    if (!is_array($data)) {
        $data = [];
    }

    $hits = array_values(array_filter(
        $data,
        static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
    ));

    if (count($hits) >= $maxRequests) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }

    $hits[] = $now;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($hits));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

function api_parse_minutes(string $timeStr): ?int
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', trim($timeStr), $m)) {
        return null;
    }
    return ((int)$m[1]) * 60 + (int)$m[2];
}

function api_format_minutes(int $minutes): string
{
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
}

function api_table_columns(PDO $pdo, string $table): array
{
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return [];
    }
    $stmt = $pdo->query("DESCRIBE `{$table}`");
    if (!$stmt) {
        return [];
    }
    $cols = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (!empty($row['Field'])) {
            $cols[] = (string)$row['Field'];
        }
    }
    return $cols;
}

function api_pick_col(array $cols, array $candidates): ?string
{
    $lowerMap = [];
    foreach ($cols as $col) {
        $lowerMap[strtolower($col)] = $col;
    }
    foreach ($candidates as $cand) {
        $lc = strtolower($cand);
        if (isset($lowerMap[$lc])) {
            return $lowerMap[$lc];
        }
    }
    return null;
}

if (!api_rate_limit($method, $method === 'POST' ? 25 : 90, 60)) {
    api_json(429, [
        'success'    => false,
        'request_id' => $requestId,
        'message'    => 'Shumë kërkesa. Provoni sërish pas pak.',
    ], ['Retry-After' => '60']);
}

if ($method === 'GET') {
    $resource = strtolower(trim((string)($_GET['resource'] ?? 'fields')));

    if ($resource === 'fields') {
        $sport = trim((string)($_GET['sport'] ?? ''));
        try {
            $facCols = api_table_columns($pdo, 'facilities');
            $sportCol = api_pick_col($facCols, ['lloji_sportit', 'sporti', 'sport']);

            if ($sport !== '' && $sportCol !== null) {
                $stmt = $pdo->prepare(
                    "SELECT * FROM facilities WHERE LOWER(COALESCE(`{$sportCol}`, '')) = LOWER(:sport) ORDER BY id ASC"
                );
                $stmt->execute([':sport' => $sport]);
            } else {
                $stmt = $pdo->query("SELECT * FROM facilities ORDER BY id ASC");
            }
            $fields = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

            api_json(200, [
                'success'    => true,
                'request_id' => $requestId,
                'count'      => count($fields),
                'data'       => $fields,
            ]);
        } catch (Throwable $e) {
            error_log("[{$requestId}] API GET fields error: " . $e->getMessage());
            api_json(500, [
                'success'    => false,
                'request_id' => $requestId,
                'message'    => 'Gabim gjatë leximit të fushave.',
            ]);
        }
    }

    if ($resource === 'availability') {
        $fushaId = filter_var($_GET['fusha_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $date    = trim((string)($_GET['date'] ?? ''));
        if ($fushaId === false || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            api_json(422, [
                'success'    => false,
                'request_id' => $requestId,
                'message'    => 'Kërkohen parametrat e vlefshëm fusha_id dhe date (YYYY-MM-DD).',
            ]);
        }

        try {
            $resCols = api_table_columns($pdo, 'reservations');
            $fidCol  = api_pick_col($resCols, ['fusha_id', 'facility_id', 'id_fushes']);
            $dtCol   = api_pick_col($resCols, ['data_rezervimit', 'data', 'date']);
            $tmCol   = api_pick_col($resCols, ['ora_rezervimit', 'ora_fillimit', 'ora', 'time']);
            $endCol  = api_pick_col($resCols, ['ora_mbarimit', 'end_time']);
            $durCol  = api_pick_col($resCols, ['kohezgjatja', 'ore', 'duration_hours']);
            $stCol   = api_pick_col($resCols, ['statusi', 'status']);

            if (!$fidCol || !$dtCol || !$tmCol) {
                api_json(500, [
                    'success'    => false,
                    'request_id' => $requestId,
                    'message'    => 'Struktura e tabelës reservations nuk u njoh.',
                ]);
            }

            $select = "`{$tmCol}` AS t_start";
            $select .= $endCol ? ", `{$endCol}` AS t_end" : ", NULL AS t_end";
            $select .= $durCol ? ", `{$durCol}` AS dur" : ", 1 AS dur";
            $select .= $stCol  ? ", `{$stCol}` AS st"   : ", '' AS st";

            $stmt = $pdo->prepare(
                "SELECT {$select}
                 FROM reservations
                 WHERE `{$fidCol}` = :fid AND `{$dtCol}` = :dt
                 ORDER BY `{$tmCol}` ASC"
            );
            $stmt->execute([':fid' => $fushaId, ':dt' => $date]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $busy = [];
            foreach ($rows as $r) {
                $st = strtolower(trim((string)($r['st'] ?? '')));
                if (str_contains($st, 'anul') || str_contains($st, 'cancel')) {
                    continue;
                }
                $start = api_parse_minutes((string)($r['t_start'] ?? ''));
                if ($start === null) {
                    continue;
                }
                $end = isset($r['t_end']) ? api_parse_minutes((string)$r['t_end']) : null;
                if ($end === null || $end <= $start) {
                    $durHours = is_numeric($r['dur'] ?? null) ? (float)$r['dur'] : 1.0;
                    $end = $start + (int)round($durHours * 60);
                }
                $busy[] = [
                    'start' => api_format_minutes($start),
                    'end'   => api_format_minutes($end),
                ];
            }

            api_json(200, [
                'success'    => true,
                'request_id' => $requestId,
                'fusha_id'   => $fushaId,
                'date'       => $date,
                'busy'       => $busy,
            ]);
        } catch (Throwable $e) {
            error_log("[{$requestId}] API GET availability error: " . $e->getMessage());
            api_json(500, [
                'success'    => false,
                'request_id' => $requestId,
                'message'    => 'Gabim gjatë kontrollit të disponueshmërisë.',
            ]);
        }
    }

    api_json(400, [
        'success'    => false,
        'request_id' => $requestId,
        'message'    => 'Burim i panjohur.',
    ]);
}

if ($method === 'POST') {
    $isLoggedIn       = auth_is_logged_in();
    $csrfHeader       = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $validSessionAuth = $isLoggedIn && $csrfHeader !== '' && verify_csrf($csrfHeader);

    $configuredKey = (string)(getenv('SPORT_API_KEY') ?: '');
    $providedKey   = (string)($_SERVER['HTTP_X_API_KEY'] ?? '');
    $validApiKey   = $configuredKey !== '' && $providedKey !== '' && hash_equals($configuredKey, $providedKey);

    if (!$validSessionAuth && !$validApiKey) {
        api_json(401, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Autorizimi mungon ose është i pavlefshëm.',
        ]);
    }

    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if ($contentType !== '' && !str_contains($contentType, 'application/json')) {
        api_json(415, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Pritet Content-Type: application/json.',
        ]);
    }

    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 16384) {
        api_json(400, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Trupi i kërkesës është i pavlefshëm ose shumë i madh.',
        ]);
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        api_json(400, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'JSON i pavlefshëm.',
        ]);
    }

    $fushaId         = filter_var($data['fusha_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $emriPerdoruesit = trim((string)($data['emri_klientit'] ?? ($data['emri_perdorusit'] ?? ($isLoggedIn ? auth_display_name() : ''))));
    $dataRezervimit  = trim((string)($data['data_rezervimit'] ?? ''));
    $oraFillimit     = trim((string)($data['ora_rezervimit'] ?? ($data['ora_fillimit'] ?? '')));
    $kohezgjatja     = isset($data['kohezgjatja']) ? (float)$data['kohezgjatja'] : 1.0;

    if (!in_array($kohezgjatja, [1.0, 1.5, 2.0, 3.0], true)) {
        api_json(422, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Kohëzgjatja e lejuar është 1, 1.5, 2 ose 3 orë.',
        ]);
    }

    $startMin = api_parse_minutes($oraFillimit);
    if ($fushaId === false || $emriPerdoruesit === '' || $startMin === null) {
        api_json(422, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Plotësoni fusha_id, emri_klientit/emri_perdorusit, data_rezervimit dhe ora_rezervimit/ora_fillimit.',
        ]);
    }

    $dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $dataRezervimit);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $dataRezervimit) {
        api_json(422, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Format i pavlefshëm i datës.',
        ]);
    }

    $endMin = $startMin + (int)round($kohezgjatja * 60);
    if ($startMin < 8 * 60 || $endMin > 23 * 60) {
        api_json(422, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Termini duhet të jetë brenda orarit 08:00 – 23:00.',
        ]);
    }

    $idempotencyKey = trim((string)($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ($data['idempotency_key'] ?? '')));
    if ($idempotencyKey !== '' && !preg_match('/^[a-zA-Z0-9._-]{8,128}$/', $idempotencyKey)) {
        api_json(422, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Idempotency-Key i pavlefshëm.',
        ]);
    }

    $oraFillSql = api_format_minutes($startMin) . ':00';
    $oraMbarSql = api_format_minutes($endMin) . ':00';

    $inTx = false;
    try {
        $resCols = api_table_columns($pdo, 'reservations');
        $fidCol  = api_pick_col($resCols, ['fusha_id', 'facility_id', 'id_fushes']);
        $dtCol   = api_pick_col($resCols, ['data_rezervimit', 'data', 'date']);
        $tmCol   = api_pick_col($resCols, ['ora_rezervimit', 'ora_fillimit', 'ora', 'time']);
        $endCol  = api_pick_col($resCols, ['ora_mbarimit', 'end_time']);
        $durCol  = api_pick_col($resCols, ['kohezgjatja', 'ore', 'duration_hours']);
        $stCol   = api_pick_col($resCols, ['statusi', 'status']);
        $nameCol = api_pick_col($resCols, ['emri_klientit', 'emri_perdorusit', 'emri_mbiemri', 'klienti', 'emri']);
        $codeCol = api_pick_col($resCols, ['kodi', 'kodi_rezervimit', 'code', 'reservation_code']);
        $userCol = api_pick_col($resCols, ['user_id']);
        $idemCol = api_pick_col($resCols, ['idempotency_key']);

        if (!$fidCol || !$dtCol || !$tmCol || !$nameCol) {
            api_json(500, [
                'success'    => false,
                'request_id' => $requestId,
                'message'    => 'Struktura e tabelës reservations nuk u njoh.',
            ]);
        }

        $pdo->beginTransaction();
        $inTx = true;

        $fStmt = $pdo->prepare("SELECT id FROM facilities WHERE id = :fid LIMIT 1");
        $fStmt->execute([':fid' => $fushaId]);
        if (!$fStmt->fetchColumn()) {
            $pdo->rollBack();
            $inTx = false;
            api_json(404, [
                'success'    => false,
                'request_id' => $requestId,
                'message'    => 'Fusha sportive nuk u gjet.',
            ]);
        }

        $ovSql = "SELECT `{$tmCol}` AS t_start"
               . ($endCol ? ", `{$endCol}` AS t_end" : ", NULL AS t_end")
               . ($durCol ? ", `{$durCol}` AS dur"   : ", 1 AS dur")
               . ($stCol  ? ", `{$stCol}` AS st"     : ", '' AS st")
               . " FROM reservations WHERE `{$fidCol}` = :fid AND `{$dtCol}` = :dt FOR UPDATE";
        $ovStmt = $pdo->prepare($ovSql);
        $ovStmt->execute([':fid' => $fushaId, ':dt' => $dataRezervimit]);

        foreach ($ovStmt->fetchAll(PDO::FETCH_ASSOC) as $existing) {
            $st = strtolower(trim((string)($existing['st'] ?? '')));
            if (str_contains($st, 'anul') || str_contains($st, 'cancel')) {
                continue;
            }
            $exStart = api_parse_minutes((string)($existing['t_start'] ?? ''));
            if ($exStart === null) {
                continue;
            }
            $exEnd = isset($existing['t_end']) ? api_parse_minutes((string)$existing['t_end']) : null;
            if ($exEnd === null || $exEnd <= $exStart) {
                $exDur = is_numeric($existing['dur'] ?? null) ? (float)$existing['dur'] : 1.0;
                $exEnd = $exStart + (int)round($exDur * 60);
            }
            if ($exStart < $endMin && $exEnd > $startMin) {
                $pdo->rollBack();
                $inTx = false;
                api_json(409, [
                    'success'    => false,
                    'request_id' => $requestId,
                    'message'    => 'Intervali bie ndesh me një rezervim ekzistues.',
                ]);
            }
        }

        $signature = implode('|', [
            mb_strtolower($emriPerdoruesit, 'UTF-8'),
            (string)$fushaId,
            $dataRezervimit,
            api_format_minutes($startMin),
            (string)$kohezgjatja,
        ]);
        $bookingCode = 'REZ-' . strtoupper(substr(hash('sha256', $signature), 0, 10));

        if ($codeCol !== null) {
            $chkCode = $pdo->prepare("SELECT id FROM reservations WHERE `{$codeCol}` = :code LIMIT 1 FOR UPDATE");
            $chkCode->execute([':code' => $bookingCode]);
            if ($chkCode->fetchColumn()) {
                $pdo->commit();
                $inTx = false;
                api_json(200, [
                    'success'      => true,
                    'request_id'   => $requestId,
                    'booking_code' => $bookingCode,
                    'message'      => 'Rezervimi është tashmë i regjistruar.',
                ]);
            }
        }

        $insertMap = [
            $nameCol => $emriPerdoruesit,
            $fidCol  => $fushaId,
            $dtCol   => $dataRezervimit,
            $tmCol   => $oraFillSql,
        ];
        if ($endCol) $insertMap[$endCol] = $oraMbarSql;
        if ($durCol) $insertMap[$durCol] = $kohezgjatja;
        if ($codeCol) $insertMap[$codeCol] = $bookingCode;
        if ($stCol) $insertMap[$stCol] = 'Në pritje';
        if ($userCol && auth_user_id() !== null) $insertMap[$userCol] = auth_user_id();
        if ($idemCol && $idempotencyKey !== '') $insertMap[$idemCol] = $idempotencyKey;

        $sqlCols = implode(', ', array_map(static fn(string $c): string => "`{$c}`", array_keys($insertMap)));
        $sqlPlaceholders = implode(', ', array_fill(0, count($insertMap), '?'));
        $insStmt = $pdo->prepare("INSERT INTO reservations ({$sqlCols}) VALUES ({$sqlPlaceholders})");
        $insStmt->execute(array_values($insertMap));
        $reservationId = (int)$pdo->lastInsertId();

        $pdo->commit();
        $inTx = false;

        api_json(201, [
            'success'        => true,
            'request_id'     => $requestId,
            'reservation_id' => $reservationId,
            'booking_code'   => $bookingCode,
            'range'          => api_format_minutes($startMin) . '–' . api_format_minutes($endMin),
            'message'        => 'Rezervimi u krye me sukses!',
        ]);
    } catch (PDOException $e) {
        if ($inTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000' && $idempotencyKey !== '') {
            api_json(200, [
                'success'    => true,
                'request_id' => $requestId,
                'message'    => 'Rezervimi është regjistruar tashmë (idempotent).',
            ]);
        }
        error_log("[{$requestId}] API POST DB error: " . $e->getMessage());
        api_json(500, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Gabim gjatë ruajtjes në databazë.',
        ]);
    } catch (Throwable $e) {
        if ($inTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("[{$requestId}] API POST error: " . $e->getMessage());
        api_json(500, [
            'success'    => false,
            'request_id' => $requestId,
            'message'    => 'Gabim i brendshëm i serverit.',
        ]);
    }
}

api_json(405, [
    'success'    => false,
    'request_id' => $requestId,
    'message'    => 'Metoda HTTP nuk lejohet.',
], ['Allow' => 'GET, POST, OPTIONS']);
