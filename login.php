<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/functions.php";
session_start_safe();
if (auth()) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $u = trim($_POST["username"] ?? "");
    $p = $_POST["password"] ?? "";
    if ($u && $p) {
        $stmt = db()->prepare("SELECT u.*,r.permissions,r.name as role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=? AND u.is_active=1");
        $stmt->bind_param("s", $u);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($p, $user["password"])) {
            $_SESSION["admin_user"] = $user;
            db()->query("UPDATE users SET last_login=NOW() WHERE id={$user["id"]}");
            header("Location: " . BASE_URL . "/index.php");
            exit();
        }
        $error = "Tên đăng nhập hoặc mật khẩu không đúng.";
    } else {
        $error = "Vui lòng nhập đầy đủ thông tin.";
    }
}
?><!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đăng nhập — ProductHub</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Sora',sans-serif;background:#f8f9fa;color:#212529;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.glow{position:fixed;width:600px;height:600px;border-radius:50%;background:radial-gradient(circle,rgba(99,102,241,.12),transparent 70%);pointer-events:none}
.glow-1{top:-200px;left:-100px}.glow-2{bottom:-200px;right:-100px}
.box{background:#ffffff;border:1px solid #dee2e6;border-radius:20px;padding:44px 40px;width:100%;max-width:420px;position:relative;z-index:1}
.logo{font-size:1.3rem;font-weight:700;letter-spacing:1px;background:linear-gradient(135deg,#6366f1,#8b5cf6);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:6px}
.subtitle{color:#6c757d;font-size:.85rem;margin-bottom:30px}
.label{font-size:.8rem;font-weight:600;color:#6c757d;margin-bottom:6px;display:block}
.inp{width:100%;background:#f8f9fa;border:1px solid #dee2e6;color:#212529;border-radius:9px;padding:11px 14px 11px 38px;font-size:.9rem;font-family:'Sora',sans-serif;transition:border-color .15s}
.inp:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.15)}
.inp-wrap{position:relative;margin-bottom:18px}.inp-icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#6c757d}
.btn{width:100%;background:#6366f1;color:#fff;border:none;border-radius:9px;padding:12px;font-size:.92rem;font-weight:600;cursor:pointer;font-family:'Sora',sans-serif;transition:opacity .15s;display:flex;align-items:center;justify-content:center;gap:8px;margin-top:6px}
.btn:hover{opacity:.85}.err{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fca5a5;border-radius:9px;padding:11px 14px;font-size:.84rem;margin-bottom:18px;display:flex;align-items:center;gap:8px}
.demo{background:rgba(99,102,241,.08);border:1px solid rgba(99,102,241,.2);border-radius:9px;padding:12px 14px;font-size:.78rem;color:#a5b4fc;margin-top:18px}.demo b{color:#c4b5fd}
</style></head><body>
<div class="glow glow-1"></div><div class="glow glow-2"></div>
<div class="box">
    <div class="logo">⬡ Quản lý cửa hàng</div>
    <div class="subtitle">Đăng nhập vào hệ thống quản trị</div>
    <?php if ($error): ?><div class="err"><i class="bi bi-x-circle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
        <label class="label">Tên đăng nhập</label>
        <div class="inp-wrap"><i class="bi bi-person inp-icon"></i><input type="text" name="username" class="inp" placeholder="Nhập username..." value="<?= htmlspecialchars( $_POST["username"] ?? "" ) ?>" required autofocus></div>
        <label class="label">Mật khẩu</label>
        <div class="inp-wrap"><i class="bi bi-lock inp-icon"></i><input type="password" name="password" class="inp" placeholder="Nhập mật khẩu..." required></div>
        <button type="submit" class="btn"><i class="bi bi-arrow-right-circle"></i> Đăng nhập</button>
    </form>
    <div class="demo"><b>Demo accounts:</b> superadmin / admin / editor1 / viewer1<br><b>Password:</b> password</div>
</div></body></html>
