<?php
$page_title = "Quản lý danh mục";
$breadcrumb = ["Danh mục" => null];

require_once __DIR__ . "/../includes/header.php";

require_perm("categories");
$db = db();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $act = $_POST["_action"] ?? "";

    if ($act === "create" || $act === "edit") {
        $name = trim($_POST["name"] ?? "");

        $slug = trim($_POST["slug"] ?? "") ?: make_slug($name);
        $parent_id = intval($_POST["parent_id"] ?? 0) ?: null;
        $desc = trim($_POST["description"] ?? "");
        $sort = intval($_POST["sort_order"] ?? 0);

        $active = isset($_POST["is_active"]) ? 1 : 0;

        if (!$name) {
            flash("error", "Tên bắt buộc.");
            header("Location: " . BASE_URL . "/categories/index.php");
            exit();
        }

        $image = null;

        if (!empty($_FILES["image"]["name"])) {
            $image = upload_image($_FILES["image"], "cat");
        }

        if ($act === "create") {
            $s = $db->prepare("INSERT INTO categories (parent_id,name,slug,image,description,sort_order,is_active) VALUES (?,?,?,?,?,?,?)");

            $s->bind_param("issssii", $parent_id, $name, $slug, $image, $desc, $sort, $active);
            $s->execute();
            flash("success", "Đã thêm «$name».");
        } else {
            $cid = intval($_POST["cat_id"]);

            $old = $db->query("SELECT image FROM categories WHERE id=$cid")->fetch_assoc();

            if ($image && $old["image"]) {
                @unlink(UPLOAD_PATH . $old["image"]);
            }

            if (!$image) {
                $image = $old["image"];
            }

            $s = $db->prepare("UPDATE categories SET parent_id=?,name=?,slug=?,image=?,description=?,sort_order=?,is_active=? WHERE id=?");
            $s->bind_param("issssiii", $parent_id, $name, $slug, $image, $desc, $sort, $active, $cid);
            $s->execute();
            flash("success", "Đã cập nhật.");
        }
    } elseif ($act === "delete") {
        $cid = intval($_POST["cat_id"]);

        $cnt = $db->query("SELECT COUNT(*) FROM products WHERE category_id=$cid")->fetch_row()[0];
        if ($cnt > 0) {
            flash("error", "Có $cnt sản phẩm, không thể xóa.");
        } else {
            $db->query("DELETE FROM categories WHERE id=$cid");
            flash("success", "Đã xóa.");
        }
    }

    header("Location: " . BASE_URL . "/categories/index.php");
    exit();
}

$edit_id = intval($_GET["edit"] ?? 0);

$edit_cat = $edit_id ? $db->query("SELECT * FROM categories WHERE id=$edit_id")->fetch_assoc() : null;

$categories = $db
    ->query(
        "SELECT c.*,p.name parent_name,(SELECT COUNT(*) FROM products pr WHERE pr.category_id=c.id AND pr.is_deleted=0) prod_count FROM categories c LEFT JOIN categories p ON p.id=c.parent_id ORDER BY c.parent_id IS NULL DESC,c.sort_order,c.name"
    )
    ->fetch_all(MYSQLI_ASSOC);

$category_tree = [];

foreach ($categories as $cat) {
    if (!$cat["parent_id"]) {
        $category_tree[$cat["id"]] = $cat;
        $category_tree[$cat["id"]]["children"] = [];
    }
}

