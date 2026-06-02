<?php
require_once __DIR__ . "/../config/database.php";
$page_title = "Thùng rác";
$breadcrumb = ["Sản phẩm" => BASE_URL . "/products/index.php", "Thùng rác" => null];
require_once __DIR__ . "/../includes/header.php";
require_perm("products");
$db = db();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $act = $_POST["action"] ?? "";
    $id = intval($_POST["id"] ?? 0);
    if ($act === "restore" && $id) {
        $db->query("UPDATE products SET is_deleted=0,deleted_at=NULL WHERE id=$id");
        flash("success", "Đã khôi phục.");
    } elseif ($act === "force_delete" && $id && has_perm("admin")) {
        $p = $db->query("SELECT thumbnail FROM products WHERE id=$id")->fetch_assoc();
        if ($p && $p["thumbnail"]) {
            @unlink(UPLOAD_PATH . $p["thumbnail"]);
        }
        $db->query("DELETE FROM products WHERE id=$id");
        flash("success", "Đã xóa vĩnh viễn.");
    } elseif ($act === "empty_trash" && has_perm("admin")) {
        $rows = $db->query("SELECT thumbnail FROM products WHERE is_deleted=1")->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $r) {
            if ($r["thumbnail"]) {
                @unlink(UPLOAD_PATH . $r["thumbnail"]);
            }
        }
        $db->query("DELETE FROM products WHERE is_deleted=1");
        flash("success", "Đã dọn thùng rác.");
    }
    header("Location: " . BASE_URL . "/products/trash.php");
    exit();
}
$products = $db
    ->query("SELECT p.*,c.name cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_deleted=1 ORDER BY p.deleted_at DESC")
    ->fetch_all(MYSQLI_ASSOC);
?><div class="card-dark">
<div class="card-dark-header"><span><i class="bi bi-trash3 me-2 text-accent"></i>Thùng rác <span class="mono text-muted-d">(<?= count( $products ) ?>)</span></span>
<?php if ( !empty($products) && has_perm("admin") ): ?><form method="POST" style="display:inline"><input type="hidden" name="action" value="empty_trash"><button class="btn-danger-ghost" data-confirm="Xóa toàn bộ?"><i class="bi bi-fire"></i> Dọn thùng rác</button></form><?php endif; ?></div>
<?php if ( empty($products) ): ?><div style="padding:60px;text-align:center;color:var(--muted)"><i class="bi bi-trash3" style="font-size:3rem;display:block;margin-bottom:12px;opacity:.3"></i>Thùng rác đang trống</div>
<?php else: ?>
<table class="table-dark-custom"><thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Xóa lúc</th><th width="220" style="text-align:center">Thao tác</th></tr></thead><tbody>
<?php foreach ($products as $p): ?>
<tr><td><div style="font-weight:600;font-size:.85rem"><?= e( mb_strimwidth($p["name"], 0, 50, "…") ) ?></div><div class="mono text-muted-d" style="font-size:.74rem"><?= e($p["sku"] ?? "—") ?></div></td>
<td class="text-muted-d"><?= e($p["cat_name"] ?? "—") ?></td>
<td style="font-weight:600;color:#6366f1"><?= money($p["price"]) ?></td>
<td class="text-muted-d" style="font-size:.78rem"><?= date("d/m/Y H:i", strtotime($p["deleted_at"] ?? $p["updated_at"])) ?></td>
<td><div class="d-flex gap-2 justify-content-center">
<form method="POST" style="display:inline"><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= $p[ "id" ] ?>"><button class="btn-ghost" style="font-size:.78rem;padding:6px 12px;color:var(--success)" data-confirm="Khôi phục?"><i class="bi bi-arrow-counterclockwise"></i> Khôi phục</button></form>
<?php if ( has_perm("admin") ): ?><form method="POST" style="display:inline"><input type="hidden" name="action" value="force_delete"><input type="hidden" name="id" value="<?= $p[ "id" ] ?>"><button class="btn-danger-ghost" data-confirm="Xóa vĩnh viễn?"><i class="bi bi-trash"></i> Xóa vĩnh viễn</button></form><?php endif; ?>
</div></td></tr>
<?php endforeach; ?></tbody></table>
<?php endif; ?></div>
<?php require_once __DIR__ . "/../includes/footer.php"; ?>
