<?php
require 'config.php';
if(!isAdmin()) { header('Location: login.php'); exit; }

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) die("CSRF Token Invalid");

    if(isset($_POST['action']) && $_POST['action'] === 'delete') {
        $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([(int)$_POST['delete_id']]);
        $p = $stmt->fetch();
        if($p && !empty($p['image'])) {
            $safe_filename = basename($p['image']);
            $file_path = __DIR__ . "/images/" . $safe_filename;
            if(file_exists($file_path) && is_file($file_path)) {
                unlink($file_path);
            }
        }
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([(int)$_POST['delete_id']]);
        header('Location: admin_products.php');
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $desc = mb_substr(trim($_POST['description'] ?? ''), 0, 255);
    $cost = max(0, floatval($_POST['cost_price'] ?? 0));
    $price = max(0, floatval($_POST['sell_price'] ?? 0));
    $stock = max(0, intval($_POST['stock'] ?? 0));
    $image = $_POST['old_image'] ?? '';

    if(!empty($_FILES['image']['tmp_name'])) {
        if ($_FILES['image']['size'] > 2 * 1024 * 1024) die("ไฟล์มีขนาดใหญ่เกินไป");
        if(!@getimagesize($_FILES['image']['tmp_name'])) die("ไฟล์ที่อัปโหลดไม่ใช่รูปภาพจริง");

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['image']['tmp_name']);
        finfo_close($finfo);
        
        $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        
        if(in_array($mime, $allowed_mimes) && in_array($ext, $allowed_exts)) {
            $new_image = bin2hex(random_bytes(16)) . '.' . $ext;
            $target_dir = __DIR__ . '/images/';
            if(!is_dir($target_dir)) mkdir($target_dir, 0755, true);
            
            if(move_uploaded_file($_FILES['image']['tmp_name'], $target_dir . $new_image)) {
                if(!empty($image)) {
                    $old_safe = basename($image);
                    if(file_exists($target_dir . $old_safe) && is_file($target_dir . $old_safe)) {
                        unlink($target_dir . $old_safe);
                    }
                }
                $image = $new_image;
            }
        } else {
            die("ประเภทไฟล์ไม่ได้รับอนุญาต");
        }
    }

    if(!empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, cost_price=?, sell_price=?, stock=?, image=? WHERE id=?");
        $stmt->execute([$name, $desc, $cost, $price, $stock, basename($image), (int)$_POST['id']]);
    } else {
        $code = 'PRD-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        $stmt = $pdo->prepare("INSERT INTO products (code, name, description, cost_price, sell_price, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$code, $name, $desc, $cost, $price, $stock, basename($image)]);
    }
    header('Location: admin_products.php');
    exit;
}

$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$where = "";
$params = [];
if($search) {
    $where = "WHERE code LIKE :search1 OR name LIKE :search2";
    $params = [':search1' => "%{$search}%", ':search2' => "%{$search}%"];
}

