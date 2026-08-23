<?php
// api/webrtc_signal.php - Pure WebRTC P2P Voice Call Signaling Endpoint
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/Models/QRCodeModel.php';
require_once __DIR__ . '/../app/Models/SubmissionModel.php';

$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true) ?? [];
$params = array_merge($_GET, $_POST, $jsonInput);

$action = sanitize($params['action'] ?? 'offer');
$codeNumber = sanitize($params['code'] ?? ($params['code_number'] ?? 'QRC-853B-32D7'));
$sessionId = (int)($params['session_id'] ?? 0);
$sdp = $params['sdp'] ?? null;
$candidate = $params['candidate'] ?? null;

$subModel = new SubmissionModel($pdo);
$qrModel = new QRCodeModel($pdo);

$subRecord = null;
if (!empty($codeNumber)) {
    $qrRecord = $qrModel->findByCode($codeNumber);
    if ($qrRecord) {
        $subRecord = $subModel->getByQrId($qrRecord['id']);
    }
}

if (!$subRecord) {
    $codeNumber = 'QRC-853B-32D7';
    $qrRecord = $qrModel->findByCode($codeNumber);
    if ($qrRecord) {
        $subRecord = $subModel->getByQrId($qrRecord['id']);
    }
}

$ownerDetails = $subModel->extractOwnerDetails($subRecord['response_data'] ?? []);
$ownerPhone = $ownerDetails['clean_owner_mobile'] ?: '9723914037';

// 1. CALLER INITIATES CALL (CREATE SDP OFFER)
if ($action === 'offer' || $action === 'create_session') {
    // End old active sessions for this code
    $pdo->prepare("UPDATE webrtc_sessions SET status = 'ended' WHERE code_number = ? AND status IN ('ringing', 'connected')")->execute([$codeNumber]);

    $stmt = $pdo->prepare("
        INSERT INTO webrtc_sessions (code_number, status, offer_sdp, created_at, updated_at)
        VALUES (?, 'ringing', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    ");
    $stmt->execute([$codeNumber, is_array($sdp) || is_object($sdp) ? json_encode($sdp) : $sdp]);
    $newSessionId = $pdo->lastInsertId();

    // Log call initiation into call_logs
    try {
        $logStmt = $pdo->prepare("
            INSERT INTO call_logs (code_number, caller_phone, user_number, owner_phone, ivr_number, api_response, created_at)
            VALUES (?, 'WebRTC_Caller', 'WebRTC_Caller', ?, 'WebRTC_Direct', 'WebRTC Call Offer Created', CURRENT_TIMESTAMP)
        ");
        $logStmt->execute([$codeNumber, $ownerPhone]);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'status' => 'ringing',
        'session_id' => $newSessionId,
        'code_number' => $codeNumber,
        'car_number' => $ownerDetails['car_number'] ?: 'GJ-03-NL-0104',
        'car_name' => $ownerDetails['car_name'] ?: 'Hyundai',
        'car_model' => $ownerDetails['car_model'] ?: 'Creta',
        'owner_phone' => $ownerPhone,
        'ice_servers' => [
            ['urls' => 'stun:stun.l.google.com:19302'],
            ['urls' => 'stun:stun1.l.google.com:19302'],
            ['urls' => 'stun:stun2.l.google.com:19302']
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. OWNER POLLS FOR INCOMING CALL (CHECK RINGING)
if ($action === 'check_incoming') {
    $stmt = $pdo->prepare("SELECT * FROM webrtc_sessions WHERE code_number = ? AND status = 'ringing' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$codeNumber]);
    $session = $stmt->fetch();

    if ($session) {
        echo json_encode([
            'success' => true,
            'incoming_call' => true,
            'session_id' => $session['id'],
            'code_number' => $session['code_number'],
            'offer_sdp' => $session['offer_sdp'],
            'car_number' => $ownerDetails['car_number'] ?: 'GJ-03-NL-0104',
            'car_name' => $ownerDetails['car_name'] ?: 'Hyundai',
            'car_model' => $ownerDetails['car_model'] ?: 'Creta'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['success' => true, 'incoming_call' => false]);
    }
    exit;
}

// 3. OWNER ACCEPTS CALL (SEND SDP ANSWER)
if ($action === 'answer') {
    if (!$sessionId) {
        $stmt = $pdo->prepare("SELECT id FROM webrtc_sessions WHERE code_number = ? AND status = 'ringing' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$codeNumber]);
        $session = $stmt->fetch();
        $sessionId = $session ? $session['id'] : 0;
    }

    if ($sessionId) {
        $stmt = $pdo->prepare("UPDATE webrtc_sessions SET answer_sdp = ?, status = 'connected', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([is_array($sdp) || is_object($sdp) ? json_encode($sdp) : $sdp, $sessionId]);
        echo json_encode(['success' => true, 'status' => 'connected', 'session_id' => $sessionId]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Active call session not found.']);
    }
    exit;
}

// 4. POLL SESSION STATUS (FETCH SDP ANSWER & ICE CANDIDATES)
if ($action === 'poll_session') {
    $session = null;
    if ($sessionId) {
        $stmt = $pdo->prepare("SELECT * FROM webrtc_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM webrtc_sessions WHERE code_number = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$codeNumber]);
        $session = $stmt->fetch();
    }

    if ($session) {
        echo json_encode([
            'success' => true,
            'session_id' => $session['id'],
            'status' => $session['status'],
            'offer_sdp' => $session['offer_sdp'],
            'answer_sdp' => $session['answer_sdp'],
            'caller_candidates' => json_decode($session['caller_candidates'] ?? '[]', true),
            'callee_candidates' => json_decode($session['callee_candidates'] ?? '[]', true)
        ]);
    } else {
        echo json_encode(['success' => false, 'status' => 'ended']);
    }
    exit;
}

// 5. ICE CANDIDATE EXCHANGE
if ($action === 'candidate') {
    $role = sanitize($params['role'] ?? 'caller');
    if ($sessionId) {
        $column = ($role === 'callee' || $role === 'owner') ? 'callee_candidates' : 'caller_candidates';
        $stmt = $pdo->prepare("SELECT $column FROM webrtc_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        $row = $stmt->fetch();

        $existing = json_decode($row[$column] ?? '[]', true) ?: [];
        $existing[] = $candidate;

        $upd = $pdo->prepare("UPDATE webrtc_sessions SET $column = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $upd->execute([json_encode($existing), $sessionId]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

// 6. END CALL SESSION
if ($action === 'end_call') {
    if ($sessionId) {
        $stmt = $pdo->prepare("UPDATE webrtc_sessions SET status = 'ended', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$sessionId]);
    } else {
        $stmt = $pdo->prepare("UPDATE webrtc_sessions SET status = 'ended', updated_at = CURRENT_TIMESTAMP WHERE code_number = ? AND status IN ('ringing', 'connected')");
        $stmt->execute([$codeNumber]);
    }
    echo json_encode(['success' => true, 'status' => 'ended']);
    exit;
}
