<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $customer_name = $input['customer_name'] ?? '';
    $customer_phone = $input['customer_phone'] ?? '';
    $items = $input['items'] ?? [];
    $total_price = floatval($input['total_price'] ?? 0);
    $order_type = $input['order_type'] ?? 'pickup';
    
    // ตรวจสอบข้อมูล
    if (empty($customer_name) || empty($customer_phone) || empty($items) || $total_price <= 0) {
        echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน']);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        // สร้างคำสั่งซื้อหลัก
        $stmt = $pdo->prepare("INSERT INTO orders (customer_name, customer_phone, total_price, order_type, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$customer_name, $customer_phone, $total_price, $order_type]);
        $orderId = $pdo->lastInsertId();
        
        // เพิ่มรายละเอียดสินค้า
        $stmt = $pdo->prepare("INSERT INTO order_details (order_id, pro_id, quantity, price_per_unit) VALUES (?, ?, ?, ?)");
        
        foreach ($items as $item) {
            // ดึงข้อมูลสินค้าจากฐานข้อมูล
            $productStmt = $pdo->prepare("SELECT pro_id, pro_price FROM products WHERE pro_name = ?");
            $productStmt->execute([$item['name']]);
            $product = $productStmt->fetch();
            
            if ($product) {
                $stmt->execute([$orderId, $product['pro_id'], $item['quantity'], $product['pro_price']]);
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'order_id' => 'ORD-' . str_pad($orderId, 6, '0', STR_PAD_LEFT),
            'message' => 'บันทึกคำสั่งซื้อเรียบร้อยแล้ว'
        ]);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'การบันทึกผิดพลาด: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>