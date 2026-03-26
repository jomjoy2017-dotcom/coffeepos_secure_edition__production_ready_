<?php
require 'config.php';
if(!isLoggedIn()) { die('Unauthorized Access'); }
if(empty($_GET['token'])) die('Invalid Receipt Request');
$token = $_GET['token'];

$stmt = $pdo->prepare("SELECT * FROM orders WHERE token = ?");
$stmt->execute([$token]);
$order = $stmt->fetch();
if(!$order) die('Receipt not found.');

if(!isAdmin() && $order['staff_id'] !== $_SESSION['user_id']) {
    die('Access Denied. You do not have permission to view this receipt.');
}

$stmt = $pdo->prepare("SELECT i.*, p.name FROM order_items i JOIN products p ON i.product_id = p.id WHERE i.order_id = ?");
$stmt->execute([$order['id']]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบเสร็จรับเงิน #<?= e($order['id']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>
    <div class="container mt-5">
        <div class="text-center mb-3 d-print-none">
            <button class="btn btn-primary" onclick="generatePDF()">🖨️ สั่งปริ้น PDF</button>
            <button class="btn btn-secondary" onclick="window.close()">❌ ปิดหน้าต่าง</button>
        </div>
        <div id="receipt-print" class="card p-4 mx-auto" style="max-width: 400px; border: 1px dashed #ccc;">
            <h3 class="text-center">☕ CoffeePOS</h3>
            <p class="text-center">ใบเสร็จรับเงิน #<?= sprintf("%05d", e($order['id'])) ?></p>
            <p class="text-center"><small><?= e($order['created_at']) ?></small></p>
            <hr>
            <table class="table table-sm table-borderless">
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th class="text-end">จำนวน</th>
                        <th class="text-end">ราคา</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $i): ?>
                    <tr>
                        <td class="text-truncate" style="max-width: 150px;"><?= e($i['name']) ?></td>
                        <td class="text-end"><?= e($i['qty']) ?></td>
                        <td class="text-end"><?= number_format($i['price'] * $i['qty'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <hr>
            <div class="d-flex justify-content-between">
                <span>ยอดรวมก่อนลด:</span>
                <span><?= number_format($order['total_amount'], 2) ?> ฿</span>
            </div>
            <div class="d-flex justify-content-between text-danger">
                <span>ส่วนลด (<?= e($order['discount_percent']) ?>%):</span>
                <span>-<?= number_format($order['total_amount'] - $order['final_amount'], 2) ?> ฿</span>
            </div>
            <h5 class="d-flex justify-content-between mt-2">
                <span>ยอดสุทธิ:</span>
                <strong><?= number_format($order['final_amount'], 2) ?> ฿</strong>
            </h5>
            <hr>
            <p class="text-center mt-3 mb-0">ขอบคุณที่ใช้บริการค่ะ/ครับ</p>
        </div>
    </div>
    <script>
        function generatePDF() {
            var element = document.getElementById('receipt-print');
            html2pdf(element, {
                margin: 5,
                filename: 'receipt_<?= e($order['id']) ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: [80, 150], orientation: 'portrait' }
            });
        }
    </script>
</body>
</html>