<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');
if(!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit;
}
$data = json_decode(file_get_contents('php://input'), true);

if(!$data || empty($data['cart']) || !is_array($data['cart'])) { 
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ไม่มีสินค้าในตะกร้า']); exit; 
}
if(!isset($data['csrf_token']) || !verify_csrf($data['csrf_token'])) { 
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF Token']); exit; 
}

try {
    $pdo->beginTransaction();
    
    $user_id = null;
    if(!empty($data['phone'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? AND status = 'active'");
        $stmt->execute([trim($data['phone'])]);
        $user = $stmt->fetch();
        if($user) {
            $user_id = $user['id'];
        } else {
            throw new Exception("ไม่พบเบอร์โทรศัพท์สมาชิกในระบบ หรือบัญชียังไม่อนุมัติ");
        }
    }

    $subtotal = 0;
    $total_cost = 0;
    
    foreach($data['cart'] as $item) {
        if(!isset($item['id'], $item['qty'])) {
            throw new Exception("ข้อมูลตะกร้าสินค้าไม่สมบูรณ์");
        }
        $qty = (int)$item['qty'];
        if($qty <= 0) throw new Exception("จำนวนสินค้าไม่ถูกต้อง");

        $stmt = $pdo->prepare("SELECT name, stock, cost_price, sell_price FROM products WHERE id = ? FOR UPDATE");
        $stmt->execute([(int)$item['id']]);
        $product = $stmt->fetch();
        
        if(!$product || $product['stock'] < $qty) {
            throw new Exception("สินค้า ".e($product['name'] ?? 'ไม่ทราบชื่อ')." หมดหรือสต็อกไม่เพียงพอ");
        }
        $current_sell_price = floatval($product['sell_price']);
        $subtotal += $current_sell_price * $qty;
        $total_cost += floatval($product['cost_price']) * $qty;
    }

    $discount = floatval($data['discount'] ?? 0);
    if($discount < 0 || $discount > 100) throw new Exception("ส่วนลดไม่ถูกต้อง");
    
    $final_amount = $subtotal - ($subtotal * ($discount / 100));
    $profit = $final_amount - $total_cost;
    $earned_points = floor($final_amount / 10);
    
    if($user_id !== null && $earned_points > 0) {
        $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?")->execute([$earned_points, $user_id]);
    }

    $token = bin2hex(random_bytes(32));
    $staff_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("INSERT INTO orders (staff_id, user_id, total_amount, discount_percent, final_amount, profit, token) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$staff_id, $user_id, $subtotal, $discount, $final_amount, $profit, $token]);
    $order_id = $pdo->lastInsertId();

    foreach($data['cart'] as $item) {
        $qty = (int)$item['qty'];
        $stmt = $pdo->prepare("SELECT sell_price, cost_price FROM products WHERE id = ?");
        $stmt->execute([(int)$item['id']]);
        $prices = $stmt->fetch();

        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, qty, price, cost_price) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$order_id, (int)$item['id'], $qty, $prices['sell_price'], $prices['cost_price']]);
        
        $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$qty, (int)$item['id']]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'token' => $token, 'points' => $earned_points]);
} catch(Exception $e) {
    $pdo->rollBack();
    error_log("Checkout Error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>