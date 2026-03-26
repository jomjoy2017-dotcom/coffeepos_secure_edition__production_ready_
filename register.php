<?php
require 'config.php';
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) die("CSRF Token Invalid");
    
    $username = trim($_POST['username']);
    $name = trim($_POST['name']);
    $surname = trim($_POST['surname']);
    $phone = trim($_POST['phone']);
    $password_raw = $_POST['password'];
    
    $error = null;
    if(!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
        $error = "ชื่อผู้ใช้ต้องเป็นอังกฤษ/ตัวเลข/ขีดล่าง 4-20 ตัวอักษร";
    } elseif(!preg_match('/^[0-9]{9,10}$/', $phone)) {
        $error = "เบอร์โทรศัพท์ต้องเป็นตัวเลข 9-10 หลัก";
    } elseif(!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d\w\W]{8,}$/', $password_raw)) {
        $error = "รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร และประกอบด้วยพิมพ์เล็ก พิมพ์ใหญ่ และตัวเลข";
    }
    
    if(!$error) {
        $password = password_hash($password_raw, PASSWORD_BCRYPT, ['cost' => 12]);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, status, name, surname, phone) VALUES (?, ?, 'member', 'pending', ?, ?, ?)");
            $stmt->execute([$username, $password, $name, $surname, $phone]);
            echo "<script>alert('สมัครสมาชิกสำเร็จ กรุณารอผู้ดูแลระบบอนุมัติ'); window.location='login.php';</script>";
            exit;
        } catch(PDOException $e) {
            if($e->getCode() == 23000) {
                $error = "ชื่อผู้ใช้หรือเบอร์โทรศัพท์นี้ถูกใช้งานแล้ว";
            } else {
                error_log("Registration Error: " . $e->getMessage());
                $error = "เกิดข้อผิดพลาดในการลงทะเบียน โปรดลองใหม่";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก | CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="d-flex align-items-center justify-content-center vh-100">
    <div class="card p-4 shadow-sm" style="width: 100%; max-width: 500px;">
        <h3 class="text-center mb-4">📝 สมัครสมาชิกใหม่</h3>
        <?php if(!empty($error)) echo "<div class='alert alert-danger'>".e($error)."</div>"; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <div class="row mb-3">
                <div class="col"><input type="text" name="name" class="form-control" placeholder="ชื่อ" required></div>
                <div class="col"><input type="text" name="surname" class="form-control" placeholder="นามสกุล" required></div>
            </div>
            <div class="mb-3"><input type="text" name="phone" class="form-control" placeholder="เบอร์โทรศัพท์ 9-10 หลัก" required></div>
            <div class="mb-3"><input type="text" name="username" class="form-control" placeholder="ชื่อผู้ใช้งาน" required autocomplete="off"></div>
            <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="รหัสผ่าน (ตัวพิมพ์ใหญ่, เล็ก, ตัวเลข, ขั้นต่ำ 8 ตัว)" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary w-100">ลงทะเบียน</button>
            <a href="login.php" class="btn btn-outline-secondary w-100 mt-2">กลับไปหน้าเข้าสู่ระบบ</a>
        </form>
    </div>
</body>
</html>