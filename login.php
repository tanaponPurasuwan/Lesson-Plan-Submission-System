<?php
/**
 * login.php
 * หน้า Login — Bootstrap 5 form + PDO + session setup
 * --------------------------------------------------------
 * Security:
 *  - password_verify() (bcrypt)
 *  - session_regenerate_id() หลัง login สำเร็จ
 *  - CSRF token
 *  - ตรวจ status='active' ก่อน allow login
 *  - Generic error message (ไม่บอกว่า username หรือ password ผิด)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

// ถ้า login อยู่แล้ว ไปหน้า dashboard เลย
if (isLoggedIn()) {
    redirect(BASE_URL . '/index.php');
}

$error    = '';
$username = '';

// ============================================================
//  Handle POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. ตรวจ CSRF
    if (!verifyCsrfToken()) {
        $error = 'Session หมดอายุ กรุณาลองใหม่อีกครั้ง';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'กรุณากรอก Username และ Password';
        } else {
            // 2. ดึงข้อมูล user (ใช้ PDO Prepared Statement)
            $user = db_fetch_one(
                'SELECT u.user_id, u.school_id, u.username, u.password_hash,
                        u.full_name, u.email, u.role, u.status,
                        s.school_name
                   FROM users  u
                   JOIN schools s ON s.school_id = u.school_id
                  WHERE u.username = ?
                  LIMIT 1',
                [$username]
            );

            // 3. ตรวจ password + status
            if ($user && password_verify($password, $user['password_hash'])
                      && $user['status'] === 'active') {

                // 4. Regenerate session ID (ป้องกัน Session Fixation)
                session_regenerate_id(true);

                // 5. เก็บ session
                $_SESSION['user_id']       = (int)$user['user_id'];
                $_SESSION['school_id']     = (int)$user['school_id'];
                $_SESSION['role']          = $user['role'];
                $_SESSION['full_name']     = $user['full_name'];
                $_SESSION['school_name']   = $user['school_name'];
                $_SESSION['academic_year'] = (int)date('Y') + 543; // พ.ศ.
                $_SESSION['semester']      = 1;                     // default เทอม 1

                // 6. อัปเดต last_login
                db_query(
                    'UPDATE users SET last_login = NOW() WHERE user_id = ?',
                    [$user['user_id']]
                );

                // 7. Redirect
                $redirect = $_GET['redirect'] ?? '';
                $redirect = filter_var(urldecode($redirect), FILTER_VALIDATE_URL) ? $redirect : '';
                redirect($redirect ?: BASE_URL . '/index.php');

            } else {
                // Generic error — ไม่บอกว่าผิดตรงไหน
                $error = 'Username หรือ Password ไม่ถูกต้อง หรือบัญชีถูกระงับ';
                // หน่วงเวลาเล็กน้อยเพื่อลด brute-force
                sleep(1);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ — <?= APP_NAME ?></title>
    <!-- Google Font: K2D -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=K2D:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * { font-family: 'K2D', sans-serif; }
        body        { background: linear-gradient(135deg, #be185d 0%, #9d174d 50%, #831843 100%); min-height: 100vh; }
        .login-card { border: 0; border-radius: 1.25rem; box-shadow: 0 1rem 3rem rgba(131,24,67,.35); }
        .login-logo { font-size: 3rem; color: #db2777; }
        .btn-primary { background-color: #db2777; border-color: #db2777; }
        .btn-primary:hover { background-color: #be185d; border-color: #be185d; }
        .form-control:focus { border-color: #f9a8d4; box-shadow: 0 0 0 .25rem rgba(236,72,153,.2); }
        .btn-outline-secondary { border-color: #fbcfe8; color: #be185d; }
        .btn-outline-secondary:hover { background-color: #fce7f3; color: #9d174d; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center py-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-9 col-md-7 col-lg-5 col-xl-4">

            <div class="card login-card p-4">
                <!-- Logo & Title -->
                <div class="text-center mb-4">
                    <div class="login-logo">
                        <i class="bi bi-journal-bookmark-fill"></i>
                    </div>
                    <h4 class="fw-bold mt-2"><?= APP_NAME ?></h4>
                    <p class="text-muted small">กรุณาเข้าสู่ระบบเพื่อดำเนินการต่อ</p>
                </div>

                <!-- Error Alert -->
                <?php if ($error !== ''): ?>
                <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?= h($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Login Form -->
                <form method="POST" action="login.php" novalidate>
                    <?= csrfField() ?>

                    <!-- Username -->
                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold">
                            <i class="bi bi-person me-1"></i>Username
                        </label>
                        <input type="text"
                               class="form-control"
                               id="username"
                               name="username"
                               value="<?= h($username) ?>"
                               autocomplete="username"
                               autofocus
                               required>
                    </div>

                    <!-- Password -->
                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">
                            <i class="bi bi-lock me-1"></i>Password
                        </label>
                        <div class="input-group">
                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   autocomplete="current-password"
                                   required>
                            <button class="btn btn-outline-secondary"
                                    type="button"
                                    id="togglePassword"
                                    title="แสดง/ซ่อน Password">
                                <i class="bi bi-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-2"></i>เข้าสู่ระบบ
                    </button>
                </form>

                <!-- Dev hint -->
                <hr class="my-3">
                <p class="text-muted text-center small mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    รหัสทดสอบ: <code>password123</code>
                </p>
            </div>

            <p class="text-center text-white-50 small mt-3">
                <?= APP_NAME ?> v<?= APP_VERSION ?>
            </p>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmAiRpI3zS9/DNLQVmhpFNB6H5/G"
        crossorigin="anonymous"></script>
<script>
    // Toggle password visibility
    document.getElementById('togglePassword').addEventListener('click', function () {
        const pw   = document.getElementById('password');
        const icon = document.getElementById('toggleIcon');
        if (pw.type === 'password') {
            pw.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            pw.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    });
</script>
</body>
</html>
