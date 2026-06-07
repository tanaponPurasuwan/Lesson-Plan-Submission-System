<?php
/**
 * includes/403.php
 * หน้า Access Denied
 */
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — ไม่มีสิทธิ์เข้าถึง</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=K2D:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>* { font-family: 'K2D', sans-serif; }</style>
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="text-center">
        <h1 class="display-1 text-danger fw-bold">403</h1>
        <h4 class="mb-3">ไม่มีสิทธิ์เข้าถึงหน้านี้</h4>
        <p class="text-muted">คุณไม่มีสิทธิ์เพียงพอสำหรับหน้านี้</p>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '.' ?>/index.php" class="btn btn-primary">
            กลับหน้าหลัก
        </a>
    </div>
</body>
</html>
