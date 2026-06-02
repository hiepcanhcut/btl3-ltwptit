<?php
require_once __DIR__ . "/../includes/header.php";
require_perm("products");
$db = db();

if ($_SERVER["REQUEST_METHOD"] === "POST" && !empty($_POST["ids"])) {
    $ids = array_map("intval", $_POST["ids"]);
    $in = implode(",", $ids);
    $act = $_POST["bulk_action"] ?? "";

    switch ($act) {
        case "activate":
            $db->query("UPDATE products SET status = 'active' WHERE id IN ($in)");
            break;
        case "deactivate":
            $db->query("UPDATE products SET status = 'inactive' WHERE id IN ($in)");
            break;
        case "delete":
            $db->query("UPDATE products SET is_deleted = 1, deleted_at = NOW() WHERE id IN ($in)");
            break;
        case "feature":
            $db->query("UPDATE products SET is_featured = 1 WHERE id IN ($in)");
            break;
        case "unfeature":
            $db->query("UPDATE products SET is_featured = 0 WHERE id IN ($in)");
            break;
    }
    if ($act) {
        flash("success", "Đã thực hiện thao tác hàng loạt thành công.");
        echo "<script>window.location.href='" . $_SERVER["REQUEST_URI"] . "';</script>";
        exit();
    }
}

$page_title = "Quản lý sản phẩm";
$breadcrumb = ["Sản phẩm" => null];

$stats = [
    "total" => $db->query("SELECT COUNT(*) FROM products WHERE is_deleted = 0")->fetch_row()[0],
    "active" => $db->query("SELECT COUNT(*) FROM products WHERE status = 'active' AND is_deleted = 0")->fetch_row()[0],
    "featured" => $db->query("SELECT COUNT(*) FROM products WHERE is_featured = 1 AND is_deleted = 0")->fetch_row()[0],
    "total_value" => $db->query("SELECT COALESCE(SUM(price * stock_quantity), 0) FROM products WHERE is_deleted = 0")->fetch_row()[0]
];

$search = trim($_GET["q"] ?? "");
$status = $_GET["status"] ?? "";
$cat_id = intval($_GET["category_id"] ?? 0);
$brand_id = intval($_GET["brand_id"] ?? 0);
$price_min = intval($_GET["price_min"] ?? 0);
$price_max = intval($_GET["price_max"] ?? 0);

$sort = $_GET["sort"] ?? "created_at";
$dir = strtoupper($_GET["dir"] ?? "DESC") === "ASC" ? "ASC" : "DESC";
$page = max(1, intval($_GET["page"] ?? 1));
$per_page = 15;

if (!in_array($sort, ["name", "price", "created_at", "stock_quantity"])) {
    $sort = "created_at";
}

$where = ["p.is_deleted = 0"];
$params = [];
$types = "";

if ($search) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like]);
    $types .= "sss";
}
if ($status) {
    $where[] = "p.status = ?";
    $params[] = $status;
    $types .= "s";
}
if ($cat_id) {
    $where[] = "p.category_id = ?";
    $params[] = $cat_id;
    $types .= "i";
}
if ($brand_id) {
    $where[] = "p.brand_id = ?";
    $params[] = $brand_id;
    $types .= "i";
}
if ($price_min) {
    $where[] = "p.price >= ?";
    $params[] = $price_min;
    $types .= "i";
}
if ($price_max) {
    $where[] = "p.price <= ?";
    $params[] = $price_max;
    $types .= "i";
}

$wsql = implode(" AND ", $where);

$cs = $db->prepare("SELECT COUNT(*) FROM products p WHERE $wsql");
if ($params) {
    $cs->bind_param($types, ...$params);
}
$cs->execute();
$total = $cs->get_result()->fetch_row()[0];
$pag = paginate($total, $per_page, $page);

