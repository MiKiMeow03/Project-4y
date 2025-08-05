<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';
session_start();

// ตรวจสอบสิทธิ์แอดมิน
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] !== "admin") {
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
}

switch ($action) {
    case 'dashboard_stats':
        getDashboardStats();
        break;
    case 'get_orders':
        getOrders();
        break;
    case 'get_preorders':
        getPreOrders();
        break;
    case 'get_products':
        getProducts();
        break;
    case 'get_customers':
        getCustomers();
        break;
    case 'update_order_status':
        updateOrderStatus($input);
        break;
    case 'update_preorder_status':
        updatePreOrderStatus($input);
        break;
    case 'toggle_product_status':
        toggleProductStatus($input);
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}

function getDashboardStats() {
    global $pdo;
    
    try {
        // นับคำสั่งซื้อทั้งหมด
        $stmt = $pdo->query("SELECT COUNT(*) as total_orders FROM orders");
        $totalOrders = $stmt->fetch()['total_orders'];
        
        // นับการจองล่วงหน้าทั้งหมด
        $stmt = $pdo->query("SELECT COUNT(*) as total_preorders FROM pre_orders");
        $totalPreOrders = $stmt->fetch()['total_preorders'];
        
        // นับลูกค้าทั้งหมด
        $stmt = $pdo->query("SELECT COUNT(*) as total_customers FROM customers");
        $totalCustomers = $stmt->fetch()['total_customers'];
        
        // คำนวณรายได้รวม
        $stmt = $pdo->query("SELECT 
            (SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE status = 'completed') + 
            (SELECT COALESCE(SUM(total_price), 0) FROM pre_orders WHERE status = 'completed') 
            as total_revenue");
        $totalRevenue = $stmt->fetch()['total_revenue'];
        
        echo json_encode([
            'total_orders' => $totalOrders,
            'total_preorders' => $totalPreOrders,
            'total_customers' => $totalCustomers,
            'total_revenue' => number_format($totalRevenue, 2)
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getOrders() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
        $orders = $stmt->fetchAll();
        echo json_encode($orders);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getPreOrders() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT po.*, CONCAT(c.first_name, ' ', c.last_name) as customer_name
            FROM pre_orders po 
            LEFT JOIN customers c ON po.cus_id = c.cus_id 
            ORDER BY po.pre_datetime DESC
        ");
        $preorders = $stmt->fetchAll();
        echo json_encode($preorders);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getProducts() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT p.*, c.cat_name 
            FROM products p 
            LEFT JOIN categories c ON p.cat_id = c.cat_id 
            ORDER BY p.pro_name
        ");
        $products = $stmt->fetchAll();
        echo json_encode($products);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function getCustomers() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM customers ORDER BY created_at DESC");
        $customers = $stmt->fetchAll();
        echo json_encode($customers);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
}

function updateOrderStatus($input) {
    global $pdo;
    
    $orderId = $input['order_id'];
    $status = $input['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$status, $orderId]);
        
        echo json_encode(['success' => true, 'message' => 'อัปเดตสถานะเรียบร้อย']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
    }
}

function updatePreOrderStatus($input) {
    global $pdo;
    
    $preId = $input['pre_id'];
    $status = $input['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE pre_orders SET status = ? WHERE pre_id = ?");
        $stmt->execute([$status, $preId]);
        
        echo json_encode(['success' => true, 'message' => 'อัปเดตสถานะเรียบร้อย']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
    }
}

function toggleProductStatus($input) {
    global $pdo;
    
    $proId = $input['pro_id'];
    $isAvailable = $input['is_available'] ? 1 : 0;
    
    try {
        $stmt = $pdo->prepare("UPDATE products SET is_available = ? WHERE pro_id = ?");
        $stmt->execute([$isAvailable, $proId]);
        
        echo json_encode(['success' => true, 'message' => 'อัปเดตสถานะสินค้าเรียบร้อย']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
    }
}
?>