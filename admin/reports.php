<?php
/**
 * admin/reports.php — รายงานภาพรวมระบบ
 * - Summary KPI cards
 * - แผนฯ แยกตามสถานะ
 * - แผนฯ แยกตามครู
 * - แผนฯ แยกตามวิชา
 * - ตารางแผนฯ ทั้งหมด (Export-ready)
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole(['admin', 'director']);

$user = getCurrentUser();

// ============================================================
//  Filter Params
// ============================================================
$filterYear     = (int)($_GET['year']     ?? $user['academic_year']);
$filterSemester = (int)($_GET['semester'] ?? $user['semester']);
$filterStatus   = $_GET['status']         ?? '';
$filterTeacher  = (int)($_GET['teacher']  ?? 0);

// ============================================================
//  KPI Summary
// ============================================================
$kpiParams = [$user['school_id'], $filterYear, $filterSemester];
$kpis = db_fetch_one(
    'SELECT
        COUNT(*) AS total,
        SUM(status="draft")    AS draft,
        SUM(status="pending")  AS pending,
        SUM(status="approved") AS approved,
        SUM(status="rejected") AS rejected
     FROM lesson_plans
     WHERE school_id=? AND academic_year=? AND semester=?',
    $kpiParams
);

// ครูที่ส่งแผนแล้ว
$activeTeachers = db_fetch_one(
    'SELECT COUNT(DISTINCT teacher_id) AS cnt FROM lesson_plans
      WHERE school_id=? AND academic_year=? AND semester=?',
    $kpiParams
);
// บันทึกหลังสอนทั้งหมด
$totalLogs = db_fetch_one(
    'SELECT COUNT(*) AS cnt FROM post_teaching_logs WHERE school_id=?',
    [$user['school_id']]
);

// ============================================================
//  แผนฯ แยกตามครู
// ============================================================
$byTeacher = db_fetch_all(
    'SELECT u.full_name, u.user_id,
        COUNT(*) AS total,
        SUM(lp.status="draft")    AS draft,
        SUM(lp.status="pending")  AS pending,
        SUM(lp.status="approved") AS approved,
        SUM(lp.status="rejected") AS rejected
     FROM lesson_plans lp
     JOIN users u ON u.user_id = lp.teacher_id
     WHERE lp.school_id=? AND lp.academic_year=? AND lp.semester=?
     GROUP BY lp.teacher_id
     ORDER BY total DESC',
    $kpiParams
);

// ============================================================
//  แผนฯ แยกตามวิชา
// ============================================================
$bySubject = db_fetch_all(
    'SELECT s.subject_name, s.subject_code, s.grade_level,
        COUNT(*) AS total,
        SUM(lp.status="approved") AS approved,
        SUM(lp.status="pending")  AS pending
     FROM lesson_plans lp
     JOIN subjects s ON s.subject_id = lp.subject_id
     WHERE lp.school_id=? AND lp.academic_year=? AND lp.semester=?
     GROUP BY lp.subject_id
     ORDER BY total DESC',
    $kpiParams
);

// ============================================================
//  ตารางแผนฯ ทั้งหมด (Filterable)
// ============================================================
$listParams = [$user['school_id'], $filterYear, $filterSemester];
$listWhere  = ['lp.school_id=?', 'lp.academic_year=?', 'lp.semester=?'];
if ($filterStatus !== '')   { $listWhere[] = 'lp.status=?';      $listParams[] = $filterStatus; }
if ($filterTeacher > 0)     { $listWhere[] = 'lp.teacher_id=?';  $listParams[] = $filterTeacher; }

$plans = db_fetch_all(
    'SELECT lp.plan_id, lp.unit_number, lp.unit_name, lp.status,
            lp.submitted_at, lp.reviewed_at,
            u.full_name AS teacher_name,
            s.subject_name, s.subject_code, s.grade_level,
            rv.full_name AS reviewer_name
       FROM lesson_plans lp
       JOIN users    u  ON u.user_id    = lp.teacher_id
       JOIN subjects s  ON s.subject_id = lp.subject_id
       LEFT JOIN users rv ON rv.user_id = lp.reviewed_by
      WHERE ' . implode(' AND ', $listWhere) . '
      ORDER BY lp.submitted_at DESC, lp.created_at DESC',
    $listParams
);

// ครูทั้งหมดใน school (สำหรับ filter dropdown)
$teachers = db_fetch_all(
    'SELECT user_id, full_name FROM users
      WHERE school_id=? AND role="teacher" AND status="active" ORDER BY full_name',
    [$user['school_id']]
);

// ปีการศึกษาที่มีข้อมูล
$years = db_fetch_all(
    'SELECT DISTINCT academic_year FROM lesson_plans WHERE school_id=? ORDER BY academic_year DESC',
    [$user['school_id']]
);

$statusBadge = ['draft'=>'secondary','pending'=>'warning text-dark','approved'=>'success','rejected'=>'danger'];
$statusLabel = ['draft'=>'ร่าง','pending'=>'รออนุมัติ','approved'=>'อนุมัติแล้ว','rejected'=>'ส่งคืน'];

$pageTitle = 'รายงาน';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-bar-chart me-2 text-primary"></i>รายงานภาพรวม</h4>
        <small class="text-muted">ปีการศึกษา <?= h($filterYear) ?> ภาคเรียนที่ <?= h($filterSemester) ?></small>
    </div>
    <button class="btn btn-outline-success" onclick="window.print()">
        <i class="bi bi-printer me-2"></i>พิมพ์รายงาน
    </button>
</div>

<!-- ========== Year/Semester Filter ========== -->
<form class="row g-2 mb-4 align-items-end">
    <div class="col-auto">
        <label class="form-label fw-semibold small">ปีการศึกษา</label>
        <select name="year" class="form-select form-select-sm">
            <?php foreach ($years as $y): ?>
            <option value="<?= $y['academic_year'] ?>" <?= $filterYear == $y['academic_year'] ? 'selected' : '' ?>>
                <?= h($y['academic_year']) ?>
            </option>
            <?php endforeach; ?>
            <option value="<?= $user['academic_year'] ?>" <?= empty($years) ? 'selected' : '' ?>>
                <?= h($user['academic_year']) ?>
            </option>
        </select>
    </div>
    <div class="col-auto">
        <label class="form-label fw-semibold small">ภาคเรียน</label>
        <select name="semester" class="form-select form-select-sm">
            <option value="1" <?= $filterSemester == 1 ? 'selected' : '' ?>>ภาคเรียนที่ 1</option>
            <option value="2" <?= $filterSemester == 2 ? 'selected' : '' ?>>ภาคเรียนที่ 2</option>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-sm btn-primary" type="submit">
            <i class="bi bi-funnel me-1"></i>กรอง
        </button>
    </div>
</form>

<!-- ========== KPI Cards ========== -->
<div class="row g-3 mb-4">
    <?php
    $kpiCards = [
        ['label'=>'แผนทั้งหมด',   'value'=>$kpis['total']    ?? 0, 'icon'=>'bi-file-earmark-text', 'color'=>'primary'],
        ['label'=>'รออนุมัติ',     'value'=>$kpis['pending']  ?? 0, 'icon'=>'bi-hourglass-split',   'color'=>'warning'],
        ['label'=>'อนุมัติแล้ว',  'value'=>$kpis['approved'] ?? 0, 'icon'=>'bi-check-circle',       'color'=>'success'],
        ['label'=>'ส่งคืน',        'value'=>$kpis['rejected'] ?? 0, 'icon'=>'bi-x-circle',           'color'=>'danger'],
        ['label'=>'ร่าง',          'value'=>$kpis['draft']    ?? 0, 'icon'=>'bi-pencil-square',      'color'=>'secondary'],
        ['label'=>'ครูที่ส่งแผน', 'value'=>$activeTeachers['cnt'] ?? 0, 'icon'=>'bi-people',        'color'=>'info'],
        ['label'=>'บันทึกหลังสอน','value'=>$totalLogs['cnt']  ?? 0, 'icon'=>'bi-journal-check',     'color'=>'dark'],
    ];
    foreach ($kpiCards as $k):
    ?>
    <div class="col-6 col-sm-4 col-lg-3 col-xl-auto flex-xl-fill">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-3 p-2 bg-<?= $k['color'] ?> bg-opacity-10 text-<?= $k['color'] ?>">
                    <i class="bi <?= $k['icon'] ?> fs-4"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size:.75rem"><?= $k['label'] ?></div>
                    <div class="fs-4 fw-bold lh-1"><?= (int)$k['value'] ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ========== Charts Row ========== -->
<div class="row g-3 mb-4">

    <!-- Donut: สัดส่วนสถานะ -->
    <div class="col-12 col-md-5">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold small">
                <i class="bi bi-pie-chart me-2 text-primary"></i>สัดส่วนสถานะแผนการสอน
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <?php $total = max((int)($kpis['total'] ?? 0), 1); ?>
                <div style="width:200px; position:relative;">
                    <canvas id="donutChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Bar: แผนรายครู -->
    <div class="col-12 col-md-7">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold small">
                <i class="bi bi-bar-chart me-2 text-success"></i>แผนการสอนรายครู
            </div>
            <div class="card-body">
                <canvas id="barTeacher" height="150"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- ========== By Teacher Table ========== -->
<?php if (!empty($byTeacher)): ?>
<div class="card mb-4">
    <div class="card-header bg-white fw-bold small">
        <i class="bi bi-table me-2 text-primary"></i>สรุปรายครู
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ชื่อครู</th>
                    <th class="text-center">ทั้งหมด</th>
                    <th class="text-center">ร่าง</th>
                    <th class="text-center">รออนุมัติ</th>
                    <th class="text-center">อนุมัติ</th>
                    <th class="text-center">ส่งคืน</th>
                    <th>Progress</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($byTeacher as $t): ?>
            <?php $pct = $t['total'] > 0 ? round((int)$t['approved'] / (int)$t['total'] * 100) : 0; ?>
            <tr>
                <td class="fw-semibold"><?= h($t['full_name']) ?></td>
                <td class="text-center fw-bold"><?= (int)$t['total'] ?></td>
                <td class="text-center text-muted"><?= (int)$t['draft'] ?></td>
                <td class="text-center"><span class="badge bg-warning text-dark"><?= (int)$t['pending'] ?></span></td>
                <td class="text-center"><span class="badge bg-success"><?= (int)$t['approved'] ?></span></td>
                <td class="text-center"><span class="badge bg-danger"><?= (int)$t['rejected'] ?></span></td>
                <td style="min-width:120px">
                    <div class="progress" style="height:8px;" title="<?= $pct ?>% อนุมัติแล้ว">
                        <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
                    </div>
                    <small class="text-muted"><?= $pct ?>%</small>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- ========== By Subject Table ========== -->
<?php if (!empty($bySubject)): ?>
<div class="card mb-4">
    <div class="card-header bg-white fw-bold small">
        <i class="bi bi-book me-2 text-info"></i>สรุปรายวิชา
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>รหัสวิชา</th>
                    <th>ชื่อวิชา</th>
                    <th class="text-center">ระดับชั้น</th>
                    <th class="text-center">ทั้งหมด</th>
                    <th class="text-center">อนุมัติ</th>
                    <th class="text-center">รออนุมัติ</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($bySubject as $s): ?>
            <tr>
                <td><code><?= h($s['subject_code']) ?></code></td>
                <td><?= h($s['subject_name']) ?></td>
                <td class="text-center"><span class="badge bg-info text-dark"><?= h($s['grade_level']) ?></span></td>
                <td class="text-center fw-bold"><?= (int)$s['total'] ?></td>
                <td class="text-center"><span class="badge bg-success"><?= (int)$s['approved'] ?></span></td>
                <td class="text-center"><span class="badge bg-warning text-dark"><?= (int)$s['pending'] ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- ========== All Plans Table (Filterable) ========== -->
<div class="card">
    <div class="card-header bg-white">
        <div class="row g-2 align-items-center">
            <div class="col">
                <span class="fw-bold small">
                    <i class="bi bi-list-ul me-2 text-primary"></i>รายการแผนการสอนทั้งหมด
                    <span class="badge bg-primary ms-1"><?= count($plans) ?></span>
                </span>
            </div>
            <!-- Sub-filters -->
            <div class="col-auto">
                <form class="d-flex gap-2" method="GET">
                    <input type="hidden" name="year"     value="<?= h($filterYear) ?>">
                    <input type="hidden" name="semester" value="<?= h($filterSemester) ?>">
                    <select name="status" class="form-select form-select-sm" style="width:140px">
                        <option value="">— ทุกสถานะ —</option>
                        <?php foreach ($statusLabel as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $filterStatus === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="teacher" class="form-select form-select-sm" style="width:180px">
                        <option value="">— ทุกครู —</option>
                        <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['user_id'] ?>" <?= $filterTeacher == $t['user_id'] ? 'selected' : '' ?>>
                            <?= h($t['full_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-outline-secondary" type="submit">
                        <i class="bi bi-funnel"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0" id="plansTable">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>ครู</th>
                    <th>วิชา</th>
                    <th class="text-center">ชั้น</th>
                    <th class="text-center">หน่วยที่</th>
                    <th>ชื่อหน่วย</th>
                    <th class="text-center">สถานะ</th>
                    <th>ส่งวันที่</th>
                    <th>ผู้ตรวจ</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($plans)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr>
            <?php else: ?>
            <?php foreach ($plans as $i => $p): ?>
                <tr>
                    <td class="text-muted small"><?= $i + 1 ?></td>
                    <td class="small"><?= h($p['teacher_name']) ?></td>
                    <td class="small">
                        <span title="<?= h($p['subject_name']) ?>">
                            <?= h($p['subject_code']) ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-light text-dark border small"><?= h($p['grade_level']) ?></span>
                    </td>
                    <td class="text-center"><?= (int)$p['unit_number'] ?></td>
                    <td class="small"><?= h(mb_strimwidth($p['unit_name'], 0, 40, '…')) ?></td>
                    <td class="text-center">
                        <span class="badge bg-<?= $statusBadge[$p['status']] ?? 'secondary' ?>">
                            <?= $statusLabel[$p['status']] ?? $p['status'] ?>
                        </span>
                    </td>
                    <td class="small text-muted">
                        <?= $p['submitted_at'] ? h(date('d/m/Y', strtotime($p['submitted_at']))) : '—' ?>
                    </td>
                    <td class="small text-muted"><?= h($p['reviewer_name'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Prepare chart data
$chartLabels   = json_encode(['ร่าง','รออนุมัติ','อนุมัติ','ส่งคืน']);
$chartData     = json_encode([(int)($kpis['draft']??0),(int)($kpis['pending']??0),(int)($kpis['approved']??0),(int)($kpis['rejected']??0)]);
$chartColors   = json_encode(['#6c757d','#fd7e14','#198754','#dc3545']);

$teacherNames  = json_encode(array_column($byTeacher, 'full_name'));
$teacherTotals = json_encode(array_map('intval', array_column($byTeacher, 'total')));
$teacherApproved = json_encode(array_map('intval', array_column($byTeacher, 'approved')));

$extraJs = <<<JS
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
// Donut chart
new Chart(document.getElementById('donutChart'), {
    type: 'doughnut',
    data: {
        labels: {$chartLabels},
        datasets: [{ data: {$chartData}, backgroundColor: {$chartColors}, borderWidth: 2 }]
    },
    options: {
        plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } },
        cutout: '65%'
    }
});

// Bar chart
new Chart(document.getElementById('barTeacher'), {
    type: 'bar',
    data: {
        labels: {$teacherNames},
        datasets: [
            { label: 'ทั้งหมด',    data: {$teacherTotals},   backgroundColor: '#0d6efd44', borderColor: '#0d6efd', borderWidth: 1 },
            { label: 'อนุมัติแล้ว', data: {$teacherApproved}, backgroundColor: '#19875488', borderColor: '#198754', borderWidth: 1 }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top', labels: { font: { size: 11 } } } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
