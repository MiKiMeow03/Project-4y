<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_cart_data':
        getCartData();
        break;
    case 'submit_preorder':
        submitPreOrder();
        break;
    case 'get_customer':
        getCustomer();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}

function getCartData() {
    global $pdo;
    
    $cart = json_decode($_POST['cart'] ?? '[]', true);
    $response = ['items' => [], 'total' => 0];
    
    if (empty($cart)) {
        echo json_encode($response);
        return;
    }

    $productIds = array_column($cart, 'id');
    $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
    
    try {
        $stmt = $pdo->prepare("SELECT pro_id, pro_name, pro_price FROM products WHERE pro_id IN ($placeholders)");
        $stmt->execute($productIds);
        $products = $stmt->fetchAll();
        
        $total = 0;
        foreach ($cart as $cartItem) {
            foreach ($products as $product) {
                if ($product['pro_id'] == $cartItem['id']) {
                    $item = [
                        'id' => 'PROD-' . str_pad($product['pro_id'], 3, '0', STR_PAD_LEFT),
                        'name' => $product['pro_name'],
                        'quantity' => $cartItem['quantity'],
                        'price_per_unit' => floatval($product['pro_price']),
                        'total_price' => floatval($product['pro_price']) * $cartItem['quantity']
                    ];
                    $response['items'][] = $item;
                    $total += $item['total_price'];
                    break;
                }
            }
        }
        
        $response['total'] = $total;
        echo json_encode($response);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getCustomer() {
    global $pdo;
    
    $customerId = $_GET['customer_id'] ?? '19';
    
    try {
        $stmt = $pdo->prepare("SELECT cus_id, first_name, last_name FROM customers WHERE cus_id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if ($customer) {
            echo json_encode([
                'customer_id' => 'CUS-' . str_pad($customer['cus_id'], 4, '0', STR_PAD_LEFT),
                'name' => $customer['first_name'] . ' ' . $customer['last_name']
            ]);
        } else {
          
            echo json_encode([
                'customer_id' => 'CUS-0019',
                'name' => 'เพชรลดา พรมลี'
            ]);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function submitPreOrder() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $customerId = 19; 
    $preDateTime = $input['pickup_date'] . ' ' . $input['pickup_time'];
    $totalPrice = floatval($input['total_price']);
    $items = $input['items'];
    
    try {
        $pdo->beginTransaction();
        
        // สร้าง pre-order หลัก
        $stmt = $pdo->prepare("INSERT INTO pre_orders (cus_id, pre_datetime, total_price, status) VALUES (?, ?, ?, 'pending')");
        $stmt->execute([$customerId, $preDateTime, $totalPrice]);
        $preOrderId = $pdo->lastInsertId();
        
        // เพิ่มรายละเอียดสินค้า
        $stmt = $pdo->prepare("INSERT INTO pre_order_details (pre_id, pro_id, quantity, price_per_unit) VALUES (?, ?, ?, ?)");
        
        foreach ($items as $item) {
            $productId = intval(str_replace('PROD-', '', $item['id']));
            $stmt->execute([$preOrderId, $productId, $item['quantity'], $item['price_per_unit']]);
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'pre_order_id' => 'PO-' . str_pad($preOrderId, 7, '0', STR_PAD_LEFT),
            'message' => 'บันทึกการจองเรียบร้อยแล้ว'
        ]);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['error' => 'การบันทึกผิดพลาด: ' . $e->getMessage()]);
    }
}
?>