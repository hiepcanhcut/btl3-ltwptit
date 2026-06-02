<?php
$page_title = "Quản lý người dùng";
$breadcrumb = ["Người dùng" => null];
require_once __DIR__ . "/../includes/header.php";
require_perm("users");
$db = db();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $act = $_POST["_action"] ?? "";
    if ($act === "create") {
        $fn = trim($_POST["full_name"] ?? "");
        $un = trim($_POST["username"] ?? "");
        $em = trim($_POST["email"] ?? "");
        $pw = $_POST["password"] ?? "";
        $role = intval($_POST["role_id"] ?? 2);
        $err = [];
        if (!$fn) {
            $err[] = "Họ tên bắt buộc";
        }
        if (!$un) {
            $err[] = "Username bắt buộc";
        }
        if (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
            $err[] = "Email không hợp lệ";
        }
        if (strlen($pw) < 6) {
            $err[] = "Mật khẩu ít nhất 6 ký tự";
        }
        $chk = $db->query("SELECT id FROM users WHERE username='$un' OR email='$em'");
        if ($chk && $chk->num_rows) {
            $err[] = "Username/email đã tồn tại";
        }
        if (empty($err)) {
            $hash = password_hash($pw, PASSWORD_BCRYPT);
            $db->query("INSERT INTO users (role_id,full_name,username,email,password) VALUES ($role,'$fn','$un','$em','$hash')");
            flash("success", "Đã tạo tài khoản «$un».");
        } else {
            flash("error", implode(", ", $err));
        }
        header("Location: " . BASE_URL . "/users/index.php");
        exit();
    }
    if ($act === "edit") {
        $uid = intval($_POST["user_id"]);
        $fn = trim($_POST["full_name"] ?? "");
        $em = trim($_POST["email"] ?? "");
        $role = intval($_POST["role_id"] ?? 2);
        $active = isset($_POST["is_active"]) ? 1 : 0;
        $ph = trim($_POST["phone"] ?? "");
        $db->query("UPDATE users SET full_name='$fn',email='$em',role_id=$role,is_active=$active,phone='$ph' WHERE id=$uid");
        if (!empty($_POST["new_password"]) && strlen($_POST["new_password"]) >= 6) {
            $hash = password_hash($_POST["new_password"], PASSWORD_BCRYPT);
            $db->query("UPDATE users SET password='$hash' WHERE id=$uid");
        }
        flash("success", "Đã cập nhật.");
        header("Location: " . BASE_URL . "/users/index.php");
        exit();
    }
    if ($act === "toggle") {
        $uid = intval($_POST["user_id"]);
        if ($uid === $admin["id"]) {
            flash("error", "Không thể tự khóa.");
        } else {
            $db->query("UPDATE users SET is_active=1-is_active WHERE id=$uid");
            flash("success", "Đã đổi trạng thái.");
        }
        header("Location: " . BASE_URL . "/users/index.php");
        exit();
    }
    if ($act === "delete" && has_perm("admin")) {
        $uid = intval($_POST["user_id"]);
        if ($uid === $admin["id"]) {
            flash("error", "Không thể xóa mình.");
        } else {
            $db->query("DELETE FROM users WHERE id=$uid");
            flash("success", "Đã xóa.");
        }
        header("Location: " . BASE_URL . "/users/index.php");
        exit();
    }
}
$search = trim($_GET["q"] ?? "");
$where = $search ? "WHERE u.full_name LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%'" : "";
$users = $db
    ->query("SELECT u.*,r.display_name role_display FROM users u JOIN roles r ON r.id=u.role_id $where ORDER BY u.created_at DESC")
    ->fetch_all(MYSQLI_ASSOC);
