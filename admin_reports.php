<?php
require 'config.php';
if(!isAdmin()) { header('Location: login.php'); exit; }

$allowed_types = [
    'day' => "DATE(created_at)",
    'month' => "DATE_FORMAT(created_at, '%Y-%m')",
    'year' => "YEAR(created_at)"
];
$type = $_GET['type'] ?? 'day';
if(!array_key_exists($type, $allowed_types)) { $type = 'day'; }
$groupBy = $allowed_types[$type];

$stmt = $pdo->query("SELECT $groupBy as d, SUM(total_amount) as total, SUM(discount_percent) as dist, SUM(final_amount) as final, SUM(profit) as profit FROM orders GROUP BY d ORDER BY d DESC");
$reports = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงานการขาย | CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>
<div class="container mt-4">
    <div class="d-flex flex-column flex-md-row justify-content-between mb-4">
        <h3 class="mb-3 mb-md-0">📊 รายงานยอดขายและกำไรขาดทุน</h3>
        <div class="btn-group d-flex flex-wrap">
            <a href="?type=day" class="btn <?= $type=='day' ? 'btn-info' : 'btn-outline-info' ?>">รายวัน</a>
            <a href="?type=month" class="btn <?= $type=='month' ? 'btn-info' : 'btn-outline-info' ?>">รายเดือน</a>
            <a href="?type=year" class="btn <?= $type=='year' ? 'btn-info' : 'btn-outline-info' ?>">รายปี</a>
            <button class="btn btn-primary" onclick="printReport()">🖨️ PDF</button>
            <a href="admin_dashboard.php" class="btn btn-secondary">กลับ</a>
        </div>
    </div>
    <div id="report-area" class="card p-4">
        <h4 class="text-center mb-4">รายงานการขาย (ประเภท: <?= e($type) ?>)</h4>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr><th>ช่วงเวลา</th><th class="text-end">ยอดขายรวม</th><th class="text-end">หลังหักส่วนลด</th><th class="text-end">กำไร/ขาดทุน (บาท)</th></tr>
                </thead>
                <tbody>
                    <?php foreach($reports as $r): ?>
                    <tr>
                        <td><?= e($r['d']) ?></td>
                        <td class="text-end"><?= number_format($r['total'], 2) ?></td>
                        <td class="text-end"><?= number_format($r['final'], 2) ?></td>
                        <td class="text-end <?= $r['profit'] >= 0 ? 'text-success' : 'text-danger' ?>">
                            <strong><?= number_format($r['profit'], 2) ?></strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($reports)): ?>
                    <tr><td colspan="4" class="text-center">ไม่มีข้อมูลการขาย</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
function printReport() {
    var element = document.getElementById('report-area');
    html2pdf(element, {
        margin: 10,
        filename: 'report_<?= e($type) ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    });
}
</script>
</body>
</html>