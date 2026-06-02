<?php
require_once __DIR__ . "/../config/database.php";
$page_title = "Sửa sản phẩm";
require_once __DIR__ . "/../includes/header.php";
require_perm("products");
$db = db();

$id = intval($_GET["id"] ?? 0);

$p = $db
    ->query(
        "SELECT p.*, c.name cat_name, b.name brand_name FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id WHERE p.id=$id AND p.is_deleted=0"
    )
    ->fetch_assoc();

if (!$p) {
    flash("error", "Không tìm thấy sản phẩm.");
    header("Location: " . BASE_URL . "/products/index.php");
    exit();
}

$page_title = "Sửa: " . mb_strimwidth($p["name"], 0, 40, "…");
$breadcrumb = ["Sản phẩm" => BASE_URL . "/products/index.php", "Sửa" => null];

$categories = $db->query("SELECT id, name, parent_id FROM categories WHERE is_active=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$brands = $db->query("SELECT id, name FROM brands WHERE is_active=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["_action"] ?? "update";

    if ($action === "toggle_status") {
        $new = $p["status"] === "active" ? "inactive" : "active";
        $db->query("UPDATE products SET status='$new' WHERE id=$id");
        flash("success", "Đã đổi trạng thái.");
        header("Location: " . $_SERVER["REQUEST_URI"]);
        exit();
    }

    if ($action === "approve" && has_perm("admin")) {
        $db->query("UPDATE products SET status='active' WHERE id=$id");
        flash("success", "Đã duyệt sản phẩm.");
        header("Location: " . $_SERVER["REQUEST_URI"]);
        exit();
    }

    if ($action === "update") {
        $name = trim($_POST["name"] ?? "");
        $slug = trim($_POST["slug"] ?? "") ?: make_slug($name);
        $sku = trim($_POST["sku"] ?? "") ?: null;
        $barcode = trim($_POST["barcode"] ?? "") ?: null;
        $price = intval($_POST["price"] ?? 0);
        $original_price = intval($_POST["original_price"] ?? 0);
        $cost_price = intval($_POST["cost_price"] ?? 0);
        $stock_quantity = intval($_POST["stock_quantity"] ?? 0);
        $category_id = intval($_POST["category_id"] ?? 0) ?: null;
        $brand_id = intval($_POST["brand_id"] ?? 0) ?: null;
        $status = $_POST["status"] ?? "pending";
        $description = $_POST["description"] ?? "";

        if (!$name) {
            $errors["name"] = "Tên bắt buộc";
        }

        $thumbnail_name = $p["thumbnail"] ?? null;

        if (isset($_FILES["thumbnail"]) && $_FILES["thumbnail"]["error"] === UPLOAD_ERR_OK) {
            $upload = upload_image($_FILES["thumbnail"], "prod");
            if ($upload) {
                if (!empty($p["thumbnail"]) && file_exists(UPLOAD_PATH . $p["thumbnail"])) {
                    @unlink(UPLOAD_PATH . $p["thumbnail"]);
                }
                $thumbnail_name = $upload;
            } else {
                $errors["thumbnail"] = "Ảnh không hợp lệ hoặc dung lượng quá lớn (tối đa 5MB)";
            }
        }

        if (empty($errors)) {
            $stmt = $db->prepare("UPDATE products SET category_id=?, brand_id=?, name=?, slug=?, sku=?, barcode=?, description=?, price=?, original_price=?, cost_price=?, stock_quantity=?, status=?, thumbnail=?, updated_at=NOW() WHERE id=?");
            $stmt->bind_param(
                "sssssssssssssi",
                $category_id, $brand_id, $name, $slug, $sku, $barcode, $description,
                $price, $original_price, $cost_price, $stock_quantity, $status, $thumbnail_name, $id
            );
            if ($stmt->execute()) {
                flash("success", "Đã cập nhật!");
                header("Location: " . BASE_URL . "/products/edit.php?id=" . $id);
                exit();
            } else {
                $errors["db"] = "Lỗi DB: " . $stmt->error;
            }
        }
    }
}
?>

