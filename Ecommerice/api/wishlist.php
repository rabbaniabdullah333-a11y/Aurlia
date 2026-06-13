<?php
/* AJAX Wishlist Toggle REST Controller */
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$action = $_GET['action'] ?? 'toggle';

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product selected.']);
    exit;
}

// Ensure session exists
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

if (isLoggedIn()) {
    $userId = $_SESSION['user_id'];
    
    // Check if item is already in database wishlist
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Remove it
        $stmtDelete = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmtDelete->execute([$userId, $productId]);
        $status = 'removed';
        $message = 'Removed from Wishlist.';
    } else {
        // Insert it
        $stmtInsert = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmtInsert->execute([$userId, $productId]);
        $status = 'added';
        $message = 'Added to Wishlist.';
    }

    // Get current total wishlist count for user
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmtCount->execute([$userId]);
    $wishlistCount = $stmtCount->fetchColumn();

    echo json_encode([
        'success' => true,
        'status' => $status,
        'message' => $message,
        'wishlist_count' => $wishlistCount
    ]);
} else {
    // Guest User - store in session array
    $idx = array_search($productId, $_SESSION['wishlist']);
    
    if ($idx !== false) {
        unset($_SESSION['wishlist'][$idx]);
        $_SESSION['wishlist'] = array_values($_SESSION['wishlist']); // reindex
        $status = 'removed';
        $message = 'Removed from Wishlist.';
    } else {
        $_SESSION['wishlist'][] = $productId;
        $status = 'added';
        $message = 'Added to Wishlist.';
    }

    $wishlistCount = count($_SESSION['wishlist']);

    echo json_encode([
        'success' => true,
        'status' => $status,
        'message' => $message,
        'wishlist_count' => $wishlistCount
    ]);
}
?>
