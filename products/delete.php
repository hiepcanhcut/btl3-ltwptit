<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/functions.php";

require_login();
require_perm("products");

$id = intval($_GET["id"] ?? 0);
$db = db();

$p = $db->query("SELECT name FROM products WHERE id=$id AND is_deleted=0")->fetch_assoc();

if ($p) {
    $db->query("UPDATE products SET is_deleted=1, deleted_at=NOW() WHERE id=$id");
    flash("success", "Đã xóa «{$p["name"]}» vào thùng rác.");
} else {
    flash("error", "Không tìm thấy sản phẩm hoặc sản phẩm đã bị xóa.");
}
header("Location: " . BASE_URL . "/products/index.php");
exit();
