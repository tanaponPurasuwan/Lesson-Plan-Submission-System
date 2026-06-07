<?php
/**
 * admin/schools.php — จัดการโรงเรียน
 * CRUD: เพิ่ม / แก้ไข / เปิด-ปิดสถานะ
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$user = getCurrentUser();

// ============================================================
//  Handle POST Actions
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) { setFlash('danger', 'CSRF token ไม่ถูกต้อง'); redirect(BASE_URL . '/admin/schools.php'); }

    $action = $_POST['action'] ?? '';

    // ---------- ADD ----------
    if ($action === 'add') {
        $code = trim($_POST['school_code'] ?? '');
        $name = trim($_POST['school_name'] ?? '');
        $addr = trim($_POST['address']     ?? '');

        if ($code === '' || $name === '') {
            setFlash('danger', 'กรุณากรอกรหัสและชื่อโรงเรียน');
        } else {
            try {
                db_query(
                    'INSERT INTO schools (school_code, school_name, address) VALUES (?, ?, ?)',
                    [$code, $name, $addr]
                );
                setFlash('success', 'เพิ่มโรงเรียน "' . $name . '" สำเร็จ');
            } catch (\PDOException $e) {
                setFlash('danger', str_contains($e->getMessage(), 'Duplicate') ? 'รหัสโรงเรียนซ้ำ' : 'เกิดข้อผิดพลาด');
            }
        }

    // ---------- EDIT ----------
    } elseif ($action === 'edit') {
        $id   = (int)($_POST['school_id']   ?? 0);
        $code = trim($_POST['school_code']  ?? '');
        $name = trim($_POST['school_name']  ?? '');
        $addr = trim($_POST['address']      ?? '');

        if ($id < 1 || $code === '' || $name === '') {
            setFlash('danger', 'ข้อมูลไม่ถูกต้อง');
        } else {
            try {
                db_query(
                    'UPDATE schools SET school_code=?, school_name=?, address=? WHERE school_id=?',
                    [$code, $name, $addr, $id]
                );
                setFlash('success', 'แก้ไขข้อมูลโรงเรียนสำเร็จ');
            } catch (\PDOException $e) {
                setFlash('danger', str_contains($e->getMessage(), 'Duplicate') ? 'รหัสโรงเรียนซ้ำ' : 'เกิดข้อผิดพลาด');
            }
        }

    // ---------- TOGGLE STATUS ----------
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['school_id'] ?? 0);
        if ($id > 0) {
            db_query(
                'UPDATE schools SET status = IF(status="active","inactive","active") WHERE school_id=?',
                [$id]
            );
            setFlash('success', 'เปลี่ยนสถานะโรงเรียนสำเร็จ');
        }

    // ---------- DELETE ----------
    } elseif ($action === 'delete') {
        $id = (int)($_POST['school_id'] ?? 0);
        if ($id > 0) {
            // ตรวจว่ามี user หรือ subject ผูกอยู่ไหม
            $hasUsers = db_fetch_one('SELECT COUNT(*) AS cnt FROM users    WHERE school_id=?', [$id]);
            $hasSubs  = db_fetch_one('SELECT COUNT(*) AS cnt FROM subjects WHERE school_id=?', [$id]);
            if (($hasUsers['cnt'] ?? 0) > 0 || ($hasSubs['cnt'] ?? 0) > 0) {
                setFlash('warning', 'ไม่สามารถลบได้ เพราะมีผู้ใช้หรือวิชาที่ผูกกับโรงเรียนนี้อยู่');
            } else {
                db_query('DELETE FROM schools WHERE school_id=?', [$id]);
                setFlash('success', 'ลบโรงเรียนสำเร็จ');
            }
        }
    }

    redirect(BASE_URL . '/admin/schools.php');
}

// ============================================================
//  Fetch Data
// ============================================================
$search  = trim($_GET['q'] ?? '');
$schools = db_fetch_all(
    'SELECT s.*, COUNT(u.user_id) AS user_count
       FROM schools s
       LEFT JOIN users u ON u.school_id = s.school_id AND u.status = "active"
      WHERE s.school_name LIKE ? OR s.school_code LIKE ?
      GROUP BY s.school_id
      ORDER BY s.school_id',
    ["%{$search}%", "%{$search}%"]
);

$pageTitle = 'จัดการโรงเรียน';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-building me-2 text-primary"></i>จัดการโรงเรียน</h4>
        <small class="text-muted">ทั้งหมด <?= count($schools) ?> โรงเรียน</small>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
        <i class="bi bi-plus-circle me-2"></i>เพิ่มโรงเรียน
    </button>
</div>

<!-- Search -->
<form class="row g-2 mb-3">
    <div class="col-12 col-md-4">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" name="q" class="form-control" placeholder="ค้นหาชื่อ / รหัสโรงเรียน"
                   value="<?= h($search) ?>">
        </div>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary" type="submit">ค้นหา</button>
        <?php if ($search): ?><a href="?" class="btn btn-outline-secondary">ล้าง</a><?php endif; ?>
    </div>
</form>

<!-- Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:60px">#</th>
                    <th>รหัส</th>
                    <th>ชื่อโรงเรียน</th>
                    <th>ที่อยู่</th>
                    <th class="text-center">ผู้ใช้งาน</th>
                    <th class="text-center">สถานะ</th>
                    <th class="text-center">จัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($schools)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr>
            <?php else: ?>
            <?php foreach ($schools as $i => $s): ?>
                <tr>
                    <td class="text-muted"><?= $i + 1 ?></td>
                    <td><code><?= h($s['school_code']) ?></code></td>
                    <td class="fw-semibold"><?= h($s['school_name']) ?></td>
                    <td class="text-muted small"><?= h($s['address'] ?: '—') ?></td>
                    <td class="text-center">
                        <span class="badge bg-primary rounded-pill"><?= (int)$s['user_count'] ?></span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-<?= $s['status'] === 'active' ? 'success' : 'secondary' ?>">
                            <?= $s['status'] === 'active' ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm">
                            <!-- แก้ไข -->
                            <button class="btn btn-outline-primary"
                                    onclick="openEdit(<?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>)"
                                    title="แก้ไข">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <!-- เปิด/ปิด -->
                            <form method="POST" class="d-inline"
                                  onsubmit="return confirm('ยืนยันเปลี่ยนสถานะโรงเรียนนี้?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action"    value="toggle">
                                <input type="hidden" name="school_id" value="<?= (int)$s['school_id'] ?>">
                                <button type="submit"
                                        class="btn btn-outline-<?= $s['status'] === 'active' ? 'warning' : 'success' ?>"
                                        title="<?= $s['status'] === 'active' ? 'ปิดใช้งาน' : 'เปิดใช้งาน' ?>">
                                    <i class="bi bi-<?= $s['status'] === 'active' ? 'pause-circle' : 'play-circle' ?>"></i>
                                </button>
                            </form>
                            <!-- ลบ -->
                            <form method="POST" class="d-inline"
                                  onsubmit="return confirm('ยืนยันลบโรงเรียน \'<?= h(addslashes($s['school_name'])) ?>\' ?\nการกระทำนี้ไม่สามารถย้อนกลับได้')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action"    value="delete">
                                <input type="hidden" name="school_id" value="<?= (int)$s['school_id'] ?>">
                                <button type="submit" class="btn btn-outline-danger" title="ลบ">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$csrfField = csrfField();
$modals = <<<HTML

<!-- ========== MODAL ADD ========== -->
<div class="modal fade" id="modalAdd" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content needs-validation" novalidate>
            {$csrfField}
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2 text-primary"></i>เพิ่มโรงเรียน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">รหัสโรงเรียน <span class="text-danger">*</span></label>
                    <input type="text" name="school_code" class="form-control" placeholder="เช่น SCH002" required maxlength="20">
                    <div class="invalid-feedback">กรุณากรอกรหัสโรงเรียน</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">ชื่อโรงเรียน <span class="text-danger">*</span></label>
                    <input type="text" name="school_name" class="form-control" placeholder="ชื่อเต็มของโรงเรียน" required maxlength="255">
                    <div class="invalid-feedback">กรุณากรอกชื่อโรงเรียน</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">ที่อยู่</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="ที่อยู่โรงเรียน (ไม่บังคับ)"></textarea>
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
            {$csrfField}
            <input type="hidden" name="action"    value="edit">
            <input type="hidden" name="school_id" id="edit_school_id">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil me-2 text-warning"></i>แก้ไขโรงเรียน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">รหัสโรงเรียน <span class="text-danger">*</span></label>
                    <input type="text" name="school_code" id="edit_school_code" class="form-control" required maxlength="20">
                    <div class="invalid-feedback">กรุณากรอกรหัสโรงเรียน</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">ชื่อโรงเรียน <span class="text-danger">*</span></label>
                    <input type="text" name="school_name" id="edit_school_name" class="form-control" required maxlength="255">
                    <div class="invalid-feedback">กรุณากรอกชื่อโรงเรียน</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">ที่อยู่</label>
                    <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-warning"><i class="bi bi-save me-2"></i>บันทึกการแก้ไข</button>
            </div>
        </form>
    </div>
</div>
HTML;

$extraJs = <<<JS
<script>
// Bootstrap validation
document.querySelectorAll('.needs-validation').forEach(f => {
    f.addEventListener('submit', e => {
        if (!f.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
        f.classList.add('was-validated');
    });
});
// Populate Edit modal
function openEdit(s) {
    document.getElementById('edit_school_id').value   = s.school_id;
    document.getElementById('edit_school_code').value = s.school_code;
    document.getElementById('edit_school_name').value = s.school_name;
    document.getElementById('edit_address').value     = s.address || '';
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
