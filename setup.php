<?php
require 'config.php';
if(file_exists('setup.lock')) {
    die('Setup has already been completed. For security, setup.php is disabled.');
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users ( id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) UNIQUE, password VARCHAR(255), role ENUM('admin', 'member') DEFAULT 'member', status ENUM('pending', 'active', 'inactive') DEFAULT 'pending', name VARCHAR(100), surname VARCHAR(100), phone VARCHAR(20) UNIQUE, points INT DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_phone (phone) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS products ( id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(20) UNIQUE, name VARCHAR(255), description VARCHAR(255), cost_price DECIMAL(10,2), sell_price DECIMAL(10,2), stock INT, image VARCHAR(255), INDEX idx_code (code), INDEX idx_name (name) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders ( id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NULL, user_id INT NULL, total_amount DECIMAL(10,2), discount_percent DECIMAL(5,2), final_amount DECIMAL(10,2), profit DECIMAL(10,2), token VARCHAR(64) UNIQUE, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_token (token), INDEX idx_user_id (user_id), INDEX idx_staff_id (staff_id), FOREIGN KEY(staff_id) REFERENCES users(id) ON DELETE SET NULL ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items ( id INT AUTO_INCREMENT PRIMARY KEY, order_id INT, product_id INT, qty INT, price DECIMAL(10,2), cost_price DECIMAL(10,2), INDEX idx_order_id (order_id), INDEX idx_product_id (product_id), FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts ( id INT AUTO_INCREMENT PRIMARY KEY, ip_address VARCHAR(45), username VARCHAR(50), attempts INT DEFAULT 1, last_attempt DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY unique_ip_user (ip_address, username) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
    $stmt->execute();
    if($stmt->rowCount() == 0) {
        $default_password = 'Admin@' . bin2hex(random_bytes(4));
        $hash = password_hash($default_password, PASSWORD_BCRYPT, ['cost' => 12]);
        $insertStmt = $pdo->prepare("INSERT INTO users (username, password, role, status, name) VALUES (?, ?, 'admin', 'active', 'Administrator')");
        $insertStmt->execute(['admin', $hash]);
        $message = "สร้างฐานข้อมูลเสร็จสมบูรณ์<br>บัญชีผู้ดูแลระบบ:<br>Username: <b>admin</b><br>Password: <b>$default_password</b><br><br><span style='color:red;'>โปรดจดบันทึกรหัสผ่านนี้และเปลี่ยนทันทีหลังเข้าสู่ระบบ!</span>";
    } else {
        $message = "ฐานข้อมูลมีอยู่แล้ว";
    }
    
    file_put_contents('setup.lock', 'LOCKED_ON_' . date('Y-m-d H:i:s'));
    @rename(__FILE__, __FILE__ . '.bak');
    echo "$message <br><br>ระบบถูกล็อคและไฟล์ setup.php ถูกเปลี่ยนชื่อเพื่อความปลอดภัยแล้ว";
} catch(PDOException $e) {
    error_log("Setup Error: " . $e->getMessage());
    die("เกิดข้อผิดพลาดในการตั้งค่าระบบ กรุณาตรวจสอบ Error Log");
}
?>