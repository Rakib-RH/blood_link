<?php
/**
 * Blood Link / Blood Connect
 * AJAX Endpoint: Rule-Based Smart Assistant (api/assistant.php)
 * Connects directly to MySQL to answer live blood group availability,
 * stock counts, emergency guidance, eligibility rules, and admin contact.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

$rawInput = file_get_contents('php://input');
$decoded  = json_decode($rawInput ?: '', true);
$message  = trim((string)($decoded['message'] ?? ($_POST['message'] ?? '')));

if ($message === '') {
    echo json_encode([
        'reply' => 'Please enter a blood group (like O+, A-, B+) or select a quick action button.',
        'links' => [],
    ]);
    exit;
}

try {
    sync_all_donor_cooldowns($pdo);

    $lower = strtolower($message);

    // -------------------------------------------------------------------------
    // 1. Detect Blood Group Mention (e.g., "O+", "ab-", "o positive", "a neg")
    // -------------------------------------------------------------------------
    $detectedGroup = null;

    // Match explicit symbols first (AB+, AB-, A+, A-, B+, B-, O+, O-)
    if (preg_match('/(?<![a-z])(ab|a|b|o)\s*([+-])(?![a-z])/i', $message, $m)) {
        $detectedGroup = strtoupper($m[1]) . $m[2];
    } elseif (preg_match('/\b(ab|a|b|o)\s*(positive|pos|negative|neg)\b/i', $message, $m)) {
        $sign = str_starts_with(strtolower($m[2]), 'pos') ? '+' : '-';
        $detectedGroup = strtoupper($m[1]) . $sign;
    }

    if ($detectedGroup !== null && in_array($detectedGroup, BLOOD_GROUPS, true)) {
        // Count currently available donors
        $stmtAvail = $pdo->prepare("
            SELECT COUNT(*) AS avail_count
            FROM users
            WHERE role = 'user'
              AND is_donor = 1
              AND blood_group = ?
              AND availability_status = 'Available'
        ");
        $stmtAvail->execute([$detectedGroup]);
        $availCount = (int)$stmtAvail->fetchColumn();

        // Count donors in 90-day cooldown
        $stmtCool = $pdo->prepare("
            SELECT COUNT(*) AS cool_count
            FROM users
            WHERE role = 'user'
              AND is_donor = 1
              AND blood_group = ?
              AND availability_status = 'Not Available (Cooldown)'
        ");
        $stmtCool->execute([$detectedGroup]);
        $coolCount = (int)$stmtCool->fetchColumn();

        // Sample areas where available donors are located
        $stmtAreas = $pdo->prepare("
            SELECT DISTINCT area
            FROM users
            WHERE role = 'user'
              AND is_donor = 1
              AND blood_group = ?
              AND availability_status = 'Available'
            LIMIT 4
        ");
        $stmtAreas->execute([$detectedGroup]);
        $areas = $stmtAreas->fetchAll(PDO::FETCH_COLUMN);

        // Fetch Blood Bank Stock units for this group
        $stmtStock = $pdo->prepare('SELECT units_available FROM blood_stock WHERE blood_group = ? LIMIT 1');
        $stmtStock->execute([$detectedGroup]);
        $stockUnits = (int)($stmtStock->fetchColumn() ?: 0);

        $reply = "Live {$detectedGroup} Availability Report:\n"
               . "• Available Donors Ready Now: {$availCount}\n"
               . "• Blood Bank Stock: {$stockUnits} bag" . ($stockUnits === 1 ? '' : 's');

        if ($coolCount > 0) {
            $reply .= "\n• In 90-Day Recovery Cooldown: {$coolCount}";
        }
        if (!empty($areas)) {
            $reply .= "\n• Active Areas: " . implode(', ', $areas);
        }

        if ($availCount === 0) {
            $reply .= "\nNo {$detectedGroup} donors are currently marked available, but you can post an emergency request immediately so nearby donors are notified.";
        }

        $searchUrl = BASE_URL . '/search.php?blood_group=' . urlencode($detectedGroup) . '&available_only=1';
        $links = [
            ['label' => "Search {$detectedGroup} Donors", 'url' => $searchUrl],
            ['label' => 'Post Blood Request', 'url' => BASE_URL . '/' . (is_logged_in() ? 'user/my_requests.php' : 'requests.php')],
        ];

        echo json_encode(['reply' => $reply, 'links' => $links]);
        exit;
    }

    // -------------------------------------------------------------------------
    // 2. Quick Action: "Need Blood Urgently" / Emergency
    // -------------------------------------------------------------------------
    if (preg_match('/(urgent|emergency|need blood|asap|critical)/i', $lower)) {
        $stmtUrg = $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'Approved' AND urgency = 'Emergency'");
        $urgentCount = (int)$stmtUrg->fetchColumn();

        $reply = "For urgent blood needs:\n"
               . "1. Type the required blood group right here (e.g., O-, A+, B+) to see instant available donors & bank stock.\n"
               . "2. Use Smart Donor Search to message verified donors privately.\n"
               . "3. Post an Emergency Request on our board (currently {$urgentCount} active emergency request(s)).\n"
               . "National Emergency Hotline: 999 / Health Line: 16263.";

        echo json_encode([
            'reply' => $reply,
            'links' => [
                ['label' => 'Find Available Donors', 'url' => BASE_URL . '/search.php?available_only=1'],
                ['label' => 'Emergency Request Board', 'url' => BASE_URL . '/requests.php'],
            ],
        ]);
        exit;
    }

    // -------------------------------------------------------------------------
    // 3. Quick Action: "Can I Donate?" / Eligibility / Cooldown
    // -------------------------------------------------------------------------
    if (preg_match('/(can i donate|eligib|cooldown|90 day|qualify|weight|age)/i', $lower)) {
        $reply = "Basic Blood Donation Eligibility:\n"
               . "• Age: 18 to 65 years\n"
               . "• Weight: At least 50 kg (110 lbs)\n"
               . "• Health: Feeling well with no fever or active infection\n"
               . "• Smart 90-Day Rule: At least 90 days since your last whole-blood donation.\n"
               . "Try our 30-second interactive Eligibility Checker for a personalized check!";

        echo json_encode([
            'reply' => $reply,
            'links' => [
                ['label' => 'Open Eligibility Checker', 'url' => BASE_URL . '/eligibility.php'],
                ['label' => 'Register as a Donor', 'url' => BASE_URL . '/register.php'],
            ],
        ]);
        exit;
    }

    // -------------------------------------------------------------------------
    // 4. Quick Action: "Find Donors" / Search
    // -------------------------------------------------------------------------
    if (preg_match('/(find donor|search donor|donor|donors|list)/i', $lower)) {
        $totalAvail = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND is_donor = 1 AND availability_status = 'Available'")->fetchColumn();
        $totalVerified = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND is_donor = 1 AND is_verified = 1")->fetchColumn();

        $reply = "We currently have {$totalAvail} available donor(s) ready to help ({$totalVerified} admin-verified donors across our network).\n"
               . "Type any blood group like O+, B-, or AB+ here, or open the live AJAX Donor Search to filter by District & Area.";

        echo json_encode([
            'reply' => $reply,
            'links' => [
                ['label' => 'Open Smart Donor Search', 'url' => BASE_URL . '/search.php'],
            ],
        ]);
        exit;
    }

    // -------------------------------------------------------------------------
    // 5. Quick Action: "Contact Admin" / Support / Verify
    // -------------------------------------------------------------------------
    if (preg_match('/(contact admin|admin|support|help|verify|report|message admin)/i', $lower)) {
        $adminId = (int)($pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);

        if (is_logged_in() && !is_admin()) {
            $contactUrl = BASE_URL . '/user/messages.php?to=' . $adminId;
            $btnLabel   = 'Message Admin Now';
            $reply      = "You can message the Blood Bank Administrator directly through our private in-app inbox for urgent request approvals, donor verification, or account issues.";
        } elseif (is_admin()) {
            $contactUrl = BASE_URL . '/admin/messages.php';
            $btnLabel   = 'Open Admin Inbox';
            $reply      = "You are signed in as an Administrator. Open the Admin Inbox to view and reply to user messages.";
        } else {
            $contactUrl = BASE_URL . '/login.php?next=' . urlencode(BASE_URL . '/user/messages.php?to=' . $adminId);
            $btnLabel   = 'Login to Message Admin';
            $reply      = "To message the Blood Link Administrator directly (for verification or urgent blood bank stock inquiries), please sign in to your account.\nEmail: rakibsagour4@gmail.com";
        }

        echo json_encode([
            'reply' => $reply,
            'links' => [
                ['label' => $btnLabel, 'url' => $contactUrl],
            ],
        ]);
        exit;
    }

    // -------------------------------------------------------------------------
    // 6. Live Blood Bank Stock / Inventory Inquiry
    // -------------------------------------------------------------------------
    if (preg_match('/(stock|inventory|bags|units|bank)/i', $lower)) {
        $rows = $pdo->query('SELECT blood_group, units_available FROM blood_stock ORDER BY id ASC')->fetchAll();
        $parts = [];
        foreach ($rows as $r) {
            $parts[] = $r['blood_group'] . ': ' . (int)$r['units_available'] . ' bags';
        }
        $reply = "Current Blood Bank Inventory:\n" . implode(' | ', $parts);

        echo json_encode([
            'reply' => $reply,
            'links' => [
                ['label' => 'View Full Home Dashboard', 'url' => BASE_URL . '/index.php#live-stock'],
            ],
        ]);
        exit;
    }

    // -------------------------------------------------------------------------
    // 7. Greeting / Fallback
    // -------------------------------------------------------------------------
    if (preg_match('/^(hi|hello|hey|assalamu|salam|good morning|good evening)/i', $lower)) {
        $reply = "Hello! Welcome to Blood Link. Type any blood group (e.g., O+, A-, B+, AB-) to check live available donors and blood bank stock, or click a quick button below.";
    } else {
        $reply = "I can check live donor availability and blood bank stock in real time! Try typing a blood group like \"O+\", \"A-\", or \"AB+\", or ask about \"stock\", \"eligibility\", or \"urgent blood\".";
    }

    echo json_encode([
        'reply' => $reply,
        'links' => [
            ['label' => 'Search Donors', 'url' => BASE_URL . '/search.php'],
            ['label' => 'Eligibility Checker', 'url' => BASE_URL . '/eligibility.php'],
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'reply' => 'Sorry, a database error occurred while checking live records.',
        'links' => [],
    ]);
}
