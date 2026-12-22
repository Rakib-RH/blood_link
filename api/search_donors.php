<?php
/**
 * Blood Link / Blood Connect
 * AJAX Endpoint: Smart Donor Search (api/search_donors.php)
 * Filters donors by Blood Group, District/Area, Availability, and Verified badge.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

try {
    // Keep 90-day cooldown statuses synchronized before searching
    sync_all_donor_cooldowns($pdo);

    $bloodGroup    = trim((string)($_GET['blood_group'] ?? ''));
    $location      = trim((string)($_GET['location'] ?? ''));
    $district      = trim((string)($_GET['district'] ?? ''));
    $availableOnly = isset($_GET['available_only']) && $_GET['available_only'] === '1';
    $verifiedOnly  = isset($_GET['verified_only']) && $_GET['verified_only'] === '1';

    $sql = "
        SELECT
            id,
            full_name,
            blood_group,
            district,
            area,
            last_donation_date,
            availability_status,
            is_verified,
            show_phone,
            CASE WHEN show_phone = 1 THEN phone ELSE NULL END AS phone
        FROM users
        WHERE role = 'user'
          AND is_donor = 1
    ";
    $params = [];

    if ($bloodGroup !== '' && in_array($bloodGroup, BLOOD_GROUPS, true)) {
        $sql .= ' AND blood_group = ?';
        $params[] = $bloodGroup;
    }

    if ($district !== '') {
        $sql .= ' AND district = ?';
        $params[] = $district;
    }

    if ($location !== '') {
        $sql .= ' AND (district LIKE ? OR area LIKE ?)';
        $like = '%' . $location . '%';
        $params[] = $like;
        $params[] = $like;
    }

    if ($availableOnly) {
        $sql .= " AND availability_status = 'Available'";
    }

    if ($verifiedOnly) {
        $sql .= ' AND is_verified = 1';
    }

    $sql .= "
        ORDER BY
            FIELD(availability_status, 'Available', 'Not Available (Cooldown)', 'Unavailable'),
            is_verified DESC,
            full_name ASC
        LIMIT 60
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $donors = [];
    foreach ($rows as $row) {
        $cooldown = evaluate_donor_cooldown($row['last_donation_date'], $row['availability_status']);
        $row['availability_status'] = $cooldown['status'];
        $row['days_remaining']      = $cooldown['days_remaining'];
        $row['next_eligible_date']  = $cooldown['next_eligible_date'];
        $donors[] = $row;
    }

    echo json_encode([
        'success' => true,
        'count'   => count($donors),
        'donors'  => $donors,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Failed to query donors.',
    ]);
}
