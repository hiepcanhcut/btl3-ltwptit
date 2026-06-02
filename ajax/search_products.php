<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/functions.php";
require_login();
header("Content-Type: application/json; charset=utf-8");
$q = trim($_GET["q"] ?? "");
$limit = min(20, intval($_GET["limit"] ?? 10));
if (strlen($q) < 2) {
    echo json_encode([]);
    exit();
}
$like = "%$q%";
$stmt = db()->prepare(
    "SELECT p.id,p.name,p.sku,p.price,p.stock_quantity,c.name cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_deleted=0 AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?) ORDER BY p.name LIMIT ?"
);
$stmt->bind_param("sssi", $like, $like, $like, $limit);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
echo json_encode(
    array_map(
        fn($r) => [
            "id" => $r["id"],
            "name" => $r["name"],
            "sku" => $r["sku"] ?? "",
            "price" => $r["price"],
            "price_fmt" => number_format($r["price"], 0, ",", ".") . " ₫",
            "stock" => $r["stock_quantity"],
            "category" => $r["cat_name"] ?? ""
        ],
        $rows
    )
);
