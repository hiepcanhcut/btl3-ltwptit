<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/functions.php";
session_start_safe();
session_destroy();
header("Location: " . BASE_URL . "/login.php");
exit();
