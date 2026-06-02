<?php
ob_start();
define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "admin_panel_db");
define("DB_CHARSET", "utf8mb4");
define("BASE_URL", "http://admin_panel.test");
define("UPLOAD_PATH", __DIR__ . "/../uploads/products/");
define("LOW_STOCK_THRESHOLD", 10);

function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('<div style="padding:20px;background:#1a1a1a;color:#ef4444;font-family:monospace">❌ DB Error: ' . $conn->connect_error . "</div>");
        }
        $conn->set_charset(DB_CHARSET);
    }
    return $conn;
}
