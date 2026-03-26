# CoffeePOS Secure Edition (Production Ready)

ระบบบริหารจัดการร้านกาแฟ (POS) ที่ได้รับการปรับปรุงความปลอดภัยระดับสูง แก้ไขช่องโหว่ทั้งหมด (OWASP Top 10) ปรับปรุงโครงสร้างฐานข้อมูลและการจัดการ Error รองรับการทำงานในระดับ Production

## Features
- ป้องกัน SQL Injection ด้วย PDO Prepared Statements ทุกจุด
- ป้องกัน Cross-Site Scripting (XSS) ด้วยการ Escape ข้อมูลก่อนแสดงผลและ HttpOnly Cookies
- ป้องกัน Cross-Site Request Forgery (CSRF) ด้วย Token แบบสุ่มทุกฟอร์มและ API
- ปรับปรุงระบบ Login ป้องกัน Brute Force ด้วยระบบระงับบัญชี (Lockout) แยกตาม Username + IP
- ระบบ Soft Delete สำหรับพนักงาน ป้องกันปัญหา Data Integrity ในตารางประวัติการขาย
- ป้องกัน Directory Traversal ในระบบอัปโหลดและลบรูปภาพ
- ระบบ Transaction และ Row-Level Locking ป้องกันปัญหา Race Condition เวลาขายสินค้า
- เข้ารหัสรหัสผ่านด้วย Argon2/Bcrypt พร้อมบังคับ Password Policy ขั้นต่ำ
- ระบบลบไฟล์ Setup อัตโนมัติหลังติดตั้งเสร็จ ป้องกันการถูกโจมตีซ้ำ