-- ============================================================
-- AccessForm - Database Schema
-- WCAG 2.1 Compliant Survey Builder Application
-- ============================================================

CREATE DATABASE IF NOT EXISTS accessform_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE accessform_db;

-- Drop in reverse dependency order (children first)
DROP TABLE IF EXISTS answers;
DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS surveys;
DROP TABLE IF EXISTS users;

-- -----------------------------------------------
-- Users Table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id          INT PRIMARY KEY AUTO_INCREMENT,
  name        VARCHAR(100)  NOT NULL,
  email       VARCHAR(150)  NOT NULL UNIQUE,
  password    VARCHAR(255)  NOT NULL,
  role        ENUM('admin','creator','respondent') DEFAULT 'respondent',
  is_active   TINYINT(1)   DEFAULT 1,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Surveys Table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS surveys (
  id                      INT PRIMARY KEY AUTO_INCREMENT,
  creator_id              INT          NOT NULL,
  title                   VARCHAR(200) NOT NULL,
  description             TEXT,
  status                  ENUM('draft','active','closed') DEFAULT 'draft',
  accessibility_settings  JSON,          -- {high_contrast, dyslexia_font, captions, voice}
  share_token             VARCHAR(64)  UNIQUE,
  created_at              TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at              TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Questions Table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS questions (
  id           INT PRIMARY KEY AUTO_INCREMENT,
  survey_id    INT          NOT NULL,
  type         ENUM('multiple_choice','text','rating','file_upload') NOT NULL,
  label        TEXT         NOT NULL,
  options      JSON,                     -- For multiple_choice: ["Option A","Option B"]
  required     TINYINT(1)   DEFAULT 0,
  alt_text     TEXT,                     -- For image-related questions
  video_url    VARCHAR(500),             -- Sign-language / captioned video URL
  placeholder  VARCHAR(300),
  order_index  INT          DEFAULT 0,
  FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Responses Table (one row per submission)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS responses (
  id                INT PRIMARY KEY AUTO_INCREMENT,
  survey_id         INT NOT NULL,
  respondent_id     INT DEFAULT NULL,
  response_method   ENUM('web','voice','sms') DEFAULT 'web',
  submitted_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (survey_id)     REFERENCES surveys(id)  ON DELETE CASCADE,
  FOREIGN KEY (respondent_id) REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Answers Table (one row per question per response)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS answers (
  id           INT PRIMARY KEY AUTO_INCREMENT,
  response_id  INT  NOT NULL,
  question_id  INT  NOT NULL,
  answer_text  TEXT,
  FOREIGN KEY (response_id) REFERENCES responses(id)  ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES questions(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------
-- Seed Data  (default password: password)
-- Hash generated with password_hash('password', PASSWORD_BCRYPT)
-- -----------------------------------------------
INSERT INTO users (name, email, password, role) VALUES
  ('Admin User',       'admin@accessform.com',     '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B7UI9Hm', 'admin'),
  ('John Creator',     'creator@accessform.com',   '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B7UI9Hm', 'creator'),
  ('Jane Respondent',  'respondent@accessform.com','$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B7UI9Hm', 'respondent');

-- Demo Survey
INSERT INTO surveys (creator_id, title, description, status, accessibility_settings, share_token) VALUES
  (2, 'Website Accessibility Feedback', 
   'Help us improve our website by sharing your accessibility experience.',
   'active',
   '{"high_contrast":false,"dyslexia_font":false,"captions":true,"voice":true}',
   'demo-survey-token-001');

-- Demo Questions
INSERT INTO questions (survey_id, type, label, options, required, order_index, placeholder) VALUES
  (1, 'multiple_choice', 'How would you rate the overall accessibility of our website?',
   '["Excellent","Good","Fair","Poor","Very Poor"]', 1, 1, NULL),
  (1, 'text', 'Please describe any accessibility barriers you encountered.',
   NULL, 0, 2, 'Describe your experience...'),
  (1, 'rating', 'Rate the ease of keyboard navigation (1 = very difficult, 5 = very easy)',
   NULL, 1, 3, NULL),
  (1, 'multiple_choice', 'Which assistive technology do you use?',
   '["Screen Reader","Magnification Software","Voice Control","Switch Access","None","Other"]',
   0, 4, NULL);