$roles = $db->query("SELECT * FROM roles ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$edit_id = intval($_GET["edit"] ?? 0);
$edit_user = null;
if ($edit_id) {
    $edit_user = $db->query("SELECT * FROM users WHERE id=$edit_id")->fetch_assoc();
}
?>
<div class="row g-3">
<div class="col-lg-<?= $edit_user ? "8" : "12" ?>">
<div class="card-dark"><div class="card-dark-header">
<span><i class="bi bi-people me-2 text-accent"></i>Người dùng <span class="mono text-muted-d">(<?= count($users) ?>)</span></span>
<div class="d-flex gap-2 align-items-center">
<form class="d-flex gap-2" method="GET"><div class="search-wrap"><i class="bi bi-search"></i><input type="text" name="q" class="form-control-dark search-input" value="<?= e( $search ) ?>" placeholder="Tìm..."></div><button type="submit" class="btn-ghost" style="padding:9px 14px"><i class="bi bi-search"></i></button></form>
<button class="btn-accent" onclick="document.getElementById('modal-create').style.display='flex'"><i class="bi bi-person-plus"></i> Thêm</button>
</div></div>
<table class="table-dark-custom"><thead><tr><th>Người dùng</th><th>Email</th><th>Vai trò</th><th>Trạng thái</th><th>Đăng nhập cuối</th><th width="110" style="text-align:center">Thao tác</th></tr></thead><tbody>
<?php foreach ($users as $u): ?>
<tr><td><div class="d-flex align-items-center gap-2">
<div class="user-avatar" style="width:32px;height:32px;font-size:.78rem"><?= mb_strtoupper(mb_substr($u["full_name"], 0, 1)) ?></div>
<div><div style="font-weight:600;font-size:.85rem"><?= e($u["full_name"]) ?> <?= $u["id"] === $admin["id"] ? '<span style="font-size:.68rem;background:rgba(99,102,241,.2);color:var(--accent);padding:1px 6px;border-radius:4px">Bạn</span>' : "" ?></div><div class="mono text-muted-d" style="font-size:.74rem">@<?= e($u["username"]) ?></div></div></div></td>
<td style="font-size:.82rem"><?= e($u["email"]) ?></td>
<td><span class="badge-status badge-active" style="font-size:.72rem"><?= e($u["role_display"]) ?></span></td>
<td><?= $u["is_active"] ? '<span class="badge-status badge-active">Hoạt động</span>' : '<span class="badge-status badge-inactive">Bị khóa</span>' ?></td>
<td class="text-muted-d" style="font-size:.78rem"><?= $u["last_login"] ? date("d/m/Y H:i", strtotime($u["last_login"])) : "Chưa đăng nhập" ?></td>
<td><div class="d-flex gap-1 justify-content-center">
<a href="?edit=<?= $u["id"] ?>" class="btn-sm-icon" data-tooltip="Sửa"><i class="bi bi-pencil"></i></a>
<?php if ($u["id"] !== $admin["id"]): ?>
<form method="POST" style="display:inline"><input type="hidden" name="_action" value="toggle"><input type="hidden" name="user_id" value="<?= $u[ "id" ] ?>"><button class="btn-sm-icon" data-tooltip="<?= $u["is_active"] ? "Khóa" : "Mở khóa" ?>" style="color:<?= $u["is_active"] ? "var(--warning)" : "var(--success)" ?>"><i class="bi bi-<?= $u["is_active"] ? "lock" : "unlock" ?>"></i></button></form>
<?php if ( has_perm("admin") ): ?><form method="POST" style="display:inline"><input type="hidden" name="_action" value="delete"><input type="hidden" name="user_id" value="<?= $u[ "id" ] ?>"><button class="btn-sm-icon" style="color:var(--danger)" data-confirm="Xóa «<?= addslashes( $u["username"] ) ?>»?" data-tooltip="Xóa"><i class="bi bi-trash"></i></button></form><?php endif; ?>
<?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div></div>

<?php if ($edit_user): ?>
<div class="col-lg-4"><div class="card-dark">
<div class="card-dark-header"><i class="bi bi-person-gear me-2 text-accent"></i>Sửa: <?= e( $edit_user["username"] ) ?><a href="?" class="btn-sm-icon ms-auto" style="width:24px;height:24px"><i class="bi bi-x"></i></a></div>
<div class="card-dark-body"><form method="POST" class="d-flex flex-column gap-3">
<input type="hidden" name="_action" value="edit"><input type="hidden" name="user_id" value="<?= $edit_user["id"] ?>">
<div><label class="form-label-dark">Họ và tên</label><input type="text" name="full_name" class="form-control-dark" value="<?= e( $edit_user["full_name"] ) ?>"></div>
<div><label class="form-label-dark">Email</label><input type="email" name="email" class="form-control-dark" value="<?= e($edit_user["email"]) ?>"></div>
<div><label class="form-label-dark">SĐT</label><input type="text" name="phone" class="form-control-dark" value="<?= e($edit_user["phone"] ?? "") ?>"></div>
<div><label class="form-label-dark">Vai trò</label><select name="role_id" class="form-select-dark"><?php foreach ($roles as $r): ?><option value="<?= $r[ "id" ] ?>" <?= $r["id"] == $edit_user["role_id"] ? "selected" : "" ?>><?= e($r["display_name"]) ?></option><?php endforeach; ?></select></div>
<label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" name="is_active" value="1" <?= $edit_user["is_active"] ? "checked" : "" ?> style="accent-color:var(--accent)"><span style="font-size:.84rem">Kích hoạt</span></label>
<div><label class="form-label-dark">Mật khẩu mới (để trống = không đổi)</label><input type="password" name="new_password" class="form-control-dark" placeholder="Tối thiểu 6 ký tự"></div>
<button type="submit" class="btn-accent" style="justify-content:center"><i class="bi bi-check-lg"></i> Lưu</button>
</form></div></div></div>
<?php endif; ?>
</div>

<div id="modal-create" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9999;align-items:center;justify-content:center">
<div style="background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:28px;width:100%;max-width:480px">
<div class="d-flex justify-content-between align-items-center mb-4"><span style="font-weight:700"><i class="bi bi-person-plus me-2 text-accent"></i>Thêm tài khoản</span><button onclick="document.getElementById('modal-create').style.display='none'" class="btn-sm-icon"><i class="bi bi-x"></i></button></div>
<form method="POST" class="d-flex flex-column gap-3"><input type="hidden" name="_action" value="create">
<div class="row g-3">
<div class="col-6"><label class="form-label-dark">Họ và tên *</label><input type="text" name="full_name" class="form-control-dark" required></div>
<div class="col-6"><label class="form-label-dark">Username *</label><input type="text" name="username" class="form-control-dark" required></div>
<div class="col-6"><label class="form-label-dark">Email *</label><input type="email" name="email" class="form-control-dark" required></div>
<div class="col-6"><label class="form-label-dark">Vai trò</label><select name="role_id" class="form-select-dark"><?php foreach ( $roles as $r ): ?><option value="<?= $r["id"] ?>"><?= e($r["display_name"]) ?></option><?php endforeach; ?></select></div>
<div class="col-12"><label class="form-label-dark">Mật khẩu *</label><input type="password" name="password" class="form-control-dark" required minlength="6"></div>
</div>
<button type="submit" class="btn-accent" style="justify-content:center"><i class="bi bi-person-plus"></i> Tạo tài khoản</button>
</form></div></div>
<?php require_once __DIR__ . "/../includes/footer.php"; ?>
