-- ============================================================
--  Lesson Plan Management System — Database Schema
--  Engine: MySQL 8.x | Charset: utf8mb4_unicode_ci
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. schools  (multi-school support)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `schools` (
  `school_id`   INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `school_code` VARCHAR(20)      NOT NULL,
  `school_name` VARCHAR(255)     NOT NULL,
  `address`     TEXT,
  `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`school_id`),
  UNIQUE KEY `uq_school_code` (`school_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. users  (admin | director | teacher)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `user_id`       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `school_id`     INT UNSIGNED  NOT NULL,
  `username`      VARCHAR(60)   NOT NULL,
  `password_hash` VARCHAR(255)  NOT NULL,
  `full_name`     VARCHAR(150)  NOT NULL,
  `email`         VARCHAR(150)  DEFAULT NULL,
  `role`          ENUM('admin','director','teacher') NOT NULL DEFAULT 'teacher',
  `status`        ENUM('active','inactive')          NOT NULL DEFAULT 'active',
  `last_login`    DATETIME      DEFAULT NULL,
  `created_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_username` (`username`),
  KEY `idx_school_role` (`school_id`, `role`),
  CONSTRAINT `fk_users_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. subjects
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subjects` (
  `subject_id`   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `school_id`    INT UNSIGNED  NOT NULL,
  `subject_code` VARCHAR(20)   NOT NULL,
  `subject_name` VARCHAR(255)  NOT NULL,
  `grade_level`  VARCHAR(20)   NOT NULL COMMENT 'ม.1 / ป.4 / etc.',
  `credits`      DECIMAL(4,1)  NOT NULL DEFAULT 1.0,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`subject_id`),
  UNIQUE KEY `uq_subject_school` (`school_id`, `subject_code`),
  KEY `idx_subject_school` (`school_id`),
  CONSTRAINT `fk_subjects_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. teacher_subjects  (ครูสอนวิชาใด ปีใด เทอมใด)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `teacher_subjects` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id`    INT UNSIGNED NOT NULL,
  `subject_id`    INT UNSIGNED NOT NULL,
  `school_id`     INT UNSIGNED NOT NULL,
  `academic_year` YEAR         NOT NULL,
  `semester`      TINYINT(1)   NOT NULL COMMENT '1 or 2',
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teacher_subject_term` (`teacher_id`, `subject_id`, `academic_year`, `semester`),
  KEY `idx_ts_school` (`school_id`),
  CONSTRAINT `fk_ts_teacher`  FOREIGN KEY (`teacher_id`) REFERENCES `users`     (`user_id`),
  CONSTRAINT `fk_ts_subject`  FOREIGN KEY (`subject_id`) REFERENCES `subjects`  (`subject_id`),
  CONSTRAINT `fk_ts_school`   FOREIGN KEY (`school_id`)  REFERENCES `schools`   (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. lesson_plans
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `lesson_plans` (
  `plan_id`        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `teacher_id`     INT UNSIGNED  NOT NULL,
  `subject_id`     INT UNSIGNED  NOT NULL,
  `school_id`      INT UNSIGNED  NOT NULL,
  `academic_year`  YEAR          NOT NULL,
  `semester`       TINYINT(1)    NOT NULL,
  `unit_number`    TINYINT(3)    NOT NULL COMMENT 'หน่วยที่',
  `unit_name`      VARCHAR(255)  NOT NULL COMMENT 'ชื่อหน่วยการเรียนรู้',
  `objectives`     TEXT          NOT NULL COMMENT 'จุดประสงค์การเรียนรู้',
  `teaching_hours` TINYINT(3)    NOT NULL DEFAULT 1 COMMENT 'จำนวนชั่วโมง',
  `status`         ENUM('draft','pending','approved','rejected') NOT NULL DEFAULT 'draft',
  `submitted_at`   DATETIME      DEFAULT NULL,
  `reviewed_by`    INT UNSIGNED  DEFAULT NULL,
  `reviewed_at`    DATETIME      DEFAULT NULL,
  `review_comment` TEXT          DEFAULT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`plan_id`),
  KEY `idx_plan_teacher`  (`teacher_id`),
  KEY `idx_plan_school`   (`school_id`),
  KEY `idx_plan_status`   (`status`),
  CONSTRAINT `fk_plan_teacher`   FOREIGN KEY (`teacher_id`) REFERENCES `users`    (`user_id`),
  CONSTRAINT `fk_plan_subject`   FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`),
  CONSTRAINT `fk_plan_school`    FOREIGN KEY (`school_id`)  REFERENCES `schools`  (`school_id`),
  CONSTRAINT `fk_plan_reviewer`  FOREIGN KEY (`reviewed_by`) REFERENCES `users`   (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. indicators  (ตัวชี้วัด — ผูกกับ lesson_plan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `indicators` (
  `indicator_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_id`        INT UNSIGNED NOT NULL,
  `indicator_code` VARCHAR(50)  NOT NULL COMMENT 'เช่น ม.1/1',
  `description`    TEXT         NOT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`indicator_id`),
  KEY `idx_indicator_plan` (`plan_id`),
  CONSTRAINT `fk_indicator_plan` FOREIGN KEY (`plan_id`) REFERENCES `lesson_plans` (`plan_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. post_teaching_logs  (บันทึกหลังสอน)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `post_teaching_logs` (
  `log_id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_id`             INT UNSIGNED NOT NULL,
  `teacher_id`          INT UNSIGNED NOT NULL,
  `school_id`           INT UNSIGNED NOT NULL,
  `actual_date`         DATE         NOT NULL COMMENT 'วันที่สอนจริง',
  `students_present`    TINYINT(3)   NOT NULL DEFAULT 0,
  `students_absent`     TINYINT(3)   NOT NULL DEFAULT 0,
  `achievement_summary` TEXT         NOT NULL COMMENT 'สรุปผลการเรียนรู้',
  `problems`            TEXT         DEFAULT NULL COMMENT 'ปัญหา/อุปสรรค',
  `improvements`        TEXT         DEFAULT NULL COMMENT 'แนวทางแก้ไข',
  `created_at`          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_log_plan`    (`plan_id`),
  KEY `idx_log_school`  (`school_id`),
  CONSTRAINT `fk_log_plan`    FOREIGN KEY (`plan_id`)    REFERENCES `lesson_plans` (`plan_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_log_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`        (`user_id`),
  CONSTRAINT `fk_log_school`  FOREIGN KEY (`school_id`)  REFERENCES `schools`      (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. assessment_files  (ไฟล์แนบ)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assessment_files` (
  `file_id`      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `plan_id`      INT UNSIGNED  NOT NULL,
  `teacher_id`   INT UNSIGNED  NOT NULL,
  `school_id`    INT UNSIGNED  NOT NULL,
  `original_name` VARCHAR(255) NOT NULL COMMENT 'ชื่อไฟล์ต้นฉบับ',
  `stored_name`  VARCHAR(255)  NOT NULL COMMENT 'ชื่อไฟล์ที่เก็บจริง (uniqid)',
  `file_path`    VARCHAR(500)  NOT NULL,
  `mime_type`    VARCHAR(100)  NOT NULL,
  `file_size`    INT UNSIGNED  NOT NULL COMMENT 'bytes',
  `uploaded_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`file_id`),
  KEY `idx_file_plan`   (`plan_id`),
  KEY `idx_file_school` (`school_id`),
  CONSTRAINT `fk_file_plan`    FOREIGN KEY (`plan_id`)    REFERENCES `lesson_plans` (`plan_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_file_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`        (`user_id`),
  CONSTRAINT `fk_file_school`  FOREIGN KEY (`school_id`)  REFERENCES `schools`      (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. notifications
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `notif_id`   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED  NOT NULL,
  `school_id`  INT UNSIGNED  NOT NULL,
  `title`      VARCHAR(255)  NOT NULL,
  `message`    TEXT          NOT NULL,
  `link`       VARCHAR(500)  DEFAULT NULL,
  `is_read`    TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notif_id`),
  KEY `idx_notif_user`   (`user_id`, `is_read`),
  KEY `idx_notif_school` (`school_id`),
  CONSTRAINT `fk_notif_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`   (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  Seed Data  (สำหรับ development/testing)
-- ============================================================

-- โรงเรียนตัวอย่าง
INSERT INTO `schools` (`school_code`, `school_name`) VALUES
('SCH001', 'โรงเรียนสาธิตมหาวิทยาลัย');

-- ผู้ใช้ตัวอย่าง (password = "password123" สำหรับทุก account)
-- password_hash สร้างด้วย password_hash('password123', PASSWORD_BCRYPT)
INSERT INTO `users` (`school_id`, `username`, `password_hash`, `full_name`, `email`, `role`) VALUES
(1, 'admin01',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ผู้ดูแลระบบ',    'admin@school.ac.th',    'admin'),
(1, 'director01', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ผู้อำนวยการ',   'director@school.ac.th', 'director'),
(1, 'teacher01',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ครูสมชาย ใจดี', 'teacher1@school.ac.th', 'teacher'),
(1, 'teacher02',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ครูสมหญิง เก่งมาก', 'teacher2@school.ac.th', 'teacher');

-- วิชาตัวอย่าง
INSERT INTO `subjects` (`school_id`, `subject_code`, `subject_name`, `grade_level`, `credits`) VALUES
(1, 'T11101', 'ภาษาไทย 1',       'ม.1', 1.5),
(1, 'M11101', 'คณิตศาสตร์พื้นฐาน 1', 'ม.1', 1.5),
(1, 'SC1101', 'วิทยาศาสตร์ 1',   'ม.1', 1.5),
(1, 'EN1101', 'ภาษาอังกฤษ 1',    'ม.1', 1.5);

-- มอบหมายวิชาให้ครู (ปีการศึกษา 2568 เทอม 1)
INSERT INTO `teacher_subjects` (`teacher_id`, `subject_id`, `school_id`, `academic_year`, `semester`) VALUES
(3, 1, 1, 2568, 1),
(3, 2, 1, 2568, 1),
(4, 3, 1, 2568, 1),
(4, 4, 1, 2568, 1);