$sql = "SELECT * FROM products $where ORDER BY id DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
if($search) {
    $stmt->bindValue(':search1', $params[':search1'], PDO::PARAM_STR);
    $stmt->bindValue(':search2', $params[':search2'], PDO::PARAM_STR);
}
$stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM products " . ($search ? "WHERE code LIKE ? OR name LIKE ?" : ""));
if($search) $total_stmt->execute(["%$search%", "%$search%"]); else $total_stmt->execute();
$total_rows = $total_stmt->fetchColumn();
$total_pages = max(1, ceil($total_rows / $limit));
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการคลังสินค้า | CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>
</head>
<body>
<div class="container mt-4">
    <div class="d-flex justify-content-between mb-3">
        <h3>📦 คลังสินค้า</h3>
        <a href="admin_dashboard.php" class="btn btn-secondary">กลับหน้าหลัก</a>
    </div>
    
    <div class="card p-3 mb-4">
        <form method="get" class="d-flex">
            <input type="text" name="search" class="form-control w-50 me-2" placeholder="ค้นหารหัสสินค้า หรือ ชื่อ..." value="<?= e($search) ?>">
            <button class="btn btn-primary">🔍 ค้นหา</button>
        </form>
    </div>

    <button class="btn btn-success mb-3" onclick="openModal()">+ เพิ่มสินค้าใหม่</button>

    <div class="table-responsive">
        <table class="table table-bordered bg-white">
            <thead><tr><th>รูปภาพ</th><th>รหัสสินค้า</th><th>บาร์โค้ด</th><th>ชื่อและรายละเอียด</th><th>ต้นทุน</th><th>ราคาขาย</th><th>สต็อก</th><th>จัดการ</th></tr></thead>
            <tbody>
                <?php foreach($products as $p): ?>
                <tr>
                    <td><img src="images/<?= e($p['image']) ?>" width="50" height="50" style="object-fit:cover" onerror="this.src='https://via.placeholder.com/50';"></td>
                    <td><?= e($p['code']) ?></td>
                    <td><svg class="barcode" jsbarcode-value="<?= e($p['code']) ?>"></svg></td>
                    <td><strong><?= e($p['name']) ?></strong><br><small class="text-muted"><?= e($p['description']) ?></small></td>
                    <td><?= number_format($p['cost_price'], 2) ?></td>
                    <td><?= number_format($p['sell_price'], 2) ?></td>
                    <td><?= e($p['stock']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning mb-1" onclick="editProduct(<?= $p['id'] ?>, '<?= addslashes(e($p['name'])) ?>', '<?= addslashes(e($p['description'])) ?>', <?= $p['cost_price'] ?>, <?= $p['sell_price'] ?>, <?= $p['stock'] ?>, '<?= e($p['image']) ?>')">แก้ไข</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('ยืนยันการลบสินค้านี้?');">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger mb-1">ลบ</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between mb-4">
        <?php if($page > 1): ?><a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>" class="btn btn-outline-primary">หน้าก่อนหน้า</a><?php else: ?><div></div><?php endif; ?>
        <?php if($page < $total_pages): ?><a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>" class="btn btn-outline-primary">หน้าถัดไป</a><?php endif; ?>
    </div>
</div>

<div class="modal fade" id="productModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="id" id="modal_id" value="">
        <input type="hidden" name="old_image" id="modal_old_image" value="">
        <div class="modal-header"><h5>ข้อมูลสินค้า</h5></div>
        <div class="modal-body">
            <div class="mb-2"><label>ชื่อสินค้า</label><input type="text" name="name" id="modal_name" class="form-control" required></div>
            <div class="mb-2"><label>รายละเอียด</label><textarea name="description" id="modal_desc" class="form-control" maxlength="255"></textarea></div>
            <div class="mb-2"><label>ราคาต้นทุน</label><input type="number" step="0.01" min="0" name="cost_price" id="modal_cost" class="form-control" required></div>
            <div class="mb-2"><label>ราคาขาย</label><input type="number" step="0.01" min="0" name="sell_price" id="modal_price" class="form-control" required></div>
            <div class="mb-2"><label>สต็อก</label><input type="number" min="0" name="stock" id="modal_stock" class="form-control" required></div>
            <div class="mb-2"><label>อัปโหลดภาพ (JPG/PNG/WEBP)</label><input type="file" name="image" class="form-control" accept="image/jpeg, image/png, image/webp"></div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-success">บันทึก</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    JsBarcode(".barcode").init();
});
let modal = new bootstrap.Modal(document.getElementById('productModal'));
function openModal() {
    document.getElementById('modal_id').value = '';
    document.getElementById('modal_old_image').value = '';
    document.getElementById('modal_name').value = '';
    document.getElementById('modal_desc').value = '';
    document.getElementById('modal_cost').value = '';
    document.getElementById('modal_price').value = '';
    document.getElementById('modal_stock').value = '';
    modal.show();
}
function editProduct(id, name, desc, cost, price, stock, image) {
    document.getElementById('modal_id').value = id;
    document.getElementById('modal_name').value = name;
    document.getElementById('modal_desc').value = desc;
    document.getElementById('modal_cost').value = cost;
    document.getElementById('modal_price').value = price;
    document.getElementById('modal_stock').value = stock;
    document.getElementById('modal_old_image').value = image;
    modal.show();
}
</script>
</body>
</html>