<?php
/**
 * notifications.php — หน้าการแจ้งเตือน
 * - แสดงรายการแจ้งเตือนทั้งหมดของ user
 * - คลิกแต่ละรายการ → mark as read + redirect ไป link
 * - ปุ่มอ่านทั้งหมด
 */
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
requireLogin();

$user = getCurrentUser();

// ============================================================
//  Handle Actions
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken()) {
    $action = $_POST['action'] ?? '';

    // อ่านทั้งหมด
    if ($action === 'read_all') {
        db_query(
            'UPDATE notifications SET is_read = 1
              WHERE user_id = ? AND school_id = ? AND is_read = 0',
            [$user['user_id'], $user['school_id']]
        );
        setFlash('success', 'อ่านการแจ้งเตือนทั้งหมดแล้ว');
    }

    // อ่านรายการเดียว + redirect
    if ($action === 'read_one') {
        $nid  = (int)($_POST['notif_id'] ?? 0);
        $link = $_POST['link'] ?? '';
        if ($nid > 0) {
            db_query(
                'UPDATE notifications SET is_read = 1
                  WHERE notif_id = ? AND user_id = ? AND school_id = ?',
                [$nid, $user['user_id'], $user['school_id']]
            );
        }
        redirect($link ?: BASE_URL . '/notifications.php');
    }

    // ลบรายการเดียว
    if ($action === 'delete_one') {
        $nid = (int)($_POST['notif_id'] ?? 0);
        if ($nid > 0) {
            db_query(
                'DELETE FROM notifications
                  WHERE notif_id = ? AND user_id = ? AND school_id = ?',
                [$nid, $user['user_id'], $user['school_id']]
            );
        }
    }

    // ลบที่อ่านแล้วทั้งหมด
    if ($action === 'delete_read') {
        db_query(
            'DELETE FROM notifications
              WHERE user_id = ? AND school_id = ? AND is_read = 1',
            [$user['user_id'], $user['school_id']]
        );
        setFlash('success', 'ลบการแจ้งเตือนที่อ่านแล้วทั้งหมด');
    }

    redirect(BASE_URL . '/notifications.php');
}

// ============================================================
//  Fetch Notifications
// ============================================================
$filter = $_GET['filter'] ?? 'all'; // all | unread

$where = 'WHERE n.user_id = ? AND n.school_id = ?';
$params = [$user['user_id'], $user['school_id']];
if ($filter === 'unread') {
    $where  .= ' AND n.is_read = 0';
}

$notifications = db_fetch_all(
    "SELECT * FROM notifications n
      {$where}
      ORDER BY n.created_at DESC
      LIMIT 100",
    $params
);

$unreadCount = (int)(db_fetch_one(
    'SELECT COUNT(*) AS cnt FROM notifications
      WHERE user_id = ? AND school_id = ? AND is_read = 0',
    [$user['user_id'], $user['school_id']]
)['cnt'] ?? 0);

$pageTitle = 'การแจ้งเตือน';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">
            <i class="bi bi-bell-fill me-2"></i>การแจ้งเตือน
        </h4>
        <small class="text-muted">
            ยังไม่ได้อ่าน
            <span class="badge rounded-pill ms-1"
                  style="background:var(--pk-500)">
                <?= $unreadCount ?>
            </span>
        </small>
    </div>

    <!-- Actions -->
    <div class="d-flex gap-2">
        <?php if ($unreadCount > 0): ?>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="read_all">
            <button class="btn btn-sm btn-outline-primary">
                <i class="bi bi-check2-all me-1"></i>อ่านทั้งหมด
            </button>
        </form>
        <?php endif; ?>
        <form method="POST"
              onsubmit="return confirm('ยืนยันลบการแจ้งเตือนที่อ่านแล้วทั้งหมด?')">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="delete_read">
            <button class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash me-1"></i>ลบที่อ่านแล้ว
            </button>
        </form>
    </div>
</div>

