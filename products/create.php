<?php
require_once __DIR__ . "/../config/database.php";
$page_title = "Thêm sản phẩm";
$breadcrumb = ["Sản phẩm" => BASE_URL . "/products/index.php", "Thêm mới" => null];

require_once __DIR__ . "/../includes/header.php";

require_perm("products");
$db = db();

$errors = [];

$categories = $db->query("SELECT id, name, parent_id FROM categories WHERE is_active=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$brands = $db->query("SELECT id, name FROM brands WHERE is_active=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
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
        $errors["name"] = "Tên sản phẩm bắt buộc";
    }

    $thumbnail_name = null;

    if (isset($_FILES["thumbnail"]) && $_FILES["thumbnail"]["error"] === UPLOAD_ERR_OK) {
        $upload = upload_image($_FILES["thumbnail"], "prod");
        if ($upload) {
            $thumbnail_name = $upload;
        } else {
            $errors["thumbnail"] = "File ảnh không hợp lệ hoặc dung lượng quá lớn (tối đa 5MB).";
        }
    }

    $chk = $db->query("SELECT id FROM products WHERE slug='$slug'");

    if ($chk && $chk->num_rows) {
        $errors["slug"] = "Slug đã tồn tại, vui lòng đổi Tên hoặc Slug khác.";
    }

    if (empty($errors)) {
        $admin = auth();
        $stmt = $db->prepare("INSERT INTO products (category_id, brand_id, created_by, name, slug, sku, barcode, description, price, original_price, cost_price, stock_quantity, status, thumbnail) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            "ssssssssssssss",
            $category_id, $brand_id, $admin["id"], $name, $slug, $sku, $barcode,
            $description, $price, $original_price, $cost_price, $stock_quantity, $status, $thumbnail_name
        );
        
        if ($stmt->execute()) {
            flash("success", "Đã thêm «{$name}»!");
            header("Location: " . BASE_URL . "/products/index.php");
            exit();
        } else {
            $errors["db"] = "Lỗi CSDL: " . $stmt->error;
        }
    }
}
?>

<form method="POST" enctype="multipart/form-data">
    <div class="row g-3">
        <div class="col-lg-8 d-flex flex-column gap-3">
            <div class="card-dark">
                <div class="card-dark-header">
                    <i class="bi bi-info-circle me-2 text-accent"></i>Thông tin cơ bản
                </div>
                <div class="card-dark-body d-flex flex-column gap-3">
                    <?php if (isset($errors["db"])): ?>
                        <div class="alert-dark alert-danger-dark">
                            <i class="bi bi-x-circle-fill"></i><?= e($errors["db"]) ?>
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <label class="form-label-dark">Tên sản phẩm <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="name" class="form-control-dark" value="<?= e($_POST["name"] ?? "") ?>" id="inp-name" required>
                        <?php if (isset($errors["name"])): ?>
                            <div style="color:var(--danger);font-size:.78rem;margin-top:4px"><?= $errors["name"] ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <label class="form-label-dark">Đường dẫn tĩnh (Slug)</label>
                        <input type="text" name="slug" class="form-control-dark" value="<?= e($_POST["slug"] ?? "") ?>" id="inp-slug">
                        <?php if (isset($errors["slug"])): ?>
                            <div style="color:var(--danger);font-size:.78rem;margin-top:4px"><?= $errors["slug"] ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <label class="form-label-dark">Mô tả chi tiết</label>
                        <textarea name="description" class="form-control-dark" rows="6"><?= e($_POST["description"] ?? "") ?></textarea>
                    </div>
                </div>
            </div>
            
            <div class="card-dark">
                <div class="card-dark-header">
                    <i class="bi bi-currency-dollar me-2 text-accent"></i>Giá bán
                </div>
                <div class="card-dark-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label-dark">Giá bán thực tế (₫) *</label>
                            <input type="number" name="price" class="form-control-dark" value="<?= $_POST["price"] ?? 0 ?>" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Giá gốc niêm yết (₫)</label>
                            <input type="number" name="original_price" class="form-control-dark" value="<?= $_POST["original_price"] ?? 0 ?>" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Giá vốn nhập hàng (₫)</label>
                            <input type="number" name="cost_price" class="form-control-dark" value="<?= $_POST["cost_price"] ?? 0 ?>" min="0">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card-dark">
                <div class="card-dark-header">
                    <i class="bi bi-archive me-2 text-accent"></i>Tồn kho & Quy cách đóng gói
                </div>
                <div class="card-dark-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label-dark">Số lượng ban đầu</label>
                            <input type="number" name="stock_quantity" class="form-control-dark" value="<?= $_POST["stock_quantity"] ?? 0 ?>" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Đơn vị tính</label>
                            <input type="text" name="unit" class="form-control-dark" value="<?= e($_POST["unit"] ?? "cái") ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label-dark">Trọng lượng (gram)</label>
                            <input type="number" name="weight" class="form-control-dark" value="<?= $_POST["weight"] ?? "" ?>" step="0.01" min="0">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-dark">
                <div class="card-dark-header">
                    <i class="bi bi-images me-2 text-accent"></i>Hình ảnh
                </div>
                <div class="card-dark-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label-dark">Ảnh đại diện chính (Thumbnail)</label>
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
                <div class="card-dark-header">
                    <i class="bi bi-toggle-on me-2 text-accent"></i>Cài đặt hiển thị
                </div>
                <div class="card-dark-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label-dark">Trạng thái duyệt</label>
                        <select name="status" class="form-select-dark">
                            <option value="pending">Chờ Admin duyệt</option>
                            <option value="active">Hiển thị bán ngay</option>
                            <option value="inactive">Giấu đi (Ẩn)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label-dark">Mã SKU (Quản lý nội bộ)</label>
                        <input type="text" name="sku" class="form-control-dark mono" value="<?= e($_POST["sku"] ?? "") ?>">
                    </div>
                    <div>
                        <label class="form-label-dark">Mã vạch (Barcode)</label>
                        <input type="text" name="barcode" class="form-control-dark mono" value="<?= e($_POST["barcode"] ?? "") ?>">
                    </div>
                    
                    <div class="d-flex gap-2 mt-2">
                        <button type="submit" class="btn-accent" style="flex:1;justify-content:center">
                            <i class="bi bi-check-lg"></i> Lưu sản phẩm
                        </button>
                        <a href="<?= BASE_URL ?>/products/index.php" class="btn-ghost">Hủy</a>
                    </div>
                </div>
            </div>
            
            <div class="card-dark">
                <div class="card-dark-header">
                    <i class="bi bi-tags me-2 text-accent"></i>Phân loại
                </div>
                <div class="card-dark-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label-dark">Chọn Danh Mục</label>
                        <select name="category_id" class="form-select-dark">
                            <option value="">-- Bỏ qua --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c["id"] ?>"><?= ($c["parent_id"] ? "└ " : "") . e($c["name"]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label-dark">Chọn Thương Hiệu</label>
                        <select name="brand_id" class="form-select-dark">
                            <option value="">-- Bỏ qua --</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= $b["id"] ?>"><?= e($b["name"]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.getElementById('inp-name')?.addEventListener('input',function(){
    const s=this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').replace(/[^a-z0-9\s-]/g,'').replace(/\s+/g,'-').replace(/-+/g,'-').trim('-');
    document.getElementById('inp-slug').value=s;
});
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
