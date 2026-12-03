-- ============================================================================
--  Educational Mentoring India — website + admin database schema
--  Target: MySQL 5.7+ / MySQL 8 / MariaDB 10.3+ (Hostinger hPanel → phpMyAdmin)
--  Import order:  1) emi_schema.sql   2) emi_data.sql   (then open /admin/setup)
--  Engine InnoDB, charset utf8mb4. Safe to re-run: every table is DROP-IF-EXISTS'd,
--  so only run it on a fresh database (it will erase existing data).
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `audit_log`, `rate_limit`, `lead_notes`, `leads`, `posts`, `testimonials`, `webinars`, `awards`,
  `council_members`, `experts`, `councils`, `founders`, `services`, `service_groups`, `hero_slides`, `media`, `settings`, `users`;

-- ---------------------------------------------------------------- users (admin team)
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`         VARCHAR(190) NOT NULL,
  `name`          VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('super_admin','editor','sales') NOT NULL DEFAULT 'editor',
  `active`        TINYINT(1) NOT NULL DEFAULT 1,
  `last_login`    DATETIME NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- settings (key → JSON text)
CREATE TABLE `settings` (
  `k`          VARCHAR(80) NOT NULL,
  `v`          LONGTEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- media library (images, videos, PDFs)
CREATE TABLE `media` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kind`            ENUM('image','video','document') NOT NULL DEFAULT 'image',
  `path`            VARCHAR(255) NOT NULL,             -- relative to /uploads
  `thumb_path`      VARCHAR(255) NULL,
  `title`           VARCHAR(255) NULL,
  `caption`         VARCHAR(500) NULL,
  `alt`             VARCHAR(255) NULL,
  `category`        VARCHAR(60) NULL,                  -- awards, conferences, training, students, school-visits, …
  `width`           INT NULL,
  `height`          INT NULL,
  `size_bytes`      INT UNSIGNED NULL,
  `show_in_gallery` TINYINT(1) NOT NULL DEFAULT 0,
  `position`        INT NOT NULL DEFAULT 0,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_media_path` (`path`),
  KEY `ix_media_gallery` (`show_in_gallery`, `kind`, `position`),
  KEY `ix_media_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- hero / banner slideshows (per page)
