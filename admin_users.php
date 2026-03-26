<?php
require 'config.php';
if(!isAdmin()) { header('Location: login.php'); exit; }

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) die("CSRF Token Invalid");
    if(isset($_POST['approve_id'])) {
        $stmt = $pdo->prepare("UPDATE users SET status='active' WHERE id=?");
        $stmt->execute([(int)$_POST['approve_id']]);
    } elseif(isset($_POST['delete_id'])) {
        // Soft Delete to prevent foreign key constraint issues in orders table
        $stmt = $pdo->prepare("UPDATE users SET status='inactive' WHERE id=? AND role != 'admin'");
        $stmt->execute([(int)$_POST['delete_id']]);
    }
    header('Location: admin_users.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM users WHERE role='member' ORDER BY id DESC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการพนักงาน | CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container mt-4">
    <div class="d-flex justify-content-between mb-3">
        <h3>👥 จัดการพนักงานและสมาชิก</h3>
        <a href="admin_dashboard.php" class="btn btn-secondary">กลับหน้าหลัก</a>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered bg-white">
            <thead><tr><th>ชื่อ-นามสกุล</th><th>ชื่อผู้ใช้งาน</th><th>เบอร์โทร</th><th>แต้มสะสม</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?> <?= e($u['surname']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><?= e($u['phone']) ?></td>
                    <td><?= e($u['points']) ?></td>
                    <td>
                        <?php if($u['status'] === 'active'): ?>
                            <span class="badge bg-success">ใช้งานได้</span>
                        <?php elseif($u['status'] === 'inactive'): ?>
                            <span class="badge bg-secondary">ถูกระงับ</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">รออนุมัติ</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <?php if($u['status'] === 'pending' || $u['status'] === 'inactive'): ?>
                                <input type="hidden" name="approve_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-success">อนุมัติ/ปลดล็อค</button>
                            <?php else: ?>
                                <input type="hidden" name="delete_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('ระงับการใช้งานบัญชีนี้หรือไม่?');">ระงับ</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>