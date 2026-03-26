<?php
require 'config.php';
if(!isAdmin()) { header('Location: login.php'); exit; }
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หลังบ้าน | CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="d-flex flex-column flex-md-row">
        <div class="sidebar w-md-25">
            <h3 class="text-center mb-4">⚙️ ผู้ดูแลระบบ</h3>
            <ul class="nav flex-column">
                <li class="nav-item mb-2"><a class="btn btn-outline-primary w-100" href="pos.php">🛒 หน้าร้าน POS</a></li>
                <li class="nav-item mb-2"><a class="btn btn-primary w-100" href="admin_products.php">📦 จัดการคลังสินค้า</a></li>
                <li class="nav-item mb-2"><a class="btn btn-primary w-100" href="admin_reports.php">📊 รายงานการขาย</a></li>
                <li class="nav-item mb-2"><a class="btn btn-primary w-100" href="admin_users.php">👥 จัดการพนักงาน</a></li>
                <li class="nav-item mt-4">
                    <form action="logout.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <button type="submit" class="btn btn-danger w-100">ออกจากระบบ</button>
                    </form>
                </li>
            </ul>
        </div>
        <div class="w-md-75 p-4 p-md-5">
            <h2>ยินดีต้อนรับสู่ระบบจัดการหลังบ้าน</h2>
            <p>กรุณาเลือกเมนูทางด้านซ้ายเพื่อจัดการร้านกาแฟของคุณ</p>
            <div class="alert alert-info mt-4">
                <strong>ความปลอดภัย:</strong> บัญชีผู้ดูแลระบบได้รับการปกป้องโดยระบบป้องกันการสุ่มรหัสผ่าน (Anti-Brute Force) และการล็อค Session
            </div>
        </div>
    </div>
</body>
</html>