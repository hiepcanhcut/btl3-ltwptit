<?php
$page_title = "Quản lý thương hiệu";
$breadcrumb = ["Thương hiệu" => null];
require_once __DIR__ . "/../includes/header.php";
require_perm("categories");
$db = db();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $act = $_POST["_action"] ?? "";
    if ($act === "create" || $act === "edit") {
        $name = trim($_POST["name"] ?? "");
        $slug = trim($_POST["slug"] ?? "") ?: make_slug($name);
        $desc = trim($_POST["description"] ?? "");
        $website = trim($_POST["website"] ?? "");
        $active = isset($_POST["is_active"]) ? 1 : 0;
        if (!$name) {
            flash("error", "Tên bắt buộc.");
            header("Location: " . BASE_URL . "/brands/index.php");
            exit();
        }
        $logo = null;
        if (!empty($_FILES["logo"]["name"])) {
            $logo = upload_image($_FILES["logo"], "brand");
        }
        if ($act === "create") {
            $s = $db->prepare("INSERT INTO brands (name,slug,logo,description,website,is_active) VALUES (?,?,?,?,?,?)");
            $s->bind_param("sssssi", $name, $slug, $logo, $desc, $website, $active);
            $s->execute();
            flash("success", "Đã thêm «$name».");
        } else {
            $bid = intval($_POST["brand_id"]);
            $old = $db->query("SELECT logo FROM brands WHERE id=$bid")->fetch_assoc();
            if ($logo && $old["logo"]) {
                @unlink(UPLOAD_PATH . $old["logo"]);
            }
            if (!$logo) {
                $logo = $old["logo"];
            }
            $s = $db->prepare("UPDATE brands SET name=?,slug=?,logo=?,description=?,website=?,is_active=? WHERE id=?");
            $s->bind_param("sssssii", $name, $slug, $logo, $desc, $website, $active, $bid);
            $s->execute();
            flash("success", "Đã cập nhật.");
        }
    } elseif ($act === "delete") {
        $bid = intval($_POST["brand_id"]);
        $cnt = $db->query("SELECT COUNT(*) FROM products WHERE brand_id=$bid AND is_deleted=0")->fetch_row()[0];
        if ($cnt > 0) {
            flash("error", "Có $cnt sản phẩm, không thể xóa.");
        } else {
            $db->query("DELETE FROM brands WHERE id=$bid");
            flash("success", "Đã xóa.");
        }
    }
    header("Location: " . BASE_URL . "/brands/index.php");
    exit();
}
$edit_id = intval($_GET["edit"] ?? 0);
$edit_brand = $edit_id ? $db->query("SELECT * FROM brands WHERE id=$edit_id")->fetch_assoc() : null;
$brands = $db
    ->query("SELECT b.*,(SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id AND p.is_deleted=0) prod_count FROM brands b ORDER BY b.name")
    ->fetch_all(MYSQLI_ASSOC);
