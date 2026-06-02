<?php
$page_title = "Dashboard";
require_once __DIR__ . "/includes/header.php";
$db = db();

$stats = [
    "products" => $db->query("SELECT COUNT(*) FROM products WHERE is_deleted=0")->fetch_row()[0],
    "active" => $db->query("SELECT COUNT(*) FROM products WHERE status='active' AND is_deleted=0")->fetch_row()[0],
    "inactive" => $db->query("SELECT COUNT(*) FROM products WHERE status='inactive' AND is_deleted=0")->fetch_row()[0],
    "out_of_stock" => $db->query("SELECT COUNT(*) FROM products WHERE stock_quantity=0 AND is_deleted=0")->fetch_row()[0],
    "users" => $db->query("SELECT COUNT(*) FROM users")->fetch_row()[0],
    "brands" => $db->query("SELECT COUNT(*) FROM brands")->fetch_row()[0],
    "categories" => $db->query("SELECT COUNT(*) FROM categories")->fetch_row()[0],
    "total_stock" => $db->query("SELECT COALESCE(SUM(stock_quantity),0) FROM products WHERE is_deleted=0")->fetch_row()[0]
];

$recent = $db
    ->query("SELECT p.*,c.name cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_deleted=0 ORDER BY p.created_at DESC LIMIT 7")
    ->fetch_all(MYSQLI_ASSOC);
$top_cats = $db
    ->query(
        "SELECT c.name,COUNT(p.id) cnt FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_deleted=0 GROUP BY c.id ORDER BY cnt DESC LIMIT 5"
    )
    ->fetch_all(MYSQLI_ASSOC);

