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

    <!-- Google Font: K2D -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=K2D:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap"
          rel="stylesheet">

    <!-- Bootstrap 5.3 -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        /* ============================================================
           Pink–White Theme  |  Lesson Plan Management System
        ============================================================ */
        :root {
            --pk-50 : #fdf2f8;
            --pk-100: #fce7f3;
            --pk-200: #fbcfe8;
            --pk-300: #f9a8d4;
            --pk-400: #f472b6;
            --pk-500: #ec4899;
            --pk-600: #db2777;
            --pk-700: #be185d;
            --pk-800: #9d174d;
            --pk-900: #831843;

            --sidebar-bg-from : #be185d;
            --sidebar-bg-to   : #831843;
            --navbar-bg       : #ffffff;
            --body-bg         : #fdf2f8;
        }

        /* ---------- Base ---------- */
        *, *::before, *::after { font-family: 'K2D', sans-serif; }
        body { background-color: var(--body-bg); color: #1e1e2d; }

        /* ---------- Navbar ---------- */
        .navbar-main {
            background: #ffffff !important;
            border-bottom: 2px solid var(--pk-200);
            box-shadow: 0 2px 12px rgba(236,72,153,.10);
        }
        .navbar-main .navbar-brand {
            color: var(--pk-700) !important;
            font-weight: 700;
        }
        .navbar-main .navbar-brand .bi { color: var(--pk-500); }
        .navbar-main .text-white { color: var(--pk-700) !important; }
        .navbar-main .btn-outline-light {
            border-color: var(--pk-300);
            color: var(--pk-700);
        }
        .navbar-main .btn-outline-light:hover {
            background-color: var(--pk-100);
            color: var(--pk-800);
        }
        .navbar-main .dropdown-menu { border-color: var(--pk-200); }
        .navbar-main .dropdown-item:hover { background-color: var(--pk-50); color: var(--pk-700); }

        /* ---------- Sidebar ---------- */
        .sidebar {
            min-height: calc(100vh - 56px);
            background: linear-gradient(175deg, var(--sidebar-bg-from) 0%, var(--sidebar-bg-to) 100%);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.75);
            border-radius: .5rem;
            transition: all .2s;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255,255,255,.15);
            transform: translateX(3px);
        }
        .sidebar .nav-link.active {
            color: var(--pk-700);
            background-color: #ffffff;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(0,0,0,.15);
        }
        .sidebar .nav-link .bi { width: 1.25rem; text-align: center; }
        .sidebar .border-top { border-color: rgba(255,255,255,.2) !important; }
        .sidebar .text-muted  { color: rgba(255,255,255,.5) !important; }

        /* ---------- Main Content ---------- */
        .main-content { min-height: calc(100vh - 56px); }

        /* ---------- Cards ---------- */
        .card {
            border: 0 !important;
            box-shadow: 0 .125rem .75rem rgba(190,24,93,.08);
            border-radius: .75rem !important;
        }
        .card-header {
            border-bottom: 1px solid var(--pk-100) !important;
            border-radius: .75rem .75rem 0 0 !important;
        }

        /* ---------- Bootstrap overrides ---------- */
        .btn-primary {
            background-color: var(--pk-600);
            border-color: var(--pk-600);
        }
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--pk-700);
            border-color: var(--pk-700);
        }
        .btn-outline-primary {
            color: var(--pk-600);
            border-color: var(--pk-400);
        }
        .btn-outline-primary:hover {
            background-color: var(--pk-600);
            border-color: var(--pk-600);
            color: #fff;
        }
        .text-primary { color: var(--pk-600) !important; }
        .bg-primary   { background-color: var(--pk-600) !important; }
        .border-primary { border-color: var(--pk-400) !important; }

        .badge.bg-primary  { background-color: var(--pk-600) !important; }
        .badge.bg-info     { background-color: #a78bfa !important; }

        a { color: var(--pk-600); }
        a:hover { color: var(--pk-800); }

        /* ---------- Table ---------- */
        .table-hover tbody tr:hover { background-color: var(--pk-50); }
        .table thead th { border-bottom-color: var(--pk-200); }

        /* ---------- Form Controls ---------- */
        .form-control:focus, .form-select:focus {
            border-color: var(--pk-400);
            box-shadow: 0 0 0 .25rem rgba(236,72,153,.18);
        }
        .form-check-input:checked {
            background-color: var(--pk-600);
            border-color: var(--pk-600);
        }

        /* ---------- Alerts ---------- */
        .alert-info {
            background-color: var(--pk-50);
            border-color: var(--pk-200);
            color: var(--pk-800);
        }

        /* ---------- Progress Bar ---------- */
        .progress-bar { background-color: var(--pk-500); }

        /* ---------- Offcanvas (mobile sidebar) ---------- */
        .offcanvas.bg-dark {
            background: linear-gradient(175deg, var(--sidebar-bg-from), var(--sidebar-bg-to)) !important;
        }
        .offcanvas .border-secondary { border-color: rgba(255,255,255,.2) !important; }
        .btn-close-white { filter: brightness(10); }

        /* ---------- Footer ---------- */
        footer { border-color: var(--pk-200) !important; }

        /* ---------- Page Titles (icon color) ---------- */
        h4 .bi, h5 .bi { color: var(--pk-500); }

        /* ---------- Status Badges ---------- */
        .badge-status-draft    { background-color: #9ca3af; }
        .badge-status-pending  { background-color: #f59e0b; }
        .badge-status-approved { background-color: #10b981; }
        .badge-status-rejected { background-color: #ef4444; }
    </style>
</head>
<body>
