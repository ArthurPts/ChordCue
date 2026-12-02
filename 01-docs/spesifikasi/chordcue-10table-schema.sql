-- Skema SQL 10 Tabel Domain Utama ChordCue
-- Diselaraskan dengan migrasi Laravel aktif di database/migrations/*.php

SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='TRADITIONAL,ALLOW_INVALID_DATES';

-- -----------------------------------------------------
-- Schema chordcue
-- -----------------------------------------------------
CREATE SCHEMA IF NOT EXISTS `chordcue` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ;
USE `chordcue` ;

-- -----------------------------------------------------
-- Table `chordcue`.`artists`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`artists` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `artists_name_unique` (`name` ASC))
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`categories`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`categories` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `type` ENUM('mood', 'location', 'genre') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `categories_name_unique` (`name` ASC))
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`users`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`users` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(120) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `song_limit` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  `remember_token` VARCHAR(100) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `users_username_unique` (`username` ASC),
  UNIQUE INDEX `users_email_unique` (`email` ASC))
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`songs`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`songs` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT(20) UNSIGNED NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `artist_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL,
  `default_key` VARCHAR(45) NULL DEFAULT NULL,
  `bpm` SMALLINT UNSIGNED NOT NULL DEFAULT 80,
  `time_signature_numerator` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `time_signature_denominator` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `backing_track_path` VARCHAR(255) NULL DEFAULT NULL,
  `backing_track_offset` DECIMAL(6,3) NULL DEFAULT NULL,
  `visibility` ENUM('public', 'private') NOT NULL DEFAULT 'private',
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `songs_user_id_foreign` (`user_id` ASC),
  INDEX `songs_artist_id_foreign` (`artist_id` ASC),
  CONSTRAINT `songs_artist_id_foreign`
    FOREIGN KEY (`artist_id`)
    REFERENCES `chordcue`.`artists` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT `songs_user_id_foreign`
    FOREIGN KEY (`user_id`)
    REFERENCES `chordcue`.`users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`category_song`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`category_song` (
  `category_id` BIGINT(20) UNSIGNED NOT NULL,
  `song_id` BIGINT(20) UNSIGNED NOT NULL,
  PRIMARY KEY (`category_id`, `song_id`),
  INDEX `category_song_song_id_foreign` (`song_id` ASC),
  CONSTRAINT `category_song_category_id_foreign`
    FOREIGN KEY (`category_id`)
    REFERENCES `chordcue`.`categories` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `category_song_song_id_foreign`
    FOREIGN KEY (`song_id`)
    REFERENCES `chordcue`.`songs` (`id`)
    ON DELETE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`chords`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`chords` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `pronunciation` VARCHAR(120) NOT NULL,
  `file_path` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `chords_name_unique` (`name` ASC))
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`song_sections`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`song_sections` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `song_id` BIGINT(20) UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `sequence` INT NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `song_sections_song_id_foreign` (`song_id` ASC),
  CONSTRAINT `song_sections_song_id_foreign`
    FOREIGN KEY (`song_id`)
    REFERENCES `chordcue`.`songs` (`id`)
    ON DELETE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`lyric_lines`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`lyric_lines` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `song_section_id` BIGINT(20) UNSIGNED NOT NULL,
  `line_number` INT NOT NULL,
  `content` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `lyric_lines_song_section_id_foreign` (`song_section_id` ASC),
  CONSTRAINT `lyric_lines_song_section_id_foreign`
    FOREIGN KEY (`song_section_id`)
    REFERENCES `chordcue`.`song_sections` (`id`)
    ON DELETE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`chord_placements`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`chord_placements` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `lyric_line_id` BIGINT(20) UNSIGNED NOT NULL,
  `chord_id` BIGINT(20) UNSIGNED NOT NULL,
  `position` INT NULL DEFAULT NULL,
  `start_beat` INT NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `chord_placements_lyric_line_id_foreign` (`lyric_line_id` ASC),
  INDEX `chord_placements_chord_id_foreign` (`chord_id` ASC),
  CONSTRAINT `chord_placements_chord_id_foreign`
    FOREIGN KEY (`chord_id`)
    REFERENCES `chordcue`.`chords` (`id`)
    ON DELETE RESTRICT,
  CONSTRAINT `chord_placements_lyric_line_id_foreign`
    FOREIGN KEY (`lyric_line_id`)
    REFERENCES `chordcue`.`lyric_lines` (`id`)
    ON DELETE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `chordcue`.`chord_diagrams`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `chordcue`.`chord_diagrams` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `chord_id` BIGINT(20) UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `chord_diagrams_chord_id_foreign` (`chord_id` ASC),
  CONSTRAINT `chord_diagrams_chord_id_foreign`
    FOREIGN KEY (`chord_id`)
    REFERENCES `chordcue`.`chords` (`id`)
    ON DELETE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
