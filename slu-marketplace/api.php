<?php
// AJAX endpoints. Each action loads its controller and dispatches.
require_once __DIR__ . '/includes/functions.php';

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'messages_send':
        require_once __DIR__ . '/controllers/MessageController.php';
        MessageController::send();
        break;
    case 'messages_fetch':
        require_once __DIR__ . '/controllers/MessageController.php';
        MessageController::fetch();
        break;
    case 'messages_poll':
        $me = current_user();
        if (!$me) {
            json_response(['ok' => false, 'error' => 'Login required'], 401);
        }

        $listingId = (int)($_GET['listing_id'] ?? 0);
        $peerId    = (int)($_GET['peer_id'] ?? 0);
        $afterId   = (int)($_GET['after_id'] ?? 0);
        $myId      = (int)$me['user_id'];

        if ($listingId <= 0 || $peerId <= 0) {
            json_response(['ok' => false, 'error' => 'Invalid thread parameters'], 400);
        }

        $stmt = db()->prepare(
            'SELECT m.message_id, m.sender_id, m.receiver_id, m.listing_id, m.body, m.is_read, m.created_at,
                    u.full_name AS sender_name
             FROM messages m
             JOIN users u ON u.user_id = m.sender_id
             WHERE m.listing_id = ?
               AND m.message_id > ?
               AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
             ORDER BY m.message_id ASC
             LIMIT 50'
        );
        $stmt->execute([$listingId, $afterId, $myId, $peerId, $peerId, $myId]);
        $rows = $stmt->fetchAll();

        $mark = db()->prepare(
            'UPDATE messages SET is_read = 1
             WHERE listing_id = ? AND receiver_id = ? AND sender_id = ? AND message_id > ? AND is_read = 0'
        );
        $mark->execute([$listingId, $myId, $peerId, $afterId]);

        json_response(['ok' => true, 'messages' => $rows]);
        break;

    case 'listings_poll':
        $afterId = (int)($_GET['after_id'] ?? 0);

        $newStmt = db()->prepare(
            'SELECT l.listing_id, l.seller_id, l.title, l.price, l.category, l.condition,
                    l.course_code, l.department, l.status, l.image_path, l.created_at,
                    u.full_name AS seller_name
             FROM listings l
             JOIN users u ON u.user_id = l.seller_id
             WHERE l.listing_id > ? AND l.status != "removed"
             ORDER BY l.listing_id ASC
             LIMIT 30'
        );
        $newStmt->execute([$afterId]);
        $newListings = $newStmt->fetchAll();

        $snapStmt = db()->query(
            'SELECT l.listing_id, l.seller_id, l.title, l.price, l.category, l.condition,
                    l.course_code, l.department, l.status, l.image_path, l.created_at,
                    u.full_name AS seller_name
             FROM listings l
             JOIN users u ON u.user_id = l.seller_id
             ORDER BY l.listing_id DESC
             LIMIT 100'
        );
        $snapshots = $snapStmt->fetchAll();

        $statuses = array_map(
            static fn(array $row): array => [
                'listing_id' => (int)$row['listing_id'],
                'status'     => (string)$row['status'],
            ],
            $snapshots
        );

        $deletedIds = [];
        $visibleRaw = trim((string)($_GET['visible_ids'] ?? ''));
        if ($visibleRaw !== '') {
            $visibleIds = array_values(array_unique(array_filter(
                array_map('intval', explode(',', $visibleRaw)),
                static fn(int $id): bool => $id > 0
            )));
            if ($visibleIds) {
                $placeholders = implode(',', array_fill(0, count($visibleIds), '?'));
                $checkStmt = db()->prepare(
                    "SELECT listing_id, status FROM listings WHERE listing_id IN ($placeholders)"
                );
                $checkStmt->execute($visibleIds);
                $foundMap = [];
                foreach ($checkStmt->fetchAll() as $r) {
                    $foundMap[(int)$r['listing_id']] = (string)$r['status'];
                }
                foreach ($visibleIds as $vid) {
                    if (!isset($foundMap[$vid]) || $foundMap[$vid] === 'removed') {
                        $deletedIds[] = $vid;
                    }
                }
            }
        }

        json_response([
            'ok'          => true,
            'listings'    => $newListings,
            'snapshots'   => $snapshots,
            'statuses'    => $statuses,
            'deleted_ids' => $deletedIds,
        ]);
        break;

	case 'unread_count':
        $me = current_user();
        if (!$me) {
            json_response(['ok' => false, 'unread' => 0], 401);
        }

        $stmt = db()->prepare(
            'SELECT COUNT(*)
             FROM messages m
             JOIN listings l ON l.listing_id = m.listing_id
             WHERE m.receiver_id = ?
               AND m.is_read = 0
               AND l.status != "removed"'
        );
        $stmt->execute([(int)$me['user_id']]);
        $unread = (int)$stmt->fetchColumn();

        json_response(['ok' => true, 'unread' => $unread]);
        break;
        
    case 'listing_status':
        $listingId = (int)($_GET['listing_id'] ?? 0);
        if ($listingId <= 0) {
            json_response(['ok' => false, 'error' => 'Invalid listing ID'], 400);
        }

        $stmt = db()->prepare(
            'SELECT l.listing_id, l.status, l.price,
                    t.transaction_id, t.buyer_id, t.seller_id,
                    t.agreed_price, t.meetup_location, t.status AS tx_status,
                    bu.full_name AS buyer_name,
                    su.full_name AS seller_name
             FROM listings l
             LEFT JOIN transactions t
               ON t.listing_id = l.listing_id AND t.status IN ("pending", "completed")
             LEFT JOIN users bu ON bu.user_id = t.buyer_id
             LEFT JOIN users su ON su.user_id = t.seller_id
             WHERE l.listing_id = ?
             ORDER BY t.transaction_id DESC
             LIMIT 1'
        );
        $stmt->execute([$listingId]);
        $row = $stmt->fetch();
        if (!$row) {
            json_response(['ok' => false, 'error' => 'Listing not found'], 404);
        }

        json_response(['ok' => true, 'data' => $row]);
        break;

    case 'tx_propose':
        require_once __DIR__ . '/controllers/TransactionController.php';
        TransactionController::propose();
        break;
    case 'tx_update':
        require_once __DIR__ . '/controllers/TransactionController.php';
        TransactionController::update();
        break;
    case 'tx_complete':
        require_once __DIR__ . '/controllers/TransactionController.php';
        TransactionController::complete();
        break;
    case 'tx_cancel':
        require_once __DIR__ . '/controllers/TransactionController.php';
        TransactionController::cancel();
        break;
    default:
        json_response(['ok' => false, 'error' => 'Unknown action'], 404);
}