foreach ($categories as $cat) {
    if ($cat["parent_id"] && isset($category_tree[$cat["parent_id"]])) {
        $category_tree[$cat["parent_id"]]["children"][] = $cat;
    }
}
?>
<style>
.category-tree { padding: 0; }
.category-item { border-bottom: 1px solid rgba(37,42,56,.3); }
.category-item:last-child { border-bottom: none; }
.category-row { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; transition: background .15s; }
.category-row:hover { background: rgba(99,102,241,.04); }
.category-parent { background: var(--surface2); font-weight: 600; }
.category-child { padding-left: 32px; background: var(--surface); }
.category-info { display: flex; align-items: center; gap: 12px; flex: 1; }
.category-toggle { width: 24px; height: 24px; border: none; background: none; color: var(--muted); cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 4px; transition: all .15s; }
.category-toggle:hover { background: rgba(99,102,241,.1); color: var(--accent); }
.category-spacer { width: 24px; }
.category-name { flex: 1; display: flex; align-items: center; gap: 8px; }
.category-title { font-size: .9rem; font-weight: 500; }
.category-meta { display: flex; align-items: center; gap: 8px; }
.category-actions { display: flex; gap: 4px; }
.category-children { display: block; }
.badge { padding: 2px 8px; border-radius: 12px; font-size: .7rem; font-weight: 600; display: inline-flex; align-items: center; }
.badge-secondary { background: rgba(107,114,128,.15); color: var(--muted); }
</style>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-dark">
            <div class="card-dark-header">
                <span><i class="bi bi-grid-3x3-gap me-2 text-accent"></i>Danh mục <span class="mono text-muted-d">(<?= count($categories) ?>)</span></span>
                <a href="?edit=0" class="btn-accent"><i class="bi bi-plus-lg"></i> Thêm</a>
            </div>
            <div class="category-tree">
            <?php
            function render_category_tree($cats, $level = 0)
            {
                foreach ($cats as $cat) {
                    $has_children = !empty($cat["children"]); ?>
                    <div class="category-item" data-level="<?= $level ?>" data-id="<?= $cat["id"] ?>">
                        <div class="category-row <?= $level > 0 ? "category-child" : "category-parent" ?>">
                            <div class="category-info">
                                <?php if ($has_children): ?>
                                    <button class="category-toggle btn-sm-icon" data-cat-id="<?= $cat["id"] ?>">
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="category-spacer"></span>
                                <?php endif; ?>
                                <div class="category-name">
                                    <span class="category-title"><?= e($cat["name"]) ?></span>
                                    <?php if ($level > 0): ?><small class="text-muted-d ms-1">└</small><?php endif; ?>
                                </div>
                                <div class="category-meta">
                                    <span class="badge badge-secondary mono"><?= $cat["prod_count"] ?></span>
                                    <?= $cat["is_active"] ? '<span class="badge badge-active">Hiển thị</span>' : '<span class="badge badge-inactive">Ẩn</span>' ?>
                                </div>
                            </div>
                            <div class="category-actions">
                                <a href="?edit=<?= $cat["id"] ?>" class="btn-sm-icon" data-tooltip="Sửa"><i class="bi bi-pencil"></i></a>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="cat_id" value="<?= $cat["id"] ?>">
                                    <button class="btn-sm-icon" style="color:var(--danger)" data-confirm="Xóa «<?= addslashes( $cat["name"] ) ?>»?" data-tooltip="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php if ($has_children): ?>
                            <div class="category-children" id="children-<?= $cat["id"] ?>">
                                <?php render_category_tree($cat["children"], $level + 1); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php
                }
            }
            render_category_tree(array_values($category_tree));
            ?>
            </div>
        </div>
    </div>

                <div class="col-lg-4">
        <div class="card-dark">
            <div class="card-dark-header">
                <i class="bi bi-<?= $edit_cat ? "pencil" : "plus-circle" ?> me-2 text-accent"></i>
                <?= $edit_cat ? "Sửa: " . e($edit_cat["name"]) : "Thêm danh mục" ?>
            </div>
            
            <div class="card-dark-body">
                <form method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                    <input type="hidden" name="_action" value="<?= $edit_cat ? "edit" : "create" ?>">
                    <?php if ($edit_cat): ?><input type="hidden" name="cat_id" value="<?= $edit_cat["id"] ?>"><?php endif; ?>
                    <div>
                        <label class="form-label-dark">Tên *</label>
                        <input type="text" name="name" class="form-control-dark" value="<?= e($edit_cat["name"] ?? "") ?>" id="cat-name" required>
                    </div>
                    <div>
                        <label class="form-label-dark">Slug</label>
                        <input type="text" name="slug" class="form-control-dark" value="<?= e($edit_cat["slug"] ?? "") ?>" id="cat-slug">
                    </div>
                    <div>
                        <label class="form-label-dark">Danh mục cha</label>
                        <select name="parent_id" class="form-select-dark">
                            <option value="">-- Gốc --</option>
                            <?php
                            function render_parent_options($cats, $level = 0, $exclude_id = null)
                            {
                                foreach ($cats as $cat) {
                                    if ($cat["id"] == $exclude_id) {
                                        continue;
                                    }
                                    $indent = str_repeat("— ", $level);

                                    echo "<option value='{$cat["id"]}' " .
                                        (($edit_cat["parent_id"] ?? "") == $cat["id"] ? "selected" : "") .
                                        ">{$indent}" .
                                        e($cat["name"]) .
                                        "</option>";
                                    if (!empty($cat["children"])) {
                                        render_parent_options($cat["children"], $level + 1, $exclude_id);
                                    }
                                }
                            }
                            render_parent_options(array_values($category_tree), 0, $edit_cat ? $edit_cat["id"] : null);
                            ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label-dark">Mô tả</label>
                        <textarea name="description" class="form-control-dark" rows="2"><?= e($edit_cat["description"] ?? "") ?></textarea>
                    </div>
                    <div>
                        <label class="form-label-dark">Ảnh</label>
                        <input type="file" name="image" class="form-control-dark" accept="image/*">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label-dark">Thứ tự</label>
                            <input type="number" name="sort_order" class="form-control-dark" value="<?= $edit_cat["sort_order"] ?? 0 ?>" min="0">
                        </div>
                        <div class="col-6 d-flex align-items-end">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:6px">
                                <input type="checkbox" name="is_active" value="1" <?= $edit_cat["is_active"] ?? 1 ? "checked" : "" ?> style="accent-color:var(--accent)">
                                <span style="font-size:.84rem">Hiển thị</span>
                            </label>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn-accent" style="flex:1;justify-content:center">
                            <i class="bi bi-check-lg"></i> <?= $edit_cat ? "Lưu" : "Thêm" ?>
                        </button>
                        <?php if ($edit_cat): ?>
                            <a href="?" class="btn-ghost">Hủy</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('cat-name')?.addEventListener('input',function(){
    const s=this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').replace(/[^a-z0-9\s-]/g,'').replace(/\s+/g,'-').trim('-');
    document.getElementById('cat-slug').value=s;
});

document.querySelectorAll('.category-toggle').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault(); 
        const catId = this.dataset.catId; 
        const childrenDiv = document.getElementById('children-' + catId); 
        const icon = this.querySelector('i'); 

        if (childrenDiv.style.display === 'none' || !childrenDiv.style.display) {
            childrenDiv.style.display = 'block';
            icon.classList.remove('bi-chevron-right');
            icon.classList.add('bi-chevron-down');
        } else {
            childrenDiv.style.display = 'none';
            icon.classList.remove('bi-chevron-down');
            icon.classList.add('bi-chevron-right');
        }
    });
});
</script>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>

