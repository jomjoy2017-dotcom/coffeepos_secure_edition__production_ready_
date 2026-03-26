<?php
require 'config.php';
if(!isLoggedIn()) { header('Location: login.php'); exit; }
$stmt = $pdo->query("SELECT * FROM products WHERE stock > 0 ORDER BY id DESC");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ขายหน้าร้าน (POS) | CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">
        <span class="navbar-brand">☕ หน้าร้าน POS</span>
        <div>
            <?php if(isAdmin()): ?><a href="admin_dashboard.php" class="btn btn-sm btn-info me-2">จัดการหลังบ้าน</a><?php endif; ?>
            <span class="text-white me-3 d-none d-md-inline">👤 พนักงาน: <?= e($_SESSION['username']) ?></span>
            <form action="logout.php" method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <button type="submit" class="btn btn-sm btn-danger">ออกจากระบบ</button>
            </form>
        </div>
    </div>
</nav>
<div class="container-fluid mt-4">
    <div class="row flex-column-reverse flex-md-row">
        <div class="col-md-8">
            <div class="row g-3">
                <?php foreach($products as $p): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card h-100" onclick='addToCart(<?= $p['id'] ?>, <?= json_encode($p['name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= $p['sell_price'] ?>, <?= $p['stock'] ?>)' style="cursor:pointer;">
                        <img src="images/<?= e($p['image']) ?: 'default.jpg' ?>" class="product-img" alt="<?= e($p['name']) ?>" onerror="this.src='https://via.placeholder.com/150';">
                        <div class="card-body text-center p-2">
                            <h6 class="text-truncate"><?= e($p['name']) ?></h6>
                            <p class="mb-0 text-muted">ราคา: <?= number_format($p['sell_price'], 2) ?> ฿</p>
                            <small class="text-primary">คงเหลือ: <?= e($p['stock']) ?> แก้ว</small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-md-4 mb-4 mb-md-0">
            <div class="cart-panel">
                <h5>🛒 รายการสั่งซื้อ</h5>
                <ul id="cart-items" class="list-group mb-3"></ul>
                <div class="mb-2">
                    <label>ส่วนลด (%)</label>
                    <input type="number" id="discount" class="form-control" value="0" min="0" max="100" onchange="updateTotal()">
                </div>
                <div class="mb-3">
                    <label>เบอร์โทรสมาชิก (สะสมแต้ม)</label>
                    <input type="text" id="member_phone" class="form-control" placeholder="ใส่เบอร์โทรสมาชิก">
                </div>
                <h4>ยอดรวม: <span id="total-price">0.00</span> บาท</h4>
                <button class="btn btn-success w-100 mt-2 py-2 fw-bold" id="btn-checkout" onclick="checkout()">ชำระเงินและปริ้นใบเสร็จ</button>
            </div>
        </div>
    </div>
</div>
<script>
let cart = [];
const csrfToken = '<?= $_SESSION['csrf_token'] ?>';

function addToCart(id, name, price, stock) {
    let item = cart.find(i => i.id === id);
    if(item) {
        if(item.qty >= stock) { Swal.fire('ข้อผิดพลาด', 'สินค้าเกินสต็อก', 'error'); return; }
        item.qty++;
    } else {
        if(stock < 1) { Swal.fire('ข้อผิดพลาด', 'สินค้าหมดสต็อก', 'error'); return; }
        cart.push({id: id, name: name, price: price, qty: 1, stock: stock});
    }
    renderCart();
}

function renderCart() {
    let html = '';
    cart.forEach((c, index) => {
        let safeName = document.createElement('div');
        safeName.textContent = c.name;
        html += `<li class="list-group-item d-flex justify-content-between align-items-center flex-wrap">
            <span class="text-truncate w-50">${safeName.innerHTML} x ${c.qty}</span>
            <div>
                <span>${(c.price * c.qty).toFixed(2)} ฿</span>
                <button class="btn btn-sm btn-danger ms-2" onclick="cart.splice(${index}, 1); renderCart();">X</button>
            </div>
        </li>`;
    });
    document.getElementById('cart-items').innerHTML = html;
    updateTotal();
}

function updateTotal() {
    let subtotal = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
    let discount = parseFloat(document.getElementById('discount').value) || 0;
    if(discount < 0) discount = 0;
    if(discount > 100) discount = 100;
    document.getElementById('discount').value = discount;
    let total = subtotal - (subtotal * (discount / 100));
    document.getElementById('total-price').innerText = total.toFixed(2);
}

function checkout() {
    if(cart.length === 0) return Swal.fire('แจ้งเตือน', 'กรุณาเลือกสินค้า', 'warning');
    let discount = parseFloat(document.getElementById('discount').value) || 0;
    if(discount < 0 || discount > 100) return Swal.fire('ข้อผิดพลาด', 'ส่วนลดต้องอยู่ระหว่าง 0-100', 'error');
    let phone = document.getElementById('member_phone').value.trim();
    
    let btn = document.getElementById('btn-checkout');
    btn.disabled = true;
    btn.innerText = 'กำลังดำเนินการ...';

    fetch('api_checkout.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({cart: cart, discount: discount, phone: phone, csrf_token: csrfToken})
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            Swal.fire('สำเร็จ', `บันทึกการขายสำเร็จ ได้รับ ${data.points} แต้ม`, 'success').then(() => {
                window.open('print_receipt.php?token=' + data.token, '_blank');
                location.reload();
            });
        } else {
            Swal.fire('ข้อผิดพลาด', data.message || 'เกิดข้อผิดพลาด', 'error');
            btn.disabled = false;
            btn.innerText = 'ชำระเงินและปริ้นใบเสร็จ';
        }
    }).catch(err => {
        Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
        btn.disabled = false;
        btn.innerText = 'ชำระเงินและปริ้นใบเสร็จ';
    });
}
</script>
</body>
</html>