<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="_action" value="update">
    <div class="d-flex gap-2 mb-4">
        <?php if ($p["status"] === "pending" && has_perm("admin")): ?>
        <button type="submit" name="_action" value="approve" class="btn-accent"><i class="bi bi-check-circle"></i> Duyệt</button>
        <?php endif; ?>
    <button type="submit" name="_action" value="toggle_status" class="btn-ghost">
        <i class="bi bi-<?= $p["status"] === "active" ? "eye-slash" : "eye" ?>"></i> 
        <?= $p["status"] === "active" ? "Ẩn" : "Hiện" ?>
    </button>
    </div>
    <div class="row g-3">
        <div class="col-lg-8 d-flex flex-column gap-3">
            <div class="card-dark">
                <div class="card-dark-header"><i class="bi bi-info-circle me-2 text-accent"></i>Thông tin cơ bản</div>
                <div class="card-dark-body d-flex flex-column gap-3">
                    <?php if (isset($errors["db"])): ?><div class="alert-dark alert-danger-dark"><i class="bi bi-x-circle-fill"></i> <?= e( $errors["db"] ) ?></div><?php endif; ?>
                    <div>
                        <label class="form-label-dark">Tên sản phẩm *</label>
                        <input type="text" name="name" id="inp-name" class="form-control-dark" value="<?= e($p["name"]) ?>" required>
                        <?php if (isset($errors["name"])): ?>
                            <div style="color:var(--danger);font-size:.78rem;margin-top:4px"><?= $errors["name"] ?></div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="form-label-dark">Slug</label>
                        <input type="text" name="slug" id="inp-slug" class="form-control-dark" value="<?= e($p["slug"]) ?>">
                    </div>
                    
                    <div>
                        <label class="form-label-dark">Mô tả</label>
                        <textarea name="description" class="form-control-dark" rows="5"><?= e($p["description"] ?? "") ?></textarea>
                    </div>
                </div>
            </div>
            <div class="card-dark">
                <div class="card-dark-header"><i class="bi bi-currency-dollar me-2 text-accent"></i>Giá bán</div>
                <div class="card-dark-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label-dark">Giá bán (₫)</label>
                            <input type="number" name="price" class="form-control-dark" value="<?= $p["price"] ?>" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Giá gốc (₫)</label>
                            <input type="number" name="original_price" class="form-control-dark" value="<?= $p["original_price"] ?>" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Giá vốn (₫)</label>
                            <input type="number" name="cost_price" class="form-control-dark" value="<?= $p["cost_price"] ?>" min="0">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-dark">
                <div class="card-dark-header"><i class="bi bi-archive me-2 text-accent"></i>Tồn kho</div>
                <div class="card-dark-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label-dark">Số lượng</label>
                            <input type="number" name="stock_quantity" class="form-control-dark" value="<?= $p["stock_quantity"] ?>" min="0">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-dark">
                <div class="card-dark-header"><i class="bi bi-images me-2 text-accent"></i>Hình ảnh</div>
                <div class="card-dark-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label-dark">Ảnh đại diện</label>
                        <?php if (!empty($p["thumbnail"]) && file_exists(UPLOAD_PATH . $p["thumbnail"])): ?>
                            <div class="mb-2">
                                <img src="<?= BASE_URL ?>/uploads/products/<?= e( $p["thumbnail"] ) ?>" alt="" style="max-height:80px;border-radius:8px;border:1px solid var(--border)">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="thumbnail" class="form-control-dark" accept="image/*">
                        <?php if (isset($errors["thumbnail"])): ?>
                            <div style="color:var(--danger);font-size:.78rem;margin-top:4px"><?= $errors["thumbnail"] ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 d-flex flex-column gap-3">
            <div class="card-dark">
                <div class="card-dark-header"><i class="bi bi-toggle-on me-2 text-accent"></i>Trạng thái</div>
                <div class="card-dark-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label-dark">Trạng thái</label>
                                                <select name="status" class="form-select-dark">
                            <option value="pending" <?= $p["status"] === "pending" ? "selected" : "" ?>>Chờ duyệt</option>
                            <option value="active" <?= $p["status"] === "active" ? "selected" : "" ?>>Hiển thị</option>
                            <option value="inactive" <?= $p["status"] === "inactive" ? "selected" : "" ?>>Ẩn</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label-dark">SKU</label>
                        <input type="text" name="sku" class="form-control-dark mono" value="<?= e($p["sku"] ?? "") ?>">
                    </div>
                    <div>
                        <label class="form-label-dark">Barcode</label>
                        <input type="text" name="barcode" class="form-control-dark mono" value="<?= e($p["barcode"] ?? "") ?>">
                    </div>
                    <button type="submit" class="btn-accent"><i class="bi bi-check-lg"></i> Lưu thay đổi</button>
                </div>
            </div>
            <div class="card-dark">
                <div class="card-dark-header"><i class="bi bi-tags me-2 text-accent"></i>Phân loại</div>
                <div class="card-dark-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label-dark">Danh mục</label>
                        <select name="category_id" class="form-select-dark">
                            <option value="">-- Danh mục --</option>
                                                        <?php foreach ($categories as $c): ?>
                                <option value="<?= $c["id"] ?>" <?= $p["category_id"] == $c["id"] ? "selected" : "" ?>><?= ($c["parent_id"] ? "└ " : "") . e($c["name"]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label-dark">Thương hiệu</label>
                        <select name="brand_id" class="form-select-dark">
                            <option value="">-- Thương hiệu --</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= $b["id"] ?>" <?= $p["brand_id"] == $b["id"] ? "selected" : "" ?>><?= e($b["name"]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-dark p-3" style="font-size:.8rem">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted-d">Ngày tạo</span>
                    <span><?= date("d/m/Y H:i", strtotime($p["created_at"])) ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted-d">Cập nhật</span>
                    <span><?= date("d/m/Y H:i", strtotime($p["updated_at"])) ?></span>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.getElementById('inp-name')?.addEventListener('input', function () {
    const s = this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-').trim('-');
    document.getElementById('inp-slug').value = s;
});
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
