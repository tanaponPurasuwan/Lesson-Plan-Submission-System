<?php
/**
 * index.php — Dashboard หลัก
 * แสดง summary card ตาม role
 * --------------------------------------------------------
 * teacher  : จำนวนแผน / รออนุมัติ / อนุมัติแล้ว
 * director : รออนุมัติ / อนุมัติวันนี้ / ทั้งหมด
 * admin    : จำนวนโรงเรียน / user / วิชา / แผนทั้งหมด
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

requireLogin();  // ทุก role เข้าได้

$user      = getCurrentUser();
$pageTitle = 'Dashboard';

// ============================================================
//  Query Stats ตาม role
// ============================================================
$stats = [];

if ($user['role'] === 'teacher') {

    $rows = db_fetch_all(
        'SELECT status, COUNT(*) AS cnt
           FROM lesson_plans
          WHERE teacher_id = ? AND school_id = ?
            AND academic_year = ? AND semester = ?
          GROUP BY status',
        [$user['user_id'], $user['school_id'],
         $user['academic_year'], $user['semester']]
    );
    $byStatus = array_column($rows, 'cnt', 'status');
    $stats = [
        ['icon' => 'bi-file-earmark-text', 'color' => 'primary',
         'label' => 'แผนทั้งหมด',
         'value' => array_sum($byStatus)],
        ['icon' => 'bi-hourglass-split',   'color' => 'warning',
         'label' => 'รออนุมัติ',
         'value' => $byStatus['pending']  ?? 0],
        ['icon' => 'bi-check-circle',      'color' => 'success',
         'label' => 'อนุมัติแล้ว',
         'value' => $byStatus['approved'] ?? 0],
        ['icon' => 'bi-x-circle',          'color' => 'danger',
         'label' => 'ถูกส่งคืน',
         'value' => $byStatus['rejected'] ?? 0],
    ];

} elseif ($user['role'] === 'director') {

    $total   = db_fetch_one('SELECT COUNT(*) AS cnt FROM lesson_plans WHERE school_id = ?', [$user['school_id']]);
    $pending = db_fetch_one('SELECT COUNT(*) AS cnt FROM lesson_plans WHERE school_id = ? AND status = ?', [$user['school_id'], 'pending']);
    $today   = db_fetch_one('SELECT COUNT(*) AS cnt FROM lesson_plans WHERE school_id = ? AND DATE(reviewed_at) = CURDATE()', [$user['school_id']]);
    $stats = [
        ['icon' => 'bi-file-earmark-text', 'color' => 'primary',  'label' => 'แผนทั้งหมด',       'value' => $total['cnt']   ?? 0],
        ['icon' => 'bi-hourglass-split',   'color' => 'warning',  'label' => 'รออนุมัติ',          'value' => $pending['cnt'] ?? 0],
        ['icon' => 'bi-calendar-check',    'color' => 'success',  'label' => 'อนุมัติวันนี้',      'value' => $today['cnt']   ?? 0],
    ];

} else {
    // admin
    $schools  = db_fetch_one('SELECT COUNT(*) AS cnt FROM schools  WHERE status = ?', ['active']);
    $users    = db_fetch_one('SELECT COUNT(*) AS cnt FROM users    WHERE school_id = ? AND status = ?', [$user['school_id'], 'active']);
    $subjects = db_fetch_one('SELECT COUNT(*) AS cnt FROM subjects WHERE school_id = ?', [$user['school_id']]);
    $plans    = db_fetch_one('SELECT COUNT(*) AS cnt FROM lesson_plans WHERE school_id = ?', [$user['school_id']]);
    $stats = [
        ['icon' => 'bi-building',          'color' => 'info',     'label' => 'โรงเรียน',   'value' => $schools['cnt']  ?? 0],
        ['icon' => 'bi-people',            'color' => 'primary',  'label' => 'ผู้ใช้งาน',  'value' => $users['cnt']    ?? 0],
        ['icon' => 'bi-book',              'color' => 'success',  'label' => 'รายวิชา',    'value' => $subjects['cnt'] ?? 0],
        ['icon' => 'bi-file-earmark-text', 'color' => 'warning',  'label' => 'แผนการสอน', 'value' => $plans['cnt']    ?? 0],
    ];
}

// ============================================================
//  Recent Plans (แสดงสำหรับทุก role)
// ============================================================
$recentPlans = [];
if ($user['role'] === 'teacher') {
    $recentPlans = db_fetch_all(
        'SELECT lp.plan_id, lp.unit_number, lp.unit_name, lp.status,
                lp.created_at, s.subject_name
           FROM lesson_plans lp
           JOIN subjects     s  ON s.subject_id = lp.subject_id
          WHERE lp.teacher_id = ? AND lp.school_id = ?
          ORDER BY lp.created_at DESC
          LIMIT 5',
        [$user['user_id'], $user['school_id']]
    );
} elseif ($user['role'] === 'director') {
    $recentPlans = db_fetch_all(
        'SELECT lp.plan_id, lp.unit_number, lp.unit_name, lp.status,
                lp.submitted_at AS created_at,
                s.subject_name, u.full_name AS teacher_name
           FROM lesson_plans lp
           JOIN subjects     s  ON s.subject_id  = lp.subject_id
           JOIN users        u  ON u.user_id      = lp.teacher_id
          WHERE lp.school_id = ? AND lp.status = ?
          ORDER BY lp.submitted_at ASC
          LIMIT 5',
        [$user['school_id'], 'pending']
    );
}

// Badge color map
$statusBadge = [
    'draft'    => 'secondary',
    'pending'  => 'warning text-dark',
    'approved' => 'success',
    'rejected' => 'danger',
];
$statusLabel = [
    'draft'    => 'ร่าง',
    'pending'  => 'รออนุมัติ',
    'approved' => 'อนุมัติแล้ว',
    'rejected' => 'ส่งคืน',
];

// ============================================================
//  Render
// ============================================================
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">
            <i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard
        </h4>
        <small class="text-muted">
            ยินดีต้อนรับ, <?= h($user['full_name']) ?> &nbsp;|&nbsp;
            ปีการศึกษา <?= h($user['academic_year']) ?> เทอม <?= h($user['semester']) ?>
        </small>
    </div>
</div>

<!-- ========== Stats Cards ========== -->
<div class="row g-3 mb-4">
    <?php foreach ($stats as $s): ?>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-<?= h($s['color']) ?> bg-opacity-10 text-<?= h($s['color']) ?>">
                    <i class="bi <?= h($s['icon']) ?> fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small"><?= h($s['label']) ?></div>
                    <div class="fs-3 fw-bold"><?= (int)$s['value'] ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ========== Recent Plans Table ========== -->
<?php if (!empty($recentPlans)): ?>
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">
            <i class="bi bi-clock-history me-2 text-primary"></i>
            <?= $user['role'] === 'director' ? 'แผนรออนุมัติ' : 'แผนการสอนล่าสุด' ?>
        </h6>
        <a href="<?= BASE_URL ?>/plans/list.php" class="btn btn-sm btn-outline-primary">
            ดูทั้งหมด <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <?php if ($user['role'] === 'director'): ?>
                        <th>ครูผู้สอน</th>
                    <?php endif; ?>
                    <th>วิชา</th>
                    <th>หน่วยที่</th>
                    <th>ชื่อหน่วย</th>
                    <th>สถานะ</th>
                    <th>วันที่</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentPlans as $i => $p): ?>
                <tr>
                    <td class="text-muted small"><?= $i + 1 ?></td>
                    <?php if ($user['role'] === 'director'): ?>
                        <td><?= h($p['teacher_name']) ?></td>
                    <?php endif; ?>
                    <td><span class="badge bg-light text-dark border"><?= h($p['subject_name']) ?></span></td>
                    <td class="text-center"><?= (int)$p['unit_number'] ?></td>
                    <td><?= h($p['unit_name']) ?></td>
                    <td>
                        <span class="badge bg-<?= h($statusBadge[$p['status']] ?? 'secondary') ?>">
                            <?= h($statusLabel[$p['status']] ?? $p['status']) ?>
                        </span>
                    </td>
                    <td class="text-muted small">
                        <?= h(date('d/m/Y', strtotime($p['created_at']))) ?>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/plans/view.php?id=<?= (int)$p['plan_id'] ?>"
                           class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<!-- Empty State -->
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-inbox text-muted" style="font-size:3rem;"></i>
        <p class="mt-3 text-muted">ยังไม่มีแผนการสอน</p>
        <?php if ($user['role'] === 'teacher'): ?>
        <a href="<?= BASE_URL ?>/plans/create.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>สร้างแผนแรก
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
