# 🛍️ ProductHub Admin Panel
> Hệ thống quản lý sản phẩm — PHP thuần + MySQL

---

## 📁 Cấu trúc thư mục

```
admin_panel/
├── config/
│   ├── database.php        ← Cấu hình kết nối DB
│   └── functions.php       ← Helper functions toàn cục
├── includes/
│   ├── header.php          ← Sidebar + topbar dùng chung
│   └── footer.php          ← Footer + JS dùng chung
├── products/
│   ├── index.php           ← Danh sách + lọc + tìm kiếm
│   ├── create.php          ← Thêm sản phẩm
│   ├── edit.php            ← Sửa (info/biến thể/ảnh/giá/kho/liên quan)
│   ├── delete.php          ← Xóa mềm
│   ├── clone.php           ← Nhân bản
│   ├── trash.php           ← Thùng rác + khôi phục + xóa vĩnh viễn
│   └── combos.php          ← Combo / Bundle
├── users/
│   └── index.php           ← Quản lý người dùng (CRUD + phân quyền)
├── categories/
│   └── index.php           ← Quản lý danh mục (đa cấp)
├── brands/
│   └── index.php           ← Quản lý thương hiệu
├── warehouses/
│   └── index.php           ← Quản lý kho hàng
├── inventory/
│   └── index.php           ← Nhập/Xuất/Điều chỉnh tồn kho
├── promotions/
│   └── index.php           ← Quản lý khuyến mãi
├── logs/
│   ├── index.php           ← Nhật ký thao tác admin
│   └── clear.php           ← Xóa log cũ
├── exports/
│   └── index.php           ← Export CSV / Import sản phẩm
├── ajax/
│   ├── search_products.php ← Tìm kiếm sản phẩm (JSON)
│   └── quick_action.php    ← Toggle status/featured (JSON)
├── uploads/
│   └── products/           ← Thư mục lưu ảnh (tự tạo)
├── index.php               ← Dashboard
├── login.php               ← Đăng nhập
├── logout.php              ← Đăng xuất
├── profile.php             ← Hồ sơ cá nhân
├── database.sql            ← Script tạo CSDL + dữ liệu mẫu
└── .htaccess               ← Bảo mật Apache
```

---

## 🚀 Hướng dẫn cài đặt với Laragon

### Bước 1 — Đặt project vào thư mục www của Laragon
Copy toàn bộ mã nguồn vào thư mục:
```text
C:\laragon\www\admin_panel\
```

### Bước 2 — Khởi động Laragon
1. Mở phần mềm **Laragon** và nhấn **Start All** (để chạy Apache và MySQL).
2. Laragon sẽ tự động nhận diện và tạo tên miền ảo (Virtual Host) cho dự án là `http://admin_panel.test`.

### Bước 3 — Tạo database
1. Mở công cụ quản trị Database của Laragon (nhấn nút **Database** trên giao diện Laragon để mở HeidiSQL, hoặc dùng phpMyAdmin nếu có).
2. Tạo database mới với tên: `admin_panel_db` (Collation khuyến nghị: `utf8mb4_unicode_ci`).
3. **Import** file `database.sql` (hoặc `database.full.sql` nếu muốn có sẵn dữ liệu mẫu) vào database vừa tạo.

### Bước 4 — Cấu hình kết nối
Mở file `config/database.php` và điều chỉnh các hằng số:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // User mặc định của Laragon
define('DB_PASS', '');           // Mật khẩu mặc định của Laragon là rỗng
define('DB_NAME', 'admin_panel_db');

// Nếu bạn truy cập qua localhost (http://localhost/admin_panel):
define('BASE_URL', '/admin_panel');

