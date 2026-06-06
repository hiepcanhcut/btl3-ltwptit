CREATE DATABASE IF NOT EXISTS admin_panel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE admin_panel_db;

CREATE TABLE roles (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE,
    display_name VARCHAR(100) NOT NULL,
    permissions JSON,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT,
    role_id INT NOT NULL DEFAULT 2,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT NOT NULL AUTO_INCREMENT,
    parent_id INT DEFAULT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    image VARCHAR(255) DEFAULT NULL,
    description TEXT,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE brands (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    logo VARCHAR(255) DEFAULT NULL,
    description TEXT,
    website VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE products (
    id INT NOT NULL AUTO_INCREMENT,
    category_id INT DEFAULT NULL,
    brand_id INT DEFAULT NULL,
    created_by INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(300) NOT NULL UNIQUE,
    sku VARCHAR(100) UNIQUE,
    barcode VARCHAR(100) UNIQUE,
    description LONGTEXT,
    price DECIMAL(15,0) NOT NULL DEFAULT 0,
    original_price DECIMAL(15,0) NOT NULL DEFAULT 0,
    cost_price DECIMAL(15,0) NOT NULL DEFAULT 0,
    stock_quantity INT NOT NULL DEFAULT 0,
    weight DECIMAL(8,2),
    unit VARCHAR(30) DEFAULT 'cái',
    thumbnail VARCHAR(255),
    status ENUM('active','inactive','pending','rejected') NOT NULL DEFAULT 'pending',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    deleted_at TIMESTAMP NULL,
    sort_order INT NOT NULL DEFAULT 0,
    meta_title VARCHAR(255),
    meta_description VARCHAR(500),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_products_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
    CONSTRAINT fk_products_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

INSERT INTO roles (name, display_name, permissions) VALUES
('superadmin', 'Sieu quan tri', '{"all":true}'),
('admin', 'Quan tri vien', '{"products":true,"users":true,"categories":true,"brands":true,"logs":true}'),
('viewer', 'Người xem', '{"products":{"view":true}}');

INSERT INTO users (role_id, full_name, username, email, password) VALUES
(1, 'Sieu quan tri', 'superadmin', 'super@admin.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(2, 'Quan tri vien', 'admin', 'admin@admin.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO categories (name, slug, description) VALUES
('Dien thoai', 'dien-thoai', 'Các mẫu điện thoại thông minh'),
('Laptop', 'laptop', 'Máy tính xách tay'),
('Tablet', 'tablet', 'Máy tính bảng'),
('Phu kien', 'phu-kien', 'Phụ kiện công nghệ'),
('Am thanh', 'am-thanh', 'Tai nghe, loa'),
('Gaming', 'gaming', 'Thiết bị gaming');

INSERT INTO brands (name, slug, description) VALUES
('Samsung', 'samsung', 'Hãng điện tử Hàn Quốc'),
('Apple', 'apple', 'Hãng công nghệ Mỹ'),
('Dell', 'dell', 'Hãng máy tính Mỹ'),
('Sony', 'sony', 'Hãng điện tử Nhật'),
('Logitech', 'logitech', 'Hãng phụ kiện'),
('Razer', 'razer', 'Hãng gaming');

INSERT INTO products (category_id, brand_id, created_by, name, slug, description, price, stock_quantity, status, thumbnail) VALUES
(1, 2, 1, 'iPhone 15 Pro', 'iphone-15-pro', 'Điện thoại flagship của Apple với camera tiên tiến', 29990000, 50, 'active', 'iphone15pro.jpg'),
(1, 1, 1, 'Samsung Galaxy S24', 'samsung-galaxy-s24', 'Điện thoại Android cao cấp với màn hình AMOLED', 24990000, 40, 'active', 'galaxys24.jpg'),
(2, 2, 1, 'MacBook Air M3', 'macbook-air-m3', 'Laptop siêu mỏng với chip M3', 35990000, 25, 'active', 'macbookairm3.jpg'),
(2, 3, 1, 'Dell XPS 13', 'dell-xps-13', 'Laptop doanh nhân với thiết kế tinh tế', 32990000, 30, 'active', 'dellxps13.jpg'),
(3, 2, 1, 'iPad Pro 12.9"', 'ipad-pro-12-9', 'Máy tính bảng chuyên nghiệp với Apple Pencil', 39990000, 20, 'active', 'ipadpro.jpg'),
(5, 2, 1, 'AirPods Pro', 'airpods-pro', 'Tai nghe không dây với chống ồn chủ động', 5990000, 100, 'active', 'airpodspro.jpg'),
(5, 4, 1, 'Sony WH-1000XM5', 'sony-wh-1000xm5', 'Tai nghe over-ear với chống ồn hàng đầu', 8990000, 60, 'active', 'sonywh1000xm5.jpg'),
(4, 5, 1, 'Logitech MX Master 3S', 'logitech-mx-master-3s', 'Chuột không dây cao cấp cho văn phòng', 2490000, 80, 'active', 'logitechmxmaster.jpg'),
(6, 6, 1, 'Razer DeathAdder V3', 'razer-deathadder-v3', 'Chuột gaming với cảm biến quang học chính xác', 1990000, 70, 'active', 'razerdeathadder.jpg'),
(3, 1, 1, 'Samsung Galaxy Tab S9', 'samsung-galaxy-tab-s9', 'Tablet Android với màn hình lớn và S Pen', 18990000, 35, 'active', 'galaxytabs9.jpg'),
(6, 5, 1, 'Logitech G915 TKL', 'logitech-g915-tkl', 'Bàn phím cơ gaming không dây', 4990000, 45, 'active', 'logitechg915.jpg'),
(4, 2, 1, 'Apple Watch Series 9', 'apple-watch-series-9', 'Đồng hồ thông minh với sức khỏe và thể dục', 12990000, 55, 'active', 'applewatch9.jpg'),
(6, 4, 1, 'Sony PlayStation 5', 'sony-playstation-5', 'Máy chơi game thế hệ mới', 15990000, 15, 'pending', 'ps5.jpg'),
(4, 1, 1, 'Samsung 55" QLED TV', 'samsung-55-qled-tv', 'Smart TV với chất lượng hình ảnh tuyệt vời', 29990000, 10, 'active', 'samsungqledtv.jpg'),
(6, 3, 1, 'Dell Alienware m16', 'dell-alienware-m16', 'Laptop gaming cao cấp', 49990000, 8, 'active', 'alienwarem16.jpg');

