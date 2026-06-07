<?php
/**
 * config/db.php
 * PDO Singleton Connection + Application Constants
 * --------------------------------------------------------
 * ใช้ Singleton pattern เพื่อให้มี connection เดียวต่อ request
 * เรียกใช้: $pdo = getDB();
 */

declare(strict_types=1);

// ============================================================
//  Application Constants
// ============================================================
define('APP_NAME',    'ระบบจัดการแผนการสอน');
define('APP_VERSION', '1.0.0');
define('BASE_PATH',   dirname(__DIR__));               // root ของโปรเจกต์
define('BASE_URL',    'http://localhost/Lesson Plan Submission System'); // เปลี่ยนตาม environment
define('UPLOAD_DIR',  BASE_PATH . '/uploads/assessments/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);             // 10 MB

// Whitelist นามสกุลไฟล์ที่อนุญาต
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png']);
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'image/jpeg',
    'image/png',
]);

// ============================================================
//  Database Configuration
// ============================================================
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'lesson_plan');
define('DB_USER',    'lesson_plan');
define('DB_PASS',    'RxVq5BCoKk)r(k)f');
define('DB_CHARSET', 'utf8mb4');

// ============================================================
//  PDO Singleton
// ============================================================
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw PDOException
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,          // คืนค่าเป็น array
            PDO::ATTR_EMULATE_PREPARES   => false,                     // ใช้ native prepared statements
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Production: อย่า expose error detail
            error_log('[DB Error] ' . $e->getMessage());
            http_response_code(500);
            die('<div style="font-family:sans-serif;padding:2rem;color:#dc3545;">
                    <h3>ไม่สามารถเชื่อมต่อฐานข้อมูลได้</h3>
                    <p>กรุณาติดต่อผู้ดูแลระบบ</p>
                 </div>');
        }
    }

    return $pdo;
}

// ============================================================
//  Query Helpers
// ============================================================

/**
 * execute() — รัน query และคืน PDOStatement
 * ใช้แทน prepare + execute เพื่อลด boilerplate
 *
 * ตัวอย่าง:
 *   $stmt = db_query('SELECT * FROM users WHERE user_id = ?', [$id]);
 *   $user = $stmt->fetch();
 */
function db_query(string $sql, array $params = []): \PDOStatement
{
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * db_fetch_one() — คืนแถวเดียว หรือ null
 */
function db_fetch_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row ?: null;
}

/**
 * db_fetch_all() — คืนทุกแถว
 */
function db_fetch_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

/**
 * db_last_insert_id() — คืน last insert ID
 */
function db_last_insert_id(): string
{
    return getDB()->lastInsertId();
}
