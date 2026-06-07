<?php
/**
 * admin/users.php — จัดการผู้ใช้งาน
 * CRUD: เพิ่ม / แก้ไข / reset password / toggle status
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

$user    = getCurrentUser();
$schools = db_fetch_all('SELECT school_id, school_name FROM schools WHERE status="active" ORDER BY school_name');

// ============================================================
//  Handle POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) { setFlash('danger', 'CSRF token ไม่ถูกต้อง'); redirect(BASE_URL . '/admin/users.php'); }

    $action = $_POST['action'] ?? '';

    // ---------- ADD ----------
    if ($action === 'add') {
        $schoolId = (int)($_POST['school_id'] ?? 0);
        $username = trim($_POST['username']   ?? '');
        $fullName = trim($_POST['full_name']  ?? '');
        $email    = trim($_POST['email']      ?? '');
        $role     = $_POST['role']            ?? '';
        $password = $_POST['password']        ?? '';

        $validRoles = ['admin', 'director', 'teacher'];
        if ($schoolId < 1 || $username === '' || $fullName === '' || $password === '' || !in_array($role, $validRoles)) {
            setFlash('danger', 'กรุณากรอกข้อมูลให้ครบถ้วน');
        } elseif (strlen($password) < 8) {
            setFlash('danger', 'Password ต้องมีอย่างน้อย 8 ตัวอักษร');
        } else {
            try {
                db_query(
                    'INSERT INTO users (school_id, username, password_hash, full_name, email, role)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [$schoolId, $username, password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]),
                     $fullName, $email ?: null, $role]
                );
                setFlash('success', 'เพิ่มผู้ใช้ "' . $username . '" สำเร็จ');
            } catch (\PDOException $e) {
                setFlash('danger', str_contains($e->getMessage(), 'Duplicate') ? 'Username "' . $username . '" ถูกใช้งานแล้ว' : 'เกิดข้อผิดพลาด');
            }
        }

    // ---------- EDIT ----------
    } elseif ($action === 'edit') {
        $uid      = (int)($_POST['user_id']   ?? 0);
        $schoolId = (int)($_POST['school_id'] ?? 0);
        $fullName = trim($_POST['full_name']  ?? '');
        $email    = trim($_POST['email']      ?? '');
        $role     = $_POST['role']            ?? '';
        $validRoles = ['admin', 'director', 'teacher'];

        if ($uid < 1 || $schoolId < 1 || $fullName === '' || !in_array($role, $validRoles)) {
            setFlash('danger', 'ข้อมูลไม่ถูกต้อง');
        } else {
            db_query(
                'UPDATE users SET school_id=?, full_name=?, email=?, role=? WHERE user_id=?',
                [$schoolId, $fullName, $email ?: null, $role, $uid]
            );
            setFlash('success', 'แก้ไขข้อมูลผู้ใช้สำเร็จ');
        }

    // ---------- RESET PASSWORD ----------
    } elseif ($action === 'reset_password') {
        $uid      = (int)($_POST['user_id']       ?? 0);
        $newPass  = $_POST['new_password']         ?? '';

        if ($uid < 1 || strlen($newPass) < 8) {
            setFlash('danger', 'Password ต้องมีอย่างน้อย 8 ตัวอักษร');
        } else {
            db_query(
                'UPDATE users SET password_hash=? WHERE user_id=?',
                [password_hash($newPass, PASSWORD_BCRYPT, ['cost'=>12]), $uid]
            );
            setFlash('success', 'รีเซ็ต Password สำเร็จ');
        }

    // ---------- TOGGLE STATUS ----------
    } elseif ($action === 'toggle') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0 && $uid !== $user['user_id']) { // ห้าม disable ตัวเอง
            db_query(
                'UPDATE users SET status=IF(status="active","inactive","active") WHERE user_id=?',
                [$uid]
            );
            setFlash('success', 'เปลี่ยนสถานะผู้ใช้สำเร็จ');
        } else {
            setFlash('warning', 'ไม่สามารถเปลี่ยนสถานะตัวเองได้');
        }
    }

    redirect(BASE_URL . '/admin/users.php' . (isset($_GET['school_filter']) ? '?school_filter=' . (int)$_GET['school_filter'] : ''));
}

// ============================================================
//  Fetch Data
// ============================================================
$search       = trim($_GET['q']             ?? '');
$schoolFilter = (int)($_GET['school_filter'] ?? 0);
$roleFilter   = $_GET['role_filter']         ?? '';

$params = ["%{$search}%", "%{$search}%"];
$where  = ['(u.full_name LIKE ? OR u.username LIKE ?)'];
if ($schoolFilter > 0) { $where[] = 'u.school_id = ?'; $params[] = $schoolFilter; }
if ($roleFilter !== '')  { $where[] = 'u.role = ?';      $params[] = $roleFilter; }

$users = db_fetch_all(
    'SELECT u.*, s.school_name
       FROM users u
       JOIN schools s ON s.school_id = u.school_id
      WHERE ' . implode(' AND ', $where) . '
      ORDER BY s.school_name, u.role, u.full_name',
    $params
);

$roleBadge = ['admin'=>'danger', 'director'=>'info', 'teacher'=>'success'];
$roleLabel = ['admin'=>'ผู้ดูแลระบบ', 'director'=>'ผู้อำนวยการ', 'teacher'=>'ครู'];

$pageTitle = 'จัดการผู้ใช้งาน';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-people me-2 text-primary"></i>จัดการผู้ใช้งาน</h4>
        <small class="text-muted">ทั้งหมด <?= count($users) ?> คน</small>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
        <i class="bi bi-person-plus me-2"></i>เพิ่มผู้ใช้
    </button>
</div>

<!-- Filter Bar -->
<form class="row g-2 mb-3">
    <div class="col-12 col-md-4">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" name="q" class="form-control" placeholder="ค้นหาชื่อ / username"
                   value="<?= h($search) ?>">
        </div>
    </div>
    <div class="col-12 col-md-3">
        <select name="school_filter" class="form-select">
            <option value="">— ทุกโรงเรียน —</option>
            <?php foreach ($schools as $sc): ?>
            <option value="<?= $sc['school_id'] ?>" <?= $schoolFilter == $sc['school_id'] ? 'selected' : '' ?>>
                <?= h($sc['school_name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12 col-md-2">
        <select name="role_filter" class="form-select">
            <option value="">— ทุก Role —</option>
            <option value="admin"    <?= $roleFilter === 'admin'    ? 'selected' : '' ?>>ผู้ดูแลระบบ</option>
            <option value="director" <?= $roleFilter === 'director' ? 'selected' : '' ?>>ผู้อำนวยการ</option>
            <option value="teacher"  <?= $roleFilter === 'teacher'  ? 'selected' : '' ?>>ครู</option>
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
                    <th>ชื่อ-สกุล</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>โรงเรียน</th>
                    <th class="text-center">Role</th>
                    <th class="text-center">สถานะ</th>
                    <th>เข้าสู่ระบบล่าสุด</th>
                    <th class="text-center">จัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">ไม่พบข้อมูล</td></tr>
            <?php else: ?>
            <?php foreach ($users as $i => $u): ?>
                <tr class="<?= $u['status'] === 'inactive' ? 'table-secondary' : '' ?>">
                    <td class="text-muted"><?= $i + 1 ?></td>
                    <td class="fw-semibold"><?= h($u['full_name']) ?></td>
                    <td><code><?= h($u['username']) ?></code></td>
                    <td class="small text-muted"><?= h($u['email'] ?: '—') ?></td>
                    <td class="small"><?= h($u['school_name']) ?></td>
                    <td class="text-center">
                        <span class="badge bg-<?= $roleBadge[$u['role']] ?? 'secondary' ?>">
                            <?= $roleLabel[$u['role']] ?? $u['role'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?>">
                            <?= $u['status'] === 'active' ? 'ใช้งาน' : 'ระงับ' ?>
                        </span>
                    </td>
                    <td class="small text-muted">
                        <?= $u['last_login'] ? h(date('d/m/Y H:i', strtotime($u['last_login']))) : '—' ?>
                    </td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm">
                            <!-- Edit -->
                            <button class="btn btn-outline-primary"
                                    onclick="openEdit(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)"
                                    title="แก้ไข">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <!-- Reset Password -->
                            <button class="btn btn-outline-secondary"
                                    onclick="openReset(<?= (int)$u['user_id'] ?>, '<?= h($u['username']) ?>')"
                                    title="รีเซ็ต Password">
                                <i class="bi bi-key"></i>
                            </button>
                            <!-- Toggle Status -->
                            <?php if ($u['user_id'] != $user['user_id']): ?>
                            <form method="POST" class="d-inline"
                                  onsubmit="return confirm('ยืนยันเปลี่ยนสถานะผู้ใช้นี้?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action"  value="toggle">
                                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                <button type="submit" class="btn btn-outline-<?= $u['status'] === 'active' ? 'warning' : 'success' ?>"
                                        title="<?= $u['status'] === 'active' ? 'ระงับ' : 'เปิดใช้งาน' ?>">
                                    <i class="bi bi-<?= $u['status'] === 'active' ? 'person-dash' : 'person-check' ?>"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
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
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2 text-primary"></i>เพิ่มผู้ใช้งาน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">โรงเรียน <span class="text-danger">*</span></label>
                        <select name="school_id" class="form-select" required>
                            <option value="">— เลือกโรงเรียน —</option>
                            <?php foreach ($schools as $sc): ?>
                            <option value="<?= $sc['school_id'] ?>"><?= h($sc['school_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">กรุณาเลือกโรงเรียน</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="">— เลือก Role —</option>
                            <option value="teacher">ครู</option>
                            <option value="director">ผู้อำนวยการ</option>
                            <option value="admin">ผู้ดูแลระบบ</option>
                        </select>
                        <div class="invalid-feedback">กรุณาเลือก Role</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">ชื่อ-สกุล <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" required maxlength="150">
                        <div class="invalid-feedback">กรุณากรอกชื่อ-สกุล</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" required maxlength="60"
                               pattern="[a-zA-Z0-9_]{4,60}">
                        <div class="form-text">a-z, 0-9, _ อย่างน้อย 4 ตัว</div>
                        <div class="invalid-feedback">กรุณากรอก Username (a-z, 0-9, _)</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                        <div class="form-text">อย่างน้อย 8 ตัวอักษร</div>
                        <div class="invalid-feedback">Password ต้องมีอย่างน้อย 8 ตัว</div>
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
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action"  value="edit">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil me-2 text-warning"></i>แก้ไขผู้ใช้งาน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="alert alert-info py-2 small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Username ไม่สามารถเปลี่ยนได้ หากต้องการเปลี่ยน Password ให้ใช้ปุ่ม <i class="bi bi-key"></i>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">โรงเรียน <span class="text-danger">*</span></label>
                        <select name="school_id" id="edit_school_id" class="form-select" required>
                            <?php foreach ($schools as $sc): ?>
                            <option value="<?= $sc['school_id'] ?>"><?= h($sc['school_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                        <select name="role" id="edit_role" class="form-select" required>
                            <option value="teacher">ครู</option>
                            <option value="director">ผู้อำนวยการ</option>
                            <option value="admin">ผู้ดูแลระบบ</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">ชื่อ-สกุล <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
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

<!-- ========== MODAL RESET PASSWORD ========== -->
<div class="modal fade" id="modalReset" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="POST" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action"  value="reset_password">
            <input type="hidden" name="user_id" id="reset_user_id">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-key me-2 text-secondary"></i>รีเซ็ต Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">ผู้ใช้: <strong id="reset_username"></strong></p>
                <label class="form-label fw-semibold">Password ใหม่ <span class="text-danger">*</span></label>
                <input type="password" name="new_password" class="form-control" required minlength="8" placeholder="อย่างน้อย 8 ตัว">
                <div class="invalid-feedback">อย่างน้อย 8 ตัวอักษร</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-key me-2"></i>รีเซ็ต</button>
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
function openEdit(u) {
    document.getElementById('edit_user_id').value   = u.user_id;
    document.getElementById('edit_school_id').value = u.school_id;
    document.getElementById('edit_role').value      = u.role;
    document.getElementById('edit_full_name').value = u.full_name;
    document.getElementById('edit_email').value     = u.email || '';
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
function openReset(uid, uname) {
    document.getElementById('reset_user_id').value  = uid;
    document.getElementById('reset_username').textContent = uname;
    new bootstrap.Modal(document.getElementById('modalReset')).show();
}
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