// Nếu bạn sử dụng tên miền ảo của Laragon (http://admin_panel.test), đổi lại thành:
// define('BASE_URL', ''); 
```

### Bước 5 — Chạy ứng dụng
Mở trình duyệt và truy cập:
- Qua localhost: **http://localhost/admin_panel**
- Hoặc qua tên miền ảo: **http://admin_panel.test** (Cần thiết lập `BASE_URL` là `''` như bước 4)

---

## 🔐 Tài khoản demo

| Username    | Mật khẩu | Vai trò        | Quyền          |
|-------------|----------|----------------|----------------|
| superadmin  | password | Siêu quản trị  | Toàn quyền     |
| admin       | password | Quản trị viên  | Hầu hết        |
| editor1     | password | Biên tập viên  | Sản phẩm, DM   |
| viewer1     | password | Người xem      | Chỉ xem        |

---

## ✅ Tính năng đầy đủ

### Sản phẩm
- ✅ CRUD đầy đủ (thêm/sửa/xóa mềm/khôi phục/xóa vĩnh viễn)
- ✅ Bật/tắt trạng thái hiển thị
- ✅ Đánh dấu nổi bật
- ✅ Xóa mềm + thùng rác
- ✅ Nhân bản sản phẩm
- ✅ Duyệt sản phẩm (pending → active)
- ✅ Sắp xếp theo nhiều tiêu chí (tên, giá, ngày, tồn kho, lượt bán...)
- ✅ Tìm kiếm theo tên / SKU / barcode
- ✅ Lọc theo trạng thái / danh mục / thương hiệu / khoảng giá / tồn kho
- ✅ Bulk action (chọn nhiều, xử lý hàng loạt)
- ✅ Cảnh báo sắp hết hàng (threshold 10)

### Biến thể & Kho
- ✅ Quản lý biến thể (size, màu, dung lượng, chất liệu)
- ✅ SKU riêng cho từng biến thể
- ✅ Quản lý tồn kho theo kho hàng
- ✅ Nhập/Xuất/Điều chỉnh kho + lịch sử đầy đủ
- ✅ Lịch sử thay đổi giá

### Ảnh & SEO
- ✅ Upload thumbnail + bộ sưu tập ảnh
- ✅ Ảnh riêng cho từng biến thể
- ✅ Quản lý SEO: slug, meta title, meta description

### Phân loại
- ✅ Danh mục đa cấp (cha/con)
- ✅ Quản lý thương hiệu + logo

### Người dùng
- ✅ CRUD người dùng trong 1 bảng
- ✅ 4 vai trò: superadmin / admin / editor / viewer
- ✅ Phân quyền theo JSON
- ✅ Khóa/mở khóa tài khoản
- ✅ Đổi mật khẩu

### Khuyến mãi & Combo
- ✅ Khuyến mãi theo %/số tiền/mua X tặng Y
- ✅ Áp dụng cho sản phẩm / danh mục / thương hiệu / tất cả
- ✅ Combo/Bundle sản phẩm với số lượng tùy chỉnh

### Hệ thống
- ✅ Nhật ký thao tác admin (log toàn bộ hành động)
- ✅ Export CSV: sản phẩm, danh mục, thương hiệu, kho, users
- ✅ Import sản phẩm từ CSV
- ✅ Profile cá nhân + đổi mật khẩu
- ✅ Giao diện dark mode hiện đại

---

## 🛡️ Bảo mật
- Mật khẩu hash bcrypt
- Prepared Statements chống SQL Injection
- htmlspecialchars() chống XSS
- Kiểm tra session + phân quyền mọi trang
- .htaccess chặn truy cập config + ngăn PHP trong uploads
- Log IP + user agent mọi thao tác

---

nếu mà chạy bằng xampp thì thêm đoạn này vào C:\xampp\apache\conf\extra
ở file vhost bằng cái này:

<VirtualHost *:80>
    # Trỏ thẳng vào thư mục gốc của dự án
    DocumentRoot "C:/xampp/htdocs/admin_panel"
    ServerName admin_panel.test
    
    <Directory "C:/xampp/htdocs/admin_panel">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>

# Giữ lại cấu hình cho localhost để không bị lỗi các dự án khác
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs"
    ServerName localhost
</VirtualHost>
