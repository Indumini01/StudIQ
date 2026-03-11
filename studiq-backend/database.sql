-- ================================================================
--  StudIQ — Full Database Schema
--  Import this file in phpMyAdmin BEFORE running the app.
-- ================================================================

CREATE DATABASE IF NOT EXISTS studiq_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studiq_db;

CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    fullname      VARCHAR(100)             NOT NULL,
    email         VARCHAR(150) UNIQUE      NOT NULL,
    password      VARCHAR(255)             NOT NULL,
    role          ENUM('student','parent') DEFAULT 'student',
    profile_photo VARCHAR(255)             DEFAULT NULL,
    points        INT                      DEFAULT 0,
    created_at    TIMESTAMP                DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP                DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS parent_child (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    child_id  INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id)  REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_link (parent_id, child_id)
);

CREATE TABLE IF NOT EXISTS password_resets (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(150) NOT NULL,
    token      VARCHAR(255) NOT NULL,
    expires_at DATETIME     NOT NULL,
    used       TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS calendar_events (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    title      VARCHAR(200) NOT NULL,
    start_date DATETIME     NOT NULL,
    end_date   DATETIME     DEFAULT NULL,
    color      VARCHAR(20)  DEFAULT '#6c63ff',
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS weekly_plans (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    week_label VARCHAR(100) NOT NULL,
    week_start DATE         NOT NULL,
    week_end   DATE         NOT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS weekly_plan_items (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    plan_id   INT          NOT NULL,
    day_name  VARCHAR(15)  NOT NULL,
    goal_text VARCHAR(500) DEFAULT '',
    is_done   TINYINT(1)   DEFAULT 0,
    FOREIGN KEY (plan_id) REFERENCES weekly_plans(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS study_sessions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT          NOT NULL,
    subject      VARCHAR(100) NOT NULL,
    duration_min INT          DEFAULT 0,
    score        DECIMAL(5,2) DEFAULT NULL,
    status       ENUM('completed','in_progress','planned') DEFAULT 'planned',
    studied_at   DATE         NOT NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS progress (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id   INT          NOT NULL,
    subject   VARCHAR(100) NOT NULL,
    score     DECIMAL(5,2) NOT NULL,
    logged_at DATE         NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS rewards (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    created_by  INT          NOT NULL,
    name        VARCHAR(150) NOT NULL,
    icon        VARCHAR(10)  DEFAULT '🎁',
    points_cost INT          NOT NULL DEFAULT 100,
    is_active   TINYINT(1)   DEFAULT 1,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reward_redemptions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    reward_id   INT NOT NULL,
    student_id  INT NOT NULL,
    redeemed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reward_id)  REFERENCES rewards(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS parent_messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT  NOT NULL,
    receiver_id INT  NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    sent_at     TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS privacy_settings (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    user_id              INT       NOT NULL UNIQUE,
    website_blocker      TINYINT(1) DEFAULT 1,
    data_sharing_private TINYINT(1) DEFAULT 1,
    weekly_email_reports TINYINT(1) DEFAULT 0,
    updated_at           TIMESTAMP  DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
