<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/db.php';

$action = strtolower(trim((string)($_GET['action'] ?? 'list')));

function sendJson(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function readRequestData(): array
{
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    if (is_array($decoded)) {
        return $decoded;
    }
    return is_array($_POST) ? $_POST : [];
}

function normalizeTime(string $timeStr): string
{
    $t = trim($timeStr);
    if (preg_match('/^\d{2}:\d{2}$/', $t)) {
        return $t . ':00';
    }
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $t)) {
        return $t;
    }
    return '';
}

try {
    if ($action === 'list') {
        $stmt = $pdo->query(
            "SELECT id, emri_fushes, lloji_sportit, kapaciteti, lokacioni
             FROM facilities
             ORDER BY id ASC"
        );
        sendJson([
            'facilities' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    if ($action === 'trainers') {
        $sportFilter = trim((string)($_GET['sport'] ?? ''));

        if ($sportFilter !== '') {
            $stmt = $pdo->prepare(
                "SELECT id, emri_mbiemri, sporti, eksperienca, cmimi_ora
                 FROM trainers
                 WHERE aktiv = 1 AND LOWER(sporti) LIKE LOWER(:sport)
                 ORDER BY emri_mbiemri ASC"
            );
            $stmt->execute([':sport' => '%' . $sportFilter . '%']);
        } else {
            $stmt = $pdo->query(
                "SELECT id, emri_mbiemri, sporti, eksperienca, cmimi_ora
                 FROM trainers
                 WHERE aktiv = 1
                 ORDER BY emri_mbiemri ASC"
            );
        }

        sendJson([
            'trainers' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    if ($action === 'availability') {
        $fushaId = (int)($_GET['fusha_id'] ?? 0);
        $dataRez = trim((string)($_GET['data_rezervimit'] ?? ''));

        if ($fushaId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataRez)) {
            sendJson(['booked_slots' => []]);
        }

        $stmt = $pdo->prepare(
            "SELECT ora_rezervimit
             FROM reservations
             WHERE fusha_id = :fusha_id
               AND data_rezervimit = :data_rezervimit
               AND LOWER(statusi) NOT LIKE '%anul%'
               AND LOWER(statusi) NOT LIKE '%cancel%'
             ORDER BY ora_rezervimit ASC"
        );
        $stmt->execute([
            ':fusha_id' => $fushaId,
            ':data_rezervimit' => $dataRez
        ]);

        $bookedSlots = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $bookedSlots[] = substr((string)$row['ora_rezervimit'], 0, 5);
        }

        sendJson(['booked_slots' => $bookedSlots]);
    }

    if ($action === 'reservations') {
        $dateFilter = trim((string)($_GET['data'] ?? ''));
        $trainerFilter = (int)($_GET['trainer_id'] ?? 0);

        $sql = "SELECT
                    r.id,
                    r.kodi_rezervimit,
                    r.emri_perdorusit,
                    r.fusha_id,
                    r.trainer_id,
                    r.data_rezervimit,
                    r.ora_rezervimit,
                    r.statusi,
                    f.emri_fushes,
                    f.lloji_sportit,
                    f.kapaciteti,
                    f.lokacioni,
                    t.emri_mbiemri AS emri_trajnerit,
                    t.sporti AS sporti_trajnerit
                FROM reservations r
                INNER JOIN facilities f ON f.id = r.fusha_id
                LEFT JOIN trainers t ON t.id = r.trainer_id";

        $where = [];
        $params = [];

        if ($dateFilter !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
            $where[] = "r.data_rezervimit = :data_rezervimit";
            $params[':data_rezervimit'] = $dateFilter;
        }

        if ($trainerFilter > 0) {
            $where[] = "r.trainer_id = :trainer_id";
            $params[':trainer_id'] = $trainerFilter;
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY r.data_rezervimit DESC, r.ora_rezervimit DESC, r.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        sendJson([
            'reservations' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    if ($action === 'book') {
        $input = readRequestData();

        $emri = trim((string)($input['emri_perdorusit'] ?? ''));
        $fushaId = (int)($input['fusha_id'] ?? 0);
        $trainerIdRaw = $input['trainer_id'] ?? null;
        $trainerId = ($trainerIdRaw !== null && $trainerIdRaw !== '' && (int)$trainerIdRaw > 0)
            ? (int)$trainerIdRaw
            : null;
        $dataRez = trim((string)($input['data_rezervimit'] ?? ''));
        $oraRez = normalizeTime((string)($input['ora_rezervimit'] ?? ''));

        if ($emri === '' || $fushaId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataRez) || $oraRez === '') {
            sendJson([
                'success' => false,
                'error' => 'Ju lutem plotësoni emrin, fushën, datën dhe orën e vlefshme.'
            ], 400);
        }

        $stmtFac = $pdo->prepare("SELECT id, emri_fushes FROM facilities WHERE id = :id LIMIT 1");
        $stmtFac->execute([':id' => $fushaId]);
        if (!$stmtFac->fetch(PDO::FETCH_ASSOC)) {
            sendJson([
                'success' => false,
                'error' => 'Fusha e zgjedhur nuk ekziston.'
            ], 404);
        }

        if ($trainerId !== null) {
            $stmtTr = $pdo->prepare("SELECT id FROM trainers WHERE id = :id AND aktiv = 1 LIMIT 1");
            $stmtTr->execute([':id' => $trainerId]);
            if (!$stmtTr->fetch(PDO::FETCH_ASSOC)) {
                sendJson([
                    'success' => false,
                    'error' => 'Trajneri i zgjedhur nuk është aktiv ose nuk ekziston.'
                ], 404);
            }
        }

        $stmtDup = $pdo->prepare(
            "SELECT id
             FROM reservations
             WHERE fusha_id = :fusha_id
               AND data_rezervimit = :data_rezervimit
               AND ora_rezervimit = :ora_rezervimit
               AND LOWER(statusi) NOT LIKE '%anul%'
               AND LOWER(statusi) NOT LIKE '%cancel%'
             LIMIT 1"
        );
        $stmtDup->execute([
            ':fusha_id' => $fushaId,
            ':data_rezervimit' => $dataRez,
            ':ora_rezervimit' => $oraRez
        ]);
        if ($stmtDup->fetch()) {
            sendJson([
                'success' => false,
                'error' => 'Ky orar është tashmë i rezervuar për këtë fushë.'
            ], 409);
        }

        $kodi = 'REZ-' . strtoupper(bin2hex(random_bytes(3)));

        $stmtIns = $pdo->prepare(
            "INSERT INTO reservations (
                kodi_rezervimit,
                emri_perdorusit,
                fusha_id,
                trainer_id,
                data_rezervimit,
                ora_rezervimit,
                statusi
            ) VALUES (
                :kodi_rezervimit,
                :emri_perdorusit,
                :fusha_id,
                :trainer_id,
                :data_rezervimit,
                :ora_rezervimit,
                'Konfirmuar'
            )"
        );
        $stmtIns->execute([
            ':kodi_rezervimit' => $kodi,
            ':emri_perdorusit' => $emri,
            ':fusha_id' => $fushaId,
            ':trainer_id' => $trainerId,
            ':data_rezervimit' => $dataRez,
            ':ora_rezervimit' => $oraRez
        ]);

        sendJson([
            'success' => true,
            'kodi_rezervimit' => $kodi,
            'trainer_id' => $trainerId,
            'statusi' => 'Konfirmuar'
        ]);
    }

    if ($action === 'cancel') {
        $input = readRequestData();
        $kodi = trim((string)($input['kodi_rezervimit'] ?? ''));

        if ($kodi === '') {
            sendJson([
                'success' => false,
                'error' => 'Mungon kodi i rezervimit.'
            ], 400);
        }

        $stmtUpd = $pdo->prepare(
            "UPDATE reservations
             SET statusi = 'Anuluar'
             WHERE kodi_rezervimit = :kodi_rezervimit"
        );
        $stmtUpd->execute([':kodi_rezervimit' => $kodi]);

        if ($stmtUpd->rowCount() === 0) {
            sendJson([
                'success' => false,
                'error' => 'Rezervimi nuk u gjet.'
            ], 404);
        }

        sendJson([
            'success' => true,
            'kodi_rezervimit' => $kodi,
            'statusi' => 'Anuluar'
        ]);
    }

    sendJson(['error' => 'Veprimi i kërkuar nuk mbështetet.'], 400);
} catch (Throwable $e) {
    sendJson([
        'error' => 'Gabim gjatë përpunimit të kërkesës: ' . $e->getMessage()
    ], 500);
}