CREATE TABLE `hero_slides` (
  `id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_key` VARCHAR(60) NOT NULL,                      -- home, about, services, … or "default"
  `media_id` INT UNSIGNED NOT NULL,
  `position` INT NOT NULL DEFAULT 0,
  `active`   TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `ix_hero_page` (`page_key`, `active`, `position`),
  CONSTRAINT `fk_hero_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- services (incl. the Curriculum & Learning group)
CREATE TABLE `service_groups` (
  `id`          VARCHAR(60) NOT NULL,
  `title`       VARCHAR(160) NOT NULL,
  `icon`        VARCHAR(40) NOT NULL DEFAULT 'layers',
  `description` VARCHAR(500) NULL,
  `position`    INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `services` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`        VARCHAR(120) NOT NULL,
  `group_id`    VARCHAR(60) NOT NULL,
  `title`       VARCHAR(190) NOT NULL,
  `icon`        VARCHAR(40) NOT NULL DEFAULT 'layers',
  `headline`    VARCHAR(255) NULL,
  `summary`     TEXT NULL,
  `body`        LONGTEXT NULL,                          -- JSON array of paragraphs
  `who`         LONGTEXT NULL,                          -- JSON array
  `benefits`    LONGTEXT NULL,                          -- JSON array of {title,text}
  `included`    LONGTEXT NULL,                          -- JSON array
  `faq`         LONGTEXT NULL,                          -- JSON array of {q,a}
  `alignment`   VARCHAR(160) NULL,
  `cta`         VARCHAR(20) NOT NULL DEFAULT 'contact',
  `url_override` VARCHAR(160) NULL,
  `position`    INT NOT NULL DEFAULT 0,
  `published`   TINYINT(1) NOT NULL DEFAULT 1,
  `seo_title`   VARCHAR(190) NULL,
  `seo_description` VARCHAR(300) NULL,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  KEY `ix_services_group` (`group_id`, `position`),
  CONSTRAINT `fk_services_group` FOREIGN KEY (`group_id`) REFERENCES `service_groups` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- people
CREATE TABLE `founders` (
  `id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`     VARCHAR(160) NOT NULL,
  `role`     VARCHAR(255) NULL,
  `initials` VARCHAR(6) NULL,
  `bio`      LONGTEXT NULL,                             -- JSON array of paragraphs
  `awards`   LONGTEXT NULL,                             -- JSON array
  `photo_id` INT UNSIGNED NULL,
  `position` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_founders_photo` FOREIGN KEY (`photo_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `councils` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`         VARCHAR(120) NOT NULL,
  `title`        VARCHAR(190) NOT NULL,
  `icon`         VARCHAR(40) NOT NULL DEFAULT 'users',
  `description`  VARCHAR(600) NULL,
  `service_slug` VARCHAR(120) NULL,
  `position`     INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_councils_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `experts` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`      VARCHAR(160) NOT NULL,
  `city`      VARCHAR(120) NULL,
  `bio`       TEXT NULL,
  `note`      VARCHAR(255) NULL,
  `photo_id`  INT UNSIGNED NULL,
  `published` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_experts_name` (`name`),
  CONSTRAINT `fk_experts_photo` FOREIGN KEY (`photo_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `council_members` (
  `council_id` INT UNSIGNED NOT NULL,
  `expert_id`  INT UNSIGNED NOT NULL,
  `position`   INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`council_id`, `expert_id`),
  CONSTRAINT `fk_cm_council` FOREIGN KEY (`council_id`) REFERENCES `councils` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cm_expert`  FOREIGN KEY (`expert_id`)  REFERENCES `experts` (`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- recognition, events, social proof
CREATE TABLE `awards` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`     VARCHAR(190) NOT NULL,
  `caption`   VARCHAR(400) NULL,
  `media_id`  INT UNSIGNED NULL,
  `position`  INT NOT NULL DEFAULT 0,
  `published` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_awards_media` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `webinars` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(255) NOT NULL,
  `date_label`  VARCHAR(60) NULL,
  `event_at`    DATETIME NULL,                           -- set a future date to list it as "Upcoming"
  `speaker`     VARCHAR(255) NULL,
  `description` TEXT NULL,
  `youtube_id`  VARCHAR(20) NULL,
  `link`        VARCHAR(400) NULL,
  `position`    INT NOT NULL DEFAULT 0,
  `published`   TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `testimonials` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quote`     TEXT NOT NULL,
  `name`      VARCHAR(160) NOT NULL,
  `role`      VARCHAR(160) NULL,
  `school`    VARCHAR(190) NULL,
  `photo_id`  INT UNSIGNED NULL,
  `position`  INT NOT NULL DEFAULT 0,
  `published` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_testimonials_photo` FOREIGN KEY (`photo_id`) REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- articles
CREATE TABLE `posts` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`            VARCHAR(160) NOT NULL,
  `title`           VARCHAR(255) NOT NULL,
  `excerpt`         VARCHAR(500) NULL,
  `content_html`    MEDIUMTEXT NOT NULL,
  `tag`             VARCHAR(80) NULL,
  `source`          VARCHAR(255) NULL,
  `author_name`     VARCHAR(160) NULL,
  `cover_id`        INT UNSIGNED NULL,
  `pdf_id`          INT UNSIGNED NULL,
  `pdf2_label`      VARCHAR(120) NULL,
  `pdf2_id`         INT UNSIGNED NULL,
  `status`          ENUM('draft','scheduled','published') NOT NULL DEFAULT 'draft',
  `published_at`    DATETIME NULL,
  `seo_title`       VARCHAR(190) NULL,
  `seo_description` VARCHAR(300) NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_posts_slug` (`slug`),
  KEY `ix_posts_status` (`status`, `published_at`),
  CONSTRAINT `fk_posts_cover` FOREIGN KEY (`cover_id`) REFERENCES `media` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_posts_pdf`   FOREIGN KEY (`pdf_id`)   REFERENCES `media` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_posts_pdf2`  FOREIGN KEY (`pdf2_id`)  REFERENCES `media` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- leads (website enquiries)
CREATE TABLE `leads` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `form`        VARCHAR(40) NOT NULL,                   -- contact, consultation, need-analysis, nep-assessment, …
  `name`        VARCHAR(160) NOT NULL,
  `email`       VARCHAR(190) NULL,
  `phone`       VARCHAR(40) NULL,
  `school`      VARCHAR(190) NULL,
  `interest`    VARCHAR(190) NULL,
  `message`     TEXT NULL,
  `status`      ENUM('new','contacted','qualified','won','lost','spam') NOT NULL DEFAULT 'new',
  `owner_id`    INT UNSIGNED NULL,
  `source_page` VARCHAR(255) NULL,
  `ip`          VARCHAR(45) NULL,
  `user_agent`  VARCHAR(255) NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_leads_status` (`status`, `created_at`),
  KEY `ix_leads_form` (`form`),
  KEY `ix_leads_created` (`created_at`),
  CONSTRAINT `fk_leads_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lead_notes` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lead_id`    INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NULL,
  `note`       TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_notes_lead` (`lead_id`, `created_at`),
  CONSTRAINT `fk_notes_lead` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- operations
CREATE TABLE `rate_limit` (
  `bucket`       VARCHAR(80) NOT NULL,                  -- e.g. "lead:1.2.3.4" or "login:1.2.3.4"
  `hits`         INT NOT NULL DEFAULT 0,
  `window_start` DATETIME NOT NULL,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_log` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NULL,
  `action`     VARCHAR(40) NOT NULL,
  `entity`     VARCHAR(40) NOT NULL,
  `entity_id`  VARCHAR(60) NULL,
  `detail`     VARCHAR(500) NULL,
  `ip`         VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
