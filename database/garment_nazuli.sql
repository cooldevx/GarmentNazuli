-- ============================================
-- GARMENT NAZULI - Database Schema
-- Media Pembelajaran Tata Busana Interaktif
-- ©2026 Garment Nazuli. All rights reserved
-- ============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `garment_nazuli` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `garment_nazuli`;

-- ============================================
-- TABEL USERS
-- ============================================
CREATE TABLE `users` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('teacher','student') NOT NULL DEFAULT 'student',
    `photo` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `streak_count` INT(11) DEFAULT 0,
    `last_streak_date` DATE DEFAULT NULL,
    `longest_streak` INT(11) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `last_login` DATETIME DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_role` (`role`),
    INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL MODULES (Modul Pembelajaran)
-- ============================================
CREATE TABLE `modules` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL,
    `content` LONGTEXT DEFAULT NULL,
    `file_path` VARCHAR(255) DEFAULT NULL,
    `thumbnail` VARCHAR(255) DEFAULT NULL,
    `category` VARCHAR(100) DEFAULT NULL,
    `difficulty` ENUM('beginner','intermediate','advanced') DEFAULT 'beginner',
    `teacher_id` INT(11) UNSIGNED NOT NULL,
    `order_num` INT(11) DEFAULT 0,
    `is_published` TINYINT(1) DEFAULT 0,
    `view_count` INT(11) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_teacher` (`teacher_id`),
    INDEX `idx_category` (`category`),
    INDEX `idx_slug` (`slug`),
    CONSTRAINT `fk_modules_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL VIDEO TUTORIALS
-- ============================================
CREATE TABLE `video_tutorials` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `teacher_id` INT(11) UNSIGNED NOT NULL,
    `module_id` INT(11) UNSIGNED NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `video_url` VARCHAR(500) NOT NULL,
    `video_type` ENUM('youtube','vimeo','direct','other') DEFAULT 'youtube',
    `thumbnail` VARCHAR(255) DEFAULT NULL,
    `duration` VARCHAR(20) DEFAULT NULL,
    `materials` TEXT DEFAULT NULL,
    `tools_needed` TEXT DEFAULT NULL,
    `pattern_recommendation` TEXT DEFAULT NULL,
    `additional_notes` TEXT DEFAULT NULL,
    `order_num` INT(11) DEFAULT 0,
    `view_count` INT(11) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_module` (`module_id`),
    INDEX `idx_teacher` (`teacher_id`),
    CONSTRAINT `fk_videos_module` FOREIGN KEY (`module_id`) REFERENCES `modules`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_videos_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL QUIZZES
-- ============================================
CREATE TABLE `quizzes` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `module_id` INT(11) UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `teacher_id` INT(11) UNSIGNED NOT NULL,
    `time_limit` INT(11) DEFAULT 30,
    `passing_score` INT(11) DEFAULT 70,
    `max_attempts` INT(11) DEFAULT 3,
    `shuffle_questions` TINYINT(1) DEFAULT 0,
    `show_result` TINYINT(1) DEFAULT 1,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_module` (`module_id`),
    INDEX `idx_teacher` (`teacher_id`),
    CONSTRAINT `fk_quizzes_module` FOREIGN KEY (`module_id`) REFERENCES `modules`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_quizzes_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL QUESTIONS
-- ============================================
CREATE TABLE `questions` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `quiz_id` INT(11) UNSIGNED NOT NULL,
    `question_text` TEXT NOT NULL,
    `question_image` VARCHAR(255) DEFAULT NULL,
    `option_a` TEXT NOT NULL,
    `option_a_image` VARCHAR(255) DEFAULT NULL,
    `option_b` TEXT NOT NULL,
    `option_b_image` VARCHAR(255) DEFAULT NULL,
    `option_c` TEXT NOT NULL,
    `option_c_image` VARCHAR(255) DEFAULT NULL,
    `option_d` TEXT NOT NULL,
    `option_d_image` VARCHAR(255) DEFAULT NULL,
    `correct_answer` ENUM('A','B','C','D') NOT NULL,
    `explanation` TEXT DEFAULT NULL,
    `points` INT(11) DEFAULT 10,
    `order_num` INT(11) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_quiz` (`quiz_id`),
    CONSTRAINT `fk_questions_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL QUIZ RESULTS
-- ============================================
CREATE TABLE `quiz_results` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `quiz_id` INT(11) UNSIGNED NOT NULL,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `score` DECIMAL(5,2) DEFAULT 0,
    `total_questions` INT(11) DEFAULT 0,
    `correct_answers` INT(11) DEFAULT 0,
    `wrong_answers` INT(11) DEFAULT 0,
    `answers_data` JSON DEFAULT NULL,
    `time_spent` INT(11) DEFAULT 0,
    `attempt_number` INT(11) DEFAULT 1,
    `started_at` DATETIME DEFAULT NULL,
    `completed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_quiz` (`quiz_id`),
    INDEX `idx_user` (`user_id`),
    CONSTRAINT `fk_results_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_results_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL LEARNING HISTORY
-- ============================================
CREATE TABLE `learning_history` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `module_id` INT(11) UNSIGNED DEFAULT NULL,
    `video_id` INT(11) UNSIGNED DEFAULT NULL,
    `action_type` ENUM('view_module','download_module','watch_video','take_quiz','practice_pattern','login','view_page') NOT NULL,
    `page_url` VARCHAR(255) DEFAULT NULL,
    `duration` INT(11) DEFAULT 0,
    `accessed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_module` (`module_id`),
    INDEX `idx_action` (`action_type`),
    INDEX `idx_accessed` (`accessed_at`),
    CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_history_module` FOREIGN KEY (`module_id`) REFERENCES `modules`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL PATTERN CALCULATIONS
-- ============================================
CREATE TABLE `pattern_calculations` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `pattern_type` ENUM('badan_atas','rok','lengan','celana','gaun','kebaya') NOT NULL,
    `pattern_name` VARCHAR(255) DEFAULT NULL,
    `measurements` JSON NOT NULL,
    `results` JSON DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_type` (`pattern_type`),
    CONSTRAINT `fk_patterns_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL PATTERN PRACTICES
-- ============================================
CREATE TABLE `pattern_practices` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `title` VARCHAR(255) DEFAULT NULL,
    `canvas_data` LONGTEXT DEFAULT NULL,
    `reference_pattern` VARCHAR(255) DEFAULT NULL,
    `pattern_type` VARCHAR(100) DEFAULT NULL,
    `score` INT(11) DEFAULT NULL,
    `feedback` TEXT DEFAULT NULL,
    `time_spent` INT(11) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    CONSTRAINT `fk_practices_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL NOTIFICATIONS
-- ============================================
CREATE TABLE `notifications` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED DEFAULT NULL,
    `sender_id` INT(11) UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('module_new','module_update','quiz_new','quiz_result','announcement','system') DEFAULT 'system',
    `link` VARCHAR(255) DEFAULT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `is_global` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_read` (`is_read`),
    INDEX `idx_type` (`type`),
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL SETTINGS
-- ============================================
CREATE TABLE `settings` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED DEFAULT NULL,
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_key` (`user_id`, `setting_key`),
    CONSTRAINT `fk_settings_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL CHATBOT HISTORY
-- ============================================
CREATE TABLE `chatbot_history` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `message` TEXT NOT NULL,
    `response` TEXT NOT NULL,
    `context` VARCHAR(100) DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    CONSTRAINT `fk_chat_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABEL TIPS
-- ============================================
CREATE TABLE `tips` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `content` TEXT NOT NULL,
    `category` ENUM('belajar','pola','menjahit','umum','kuis') DEFAULT 'umum',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
