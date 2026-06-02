<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/functions.php";
require_login();
$admin = auth();
$current_page = basename($_SERVER["PHP_SELF"]);
$current_dir = basename(dirname($_SERVER["PHP_SELF"]));
$db = db();
$total_products = $db->query("SELECT COUNT(*) FROM products WHERE is_deleted=0")->fetch_row()[0];
$total_users = $db->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
function is_active_page(array $pages): string
{
    global $current_page, $current_dir;
    foreach ($pages as $p) {
        if ($current_page === $p || $current_dir === $p) {
            return "active";
        }
        if (strpos($current_dir . "/" . $current_page, $p) === 0) {
            return "active";
        }
    }
    return "";
}
?>
<!DOCTYPE html><html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= isset($page_title) ? e($page_title) : "Admin" ?> — ProductHub</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<style>
:root {
  --bg: #f8fafc;
  --surface: rgba(255, 255, 255, 0.65);
  --surface2: rgba(255, 255, 255, 0.4);
  --border: rgba(255, 255, 255, 0.5);
  --border-highlight: rgba(255, 255, 255, 0.9);
  --accent: #6366f1; 
  --accent2: #a855f7;
  --accent-light: rgba(99, 102, 241, 0.12);
  --success: #10b981;
  --danger: #f43f5e;
  --warning: #f59e0b;
  --text: #0f172a;
  --muted: #64748b;
  --sidebar-w: 280px;
  --glass-blur: blur(20px);
  --shadow-sm: 0 2px 4px rgba(0,0,0,0.02);
  --shadow-glass: 0 8px 32px rgba(15, 23, 42, 0.04);
  --shadow-lg: 0 12px 40px rgba(15, 23, 42, 0.08);
}
* { box-sizing: border-box; }
body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); margin: 0; min-height: 100vh; position: relative; overflow-x: hidden; }

