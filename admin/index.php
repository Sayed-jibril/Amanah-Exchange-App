<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
header('Location: dashboard.php');
exit();
?>