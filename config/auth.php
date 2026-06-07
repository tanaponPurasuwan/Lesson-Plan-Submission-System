<?php
/**
 * config/auth.php
 * Session management + RBAC helpers
 * --------------------------------------------------------
 * ทุกหน้าที่ต้อง login ให้ include ไฟล์นี้ก่อน
 * จากนั้นเรียก requireRole('teacher') หรือ requireLogin()
 */

declare(strict_types=1);

// เริ่ม session ถ้ายังไม่ได้เริ่ม
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,           // ปิด browser = session หมดอายุ
        'path'     => '/',
        'secure'   => false,       // เปลี่ยนเป็น true เมื่อใช้ HTTPS
        'httponly' => true,        // ป้องกัน JavaScript อ่าน cookie
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ============================================================
//  Core Auth Functions
// ============================================================

/**
 * isLoggedIn() — ตรวจว่า login อยู่หรือไม่
 */
function isLoggedIn(): bool
{
    return isset(
        $_SESSION['user_id'],
        $_SESSION['role'],
        $_SESSION['school_id']
    );
}

/**
 * requireLogin() — redirect ไป login.php ถ้ายังไม่ได้ login
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '');
        header('Location: ' . BASE_URL . '/login.php?redirect=' . $redirect);
        exit;
    }
}

/**
 * requireRole() — กำหนดว่าหน้านี้ใครเข้าได้บ้าง
 *
 * ตัวอย่าง:
 *   requireRole('admin');                     // เฉพาะ admin
 *   requireRole(['admin', 'director']);        // admin หรือ director
 *   requireRole(['admin', 'director', 'teacher']); // ทุก role
 *
 * @param string|string[] $roles
 */
function requireRole(string|array $roles): void
{
    requireLogin();

    $allowed = is_array($roles) ? $roles : [$roles];

    if (!in_array($_SESSION['role'], $allowed, true)) {
        http_response_code(403);
        include BASE_PATH . '/includes/403.php';
        exit;
    }
}

/**
 * getCurrentUser() — คืนข้อมูล user จาก session
 */
function getCurrentUser(): array
{
    return [
        'user_id'       => (int)   ($_SESSION['user_id']       ?? 0),
        'role'          =>          $_SESSION['role']           ?? '',
        'school_id'     => (int)   ($_SESSION['school_id']      ?? 0),
        'full_name'     =>          $_SESSION['full_name']      ?? '',
        'academic_year' => (int)   ($_SESSION['academic_year']  ?? date('Y')),
        'semester'      => (int)   ($_SESSION['semester']       ?? 1),
    ];
}

/**
 * hasRole() — ตรวจ role โดยไม่ redirect (ใช้ใน view เพื่อแสดง/ซ่อน element)
 *
 * @param string|string[] $roles
 */
function hasRole(string|array $roles): bool
{
    if (!isLoggedIn()) return false;
    $allowed = is_array($roles) ? $roles : [$roles];
    return in_array($_SESSION['role'], $allowed, true);
}

/**
 * isOwnResource() — ตรวจว่าเป็น resource ของตัวเองหรือไม่
 * ป้องกัน IDOR (Insecure Direct Object Reference)
 */
function isOwnResource(int $resourceOwnerId): bool
{
    return (int)($_SESSION['user_id'] ?? 0) === $resourceOwnerId;
}

// ============================================================
//  CSRF Protection
// ============================================================

/**
 * generateCsrfToken() — สร้าง token และเก็บใน session
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * verifyCsrfToken() — ตรวจ token จาก POST
 */
function verifyCsrfToken(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * csrfField() — คืน HTML hidden input สำหรับใส่ใน form
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="'
         . htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8')
         . '">';
}

// ============================================================
//  Flash Messages  (แสดงครั้งเดียวแล้วหายไป)
// ============================================================

/**
 * setFlash() — เก็บ message ใน session
 * @param string $type  success | danger | warning | info
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * getFlash() — ดึง messages ออกมา (แล้วลบทิ้ง)
 */
function getFlash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * renderFlash() — แสดง Bootstrap 5 alerts
 */
function renderFlash(): void
{
    foreach (getFlash() as $flash) {
        $type = htmlspecialchars($flash['type'],    ENT_QUOTES, 'UTF-8');
        $msg  = htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');
        echo <<<HTML
        <div class="alert alert-{$type} alert-dismissible fade show" role="alert">
            {$msg}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        HTML;
    }
}

// ============================================================
//  Utility Helpers
// ============================================================

/**
 * h() — shorthand htmlspecialchars สำหรับ output ใน view
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * redirect() — header redirect + exit
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}
