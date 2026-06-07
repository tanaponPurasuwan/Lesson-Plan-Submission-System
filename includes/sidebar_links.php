<?php
/**
 * includes/sidebar_links.php
 * Reusable sidebar nav links (ใช้ใน navbar.php ทั้ง desktop + mobile)
 * ต้องการตัวแปร $menus และ $currentFile จาก navbar.php
 */
declare(strict_types=1);
?>
<ul class="nav flex-column gap-1 mt-1">
    <?php foreach ($menus as $menu):
        $isActive = ($currentFile === basename($menu['href'])) ? 'active' : '';
    ?>
    <li class="nav-item">
        <a class="nav-link <?= $isActive ?> px-3 py-2"
           href="<?= h($menu['href']) ?>">
            <i class="bi <?= h($menu['icon']) ?> me-2"></i>
            <?= h($menu['label']) ?>
        </a>
    </li>
    <?php endforeach; ?>
</ul>

<!-- Academic Year / Semester indicator -->
<div class="mt-auto pt-4 px-3 text-muted small border-top border-secondary mt-4">
    <i class="bi bi-calendar3 me-1"></i>
    ปีการศึกษา <?= h($_SESSION['academic_year'] ?? '-') ?> / <?= h($_SESSION['semester'] ?? '-') ?>
</div>
