<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();

header('Content-Type: application/json; charset=UTF-8');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized']);
    exit;
}

$stmt = db()->prepare('SELECT COUNT(*) AS total_tx FROM transactions WHERE sender_id = ? OR receiver_id = ?');
$stmt->bind_param('ii', $user['id'], $user['id']);
$stmt->execute();
$totalTx = (int) ($stmt->get_result()->fetch_assoc()['total_tx'] ?? 0);

echo json_encode([
    'ok' => true,
    'balance' => number_format((float) $user['balance'], 2),
    'balanceText' => 'Rs ' . number_format((float) $user['balance'], 2),
    'totalTx' => $totalTx,
    'updatedAt' => date('H:i:s'),
]);
