<?php
/* AJAX Cart & Quick View REST Controller */
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Initialize session cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'add':
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
        $color = isset($_POST['color']) ? trim(strip_tags($_POST['color'])) : 'Default';
        $size = isset($_POST['size']) ? trim(strip_tags($_POST['size'])) : 'OS';

        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product selected.']);
            exit;
        }

        // Fetch product from DB to verify stock and price
        $stmt = $pdo->prepare("SELECT title, price, stock, flash_sale, discount_price FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found.']);
            exit;
        }

        if ($product['stock'] < $quantity) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock available. Only ' . $product['stock'] . ' left.']);
            exit;
        }

        $cartKey = "{$productId}_{$color}_{$size}";
        $price = $product['flash_sale'] ? $product['discount_price'] : $product['price'];

        if (isset($_SESSION['cart'][$cartKey])) {
            $_SESSION['cart'][$cartKey]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$cartKey] = [
                'product_id' => $productId,
                'title' => $product['title'],
                'price' => (float)$price,
                'quantity' => $quantity,
                'color' => $color,
                'size' => $size
            ];
        }

        $cartCount = 0;
        foreach ($_SESSION['cart'] as $item) {
            $cartCount += $item['quantity'];
        }

        echo json_encode([
            'success' => true,
            'message' => 'Added to cart successfully.',
            'cart_count' => $cartCount
        ]);
        break;

    case 'remove':
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $color = isset($_POST['color']) ? trim(strip_tags($_POST['color'])) : 'Default';
        $size = isset($_POST['size']) ? trim(strip_tags($_POST['size'])) : 'OS';

        $cartKey = "{$productId}_{$color}_{$size}";

        if (isset($_SESSION['cart'][$cartKey])) {
            unset($_SESSION['cart'][$cartKey]);
            
            $cartCount = 0;
            foreach ($_SESSION['cart'] as $item) {
                $cartCount += $item['quantity'];
            }

            echo json_encode([
                'success' => true,
                'message' => 'Item removed from cart.',
                'cart_count' => $cartCount
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Item not found in cart.']);
        }
        break;

    case 'update':
        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
        $color = isset($_POST['color']) ? trim(strip_tags($_POST['color'])) : 'Default';
        $size = isset($_POST['size']) ? trim(strip_tags($_POST['size'])) : 'OS';

        $cartKey = "{$productId}_{$color}_{$size}";

        if ($quantity <= 0) {
            unset($_SESSION['cart'][$cartKey]);
            $msg = 'Item removed from cart.';
        } else {
            // Check stock limit
            $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $stock = $stmt->fetchColumn();

            if ($stock < $quantity) {
                echo json_encode(['success' => false, 'message' => "Insufficient stock. Only {$stock} available."]);
                exit;
            }

            if (isset($_SESSION['cart'][$cartKey])) {
                $_SESSION['cart'][$cartKey]['quantity'] = $quantity;
                $msg = 'Cart quantity updated.';
            } else {
                echo json_encode(['success' => false, 'message' => 'Item not in cart.']);
                exit;
            }
        }

        $cartCount = 0;
        $subtotal = 0;
        foreach ($_SESSION['cart'] as $item) {
            $cartCount += $item['quantity'];
            $subtotal += ($item['price'] * $item['quantity']);
        }

        echo json_encode([
            'success' => true,
            'message' => $msg,
            'cart_count' => $cartCount,
            'subtotal' => $subtotal
        ]);
        break;

    case 'quickview':
        $productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
        if ($productId <= 0) {
            echo json_encode(['error' => 'Invalid product ID.']);
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT p.*, c.name as category 
            FROM products p
            JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            echo json_encode(['error' => 'Product not found.']);
            exit;
        }

        // Fetch additional images
        $stmtImg = $pdo->prepare("SELECT image_path, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC");
        $stmtImg->execute([$productId]);
        $images = $stmtImg->fetchAll(PDO::FETCH_COLUMN);

        if (empty($images)) {
            // Fallback default image placeholder if missing
            $images = ['https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80'];
        }

        $product['images'] = $images;
        $product['specifications'] = json_decode($product['specifications'] ?? '{}');

        echo json_encode($product);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action endpoint.']);
        break;
}
?>
