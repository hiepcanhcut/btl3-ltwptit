<?php
$page_title = "Hồ sơ cá nhân";
$breadcrumb = ["Hồ sơ" => null];
require_once __DIR__ . "/includes/header.php";
require_login();
$db = db();

$user = $db->query("SELECT u.*,r.display_name role_display,r.permissions FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id={$admin["id"]}")->fetch_assoc();

$errors = [];
$success_msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $act = $_POST["_action"] ?? "";

    if ($act === "update_profile") {
        $fn = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        if (!$fn) {
            $errors[] = "Họ tên không được để trống";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Email không hợp lệ";
        }
        $chk = $db->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $chk->bind_param("si", $email, $admin["id"]);
        $chk->execute();
        if ($chk->get_result()->num_rows) {
            $errors[] = "Email đã được dùng bởi tài khoản khác";
        }

        if (empty($errors)) {
            $s = $db->prepare("UPDATE users SET full_name=?,email=?,phone=? WHERE id=?");
            $s->bind_param("sssi", $fn, $email, $phone, $admin["id"]);
            $s->execute();
            $_SESSION["admin_user"]["full_name"] = $fn;
            flash("success", "Đã cập nhật hồ sơ.");
            header("Location: " . BASE_URL . "/profile.php");
            exit();
        }
    }

    if ($act === "change_password") {
        $old = $_POST["old_password"] ?? "";
        $new = $_POST["new_password"] ?? "";
        $cfm = $_POST["confirm_password"] ?? "";
        if (!password_verify($old, $user["password"])) {
            $errors[] = "Mật khẩu hiện tại không đúng";
        }
        if (strlen($new) < 6) {
            $errors[] = "Mật khẩu mới ít nhất 6 ký tự";
        }
        if ($new !== $cfm) {
            $errors[] = "Xác nhận mật khẩu không khớp";
        }
        if (empty($errors)) {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $db->query("UPDATE users SET password='$hash' WHERE id={$admin["id"]}");
            flash("success", "Đã đổi mật khẩu thành công.");
            header("Location: " . BASE_URL . "/profile.php");
            exit();
        }
    }
}

$my_logs = 0;
$my_prods = $db->query("SELECT COUNT(*) FROM products WHERE created_by={$admin["id"]} AND is_deleted=0")->fetch_row()[0];
$last_logs = [];
?>

<?php if (!empty($errors)): ?>
<div class="alert-dark alert-danger-dark mb-3"><i class="bi bi-x-circle-fill"></i><div><?= implode("<br>", $errors) ?></div></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-dark text-center p-4 mb-3">
            <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:700;color:#fff;margin:0 auto 16px">
                <?= mb_strtoupper(mb_substr($user["full_name"], 0, 1)) ?>
            </div>
            <div style="font-size:1.1rem;font-weight:700"><?= e($user["full_name"]) ?></div>
            <div class="mono text-muted-d" style="font-size:.82rem">@<?= e($user["username"]) ?></div>
            <div class="mt-2"><span class="badge-status badge-active"><?= e($user["role_display"]) ?></span></div>
            <div class="mt-3" style="font-size:.8rem;color:var(--muted)">
                <i class="bi bi-clock me-1"></i>
                Đăng nhập cuối: <?= $user["last_login"] ? date("d/m/Y H:i", strtotime($user["last_login"])) : "Chưa có dữ liệu" ?>
            </div>
        </div>

        <div class="card-dark p-3 mb-3">
            <div class="form-label-dark mb-3">Thống kê hoạt động</div>
            <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid var(--border)">
                <span style="font-size:.84rem;color:var(--muted)">Sản phẩm đã tạo</span>
                <span class="mono" style="font-weight:700;color:var(--success)"><?= number_format($my_prods) ?></span>
            </div>
            <div class="d-flex justify-content-between py-2">
                <span style="font-size:.84rem;color:var(--muted)">Ngày tham gia</span>
                <span style="font-size:.82rem"><?= date("d/m/Y", strtotime($user["created_at"])) ?></span>
            </div>
        </div>

        <div class="card-dark p-3">
            <div class="form-label-dark mb-3">Quyền hạn</div>
            <?php
            $perms = json_decode($user["permissions"] ?? "{}", true);
            if (isset($perms["all"])): ?>
            <span class="badge-status badge-active"><i class="bi bi-shield-check"></i> Toàn quyền (Superadmin)</span>
            <?php else:$perm_labels = [
                    "products" => "Sản phẩm",
                    "users" => "Người dùng",
                    "categories" => "Danh mục",
                    "brands" => "Thương hiệu",
                    "admin" => "Quản trị"
                ];
                foreach ($perm_labels as $key => $label):
                    if (isset($perms[$key])): ?>
                    <div class="d-flex align-items-center gap-2 mb-1"><i class="bi bi-check-circle-fill" style="color:var(--success);font-size:.8rem"></i><span style="font-size:.82rem"><?= $label ?></span></div>
                    <?php endif; endforeach;endif; ?>
        </div>
    </div>

    <div class="col-lg-8 d-flex flex-column gap-3">
        <div class="card-dark">
            <div class="card-dark-header"><i class="bi bi-person-gear me-2 text-accent"></i>Cập nhật thông tin</div>
            <div class="card-dark-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="_action" value="update_profile">
                    <div class="col-md-6">
                        <label class="form-label-dark">Họ và tên *</label>
                        <input type="text" name="full_name" class="form-control-dark" value="<?= e($user["full_name"]) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-dark">Username (không đổi được)</label>
                        <input type="text" class="form-control-dark" value="<?= e($user["username"]) ?>" readonly style="opacity:.5">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-dark">Email *</label>
                        <input type="email" name="email" class="form-control-dark" value="<?= e($user["email"]) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-dark">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control-dark" value="<?= e($user["phone"] ?? "") ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn-accent"><i class="bi bi-check-lg"></i> Lưu thông tin</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card-dark">
            <div class="card-dark-header"><i class="bi bi-key me-2 text-accent"></i>Đổi mật khẩu</div>
            <div class="card-dark-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="_action" value="change_password">
                    <div class="col-md-4">
                        <label class="form-label-dark">Mật khẩu hiện tại *</label>
                        <input type="password" name="old_password" class="form-control-dark" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-dark">Mật khẩu mới *</label>
                        <input type="password" name="new_password" class="form-control-dark" required minlength="6">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-dark">Xác nhận mật khẩu *</label>
                        <input type="password" name="confirm_password" class="form-control-dark" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn-accent" style="background:var(--warning)" data-confirm="Đổi mật khẩu?"><i class="bi bi-key"></i> Đổi mật khẩu</button>
                    </div>
                </form>
            </div>
        </div>
</div>
<?php require_once __DIR__ . "/includes/footer.php"; ?>