<!-- Filter Tabs -->
<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'all' ? 'active' : '' ?>"
           href="?filter=all"
           style="<?= $filter === 'all' ? 'background:var(--pk-600)' : 'color:var(--pk-600)' ?>">
            ทั้งหมด
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter === 'unread' ? 'active' : '' ?>"
           href="?filter=unread"
           style="<?= $filter === 'unread' ? 'background:var(--pk-600)' : 'color:var(--pk-600)' ?>">
            ยังไม่ได้อ่าน
            <?php if ($unreadCount > 0): ?>
            <span class="badge rounded-pill bg-danger ms-1"><?= $unreadCount ?></span>
            <?php endif; ?>
        </a>
    </li>
</ul>

<!-- Notification List -->
<?php if (empty($notifications)): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-bell-slash fs-1 text-muted"></i>
        <p class="mt-3 text-muted mb-0">ไม่มีการแจ้งเตือน</p>
    </div>
</div>

<?php else: ?>
<div class="card p-0">
    <ul class="list-group list-group-flush">
        <?php foreach ($notifications as $n): ?>
        <li class="list-group-item px-4 py-3 d-flex align-items-start gap-3
                   <?= !$n['is_read'] ? '' : 'opacity-75' ?>"
            style="background: <?= !$n['is_read'] ? 'var(--pk-50)' : '#fff' ?>;">

            <!-- Icon -->
            <div class="flex-shrink-0 mt-1">
                <span class="rounded-circle d-flex align-items-center justify-content-center"
                      style="width:40px;height:40px;
                             background:<?= !$n['is_read'] ? 'var(--pk-100)' : '#f3f4f6' ?>;
                             color:<?= !$n['is_read'] ? 'var(--pk-600)' : '#9ca3af' ?>;">
                    <i class="bi bi-bell<?= !$n['is_read'] ? '-fill' : '' ?>"></i>
                </span>
            </div>

            <!-- Content -->
            <div class="flex-grow-1 min-width-0">
                <div class="d-flex justify-content-between align-items-start">
                    <p class="mb-1 fw-<?= !$n['is_read'] ? 'semibold' : 'normal' ?> text-truncate pe-2">
                        <?= h($n['title']) ?>
                        <?php if (!$n['is_read']): ?>
                        <span class="badge rounded-pill ms-1"
                              style="background:var(--pk-500);font-size:.65rem;">ใหม่</span>
                        <?php endif; ?>
                    </p>
                    <small class="text-muted flex-shrink-0">
                        <?= h(date('d/m/Y H:i', strtotime($n['created_at']))) ?>
                    </small>
                </div>
                <p class="mb-2 small text-muted"><?= h($n['message']) ?></p>

                <!-- Buttons -->
                <div class="d-flex gap-2">
                    <?php if ($n['link']): ?>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action"   value="read_one">
                        <input type="hidden" name="notif_id" value="<?= (int)$n['notif_id'] ?>">
                        <input type="hidden" name="link"     value="<?= h($n['link']) ?>">
                        <button class="btn btn-xs py-0 px-2 small"
                                style="background:var(--pk-100);color:var(--pk-700);border:1px solid var(--pk-200);">
                            <i class="bi bi-arrow-right-circle me-1"></i>ดูรายละเอียด
                        </button>
                    </form>
                    <?php elseif (!$n['is_read']): ?>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action"   value="read_one">
                        <input type="hidden" name="notif_id" value="<?= (int)$n['notif_id'] ?>">
                        <input type="hidden" name="link"     value="">
                        <button class="btn btn-xs py-0 px-2 small text-muted"
                                style="border:1px solid #e5e7eb;">
                            <i class="bi bi-check2 me-1"></i>ทำเครื่องหมายว่าอ่านแล้ว
                        </button>
                    </form>
                    <?php endif; ?>

                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action"   value="delete_one">
                        <input type="hidden" name="notif_id" value="<?= (int)$n['notif_id'] ?>">
                        <button class="btn btn-xs py-0 px-2 small text-danger"
                                style="border:1px solid #fecaca;">
                            <i class="bi bi-x"></i>
                        </button>
                    </form>
                </div>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
