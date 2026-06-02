<?php
function session_start_safe(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function auth(): ?array
{
    session_start_safe();
    return $_SESSION["admin_user"] ?? null;
}

function require_login(): void
{
    if (!auth()) {
        header("Location: " . BASE_URL . "/login.php");
        exit();
    }
}

function has_perm(string $perm): bool
{
    $user = auth();
    if (!$user) {
        return false;
    }
    $perms = json_decode($user["permissions"] ?? "{}", true);
    return isset($perms["all"]) || isset($perms[$perm]);
}

function require_perm(string $perm): void
{
    require_login();
    if (!has_perm($perm)) {
        http_response_code(403);
        echo '<div style="padding:40px;text-align:center;color:#ef4444">⛔ Bạn không có quyền truy cập.</div>';
        exit();
    }
}

function flash(string $key, string $msg): void
{
    session_start_safe();
    $_SESSION["flash"][$key] = $msg;
}
function get_flash(string $key): string
{
    session_start_safe();
    $m = $_SESSION["flash"][$key] ?? "";
    unset($_SESSION["flash"][$key]);
    return $m;
}

function make_slug(string $str): string
{
    $str = mb_strtolower(trim($str));
    $map = [
        "à" => "a",
        "á" => "a",
        "ả" => "a",
        "ã" => "a",
        "ạ" => "a",
        "ă" => "a",
        "ắ" => "a",
        "ặ" => "a",
        "ằ" => "a",
        "ẵ" => "a",
        "ẳ" => "a",
        "â" => "a",
        "ấ" => "a",
        "ầ" => "a",
        "ẩ" => "a",
        "ẫ" => "a",
        "ậ" => "a",
        "đ" => "d",
        "è" => "e",
        "é" => "e",
        "ẻ" => "e",
        "ẽ" => "e",
        "ẹ" => "e",
        "ê" => "e",
        "ế" => "e",
        "ề" => "e",
        "ể" => "e",
        "ễ" => "e",
        "ệ" => "e",
        "ì" => "i",
        "í" => "i",
        "ỉ" => "i",
        "ĩ" => "i",
        "ị" => "i",
        "ò" => "o",
        "ó" => "o",
        "ỏ" => "o",
        "õ" => "o",
        "ọ" => "o",
        "ô" => "o",
        "ố" => "o",
        "ồ" => "o",
        "ổ" => "o",
        "ỗ" => "o",
        "ộ" => "o",
        "ơ" => "o",
        "ớ" => "o",
        "ờ" => "o",
        "ở" => "o",
        "ỡ" => "o",
        "ợ" => "o",
        "ù" => "u",
        "ú" => "u",
        "ủ" => "u",
        "ũ" => "u",
        "ụ" => "u",
        "ư" => "u",
        "ứ" => "u",
        "ừ" => "u",
        "ử" => "u",
        "ữ" => "u",
        "ự" => "u",
        "ỳ" => "y",
        "ý" => "y",
        "ỷ" => "y",
        "ỹ" => "y",
        "ỵ" => "y"
    ];
    $str = strtr($str, $map);
    $str = preg_replace("/[^a-z0-9\s-]/", "", $str);
    $str = preg_replace("/[\s-]+/", "-", $str);
    return trim($str, "-");
}

function money(int|float $n): string
{
    return number_format($n, 0, ",", ".") . " ₫";
}
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, "UTF-8");
}
function time_ago(string $dt): string
{
    $d = time() - strtotime($dt);
    if ($d < 60) {
        return $d . " giây trước";
    }
    if ($d < 3600) {
        return floor($d / 60) . " phút trước";
    }
    if ($d < 86400) {
        return floor($d / 3600) . " giờ trước";
    }
    return floor($d / 86400) . " ngày trước";
}

function upload_image(array $file, string $prefix = "img"): string|false
{
    $allowed = ["image/jpeg", "image/png", "image/gif", "image/webp"];
    if (!in_array($file["type"], $allowed)) {
        return false;
    }
    if ($file["size"] > 5 * 1024 * 1024) {
        return false;
    }
    $ext = pathinfo($file["name"], PATHINFO_EXTENSION);
    $name = $prefix . "_" . uniqid() . "." . $ext;
    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }
    return move_uploaded_file($file["tmp_name"], UPLOAD_PATH . $name) ? $name : false;
}

function paginate(int $total, int $per, int $cur): array
{
    return [
        "total" => $total,
        "per_page" => $per,
        "current" => $cur,
        "total_pages" => (int) ceil($total / $per),
        "offset" => ($cur - 1) * $per
    ];
}
