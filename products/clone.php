<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/functions.php";
require_login();
require_perm("products");

$id = intval($_GET["id"] ?? 0);
$db = db();

$p = $db->query("SELECT * FROM products WHERE id=$id AND is_deleted=0")->fetch_assoc();
if (!$p) {
    flash("error", "Không tìm thấy.");
    header("Location: " . BASE_URL . "/products/index.php");
    exit();
}
$nn = $p["name"];
$ns = $p["slug"] . "-copy-" . time();
$nsku = $p["sku"] ? $p["sku"] . "-copy-" . rand(100, 999) : null;
$nbarcode = $p["barcode"] ? $p["barcode"] . "-copy-" . rand(100, 999) : null;

$stmt = $db->prepare("INSERT INTO products (category_id,brand_id,created_by,name,slug,sku,barcode,description,price,original_price,cost_price,stock_quantity,weight,unit,thumbnail,status,is_featured,meta_title,meta_description,sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param(
    "ssssssssssssssssssss",
    $p["category_id"], $p["brand_id"], $p["created_by"], $nn, $ns, $nsku, $nbarcode,
    $p["description"], $p["price"], $p["original_price"], $p["cost_price"],
    $p["stock_quantity"], $p["weight"], $p["unit"], $p["thumbnail"], $p["status"],
    $p["is_featured"], $p["meta_title"], $p["meta_description"], $p["sort_order"]
);
$stmt->execute();
$new_id = $stmt->insert_id;
flash("success", "Đã nhân bản! Đang chỉnh sửa bản sao...");
header("Location: " . BASE_URL . "/products/edit.php?id=" . $new_id);
exit();
