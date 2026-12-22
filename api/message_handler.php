<?php
/**
 * Blood Link / Blood Connect
 * AJAX Endpoint: In-App Private Messaging Handler (api/message_handler.php)
 * Supports Donor <-> Receiver and User <-> Admin messaging with polling.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit;
}

$currentUserId = (int)$_SESSION['user_id'];
$action = (string)($_REQUEST['action'] ?? 'fetch');

try {
    // -------------------------------------------------------------------------
    // FETCH CONVERSATION MESSAGES
    // -------------------------------------------------------------------------
    if ($action === 'fetch') {
        $partnerId = (int)($_GET['partner_id'] ?? 0);
        if ($partnerId <= 0 || $partnerId === $currentUserId) {
            echo json_encode(['success' => true, 'messages' => []]);
            exit;
        }

        // Mark incoming unread messages from this partner as read
        $markStmt = $pdo->prepare('UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0');
        $markStmt->execute([$partnerId, $currentUserId]);

        $stmt = $pdo->prepare("
            SELECT id, sender_id, receiver_id, request_id, subject, message, is_read, created_at
            FROM messages
            WHERE (sender_id = ? AND receiver_id = ?)
               OR (sender_id = ? AND receiver_id = ?)
            ORDER BY created_at ASC, id ASC
            LIMIT 150
        ");
        $stmt->execute([$currentUserId, $partnerId, $partnerId, $currentUserId]);
        $rows = $stmt->fetchAll();

        $messages = array_map(static function (array $row): array {
            $row['time_label'] = date('M j, g:i A', strtotime($row['created_at']));
            return $row;
        }, $rows);

        echo json_encode([
            'success'  => true,
            'messages' => $messages,
        ]);
        exit;
    }

    // -------------------------------------------------------------------------
    // SEND NEW PRIVATE MESSAGE
    // -------------------------------------------------------------------------
    if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf = (string)($_POST['csrf_token'] ?? '');
        if (!verify_csrf($csrf)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Invalid security token. Please refresh the page.']);
            exit;
        }

        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $requestId  = (int)($_POST['request_id'] ?? 0);
        $subject    = trim((string)($_POST['subject'] ?? ''));
        $body       = trim((string)($_POST['message'] ?? ''));

        if ($receiverId <= 0 || $receiverId === $currentUserId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid recipient.']);
            exit;
        }

        if ($body === '' || mb_strlen($body) > 2000) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Message must be between 1 and 2000 characters.']);
            exit;
        }

        // Verify recipient exists
        $checkUser = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
        $checkUser->execute([$receiverId]);
        if (!$checkUser->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Recipient account not found.']);
            exit;
        }

        $validRequestId = null;
        if ($requestId > 0) {
            $checkReq = $pdo->prepare('SELECT id, blood_group, hospital_name FROM blood_requests WHERE id = ? LIMIT 1');
            $checkReq->execute([$requestId]);
            $reqRow = $checkReq->fetch();
            if ($reqRow) {
                $validRequestId = (int)$reqRow['id'];
                if ($subject === '') {
                    $subject = $reqRow['blood_group'] . ' Request — ' . $reqRow['hospital_name'];
                }
            }
        }

        $insert = $pdo->prepare('
            INSERT INTO messages (sender_id, receiver_id, request_id, subject, message)
            VALUES (?, ?, ?, ?, ?)
        ');
        $insert->execute([
            $currentUserId,
            $receiverId,
            $validRequestId,
            $subject !== '' ? mb_substr($subject, 0, 150) : null,
            $body,
        ]);

        echo json_encode([
            'success'    => true,
            'message_id' => (int)$pdo->lastInsertId(),
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unsupported action.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error handling message.']);
}