$active_pct = $stats["products"] > 0 ? round(($stats["active"] / $stats["products"]) * 100) : 0;
$stock_health = $stats["products"] > 0 ? round((($stats["products"] - $stats["out_of_stock"]) / $stats["products"]) * 100) : 100;
$lc_map = [
    "login" => ["#6366f1", "bi-box-arrow-in-right"],
    "logout" => ["#6b7280", "bi-box-arrow-left"],
    "create" => ["#10b981", "bi-plus-circle"],
    "update" => ["#8b5cf6", "bi-pencil-square"],
    "delete" => ["#ef4444", "bi-trash3"],
    "approve" => ["#10b981", "bi-check-circle"],
    "reject" => ["#ef4444", "bi-x-circle"],
    "default" => ["#6b7280", "bi-activity"]
];
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div style="font-size:.82rem;font-weight:700;color:var(--accent);text-transform:uppercase;letter-spacing:1px;margin-bottom:10px">Dashboard</div>
        <h2 style="margin:0;font-size:1.6rem;font-weight:700;line-height:1.2">Xin chào, <?= e($admin["full_name"]) ?>!</h2>
        <div style="margin-top:10px;color:var(--muted);font-size:.95rem;max-width:580px">
            Hiện có <strong><?= number_format($stats["active"]) ?></strong> sản phẩm đang hoạt động và <strong><?= number_format( $stats["inactive"] ) ?></strong> sản phẩm đang ẩn.
        </div>
    </div>
    <div class="text-md-end">
        <div style="font-size:.82rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Cập nhật</div>
        <div id="live-clock" style="font-family:'JetBrains Mono',monospace;font-size:1.5rem;font-weight:700;color:var(--accent);margin-top:4px"><?= date( "H:i:s" ) ?></div>
        <div style="font-size:.88rem;color:var(--muted);margin-top:4px"><?= date("d/m/Y") ?></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex gap-3">
            <div class="stat-icon" style="background:rgba(99,102,241,.12);color:var(--accent)"><i class="bi bi-box-seam"></i></div>
            <div>
                <div class="stat-label">Tổng sản phẩm</div>
                <div class="stat-value"><?= number_format($stats["products"]) ?></div>
                <div style="color:var(--muted);margin-top:6px;font-size:.84rem"><?= $active_pct ?>% đang hiển thị</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex gap-3">
            <div class="stat-icon" style="background:rgba(16,185,129,.12);color:var(--success)"><i class="bi bi-eye"></i></div>
            <div>
                <div class="stat-label">Đang hiển thị</div>
                <div class="stat-value"><?= number_format($stats["active"]) ?></div>
                <div style="color:var(--muted);margin-top:6px;font-size:.84rem"><?= $stats["inactive"] ?> sp đang ẩn</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex gap-3">
            <div class="stat-icon" style="background:rgba(239,68,68,.12);color:var(--danger)"><i class="bi bi-x-circle"></i></div>
            <div>
                <div class="stat-label">Đã hết hàng</div>
                <div class="stat-value"><?= number_format($stats["out_of_stock"]) ?></div>
                <div style="color:var(--muted);margin-top:6px;font-size:.84rem">Cần nhập thêm hàng</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex gap-3">
            <div class="stat-icon" style="background:rgba(6,182,212,.12);color:var(--accent2)"><i class="bi bi-archive"></i></div>
            <div>
                <div class="stat-label">Tổng tồn kho</div>
                <div class="stat-value"><?= number_format($stats["total_stock"]) ?></div>
                <div style="color:var(--muted);margin-top:6px;font-size:.84rem">Sức khỏe tồn kho: <?= $stock_health ?>%</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-dark">
            <div class="card-dark-header d-flex align-items-center justify-content-between gap-3">
                <span>Sản phẩm mới nhất</span>
                <a href="<?= BASE_URL ?>/products/index.php" class="btn-ghost" style="padding:7px 12px;font-size:.82rem">Xem tất cả</a>
            </div>
            <div class="card-dark-body p-0">
                <div class="table-responsive">
                    <table class="table-dark-custom mb-0">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Danh mục</th>
                                <th>Giá bán</th>
                                <th>Tồn kho</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent as $p):

                                $sl_map = [
                                    "active" => ["active", "Hiển thị"],
                                    "inactive" => ["inactive", "Ẩn"],
                                    "out_of_stock" => ["out_of_stock", "Hết hàng"]
                                ];
                                [$sc, $sl] = $sl_map[$p["status"]] ?? ["inactive", "?"];
                                $price = $p["base_price"] ?? ($p["price"] ?? 0);
                                ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if ($p["thumbnail"] && file_exists(UPLOAD_PATH . $p["thumbnail"])): ?>
                                            <img src="<?= BASE_URL ?>/uploads/products/<?= e($p["thumbnail"]) ?>" class="prod-thumb">
                                        <?php else: ?>
                                            <div class="prod-thumb-placeholder"><i class="bi bi-image"></i></div>
                                        <?php endif; ?>
                                        <div>
                                            <div style="font-weight:700;"><?= e(mb_strimwidth($p["name"], 0, 38, "…")) ?></div>
                                            <div style="font-size:.78rem;color:var(--muted);margin-top:2px"><?= e($p["sku"] ?? "—") ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:var(--muted)"><?= e($p["cat_name"] ?? "—") ?></td>
                                <td style="font-weight:700;color:var(--accent)"><?= money($price) ?></td>
                                <td style="color:var(--muted)"><?= $p["stock_quantity"] == 0 ? "HẾT" : number_format($p["stock_quantity"]) ?></td>
                                <td><span class="badge-status badge-<?= $sc ?>"><?= e($sl) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 d-flex flex-column gap-3">


        <?php if (!empty($top_cats)): ?>
        <div class="card-dark">
            <div class="card-dark-header">Top danh mục</div>
            <div class="card-dark-body d-flex flex-column gap-3">
                <?php
                $max = max(array_column($top_cats, "cnt")) ?: 1;
                $colors = ["#6366f1", "#10b981", "#f59e0b", "#06b6d4", "#8b5cf6"];
                foreach ($top_cats as $i => $cat):
                    $pct = round(($cat["cnt"] / $max) * 100); ?>
                <div>
                    <div class="d-flex justify-content-between align-items-center" style="font-size:.9rem;font-weight:600">
                        <span><?= e($cat["name"]) ?></span><span style="color:var(--muted)"><?= $cat["cnt"] ?> SP</span>
                    </div>
                    <div style="height:8px;background:var(--surface2);border-radius:999px;overflow:hidden;margin-top:8px">
                        <div style="width:<?= $pct ?>%;height:100%;background:<?= $colors[$i] ?>;border-radius:999px"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>


<script>
setInterval(()=>{const el=document.getElementById('live-clock');if(el)el.textContent=new Date().toLocaleTimeString('vi-VN',{hour12:false});},1000);
</script>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
