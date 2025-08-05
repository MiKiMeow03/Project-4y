<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $stmt = $pdo->prepare("
        SELECT p.pro_id, p.pro_name, p.pro_description, p.pro_price, p.pro_image, c.cat_name
        FROM products p 
        LEFT JOIN categories c ON p.cat_id = c.cat_id 
        WHERE p.is_available = 1 
        ORDER BY c.cat_id, p.pro_name
    ");
    $stmt->execute();
    $products = $stmt->fetchAll();
    
    // ปรับ URL รูปภาพให้เป็น placeholder หากไม่มีรูป
    foreach ($products as &$product) {
        if (empty($product['pro_image']) || !file_exists($product['pro_image'])) {
            $product['pro_image'] = 'https://via.placeholder.com/300x200?text=' . urlencode($product['pro_name']);
        }
    }
    
    echo json_encode($products);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>