<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/functions.php";

$db = db();

$db->query("DELETE FROM products WHERE id > 0");
$db->query("DELETE FROM categories WHERE id > 0");
$db->query("DELETE FROM brands WHERE id > 0");
$db->query("DELETE FROM warehouses WHERE id > 0");
$db->query("DELETE FROM promotions WHERE id > 0");
$db->query("DELETE FROM combos WHERE id > 0");

$categories = [
    ["name" => "Điện thoại", "description" => "Các mẫu điện thoại thông minh"],
    ["name" => "Laptop", "description" => "Máy tính xách tay"],
    ["name" => "Tablet", "description" => "Máy tính bảng"],
    ["name" => "Phụ kiện", "description" => "Phụ kiện công nghệ"],
    ["name" => "Âm thanh", "description" => "Tai nghe, loa"],
    ["name" => "Gaming", "description" => "Thiết bị gaming"]
];

foreach ($categories as $cat) {
    $db->query("INSERT INTO categories (name, description, created_at) VALUES ('{$cat["name"]}', '{$cat["description"]}', NOW())");
}

$brands = [
    ["name" => "Samsung", "description" => "Hãng điện tử Hàn Quốc"],
    ["name" => "Apple", "description" => "Hãng công nghệ Mỹ"],
    ["name" => "Dell", "description" => "Hãng máy tính Mỹ"],
    ["name" => "Sony", "description" => "Hãng điện tử Nhật"],
    ["name" => "Logitech", "description" => "Hãng phụ kiện"],
    ["name" => "Razer", "description" => "Hãng gaming"]
];

foreach ($brands as $brand) {
    $db->query("INSERT INTO brands (name, description, created_at) VALUES ('{$brand["name"]}', '{$brand["description"]}', NOW())");
}

$warehouses = [
    ["name" => "Kho Hà Nội", "address" => "123 Đường ABC, Hà Nội", "is_active" => 1],
    ["name" => "Kho TP.HCM", "address" => "456 Đường XYZ, TP.HCM", "is_active" => 1],
    ["name" => "Kho Đà Nẵng", "address" => "789 Đường DEF, Đà Nẵng", "is_active" => 1]
];

foreach ($warehouses as $wh) {
    $db->query("INSERT INTO warehouses (name, address, is_active, created_at) VALUES ('{$wh["name"]}', '{$wh["address"]}', {$wh["is_active"]}, NOW())");
}

$products = [
    [
        "name" => "iPhone 15 Pro",
        "description" => "Điện thoại flagship của Apple với camera tiên tiến",
        "price" => 29990000,
        "category_id" => 1,
        "brand_id" => 2,
        "stock_quantity" => 50,
        "status" => "active",
        "image" => "iphone15pro.jpg"
    ],
    [
        "name" => "Samsung Galaxy S24",
        "description" => "Điện thoại Android cao cấp với màn hình AMOLED",
        "price" => 24990000,
        "category_id" => 1,
        "brand_id" => 1,
        "stock_quantity" => 40,
        "status" => "active",
        "image" => "galaxys24.jpg"
    ],
    [
        "name" => "MacBook Air M3",
        "description" => "Laptop siêu mỏng với chip M3",
        "price" => 35990000,
        "category_id" => 2,
        "brand_id" => 2,
        "stock_quantity" => 25,
        "status" => "active",
        "image" => "macbookairm3.jpg"
    ],
    [
        "name" => "Dell XPS 13",
        "description" => "Laptop doanh nhân với thiết kế tinh tế",
        "price" => 32990000,
        "category_id" => 2,
        "brand_id" => 3,
        "stock_quantity" => 30,
        "status" => "active",
        "image" => "dellxps13.jpg"
    ],
    [
        "name" => 'iPad Pro 12.9"',
        "description" => "Máy tính bảng chuyên nghiệp với Apple Pencil",
        "price" => 39990000,
        "category_id" => 3,
        "brand_id" => 2,
        "stock_quantity" => 20,
        "status" => "active",
        "image" => "ipadpro.jpg"
    ],
    [
        "name" => "AirPods Pro",
        "description" => "Tai nghe không dây với chống ồn chủ động",
        "price" => 5990000,
        "category_id" => 5,
        "brand_id" => 2,
        "stock_quantity" => 100,
        "status" => "active",
        "image" => "airpodspro.jpg"
    ],
    [
        "name" => "Sony WH-1000XM5",
        "description" => "Tai nghe over-ear với chống ồn hàng đầu",
        "price" => 8990000,
        "category_id" => 5,
        "brand_id" => 4,
        "stock_quantity" => 60,
        "status" => "active",
        "image" => "sonywh1000xm5.jpg"
    ],
    [
        "name" => "Logitech MX Master 3S",
        "description" => "Chuột không dây cao cấp cho văn phòng",
        "price" => 2490000,
        "category_id" => 4,
        "brand_id" => 5,
        "stock_quantity" => 80,
        "status" => "active",
        "image" => "logitechmxmaster.jpg"
    ],
    [
        "name" => "Razer DeathAdder V3",
        "description" => "Chuột gaming với cảm biến quang học chính xác",
        "price" => 1990000,
        "category_id" => 6,
        "brand_id" => 6,
        "stock_quantity" => 70,
        "status" => "active",
        "image" => "razerdeathadder.jpg"
    ],
    [
        "name" => "Samsung Galaxy Tab S9",
        "description" => "Tablet Android với màn hình lớn và S Pen",
        "price" => 18990000,
        "category_id" => 3,
        "brand_id" => 1,
        "stock_quantity" => 35,
        "status" => "active",
        "image" => "galaxytabs9.jpg"
    ],
    [
        "name" => "Logitech G915 TKL",
        "description" => "Bàn phím cơ gaming không dây",
        "price" => 4990000,
        "category_id" => 6,
        "brand_id" => 5,
        "stock_quantity" => 45,
        "status" => "active",
        "image" => "logitechg915.jpg"
    ],
    [
        "name" => "Apple Watch Series 9",
        "description" => "Đồng hồ thông minh với sức khỏe và thể dục",
        "price" => 12990000,
        "category_id" => 4,
        "brand_id" => 2,
        "stock_quantity" => 55,
        "status" => "active",
        "image" => "applewatch9.jpg"
    ],
    [
        "name" => "Sony PlayStation 5",
        "description" => "Máy chơi game thế hệ mới",
        "price" => 15990000,
        "category_id" => 6,
        "brand_id" => 4,
        "stock_quantity" => 15,
        "status" => "pending",
        "image" => "ps5.jpg"
    ],
    [
        "name" => 'Samsung 55" QLED TV',
        "description" => "Smart TV với chất lượng hình ảnh tuyệt vời",
        "price" => 29990000,
        "category_id" => 4,
        "brand_id" => 1,
        "stock_quantity" => 10,
        "status" => "active",
        "image" => "samsungqledtv.jpg"
    ],
    [
        "name" => "Dell Alienware m16",
        "description" => "Laptop gaming cao cấp",
        "price" => 49990000,
        "category_id" => 6,
        "brand_id" => 3,
        "stock_quantity" => 8,
        "status" => "active",
        "image" => "alienwarem16.jpg"
    ]
];