.aurora-bg { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: -1; overflow: hidden; background: #f8fafc; pointer-events: none; }
.aurora-1, .aurora-2, .aurora-3 { position: absolute; filter: blur(120px); opacity: 0.45; border-radius: 50%; animation: float 20s infinite ease-in-out alternate; }
.aurora-1 { width: 700px; height: 700px; background: rgba(99, 102, 241, 0.35); top: -15%; left: -10%; } 
.aurora-2 { width: 600px; height: 600px; background: rgba(168, 85, 247, 0.25); bottom: -10%; right: -5%; animation-delay: -5s; } 
.aurora-3 { width: 500px; height: 500px; background: rgba(14, 165, 233, 0.3); top: 30%; left: 40%; animation-delay: -10s; } 
@keyframes float { 0% { transform: translate(0, 0) scale(1); } 50% { transform: translate(50px, -50px) scale(1.1); } 100% { transform: translate(-30px, 30px) scale(0.95); } }

h1, h2, h3, h4, h5, h6, .sidebar-brand h5, .topbar-title { font-family: 'Plus Jakarta Sans', sans-serif; }

.sidebar { position: fixed; top: 0; left: 0; width: var(--sidebar-w); height: 100vh; background: var(--surface); backdrop-filter: var(--glass-blur); -webkit-backdrop-filter: var(--glass-blur); border-right: 1px solid var(--border); display: flex; flex-direction: column; z-index: 1000; overflow-y: auto; box-shadow: var(--shadow-glass); border-top: 1px solid var(--border-highlight); }
.sidebar::-webkit-scrollbar { width: 4px; } .sidebar::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.1); border-radius: 4px; }
.sidebar-brand { padding: 28px 24px 20px; border-bottom: 1px solid var(--border); display: flex; flex-direction: column; gap: 4px; position: relative; }
.sidebar-brand::after { content: ''; position: absolute; bottom: -1px; left: 0; width: 100%; height: 1px; background: linear-gradient(90deg, transparent, var(--border-highlight), transparent); }
.sidebar-brand h5 { margin: 0; font-size: 1.25rem; font-weight: 800; letter-spacing: -0.5px; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
.sidebar-brand small { color: var(--muted); font-size: 0.75rem; font-weight: 600; letter-spacing: 0.5px;}

.sidebar-nav { padding: 20px 16px; flex: 1; }
.nav-section { font-size: 0.65rem; font-weight: 700; letter-spacing: 1.5px; color: #94a3b8; text-transform: uppercase; padding: 20px 12px 10px; margin-top: 4px; display: flex; align-items: center; gap: 8px; }
.nav-section::before { display: none; }
.nav-section i { font-size: 0.8rem; opacity: 0.7; }
.nav-section-link { font-size: 0.65rem; font-weight: 700; letter-spacing: 1.5px; color: #94a3b8; text-transform: uppercase; padding: 12px; text-decoration: none !important; border-radius: 12px; transition: all 0.3s ease; display: flex; align-items: center; gap: 8px; margin: 0; }
.nav-section-link:hover { background: var(--accent-light); color: var(--accent) !important; }
.nav-item { margin-bottom: 4px; }
.nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; color: var(--muted); text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); position: relative; border: 1px solid transparent; }
.nav-link:hover { background: rgba(255,255,255,0.5); color: var(--text); border-color: var(--border-highlight); box-shadow: var(--shadow-sm); transform: translateX(4px); }
.nav-link.active { background: var(--surface); color: var(--accent); box-shadow: var(--shadow-sm); border-color: var(--border-highlight); transform: translateX(4px); font-weight: 700; }
.nav-link.active::before { content: ''; position: absolute; left: -16px; top: 50%; transform: translateY(-50%); width: 4px; height: 20px; background: linear-gradient(180deg, var(--accent), var(--accent2)); border-radius: 0 4px 4px 0; }
.nav-link i { font-size: 1.1rem; width: 24px; text-align: center; flex-shrink: 0; transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
.nav-link:hover i { transform: scale(1.15) rotate(-5deg); color: var(--accent); }
.nav-badge { margin-left: auto; font-size: 0.7rem; padding: 4px 10px; border-radius: 20px; background: #fff; box-shadow: var(--shadow-sm); border: 1px solid var(--border); color: var(--text); font-family: 'JetBrains Mono', monospace; font-weight: 700; }
.nav-badge.danger { color: var(--danger); background: #fff0f2; border-color: #ffe4e6; }
.nav-badge.warning { color: var(--warning); background: #fffbeb; border-color: #fef3c7; }

.sidebar-footer { padding: 20px; border-top: 1px solid var(--border); background: rgba(255,255,255,0.3); }
.user-card { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 16px; background: rgba(255,255,255,0.8); box-shadow: var(--shadow-sm); border: 1px solid var(--border-highlight); transition: all 0.3s ease; }
.user-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-glass); }
.user-avatar { width: 42px; height: 42px; border-radius: 14px; background: linear-gradient(135deg, var(--accent), var(--accent2)); display: flex; align-items: center; justify-content: center; font-size: 1rem; font-weight: 700; color: #fff; flex-shrink: 0; box-shadow: 0 6px 14px rgba(99,102,241,0.25); font-family: 'Plus Jakarta Sans', sans-serif; }
.user-name { font-size: 0.9rem; font-weight: 700; color: var(--text); font-family: 'Plus Jakarta Sans', sans-serif; } 
.user-role { font-size: 0.75rem; color: var(--muted); font-weight: 500; }

.main-wrap { margin-left: var(--sidebar-w); min-height: 100vh; display: flex; flex-direction: column; }
.topbar { position: sticky; top: 0; z-index: 100; background: rgba(255, 255, 255, 0.4); backdrop-filter: var(--glass-blur); -webkit-backdrop-filter: var(--glass-blur); border-bottom: 1px solid var(--border); padding: 0 40px; height: 76px; display: flex; align-items: center; justify-content: space-between; }
.topbar-title { font-size: 1.25rem; font-weight: 800; color: var(--text); letter-spacing: -0.5px; }
.page-content { padding: 40px; flex: 1; }

.card-dark { background: var(--surface); backdrop-filter: var(--glass-blur); -webkit-backdrop-filter: var(--glass-blur); border: 1px solid var(--border); border-top: 1px solid var(--border-highlight); border-left: 1px solid var(--border-highlight); border-radius: 24px; overflow: hidden; box-shadow: var(--shadow-glass); transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1); }
.card-dark:hover { box-shadow: var(--shadow-lg); transform: translateY(-4px); }
.card-dark-header { padding: 24px 32px; border-bottom: 1px solid rgba(255,255,255,0.4); display: flex; align-items: center; justify-content: space-between; font-weight: 700; font-size: 1.05rem; background: rgba(255,255,255,0.2); color: var(--text); font-family: 'Plus Jakarta Sans', sans-serif; }
.card-dark-body { padding: 32px; }

.stat-card { background: var(--surface); backdrop-filter: var(--glass-blur); -webkit-backdrop-filter: var(--glass-blur); border: 1px solid var(--border); border-top: 1px solid var(--border-highlight); border-left: 1px solid var(--border-highlight); border-radius: 24px; padding: 28px; box-shadow: var(--shadow-glass); transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1); position: relative; overflow: hidden; }
.stat-card::before { content:''; position:absolute; top:0; left:0; width:100%; height:100%; background: linear-gradient(135deg, rgba(255,255,255,0.4) 0%, rgba(255,255,255,0) 100%); z-index: 0; pointer-events: none; }
.stat-card > * { position: relative; z-index: 1; }
.stat-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); }
.stat-icon { width: 56px; height: 56px; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; flex-shrink: 0; align-self: flex-start; box-shadow: inset 0 2px 4px rgba(255,255,255,0.8), 0 4px 12px rgba(0,0,0,0.05); background: #fff; }

.table-dark-custom { border-collapse: separate; border-spacing: 0 8px; width: 100%; margin-top: -8px; }
.table-dark-custom th { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); padding: 16px 24px; border: none; background: transparent; }
.table-dark-custom td { padding: 20px 24px; font-size: 0.95rem; vertical-align: middle; color: var(--text); background: rgba(255,255,255,0.5); border-top: 1px solid var(--border-highlight); border-bottom: 1px solid var(--border); transition: all 0.3s ease; }
.table-dark-custom tr td:first-child { border-left: 1px solid var(--border-highlight); border-top-left-radius: 16px; border-bottom-left-radius: 16px; }
.table-dark-custom tr td:last-child { border-right: 1px solid var(--border); border-top-right-radius: 16px; border-bottom-right-radius: 16px; }
.table-dark-custom tr:hover td { background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.02); transform: scale(1.01); }

