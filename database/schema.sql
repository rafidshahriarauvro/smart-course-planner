-- Smart Course Planner - MySQL 8 / InnoDB schema
-- Based on: smart_course_planner_schema_sketch real.pdf
-- Changes from sketch:
--   * users replaces student (admin + student in one table, with login)
--   * completed_credits removed (computed: SUM of passed course credits)
--   * registration added for real add/drop (sketch has only plan/plan_item)
--   * plan, plan_item, preference are not in the MVP
--   * course.prereq_text keeps the original prerequisite text for display
--   * room.capacity is NULL because connect.json has no room capacity
-- XAMPP friendly (MariaDB 10.4 / phpMyAdmin)
-- Command line:  C:\xampp\mysql\bin\mysql.exe -u root < database/schema.sql
-- phpMyAdmin:    create database smart_course_planner, select it, Import, run this file
-- Re-running this file is safe: it drops and recreates the tables.

CREATE DATABASE IF NOT EXISTS smart_course_planner
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE smart_course_planner;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS registration;
DROP TABLE IF EXISTS grade;
DROP TABLE IF EXISTS section_slot;
DROP TABLE IF EXISTS section;
DROP TABLE IF EXISTS prerequisite;
DROP TABLE IF EXISTS time_slot;
DROP TABLE IF EXISTS course;
DROP TABLE IF EXISTS room;
DROP TABLE IF EXISTS faculty;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------
-- USERS: students and admins. Faculty have no login (separate table).
-- ---------------------------------------------------------------
CREATE TABLE users (
  user_id       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name          VARCHAR(100)  NOT NULL,
  email         VARCHAR(120)  NOT NULL,
  password_hash VARCHAR(255)  NOT NULL,
  role          ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  program       VARCHAR(60)   NULL,              -- student only
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- FACULTY: instructors. No login.
-- ---------------------------------------------------------------
CREATE TABLE faculty (
  faculty_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100) NOT NULL,
  initial    VARCHAR(20)  NOT NULL,
  department VARCHAR(100) NULL,
  PRIMARY KEY (faculty_id),
  UNIQUE KEY uq_faculty_initial (initial)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- ROOM
-- ---------------------------------------------------------------
CREATE TABLE room (
  room_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  building VARCHAR(60)  NOT NULL,
  room_no  VARCHAR(30)  NOT NULL,
  capacity INT UNSIGNED NULL,                   -- not in connect.json
  PRIMARY KEY (room_id),
  UNIQUE KEY uq_room (building, room_no),
  CONSTRAINT chk_room_capacity CHECK (capacity IS NULL OR capacity > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- TIME_SLOT: one fixed weekly meeting (day + start + end).
-- ---------------------------------------------------------------
CREATE TABLE time_slot (
  slot_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  day        ENUM('SUNDAY','MONDAY','TUESDAY','WEDNESDAY','THURSDAY','FRIDAY','SATURDAY') NOT NULL,
  start_time TIME     NOT NULL,
  end_time   TIME     NOT NULL,
  PRIMARY KEY (slot_id),
  UNIQUE KEY uq_time_slot (day, start_time, end_time),
  CONSTRAINT chk_time_slot_order CHECK (start_time < end_time)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- COURSE
-- ---------------------------------------------------------------
CREATE TABLE course (
  course_id INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  code      VARCHAR(20)   NOT NULL,
  title     VARCHAR(150)  NOT NULL,
  credits   DECIMAL(4,1)  NOT NULL,
  prereq_text VARCHAR(255) NULL,                -- original text from connect.json (for display)
  PRIMARY KEY (course_id),
  UNIQUE KEY uq_course_code (code),
  CONSTRAINT chk_course_credits CHECK (credits >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- PREREQUISITE: many prerequisites per course.
-- A course passes only if EVERY row for it is satisfied (AND).
-- ---------------------------------------------------------------
CREATE TABLE prerequisite (
  course_id        INT UNSIGNED NOT NULL,
  prereq_course_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (course_id, prereq_course_id),
  CONSTRAINT fk_prereq_course
    FOREIGN KEY (course_id) REFERENCES course(course_id) ON DELETE CASCADE,
  CONSTRAINT fk_prereq_prereq
    FOREIGN KEY (prereq_course_id) REFERENCES course(course_id) ON DELETE CASCADE,
  CONSTRAINT chk_prereq_not_self CHECK (course_id <> prereq_course_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- SECTION
-- ---------------------------------------------------------------
CREATE TABLE section (
  section_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  course_id     INT UNSIGNED NOT NULL,
  faculty_id    INT UNSIGNED NULL,               -- NULL = TBA
  room_id       INT UNSIGNED NULL,               -- NULL = no room
  section_no    VARCHAR(10)  NOT NULL,           -- "01", "02", ...
  seat_capacity INT UNSIGNED NOT NULL,
  seats_taken   INT UNSIGNED NOT NULL DEFAULT 0,
  semester      VARCHAR(10)  NOT NULL,           -- "20263"
  PRIMARY KEY (section_id),
  UNIQUE KEY uq_section (course_id, section_no, semester),
  CONSTRAINT fk_section_course
    FOREIGN KEY (course_id) REFERENCES course(course_id) ON DELETE CASCADE,
  CONSTRAINT fk_section_faculty
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id) ON DELETE SET NULL,
  CONSTRAINT fk_section_room
    FOREIGN KEY (room_id) REFERENCES room(room_id) ON DELETE SET NULL,
  CONSTRAINT chk_section_seats CHECK (seats_taken <= seat_capacity)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- SECTION_SLOT: a section can meet on 2+ days.
-- A section with zero rows = no fixed meeting (project, internship).
-- ---------------------------------------------------------------
CREATE TABLE section_slot (
  section_id INT UNSIGNED NOT NULL,
  slot_id    INT UNSIGNED NOT NULL,
  PRIMARY KEY (section_id, slot_id),
  CONSTRAINT fk_section_slot_section
    FOREIGN KEY (section_id) REFERENCES section(section_id) ON DELETE CASCADE,
  CONSTRAINT fk_section_slot_slot
    FOREIGN KEY (slot_id) REFERENCES time_slot(slot_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- GRADE: completed courses (one result per student per course).
-- ---------------------------------------------------------------
CREATE TABLE grade (
  user_id   INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  grade     VARCHAR(2)   NOT NULL,               -- letter grade: A, A-, B+, ..., F
  semester  VARCHAR(10)  NOT NULL,
  PRIMARY KEY (user_id, course_id),
  CONSTRAINT fk_grade_user
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_grade_course
    FOREIGN KEY (course_id) REFERENCES course(course_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- REGISTRATION: sections a student has added.
-- A student completes a course after 10 weeks; completed courses then
-- live in grade (not registration).
-- ---------------------------------------------------------------
CREATE TABLE registration (
  reg_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  section_id    INT UNSIGNED NOT NULL,
  registered_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (reg_id),
  UNIQUE KEY uq_registration (user_id, section_id),
  CONSTRAINT fk_registration_user
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_registration_section
    FOREIGN KEY (section_id) REFERENCES section(section_id) ON DELETE CASCADE
) ENGINE=InnoDB;
