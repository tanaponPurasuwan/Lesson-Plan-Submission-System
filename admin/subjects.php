<?php
/**
 * admin/subjects.php — จัดการรายวิชา
 * CRUD: เพิ่ม / แก้ไข / ลบ + มอบหมายครูสอน
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$user = getCurrentUser();

// ============================================================
//  Handle POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) { setFlash('danger', 'CSRF token ไม่ถูกต้อง'); redirect(BASE_URL . '/admin/subjects.php'); }

    $action = $_POST['action'] ?? '';

    // ---------- ADD ----------
    if ($action === 'add') {
        $schoolId = (int)($_POST['school_id']    ?? $user['school_id']);
        $code     = trim($_POST['subject_code']  ?? '');
        $name     = trim($_POST['subject_name']  ?? '');
        $grade    = trim($_POST['grade_level']   ?? '');
        $credits  = (float)($_POST['credits']    ?? 1.0);

        if ($code === '' || $name === '' || $grade === '') {
            setFlash('danger', 'กรุณากรอกข้อมูลให้ครบถ้วน');
        } else {
            try {
                db_query(
                    'INSERT INTO subjects (school_id, subject_code, subject_name, grade_level, credits)
                     VALUES (?, ?, ?, ?, ?)',
                    [$schoolId, $code, $name, $grade, $credits]
                );
                setFlash('success', 'เพิ่มวิชา "' . $name . '" สำเร็จ');
            } catch (\PDOException $e) {
                setFlash('danger', str_contains($e->getMessage(), 'Duplicate') ? 'รหัสวิชาซ้ำในโรงเรียนนี้' : 'เกิดข้อผิดพลาด');
            }
        }

    // ---------- EDIT ----------
    } elseif ($action === 'edit') {
        $sid     = (int)($_POST['subject_id']    ?? 0);
        $code    = trim($_POST['subject_code']   ?? '');
        $name    = trim($_POST['subject_name']   ?? '');
        $grade   = trim($_POST['grade_level']    ?? '');
        $credits = (float)($_POST['credits']     ?? 1.0);

        if ($sid < 1 || $code === '' || $name === '' || $grade === '') {
            setFlash('danger', 'ข้อมูลไม่ถูกต้อง');
        } else {
            try {
                db_query(
                    'UPDATE subjects SET subject_code=?, subject_name=?, grade_level=?, credits=?
                      WHERE subject_id=? AND school_id=?',
                    [$code, $name, $grade, $credits, $sid, $user['school_id']]
                );
                setFlash('success', 'แก้ไขวิชาสำเร็จ');
            } catch (\PDOException $e) {
                setFlash('danger', str_contains($e->getMessage(), 'Duplicate') ? 'รหัสวิชาซ้ำ' : 'เกิดข้อผิดพลาด');
            }
        }

    // ---------- DELETE ----------
    } elseif ($action === 'delete') {
        $sid = (int)($_POST['subject_id'] ?? 0);
        if ($sid > 0) {
            // ตรวจว่ามี lesson_plan อ้างอิงอยู่หรือไม่
            $inUse = db_fetch_one(
                'SELECT COUNT(*) AS cnt FROM lesson_plans WHERE subject_id=? AND school_id=?',
                [$sid, $user['school_id']]
            );
            if (($inUse['cnt'] ?? 0) > 0) {
                setFlash('warning', 'ไม่สามารถลบวิชานี้ได้ เพราะมีแผนการสอนที่ใช้งานอยู่');
            } else {
                db_query('DELETE FROM subjects WHERE subject_id=? AND school_id=?', [$sid, $user['school_id']]);
                setFlash('success', 'ลบวิชาสำเร็จ');
            }
        }

    // ---------- ASSIGN TEACHER ----------
    } elseif ($action === 'assign') {
        $sid        = (int)($_POST['subject_id']    ?? 0);
        $teacherId  = (int)($_POST['teacher_id']    ?? 0);
        $acadYear   = (int)($_POST['academic_year'] ?? $user['academic_year']);
        $semester   = (int)($_POST['semester']      ?? $user['semester']);

        if ($sid < 1 || $teacherId < 1) {
            setFlash('danger', 'กรุณาเลือกวิชาและครูให้ถูกต้อง');
        } else {
            try {
                db_query(
                    'INSERT INTO teacher_subjects (teacher_id, subject_id, school_id, academic_year, semester)
                     VALUES (?, ?, ?, ?, ?)',
                    [$teacherId, $sid, $user['school_id'], $acadYear, $semester]
                );
                setFlash('success', 'มอบหมายวิชาให้ครูสำเร็จ');
            } catch (\PDOException $e) {
                setFlash('warning', 'ครูท่านนี้ได้รับมอบหมายวิชานี้แล้วในปีการศึกษาเดียวกัน');
            }
        }

    // ---------- REMOVE ASSIGNMENT ----------
    } elseif ($action === 'remove_assign') {
        $tsId = (int)($_POST['ts_id'] ?? 0);
        if ($tsId > 0) {
            db_query('DELETE FROM teacher_subjects WHERE id=? AND school_id=?', [$tsId, $user['school_id']]);
            setFlash('success', 'ยกเลิกการมอบหมายวิชาสำเร็จ');
        }
    }

    redirect(BASE_URL . '/admin/subjects.php');
}

// ============================================================
//  Fetch Data
// ============================================================
$search   = trim($_GET['q']     ?? '');
$gradeFilter = trim($_GET['grade'] ?? '');

$params = ["%{$search}%", "%{$search}%", $user['school_id']];
$where  = ['(s.subject_code LIKE ? OR s.subject_name LIKE ?)', 's.school_id = ?'];
if ($gradeFilter !== '') { $where[] = 's.grade_level = ?'; $params[] = $gradeFilter; }

$subjects = db_fetch_all(
    'SELECT s.*, COUNT(DISTINCT lp.plan_id) AS plan_count
       FROM subjects s
       LEFT JOIN lesson_plans lp ON lp.subject_id = s.subject_id
      WHERE ' . implode(' AND ', $where) . '
      GROUP BY s.subject_id
      ORDER BY s.grade_level, s.subject_code',
    $params
);

// ดึงรายชื่อ grade levels สำหรับ filter
$grades = db_fetch_all(
    'SELECT DISTINCT grade_level FROM subjects WHERE school_id=? ORDER BY grade_level',
    [$user['school_id']]
);

// ครูทั้งหมดใน school (สำหรับ assign modal)
$teachers = db_fetch_all(
    'SELECT user_id, full_name FROM users WHERE school_id=? AND role="teacher" AND status="active" ORDER BY full_name',
    [$user['school_id']]
);

// การมอบหมายปัจจุบัน
$assignments = db_fetch_all(
    'SELECT ts.id AS ts_id, ts.subject_id, ts.academic_year, ts.semester,
            u.full_name AS teacher_name, s.subject_name
       FROM teacher_subjects ts
       JOIN users    u ON u.user_id    = ts.teacher_id
       JOIN subjects s ON s.subject_id = ts.subject_id
      WHERE ts.school_id = ?
        AND ts.academic_year = ? AND ts.semester = ?
      ORDER BY s.subject_name, u.full_name',
    [$user['school_id'], $user['academic_year'], $user['semester']]
);
// Group assignments by subject_id
$assignMap = [];
foreach ($assignments as $a) {
    $assignMap[$a['subject_id']][] = $a;
}

$pageTitle = 'จัดการรายวิชา';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-book me-2 text-primary"></i>จัดการรายวิชา</h4>
        <small class="text-muted">ทั้งหมด <?= count($subjects) ?> วิชา | ปีการศึกษา <?= h($user['academic_year']) ?> เทอม <?= h($user['semester']) ?></small>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalAssign">
            <i class="bi bi-person-plus me-2"></i>มอบหมายครู
        </button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
            <i class="bi bi-plus-circle me-2"></i>เพิ่มวิชา
        </button>
    </div>
</div>

<!-- Filter -->
<form class="row g-2 mb-3">
    <div class="col-12 col-md-4">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" name="q" class="form-control" placeholder="รหัสวิชา / ชื่อวิชา"
                   value="<?= h($search) ?>">
        </div>
    </div>
    <div class="col-12 col-md-3">
        <select name="grade" class="form-select">
            <option value="">— ทุกระดับชั้น —</option>
            <?php foreach ($grades as $g): ?>
            <option value="<?= h($g['grade_level']) ?>" <?= $gradeFilter === $g['grade_level'] ? 'selected' : '' ?>>
                <?= h($g['grade_level']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary" type="submit">ค้นหา</button>
        <a href="?" class="btn btn-outline-secondary">ล้าง</a>
    </div>
</form>

<!-- Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>รหัสวิชา</th>
                    <th>ชื่อวิชา</th>
                    <th class="text-center">ระดับชั้น</th>
                    <th class="text-center">หน่วยกิต</th>
                    <th>ครูผู้สอน (เทอมปัจจุบัน)</th>
                    <th class="text-center">แผนฯ</th>
                    <th class="text-center">จัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($subjects)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr>
            <?php else: ?>
            <?php foreach ($subjects as $i => $s): ?>
                <tr>
                    <td class="text-muted"><?= $i + 1 ?></td>
                    <td><code><?= h($s['subject_code']) ?></code></td>
                    <td class="fw-semibold"><?= h($s['subject_name']) ?></td>
                    <td class="text-center"><span class="badge bg-info text-dark"><?= h($s['grade_level']) ?></span></td>
                    <td class="text-center"><?= number_format((float)$s['credits'], 1) ?></td>
                    <td class="small">
                        <?php if (isset($assignMap[$s['subject_id']])): ?>
                            <?php foreach ($assignMap[$s['subject_id']] as $a): ?>
                                <span class="badge bg-light text-dark border me-1">
                                    <i class="bi bi-person me-1"></i><?= h($a['teacher_name']) ?>
                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('ยืนยันยกเลิกการมอบหมาย?')">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="remove_assign">
                                        <input type="hidden" name="ts_id" value="<?= (int)$a['ts_id'] ?>">
                                        <button type="submit" class="btn-close ms-1" style="font-size:.6rem;" title="ยกเลิก"></button>
                                    </form>
                                </span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-<?= $s['plan_count'] > 0 ? 'primary' : 'light text-dark border' ?> rounded-pill">
                            <?= (int)$s['plan_count'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary"
                                onclick="openEdit(<?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>)"
                                title="แก้ไข">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" class="d-inline"
                              onsubmit="return confirm('ยืนยันลบวิชา \'<?= h(addslashes($s['subject_name'])) ?>\'?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action"     value="delete">
                            <input type="hidden" name="subject_id" value="<?= (int)$s['subject_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="ลบ">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php ob_start(); ?>
<!-- ========== MODAL ADD ========== -->
<div class="modal fade" id="modalAdd" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action"    value="add">
            <input type="hidden" name="school_id" value="<?= $user['school_id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2 text-primary"></i>เพิ่มวิชา</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">รหัสวิชา <span class="text-danger">*</span></label>
                        <input type="text" name="subject_code" class="form-control" placeholder="เช่น T11101" required maxlength="20">
                        <div class="invalid-feedback">กรุณากรอกรหัสวิชา</div>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">ระดับชั้น <span class="text-danger">*</span></label>
                        <input type="text" name="grade_level" class="form-control" placeholder="เช่น ม.1, ป.4" required maxlength="20">
                        <div class="invalid-feedback">กรุณากรอกระดับชั้น</div>
                    </div>
                    <div class="col-8">
                        <label class="form-label fw-semibold">ชื่อวิชา <span class="text-danger">*</span></label>
                        <input type="text" name="subject_name" class="form-control" required maxlength="255">
                        <div class="invalid-feedback">กรุณากรอกชื่อวิชา</div>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold">หน่วยกิต <span class="text-danger">*</span></label>
                        <input type="number" name="credits" class="form-control" value="1.0" min="0.5" max="10" step="0.5" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>บันทึก</button>
            </div>
        </form>
    </div>
</div>

<!-- ========== MODAL EDIT ========== -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action"     value="edit">
            <input type="hidden" name="subject_id" id="edit_subject_id">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil me-2 text-warning"></i>แก้ไขวิชา</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">รหัสวิชา <span class="text-danger">*</span></label>
                        <input type="text" name="subject_code" id="edit_subject_code" class="form-control" required maxlength="20">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">ระดับชั้น <span class="text-danger">*</span></label>
                        <input type="text" name="grade_level" id="edit_grade_level" class="form-control" required maxlength="20">
                    </div>
                    <div class="col-8">
                        <label class="form-label fw-semibold">ชื่อวิชา <span class="text-danger">*</span></label>
                        <input type="text" name="subject_name" id="edit_subject_name" class="form-control" required maxlength="255">
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold">หน่วยกิต</label>
                        <input type="number" name="credits" id="edit_credits" class="form-control" min="0.5" max="10" step="0.5">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-warning"><i class="bi bi-save me-2"></i>บันทึกการแก้ไข</button>
            </div>
        </form>
    </div>
</div>

<!-- ========== MODAL ASSIGN TEACHER ========== -->
<div class="modal fade" id="modalAssign" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="assign">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2 text-success"></i>มอบหมายครูสอนวิชา</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">วิชา <span class="text-danger">*</span></label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">— เลือกวิชา —</option>
                            <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['subject_id'] ?>">
                                <?= h($s['subject_code']) ?> — <?= h($s['subject_name']) ?> (<?= h($s['grade_level']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">กรุณาเลือกวิชา</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">ครูผู้สอน <span class="text-danger">*</span></label>
                        <select name="teacher_id" class="form-select" required>
                            <option value="">— เลือกครู —</option>
                            <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['user_id'] ?>"><?= h($t['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">กรุณาเลือกครู</div>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">ปีการศึกษา</label>
                        <input type="number" name="academic_year" class="form-control"
                               value="<?= h($user['academic_year']) ?>" required min="2560" max="2600">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">ภาคเรียน</label>
                        <select name="semester" class="form-select" required>
                            <option value="1" <?= $user['semester'] == 1 ? 'selected' : '' ?>>ภาคเรียนที่ 1</option>
                            <option value="2" <?= $user['semester'] == 2 ? 'selected' : '' ?>>ภาคเรียนที่ 2</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-2"></i>มอบหมาย</button>
            </div>
        </form>
    </div>
</div>

<?php $modals = ob_get_clean();
$extraJs = <<<JS
<script>
document.querySelectorAll('.needs-validation').forEach(f => {
    f.addEventListener('submit', e => {
        if (!f.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
        f.classList.add('was-validated');
    });
});
function openEdit(s) {
    document.getElementById('edit_subject_id').value   = s.subject_id;
    document.getElementById('edit_subject_code').value = s.subject_code;
    document.getElementById('edit_subject_name').value = s.subject_name;
    document.getElementById('edit_grade_level').value  = s.grade_level;
    document.getElementById('edit_credits').value      = s.credits;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
