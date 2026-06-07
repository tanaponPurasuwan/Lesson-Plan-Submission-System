<?php
/**
 * includes/header.php
 * HTML <head> + Bootstrap 5 + เปิด <body> + <main>
 * --------------------------------------------------------
 * ตัวแปรที่ควรกำหนดก่อน include:
 *   $pageTitle = 'ชื่อหน้า';  (optional, มี default)
 */

declare(strict_types=1);

$pageTitle = isset($pageTitle) ? h($pageTitle) . ' — ' . APP_NAME : APP_NAME;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $pageTitle ?></title>

    <!-- Bootstrap 5.3 -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body            { background-color: #f8f9fa; }
        .sidebar        { min-height: calc(100vh - 56px); background-color: #212529; }
        .sidebar .nav-link       { color: #adb5bd; border-radius: .375rem; }
        .sidebar .nav-link:hover { color: #fff; background-color: rgba(255,255,255,.1); }
        .sidebar .nav-link.active{ color: #fff; background-color: #0d6efd; }
        .sidebar .nav-link .bi   { width: 1.25rem; text-align: center; }
        .main-content   { min-height: calc(100vh - 56px); }
        .card           { border: 0; box-shadow: 0 .125rem .5rem rgba(0,0,0,.075); }
        .badge-status-draft    { background-color: #6c757d; }
        .badge-status-pending  { background-color: #fd7e14; }
        .badge-status-approved { background-color: #198754; }
        .badge-status-rejected { background-color: #dc3545; }
    </style>
</head>
<body>