?><div class="row g-3">
<div class="col-lg-8"><div class="card-dark">
<div class="card-dark-header"><span><i class="bi bi-award me-2 text-accent"></i>Thương hiệu <span class="mono text-muted-d">(<?= count( $brands ) ?>)</span></span><a href="?edit=0" class="btn-accent"><i class="bi bi-plus-lg"></i> Thêm</a></div>
<table class="table-dark-custom"><thead><tr><th width="60">Logo</th><th>Tên</th><th>Slug</th><th>Website</th><th style="text-align:center">Sản phẩm</th><th>Trạng thái</th><th width="90" style="text-align:center">Thao tác</th></tr></thead><tbody>
<?php foreach ($brands as $b): ?><tr>
<td><?php if ($b["logo"] && file_exists(UPLOAD_PATH . $b["logo"])): ?><img src="<?= BASE_URL ?>/uploads/products/<?= e( $b["logo"] ) ?>" style="width:40px;height:40px;object-fit:contain;border-radius:6px;border:1px solid var(--border);background:#fff;padding:2px"><?php else: ?><div style="width:40px;height:40px;border-radius:6px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--muted)"><i class="bi bi-award"></i></div><?php endif; ?></td>
<td style="font-weight:600;font-size:.85rem"><?= e($b["name"]) ?></td>
<td class="mono text-muted-d" style="font-size:.76rem"><?= e($b["slug"]) ?></td>
<td style="font-size:.8rem"><?= $b["website"] ? '<a href="' . e($b["website"]) . '" target="_blank" style="color:var(--accent)">' . e($b["website"]) . "</a>" : "—" ?></td>
<td class="mono" style="text-align:center"><?= $b["prod_count"] ?></td>
<td><?= $b["is_active"] ? '<span class="badge-status badge-active">Hiển thị</span>' : '<span class="badge-status badge-inactive">Ẩn</span>' ?></td>
<td><div class="d-flex gap-1 justify-content-center">
<a href="?edit=<?= $b["id"] ?>" class="btn-sm-icon" data-tooltip="Sửa"><i class="bi bi-pencil"></i></a>
<form method="POST" style="display:inline"><input type="hidden" name="_action" value="delete"><input type="hidden" name="brand_id" value="<?= $b[ "id" ] ?>"><button class="btn-sm-icon" style="color:var(--danger)" data-confirm="Xóa «<?= addslashes( $b["name"] ) ?>»?" data-tooltip="Xóa"><i class="bi bi-trash"></i></button></form>
</div></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="col-lg-4"><div class="card-dark">
<div class="card-dark-header"><i class="bi bi-<?= $edit_brand ? "pencil" : "plus-circle" ?> me-2 text-accent"></i><?= $edit_brand ? "Sửa: " . e($edit_brand["name"]) : "Thêm thương hiệu" ?></div>
<div class="card-dark-body"><form method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
<input type="hidden" name="_action" value="<?= $edit_brand ? "edit" : "create" ?>">
<?php if ($edit_brand): ?><input type="hidden" name="brand_id" value="<?= $edit_brand["id"] ?>"><?php endif; ?>
<div><label class="form-label-dark">Tên *</label><input type="text" name="name" class="form-control-dark" value="<?= e( $edit_brand["name"] ?? "" ) ?>" id="brand-name" required></div>
<div><label class="form-label-dark">Slug</label><input type="text" name="slug" class="form-control-dark" value="<?= e( $edit_brand["slug"] ?? "" ) ?>" id="brand-slug"></div>
<div><label class="form-label-dark">Website</label><input type="url" name="website" class="form-control-dark" value="<?= e( $edit_brand["website"] ?? "" ) ?>" placeholder="https://..."></div>
<div><label class="form-label-dark">Mô tả</label><textarea name="description" class="form-control-dark" rows="2"><?= e( $edit_brand["description"] ?? "" ) ?></textarea></div>
<div><label class="form-label-dark">Logo</label><?php if ( $edit_brand && $edit_brand["logo"] && file_exists(UPLOAD_PATH . $edit_brand["logo"]) ): ?><div class="mb-2"><img src="<?= BASE_URL ?>/uploads/products/<?= e( $edit_brand["logo"] ) ?>" style="height:40px;border-radius:6px;background:#fff;padding:4px;border:1px solid var(--border)"></div><?php endif; ?><input type="file" name="logo" class="form-control-dark" accept="image/*"></div>
<label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" name="is_active" value="1" <?= $edit_brand["is_active"] ?? 1 ? "checked" : "" ?> style="accent-color:var(--accent)"><span style="font-size:.84rem">Hiển thị</span></label>
<div class="d-flex gap-2"><button type="submit" class="btn-accent" style="flex:1;justify-content:center"><i class="bi bi-check-lg"></i> <?= $edit_brand ? "Lưu" : "Thêm" ?></button><?php if ($edit_brand): ?><a href="?" class="btn-ghost">Hủy</a><?php endif; ?></div>
</form></div></div></div></div>
<script>document.getElementById('brand-name')?.addEventListener('input',function(){const s=this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').replace(/[^a-z0-9\s-]/g,'').replace(/\s+/g,'-').trim('-');document.getElementById('brand-slug').value=s;});</script>
<?php require_once __DIR__ . "/../includes/footer.php"; ?>
