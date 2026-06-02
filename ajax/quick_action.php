<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/functions.php";
require_login();
header("Content-Type: application/json; charset=utf-8");
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit();
}
$action = trim($_POST["action"] ?? "");
$id = intval($_POST["id"] ?? 0);
$db = db();

function json_error(string $msg, int $code = 400): void
{
    http_response_code($code);
    echo json_encode(["error" => $msg]);
    exit();
}

function normalize_slug(string $slug, string $name): string
{
    $slug = trim($slug);
    if ($slug === "") {
        $slug = make_slug($name);
    }
    return $slug;
}

switch ($action) {
    case "create_product":
        require_perm("products");
        $name = trim($_POST["name"] ?? "");
        $slug = normalize_slug(trim($_POST["slug"] ?? ""), $name);
        if (!$name) {
            json_error("Tên sản phẩm bắt buộc.");
        }
        $status = in_array($_POST["status"] ?? "pending", ["active", "inactive", "pending", "rejected"], true) ? $_POST["status"] : "pending";
        $stock = intval($_POST["stock_quantity"] ?? 0);
        $price = intval($_POST["price"] ?? 0);
        $cat_id = intval($_POST["category_id"] ?? 0) ?: null;
        $brand_id = intval($_POST["brand_id"] ?? 0) ?: null;
        $barcode = trim($_POST["barcode"] ?? "") ?: null;
        $sku = trim($_POST["sku"] ?? "") ?: null;
        $description = trim($_POST["description"] ?? "");
        $short_desc = trim($_POST["short_desc"] ?? "");
        $unit = trim($_POST["unit"] ?? "cái");
        $weight = floatval($_POST["weight"] ?? 0) ?: null;
        $sort_order = intval($_POST["sort_order"] ?? 0);
        $featured = isset($_POST["is_featured"]) ? 1 : 0;
        $meta_title = trim($_POST["meta_title"] ?? "");
        $meta_description = trim($_POST["meta_description"] ?? "");

        $check = $db->query("SELECT id FROM products WHERE slug = '$slug' LIMIT 1");
        if ($check && $check->num_rows) {
            json_error("Slug đã tồn tại, vui lòng đổi slug khác.");
        }

        $query = "INSERT INTO products (category_id,brand_id,created_by,name,slug,sku,barcode,description,short_desc,price,original_price,cost_price,stock_quantity,weight,unit,status,is_featured,meta_title,meta_description,sort_order) VALUES ('$cat_id', '$brand_id', '{$admin["id"]}', '$name', '$slug', '$sku', '$barcode', '$description', '$short_desc', '$price', 0, 0, '$stock', '$weight', '$unit', '$status', '$featured', '$meta_title', '$meta_description', '$sort_order')";
        
        if (!$db->query($query)) {
            json_error("Lỗi thêm sản phẩm: " . $db->error, 500);
        }
        $pid = $db->insert_id;
        echo json_encode(["success" => true, "id" => $pid]);
        break;

    case "update_product":
        require_perm("products");
        if (!$id) {
            json_error("ID sản phẩm không hợp lệ.");
        }
        $product = $db->query("SELECT * FROM products WHERE id=" . $id . " AND is_deleted=0")->fetch_assoc();
        if (!$product) {
            json_error("Sản phẩm không tồn tại.", 404);
        }

        $fields = [];
        $params = [];
        $types = "";

        if (isset($_POST["name"])) {
            $name = trim($_POST["name"]);
            if ($name !== "") {
                $fields[] = "name=?";
                $params[] = $name;
                $types .= "s";
            }
        }
        if (isset($_POST["slug"])) {
            $slug = normalize_slug(trim($_POST["slug"]), $product["name"]);
            if ($slug !== $product["slug"]) {
                $check = $db->prepare("SELECT id FROM products WHERE slug=? AND id<>? LIMIT 1");
                $check->bind_param("si", $slug, $id);
                $check->execute();
                if ($check->get_result()->num_rows) {
                    json_error("Slug đã tồn tại.");
                }
                $fields[] = "slug=?";
                $params[] = $slug;
                $types .= "s";
            }
        }
        $updatable = [
            "sku" => "s",
            "barcode" => "s",
            "description" => "s",
            "short_desc" => "s",
            "unit" => "s",
            "meta_title" => "s",
            "meta_description" => "s",
            "status" => "s",
            "price" => "i",
            "original_price" => "i",
            "cost_price" => "i",
            "stock_quantity" => "i",
            "sort_order" => "i"
        ];
        foreach ($updatable as $key => $type) {
            if (isset($_POST[$key])) {
                $value = $_POST[$key];
                if ($type === "i") {
                    $value = intval($value);
                } else {
                    $value = trim($value);
                }
                $fields[] = "$key=?";
                $params[] = $value;
                $types .= $type;
            }
        }
        if (isset($_POST["category_id"])) {
            $cat_id = intval($_POST["category_id"]) ?: null;
            $fields[] = "category_id=?";
            $params[] = $cat_id;
            $types .= "i";
        }
        if (isset($_POST["brand_id"])) {
            $brand_id = intval($_POST["brand_id"]) ?: null;
            $fields[] = "brand_id=?";
            $params[] = $brand_id;
            $types .= "i";
        }
        if (isset($_POST["weight"])) {
            $weight = floatval($_POST["weight"]) ?: null;
            $fields[] = "weight=?";
            $params[] = $weight;
            $types .= "d";
        }
        if (isset($_POST["is_featured"])) {
            $fields[] = "is_featured=?";
            $params[] = 1;
            $types .= "i";
        } elseif (array_key_exists("is_featured", $_POST)) {
            $fields[] = "is_featured=?";
            $params[] = 0;
            $types .= "i";
        }

        if (empty($fields)) {
            json_error("Không có trường nào để cập nhật.");
        }

        $stmt = $db->prepare("UPDATE products SET " . implode(",", $fields) . " WHERE id=?");
        $types .= "i";
        $params[] = $id;
        $stmt->bind_param($types, ...$params);
        if (!$stmt->execute()) {
            json_error("Lỗi cập nhật: " . $db->error, 500);
        }
        echo json_encode(["success" => true]);
        break;

    case "delete_product":
        require_perm("products");
        if (!$id) {
            json_error("ID sản phẩm không hợp lệ.");
        }
        $db->query("UPDATE products SET is_deleted=1, deleted_at=NOW() WHERE id=" . $id);
        if ($db->affected_rows) {
            echo json_encode(["success" => true]);
        } else {
            json_error("Không thể xóa sản phẩm.", 500);
        }
        break;

    case "restore_product":
        require_perm("products");
        if (!$id) {
            json_error("ID sản phẩm không hợp lệ.");
        }
        $db->query("UPDATE products SET is_deleted=0, deleted_at=NULL WHERE id=" . $id);
        if ($db->affected_rows) {
            echo json_encode(["success" => true]);
        } else {
            json_error("Không thể khôi phục sản phẩm.", 500);
        }
        break;

    case "toggle_status":
        require_perm("products");
        if (!$id) {
            json_error("ID sản phẩm không hợp lệ.");
        }
        $p = $db->query("SELECT status FROM products WHERE id=" . $id . " AND is_deleted=0")->fetch_assoc();
        if (!$p) {
            json_error("Sản phẩm không tồn tại.", 404);
        }
        $new = $p["status"] === "active" ? "inactive" : "active";
        $stmt = $db->prepare("UPDATE products SET status=? WHERE id=?");
        $stmt->bind_param("si", $new, $id);
        $stmt->execute();
        echo json_encode(["success" => true, "new_status" => $new]);
        break;

    case "toggle_featured":
        require_perm("products");
        if (!$id) {
            json_error("ID sản phẩm không hợp lệ.");
        }
        $p = $db->query("SELECT is_featured FROM products WHERE id=" . $id)->fetch_assoc();
        if (!$p) {
            json_error("Sản phẩm không tồn tại.", 404);
        }
        $new = $p["is_featured"] ? 0 : 1;
        $stmt = $db->prepare("UPDATE products SET is_featured=? WHERE id=?");
        $stmt->bind_param("ii", $new, $id);
        $stmt->execute();
        echo json_encode(["success" => true, "is_featured" => $new]);
        break;

    case "update_sort":
        require_perm("products");
        if (!$id) {
            json_error("ID sản phẩm không hợp lệ.");
        }
        $sort = intval($_POST["sort_order"] ?? 0);
        $stmt = $db->prepare("UPDATE products SET sort_order=? WHERE id=?");
        $stmt->bind_param("ii", $sort, $id);
        $stmt->execute();
        echo json_encode(["success" => true]);
        break;

    default:
        json_error("Hành động không hợp lệ.", 400);
}