foreach ($products as $prod) {
    $db->query("INSERT INTO products (name, description, price, category_id, brand_id, stock_quantity, status, image, created_at) VALUES (
        '{$prod["name"]}', '{$prod["description"]}', {$prod["price"]}, {$prod["category_id"]}, {$prod["brand_id"]}, {$prod["stock_quantity"]}, '{$prod["status"]}', '{$prod["image"]}', NOW()
    )");
}

$promotions = [
    [
        "name" => "Khuyến mãi mùa hè",
        "description" => "Giảm giá 20% cho tất cả laptop",
        "discount_type" => "percentage",
        "discount_value" => 20,
        "start_date" => "2024-06-01",
        "end_date" => "2024-08-31",
        "is_active" => 1,
        "category_id" => 2
    ],
    [
        "name" => "Flash Sale Điện thoại",
        "description" => "Giảm 5 triệu cho điện thoại Samsung",
        "discount_type" => "fixed",
        "discount_value" => 5000000,
        "start_date" => "2024-05-01",
        "end_date" => "2024-05-31",
        "is_active" => 1,
        "brand_id" => 1
    ]
];

foreach ($promotions as $promo) {
    $query =
        "INSERT INTO promotions (name, description, discount_type, discount_value, start_date, end_date, is_active, category_id, brand_id, created_at) VALUES (
        '{$promo["name"]}', '{$promo["description"]}', '{$promo["discount_type"]}', {$promo["discount_value"]}, '{$promo["start_date"]}', '{$promo["end_date"]}', {$promo["is_active"]}, " .
        (isset($promo["category_id"]) ? $promo["category_id"] : "NULL") .
        ", " .
        (isset($promo["brand_id"]) ? $promo["brand_id"] : "NULL") .
        ", NOW()
    )";
    $db->query($query);
}

$combos = [
    [
        "name" => "Combo Gaming Essentials",
        "description" => "Chuột + Bàn phím Logitech",
        "products" => [8, 11],
        "discount_percentage" => 15,
        "is_active" => 1
    ],
    [
        "name" => "Apple Ecosystem",
        "description" => "iPhone + AirPods + Apple Watch",
        "products" => [1, 6, 12],
        "discount_percentage" => 10,
        "is_active" => 1
    ]
];

foreach ($combos as $combo) {
    $db->query("INSERT INTO combos (name, description, discount_percentage, is_active, created_at) VALUES (
        '{$combo["name"]}', '{$combo["description"]}', {$combo["discount_percentage"]}, {$combo["is_active"]}, NOW()
    )");
    $combo_id = $db->insert_id;
    foreach ($combo["products"] as $prod_id) {
        $db->query("INSERT INTO combo_products (combo_id, product_id) VALUES ($combo_id, $prod_id)");
    }
}

echo "Dữ liệu mẫu đã được thêm thành công!";
?>