$ap = array_merge($params, [$per_page, $pag["offset"]]);
$at = $types . "ii";
$stmt = $db->prepare("
    SELECT p.*, c.name cat_name 
    FROM products p 
    LEFT JOIN categories c ON c.id = p.category_id 
    WHERE $wsql 
    ORDER BY p.`$sort` $dir 
    LIMIT ? OFFSET ?
");
$stmt->bind_param($at, ...$ap);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$categories = $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$brands = $db->query("SELECT id, name FROM brands WHERE is_active = 1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);

function burl(array $o = []): string
{
    $b = array_filter(array_merge($_GET, $o), fn($v) => $v !== "" && $v !== 0 && $v !== null);
    if (!isset($o["page"])) {
        unset($b["page"]);
    }
    return "?" . http_build_query($b);
}

function sort_link(string $col, string $label): string
{
    global $sort, $dir;
    $nd = $sort === $col && $dir === "DESC" ? "ASC" : "DESC";
    $ic = $sort === $col ? ($dir === "ASC" ? "bi-sort-up-alt" : "bi-sort-down") : "bi-arrow-down-up";
    return "<a href='" .
        burl(["sort" => $col, "dir" => $nd]) .
        "' class='text-decoration-none text-muted' style='font-size: 0.75rem; font-weight: 700;'>$label <i class='bi $ic ms-1'></i></a>";
}

$sm = [
    "active" => ["Hiển thị", "active", "bi-check-circle"],
    "inactive" => ["Ẩn", "inactive", "bi-dash-circle"],
    "pending" => ["Chờ duyệt", "pending", "bi-clock-history"],
    "rejected" => ["Từ chối", "rejected", "bi-x-circle"]
];
?>

<div class="row g-3 mb-4">
    <?php
    $stat_items = [
        ["total", "Tổng sản phẩm", "bi-box-seam", "rgba(99, 102, 241, 0.12)", "var(--accent)"],
        ["active", "Đang bán", "bi-eye", "rgba(16, 185, 129, 0.12)", "var(--success)"],
        ["featured", "Nổi bật", "bi-star-fill", "rgba(168, 85, 247, 0.12)", "var(--accent2)"],
        ["total_value", "Tổng giá trị", "bi-currency-dollar", "rgba(6, 182, 212, 0.12)", "#06b6d4", true]
    ];
    foreach ($stat_items as $item):
        $val = isset($item[5]) ? money($stats[$item[0]]) : number_format($stats[$item[0]]); ?>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex gap-3 align-items-center py-3 px-3">
            <div class="stat-icon" style="background: <?= $item[3] ?>; color: <?= $item[4] ?>; width: 44px; height: 44px; border-radius: 12px; font-size: 1.25rem;">
                <i class="bi <?= $item[2] ?>"></i>
            </div>
            <div>
                <div style="font-size: .7rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px;"><?= $item[1] ?></div>
                <div style="font-size: 1.05rem; font-weight: 800; color: var(--text);"><?= $val ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card-dark mb-4">
    <div class="card-dark-body p-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="q" class="form-control-dark" value="<?= e( $search ) ?>" placeholder="Tìm tên, SKU, barcode..." style="padding: 10px 16px;">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select-dark" style="padding: 10px 16px;">
                    <option value="">Trạng thái</option>
                    <option value="active" <?= $status === "active" ? "selected" : "" ?>>Hiển thị</option>
                    <option value="inactive" <?= $status === "inactive" ? "selected" : "" ?>>Ẩn</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="category_id" class="form-select-dark" style="padding: 10px 16px;">
                    <option value="">Danh mục</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c["id"] ?>" <?= $cat_id == $c["id"] ? "selected" : "" ?>><?= e($c["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="brand_id" class="form-select-dark" style="padding: 10px 16px;">
                    <option value="">Thương hiệu</option>
                    <?php foreach ($brands as $b): ?>
                        <option value="<?= $b["id"] ?>" <?= $brand_id == $b["id"] ? "selected" : "" ?>><?= e($b["name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <input type="number" name="price_min" class="form-control-dark" placeholder="Giá từ" value="<?= $price_min ?: "" ?>" style="padding: 10px 12px;">
                <input type="number" name="price_max" class="form-control-dark" placeholder="Đến" value="<?= $price_max ?: "" ?>" style="padding: 10px 12px;">
            </div>
            <div class="col-md-1 d-flex gap-1 justify-content-end">
                <button type="submit" class="btn-accent p-2" title="Lọc"><i class="bi bi-funnel-fill"></i></button>
                <a href="index.php" class="btn-ghost p-2" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
        <div class="d-flex gap-2 mt-2 align-items-center flex-wrap" style="font-size: .75rem;">
            <span class="text-muted fw-bold uppercase">Lọc nhanh:</span>
            <?php foreach (["active" => "Đang bán", "inactive" => "Tạm ẩn"] as $k => $v): ?>
                <a href="<?= burl(["status" => $k]) ?>" class="btn-ghost py-1 px-2 text-decoration-none <?= $status === $k ? "text-primary border-primary" : "" ?>"><?= $v ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card-dark">
    <div class="card-dark-header py-3 px-4 d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-box-seam me-2 text-accent"></i>Sản phẩm <span class="text-muted">(<?= number_format($total) ?>)</span></span>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/exports/index.php" class="btn-ghost py-2 px-3" style="font-size: .8rem;"><i class="bi bi-download"></i> Xuất Excel</a>
            <?php if (has_perm("products")): ?>
                <a href="create.php" class="btn-accent py-2 px-3" style="font-size: .8rem;"><i class="bi bi-plus-lg"></i> Thêm sản phẩm</a>
            <?php endif; ?>
        </div>
    </div>
    
    <form method="POST" id="bulk-form">
        <div class="d-flex align-items-center justify-content-between px-3 py-2" style="border-bottom:1px solid var(--border); background:rgba(0,0,0,0.02)">
            <div class="d-flex gap-2">
                <select name="bulk_action" class="form-select-dark py-1 px-2" style="width:auto; font-size:.8rem; border-radius:8px;">
                    <option value="">-- Thao tác hàng loạt --</option>
                    <option value="activate">Bật hiển thị</option>
                    <option value="deactivate">Tắt hiển thị</option>
                    <option value="feature">Đặt nổi bật</option>
                    <option value="unfeature">Bỏ nổi bật</option>
                    <option value="delete">Xóa mềm</option>
                </select>
                <button type="submit" class="btn-ghost py-1 px-3" style="font-size:.8rem; border-radius:8px;" onclick="return confirm('Xác nhận thực hiện trên các sản phẩm đã chọn?')">Áp dụng</button>
            </div>
            <span class="badge-status badge-inactive py-1 px-2" style="font-size:.7rem;" id="sel-count">Chưa chọn</span>
        </div>
        
        <div class="table-responsive">
            <table class="table-dark-custom mb-0">
                <thead>
                    <tr>
                        <th width="40" style="padding-left: 20px;"><input type="checkbox" id="select-all" class="form-check-input" style="accent-color:var(--accent); cursor:pointer;"></th>
                        <th width="60">Ảnh</th>
                        <th><?= sort_link("name", "Sản phẩm") ?></th>
                        <th>Danh mục</th>
                        <th><?= sort_link("price", "Giá bán") ?></th>
                        <th><?= sort_link("stock_quantity", "Tồn kho") ?></th>
                        <th>Trạng thái</th>
                        <th width="120" class="text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2"></i>Không tìm thấy sản phẩm nào</td></tr>
                    <?php else:foreach ($products as $p): [$sl, $sc, $si] = $sm[$p["status"]] ?? ["?", "inactive", "bi-question"]; ?>
                        <tr>
                            <td style="padding-left: 20px;"><input type="checkbox" name="ids[]" value="<?= $p[ "id" ] ?>" class="row-check form-check-input" style="accent-color:var(--accent); cursor:pointer;"></td>
                            <td>
                                <?php if ($p["thumbnail"] && file_exists(UPLOAD_PATH . $p["thumbnail"])): ?>
                                    <img src="<?= BASE_URL ?>/uploads/products/<?= e( $p["thumbnail"] ) ?>" style="width:40px; height:40px; object-fit:cover; border-radius:8px; border:1px solid var(--border);">
                                <?php else: ?>
                                    <div style="width:40px; height:40px; border-radius:8px; background:rgba(0,0,0,0.05); display:flex; align-items:center; justify-content:center; color:var(--muted);"><i class="bi bi-image"></i></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-bold text-dark" style="font-size: .85rem;"><?= e(mb_strimwidth($p["name"], 0, 50, "…")) ?></div>
                                <div class="d-flex align-items-center gap-2 mt-1" style="font-size: .7rem;">
                                    <span class="font-monospace text-muted"><?= e($p["sku"] ?: "Không có SKU") ?></span>
                                    <?php if ($p["is_featured"]): ?>
                                        <span class="badge-status badge-featured py-0 px-2" style="font-size: .6rem;"><i class="bi bi-star-fill"></i> Nổi bật</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-muted fw-semibold" style="font-size: .8rem;"><?= e($p["cat_name"] ?: "—") ?></td>
                            <td>
                                <span class="fw-bold text-primary" style="font-size: .85rem;"><?= money($p["price"]) ?></span>
                                <?php if ($p["original_price"] > $p["price"]): ?>
                                    <div class="text-muted text-decoration-line-through" style="font-size: .7rem;"><?= money($p["original_price"]) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: .8rem; font-weight: 600;">
                                <?= $p["stock_quantity"] <= 0 ? "<span class='text-danger'>Hết hàng</span>" : ($p["stock_quantity"] <= LOW_STOCK_THRESHOLD ? "<span class='text-warning'>{$p["stock_quantity"]} ⚠</span>" : number_format($p["stock_quantity"])) ?>
                            </td>
                            <td><span class="badge-status badge-<?= $sc ?> py-1 px-2" style="font-size: .7rem;"><i class="bi <?= $si ?>"></i> <?= $sl ?></span></td>
                            <td>
                                <div class="d-flex gap-1 justify-content-center">
                                    <a href="edit.php?id=<?= $p[ "id" ] ?>" class="btn-sm-icon" style="width:30px; height:30px; border-radius:8px;" title="Sửa"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>
                                    <a href="clone.php?id=<?= $p[ "id" ] ?>" class="btn-sm-icon" style="width:30px; height:30px; border-radius:8px;" title="Nhân bản" onclick="return confirm('Nhân bản sản phẩm này?')"><i class="bi bi-copy" style="font-size:.8rem;"></i></a>
                                    <a href="delete.php?id=<?= $p[ "id" ] ?>" class="btn-sm-icon" style="width:30px; height:30px; border-radius:8px; color:var(--danger);" title="Xóa" onclick="return confirm('Xác nhận xóa sản phẩm này?')"><i class="bi bi-trash" style="font-size:.8rem;"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach;endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($pag["total_pages"] > 1): ?>
            <div class="d-flex justify-content-between align-items-center px-4 py-3 border-top" style="background: rgba(0,0,0,0.01);">
                <span class="text-muted fw-semibold" style="font-size: .75rem;">
                    Hiển thị <?= $pag["offset"] + 1 ?>–<?= min($pag["offset"] + $per_page, $total) ?> / <?= number_format($total) ?> sản phẩm
                </span>
                <nav>
                    <ul class="pagination pagination-sm mb-0 gap-1">
                        <?php if ($page > 1): ?>
                            <li class="page-item"><a class="page-link" href="<?= burl([ "page" => $page - 1 ]) ?>" style="background:var(--surface2); border:1px solid var(--border); color:var(--text); border-radius:6px;"><i class="bi bi-chevron-left"></i></a></li>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $pag["total_pages"]; $i++): ?>
                            <?php if ($i === 1 || $i === $pag["total_pages"] || abs($i - $page) <= 2): ?>
                                <li class="page-item <?= $i === $page ? "active" : "" ?>">
                                    <a class="page-link" href="<?= burl([ "page" => $i ]) ?>" style="background: <?= $i === $page ? "var(--accent)" : "var(--surface2)" ?>; border-color: <?= $i === $page ? "var(--accent)" : "var(--border)" ?>; color: <?= $i === $page ? "#fff" : "var(--text)" ?>; border-radius: 6px; font-weight: 600;"><?= $i ?></a>
                                </li>
                            <?php elseif ($i === 2 || $i === $pag["total_pages"] - 1): ?>
                                <li class="page-item disabled"><span class="page-link" style="background:transparent; border:none; color:var(--muted);">...</span></li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $pag["total_pages"]): ?>
                            <li class="page-item"><a class="page-link" href="<?= burl([ "page" => $page + 1 ]) ?>" style="background:var(--surface2); border:1px solid var(--border); color:var(--text); border-radius:6px;"><i class="bi bi-chevron-right"></i></a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.row-check');
    const selectAll  = document.getElementById('select-all');
    const countLabel = document.getElementById('sel-count');
    
    function updateSelectionCount() {
        const n = document.querySelectorAll('.row-check:checked').length;
        countLabel.textContent = n ? `Đã chọn ${n}` : 'Chưa chọn';
        countLabel.className = `badge-status ${n ? 'badge-active' : 'badge-inactive'} py-1 px-2`;
    }
    
    selectAll?.addEventListener('change', function() {
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateSelectionCount();
    });
    
    checkboxes.forEach(cb => cb.addEventListener('change', function() {
        selectAll.checked = checkboxes.length === document.querySelectorAll('.row-check:checked').length;
        updateSelectionCount();
    }));
    
    document.getElementById('bulk-form')?.addEventListener('submit', function(e) {
        if (!this.querySelector('[name="bulk_action"]').value) {
            alert('Vui lòng chọn thao tác hàng loạt!');
            e.preventDefault();
        } else if (!document.querySelectorAll('.row-check:checked').length) {
            alert('Vui lòng chọn ít nhất một sản phẩm!');
            e.preventDefault();
        }
    });
});
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
