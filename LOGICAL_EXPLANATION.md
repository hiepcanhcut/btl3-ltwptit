# GIẢI THÍCH CHI TIẾT LOGIC HOẠT ĐỘNG CỦA MÃ NGUỒN (BACKEND & DATABASE)

Tài liệu này tập trung giải thích cặn kẽ và chi tiết luồng xử lý logic, giải thuật, truy vấn cơ sở dữ liệu (Database SQL) và các đoạn JavaScript chức năng của hệ thống Admin Panel. 

Tài liệu **hoàn toàn loại bỏ các thông tin liên quan đến thiết kế giao diện (CSS, HTML layout, Styling)** để giúp bạn nắm bắt cốt lõi vận hành, phục vụ tốt nhất cho việc báo cáo, thuyết trình hoặc tìm hiểu kỹ thuật.

---

## MỤC LỤC
1. [Cấu hình Hệ thống & Kết nối (`config/database.php`)](#1-cau-hinh-he-thong--ket-noi-configdatabasephp)
2. [Thư viện Hàm Helper Toàn cục (`config/functions.php`)](#2-thu-vien-ham-helper-toan-cuc-configfunctionsphp)
3. [Khởi tạo Layout & Dữ liệu Nền tảng (`includes/header.php`)](#3-khoi-tao-layout--du-lieu-nen-tang-includesheaderphp)
4. [Đóng Layout & Kịch bản Toàn cục (`includes/footer.php`)](#4-dong-layout--kich-ban-toan-cuc-includesfooterphp)
5. [Hệ thống Xác thực Đăng nhập (`login.php`)](#5-he-thong-xac-thuc-dang-nhap-loginphp)
6. [Hành động Đăng xuất (`logout.php`)](#6-hanh-dong-dang-xuat-logoutphp)
7. [Quản lý Hồ sơ & Bảo mật Tài khoản (`profile.php`)](#7-quan-ly-ho-so--bao-mat-tai-khoan-profilephp)
8. [Trang Tổng quan Dashboard (`index.php`)](#8-trang-tong-quan-dashboard-indexphp)
9. [Module Quản lý Danh sách Sản phẩm (`products/index.php`)](#9-module-quan-ly-danh-sach-san-pham-productsindexphp)
10. [Module Thêm mới Sản phẩm (`products/create.php`)](#10-module-them-moi-san-pham-productscreatephp)
11. [Module Cập nhật Sản phẩm (`products/edit.php`)](#11-module-cap-nhat-san-pham-productseditphp)
12. [Module Xóa mềm Sản phẩm (`products/delete.php`)](#12-module-xoa-mem-san-pham-productsdeletephp)
13. [Module Nhân bản Sản phẩm (`products/clone.php`)](#13-module-nhan-ban-san-pham-productsclonephp)
14. [Thùng rác & Quản lý Xóa vĩnh viễn (`products/trash.php`)](#14-thung-rac--quan-ly-xoa-vinh-vien-productstrashphp)
15. [Module Quản lý Thương hiệu (`brands/index.php`)](#15-module-quan-ly-thuong-hieu-brandsindexphp)
16. [Module Cấu trúc Cây Danh mục (`categories/index.php`)](#16-module-cau-truc-cay-danh-muc-categoriesindexphp)
17. [Hệ thống Quản lý & Phân quyền Người dùng (`users/index.php`)](#17-he-thong-quan-ly--phan-quyen-nguoi-dung-usersindexphp)
18. [Bộ điều khiển API AJAX Thao tác nhanh (`ajax/quick_action.php`)](#18-bo-dieu-khien-api-ajax-thao-tac-nhanh-ajaxquick_actionphp)
19. [API Tìm kiếm Sản phẩm Thời gian thực (`ajax/search_products.php`)](#19-api-tim-kiem-san-pham-thoi-gian-thuc-ajaxsearch_productsphp)
20. [Seeder Khởi tạo Dữ liệu Mẫu (`seed.php`)](#20-seeder-khoi-tao-du-lieu-mau-seedphp)

---

## 1. Cấu hình Hệ thống & Kết nối (`config/database.php`)

*   **Chức năng chính**: Thiết lập các hằng số kết nối, đường dẫn và quản lý kết nối MySQL qua driver `mysqli`.
*   **Luồng xử lý logic**:
    - Định nghĩa các hằng số toàn cục cho hệ thống: `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_CHARSET`, `BASE_URL` (URL gốc), `UPLOAD_PATH` (thư mục lưu ảnh), và `LOW_STOCK_THRESHOLD` (ngưỡng cảnh báo tồn kho thấp).
    - Tạo kết nối MySQL bằng mẫu thiết kế Singleton (Static Connection).
*   **Giải thuật tiêu biểu**:
    ```php
    function db() {
        static $conn = null;
        if ($conn === null) {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($conn->connect_error) {
                die("Kết nối thất bại: " . $conn->connect_error);
            }
            $conn->set_charset(DB_CHARSET);
        }
        return $conn;
    }
    ```
    - **Singleton (Static Variable)**: Biến tĩnh `$conn` chỉ được khởi tạo **một lần duy nhất** trong một vòng đời của request HTTP. Các lần gọi hàm `db()` tiếp theo sẽ sử dụng ngay kết nối đã có, giúp giảm thiểu chi phí thiết lập kết nối TCP/IP tới MySQL Server.
    - **Charset UTF-8**: Sử dụng phương thức `$conn->set_charset('utf8mb4')` để đảm bảo tiếng Việt có dấu được lưu trữ và truy xuất chuẩn xác, không bị lỗi font.

---

## 2. Thư viện Hàm Helper Toàn cục (`config/functions.php`)

*   **Chức năng chính**: Cung cấp các tiện ích xử lý session, phân quyền bảo mật, xử lý chuỗi (slug), định dạng dữ liệu, upload ảnh, và phân trang.
*   **Luồng xử lý logic & Giải thuật**:
    - **`session_start_safe()`**: Kiểm tra trạng thái của Session thông qua `session_status()`. Chỉ bắt đầu session nếu chưa tồn tại (`PHP_SESSION_NONE`), tránh lỗi cảnh báo PHP.
    - **`auth()`**: Trả về thông tin quản trị viên hiện tại từ `$_SESSION['admin_user']` nếu đã đăng nhập thành công.
    - **`require_login()`**: Kiểm tra nếu user chưa đăng nhập (`!auth()`), lập tức chuyển hướng về trang đăng nhập `login.php` bằng tiêu đề HTTP (`header('Location: ...')`) và kết thúc thực thi ngay bằng lệnh `exit`.
    - **`has_perm($perm)`**:
      - Lấy thông tin tài khoản đang đăng nhập từ Session thông qua hàm helper `auth()`.
      - Giải mã cột JSON `permissions` lưu trong mảng thông tin tài khoản vừa lấy được: `json_decode($user['permissions'] ?? '{}', true)`.
      - Kiểm tra sự tồn tại của quyền bằng cách so khớp khóa trong mảng vừa được giải mã: `isset($perms['all'])` (cho phép toàn quyền của vai trò Siêu quản trị) hoặc quyền cụ thể `isset($perms[$perm])` (các quyền như `'products'`, `'categories'`, `'users'`). Trả về kết quả kiểu `bool`.
    - **`require_perm($perm)`**: Gọi hàm kiểm tra đăng nhập bắt buộc `require_login()`. Sau đó gọi `has_perm($perm)` để kiểm tra quyền hạn hiện tại. Nếu hàm trả về `false` (không có quyền), hệ thống sẽ:
      1. Đặt mã trạng thái phản hồi HTTP bằng `http_response_code(403)` (Forbidden).
      2. In ra giao diện thông báo lỗi được định dạng CSS nội tuyến màu đỏ nổi bật: `⛔ Bạn không có quyền truy cập.`.
      3. Ngắt kịch bản chạy ngay lập tức bằng lệnh `exit`.
    - **`flash($key, $msg)` & `get_flash($key)`**: 
      - Lưu tin nhắn thông báo vào `$_SESSION['flash'][$key]`.
      - Khi đọc thông báo qua `get_flash`, biến session này sẽ bị xóa ngay lập tức (`unset`). Đây là cơ chế **Session-based Flash Message** (thông báo một lần rồi biến mất khi tải lại trang).
    - **`make_slug($str)`**:
      - Chuyển chuỗi chữ viết hoa sang chữ viết thường (`mb_strtolower`).
      - Dùng biểu thức chính quy (Regex) và mảng ánh xạ đối chiếu để loại bỏ hoàn toàn các dấu tiếng Việt (ví dụ: `á, à, ả, ã, ạ` chuyển thành `a`).
      - Thay thế khoảng trắng và ký tự đặc biệt bằng dấu gạch ngang `-`, loại bỏ dấu gạch ngang dư thừa để sinh chuỗi ký tự tối ưu SEO cho đường dẫn tĩnh.
    - **`money($n)`**: Định dạng số thành chuỗi tiền tệ bằng `number_format($n, 0, ',', '.') . ' ₫'`.
    - **`e($str)`**: Ngăn chặn tấn công **XSS (Cross-Site Scripting)** bằng cách sử dụng `htmlspecialchars($str, ENT_QUOTES, 'UTF-8')` để chuyển đổi các ký tự HTML nguy hiểm như `<`, `>`, `&`, `"` thành dạng thực thể HTML an toàn trước khi in ra trình duyệt.
    - **`upload_image($file, $prefix)`**:
      - Kiểm tra mã lỗi upload (`$file['error'] === UPLOAD_ERR_OK`).
      - Sử dụng `getimagesize()` để xác minh tệp tin tải lên thực sự là tệp ảnh hợp lệ (chống giả mạo phần mở rộng file để tải lên mã độc PHP).
      - Sinh tên ảnh độc bản để tránh ghi đè: `uniqid($prefix . '_') . '.' . đuôi_mở_rộng`.
      - Di chuyển tệp từ thư mục tạm của hệ điều hành vào thư mục lưu trữ đích bằng `move_uploaded_file()`.
    - **`paginate($total_records, $per_page, $current_page)`**:
      - Tính tổng số trang bằng phép toán làm tròn lên: `ceil(tổng_số_bản_ghi / số_phần_tử_mỗi_trang)`.
      - Đảm bảo trang hiện tại nằm trong giới hạn hợp lệ bằng giải thuật: `max(1, min(tổng_số_trang, trang_hiện_tại))`.
      - Xác định chỉ mục bắt đầu lấy bản ghi cho câu lệnh SQL LIMIT: `offset = (trang_hiện_tại - 1) * số_phần_tử_mỗi_trang`.

---

## 3. Khởi tạo Layout & Dữ liệu Nền tảng (`includes/header.php`)

*   **Chức năng chính**: Nhúng các cấu hình lõi, thực thi xác thực quyền đăng nhập bắt buộc và thống kê nhanh số liệu cho thanh Sidebar.
*   **Luồng xử lý logic**:
    - Gọi `session_start_safe()` và kiểm tra đăng nhập bằng `require_login()`.
    - Lấy thông tin user đăng nhập và gán vào biến toàn cục `$admin = auth()`.
    - **Truy vấn Thống kê Sidebar**:
      - Đếm tổng số sản phẩm đang hoạt động: `SELECT COUNT(*) FROM products WHERE is_deleted = 0`.
      - Đếm tổng số người dùng hệ thống: `SELECT COUNT(*) FROM users`.
      - Hai số liệu này được gán vào các biến toàn cục tương ứng để in trực tiếp lên các huy hiệu (badge) bên cạnh liên kết của Sidebar.
    - **Đánh dấu trang hoạt động (`is_active_page($path)`)**: Lấy đường dẫn URL hiện tại bằng `$_SERVER['SCRIPT_NAME']` và so sánh với `$path` để tự động gán class active cho menu.

---

## 4. Đóng Layout & Kịch bản Toàn cục (`includes/footer.php`)

*   **Chức năng chính**: Đóng các thẻ layout HTML và chạy các đoạn JavaScript xử lý logic phía máy khách (Client-side).
*   **JavaScript logic (Client-side)**:
    - **Tự động tắt Flash Message**: Tìm tất cả các thẻ có class `.alert-dark`. Sử dụng hàm `setTimeout` của JS để giảm opacity về `0` (sau 5 giây) tạo hiệu ứng mờ dần, sau đó gọi phương thức `remove()` để loại bỏ hoàn toàn thẻ khỏi cây DOM của tài liệu.
    - **Hộp thoại xác nhận nhanh**: Sử dụng sự kiện lắng nghe `click` trên các thẻ có thuộc tính `data-confirm`. Khi click, gọi hàm `confirm(tin_nhắn)`. Nếu người dùng nhấn Cancel, thực hiện `e.preventDefault()` để chặn ngay hành động gửi biểu mẫu hoặc chuyển trang.
    - **Đồng bộ hóa Checkbox "Chọn tất cả"**: Lắng nghe thay đổi (`change`) của checkbox `#select-all`. Khi nó thay đổi trạng thái, duyệt qua tất cả hộp kiểm dòng `.row-check` bằng `querySelectorAll().forEach` và gán thuộc tính `checked` tương tự trạng thái của `#select-all`.
    - **Hiệu ứng trễ tải phần tử (Staggered Animation)**: Đọc tất cả các class hiệu ứng chuyển động và gán thuộc tính `style.animationDelay` tăng dần theo chu kỳ `index * 0.1s` giúp giao diện chuyển động tuần tự mượt mà.

---

## 5. Hệ thống Xác thực Đăng nhập (`login.php`)

*   **Chức năng chính**: Xác thực tài khoản quản trị viên và khởi tạo phiên làm việc bảo mật (Session).
*   **Luồng xử lý logic**:
    - Gọi `session_start_safe()`. Nếu người dùng đã đăng nhập trước đó (`auth()` trả về true), lập tức chuyển hướng về trang chủ `index.php`.
    - Khi nhận được yêu cầu gửi biểu mẫu (`$_SERVER['REQUEST_METHOD'] === 'POST'`):
      1. Thu thập và làm sạch đầu vào: cắt khoảng trắng đầu cuối của username (`trim($_POST['username'])`).
      2. Nếu điền đủ thông tin, chạy câu lệnh truy vấn SQL Prepared Statement để tìm kiếm người dùng đang hoạt động có username khớp và kết hợp nạp quyền hạn từ bảng Roles.
      3. So khớp mật khẩu đã băm trong database bằng hàm băm bảo mật.
      4. Nếu khớp: ghi nhận toàn bộ thông tin người dùng vào session `$_SESSION['admin_user']`, cập nhật mốc thời gian đăng nhập mới vào database, và chuyển hướng người dùng vào trang tổng quan.
      5. Nếu sai: gán thông báo lỗi đăng nhập.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT u.*, r.permissions, r.name as role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.username = ? AND u.is_active = 1` (Prepared Statement lấy thông tin đăng nhập và quyền hạn).
    - `UPDATE users SET last_login = NOW() WHERE id = {user_id}` (Cập nhật thời gian đăng nhập thực tế).
*   **Giải thuật tiêu biểu**:
    - **`password_verify($password_nhập, $password_hash_db)`**: Sử dụng giải thuật xác thực mật khẩu một chiều của PHP để chống lại việc dò quét mật khẩu và bảo mật dữ liệu tuyệt đối ngay cả khi cơ sở dữ liệu bị rò rỉ.

---

## 6. Hành động Đăng xuất (`logout.php`)

*   **Chức năng chính**: Hủy phiên làm việc của người dùng hiện tại và đưa họ về giao diện đăng nhập.
*   **Luồng xử lý logic**:
    - Bắt đầu session an toàn thông qua hàm helper.
    - Sử dụng hàm `session_destroy()` để xóa sạch toàn bộ các biến phiên lưu trữ trên máy chủ, thu hồi quyền hạn đăng nhập.
    - Chuyển hướng trình duyệt về trang `login.php`.

---

## 7. Quản lý Hồ sơ & Bảo mật Tài khoản (`profile.php`)

*   **Chức năng chính**: Cho phép cập nhật thông tin cá nhân (họ tên, email, số điện thoại) và thay đổi mật khẩu của chính quản trị viên.
*   **Luồng xử lý logic**:
    - Lấy thông tin tài khoản hiện tại bằng truy vấn JOIN với bảng Roles để hiển thị tên quyền hạn chi tiết.
    - Kiểm soát biểu mẫu POST dựa trên tham số ẩn `$_POST['_action']`:
      - **Trường hợp `update_profile`**:
        1. Validate họ tên bắt buộc, validate định dạng email bằng bộ lọc `FILTER_VALIDATE_EMAIL`.
        2. Truy vấn Prepared Statement kiểm tra xem email mới đã được sử dụng bởi một tài khoản khác trong hệ thống hay chưa (`SELECT id FROM users WHERE email=? AND id!=?`).
        3. Nếu không lỗi: chạy câu lệnh SQL UPDATE cập nhật thông tin và cập nhật lại họ tên mới hiển thị trong `$_SESSION['admin_user']`.
      - **Trường hợp `change_password`**:
        1. Nhận mật khẩu cũ, mật khẩu mới, và mật khẩu xác nhận.
        2. Dùng `password_verify` để đảm bảo người dùng nhập đúng mật khẩu cũ.
        3. Kiểm tra độ dài mật khẩu mới tối thiểu 6 ký tự và trùng khớp với mật khẩu xác nhận.
        4. Băm mật khẩu mới bằng giải thuật một chiều `PASSWORD_BCRYPT`.
        5. Thực thi câu lệnh SQL UPDATE ghi đè mật khẩu đã băm mới vào database.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT u.*, r.display_name role_display, r.permissions FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = {admin_id}` (Lấy thông tin profile chi tiết).
    - `SELECT id FROM users WHERE email = ? AND id != ?` (Kiểm tra trùng lặp email).
    - `UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?` (Prepared Statement cập nhật profile).
    - `UPDATE users SET password = '{password_hash}' WHERE id = {admin_id}` (Cập nhật mật khẩu mới).
    - `SELECT COUNT(*) FROM products WHERE created_by = {admin_id} AND is_deleted = 0` (Thống kê số lượng sản phẩm do chính tài khoản này tạo lập).

---

## 8. Trang Tổng quan Dashboard (`index.php`)

*   **Chức năng chính**: Thống kê toàn bộ số liệu cơ bản của hệ thống (sản phẩm, người dùng, thương hiệu, danh mục, tổng tồn kho), xếp hạng danh mục và danh sách sản phẩm mới nhất.
*   **Luồng xử lý logic**:
    - Chạy đồng loạt nhiều câu lệnh truy vấn SQL ngắn gọn để thu thập số liệu tổng hợp gán vào mảng thống kê `$stats`.
    - Tính toán tỷ lệ phần trăm hiển thị: `active_percentage = (sản_phẩm_đang_bán / tổng_sản_phẩm) * 100`.
    - Tính toán chỉ số sức khỏe tồn kho: `stock_health = ((tổng_sản_phẩm - sản_phẩm_hết_hàng) / tổng_sản_phẩm) * 100`.
    - Nạp danh sách 7 sản phẩm mới đăng nhất.
    - Xếp hạng 5 danh mục có nhiều sản phẩm hoạt động nhất bằng phép toán gom nhóm `GROUP BY`.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT COUNT(*) FROM products WHERE is_deleted=0` (Tổng sản phẩm).
    - `SELECT COUNT(*) FROM products WHERE status='active' AND is_deleted=0` (Sản phẩm đang hiển thị bán).
    - `SELECT COUNT(*) FROM products WHERE status='inactive' AND is_deleted=0` (Sản phẩm ẩn).
    - `SELECT COUNT(*) FROM products WHERE stock_quantity = 0 AND is_deleted=0` (Đếm sản phẩm đã hết hàng).
    - `SELECT COUNT(*) FROM users` (Tổng số người dùng).
    - `SELECT COUNT(*) FROM brands` (Tổng số thương hiệu).
    - `SELECT COUNT(*) FROM categories` (Tổng số danh mục).
    - `SELECT COALESCE(SUM(stock_quantity), 0) FROM products WHERE is_deleted=0` (Tổng tồn kho toàn hệ thống. Sử dụng `COALESCE` để tránh trả về giá trị `NULL` khi chưa có sản phẩm nào).
    - `SELECT p.*, c.name cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_deleted=0 ORDER BY p.created_at DESC LIMIT 7` (Lấy sản phẩm mới nhất).
    - `SELECT c.name, COUNT(p.id) cnt FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_deleted=0 GROUP BY c.id ORDER BY cnt DESC LIMIT 5` (Top danh mục nhiều sản phẩm nhất bằng phép gom nhóm).
*   **JavaScript logic (Client-side)**:
    - **Live Clock (Đồng hồ thời gian thực)**: Thiết lập hàm `setInterval` chạy định kỳ mỗi 1 giây (`1000ms`), lấy đối tượng thời gian mới `new Date()` định dạng theo múi giờ Việt Nam (`vi-VN`) với chế độ 24h và cập nhật nội dung văn bản trực tiếp lên thẻ hiển thị giờ trên màn hình.

---

## 9. Module Quản lý Danh sách Sản phẩm (`products/index.php`)

*   **Chức năng chính**: Hiển thị bảng danh sách sản phẩm kết hợp các bộ lọc thông minh, sắp xếp cột, phân trang và bộ điều khiển thao tác hàng loạt (Bulk Actions).
*   **Luồng xử lý logic & Giải thuật**:
    - **Xử lý Thao tác hàng loạt (POST)**:
      1. Đọc danh sách ID được chọn qua biểu mẫu và ép kiểu số nguyên để bảo mật tuyệt đối: `$ids = array_map('intval', $_POST['ids'])`.
      2. Nối mảng ID thành chuỗi ngăn cách bởi dấu phẩy bằng hàm `implode()`.
      3. Dùng switch-case để thực thi câu lệnh SQL cập nhật trạng thái đồng loạt cho các ID nằm trong chuỗi vừa tạo bằng mệnh đề `WHERE id IN ($in)`. Chỉ cần **1 câu lệnh SQL duy nhất** để cập nhật hàng trăm bản ghi, tối ưu hóa băng thông truyền tải dữ liệu.
      4. **Xóa mềm (Soft Delete)**: Khi chọn hành động xóa hàng loạt, hệ thống thực thi UPDATE thiết lập cờ `is_deleted = 1` và ghi nhận mốc thời gian xóa `deleted_at = NOW()` giúp người dùng có thể khôi phục lại từ Thùng rác.
    - **Xây dựng bộ lọc SQL động (Dynamic SQL Builder)**:
      - Khởi tạo mảng điều kiện `$where = ['p.is_deleted = 0']` và mảng lưu tham số `$params = []` kèm chuỗi định dạng kiểu dữ liệu `$types = ''`.
      - Khi có từ khóa tìm kiếm (`$search`): Đẩy thêm cụm điều kiện tìm kiếm tương đối `(p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)` vào mảng `$where`, đẩy 3 tham số `%search%` tương ứng vào `$params` và nối chuỗi định dạng `'sss'`.
      - Khi chọn danh mục (`$cat_id`): Đẩy thêm `"p.category_id = ?"` vào `$where`, đẩy `$cat_id` vào `$params` và nối chuỗi định dạng `'i'`. Các tiêu chí lọc Thương hiệu, Khoảng giá Min/Max được kiểm tra và xử lý tương tự.
      - Chuyển mảng điều kiện thành chuỗi SQL hoàn chỉnh bằng `implode(' AND ', $where)`.
      - Chuỗi hoàn chỉnh sẽ được đưa vào Prepared Statement để gán giá trị thông qua toán tử giải nén mảng: `bind_param($types, ...$params)`.
    - **Danh sách trắng sắp xếp cột (SQL White-listing)**:
      - Tên cột trong mệnh đề `ORDER BY` của SQL không thể truyền qua tham số Prepared Statement `?`.
      - Vì vậy, hệ thống định nghĩa một mảng danh sách trắng các cột được phép sắp xếp: `['name', 'price', 'created_at', 'stock_quantity']`.
      - Sử dụng hàm `in_array($sort_đang_chọn, $danh_sách_trắng)` để kiểm tra. Nếu giá trị truyền lên từ URL nằm ngoài danh sách, hệ thống cưỡng chế gán về cột mặc định là `'created_at'`. Giải thuật này ngăn chặn hoàn toàn việc hacker chèn các câu lệnh SQL độc hại vào URL thông qua tham số `$sort`.
    - **Hàm duy trì trạng thái lọc trên URL (`burl`)**:
      ```php
      function burl(array $o = []): string {
          $b = array_filter(array_merge($_GET, $o), fn($v) => $v !== '' && $v !== 0 && $v !== null);
          unset($b['page']);
          return '?' . http_build_query($b);
      }
      ```
      - Gộp mảng tham số GET hiện tại với các tham số mới cần ghi đè.
      - Loại bỏ toàn bộ trường rỗng hoặc bằng null bằng `array_filter` để giữ URL gọn gàng.
      - Xóa tham số trang (`unset($b['page'])`) để cưỡng chế người dùng về trang 1 khi đổi bộ lọc hoặc cách sắp xếp, tránh lỗi hiển thị trang trống.
      - Mã hóa thành chuỗi query bằng `http_build_query()`.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT COUNT(*) FROM products p WHERE {chuỗi_điều_kiện_động}` (Đếm tổng số bản ghi khớp bộ lọc để chạy phân trang).
    - `SELECT p.*, c.name cat_name, b.name brand_name FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE {chuỗi_điều_kiện_động} ORDER BY p.{cột_bảo_vật} {sort_order} LIMIT ? OFFSET ?` (Prepared Statement lấy dữ liệu sản phẩm phân trang thực tế).
*   **JavaScript & Logic Client-side**:
    - **Đếm số lượng mục chọn hàng loạt**: Lắng nghe sự kiện thay đổi trạng thái của các checkbox hàng `.row-check`. Sử dụng `document.querySelectorAll('.row-check:checked').length` để đếm số hộp kiểm đang tích chọn và in ra chuỗi cảnh báo trạng thái thời gian thực.
    - **Chặn Form rỗng trước khi gửi**: Khi người dùng nhấn nút Áp dụng bulk action, JS sẽ kiểm tra nếu hành động chưa được chọn hoặc số lượng checkbox đang được tích bằng 0, nó sẽ bật cảnh báo `alert()` và chạy `e.preventDefault()` để ngăn việc gửi một yêu cầu rỗng lên máy chủ.

---

## 10. Module Thêm mới Sản phẩm (`products/create.php`)

*   **Chức năng chính**: Tiếp nhận dữ liệu, thực hiện kiểm tra biểu mẫu (Validation), kiểm tra trùng lặp và lưu trữ sản phẩm mới kèm tệp ảnh đại diện lên máy chủ.
*   **Luồng xử lý logic**:
    - Kiểm tra phân quyền truy cập thông qua `require_perm('products')`.
    - Truy vấn nhanh danh sách các danh mục và thương hiệu đang hoạt động để làm dữ liệu cho hộp chọn (select box).
    - Khi nhận yêu cầu POST gửi dữ liệu lên:
      1. Tự động sinh chuỗi đường dẫn tĩnh bằng `make_slug` nếu người dùng bỏ trống ô nhập Slug.
      2. Ép kiểu dữ liệu sang số nguyên (`intval`) đối với các trường Số lượng tồn kho, Giá bán, Giá gốc, Giá vốn để triệt tiêu các đầu vào sai lệch hoặc mã độc.
      3. Kiểm tra tính hợp lệ của ảnh đại diện được tải lên thông qua tệp tin `$_FILES['thumbnail']`. Nếu có file gửi lên thành công, gọi hàm `upload_image()` để thực hiện kiểm định bảo mật ảnh và lưu tệp vào thư mục vật lý, lấy về tên file độc bản được sinh ra.
      4. Sử dụng Prepared Statement để truy vấn kiểm tra xem Slug mới chuẩn bị lưu có trùng lặp với sản phẩm nào khác trong database hay chưa (`SELECT id FROM products WHERE slug = ?`).
      5. Nếu mảng lỗi `$errors` hoàn toàn trống: thực thi câu lệnh SQL INSERT bằng Prepared Statement để tạo mới sản phẩm an toàn. Đăng ký thông báo thành công và chuyển hướng về danh sách.
    > [!IMPORTANT]
    > **Bypass/Bỏ qua dữ liệu trong luồng Backend**: Mặc dù biểu mẫu HTML có các ô nhập Trọng lượng (`weight`) và Đơn vị tính (`unit`), tuy nhiên ở luồng xử lý PHP backend khi submit POST, hai trường này **hoàn toàn bị bỏ qua**, không được đọc từ `$_POST` và không hề được đưa vào câu lệnh SQL INSERT.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT id, name, parent_id FROM categories WHERE is_active=1 ORDER BY name` (Lấy dữ liệu danh mục cho hộp chọn).
    - `SELECT id, name FROM brands WHERE is_active=1 ORDER BY name` (Lấy dữ liệu thương hiệu cho hộp chọn).
    - `SELECT id FROM products WHERE slug = ?` (Prepared Statement kiểm tra độc bản của Slug).
    - `INSERT INTO products (category_id, brand_id, created_by, name, slug, sku, barcode, description, price, original_price, cost_price, stock_quantity, status, thumbnail) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)` (Prepared Statement chèn bản ghi mới an toàn - hoàn toàn bỏ qua cột `weight` và `unit`).
*   **JavaScript & Logic Client-side**:
    - **Tự động sinh Slug theo thời gian thực (Real-time Slug Generation)**: Lắng nghe sự kiện gõ phím `input` trên ô nhập tên sản phẩm `#inp-name`. Lấy giá trị đó chuyển sang chữ thường, normalize loại bỏ toàn bộ dấu tiếng Việt, loại bỏ ký tự đặc biệt, chuyển khoảng trắng thành dấu gạch ngang `-` bằng Regex và gán ngay giá trị này vào ô nhập `#inp-slug` giúp tăng trải nghiệm nhập liệu cho quản trị viên.

---

## 11. Module Cập nhật Sản phẩm (`products/edit.php`)

*   **Chức năng chính**: Cho phép chỉnh sửa toàn bộ thông tin sản phẩm, xử lý thay thế ảnh cũ trên ổ đĩa vật lý, chuyển đổi nhanh trạng thái ẩn/hiện và duyệt nhanh sản phẩm.
*   **Luồng xử lý logic**:
    - Nhận ID sản phẩm từ URL, ép kiểu số nguyên để bảo vệ an toàn: `intval($_GET['id'])`.
    - Truy vấn chi tiết sản phẩm từ database. Nếu không tìm thấy sản phẩm hoạt động nào có ID khớp, thiết lập thông báo lỗi và chuyển hướng lập tức về danh sách.
    - Phân tích và xử lý 3 luồng nghiệp vụ POST khác nhau dựa trên tham số hành động gửi lên:
      - **Hành động `toggle_status`**: Đảo trạng thái nhanh của sản phẩm giữa `active` và `inactive` bằng câu lệnh UPDATE gọn nhẹ, sau đó tải lại trang hiện tại bằng `Location: $_SERVER['REQUEST_URI']`.
      - **Hành động `approve`**: Chỉ cho phép nếu người dùng có quyền quản trị tối cao (`has_perm('admin')`). Cập nhật nhanh trạng thái sản phẩm sang `active` và tải lại trang.
      - **Hành động `update` (Lưu chỉnh sửa toàn diện)**:
        1. Làm sạch và thu thập dữ liệu đầu vào tương tự module Thêm mới.
        2. Quản lý tệp ảnh đại diện thông minh:
           - Giữ lại tên ảnh cũ nếu không có tệp mới tải lên.
           - Nếu có tệp ảnh mới được chọn tải lên thành công: Gọi `upload_image()` lưu ảnh mới. Nếu thành công, kiểm tra xem ảnh cũ trước đó có tồn tại trên máy chủ hay không, sử dụng hàm `@unlink(đường_dẫn_ảnh_cũ)` để xóa tệp ảnh cũ khỏi ổ đĩa vật lý để tránh rác dung lượng bộ nhớ. Gán tên ảnh mới để chuẩn bị cập nhật DB.
        3. Thực thi SQL UPDATE Prepared Statement lưu toàn bộ thông tin mới, ghi nhận thời gian chỉnh sửa mới nhất `updated_at = NOW()`.
    > [!IMPORTANT]
    > **Thiếu hụt hoàn toàn tính năng cập nhật Trọng lượng và Đơn vị**: Khác với trang thêm mới, trong trang chỉnh sửa `edit.php`, **không hề có** các ô nhập Trọng lượng (`weight`) và Đơn vị tính (`unit`) trên biểu mẫu HTML. Luồng code PHP backend và câu lệnh SQL UPDATE cũng hoàn toàn bỏ qua hai trường này, khiến chúng không thể được cập nhật lại qua trang giao diện chỉnh sửa sản phẩm thông thường.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT p.*, c.name cat_name, b.name brand_name FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE p.id = ? AND p.is_deleted=0` (Prepared Statement lấy chi tiết sản phẩm chưa xóa mềm).
    - `UPDATE products SET status = '{trạng_thái_mới}' WHERE id = {id}` (Cập nhật nhanh trạng thái hoặc duyệt sản phẩm).
    - `UPDATE products SET category_id=?, brand_id=?, name=?, slug=?, sku=?, barcode=?, description=?, price=?, original_price=?, cost_price=?, stock_quantity=?, status=?, thumbnail=?, updated_at=NOW() WHERE id=?` (Prepared Statement cập nhật thông tin sản phẩm toàn diện - bỏ qua `weight` và `unit`).

---

## 12. Module Xóa mềm Sản phẩm (`products/delete.php`)

*   **Chức năng chính**: Di chuyển sản phẩm vào Thùng rác (Xóa mềm) mà không xóa bản ghi vật lý trong database.
*   **Luồng xử lý logic**:
    - Ràng buộc quyền quản lý sản phẩm thông qua hàm kiểm soát quyền hạn.
    - Nhận ID sản phẩm cần xóa từ URL và ép kiểu số nguyên: `$id = intval($_GET['id'])`.
    - Nếu ID hợp lệ lớn hơn 0:
      1. Thực hiện truy vấn thô để tìm kiếm tên sản phẩm phục vụ việc tạo thông báo cá nhân hóa: `SELECT name FROM products WHERE id=$id AND is_deleted=0`.
      2. Nếu sản phẩm tồn tại, thực thi câu lệnh SQL UPDATE thô để cập nhật cờ `is_deleted = 1` và lưu thời gian xóa thực tế `deleted_at = NOW()` của bản ghi đó.
      3. Đăng ký thông báo thành công dạng đặc biệt có chứa dấu nháy góc nhọn (Guillemets): `Đã xóa «{tên_sản_phẩm}» vào thùng rác.`.
      4. Chuyển hướng người dùng về trang danh sách sản phẩm.
    > [!IMPORTANT]
    > **Sử dụng SQL Thô (Không Prepared Statement)**: Khác biệt hoàn toàn so với các tệp tin khác, `delete.php` sử dụng câu lệnh SQL trực tiếp được ghép chuỗi thô từ biến `$id` đã qua ép kiểu số nguyên (`intval`), thay vì dùng đối tượng prepared statement.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT name FROM products WHERE id=$id AND is_deleted=0` (Truy vấn thô lấy tên sản phẩm).
    - `UPDATE products SET is_deleted=1, deleted_at=NOW() WHERE id=$id` (Truy vấn thô cập nhật cờ xóa mềm).

---

## 13. Module Nhân bản Sản phẩm (`products/clone.php`)

*   **Chức năng chính**: Tạo ra bản sao nhanh của một sản phẩm có sẵn, tự động điều chỉnh các thuộc tính duy nhất để tránh lỗi trùng lặp dữ liệu.
*   **Luồng xử lý logic & Các lỗi nghiêm trọng**:
    - Nhận ID sản phẩm gốc cần sao chép từ URL và ép kiểu số nguyên: `intval($_GET['id']??0)`.
    - Thực hiện truy vấn thô `SELECT * FROM products WHERE id=$id AND is_deleted=0` (không dùng Prepared Statement) để lấy toàn bộ dữ liệu chi tiết của sản phẩm gốc.
    - Thiết lập các giá trị thực tế cho sản phẩm nhân bản mới:
      - Tên sản phẩm sao chép được nối hậu tố: `tên_sản_phẩm_gốc . " (Bản sao)"` (không phải tiền tố `"[Copy] "`).
      - Sinh slug bằng hàm tiện ích kết hợp dấu mốc thời gian độc bản: `make_slug(tên_mới) . "-" . time()`.
      - Sinh mã SKU độc bản mới bằng cách nối thêm hậu tố số ngẫu nhiên: `sku_gốc . "-copy-" . rand(100,999)`. Nếu SKU gốc rỗng, gán về `null`.
      - Các thông tin Giá bán, Giá gốc, Giá vốn, Trọng lượng, Đơn vị, Danh mục, Thương hiệu được giữ nguyên.
      - **Tồn kho sản phẩm nhân bản**: Ép cưỡng chế mặc định về số `0` (không sao chép từ sản phẩm gốc).
      - **Trạng thái sản phẩm**: Ép cưỡng chế mặc định về trạng thái ẩn `'inactive'`.
      - **Ảnh đại diện (`thumbnail`)**: Hoàn toàn bị loại bỏ khỏi câu lệnh chèn INSERT, khiến sản phẩm nhân bản luôn trống ảnh đại diện lúc ban đầu.
    
    > [!CAUTION]
    > **Danh sách lỗi lập trình nghiêm trọng (Critical Programming Bugs)**:
    > 1. **Lỗi Sử Dụng Biến Chưa Định Nghĩa (Undefined Variable)**: Đoạn mã truyền biến `$admin['id']` vào câu lệnh binding tham số nhưng thực tế biến này **chưa từng được định nghĩa** trong tệp `clone.php` (do không nhúng `header.php` mà chỉ `require_once` các hàm helper), gây ra cảnh báo PHP Notice và chèn giá trị trống/không hợp lệ cho cột người tạo `created_by`.
    > 2. **Lỗi Sai Lệch Số Lượng Binding (Binding Mismatch Fatal Error)**: Câu lệnh INSERT có 17 tham số (17 ký tự `?` thực tế cần truyền) nhưng chuỗi định dạng kiểu dữ liệu trong hàm `bind_param` chỉ chứa **16 ký tự** `'iiisssssiiidsssi'`. Lỗi runtime nghiêm trọng này khiến PHP ném ra lỗi Fatal Mismatch và đổ vỡ luồng xử lý nhân bản.
    > 3. **Lỗi Trường Không Tồn Tại (Schema Mismatch)**: Câu lệnh SQL INSERT cố gắng chèn dữ liệu vào cột `short_desc`, tuy nhiên cột này **hoàn toàn không tồn tại** trong cấu trúc của bảng `products` được định nghĩa trong file cơ sở dữ liệu `database.sql`.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT * FROM products WHERE id=$id AND is_deleted=0` (Truy vấn thô lấy sản phẩm gốc).
    - `INSERT INTO products (category_id,brand_id,created_by,name,slug,sku,description,short_desc,price,original_price,cost_price,stock_quantity,weight,unit,status,meta_title,meta_description,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'inactive',?,?,?)` (Prepared Statement chèn sản phẩm nhân bản - bị lỗi binding tham số và cột không tồn tại).

---

## 14. Thùng rác & Quản lý Xóa vĩnh viễn (`products/trash.php`)

*   **Chức năng chính**: Quản lý các sản phẩm đã bị xóa mềm, hỗ trợ khôi phục dữ liệu, xóa vĩnh viễn và dọn sạch thùng rác đồng thời quản lý tệp tin vật lý trên máy chủ.
*   **Luồng xử lý logic**:
    - Chỉ cho phép tài khoản có quyền quản lý sản phẩm truy cập.
    - Quản lý biểu mẫu POST dựa trên hành động cụ thể gửi lên bằng việc đọc tham số POST `$_POST['action']` và `$_POST['id']`:
      - **Hành động `restore` (Khôi phục)**: Đưa sản phẩm trở lại danh sách bằng cách thực thi SQL UPDATE thô: `UPDATE products SET is_deleted=0,deleted_at=NULL WHERE id=$id`.
      - **Hành động `force_delete` (Xóa vĩnh viễn)**: Chỉ cho phép tài khoản có quyền quản trị tối cao (`has_perm('admin')`) thực thi.
        1. Truy vấn lấy thông tin tên ảnh đại diện của sản phẩm chuẩn bị xóa thông qua truy vấn thô.
        2. Nếu sản phẩm có ảnh đại diện được lưu, thực hiện xóa tệp ảnh khỏi ổ đĩa vật lý bằng hàm `@unlink(UPLOAD_PATH . tên_ảnh)`.
        3. Thực thi câu lệnh SQL DELETE vật lý để xóa sạch hoàn toàn dòng bản ghi ra khỏi bảng `products` bằng truy vấn thô.
      - **Hành động `empty_trash` (Dọn sạch thùng rác)**: Chỉ dành cho Admin.
        1. Truy vấn lấy toàn bộ tên tệp ảnh đại diện của tất cả các sản phẩm đang nằm trong trạng thái xóa mềm: `SELECT thumbnail FROM products WHERE is_deleted=1`.
        2. Duyệt qua mảng kết quả bằng vòng lặp và tiến hành xóa tất cả tệp ảnh tương ứng trên ổ đĩa vật lý bằng `@unlink`.
        3. Chạy duy nhất câu lệnh SQL DELETE xóa sạch toàn bộ các dòng bản ghi có cờ `is_deleted = 1` khỏi database.
    - Truy vấn danh sách hiển thị các sản phẩm bị xóa mềm sắp xếp theo thứ tự thời gian xóa mới nhất giảm dần.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `UPDATE products SET is_deleted=0,deleted_at=NULL WHERE id=$id` (Khôi phục sản phẩm qua truy vấn thô).
    - `SELECT thumbnail FROM products WHERE id=$id` (Lấy tên ảnh qua truy vấn thô trước khi xóa).
    - `DELETE FROM products WHERE id=$id` (Xóa vĩnh viễn sản phẩm chỉ định bằng SQL thô).
    - `SELECT thumbnail FROM products WHERE is_deleted=1` (Lấy danh sách ảnh trong thùng rác để dọn sạch).
    - `DELETE FROM products WHERE is_deleted=1` (Dọn sạch thùng rác bằng SQL thô).
    - `SELECT p.*, c.name cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_deleted=1 ORDER BY p.deleted_at DESC` (Lấy danh sách sản phẩm bị xóa mềm hiển thị lên bảng).

---

## 15. Module Quản lý Thương hiệu (`brands/index.php`)

*   **Chức năng chính**: CRUD quản lý thương hiệu sản phẩm, ngăn chặn xóa mồ côi dữ liệu thông qua ràng buộc toàn vẹn cơ sở dữ liệu.
*   **Luồng xử lý logic**:
    - **Phân Quyền Thực Tế**: Yêu cầu kiểm tra quyền danh mục `'categories'` thông qua `require_perm('categories')` thay vì một quyền riêng biệt của thương hiệu.
    - Xử lý các thao tác POST được gửi lên:
      - **Hành động `create` hoặc `edit`**:
        - Nhận dữ liệu nhập từ biểu mẫu, sinh slug tự động bằng `make_slug` nếu trống.
        - Xử lý upload hình ảnh logo thương hiệu bằng hàm helper `upload_image`.
        - Nếu là `create`: Chạy Prepared Statement chèn thương hiệu mới vào cơ sở dữ liệu.
        - Nếu là `edit`: Nhận ID thương hiệu cần sửa. Truy vấn lấy ảnh logo cũ trong database. Nếu người dùng đăng tải logo mới thành công, tiến hành xóa file logo cũ khỏi ổ đĩa vật lý bằng hàm `@unlink` và gán tên logo mới. Thực thi câu lệnh SQL UPDATE Prepared Statement cập nhật dữ liệu.
      - **Hành động `delete` (Ràng buộc toàn vẹn dữ liệu)**:
        1. Nhận ID thương hiệu cần xóa.
        2. Thực hiện truy vấn kiểm tra xem thương hiệu này có đang chứa sản phẩm hoạt động nào không: `SELECT COUNT(*) FROM products WHERE brand_id = ? AND is_deleted = 0`.
        3. Nếu số lượng sản phẩm lớn hơn 0, hệ thống lập tức chặn hành động xóa và đưa ra thông báo lỗi chi tiết nhằm tránh lỗi liên kết mồ côi (foreign key orphan/integrity constraint).
        4. Nếu không có sản phẩm nào liên kết, thực hiện câu lệnh SQL DELETE vật lý xóa thương hiệu khỏi bảng `brands` bằng truy vấn thô.
    - Truy vấn danh sách thương hiệu hiển thị lên bảng, đồng thời đếm số lượng sản phẩm đang hoạt động trực thuộc từng thương hiệu đó bằng truy vấn con lồng nhau để tối ưu hóa hiệu năng hiển thị.

    > [!WARNING]
    > **Lỗi Bất Tương Thích Cơ Sở Dữ Liệu (Schema Mismatch)**:
    > Bảng `brands` trong tệp cấu trúc cơ sở dữ liệu `database.sql` **hoàn toàn không có** hai cột `logo` và `website`. Tuy nhiên, mã nguồn PHP trong `brands/index.php` vẫn thực hiện chèn, cập nhật, truy vấn và hiển thị hình ảnh logo cùng đường dẫn website của thương hiệu.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `INSERT INTO brands (name, slug, logo, description, website, is_active) VALUES (?, ?, ?, ?, ?, ?)` (Prepared Statement tạo thương hiệu).
    - `SELECT logo FROM brands WHERE id = {id}` (Lấy logo cũ trước khi cập nhật qua truy vấn thô).
    - `UPDATE brands SET name=?, slug=?, logo=?, description=?, website=?, is_active=? WHERE id=?` (Prepared Statement sửa thương hiệu).
    - `SELECT COUNT(*) FROM products WHERE brand_id = ? AND is_deleted = 0` (Prepared Statement kiểm tra ràng buộc sản phẩm trước khi xóa thương hiệu).
    - `DELETE FROM brands WHERE id = {id}` (Xóa thương hiệu bằng truy vấn thô).
    - `SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id AND p.is_deleted=0) prod_count FROM brands b ORDER BY b.name` (Truy vấn danh sách thương hiệu kèm số lượng sản phẩm con).

---

## 16. Module Cấu trúc Cây Danh mục (`categories/index.php`)

*   **Chức năng chính**: Quản lý danh mục sản phẩm theo cấu trúc cây phân cấp vô hạn (Parent-Child Hierarchy), xử lý đệ quy hiển thị và bảo vệ toàn vẹn dữ liệu.
*   **Luồng xử lý logic & Giải thuật**:
    - **Xử lý POST**:
      - **Hành động `create` hoặc `edit`**: Thu thập dữ liệu tên, mô tả, thứ tự sắp xếp và trạng thái ẩn/hiện. Sinh slug tự động và upload ảnh đại diện của danh mục tương tự như các module khác. Thực hiện chèn mới (INSERT) hoặc cập nhật (UPDATE) tương ứng.
      - **Hành động `delete`**: Kiểm tra ràng buộc sản phẩm trực thuộc trước khi xóa (`SELECT COUNT(*) FROM products WHERE category_id = ?`). Nếu có sản phẩm liên kết, từ chối xóa để bảo vệ tính toàn vẹn của dữ liệu. Nếu trống, chạy SQL DELETE thô xóa danh mục khỏi bảng `categories`.
    - **Giải thuật xây dựng Cây danh mục (Category Tree Construction)**:
      - Để hiển thị danh mục phân cấp cha - con một cách khoa học, hệ thống xây dựng cây danh mục bằng giải thuật chia làm 2 vòng lặp tuyến tính (Time Complexity O(N)):
        1. Vòng lặp 1: Duyệt qua danh sách danh mục lấy từ DB, lọc ra các danh mục gốc (không có `parent_id` hoặc `parent_id` rỗng), gán vào mảng `$category_tree` theo định dạng `id => data` và khởi tạo một mảng con rỗng: `children = []`.
        2. Vòng lặp 2: Duyệt lại mảng danh mục, tìm các danh mục con (có chứa `parent_id`) và đẩy chúng vào mảng `children` nằm bên dưới nút danh mục gốc tương ứng.
    - **Giải thuật Đệ quy hiển thị Cây danh mục (Recursive Tree Rendering)**:
      - **Trong bảng hiển thị**: Sử dụng hàm đệ quy `render_category_tree($cats, $level)` để in mã HTML các phần tử. Khi có nhánh con (`children` không rỗng), hàm sẽ tự động gọi lại chính nó và tăng biến `$level + 1` để thực hiện thụt lề cấp 2, cấp 3 tương ứng.
      - **Trong hộp chọn danh mục cha (Dropdown Select)**: Sử dụng hàm đệ quy `render_parent_options($cats, $level, $exclude_id)`.
        - Thụt lề hiển thị bằng hàm: `str_repeat('— ', $level)` tạo các ký tự thụt đầu dòng trực quan.
        - **Bảo vệ tuần hoàn (Circular Reference Prevention)**: Truyền vào tham số `$exclude_id` chính là ID của danh mục đang chỉnh sửa. Nếu trong quá trình chạy đệ quy phát hiện ID danh mục trùng với `$exclude_id`, hệ thống sẽ bỏ qua (`continue`) không in ra. Điều này ngăn chặn triệt để lỗi logic người dùng chọn chính mình hoặc con của mình làm danh mục cha, gây ra vòng lặp vô hạn phá hỏng cấu trúc cơ sở dữ liệu.

    > [!IMPORTANT]
    > **Lỗi Phạm Vi Biến (Variable Scope Bug)**:
    > Hàm đệ quy `render_parent_options` cố gắng đọc biến `$edit_cat` từ bên ngoài để so sánh giá trị gán trạng thái `selected` cho hộp chọn. Tuy nhiên, hàm **không khai báo** `global $edit_cat;` và cũng không nhận biến này làm tham số truyền vào. Bug này dẫn đến một thông báo lỗi PHP Notice (Undefined variable) và làm mất chức năng tự động chọn danh mục cha khi chỉnh sửa danh mục.

    > [!WARNING]
    > **Lỗi Bất Tương Thích Cơ Sở Dữ Liệu (Schema Mismatch)**:
    > Bảng `categories` trong tệp cấu trúc cơ sở dữ liệu `database.sql` **hoàn toàn không có** cột `image`. Tuy nhiên, mã nguồn PHP trong `categories/index.php` vẫn thực hiện chèn, cập nhật và xử lý upload hình ảnh cho danh mục.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT c.*, p.name parent_name, (SELECT COUNT(*) FROM products pr WHERE pr.category_id=c.id AND pr.is_deleted=0) prod_count FROM categories c LEFT JOIN categories p ON p.id=c.parent_id ORDER BY c.parent_id IS NULL DESC, c.sort_order, c.name` (Lấy toàn bộ danh mục, thông tin danh mục cha và số lượng sản phẩm con).
    - `INSERT INTO categories (parent_id, name, slug, image, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)` (Prepared Statement chèn danh mục mới).
    - `UPDATE categories SET parent_id=?, name=?, slug=?, image=?, description=?, sort_order=?, is_active=? WHERE id=?` (Prepared Statement sửa danh mục).
    - `SELECT COUNT(*) FROM products WHERE category_id = ?` (Prepared Statement đếm sản phẩm liên kết trước khi xóa danh mục).
*   **JavaScript & Logic Client-side**:
    - **Đóng/Mở nhánh cây danh mục**: Thiết lập sự kiện click trên các nút toggle `.category-toggle`. Khi click, tìm vùng chứa con tương ứng `children-{id}`. Sử dụng thuộc tính `style.display` để ẩn (`none`) hoặc hiện (`block`) nhánh con, đồng thời hoán đổi icon mũi tên góc mở linh hoạt trên màn hình.

---

## 17. Hệ thống Quản lý & Phân quyền Người dùng (`users/index.php`)

*   **Chức năng chính**: CRUD quản lý tài khoản quản trị viên, băm bảo mật mật khẩu mật mã và phân quyền chi tiết cho từng tài khoản.
*   **Luồng xử lý logic**:
    - Giới hạn quyền truy cập bằng hàm bắt buộc quyền quản trị thành viên: `require_perm('users')`.
    - Xử lý các thao tác POST được gửi lên máy chủ:
      - **Hành động `create` (Thêm tài khoản mới)**:
        1. Validate họ tên, username, email đúng cấu trúc.
        2. Kiểm tra trùng lặp email hoặc username trong hệ thống bằng Prepared Statement (`SELECT id FROM users WHERE username=? OR email=?`). Nếu trùng, trả về thông báo lỗi và chặn tạo tài khoản.
        3. Sử dụng giải thuật băm một chiều bảo mật `password_hash($pw, PASSWORD_BCRYPT)` để mã hóa mật khẩu nhập vào trước khi lưu trữ vào DB.
        4. Thực thi chèn tài khoản mới bằng Prepared Statement.
      - **Hành động `edit` (Sửa tài khoản)**:
        1. Cập nhật các thông tin cơ bản: họ tên, email, vai trò, số điện thoại và trạng thái.
        2. **Cập nhật mật khẩu tùy chọn**: Nếu quản trị viên nhập mật khẩu mới vào ô sửa (độ dài >= 6 ký tự), hệ thống tự động băm mật khẩu mới bằng `password_hash` và chạy một câu lệnh SQL thô cập nhật mật khẩu riêng biệt cho tài khoản đó: `UPDATE users SET password='$hash' WHERE id=$uid`.
      - **Hành động `toggle` (Khóa/Mở khóa tài khoản)**:
        - **Bảo vệ tự khóa**: Hệ thống kiểm tra xem ID người dùng gửi lên có trùng với ID tài khoản đang đăng nhập hay không (`$uid === $admin['id']`). Nếu trùng, lập tức chặn hành động để ngăn quản trị viên tự khóa chính mình ra khỏi hệ thống.
        - Nếu hợp lệ, chạy truy vấn thô đảo ngược trạng thái hoạt động: `UPDATE users SET is_active = 1 - is_active WHERE id = $uid`.
      - **Hành động `delete` (Xóa tài khoản)**:
        - Chỉ cho phép nếu người dùng có quyền tối cao Admin.
        - Kiểm tra ngăn tự xóa chính mình tương tự hành động khóa.
        - Thực thi câu lệnh DELETE thô vật lý xóa tài khoản khỏi bảng `users`: `DELETE FROM users WHERE id = $uid`.

    > [!CAUTION]
    > **LỖ HỔNG BẢO MẬT NGHIÊM TRỌNG (Critical SQL Injection Vulnerability)**:
    > Ở luồng tìm kiếm thành viên, từ khóa truy vấn `$_GET['q']` được gán vào biến `$search` chỉ qua hàm `trim` mà **không hề được làm sạch, không được escape**, và **được ghép trực tiếp bằng chuỗi thô** vào mệnh đề WHERE của SQL: `WHERE u.full_name LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%'`. Sau đó, câu lệnh SQL này được thực thi trực tiếp qua hàm `$db->query()`. Lỗ hổng kinh điển này cho phép tin tặc có thể chèn các câu lệnh SQL tùy ý để vượt qua xác thực hoặc khai thác dữ liệu nhạy cảm.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT id FROM users WHERE username = ? OR email = ?` (Prepared Statement kiểm tra trùng username hoặc email).
    - `INSERT INTO users (role_id, full_name, username, email, password) VALUES (?, ?, ?, ?, ?)` (Prepared Statement tạo người dùng kèm mật khẩu đã băm).
    - `UPDATE users SET full_name=?, email=?, role_id=?, is_active=?, phone=? WHERE id=?` (Prepared Statement sửa thông tin cơ bản).
    - `UPDATE users SET password = '$hash' WHERE id = $uid` (Truy vấn thô đổi mật khẩu mới).
    - `UPDATE users SET is_active = 1 - is_active WHERE id = $uid` (Khóa/Mở khóa tài khoản qua truy vấn thô).
    - `DELETE FROM users WHERE id = $uid` (Xóa tài khoản vật lý qua truy vấn thô).
    - `SELECT u.*, r.display_name role_display FROM users u JOIN roles r ON r.id = u.role_id WHERE u.full_name LIKE '%$search%'... ORDER BY u.created_at DESC` (Truy vấn thô danh sách người dùng kèm lỗi SQL Injection từ khóa tìm kiếm).

---

## 18. Bộ điều khiển API AJAX Thao tác nhanh (`ajax/quick_action.php`)

*   **Chức năng chính**: Tiếp nhận các yêu cầu HTTP POST bằng AJAX từ giao diện máy khách, xử lý nghiệp vụ backend và trả về định dạng dữ liệu chuẩn JSON.
*   **Luồng xử lý logic & Giải thuật**:
    - Gọi hàm xác thực đăng nhập bắt buộc `require_login()`.
    - Khai báo tiêu đề gửi trả dữ liệu chuẩn JSON cho trình duyệt: `header('Content-Type: application/json; charset=utf-8')`.
    - Chặn các phương thức HTTP không hợp lệ: Nếu phương thức gửi lên không phải POST, đặt mã trạng thái HTTP 405 (Method Not Allowed) và trả về thông báo lỗi JSON, ngắt script.
    - Định nghĩa hàm xử lý lỗi nhanh `json_error($msg, $code)` đặt mã lỗi HTTP tương ứng, in chuỗi JSON lỗi và dừng chương trình.
    - Điều khiển logic dựa trên tham số `$_POST['action']` bằng cấu trúc switch-case:
      - **Trường hợp `create_product`**: Kiểm tra quyền sản phẩm, validate dữ liệu đầu vào.
        > [!NOTE]
        > **Xử lý Trọng lượng và Đơn vị**: Khác biệt hoàn toàn so với biểu mẫu thêm mới thông thường, API AJAX **có xử lý** hai trường Trọng lượng (`weight` kiểu số thực `'d'`) và Đơn vị tính (`unit` kiểu chuỗi `'s'`) khi chèn dữ liệu.
        
        > [!CAUTION]
        > **Lỗi Nghiêm Trọng Runtime (Undefined Variable)**: Tương tự như tệp nhân bản, API sử dụng biến `$admin['id']` cho trường người tạo nhưng biến này **không hề được khởi tạo** trong `ajax/quick_action.php` (do không nhúng `header.php`), dẫn đến PHP Notice và chèn giá trị trống vào cơ sở dữ liệu.
        
        > [!WARNING]
        > **Schema Mismatch (Cột Không Tồn Tại)**: Cố gắng chèn dữ liệu vào trường `short_desc`, tuy nhiên cột này **không tồn tại** trong bảng `products` của tệp `database.sql`.
      - **Trường hợp `update_product` (Xây dựng truy vấn cập nhật động - Dynamic SQL Builder)**:
        - Giúp cập nhật nhanh một hoặc nhiều trường bất kỳ của sản phẩm mà không cần gửi toàn bộ biểu mẫu.
        - Khởi tạo mảng trường cần sửa `$fields = []`, mảng giá trị `$params = []` và chuỗi định dạng kiểu dữ liệu `$types = ''`.
        - Khi phát hiện biến POST cụ thể được truyền lên (ví dụ `$_POST['name']`): Đẩy `"name=?"` vào mảng `$fields`, đẩy giá trị đã làm sạch vào `$params`, nối kí tự `'s'` vào `$types`.
        - Hỗ trợ cập nhật linh hoạt trường `weight` (loại `'d'`) và `unit` (loại `'s'`) cùng 15 trường dữ liệu khác.
        - Nối mảng trường thành câu lệnh SQL động hoàn chỉnh: `UPDATE products SET ` . `implode(',', $fields)` . ` WHERE id = ?`.
        - Đẩy ID sản phẩm vào vị trí cuối cùng của mảng tham số, nối kí tự `'i'` vào chuỗi kiểu dữ liệu và thực thi bằng Prepared Statement an toàn chống SQL Injection.
      - **Trường hợp `delete_product`**: Gọi truy vấn thô cập nhật nhanh cờ `is_deleted = 1` của sản phẩm: `UPDATE products SET is_deleted=1, deleted_at=NOW() WHERE id=$id`.
      - **Trường hợp `restore_product`**: Gọi truy vấn thô khôi phục cập nhật cờ `is_deleted = 0` và `deleted_at = NULL`: `UPDATE products SET is_deleted=0, deleted_at=NULL WHERE id=$id`.
      - **Trường hợp `toggle_status`**: Truy vấn trạng thái hiện tại từ DB bằng SQL thô, đảo ngược trạng thái và cập nhật lại vào DB bằng Prepared Statement. Trả về JSON chứa trạng thái mới hoạt động.
      - **Trường hợp `toggle_featured`**: Hoán đổi cờ sản phẩm nổi bật giữa `1` và `0`, thực thi cập nhật DB bằng Prepared Statement và trả trạng thái mới.
      - **Trường hợp `update_sort`**: Tiếp nhận giá trị số thứ tự sắp xếp mới, cập nhật cột `sort_order` tương ứng bằng Prepared Statement.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `UPDATE products SET {danh_sách_trường_động_được_chuẩn_hóa} WHERE id = ?` (Prepared Statement cập nhật động sản phẩm bằng AJAX).
    - `UPDATE products SET is_deleted=1, deleted_at=NOW() WHERE id = $id` (Truy vấn thô xóa sản phẩm qua AJAX).
    - `UPDATE products SET is_deleted=0, deleted_at=NULL WHERE id = $id` (Truy vấn thô khôi phục sản phẩm qua AJAX).
    - `UPDATE products SET status = ? WHERE id = ?` (Prepared Statement đảo trạng thái hiển thị).
    - `UPDATE products SET is_featured = ? WHERE id = ?` (Prepared Statement đảo cờ nổi bật).
    - `UPDATE products SET sort_order = ? WHERE id = ?` (Prepared Statement cập nhật số thứ tự).

---

## 19. API Tìm kiếm Sản phẩm Thời gia thực (`ajax/search_products.php`)

*   **Chức năng chính**: Cung cấp dữ liệu tìm kiếm sản phẩm nhanh (Autocomplete) cho hộp tìm kiếm bằng phương thức GET và xuất kết quả JSON.
*   **Luồng xử lý logic**:
    - Gọi hàm bảo mật đăng nhập và khai báo Content-Type dạng JSON.
    - Tiếp nhận từ khóa tìm kiếm qua tham số URL `$_GET['q']`. Làm sạch khoảng trắng bằng `trim`.
    - Giới hạn số lượng bản ghi trả về tối đa thông qua tham số `$_GET['limit']`, khống chế trần không vượt quá 20 bản ghi để bảo vệ tài nguyên máy chủ: `limit = min(20, intval(limit))`.
    - **Chặn từ khóa quá ngắn (Performance Optimization)**: Kiểm tra độ dài từ khóa bằng `strlen($q)`. Nếu từ khóa ngắn hơn 2 ký tự, lập tức trả về mảng JSON rỗng và dừng chương trình. Cơ chế này ngăn chặn việc MySQL phải quét toàn bộ bảng dữ liệu lớn (Table Scan) với các từ khóa quá chung chung, giảm tải đáng kể cho Database Server.
    - Thực thi truy vấn Prepared Statement tìm kiếm tương đối `LIKE` trên cả 3 trường thông tin: Tên sản phẩm, Mã SKU, và Mã vạch (Barcode) của các sản phẩm đang hoạt động.
    - Sử dụng hàm `array_map` duyệt qua mảng kết quả lấy từ database để định dạng gọn nhẹ các trường thông tin cần thiết và format sẵn tiền tệ sang định dạng Việt Nam đồng trước khi xuất ra dữ liệu JSON cuối cùng.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `SELECT p.id, p.name, p.sku, p.price, p.stock_quantity, c.name cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_deleted=0 AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?) ORDER BY p.name LIMIT ?` (Prepared Statement tìm kiếm sản phẩm đa tiêu chí kết hợp giới hạn số lượng).

---

## 20. Seeder Khởi tạo Dữ liệu Mẫu (`seed.php`)

*   **Chức năng chính**: Xóa sạch dữ liệu cũ và chèn đồng loạt dữ liệu mẫu chất lượng cao vào 7 bảng cơ sở dữ liệu khác nhau để thiết lập môi trường chạy thử nghiệm dự án.
*   **Luồng xử lý logic & Giải thuật**:
    - Thiết lập kết nối cơ sở dữ liệu thông qua hàm helper.
    - Chạy chuỗi lệnh SQL DELETE dọn dẹp sạch sẽ các bản ghi có sẵn trong các bảng: `products`, `categories`, `brands`, `warehouses`, `promotions`, `combos` để chuẩn bị cho quá trình tạo dữ liệu sạch (Fresh Seed).
    - Khởi tạo các mảng dữ liệu mẫu được định nghĩa sẵn trong mã nguồn bao gồm:
      - 6 Danh mục sản phẩm công nghệ (Điện thoại, Laptop, Tablet, Phụ kiện, Âm thanh, Gaming).
      - 6 Thương hiệu công nghệ nổi tiếng (Apple, Samsung, Dell, Sony, Logitech, Razer).
      - 3 Kho chứa hàng vật lý (Hà Nội, TP.HCM, Đà Nẵng).
      - 15 Sản phẩm công nghệ flagship cao cấp có đầy đủ thông tin chi tiết (tên, giá bán, tồn kho, trạng thái hiển thị bán, ảnh mô phỏng).
      - 2 Chương trình khuyến mãi giảm giá theo phần trăm và theo giá cố định.
      - 2 Combo sản phẩm (Combo Gaming Essentials và Apple Ecosystem) đi kèm tỷ lệ chiết khấu giảm giá của combo.
    
    > [!WARNING]
    > **Lỗi Bất Tương Thích Cơ Sở Dữ Liệu Cực Kỳ Nghiêm Trọng (Critical Schema Mismatch)**:
    > Tệp `seed.php` chứa hàng loạt lỗi bất tương thích nghiêm trọng so với cấu trúc cơ sở dữ liệu thực tế được định nghĩa trong `database.sql`, khiến tệp này hoàn toàn không thể thực thi thành công trên hệ thống:
    > 1. **Bảng Không Tồn Tại**: Tệp thực hiện xóa và chèn dữ liệu mẫu vào các bảng `warehouses`, `promotions`, `combos`, và `combo_products`. Tuy nhiên, cả 4 bảng này **hoàn toàn không có** trong tệp cấu trúc cơ sở dữ liệu `database.sql`.
    > 2. **Cột Không Tồn Tại**: Truy vấn chèn sản phẩm mẫu cố gắng chèn dữ liệu vào cột `image`, nhưng thực tế trong bảng `products` của `database.sql` cột này được đặt tên là `thumbnail`.
    
    - **Giải thuật vòng lặp chèn quan hệ (Relationship Insertion)**:
      - Sử dụng các vòng lặp `foreach` duyệt qua từng mảng dữ liệu mẫu và chạy câu lệnh INSERT chèn vào cơ sở dữ liệu.
      - Đối với các bảng có quan hệ nhiều - nhiều hoặc khóa ngoại phân cấp phức tạp:
        - Sau khi chèn bản ghi chính (ví dụ chèn Combo mới vào bảng `combos`), lấy ngay ID vừa được sinh tự động trong cơ sở dữ liệu bằng thuộc tính `$db->insert_id`.
        - Tiếp tục chạy một vòng lặp con bên trong để chèn các bản ghi liên kết sản phẩm trực thuộc combo đó vào bảng trung gian `combo_products` sử dụng ID cha vừa thu được, hoàn thành cấu trúc quan hệ toàn vẹn trong cơ sở dữ liệu.
*   **Truy vấn cơ sở dữ liệu (SQL Queries)**:
    - `DELETE FROM {tên_bảng} WHERE id > 0` (Dọn dẹp dữ liệu bảng).
    - `INSERT INTO categories (name, description, created_at) VALUES (...)` (Tạo danh mục mẫu).
    - `INSERT INTO brands (name, description, created_at) VALUES (...)` (Tạo thương hiệu mẫu).
    - `INSERT INTO warehouses (name, address, is_active, created_at) VALUES (...)` (Tạo kho bãi mẫu).
    - `INSERT INTO products (name, description, price, category_id, brand_id, stock_quantity, status, image, created_at) VALUES (...)` (Tạo sản phẩm mẫu liên kết danh mục và thương hiệu).
    - `INSERT INTO promotions (name, description, discount_type, discount_value, start_date, end_date, is_active, category_id, brand_id, created_at) VALUES (...)` (Tạo khuyến mãi mẫu liên kết khóa ngoại động).
    - `INSERT INTO combos (name, description, discount_percentage, is_active, created_at) VALUES (...)` (Tạo combo chính).
    - `INSERT INTO combo_products (combo_id, product_id) VALUES (...)` (Tạo bản ghi liên kết nhiều-nhiều giữa combo và sản phẩm mẫu).
