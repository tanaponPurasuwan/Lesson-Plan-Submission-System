<?php
/**
 * includes/navbar.php
 * Top navbar + Sidebar แสดงเมนูตาม role
 * --------------------------------------------------------
 * ต้อง include config/auth.php ก่อน
 */

declare(strict_types=1);

$user         = getCurrentUser();
$currentFile  = basename($_SERVER['PHP_SELF']);
$unreadCount  = 0;

// นับ notifications ที่ยังไม่ได้อ่าน
try {
    $row = db_fetch_one(
        'SELECT COUNT(*) AS cnt FROM notifications
          WHERE user_id = ? AND school_id = ? AND is_read = 0',
        [$user['user_id'], $user['school_id']]
    );
    $unreadCount = (int)($row['cnt'] ?? 0);
} catch (\PDOException) {
    // ไม่แสดง error ใน navbar
}

// ============================================================
//  เมนู Sidebar ตาม role
// ============================================================
$menus = [];

if ($user['role'] === 'admin') {
    $menus = [
        ['icon' => 'bi-speedometer2',  'label' => 'Dashboard',        'href' => BASE_URL . '/index.php'],
        ['icon' => 'bi-building',      'label' => 'จัดการโรงเรียน',   'href' => BASE_URL . '/admin/schools.php'],
        ['icon' => 'bi-people',        'label' => 'จัดการผู้ใช้',     'href' => BASE_URL . '/admin/users.php'],
        ['icon' => 'bi-book',          'label' => 'จัดการวิชา',       'href' => BASE_URL . '/admin/subjects.php'],
        ['icon' => 'bi-bar-chart',     'label' => 'รายงาน',           'href' => BASE_URL . '/admin/reports.php'],
    ];
} elseif ($user['role'] === 'director') {
    $menus = [
        ['icon' => 'bi-speedometer2',  'label' => 'Dashboard',        'href' => BASE_URL . '/index.php'],
        ['icon' => 'bi-file-text',     'label' => 'แผนรออนุมัติ',     'href' => BASE_URL . '/director/pending.php'],
        ['icon' => 'bi-check2-circle', 'label' => 'อนุมัติแล้ว',      'href' => BASE_URL . '/director/approved.php'],
        ['icon' => 'bi-bar-chart',     'label' => 'รายงาน',           'href' => BASE_URL . '/director/reports.php'],
    ];
} else {
    // teacher
    $menus = [
        ['icon' => 'bi-speedometer2',  'label' => 'Dashboard',        'href' => BASE_URL . '/index.php'],
        ['icon' => 'bi-plus-circle',   'label' => 'สร้างแผนการสอน',  'href' => BASE_URL . '/plans/create.php'],
        ['icon' => 'bi-list-ul',       'label' => 'แผนของฉัน',        'href' => BASE_URL . '/plans/list.php'],
        ['icon' => 'bi-journal-text',  'label' => 'บันทึกหลังสอน',   'href' => BASE_URL . '/logs/create.php'],
        ['icon' => 'bi-upload',        'label' => 'อัปโหลดไฟล์',     'href' => BASE_URL . '/assessments/upload.php'],
    ];
}
?>

<!-- ========== TOP NAVBAR ========== -->
<nav class="navbar navbar-main navbar-light sticky-top px-3">
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm d-lg-none"
                style="border-color:var(--pk-300);color:var(--pk-600);"
                type="button" data-bs-toggle="offcanvas"
                data-bs-target="#sidebarOffcanvas">
            <i class="bi bi-list"></i>
        </button>
        <a class="navbar-brand fw-bold mb-0 d-flex align-items-center gap-2"
           href="<?= BASE_URL ?>/index.php">
            <img src="<?= BASE_URL ?>/assets/images/ตราโรงเรียนวัดโคกเพลาะ.jpg"
                 alt="ตราโรงเรียนวัดโคกเพลาะ"
                 style="height:42px;width:42px;object-fit:contain;"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block';">
            <i class="bi bi-journal-bookmark-fill"
               style="color:var(--pk-500);display:none;"></i>
            <?= APP_NAME ?>
        </a>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Notification Bell -->
        <a href="<?= BASE_URL ?>/notifications.php"
           class="position-relative"
           style="color:var(--pk-500);"
           title="การแจ้งเตือน">
            <i class="bi bi-bell-fill fs-5"></i>
            <?php if ($unreadCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.65rem;">
                    <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                </span>
            <?php endif; ?>
        </a>

        <!-- User Dropdown -->
        <div class="dropdown">
            <button class="btn btn-sm dropdown-toggle fw-semibold"
                    style="background:var(--pk-100);border-color:var(--pk-300);color:var(--pk-700);"
                    type="button" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle me-1"></i>
                <?= h($user['full_name']) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="border-color:var(--pk-200);">
                <li><span class="dropdown-item-text small" style="color:var(--pk-600);">
                    <i class="bi bi-shield-check me-1"></i>
                    <?= h($user['role']) ?>
                </span></li>
                <li><hr class="dropdown-divider" style="border-color:var(--pk-200);"></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/profile.php">
                    <i class="bi bi-person me-2" style="color:var(--pk-500)"></i>โปรไฟล์
                </a></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php">
                    <i class="bi bi-box-arrow-right me-2"></i>ออกจากระบบ
                </a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- ========== LAYOUT WRAPPER ========== -->
<div class="container-fluid p-0">
    <div class="row g-0">

        <!-- ========== SIDEBAR (desktop) ========== -->
        <div class="col-lg-2 d-none d-lg-block sidebar px-2 py-3">
            <?php include_once __DIR__ . '/sidebar_links.php'; ?>
        </div>

        <!-- ========== OFFCANVAS (mobile) ========== -->
        <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="sidebarOffcanvas">
            <div class="offcanvas-header border-bottom border-secondary">
                <h6 class="offcanvas-title">
                    <i class="bi bi-journal-bookmark-fill text-primary me-2"></i>เมนู
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body px-2">
                <?php include_once __DIR__ . '/sidebar_links.php'; ?>
            </div>
        </div>

        <!-- ========== MAIN CONTENT ========== -->
        <div class="col-lg-10 main-content p-4">
            <?php renderFlash(); ?>