.badge-status { padding: 8px 14px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; box-shadow: inset 0 2px 4px rgba(255,255,255,0.8), var(--shadow-sm); border: 1px solid; }
.badge-active { background: #ecfdf5; color: var(--success); border-color: #a7f3d0; }
.badge-inactive { background: #f1f5f9; color: var(--muted); border-color: #e2e8f0; }
.badge-pending { background: #fffbeb; color: var(--warning); border-color: #fef3c7; }
.badge-rejected { background: #fff1f2; color: var(--danger); border-color: #ffe4e6; }
.badge-featured { background: #eef2ff; color: var(--accent); border-color: #e0e7ff; }

.form-control-dark, .form-select-dark { background: rgba(255,255,255,0.7); border: 1px solid rgba(0,0,0,0.1); color: var(--text); border-radius: 14px; padding: 14px 20px; font-size: 0.95rem; width: 100%; transition: all 0.3s ease; box-shadow: inset 0 2px 4px rgba(0,0,0,0.02); font-family: 'Inter', sans-serif; }
.form-control-dark:focus, .form-select-dark:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-light), inset 0 2px 4px rgba(0,0,0,0.02); background: #fff; }
.form-control-dark::placeholder { color: #94a3b8; }
.form-label-dark { font-size: 0.9rem; font-weight: 600; color: var(--text); margin-bottom: 10px; display: block; }

.btn-accent { background: linear-gradient(135deg, var(--accent), var(--accent2)); color: #fff; border: none; border-radius: 14px; padding: 12px 24px; font-size: 0.95rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 10px; transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1); text-decoration: none; box-shadow: inset 0 2px 4px rgba(255,255,255,0.3), 0 8px 16px rgba(99, 102, 241, 0.25); font-family: 'Plus Jakarta Sans', sans-serif; }
.btn-accent:hover { transform: translateY(-3px); box-shadow: inset 0 2px 4px rgba(255,255,255,0.3), 0 12px 20px rgba(99, 102, 241, 0.35); color: #fff; }
.btn-ghost { background: rgba(255,255,255,0.6); color: var(--text); border: 1px solid rgba(0,0,0,0.05); border-radius: 14px; padding: 12px 24px; font-size: 0.95rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 10px; text-decoration: none; transition: all 0.3s ease; box-shadow: var(--shadow-sm); font-family: 'Plus Jakarta Sans', sans-serif; }
.btn-ghost:hover { border-color: var(--accent); color: var(--accent); background: #fff; transform: translateY(-2px); box-shadow: var(--shadow-glass); }
.btn-danger-ghost { background: rgba(255,255,255,0.6); color: var(--danger); border: 1px solid rgba(244, 63, 94, 0.2); border-radius: 14px; padding: 12px 24px; font-size: 0.95rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 10px; transition: all 0.3s; box-shadow: var(--shadow-sm); font-family: 'Plus Jakarta Sans', sans-serif; }
.btn-danger-ghost:hover { background: #fff1f2; border-color: var(--danger); transform: translateY(-2px); box-shadow: var(--shadow-glass); }
.btn-sm-icon { width: 44px; height: 44px; border-radius: 14px; border: 1px solid rgba(0,0,0,0.05); background: rgba(255,255,255,0.6); color: var(--text); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: all 0.3s ease; text-decoration: none; box-shadow: var(--shadow-sm); }
.btn-sm-icon:hover { background: #fff; border-color: var(--accent); color: var(--accent); transform: translateY(-3px); box-shadow: var(--shadow-glass); }

.alert-dark { border-radius: 18px; padding: 16px 24px; font-size: 0.95rem; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 14px; box-shadow: var(--shadow-glass); border: 1px solid; border-top: 1px solid var(--border-highlight); background: rgba(255,255,255,0.8); backdrop-filter: var(--glass-blur); -webkit-backdrop-filter: var(--glass-blur); }
.alert-success-dark { border-left: 6px solid var(--success); color: var(--success); }
.alert-danger-dark { border-left: 6px solid var(--danger); color: var(--danger); }
.alert-warning-dark { border-left: 6px solid var(--warning); color: var(--warning); }
.alert-info-dark { border-left: 6px solid var(--accent); color: var(--accent); }
.alert-dark i { font-size: 1.4rem; }

.prod-thumb { width: 56px; height: 56px; object-fit: cover; border-radius: 14px; border: 1px solid var(--border); box-shadow: var(--shadow-sm); }
.prod-thumb-placeholder { width: 56px; height: 56px; border-radius: 14px; background: rgba(255,255,255,0.5); border: 1px dashed rgba(0,0,0,0.1); display: flex; align-items: center; justify-content: center; color: var(--muted); font-size: 1.4rem; }
.search-wrap { position: relative; }
.search-wrap i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 1rem; pointer-events: none; }
.search-input { padding-left: 44px !important; border-radius: 20px !important; }
.breadcrumb-dark .breadcrumb-item a { color: var(--muted); text-decoration: none; font-size: 0.9rem; font-weight: 500; transition: color 0.2s; }
.breadcrumb-dark .breadcrumb-item a:hover { color: var(--accent); }
.breadcrumb-dark .breadcrumb-item.active { color: var(--text); font-weight: 600; }
</style>
</head><body>
<div class="aurora-bg"><div class="aurora-1"></div><div class="aurora-2"></div><div class="aurora-3"></div></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand"><h5>⬡ Quản Lý Cửa Hàng</h5><small>Admin Panel</small></div>
    <nav class="sidebar-nav">
        <div class="nav-section" style="border-top:none;margin-top:0"><i class="bi bi-speedometer2"></i>Tổng quan</div>
        <div class="nav-item"><a href="<?= BASE_URL ?>/index.php" class="nav-link <?= is_active_page([ "index.php" ]) ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></div>
        <div class="nav-section"><a href="<?= BASE_URL ?>/products/index.php" class="nav-link nav-section-link <?= is_active_page([ "products" ]) ?>"><i class="bi bi-collection-fill"></i>Sản phẩm</a></div>
        <div class="nav-item"><a href="<?= BASE_URL ?>/products/index.php" class="nav-link <?= $current_page === "index.php" && $current_dir === "products" ? "active" : "" ?>"><i class="bi bi-box-seam"></i> Tất cả sản phẩm<span class="nav-badge"><?= $total_products ?></span></a></div>
        <div class="nav-item"><a href="<?= BASE_URL ?>/products/create.php" class="nav-link <?= is_active_page([ "create.php" ]) ?>"><i class="bi bi-plus-square"></i> Thêm sản phẩm</a></div>
        <div class="nav-item"><a href="<?= BASE_URL ?>/products/trash.php" class="nav-link <?= is_active_page([ "trash.php" ]) ?>"><i class="bi bi-trash3"></i> Thùng rác</a></div>
        <div class="nav-section"><a href="<?= BASE_URL ?>/categories/index.php" class="nav-link nav-section-link <?= is_active_page([ "categories" ]) ?>"><i class="bi bi-diagram-3-fill"></i>Danh mục</a></div>
        <div class="nav-item"><a href="<?= BASE_URL ?>/categories/index.php" class="nav-link <?= is_active_page([ "categories/index.php" ]) ?>"><i class="bi bi-grid-3x3-gap"></i> Danh mục</a></div>
        <div class="nav-item"><a href="<?= BASE_URL ?>/brands/index.php" class="nav-link <?= is_active_page([ "brands" ]) ?>"><i class="bi bi-award"></i> Thương hiệu</a></div>
        <?php if (has_perm("users")): ?>
        <div class="nav-section"><i class="bi bi-gear-fill"></i>Hệ thống</div>
        <div class="nav-item"><a href="<?= BASE_URL ?>/users/index.php" class="nav-link <?= is_active_page([ "users" ]) ?>"><i class="bi bi-person-lines-fill"></i> Người dùng<span class="nav-badge"><?= $total_users ?></span></a></div>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= mb_strtoupper(mb_substr($admin["full_name"], 0, 1)) ?></div>
            <div style="flex:1;min-width:0"><div class="user-name text-truncate"><?= e($admin["full_name"]) ?></div><div class="user-role"><?= e( $admin["role_name"] ?? "Admin" ) ?></div></div>
            <a href="<?= BASE_URL ?>/profile.php" class="btn-sm-icon" data-tooltip="Hồ sơ"><i class="bi bi-person-circle"></i></a>
            <a href="<?= BASE_URL ?>/logout.php" class="btn-sm-icon" data-tooltip="Đăng xuất"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </div>
</aside>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const activeLink = document.querySelector('.sidebar .nav-link.active');
    if (activeLink) {
        activeLink.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>
<div class="main-wrap">
    <header class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn-sm-icon d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list"></i></button>
            <div>
                <div class="topbar-title"><?= isset($page_title) ? e($page_title) : "Dashboard" ?></div>
                <?php if (!empty($breadcrumb)): ?>
                <nav><ol class="breadcrumb breadcrumb-dark mb-0">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                    <?php foreach ($breadcrumb as $label => $url): ?>
                    <li class="breadcrumb-item <?= $url ? "" : "active" ?>"><?= $url ? "<a href='$url'>" . e($label) . "</a>" : e($label) ?></li>
                    <?php endforeach; ?>
                </ol></nav>
                <?php endif; ?>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted-d" style="font-size:.78rem;font-family:'JetBrains Mono',monospace"><?= date("d/m/Y H:i") ?></span>
        </div>
    </header>
    <div class="page-content">
<?php
$fs = get_flash("success");
$fe = get_flash("error");
$fw = get_flash("warning");
if ($fs) {
    echo "<div class='alert-dark alert-success-dark'><i class='bi bi-check-circle-fill'></i>" . e($fs) . "</div>";
}
if ($fe) {
    echo "<div class='alert-dark alert-danger-dark'><i class='bi bi-x-circle-fill'></i>" . e($fe) . "</div>";
}
if ($fw) {
    echo "<div class='alert-dark alert-warning-dark'><i class='bi bi-exclamation-triangle-fill'></i>" . e($fw) . "</div>";
}


?>
