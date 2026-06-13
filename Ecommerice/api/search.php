<?php
/* AJAX Search Suggestions REST Controller */
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

try {
    // Search products matching keywords, joining with primary images
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.price, p.flash_sale, p.discount_price, 
               (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) as image_path
        FROM products p
        WHERE p.title LIKE ? OR p.description LIKE ?
        LIMIT 6
    ");
    
    $searchTerm = "%{$query}%";
    $stmt->execute([$searchTerm, $searchTerm]);
    $results = $stmt->fetchAll();

    $output = [];
    foreach ($results as $p) {
        $price = $p['flash_sale'] ? $p['discount_price'] : $p['price'];
        $img = $p['image_path'] ?? 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=80';
        
        $output[] = [
            'id' => (int)$p['id'],
            'title' => $p['title'],
            'price' => (float)$price,
            'image' => $img
        ];
    }

    echo json_encode($output);
} catch (\PDOException $e) {
    echo json_encode([]);
}
?>
