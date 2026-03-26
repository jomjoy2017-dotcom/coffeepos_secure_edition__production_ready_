<?php
require 'config.php';
if(isLoggedIn()) { header('Location: index.php'); exit; }

$msg = $_GET['msg'] ?? '';
$error = '';
if($msg === 'timeout') $error = 'เซสชั่นหมดอายุ กรุณาเข้าสู่ระบบใหม่';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        die("CSRF Token Invalid");
    }
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $ip = $_SERVER['REMOTE_ADDR'];

    $stmt = $pdo->prepare("SELECT attempts, last_attempt FROM login_attempts WHERE ip_address = ? AND username = ?");
    $stmt->execute([$ip, $username]);
    $attempt = $stmt->fetch();

    if ($attempt && $attempt['attempts'] >= 5 && (time() - strtotime($attempt['last_attempt'])) < 900) {
        $error = "บัญชีนี้ถูกระงับชั่วคราวเนื่องจากพยายามเข้าระบบผิดพลาดเกินกำหนด กรุณารอ 15 นาที";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status != 'inactive'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if($user && password_verify($password, $user['password'])) {
            if($user['status'] === 'pending') {
                $error = "บัญชีของคุณยังไม่ได้รับการอนุมัติ กรุณาติดต่อผู้ดูแลระบบ";
            } else {
                $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND username = ?")->execute([$ip, $username]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                header('Location: index.php');
                exit;
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, username, attempts, last_attempt) VALUES (?, ?, 1, CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = CURRENT_TIMESTAMP");
            $stmt->execute([$ip, $username]);
            $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="d-flex align-items-center justify-content-center vh-100">
    <div class="card p-4 shadow-sm" style="width: 100%; max-width: 400px;">
        <h3 class="text-center mb-4">☕ CoffeePOS</h3>
        <?php if(!empty($error)) echo "<div class='alert alert-danger'>".e($error)."</div>"; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <div class="mb-3">
                <label class="form-label">ชื่อผู้ใช้งาน</label>
                <input type="text" name="username" class="form-control" required autocomplete="username">
            </div>
            <div class="mb-3">
                <label class="form-label">รหัสผ่าน</label>
                <input type="password" name="password" class="form-control" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary w-100">เข้าสู่ระบบ</button>
            <div class="text-center mt-3">
                <a href="register.php" class="text-decoration-none">สมัครสมาชิกใหม่</a>
            </div>
        </form>
    </div>
</body>
</html>