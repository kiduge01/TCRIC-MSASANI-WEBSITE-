-- =====================================================================
--  The City of Refuge International Church (TCRIC) - database
--  MySQL 5.7+ / MariaDB 10+   |   Import this file once with phpMyAdmin.
--  It creates every table and adds the starting content.
-- =====================================================================
SET NAMES utf8mb4;
SET time_zone = '+03:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS visits, activity_log, password_resets, login_attempts, rate_limits, subscribers, contact_messages,
  testimonies, prayer_requests, gallery_images, gallery_albums, events, books, articles, news, categories, sermons,
  ministries, appointments, appointment_types, special_services, services_timetable, zone_ushers, zones, leaders, pages, scriptures, hero_slides, media, translations, settings, users, roles;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- people
CREATE TABLE roles (
  id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  role_id TINYINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_attempt_email (email, created_at),
  KEY idx_attempt_ip (ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(40) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_rate (action, ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  user_name VARCHAR(120) NOT NULL DEFAULT '',
  action VARCHAR(40) NOT NULL,
  module VARCHAR(60) NOT NULL DEFAULT '',
  record_id INT UNSIGNED NULL,
  details VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_log_created (created_at),
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------- site content
-- Pages opened by visitors (Admin > Website visitors)
CREATE TABLE visits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  visitor CHAR(32) NOT NULL COMMENT 'Random code. Never a name or an IP number',
  is_known TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = said yes to the cookie',
  visit CHAR(16) NOT NULL COMMENT 'The same for all pages of one visit',
  is_start TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = first page of the visit',
  page VARCHAR(200) NOT NULL DEFAULT '',
  lang CHAR(2) NOT NULL DEFAULT 'en',
  source VARCHAR(60) NOT NULL DEFAULT 'direct',
  device VARCHAR(10) NOT NULL DEFAULT 'phone',
  zone VARCHAR(40) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY idx_visits_when (created_at),
  KEY idx_visits_visitor (visitor, created_at),
  KEY idx_visits_visit (visit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  skey VARCHAR(80) NOT NULL PRIMARY KEY,
  svalue MEDIUMTEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wording changed in the admin (buttons, headings, labels). Defaults live in /lang.
CREATE TABLE translations (
  tkey VARCHAR(80) NOT NULL PRIMARY KEY,
  text_en TEXT NULL,
  text_sw TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE media (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  path VARCHAR(255) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL DEFAULT '',
  mime VARCHAR(60) NOT NULL DEFAULT '',
  size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
  width INT UNSIGNED NOT NULL DEFAULT 0,
  height INT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_media_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hero_slides (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  image VARCHAR(255) NOT NULL DEFAULT '',
  title_en VARCHAR(190) NOT NULL,
  title_sw VARCHAR(190) NOT NULL DEFAULT '',
  subtitle_en VARCHAR(400) NOT NULL DEFAULT '',
  subtitle_sw VARCHAR(400) NOT NULL DEFAULT '',
  button_text_en VARCHAR(60) NOT NULL DEFAULT '',
  button_text_sw VARCHAR(60) NOT NULL DEFAULT '',
  button_link VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_slide_order (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE scriptures (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reference_en VARCHAR(80) NOT NULL,
  reference_sw VARCHAR(80) NOT NULL DEFAULT '',
  text_en TEXT NOT NULL,
  text_sw TEXT NULL,
  show_date DATE NULL COMMENT 'Optional: show on this exact day',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_scripture_date (show_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL UNIQUE,
  title_en VARCHAR(190) NOT NULL,
  title_sw VARCHAR(190) NOT NULL DEFAULT '',
  body_en MEDIUMTEXT NULL,
  body_sw MEDIUMTEXT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE leaders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  role_en VARCHAR(120) NOT NULL DEFAULT '',
  role_sw VARCHAR(120) NOT NULL DEFAULT '',
  bio_en TEXT NULL,
  bio_sw TEXT NULL,
  photo VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_leader_order (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services_timetable (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  day_of_week TINYINT UNSIGNED NOT NULL COMMENT '1 = Monday ... 7 = Sunday',
  name_en VARCHAR(120) NOT NULL,
  name_sw VARCHAR(120) NOT NULL DEFAULT '',
  start_time TIME NULL COMMENT 'Empty = time to be confirmed',
  end_time TIME NULL,
  time_text_en VARCHAR(120) NOT NULL DEFAULT '' COMMENT 'Shown when start_time is empty, such as After the Prayer Service',
  time_text_sw VARCHAR(120) NOT NULL DEFAULT '',
  link VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Where the time leads to, such as the zones',
  description_en TEXT NULL,
  description_sw TEXT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_service_day (is_active, day_of_week, start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE zones (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  place VARCHAR(120) NOT NULL DEFAULT '',
  start_time TIME NULL COMMENT 'On Thursday. Empty = not shown',
  end_time TIME NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE zone_ushers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  zone_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Name and number are public only when 1',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_usher_zone (zone_id, sort_order),
  CONSTRAINT fk_usher_zone FOREIGN KEY (zone_id) REFERENCES zones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE special_services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('extra','instead','change','cancel') NOT NULL DEFAULT 'extra' COMMENT 'What happens to the normal timetable on these dates',
  service_id INT UNSIGNED NULL COMMENT 'For change and cancel. Empty = all services',
  name_en VARCHAR(120) NOT NULL,
  name_sw VARCHAR(120) NOT NULL DEFAULT '',
  date_from DATE NOT NULL,
  date_to DATE NULL COMMENT 'Empty = one day',
  start_time TIME NULL,
  end_time TIME NULL COMMENT 'Earlier than the start = ends after midnight',
  note_en TEXT NULL,
  note_sw TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_special_dates (is_active, date_from, date_to),
  CONSTRAINT fk_special_service FOREIGN KEY (service_id) REFERENCES services_timetable (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ministries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(150) NOT NULL UNIQUE,
  name_en VARCHAR(120) NOT NULL,
  name_sw VARCHAR(120) NOT NULL DEFAULT '',
  summary_en VARCHAR(300) NOT NULL DEFAULT '',
  summary_sw VARCHAR(300) NOT NULL DEFAULT '',
  body_en MEDIUMTEXT NULL,
  body_sw MEDIUMTEXT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  leader_name VARCHAR(120) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_ministry_order (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sermons (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(150) NOT NULL UNIQUE,
  title_en VARCHAR(190) NOT NULL,
  title_sw VARCHAR(190) NOT NULL DEFAULT '',
  preacher VARCHAR(120) NOT NULL DEFAULT '',
  series VARCHAR(120) NOT NULL DEFAULT '',
  sermon_date DATE NOT NULL,
  youtube_url VARCHAR(255) NOT NULL,
  description_en TEXT NULL,
  description_sw TEXT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_sermon_date (status, sermon_date),
  KEY idx_sermon_series (series)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type ENUM('news','article') NOT NULL DEFAULT 'news',
  slug VARCHAR(120) NOT NULL,
  name_en VARCHAR(120) NOT NULL,
  name_sw VARCHAR(120) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_category (type, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  title_en VARCHAR(190) NOT NULL,
  title_sw VARCHAR(190) NOT NULL DEFAULT '',
  excerpt_en VARCHAR(400) NOT NULL DEFAULT '',
  excerpt_sw VARCHAR(400) NOT NULL DEFAULT '',
  body_en MEDIUMTEXT NULL,
  body_sw MEDIUMTEXT NULL,
  cover_image VARCHAR(255) NOT NULL DEFAULT '',
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  published_at DATETIME NOT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  seo_title VARCHAR(190) NOT NULL DEFAULT '',
  seo_description VARCHAR(300) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_news_pub (status, published_at),
  CONSTRAINT fk_news_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE articles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  title_en VARCHAR(190) NOT NULL,
  title_sw VARCHAR(190) NOT NULL DEFAULT '',
  excerpt_en VARCHAR(400) NOT NULL DEFAULT '',
  excerpt_sw VARCHAR(400) NOT NULL DEFAULT '',
  body_en MEDIUMTEXT NULL,
  body_sw MEDIUMTEXT NULL,
  cover_image VARCHAR(255) NOT NULL DEFAULT '',
  by_pastor TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = written by the senior pastor',
  author_name VARCHAR(120) NOT NULL DEFAULT '',
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  published_at DATETIME NOT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  seo_title VARCHAR(190) NOT NULL DEFAULT '',
  seo_description VARCHAR(300) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_article_pub (status, published_at),
  CONSTRAINT fk_article_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE books (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title_en VARCHAR(190) NOT NULL,
  title_sw VARCHAR(190) NOT NULL DEFAULT '',
  author VARCHAR(120) NOT NULL DEFAULT '',
  description_en TEXT NULL,
  description_sw TEXT NULL,
  cover_image VARCHAR(255) NOT NULL DEFAULT '',
  price_tzs INT UNSIGNED NULL COMMENT '0 = free, empty = ask for price',
  pdf_file VARCHAR(255) NOT NULL DEFAULT '',
  external_url VARCHAR(255) NOT NULL DEFAULT '',
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_book_order (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(150) NOT NULL UNIQUE,
  title_en VARCHAR(190) NOT NULL,
  title_sw VARCHAR(190) NOT NULL DEFAULT '',
  description_en MEDIUMTEXT NULL,
  description_sw MEDIUMTEXT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  venue VARCHAR(190) NOT NULL DEFAULT '',
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_event_start (status, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gallery_albums (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(150) NOT NULL UNIQUE,
  title_en VARCHAR(190) NOT NULL,
  title_sw VARCHAR(190) NOT NULL DEFAULT '',
  description_en TEXT NULL,
  description_sw TEXT NULL,
  cover_image VARCHAR(255) NOT NULL DEFAULT '',
  album_date DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gallery_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  album_id INT UNSIGNED NOT NULL,
  image VARCHAR(255) NOT NULL,
  caption_en VARCHAR(255) NOT NULL DEFAULT '',
  caption_sw VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_gallery_order (album_id, sort_order),
  CONSTRAINT fk_gallery_album FOREIGN KEY (album_id) REFERENCES gallery_albums(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------ sent by visitors
CREATE TABLE prayer_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  request TEXT NOT NULL,
  is_confidential TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('new','read','prayed') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_prayer_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE testimonies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  location VARCHAR(120) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_testimony_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  subject VARCHAR(190) NOT NULL DEFAULT '',
  message TEXT NOT NULL,
  status ENUM('new','read') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_message_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscribers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  lang CHAR(2) NOT NULL DEFAULT 'en',
  token CHAR(32) NOT NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE appointment_types (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name_en VARCHAR(120) NOT NULL,
  name_sw VARCHAR(120) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- told_at: when the office said that the visitor has been told
CREATE TABLE appointments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type_en VARCHAR(120) NOT NULL,
  type_sw VARCHAR(120) NOT NULL DEFAULT '',
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  contact_by ENUM('whatsapp','call','sms','email') NOT NULL DEFAULT 'whatsapp',
  prefer_date DATE NOT NULL,
  prefer_part ENUM('any','morning','afternoon','evening') NOT NULL DEFAULT 'any',
  area VARCHAR(190) NOT NULL DEFAULT '',
  details TEXT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'en',
  status ENUM('new','confirmed','declined','done') NOT NULL DEFAULT 'new',
  meet_at DATETIME NULL,
  place VARCHAR(190) NOT NULL DEFAULT '',
  moved TINYINT(1) NOT NULL DEFAULT 0,
  office_note TEXT NULL,
  told_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_appointment_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- =====================================================================
--  STARTING CONTENT
-- =====================================================================

INSERT INTO roles (id, slug, name, description) VALUES
  (1, 'super', 'Super Admin', 'Everything, including settings, users, prayer requests and messages'),
  (2, 'editor', 'Editor', 'Website content only'),
  (3, 'media', 'Media', 'Sermons, gallery and images only');

-- No password on purpose: the first one comes from ADMIN_EMAIL and ADMIN_PASSWORD in .env, and must be changed at the first sign-in
INSERT INTO users (id, role_id, name, email, password_hash, must_change_password) VALUES
  (1, 1, 'TCRIC Administrator', 'admin@tcric.local', '', 1);

-- Site settings (Admin > Settings)
INSERT INTO settings (skey, svalue) VALUES
  ('church_name', 'The City of Refuge International Church'),
  ('church_short', 'TCRIC'),
  ('tagline_en', 'A city of refuge in Msasani'),
  ('tagline_sw', 'Mji wa Makimbilio, Msasani'),
  ('affiliation_en', 'Under Tanzania Assemblies of God (TAG)'),
  ('affiliation_sw', 'Chini ya Tanzania Assemblies of God (TAG)'),
  ('default_lang', 'en'),
  ('phone', '+255 718 164 850'),
  ('whatsapp', '255718164850'),
  ('email', 'info@tcricmsasani.co.tz'),
  ('notify_email', ''),
  ('bank_name', 'Maendeleo Bank'),
  ('bank_account', '027250966021'),
  ('bank_holder', 'The City of Refuge Msasani'),
  ('bank_logo', 'assets/img/maendeleo-bank.svg'),
  ('address_en', 'Msasani, opposite CCBRT Hospital, Dar es Salaam, Tanzania'),
  ('address_sw', 'Msasani, mkabala na Hospitali ya CCBRT, Dar es Salaam, Tanzania'),
  ('map_embed', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1980!2d39.2680164!3d-6.7694263!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x185c4d7542d11e3d%3A0x3028f9cd8a5aa7ba!2sTHE%20CITY%20OF%20REFUGE%20INTERNATIONAL%20CHURCH%20(TCRIC)!5e0!3m2!1sen!2stz'),
  ('map_link', 'https://www.google.com/maps/search/?api=1&query=The+City+of+Refuge+International+Church+(TCRIC)+67J9%2B566+Dar+es+Salaam'),
  ('social_youtube', 'https://www.youtube.com/@makimbiliotv1'),
  ('social_tiktok', 'https://www.tiktok.com/@tcric_onlinetv'),
  ('social_instagram', 'https://www.instagram.com/tcric_onlinetv'),
  ('social_facebook', 'https://www.facebook.com/share/1E8desSRu7/'),
  ('social_handle', 'tcric_onlinetv'),
  ('site_logo', 'assets/img/logo.svg'),
  ('site_logo_light', ''),
  ('site_logo_dark', 'assets/img/logo-dark.svg'),
  ('site_logo_png', 'assets/img/logo-512.png'),
  ('favicon', ''),
  ('og_image', 'assets/img/og-default.jpg'),
  ('logo_header_px', '84'),
  ('logo_hero_px', '200'),
  ('visits_on', '1'),
  ('color_primary', '#c0142f'),
  ('color_accent', '#ff5a6a'),
  ('color_dark', '#050304'),
  ('color_light', '#f3f3f3'),
  ('pastor_photo', 'assets/img/pastor-and-wife.jpg'),
  ('pastor_photo_text_en', 'Pastor Paschal Mande and his wife'),
  ('pastor_photo_text_sw', 'Mchungaji Paschal Mande na mkewe'),
  ('pastor_name', 'Pastor Paschal Mande'),
  ('pastor_title_en', 'Senior Pastor'),
  ('pastor_title_sw', 'Mchungaji Kiongozi'),
  ('pastor_welcome_en', 'Welcome to The City of Refuge International Church! It is our joy to welcome you to our church family. Inspired by the biblical meaning of a city of refuge, we desire to be a place where everyone can find hope, experience God''s love and grow in faith.\nWhether you have been walking with Christ for many years or are visiting a church for the first time, there is a place for you here. We invite you to worship with us, grow in God''s Word and become part of our church family.'),
  ('pastor_welcome_sw', 'Karibu katika The City of Refuge International Church! Tunafurahi kukukaribisha katika familia yetu ya kanisa. Kwa kuzingatia maana ya kibiblia ya mji wa makimbilio, tunatamani kuwa mahali ambapo kila mtu anaweza kupata tumaini, kuujua upendo wa Mungu na kukua katika imani.\nIwe umekuwa ukimfuata Kristo kwa miaka mingi au unatembelea kanisa kwa mara ya kwanza, una nafasi yako hapa. Tunakukaribisha kuabudu pamoja nasi, kukua katika Neno la Mungu na kuwa sehemu ya familia yetu ya kanisa.'),
  ('pastor_bio_en', '<p>Pastor Paschal Mande is the Senior Pastor of The City of Refuge International Church (TCRIC) in Msasani, Dar es Salaam.</p>'),
  ('pastor_bio_sw', '<p>Mchungaji Paschal Mande ni Mchungaji Kiongozi wa The City of Refuge International Church (TCRIC), Msasani, Dar es Salaam.</p>'),
  ('home_show_countdown', '1'),
  ('home_show_welcome', '1'),
  ('home_show_timetable', '1'),
  ('home_show_ministries', '1'),
  ('home_show_sermon', '1'),
  ('home_show_news', '0'),
  ('home_show_events', '1'),
  ('home_show_scripture', '1'),
  ('home_show_books', '0'),
  ('home_show_testimonies', '1'),
  ('home_show_prayer', '1'),
  ('home_show_app', '0'),
  ('online_prayer_show', '1'),
  ('online_prayer_link', 'https://meet.google.com/pjc-rsau-dpt'),
  ('online_prayer_when_en', 'Every morning, 5:00 AM – 6:00 AM\nEvery afternoon, 12:00 noon – 1:00 PM\nEvery night, 9:00 PM – 10:00 PM'),
  ('online_prayer_when_sw', 'Kila asubuhi, saa 11:00 – 12:00\nKila mchana, saa 6:00 – 7:00\nKila usiku, saa 3:00 – 4:00'),
  ('home_show_social', '0'),
  ('update_layout', '1'),
  ('home_show_contact', '1'),
  ('home_prayer_image', 'https://images.unsplash.com/photo-1543525238-54e3d131f7ca?auto=format&fit=crop&q=75&w=1600'),
  ('home_scripture_image', 'https://images.unsplash.com/photo-1533001236066-0d375adf514e?auto=format&fit=crop&q=75&w=1600'),
  ('live_image', 'https://images.unsplash.com/photo-1665391222532-9940e1a75660?auto=format&fit=crop&q=75&w=1600'),
  ('footer_text_en', 'A Christ-centred church family in Msasani, committed to sharing God''s Word, nurturing faith, building meaningful relationships and serving our community.'),
  ('footer_text_sw', 'Familia ya kanisa linalomweka Kristo kuwa kiini cha huduma zake, lililopo Msasani na lililojikita katika kuhubiri Neno la Mungu, kukuza imani, kujenga mahusiano yenye maana na kuitumikia jamii.'),
  ('seo_title_en', 'TCRIC Msasani | TAG Church in Dar es Salaam'),
  ('seo_title_sw', 'Mji wa Makimbilio TAG Msasani | Dar es Salaam'),
  ('seo_description_en', 'The City of Refuge International Church (TCRIC) is a church in Msasani, Dar es Salaam, led by Pastor Paschal Mande. Join us on Sunday at 7:00 AM or 10:00 AM.'),
  ('seo_description_sw', 'TCRIC Msasani (Mji wa Makimbilio) ni kanisa la Dar es Salaam linaloongozwa na Mchungaji Paschal Mande. Karibu Jumapili saa 1:00 au saa 4:00 asubuhi.');

INSERT INTO hero_slides (image, title_en, title_sw, subtitle_en, subtitle_sw, button_text_en, button_text_sw, button_link, sort_order) VALUES
  ('https://images.unsplash.com/photo-1756136836696-0e3374ebfbac?auto=format&fit=crop&q=75&w=1600', 'Find Refuge in God. Grow in Faith. Live His Purpose.', 'Pata Kimbilio kwa Mungu. Imarika katika Imani. Ishi Kusudi Lake.', 'God is our refuge and strength. Wherever you are in life''s journey, you are welcome to worship with us, grow in faith and experience the love and presence of God.', 'Mungu ndiye kimbilio letu na nguvu zetu. Haijalishi uko katika hatua gani ya maisha yako, unakaribishwa kuabudu pamoja nasi, kukua katika imani na kuufahamu upendo na uwepo wa Mungu.', 'Plan Your Visit', 'Panga Ziara Yako', 'contact', 1),
  ('https://images.unsplash.com/photo-1639254241780-09c10527eb37?auto=format&fit=crop&q=75&w=1600', 'Join Us for Worship Every Sunday', 'Jiunge Nasi Katika Ibada Kila Jumapili', 'First Service: 7:00 AM – 9:00 AM. Second Service: 10:00 AM – 1:00 PM.', 'Ibada ya Kwanza: Saa 1:00 – 3:00 asubuhi. Ibada ya Pili: Saa 4:00 asubuhi – 7:00 mchana.', 'See Service Times', 'Tazama Ratiba za Ibada', 'services', 2),
  ('https://images.unsplash.com/photo-1538599365559-9da0c902715a?auto=format&fit=crop&q=75&w=1600', 'You Are Not Alone', 'Hauko Peke Yako', 'Share your prayer request with us, and our prayer team will stand with you in prayer.', 'Tushirikishe ombi lako la maombi, nasi tutasimama nawe katika maombi.', 'Share Your Prayer Request', 'Tushirikishe Ombi Lako', 'prayer', 3);

-- Scripture of the day: English is the King James Version, Kiswahili is the Swahili Union Version
INSERT INTO scriptures (reference_en, reference_sw, text_en, text_sw) VALUES
  ('Psalm 46:1', 'Zaburi 46:1', 'God is our refuge and strength, a very present help in trouble.', 'Mungu kwetu sisi ni kimbilio na nguvu, msaada utakaoonekana tele wakati wa mateso.'),
  ('Proverbs 18:10', 'Mithali 18:10', 'The name of the LORD is a strong tower: the righteous runneth into it, and is safe.', 'Jina la BWANA ni ngome imara; mwenye haki huikimbilia, akawa salama.'),
  ('Psalm 91:2', 'Zaburi 91:2', 'I will say of the LORD, He is my refuge and my fortress: my God; in him will I trust.', 'Nitasema, BWANA ndiye kimbilio langu na ngome yangu, Mungu wangu nitakayemtumaini.'),
  ('Matthew 11:28', 'Mathayo 11:28', 'Come unto me, all ye that labour and are heavy laden, and I will give you rest.', 'Njoni kwangu, ninyi nyote msumbukao na wenye kulemewa na mizigo, nami nitawapumzisha.'),
  ('Nahum 1:7', 'Nahumu 1:7', 'The LORD is good, a strong hold in the day of trouble; and he knoweth them that trust in him.', 'BWANA ni mwema, ni ngome siku ya taabu; naye huwajua hao wamkimbiliao.'),
  ('Psalm 62:8', 'Zaburi 62:8', 'Trust in him at all times; ye people, pour out your heart before him: God is a refuge for us.', 'Enyi watu, mtumainini sikuzote, ifunueni mioyo yenu mbele zake; Mungu ndiye kimbilio letu.'),
  ('John 3:16', 'Yohana 3:16', 'For God so loved the world, that he gave his only begotten Son, that whosoever believeth in him should not perish, but have everlasting life.', 'Kwa maana jinsi hii Mungu aliupenda ulimwengu, hata akamtoa Mwanawe pekee, ili kila mtu amwaminiye asipotee, bali awe na uzima wa milele.');

INSERT INTO pages (slug, title_en, title_sw, body_en, body_sw, image) VALUES
  ('history', 'Our Story', 'Historia Yetu', '<p>The City of Refuge International Church (TCRIC) is a Christian church family located in Msasani, Dar es Salaam, opposite CCBRT Hospital. Led by Pastor Paschal Mande, we are part of Tanzania Assemblies of God (TAG).</p><p>Our name is inspired by the biblical cities of refuge, which provided a place of safety and protection for those in need. In the same spirit, we seek to be a place where people from all walks of life can encounter God, find hope, experience restoration and grow in their relationship with Jesus Christ.</p>', '<p>The City of Refuge International Church (TCRIC) ni familia ya waamini wa Kikristo iliyopo Msasani, Dar es Salaam, mkabala na Hospitali ya CCBRT. Chini ya uongozi wa Mchungaji Paschal Mande, kanisa letu ni sehemu ya Tanzania Assemblies of God (TAG).</p><p>Jina letu limetokana na miji ya makimbilio inayotajwa katika Biblia, ambayo ilikuwa mahali pa usalama na ulinzi kwa watu waliokuwa na uhitaji. Kwa kuzingatia maana hiyo, tunalenga kuwa mahali ambapo watu wa rika na hali mbalimbali za maisha wanaweza kukutana na Mungu, kupata tumaini, kufanywa upya na kukua katika uhusiano wao na Yesu Kristo.</p>', ''),
  ('vision', 'Our Vision', 'Maono Yetu', '<p>To be a city of refuge where people from every background encounter God, experience restoration and become devoted disciples of Jesus Christ.</p>', '<p>Kuwa mji wa makimbilio ambapo watu wa hali mbalimbali wanakutana na Mungu, wanapata uponyaji na urejesho, na kuwa wanafunzi waaminifu wa Yesu Kristo.</p>', ''),
  ('mission', 'Our Mission', 'Utume Wetu', '<p>To proclaim the Gospel, teach God''s Word, cultivate a life of prayer and serve our community in Msasani and beyond.</p>', '<p>Kuhubiri Injili, kufundisha Neno la Mungu, kuimarisha maisha ya maombi na kuitumikia jamii yetu ya Msasani na maeneo mengine.</p>', ''),
  ('beliefs', 'What we believe', 'Tunachokiamini', '<p>The Bible is the foundation of our faith and the ultimate authority for our Christian beliefs and conduct. This statement is the basis of our fellowship (1 Cor. 1:10; Acts 2:42). Our statement of faith is grounded in the teachings of Scripture and expressed through the following sixteen foundational beliefs.</p><h3>Foundation 1: The Inspired Scriptures</h3><p>We believe that all the Scriptures of the Old Testament and the New Testament are truly inspired by God and are God''s revelation to mankind, the final authority of faith (2 Tim. 3:15-17; 1 Thess. 2:13; 2 Pet. 1:2).</p><h3>Foundation 2: The One Living and True God</h3><p>We believe that the one and only living and true God has revealed Himself as the eternal “I AM”, the Creator of heaven and earth and the Redeemer of the world and of mankind. He has further revealed Himself in relationship and fellowship as Father, Son and Holy Spirit (Deut. 6:4; Isa. 43:10,11; Matt. 28:19; Luke 3:22).</p><h3>Foundation 3: The Deity of the Lord Jesus</h3><p>We believe that the Lord Jesus Christ is the Son of God and has all the attributes of deity (John 1:1; 8:58; Isa. 9:6; 1 John 5:20). The Scriptures declare:</p><ol><li>His virgin birth (Matt. 1:23; Luke 1:31-35).</li><li>His sinless life (Heb. 7:26; 1 Pet. 2:22).</li><li>His miracles (Acts 2:22; 10:38).</li><li>His atoning work on the cross (1 Cor. 15:3; 2 Cor. 5:21).</li><li>His bodily resurrection from the dead (Matt. 28:6; Luke 24:39; 1 Cor. 15:4).</li><li>His exaltation to the right hand of God (Acts 1:9, 11; 2:33; Phil. 2:9-11; Heb. 1:3).</li></ol><h3>Foundation 4: The Fall of Man</h3><p>We believe that man was created in the image of God, good and upright, for God said: “Let us make man in our image, after our likeness”. Yet man, by his own willing disobedience, fell, and so brought on himself not only physical death but also spiritual death, which is separation from God (Gen. 1:26, 27; 2:17; 3:6; Rom. 5:12-19).</p><h3>Foundation 5: The Salvation of Man</h3><p>We believe that man''s only hope of redemption is through the shed blood of Jesus Christ, the Son of God.</p><p><strong>Conditions of salvation:</strong> We believe that salvation is received through repentance toward God and faith in the Lord Jesus Christ. Through the washing of renewal and new birth by the Holy Spirit, being justified by grace through faith, man becomes an heir of God according to the hope of eternal life (Luke 24:47; John 3:3; Rom. 10:13-15; Eph. 2:8; Titus 2:11; 3:5-17).</p><p><strong>Evidence of salvation:</strong> We believe that the inward evidence of salvation is the direct witness of the Holy Spirit (Rom. 8:16). The outward evidence to all people is righteousness and true holiness (Eph. 4:24; Titus 2:12).</p><h3>Foundation 6: The Ordinances of the Church</h3><p><strong>Baptism in water:</strong> We believe that the ordinance of baptism by immersion is given in the Scriptures. All who repent and believe in Christ as Saviour and Lord may be baptised. In this way they declare to the world that they have died with Christ and have also been raised with Him to walk in newness of life (Matt. 28:19; Mark 16:6; Acts 10:47, 48; Rom. 6:4).</p><p><strong>Holy Communion:</strong> We believe that the Lord''s Supper, made up of bread and the fruit of the vine, is a symbol that expresses our sharing in the divine nature of our Lord Jesus Christ (2 Pet. 1:4). It is a memorial of His suffering and death (1 Cor. 11:26), and is required of all believers until He comes.</p><h3>Foundation 7: The Baptism of the Holy Spirit</h3><p>We believe that all believers are entitled to seek, and should seek, the promise of the Father, that is, the baptism of the Holy Spirit, according to the command of our Lord Jesus Christ. This was the normal experience of all in the early Christian church. With this baptism comes power from on high for a life of service, and the giving of gifts and their use in ministry (Luke 24:49; Acts 1:4, 8; 1 Cor. 12:1-31).</p><p>This experience is quite distinct from the experience of the new birth, though in keeping with it (Acts 8:12-17; 10:44-46; 11:14-16; 15:7-9). With the baptism in the Holy Spirit come other experiences, such as being filled to overflowing with the Holy Spirit (Acts 2:43; Heb. 12:28), a deeper devotion to God and dedication to His work (Acts 2:42), and a more active love for Christ, for His Word and for the lost (Mark 16:20).</p><h3>Foundation 8: The Evidence of the Baptism in the Holy Spirit</h3><p>We believe that the baptism of believers in the Holy Spirit is witnessed by the outward physical sign of speaking in other tongues as the Spirit of God gives them utterance (Acts 2:4). This speaking in tongues is the same as the gift of various kinds of tongues (1 Cor. 12:4-10, 28), though it differs in purpose and use.</p><h3>Foundation 9: Sanctification</h3><p>We believe that sanctification is an act of being separated from what is evil and of dedicating oneself to God (Rom. 12:1, 2; 1 Thess. 5:23; Heb. 13:12). The Scriptures teach us about a life of holiness, without which no one will see God (Heb. 12:12-14). By the power of the Holy Spirit we are able to obey the command: “Be holy, as I am holy” (1 Pet. 1:15, 16).</p><p>Sanctification becomes real in the believer by recognising and understanding their identification with Christ in His death and resurrection, by faith counting themselves always to be in that union, and by continually yielding every part of the body to the rule of the Holy Spirit (Rom. 6:1-11, 13; 8:12, 13; Gal. 2:20; Phil. 2:12, 13; 1 Pet. 1:15).</p><h3>Foundation 10: The Church</h3><p>We believe that the Church is the body of Christ, the dwelling place of God through the Spirit, with divine appointments for the fulfilment of its great task. Every believer born of the Spirit is an essential part of the Church, which is the assembly of the firstborn whose names are written in heaven (Eph. 1:22, 23; 2:22; Heb. 12:23).</p><h3>Foundation 11: The Ministry</h3><p>We believe that the divine ministry and the service ordered by the Scriptures were given by our Lord for five purposes:</p><ol><li>Witnessing to the world (Mark 16:15);</li><li>Building up the body of Christ (Eph. 4:11-13);</li><li>Worship (John 4:23-24);</li><li>Service (1 Cor. 12; Rom. 12);</li><li>Fellowship (Acts 2:42-46).</li></ol><h3>Foundation 12: Divine Healing</h3><p>We believe that divine healing is an essential part of the gospel. Deliverance from sickness and from every kind of bondage is the right of everyone who believes (Isa. 53:4, 5; Matt. 8:16, 17; James 5:14-16).</p><h3>Foundation 13: The Blessed Hope</h3><p>We believe that the resurrection of those who have fallen asleep in Christ, and their being caught up together with those who are alive and remain until the coming of the Lord, is the blessed and great hope of the Church (1 Thess. 4:16, 17; Rom. 8:23; Titus 2:13; 1 Cor. 15:51, 52).</p><h3>Foundation 14: The Thousand-Year Reign of Christ</h3><p>We believe that the second coming of Christ includes the catching up of the saints, which is the blessed hope, followed by the visible return of Christ with His saints to reign here on earth for one thousand years (Zech. 14:5; Matt. 24:27, 30; Rev. 1:7; 19:11-14; 20:1-6). This thousand-year reign will bring salvation to Israel as a nation (Ezek. 37:21, 22; Zeph. 3:19; Ps. 72:3-8; Mic. 4:3, 4).</p><h3>Foundation 15: The Final Judgement</h3><p>We believe that there will be a final judgement in which the wicked dead will be raised and judged according to their works. Whoever is not found written in the Book of Life, together with Satan and his angels, the beast and the false prophet, will be cast into everlasting punishment in the lake that burns with fire and brimstone, which is the second death (Matt. 25:46; Mark 9:43-48; Rev. 19:20; 20:11-15; 21:8).</p><h3>Foundation 16: The New Heavens and the New Earth</h3><p>According to His promise, we look for new heavens and a new earth in which righteousness dwells (2 Pet. 3:13; Rev. 21 and 22).</p>', '<p>Biblia ndiyo msingi wa imani yetu na mamlaka ya mwisho katika mafundisho na mwenendo wetu wa Kikristo. Tamko hili ndilo msingi wa ushirika wetu (1Kor. 1:10; Mdo. 2:42). Msimamo wetu wa imani umejengwa katika mafundisho ya Maandiko Matakatifu na unaelezwa kupitia misingi kumi na sita ifuatayo.</p><h3>Msingi wa 1: Maandiko Yaliyovuviwa</h3><p>Tunaamini kwamba Maandiko yote ya Agano la Kale na yale ya Agano Jipya yamevuviwa kihalisi na Mungu na ni Ufunuo wa Mungu kwa mwanadamu, ni mamlaka ya mwisho ya imani (2Tim. 3:15-17; 1The. 2:13; 2Pet. 1:2).</p><h3>Msingi wa 2: Mungu Mmoja aliye Hai na wa Kweli</h3><p>Tunaamini kwamba Mungu mmoja tu aliye hai na wa kweli amekwisha kujifunua mwenyewe kama “MIMI NIKO” wa milele, muumbaji wa mbingu na nchi na Mkombozi wa Ulimwengu na Wanadamu. Yeye pia amejifunua zaidi kama mwenye kufuata mwenendo na ushirikiano na uhusiano katika Baba, Mwana na Roho Mtakatifu (Kumb. 6:4; Isa. 43:10,11; Mat. 28:19; Lk. 3:22).</p><h3>Msingi wa 3: Uungu wa Bwana Yesu</h3><p>Tunaamini kwamba Bwana Yesu Kristo ni Mwana wa Mungu na ana sifa zote za Uungu (Yoh. 1:1; 8:58; Isa. 9:6; 1Yoh. 5:20). Maandiko yanatangaza:</p><ol><li>Kuzaliwa kwake na bikira (Mt. 1:23; Lk. 1:31-35).</li><li>Maisha yake yasiyo na dhambi (Ebr. 7:26; 1Pet. 2:22).</li><li>Miujiza yake (Mdo. 2:22, 10:38).</li><li>Kazi yake ya malipizi juu ya msalaba (1Kor. 15:3, 2Kor. 5:21).</li><li>Ufufuo wake kimwili kutoka katika wafu (Mt. 28:6; Lk. 24:39, 1Kor. 15:4).</li><li>Kutukuzwa kwake kwenye mkono wa kuume wa Mungu (Mdo. 1:9; 11; 2:33; Fil. 2:9-11; Ebr. 1:3).</li></ol><h3>Msingi wa 4: Anguko la Mwanadamu</h3><p>Tunaamini kwamba mwanadamu aliumbwa kwa mfano wa Mungu akiwa mzuri na mwema, maana Mungu alisema: “Na tufanye mtu kwa mfano wetu, kwa sura yetu”. Hata hivyo mwanadamu kwa uasi wa hiari yake mwenyewe alianguka na kwa njia hiyo akajiletea mauti siyo ya kimwili tu, bali pia mauti ya kiroho ambayo ni kutengwa na Mungu (Mwa. 1:26, 27; 2:17; 3:6; Rum. 5:12-19).</p><h3>Msingi wa 5: Wokovu wa Mwanadamu</h3><p>Tunaamini kwamba tumaini la pekee la mwanadamu la ukombozi ni kwa njia ya damu ya Yesu Kristo, mwana wa Mungu iliyomwagika.</p><p><strong>Masharti ya Wokovu:</strong> Tunaamini kwamba wokovu hupatikana kwa njia ya toba mbele za Mungu na imani kwa Bwana Yesu Kristo. Kwa kuoshwa kwa kufanywa upya na kuzaliwa mara ya pili kwa njia ya Roho Mtakatifu, kuhesabiwa haki kwa neema kwa njia ya imani, mwanadamu hufanyika mrithi wa Mungu kulingana na tumaini la uzima wa milele (Lk. 24:47; Yoh. 3:3; Rum. 10:13-15; Efe. 2:8; Tito 2:11; 3:5-17).</p><p><strong>Ushahidi wa Wokovu:</strong> Tunaamini kwamba ushahidi wa wokovu ulio wa ndani ni ushuhuda wa moja kwa moja wa Roho Mtakatifu (Rum. 8:16). Ushahidi wa nje kwa watu wote ni ya haki na utakatifu wa kweli (Efe. 4:24; Tito 2:12).</p><h3>Msingi wa 6: Maagizo ya Kanisa</h3><p><strong>Ubatizo katika Maji Mengi:</strong> Tunaamini juu ya agizo la ubatizo wa kuzamisha linatolewa katika Maandiko. Wote wanaotubu na kumwamini Kristo kama Mwokozi na Bwana wanaweza kubatizwa. Kwa njia hiyo, wanautangazia ulimwengu kwamba wao wamekufa pamoja na Kristo na pia kwamba wao wamefufuliwa pamoja naye ili kuenenda katika upya wa uzima (Mt. 28:19, Mk. 16:6; Mdo. 10:47, 48; Rum. 6:4).</p><p><strong>Ushirika Mtakatifu:</strong> Tunaamini juu ya meza ya Bwana ambayo ina mkate na matunda ya mzabibu ni mfano wa kuelezea ushirika wetu wa asili ya ki-Mungu na Bwana wetu Yesu Kristo (2Pet. 1:4). Ni kumbukumbu ya mateso yake na kifo chake (1Kor. 11:26) na ni sharti kwa waamini wote hata ajapo.</p><h3>Msingi wa 7: Ubatizo wa Roho Mtakatifu</h3><p>Tunaamini kwamba waamini wote wanatakiwa na wanayo haki ya kutafuta ahadi ya baba, yaani ubatizo wa Roho Mtakatifu, kulingana na agizo la Bwana wetu Yesu Kristo. Huu ulikuwa ni ujuzi wa kawaida kwa wote waliokuwemo katika kanisa la mwanzo la Kikristo. Pamoja na huo ubatizo huja uwezo kutoka kule juu kwa ajili ya maisha ya utumishi, na kutolewa kwa karama pamoja na matumizi yake katika huduma (Lk. 24:49; Mdo. 1:4; 8; 1Kor. 12:1-31).</p><p>Ujuzi huu ni tofauti kabisa ingawa unalingana na ujuzi wa kuzaliwa upya (Mdo. 8:12-17; 10:44-46; 11:14-16; 15:7-9). Pamoja na ujuzi huo wa ubatizo katika Roho Mtakatifu kunakuja ujuzi mwingine kama kujazwa mpaka kufurika kwa Roho Mtakatifu (Mdo. 2:43, Ebr. 12:28), kujitoa kwa hali ya juu kwa ajili ya Mungu na kujiweka wakfu kwa ajili ya kazi yake (Mdo. 2:42), pamoja na upendo wenye vitendo zaidi kwa Kristo na kwa Neno lake na kwa wanaopotea (Mk. 16:20).</p><h3>Msingi wa 8: Ushahidi wa Ubatizo katika Roho Mtakatifu</h3><p>Tunaamini kwamba ubatizo wa waamini katika Roho Mtakatifu unashuhudiwa kwa ishara ya nje iliyo ya kimwili ya kunena kwa lugha nyingine kama Roho wa Mungu anavyowajalia hao kutamka (Mdo. 2:4). Huku kusema kwa lugha ni sawa sawa na ile karama ya aina za lugha (1Kor. 12:4-10,28) ingawa ni tofauti katika makusudi na matumizi.</p><h3>Msingi wa 9: Utakaso</h3><p>Tunaamini kwamba utakaso ni tendo la kutengwa na kile kilicho kiovu na kujiweka wakfu kwa ajili ya Mungu (Rum. 12:1,2; 1Thes. 5:23; Ebr. 13:12). Maandiko yanatufundisha juu ya maisha ya utakatifu ambao pasipo huo hakuna mtu atakayemwona Mungu (Ebr. 12:12-14). Kwa uwezo wa Roho Mtakatifu sisi tunao uwezo wa kutii amri ile: “Iweni watakatifu kama mimi nami nilivyo Mtakatifu” (1Pet. 1:15,16).</p><p>Utakaso huwa halisi katika mwamini kwa kugundua na kufahamu utambulisho wake na Kristo katika kifo chake na kufufuka kwake, na kwa imani akijihesabia kila mara kwamba yumo katika muungano huo, na kwa kutoa kila kiungo kila mara kwa utawala wa Roho Mtakatifu (Rum. 6:1-11; 13; 8:12; 13; Gal. 2:20; Filp. 2:12; 13; 1Pet. 1:15).</p><h3>Msingi wa 10: Kanisa</h3><p>Tunaamini kwamba kanisa ni mwili wa Kristo, makao ya Mungu kwa njia ya Roho, lenye vyeo vya ki-Mungu kwa ajili ya utimizo wa kazi yake kuu. Kila mwamini aliyezaliwa kwa Roho ni sehemu muhimu ya kanisa ambalo ni kusanyiko la wazaliwa wa kwanza walioandikwa Mbinguni (Efe. 1:22; 23; 2:22; Ebr. 12:23).</p><h3>Msingi wa 11: Huduma</h3><p>Tunaamini kwamba huduma ya ki-Mungu pamoja na utumishi uliopangwa na maandiko umetolewa na Bwana wetu kwa makusudi matano:</p><ol><li>Kuushuhudia ulimwengu (Mk. 16:15);</li><li>Kujengwa kwa mwili wa Kristo (Efe. 4:11-13);</li><li>Kuabudu (Yh. 4:23-24);</li><li>Utumishi (1Kor. 12; Rum. 12);</li><li>Ushirika (Mdo. 2:42-46).</li></ol><h3>Msingi wa 12: Uponyaji wa Kimungu</h3><p>Tunaamini kwamba uponyaji wa kimungu ni sehemu muhimu ya Injili. Kufunguliwa kutoka magonjwa na vifungo mbalimbali ni haki ya kila anayeamini (Isa. 53:4; 5; Mt. 8:16; 17; Yak. 5:14-16).</p><h3>Msingi wa 13: Tumaini lenye Baraka</h3><p>Tunaamini juu ya ufufuo wa wale ambao wamelala katika Kristo na kunyakuliwa kwao pamoja na wale walio hai waliosalia mpaka wakati wa kuja kwake Bwana ndilo tumaini lenye baraka na lililo kuu la Kanisa (1Thes. 4:16, 17; Rum. 8:23; Tito 2:13; 1Kor. 15:51, 52).</p><h3>Msingi wa 14: Utawala wa Kristo wa miaka Elfu</h3><p>Tunaamini kuja kwa mara ya pili kwa Kristo ni pamoja na kunyakuliwa kwa Watakatifu ambalo ni tumaini lenye baraka, kukifuatiwa na kurudi kwa wazi kwa Kristo pamoja na Watakatifu wake kwa ajili ya kutawala hapa Ulimwenguni kwa muda wa miaka elfu moja (Zek. 14:5; Mt. 24:27; 30; Ufu. 1:7; 19:11-14; 20:1-6). Utawala huu wa miaka elfu moja utaleta wokovu kwa Israeli kama taifa (Eze. 37:21,22; Zef. 3:19, Zab. 72:3-8; Mika 4:3,4).</p><h3>Msingi wa 15: Hukumu ya Mwisho</h3><p>Tunaamini kwamba kutakuwepo na hukumu ya Mwisho ambayo humo wafu waovu watafufuliwa na kuhukumiwa sawa sawa na matendo yao. Yeyote, ambaye hatakutwa ameandikwa katika Kitabu cha Uzima, pamoja na Shetani na malaika zake, mnyama na nabii wa uongo, watatupwa katika adhabu ya milele katika ziwa liwakalo moto na kibiriti, ambayo ni mauti ya pili (Mt. 25:46; Mk. 9:43-48; Ufu. 19:20; 20:11-15; 21:8).</p><h3>Msingi wa 16: Mbingu Mpya na Nchi Mpya</h3><p>Kulingana na ahadi yake, tunatazamia mbingu mpya na nchi mpya ambamo haki yakaa ndani yake (2Pet. 3:13; Ufu. 21 na 22).</p>', 'https://images.unsplash.com/photo-1504052434569-70ad5836ab65?auto=format&fit=crop&q=75&w=1600'),
  ('tag', 'Part of Tanzania Assemblies of God', 'Sehemu ya Tanzania Assemblies of God', '<p>TCRIC is a local church under Tanzania Assemblies of God (TAG), a Pentecostal fellowship of churches across the country. We share its statement of faith and serve under its leadership.</p>', '<p>TCRIC ni kanisa la mahali pamoja lililo chini ya Tanzania Assemblies of God (TAG), ushirika wa makanisa ya Kipentekoste nchini kote. Tunashiriki tamko lake la imani na kutumika chini ya uongozi wake.</p>', 'assets/img/tag-logo.jpg'),
  ('give', 'Giving', 'Kutoa Sadaka', '<h3>Give With a Grateful Heart</h3><p>Your giving supports the ministry of the church and helps us continue serving our congregation and community. We are grateful for every contribution made willingly and cheerfully.</p><h3>How to Give</h3><p>You can present your offering during any worship service or send your contribution through the bank account details on this page.</p><h3>After Making Your Contribution</h3><p>Please send your payment receipt through WhatsApp or email for confirmation. Thank you for your generosity and partnership in God''s work.</p>', '<h3>Toa kwa Moyo wa Shukrani</h3><p>Sadaka na michango yako inasaidia kuendeleza huduma za kanisa na kutuwezesha kuendelea kuwahudumia waamini na jamii inayotuzunguka. Tunathamini kila mchango unaotolewa kwa moyo wa hiari na furaha.</p><h3>Namna ya Kutoa</h3><p>Unaweza kutoa sadaka yako wakati wa ibada yoyote au kutuma mchango wako kupitia taarifa za akaunti ya benki zilizo kwenye ukurasa huu.</p><h3>Baada ya Kutoa Mchango Wako</h3><p>Tafadhali tuma uthibitisho wa malipo kupitia WhatsApp au barua pepe kwa ajili ya uhakiki. Tunakushukuru kwa moyo wako wa ukarimu na kushiriki katika kazi ya Mungu.</p>', 'https://images.unsplash.com/photo-1763355873972-7c8d76b060ea?auto=format&fit=crop&q=75&w=1600');

-- Hidden examples: add the real name and photo, then tick Show on the website
INSERT INTO leaders (name, role_en, role_sw, bio_en, bio_sw, photo, sort_order, is_active) VALUES
  ('Leader name', 'Assistant Pastor', 'Mchungaji Msaidizi', '', '', '', 1, 0),
  ('Leader name', 'Church Secretary', 'Katibu wa Kanisa', '', '', '', 2, 0),
  ('Leader name', 'Church Treasurer', 'Mtunza Hazina', '', '', '', 3, 0);

-- An empty start time shows the time in words instead
INSERT INTO services_timetable (day_of_week, name_en, name_sw, start_time, end_time, description_en, description_sw, sort_order, time_text_en, time_text_sw, link) VALUES
  (1, 'CA''s Youth Fellowship', 'Ushirika wa Vijana – CA''s', '18:00:00', '19:30:00', 'Young people learn about God together, and about everyday life as young Christians.', 'Vijana hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku ya kijana Mkristo.', 1, '', '', ''),
  (2, 'WWK Women''s Fellowship', 'Ushirika wa Wanawake – WWK', '18:00:00', '19:30:00', 'Women learn about God together, and share skills for life: caring for the family, cooking and more.', 'Wanawake hujifunza pamoja kuhusu Mungu, na kushirikishana stadi za maisha: malezi ya familia, mapishi na mengine.', 2, '', '', ''),
  (3, 'Bible Study', 'Mafundisho ya Biblia', '16:00:00', '18:00:00', 'A deeper look at the Bible, with room for questions.', 'Kujifunza Biblia kwa kina, na nafasi ya kuuliza maswali.', 3, '', '', ''),
  (4, 'Zone Fellowship', 'Ushirika wa Kanda', NULL, NULL, 'Fellowship in smaller groups, close to where you live.', 'Ushirika katika vikundi vidogo, karibu na unapoishi.', 4, 'Time depends on your zone', 'Muda hutegemea kanda yako', 'ministries/zones#zones'),
  (5, 'Corporate Prayer Meeting', 'Mkutano wa Pamoja wa Maombi', '16:00:00', '18:00:00', 'We pray together for our families, our church and our nation.', 'Tunaomba pamoja kwa ajili ya familia zetu, kanisa letu na taifa letu.', 5, '', '', ''),
  (7, 'First Worship Service', 'Ibada ya Kwanza', '07:00:00', '09:00:00', 'Sunday worship and preaching of the Word.', 'Ibada ya Jumapili na mahubiri ya Neno.', 6, '', '', ''),
  (7, 'Second Worship Service', 'Ibada ya Pili', '10:00:00', '13:00:00', 'Sunday worship and preaching of the Word.', 'Ibada ya Jumapili na mahubiri ya Neno.', 7, '', '', ''),
  (5, 'CMF Men''s Fellowship', 'Ushirika wa Wanaume – CMF', '18:00:00', '19:30:00', 'Men learn about God together, and about everyday life at home, at work and in the church.', 'Wanaume hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku nyumbani, kazini na kanisani.', 8, '', '', '');

-- Zones that meet on Thursday. Add their ushers and times in the admin
INSERT INTO zones (name, place, sort_order) VALUES
  ('Antiokia & Samaria', 'Goba', 1),
  ('Bethelehemu', 'Kanisani', 2),
  ('Betheli', 'Msasani', 3),
  ('Galilaya', 'Kinondoni', 4),
  ('Jerusalem A', 'Namanga', 5),
  ('Jerusalem B', 'Macho', 6),
  ('Kinyerezi', 'Kinyerezi', 7),
  ('Masaki', 'Masaki', 8);

-- What visitors can ask an appointment for
INSERT INTO appointment_types (name_en, name_sw, sort_order) VALUES
  ('Meet the pastor', 'Kuonana na mchungaji', 1),
  ('Counselling', 'Ushauri', 2),
  ('Home visit', 'Kutembelewa nyumbani', 3),
  ('Prayer in person', 'Kuombewa ana kwa ana', 4),
  ('Something else', 'Jambo lingine', 5);

-- Special dates: they change the timetable on their own days only
INSERT INTO special_services (kind, name_en, name_sw, date_from, start_time, end_time) VALUES
  ('instead', 'Christmas Service', 'Ibada ya Krismasi', '2026-12-25', '08:00:00', '10:00:00');

INSERT INTO ministries (slug, name_en, name_sw, summary_en, summary_sw, body_en, body_sw, image, leader_name, sort_order) VALUES
  ('youth', 'CA''s – Youth', 'CA''s – Vijana', 'Empowering young people to grow in faith, character and purpose.', 'Kuwajenga vijana wakue katika imani, tabia njema na kutambua kusudi la maisha yao.', '<p>CA''s stands for Christ''s Ambassadors. An ambassador lives in one country and speaks for another. That is how we see a young Christian: at school, at work, at home and on your phone, you carry the name of Christ with you.</p><p>You do not have to grow older before you matter to God, or to this church.</p><blockquote>Let no man despise thy youth; but be thou an example of the believers, in word, in conversation, in charity, in spirit, in faith, in purity.</blockquote><blockquote>1 Timothy 4:12, King James Version</blockquote><h3>Bring your real questions</h3><p>Which friends should I keep? How do I stay faithful when others laugh at it? What do I do when school is finished and there is no work yet? On Monday evening we open the Bible and talk about life as it is. No question is too small to ask.</p><h3>What you will find here</h3><ul><li>The Word of God, explained for the life you live now</li><li>Friends who are walking the same road</li><li>Room to discover the gift God has put in you, and to start using it</li></ul><h3>Your first Monday</h3><p>We meet every Monday from 6:00 PM to 7:30 PM. Come alone or bring a friend. If you feel shy, send us a message before you come.</p>', '<p>CA''s ni kifupi cha Christ''s Ambassadors, yaani Mabalozi wa Kristo. Balozi huishi katika nchi moja na kusema kwa niaba ya nyingine. Ndivyo tunavyomwona kijana Mkristo: shuleni, kazini, nyumbani na kwenye simu yako, unalibeba jina la Kristo.</p><p>Huhitaji kusubiri uwe mtu mzima ndipo uwe wa thamani kwa Mungu, au kwa kanisa hili.</p><blockquote>Mtu awaye yote asiudharau ujana wako, bali uwe kielelezo kwao waaminio, katika usemi na mwenendo, na katika upendo na imani na usafi.</blockquote><blockquote>1 Timotheo 4:12, Swahili Union Version</blockquote><h3>Njoo na maswali yako ya kweli</h3><p>Nichague marafiki gani? Nitabakije mwaminifu wakati wengine wananicheka? Nifanye nini nikimaliza shule na kazi bado haijapatikana? Jumatatu jioni tunafungua Biblia na kuzungumza kuhusu maisha kama yalivyo. Hakuna swali dogo mno.</p><h3>Utakachokipata hapa</h3><ul><li>Neno la Mungu, likifafanuliwa kwa maisha unayoishi sasa</li><li>Marafiki wanaotembea katika njia hiyo hiyo</li><li>Nafasi ya kugundua karama ambayo Mungu ameiweka ndani yako, na kuanza kuitumia</li></ul><h3>Jumatatu yako ya kwanza</h3><p>Tunakutana kila Jumatatu, saa 12:00 jioni hadi saa 1:30 usiku. Njoo peke yako au na rafiki. Kama unaona aibu, tutumie ujumbe kabla ya kuja.</p>', 'https://images.unsplash.com/photo-1639436926668-2f8b4f32e15a?auto=format&fit=crop&q=75&w=1600', '', 1),
  ('women', 'WWK – Women', 'WWK – Wanawake', 'Equipping women to grow spiritually, strengthen families and support one another.', 'Kuwawezesha wanawake kukua kiroho, kuimarisha familia na kusaidiana.', '<p>WWK stands for Wanawake Watumishi wa Kristo, which means Women Servants of Christ. There is room here for mothers and daughters, wives and widows, students and women at work.</p><p>A woman often carries many people in her heart. On Tuesday you can put the load down for a while, learn, and let others pray with you.</p><blockquote>She openeth her mouth with wisdom; and in her tongue is the law of kindness.</blockquote><blockquote>Proverbs 31:26, King James Version</blockquote><h3>First, the Word</h3><p>We learn about God together. We read the Bible and ask what it says to a woman in her home, her work and her worries.</p><h3>Then we teach one another</h3><p>One woman may know how to make a small budget last the month. Another may cook a dish that everyone asks about. Another has raised children through hard years. What one has learned, the rest of us can learn too.</p><ul><li>Caring for the family and the home, as a woman</li><li>Cooking</li><li>New skills to use at home and beyond</li><li>The things women go through, spoken about with respect</li></ul><h3>Tuesday evening is yours</h3><p>We meet every Tuesday from 6:00 PM to 7:30 PM. Come with your sister, your neighbour or your daughter. If it is your first time, you are welcome just the same.</p>', '<p>WWK ni kifupi cha Wanawake Watumishi wa Kristo. Hapa kuna nafasi kwa mama na binti, mke na mjane, mwanafunzi na mwanamke aliye kazini.</p><p>Mara nyingi mwanamke hubeba watu wengi moyoni mwake. Jumanne unaweza kuutua mzigo kwa muda, ukajifunza, na wengine wakaomba pamoja nawe.</p><blockquote>Hufumbua kinywa chake kwa hekima, na sheria ya wema i katika ulimi wake.</blockquote><blockquote>Mithali 31:26, Swahili Union Version</blockquote><h3>Kwanza, Neno</h3><p>Tunajifunza pamoja kuhusu Mungu. Tunasoma Biblia na kujiuliza inamwambia nini mwanamke katika nyumba yake, kazi yake na mahangaiko yake.</p><h3>Kisha tunafundishana</h3><p>Mmoja anaweza kujua namna ya kuifanya bajeti ndogo ifike mwisho wa mwezi. Mwingine anapika chakula ambacho kila mtu anakiulizia. Mwingine amelea watoto katika miaka migumu. Alichojifunza mmoja, sisi wengine tunaweza kujifunza pia.</p><ul><li>Malezi ya familia na nyumba, kama mwanamke</li><li>Mapishi</li><li>Stadi mpya za kutumia nyumbani na kwingineko</li><li>Mambo ambayo wanawake hupitia, yakizungumzwa kwa heshima</li></ul><h3>Jumanne jioni ni yako</h3><p>Tunakutana kila Jumanne, saa 12:00 jioni hadi saa 1:30 usiku. Njoo na dada yako, jirani yako au binti yako. Hata kama ni mara yako ya kwanza, unakaribishwa vilevile.</p>', 'https://images.unsplash.com/photo-1739301674016-45dddb02e2dd?auto=format&fit=crop&q=75&w=1600', '', 2),
  ('men', 'CMF – Men', 'CMF – Wanaume', 'Encouraging men to grow in faith and become responsible leaders in their families and communities.', 'Kuwajenga wanaume wakue katika imani na kuwa viongozi wenye uwajibikaji katika familia na jamii.', '<p>CMF stands for Christian Men''s Fellowship. Many men learn early to carry things quietly: the rent, the school fees, the worry about tomorrow. Strength is a gift from God, but no man was made to carry everything alone.</p><p>Here men sit down together before God, and get up ready to serve.</p><blockquote>As for me and my house, we will serve the LORD.</blockquote><blockquote>Joshua 24:15, King James Version</blockquote><h3>It starts at home</h3><p>Joshua did not speak only for himself. He spoke for his house. A man who prays, keeps his word and asks for forgiveness when he is wrong gives his children something to follow.</p><h3>What we learn together</h3><ul><li>What the Word of God asks of a man</li><li>Home: loving your family and keeping peace in the house</li><li>Work: earning honestly, and standing firm when it costs you</li><li>Church: serving, and not only attending</li></ul><h3>Stay after prayers on Friday</h3><p>We meet every Friday from 6:00 PM to 7:30 PM, right after the Corporate Prayer Meeting. Come straight from work if you need to, and bring a brother or a friend. A man who has not been to church for years is as welcome as one who never misses.</p>', '<p>CMF ni kifupi cha Christian Men''s Fellowship, yaani Ushirika wa Wanaume Wakristo. Wanaume wengi hujifunza mapema kubeba mambo kimya kimya: kodi ya nyumba, ada za shule, wasiwasi wa kesho. Nguvu ni zawadi kutoka kwa Mungu, lakini hakuna mwanaume aliyeumbwa kubeba kila kitu peke yake.</p><p>Hapa wanaume huketi pamoja mbele za Mungu, na kuinuka wakiwa tayari kutumika.</p><blockquote>Mimi na nyumba yangu tutamtumikia BWANA.</blockquote><blockquote>Yoshua 24:15, Swahili Union Version</blockquote><h3>Inaanzia nyumbani</h3><p>Yoshua hakusema kwa ajili yake peke yake. Alisema kwa ajili ya nyumba yake. Mwanaume anayeomba, anayetimiza ahadi zake na anayeomba msamaha anapokosea huwapa watoto wake mfano wa kufuata.</p><h3>Tunachojifunza pamoja</h3><ul><li>Neno la Mungu linataka nini kwa mwanaume</li><li>Nyumbani: kuipenda familia yako na kudumisha amani</li><li>Kazini: kupata riziki kwa uaminifu, na kusimama imara hata inapokugharimu</li><li>Kanisani: kutumika, si kuhudhuria tu</li></ul><h3>Baki baada ya maombi siku ya Ijumaa</h3><p>Tunakutana kila Ijumaa, saa 12:00 jioni hadi saa 1:30 usiku, mara baada ya Mkutano wa Pamoja wa Maombi. Unaweza kuja moja kwa moja kutoka kazini, na uje na ndugu au rafiki. Mwanaume ambaye hajafika kanisani kwa miaka mingi anakaribishwa sawa na yule asiyekosa hata mara moja.</p>', 'https://images.unsplash.com/photo-1764674018212-dec46c09e59f?auto=format&fit=crop&q=75&w=1600', '', 3),
  ('children', 'Children & Sunday School', 'Watoto na Shule ya Jumapili', 'Nurturing children in God''s Word through age-appropriate biblical teaching.', 'Kukuza watoto katika Neno la Mungu kupitia mafundisho ya Biblia yanayolingana na umri wao.', '<p>When the disciples sent the children away, Jesus was displeased and called them back. We want to do what he did.</p><p>In Sunday School we teach children the Bible through stories, songs and activities, at a pace they can follow and in words they understand.</p><blockquote>Suffer the little children to come unto me, and forbid them not: for of such is the kingdom of God.</blockquote><blockquote>Mark 10:14, King James Version</blockquote><h3>What we want every child to take home</h3><ul><li>Who God is, through the stories of the Bible</li><li>How to pray in their own words</li><li>A song to sing during the week</li><li>Kindness, sharing and telling the truth</li></ul><h3>For parents</h3><p>What a child hears at church grows when it is repeated at home. On the way back, ask what the story was about. Read it again together before bed. Ten minutes is enough, and you may learn something too.</p><h3>When you arrive</h3><p>The children meet every Sunday, in their classes. Speak to an usher when you arrive and they will take you to the right class.</p>', '<p>Wanafunzi walipowazuia watoto, Yesu alichukizwa, akawaita waje kwake. Nasi tunataka kufanya kama yeye.</p><p>Katika Shule ya Jumapili tunawafundisha watoto Biblia kupitia hadithi, nyimbo na michezo, kwa mwendo wanaoumudu na kwa maneno wanayoyaelewa.</p><blockquote>Waacheni watoto wadogo waje kwangu, msiwazuie; kwa maana watoto kama hawa ufalme wa Mungu ni wao.</blockquote><blockquote>Marko 10:14, Swahili Union Version</blockquote><h3>Tunachotaka kila mtoto arudi nacho nyumbani</h3><ul><li>Mungu ni nani, kupitia hadithi za Biblia</li><li>Jinsi ya kuomba kwa maneno yake mwenyewe</li><li>Wimbo wa kuimba katikati ya wiki</li><li>Upole, kushirikiana na kusema kweli</li></ul><h3>Kwa wazazi</h3><p>Anachosikia mtoto kanisani hukua kinaporudiwa nyumbani. Mkiwa njiani kurudi, muulize hadithi ilihusu nini. Isomeni tena pamoja kabla ya kulala. Dakika kumi zinatosha, na huenda nawe ukajifunza kitu.</p><h3>Mnapofika</h3><p>Watoto hukutana kila Jumapili, katika madarasa yao. Zungumza na mhudumu mnapofika, naye atawapeleka kwenye darasa linalofaa.</p>', 'https://images.unsplash.com/photo-1571417800906-5a5058dbd45d?auto=format&fit=crop&q=75&w=1600', '', 4),
  ('choir', 'Choir, Praise & Worship', 'Kwaya, Sifa na Kuabudu', 'Leading the congregation in heartfelt praise and worship.', 'Kuongoza kusanyiko katika sifa na ibada kwa moyo wa unyenyekevu.', '<p>Sometimes a song reaches a heart before the sermon does. Somebody walks in tired, hears the church singing, and remembers that God is good.</p><p>The choir and the praise and worship team lead that singing at our services.</p><blockquote>Serve the LORD with gladness: come before his presence with singing.</blockquote><blockquote>Psalm 100:2, King James Version</blockquote><h3>The heart comes first</h3><p>Singing well helps, and practice makes all of us better. But we cannot lead people to a place where we do not go ourselves. So we worship at home too, when there is no microphone and nobody is listening.</p><h3>This may be your place if</h3><ul><li>you sing, whether your voice is high or low, trained or not</li><li>you play an instrument</li><li>you are ready to practise, to be on time and to listen to others</li></ul><h3>And if you do not sing?</h3><p>Sing anyway. The largest choir in any church is the people in the seats.</p><p>To join the team, or to ask when we practise, send us a message or speak to us after a service.</p>', '<p>Wakati mwingine wimbo huufikia moyo kabla ya mahubiri. Mtu anaingia akiwa amechoka, analisikia kanisa likiimba, na kukumbuka kwamba Mungu ni mwema.</p><p>Kwaya na timu ya sifa na kuabudu huongoza uimbaji huo katika ibada zetu.</p><blockquote>Mtumikieni BWANA kwa furaha; njoni mbele zake kwa kuimba.</blockquote><blockquote>Zaburi 100:2, Swahili Union Version</blockquote><h3>Moyo hutangulia</h3><p>Kuimba vizuri kunasaidia, na mazoezi hutuboresha sote. Lakini hatuwezi kuwaongoza watu mahali ambapo sisi wenyewe hatufiki. Kwa hiyo tunaabudu hata nyumbani, pasipo kipaza sauti wala mtu wa kutusikiliza.</p><h3>Huenda hapa ni mahali pako ikiwa</h3><ul><li>unaimba, iwe sauti yako ni ya juu au ya chini, umefundishwa au la</li><li>unapiga chombo cha muziki</li><li>uko tayari kufanya mazoezi, kufika kwa wakati na kuwasikiliza wengine</li></ul><h3>Na kama huimbi?</h3><p>Imba tu. Kwaya kubwa kuliko zote katika kanisa lolote ni watu walioketi vitini.</p><p>Ili kujiunga na timu, au kuuliza muda wa mazoezi, tutumie ujumbe au zungumza nasi baada ya ibada.</p>', 'https://images.unsplash.com/photo-1629018896024-d29f1aa58d22?auto=format&fit=crop&q=75&w=1600', '', 5),
  ('zones', 'Zones & Cell Groups', 'Kanda na Vikundi vya Nyumbani', 'Building fellowship and spiritual growth through smaller community groups.', 'Kujenga ushirika na ukuaji wa kiroho kupitia vikundi vidogo vya waamini.', '<p>On Sunday you can sit beside someone for months and never learn their name. In a zone that changes. People who live near each other meet, pray, open the Bible and get to know one another.</p><p>The first Christians met in the temple and also from house to house (Acts 2:46). Our zones follow the same path.</p><blockquote>For where two or three are gathered together in my name, there am I in the midst of them.</blockquote><blockquote>Matthew 18:20, King James Version</blockquote><h3>Someone close by</h3><p>When a child is ill, when there is a funeral, when there is good news to share, help should not have to cross the whole city. In your zone are neighbours who can know you and pray for you by name.</p><h3>On Thursday we</h3><ul><li>pray for one another</li><li>study the Bible in a small group, where it is easier to ask</li><li>care for one another when someone is ill or in need</li><li>welcome neighbours who are new</li></ul><h3>Which one is yours?</h3><p>Each zone meets on Thursday at its own time. Look for the one nearest to you in the list below, or tell us where you live and we will connect you.</p>', '<p>Jumapili unaweza kuketi karibu na mtu kwa miezi mingi bila kulijua jina lake. Katika kanda hali hiyo hubadilika. Watu wanaoishi karibu hukutana, huomba, hufungua Biblia na kufahamiana.</p><p>Wakristo wa kwanza walikutana hekaluni na pia nyumba kwa nyumba (Matendo 2:46). Kanda zetu zinafuata njia hiyo hiyo.</p><blockquote>Kwa kuwa walipo wawili watatu wamekusanyika kwa jina langu, nami nipo papo hapo katikati yao.</blockquote><blockquote>Mathayo 18:20, Swahili Union Version</blockquote><h3>Mtu aliye karibu</h3><p>Mtoto anapougua, kunapokuwa na msiba, kunapokuwa na habari njema ya kushirikishana, msaada haupaswi kuvuka jiji zima. Katika kanda yako wapo majirani wanaoweza kukufahamu na kukuombea kwa jina lako.</p><h3>Siku ya Alhamisi</h3><ul><li>tunaombeana</li><li>tunajifunza Biblia katika kikundi kidogo, ambapo ni rahisi kuuliza</li><li>tunatunzana mmoja anapougua au anapokuwa na uhitaji</li><li>tunawakaribisha majirani wapya</li></ul><h3>Ipi ni ya kwako?</h3><p>Kila kanda hukutana Alhamisi kwa muda wake. Tafuta iliyo karibu nawe kwenye orodha hapa chini, au tuambie unapoishi nasi tutakuunganisha.</p>', 'https://images.unsplash.com/photo-1547820256-8da1e13a8a06?auto=format&fit=crop&q=75&w=1600', '', 6),
  ('intercession', 'Intercession', 'Maombezi', 'Praying for the church, families, community and nation.', 'Kusimama katika maombi kwa ajili ya kanisa, familia, jamii na taifa.', '<p>There are nights when a person has no words left to pray. That is when it helps to know that someone else is praying.</p><p>The intercession team prays for the church, for the nation and for every request sent to us.</p><blockquote>The effectual fervent prayer of a righteous man availeth much.</blockquote><blockquote>James 5:16, King James Version</blockquote><h3>Elijah was a man like us</h3><p>James goes on to speak of Elijah, a man with a nature like ours. He prayed earnestly, and God answered (James 5:17-18). Intercession does not belong to a few special people. It belongs to those who keep praying.</p><h3>What we bring before God</h3><ul><li>Families, and those who are ill or grieving</li><li>The church and those who serve in it</li><li>Tanzania, and those who lead it</li><li>The requests that people send us</li></ul><h3>If you need prayer</h3><p>Send your request from the Prayer page at any time. You do not have to find beautiful words. One honest sentence is enough.</p><h3>If you want to pray for others</h3><p>Tell us, and we will show you where to begin. You can also join our online prayer every day. The times are on the Prayer page.</p>', '<p>Kuna usiku ambao mtu huishiwa maneno ya kuomba. Hapo ndipo inasaidia kujua kwamba kuna mwingine anayeomba.</p><p>Timu ya maombezi huliombea kanisa, taifa na kila ombi linalotumwa kwetu.</p><blockquote>Kuomba kwake mwenye haki kwafaa sana, akiomba kwa bidii.</blockquote><blockquote>Yakobo 5:16, Swahili Union Version</blockquote><h3>Eliya alikuwa mtu kama sisi</h3><p>Yakobo anaendelea kumtaja Eliya, mwanadamu mwenye tabia moja na sisi. Aliomba kwa bidii, na Mungu akajibu (Yakobo 5:17-18). Maombezi si ya watu wachache maalumu. Ni ya wale wanaoendelea kuomba.</p><h3>Tunachokileta mbele za Mungu</h3><ul><li>Familia, na walio wagonjwa au wenye huzuni</li><li>Kanisa na wanaotumika ndani yake</li><li>Tanzania, na wanaoiongoza</li><li>Maombi ambayo watu wanatutumia</li></ul><h3>Kama unahitaji maombi</h3><p>Tuma ombi lako kupitia ukurasa wa Maombi wakati wowote. Huhitaji kutafuta maneno mazuri. Sentensi moja ya kweli inatosha.</p><h3>Kama unataka kuwaombea wengine</h3><p>Tuambie, nasi tutakuonyesha pa kuanzia. Unaweza pia kujiunga na maombi yetu ya mtandaoni kila siku. Muda upo kwenye ukurasa wa Maombi.</p>', 'https://images.unsplash.com/photo-1742659655740-4f352a66c6dd?auto=format&fit=crop&q=75&w=1600', '', 7);

-- Real videos from the church YouTube channel
INSERT INTO sermons (slug, title_en, title_sw, preacher, series, sermon_date, youtube_url, description_en, description_sw, is_featured) VALUES
  ('second-service-6-december-2026', 'Second service, 6 December 2026', 'Ibada ya pili, 6 Desemba 2026', '', 'Sunday services', '2026-12-06', 'https://www.youtube.com/watch?v=llyxrh7AiaE', 'The full second service from TCRIC Msasani.', 'Ibada kamili ya pili kutoka TCRIC Msasani.', 1),
  ('second-service-20-september-2026', 'Second service, 20 September 2026', 'Ibada ya pili, 20 Septemba 2026', '', 'Sunday services', '2026-09-20', 'https://www.youtube.com/watch?v=9UaovAsGjlo', 'The full second service from TCRIC Msasani.', 'Ibada kamili ya pili kutoka TCRIC Msasani.', 0),
  ('revival-and-meeting-god', 'Revival and meeting God', 'Uamsho na kukutana na Mungu', '', 'Uamsho (Revival)', '2026-06-07', 'https://www.youtube.com/watch?v=ToNph78PVtg', 'Teaching from the first service, in Kiswahili.', 'Somo kutoka ibada ya kwanza.', 0);

INSERT INTO categories (id, type, slug, name_en, name_sw) VALUES
  (1, 'news', 'announcements', 'Announcements', 'Matangazo'),
  (2, 'news', 'church-life', 'Church Life', 'Maisha ya Kanisa'),
  (3, 'article', 'devotionals', 'Devotionals', 'Tafakari za Kiroho'),
  (4, 'article', 'teaching', 'Biblical Teachings', 'Mafundisho ya Biblia');

INSERT INTO news (category_id, slug, title_en, title_sw, excerpt_en, excerpt_sw, body_en, body_sw, cover_image, status, published_at, is_featured) VALUES
  (1, 'welcome-to-our-new-website', 'Welcome to our new website', 'Karibu kwenye tovuti yetu mpya', 'Service times, sermons, events and prayer requests are now in one place.', 'Ratiba za ibada, mahubiri, matukio na maombi sasa vipo mahali pamoja.', '<p>Our new website brings the life of the church together in one place. You can check service times, watch sermons, see what is coming up and send a prayer request from your phone.</p><p>The site works in English and Kiswahili. Use the EN and SW buttons at the top of the page to switch.</p>', '<p>Tovuti yetu mpya inaleta maisha ya kanisa mahali pamoja. Unaweza kuangalia ratiba za ibada, kutazama mahubiri, kuona matukio yajayo na kutuma ombi la maombi kupitia simu yako.</p><p>Tovuti inapatikana kwa Kiingereza na Kiswahili. Tumia vitufe vya EN na SW juu ya ukurasa kubadilisha lugha.</p>', 'https://images.unsplash.com/photo-1560253226-26f367c49ae2?auto=format&fit=crop&q=75&w=1600', 'published', NOW() - INTERVAL 1 DAY, 1),
  (2, 'two-services-every-sunday', 'Two services every Sunday', 'Ibada mbili kila Jumapili', 'Join us at 7:00 AM or at 10:00 AM, opposite CCBRT Hospital in Msasani.', 'Karibu saa 1:00 asubuhi au saa 4:00 asubuhi, mkabala na Hospitali ya CCBRT, Msasani.', '<p>We meet twice every Sunday so that you can choose the time that suits your family.</p><ul><li><strong>First service:</strong> 7:00 AM to 9:00 AM</li><li><strong>Second service:</strong> 10:00 AM to 1:00 PM</li></ul><p>We are in Msasani, opposite CCBRT Hospital. If you need directions, call or WhatsApp +255 718 164 850.</p>', '<p>Tunakutana mara mbili kila Jumapili ili uchague muda unaofaa familia yako.</p><ul><li><strong>Ibada ya kwanza:</strong> saa 1:00 hadi saa 3:00 asubuhi</li><li><strong>Ibada ya pili:</strong> saa 4:00 asubuhi hadi saa 7:00 mchana</li></ul><p>Tupo Msasani, mkabala na Hospitali ya CCBRT. Ukihitaji maelekezo, piga simu au tuma WhatsApp +255 718 164 850.</p>', 'https://images.unsplash.com/photo-1763355873972-7c8d76b060ea?auto=format&fit=crop&q=75&w=1600', 'published', NOW() - INTERVAL 4 DAY, 0),
  (1, 'watch-our-services-online', 'Watch our services online', 'Tazama ibada zetu mtandaoni', 'Follow TCRIC Online TV for Sunday services and teaching.', 'Fuatilia TCRIC Online TV kwa ibada za Jumapili na mafundisho.', '<p>If you cannot be with us in person, you can follow the services on TCRIC Online TV on YouTube. Past services are there too, so you can watch again or share them with a friend.</p>', '<p>Kama huwezi kuwa nasi ana kwa ana, unaweza kufuatilia ibada kupitia TCRIC Online TV kwenye YouTube. Ibada zilizopita zipo pia, hivyo unaweza kutazama tena au kumshirikisha rafiki.</p>', 'https://images.unsplash.com/photo-1665391222532-9940e1a75660?auto=format&fit=crop&q=75&w=1600', 'published', NOW() - INTERVAL 8 DAY, 0);

-- Starter devotionals: edit, replace or delete
INSERT INTO articles (category_id, slug, title_en, title_sw, excerpt_en, excerpt_sw, body_en, body_sw, cover_image, by_pastor, author_name, status, published_at, is_featured) VALUES
  (3, 'a-place-to-run-to', 'A place to run to', 'Mahali pa kukimbilia', 'What the cities of refuge teach us about the safety we have in God.', 'Miji ya makimbilio inatufundisha nini kuhusu usalama tulio nao kwa Mungu.', '<p>In Joshua 20, God told Israel to set apart cities of refuge. A person who had caused a death by accident could run there and be safe until the case was heard. The city gave them time, protection and a fair hearing.</p><p>Psalm 46 opens with the same picture: "God is our refuge and strength, a very present help in trouble." The help is present. We do not have to earn a place inside before we run to Him.</p><h3>For today</h3><p>Name one thing that is weighing on you. Bring it to God in plain words, and tell one person you trust so that they can pray with you.</p>', '<p>Katika Yoshua 20, Mungu aliwaagiza Israeli watenge miji ya makimbilio. Mtu aliyesababisha kifo kwa bahati mbaya angeweza kukimbilia huko na kuwa salama hadi shauri lake lisikilizwe. Mji huo ulimpa muda, ulinzi na haki ya kusikilizwa.</p><p>Zaburi 46 inaanza na picha hiyo hiyo: "Mungu kwetu sisi ni kimbilio na nguvu, msaada utakaoonekana tele wakati wa mateso." Hatuhitaji kustahili kwanza ndipo tumkimbilie.</p><h3>Kwa leo</h3><p>Taja jambo moja linalokulemea. Mpelekee Mungu kwa maneno yako ya kawaida, na mwambie mtu mmoja unayemwamini ili aombe pamoja nawe.</p>', 'https://images.unsplash.com/photo-1533001236066-0d375adf514e?auto=format&fit=crop&q=75&w=1600', 0, 'TCRIC', 'published', NOW() - INTERVAL 2 DAY, 1),
  (3, 'when-you-do-not-know-how-to-pray', 'When you do not know how to pray', 'Usipojua jinsi ya kuomba', 'Three simple ways to begin when the words will not come.', 'Njia tatu rahisi za kuanza pale maneno yanapokosekana.', '<p>Many of us have knelt down and found nothing to say. The disciples knew that feeling, and they asked Jesus to teach them (Luke 11:1).</p><ol><li><strong>Pray a psalm.</strong> Read Psalm 46 slowly and turn each verse into your own request.</li><li><strong>Use the Lord''s Prayer.</strong> Pause after each line and add what is on your heart.</li><li><strong>Be quiet.</strong> Romans 8:26 says the Spirit helps us in our weakness, even when we have no words.</li></ol><p>If you would like someone to pray with you, send us a prayer request.</p>', '<p>Wengi wetu tumewahi kupiga magoti tukakosa la kusema. Wanafunzi walijua hali hiyo, wakamwomba Yesu awafundishe (Luka 11:1).</p><ol><li><strong>Omba kwa kutumia zaburi.</strong> Soma Zaburi 46 taratibu na ugeuze kila mstari kuwa ombi lako.</li><li><strong>Tumia Sala ya Bwana.</strong> Tua baada ya kila mstari na uongeze yaliyo moyoni mwako.</li><li><strong>Kaa kimya.</strong> Warumi 8:26 inasema Roho hutusaidia udhaifu wetu, hata tunapokosa maneno.</li></ol><p>Ukitaka mtu aombe pamoja nawe, tutumie ombi la maombi.</p>', 'https://images.unsplash.com/photo-1565665580796-7258b3823736?auto=format&fit=crop&q=75&w=1600', 0, 'TCRIC', 'published', NOW() - INTERVAL 6 DAY, 0),
  (4, 'getting-ready-for-sunday', 'Getting ready for Sunday', 'Kujiandaa kwa Jumapili', 'Small habits on Saturday that help you receive the Word on Sunday.', 'Tabia ndogo za Jumamosi zinazokusaidia kupokea Neno Jumapili.', '<p>Sunday morning often starts on Saturday evening. A little preparation helps the whole family arrive calm and ready to listen.</p><ul><li>Choose clothes and pack the children''s things the night before.</li><li>Read a short passage together and pray for the service.</li><li>Bring a notebook, and write down one thing you will do during the week.</li></ul><p>James 1:22 reminds us to be doers of the Word and not hearers only. One small step you actually take is worth more than ten good notes.</p>', '<p>Asubuhi ya Jumapili mara nyingi huanzia Jumamosi jioni. Maandalizi kidogo huisaidia familia yote kufika kwa utulivu na kuwa tayari kusikiliza.</p><ul><li>Chagua nguo na uandae vitu vya watoto usiku uliotangulia.</li><li>Someni kifungu kifupi pamoja na muombee ibada.</li><li>Njoo na daftari, uandike jambo moja utakalolifanya katika wiki.</li></ul><p>Yakobo 1:22 inatukumbusha kuwa watendaji wa Neno wala si wasikiaji tu. Hatua moja ndogo unayoichukua ina thamani kuliko maandishi mengi mazuri.</p>', 'https://images.unsplash.com/photo-1504052434569-70ad5836ab65?auto=format&fit=crop&q=75&w=1600', 0, 'TCRIC', 'published', NOW() - INTERVAL 11 DAY, 0);

-- Free public-domain books from Project Gutenberg
INSERT INTO books (title_en, title_sw, author, description_en, description_sw, price_tzs, external_url, is_featured, sort_order) VALUES
  ('The Pilgrim''s Progress', '', 'John Bunyan', 'The classic story of a man called Christian and his journey to the Celestial City.', 'Hadithi maarufu ya mtu aitwaye Christian na safari yake kuelekea Mji wa Mbinguni. (Kwa Kiingereza)', 0, 'https://www.gutenberg.org/ebooks/131', 1, 1),
  ('The Practice of the Presence of God', '', 'Brother Lawrence', 'Short letters and conversations about staying close to God in everyday work.', 'Barua na mazungumzo mafupi kuhusu kukaa karibu na Mungu katika kazi za kila siku. (Kwa Kiingereza)', 0, 'https://www.gutenberg.org/ebooks/5657', 1, 2),
  ('The Ministry of Intercession', '', 'Andrew Murray', 'A call to pray more, and to pray for other people.', 'Wito wa kuomba zaidi, na kuwaombea watu wengine. (Kwa Kiingereza)', 0, 'https://www.gutenberg.org/ebooks/29296', 1, 3);

-- SAMPLE events, kept as drafts so that visitors do not see them, dated a few weeks after you import this file
INSERT INTO events (slug, title_en, title_sw, description_en, description_sw, image, venue, starts_at, ends_at, is_featured, status) VALUES
  ('sample-youth-worship-night', 'Sample event: Youth worship night', 'Tukio la mfano: Usiku wa sifa wa vijana', '<p>This is a sample event that shows how the page looks. Replace it with a real event in the admin portal, under Events.</p>', '<p>Hili ni tukio la mfano linaloonyesha jinsi ukurasa unavyoonekana. Libadilishe kwa tukio halisi kwenye sehemu ya utawala.</p>', 'https://images.unsplash.com/photo-1655720348590-c739c860beed?auto=format&fit=crop&q=75&w=1600', 'TCRIC Msasani', CURDATE() + INTERVAL 19 DAY + INTERVAL 17 HOUR, CURDATE() + INTERVAL 19 DAY + INTERVAL 20 HOUR, 1, 'draft'),
  ('sample-womens-conference', 'Sample event: Women''s conference', 'Tukio la mfano: Kongamano la wanawake', '<p>This is a sample event that shows how the page looks. Replace it with a real event in the admin portal, under Events.</p>', '<p>Hili ni tukio la mfano linaloonyesha jinsi ukurasa unavyoonekana. Libadilishe kwa tukio halisi kwenye sehemu ya utawala.</p>', 'https://images.unsplash.com/photo-1752343809373-0600ccb3bcd2?auto=format&fit=crop&q=75&w=1600', 'TCRIC Msasani', CURDATE() + INTERVAL 40 DAY + INTERVAL 9 HOUR, CURDATE() + INTERVAL 40 DAY + INTERVAL 15 HOUR, 1, 'draft'),
  ('sample-choir-concert', 'Sample event: Choir concert', 'Tukio la mfano: Tamasha la kwaya', '<p>This is a sample event that shows how the page looks. Replace it with a real event in the admin portal, under Events.</p>', '<p>Hili ni tukio la mfano linaloonyesha jinsi ukurasa unavyoonekana. Libadilishe kwa tukio halisi kwenye sehemu ya utawala.</p>', 'https://images.unsplash.com/photo-1635424906204-723908973078?auto=format&fit=crop&q=75&w=1600', 'TCRIC Msasani', CURDATE() + INTERVAL 61 DAY + INTERVAL 15 HOUR, CURDATE() + INTERVAL 61 DAY + INTERVAL 18 HOUR, 1, 'draft');

INSERT INTO gallery_albums (id, slug, title_en, title_sw, description_en, description_sw, cover_image, is_active) VALUES
  (1, 'sample-worship', 'Sample album: Worship', 'Albamu ya mfano: Kuabudu', 'Stock photos. Replace them with photos from your own services.', 'Picha za mfano. Zibadilishe kwa picha za ibada zenu.', 'https://images.unsplash.com/photo-1756136836696-0e3374ebfbac?auto=format&fit=crop&q=75&w=1600', 0),
  (2, 'sample-fellowship', 'Sample album: Fellowship', 'Albamu ya mfano: Ushirika', 'Stock photos. Replace them with photos of your own church family.', 'Picha za mfano. Zibadilishe kwa picha za familia yenu ya kanisa.', 'https://images.unsplash.com/photo-1752343809373-0600ccb3bcd2?auto=format&fit=crop&q=75&w=1600', 0);

INSERT INTO gallery_images (album_id, image, sort_order) VALUES
  (1, 'https://images.unsplash.com/photo-1756136836696-0e3374ebfbac?auto=format&fit=crop&q=75&w=1600', 0),
  (1, 'https://images.unsplash.com/photo-1639254241780-09c10527eb37?auto=format&fit=crop&q=75&w=1600', 1),
  (1, 'https://images.unsplash.com/photo-1647957902647-0337913440fc?auto=format&fit=crop&q=75&w=1600', 2),
  (1, 'https://images.unsplash.com/photo-1763355873972-7c8d76b060ea?auto=format&fit=crop&q=75&w=1600', 3),
  (1, 'https://images.unsplash.com/photo-1629018896024-d29f1aa58d22?auto=format&fit=crop&q=75&w=1600', 4),
  (1, 'https://images.unsplash.com/photo-1673062187663-26bf343b1a79?auto=format&fit=crop&q=75&w=1600', 5),
  (2, 'https://images.unsplash.com/photo-1752343809373-0600ccb3bcd2?auto=format&fit=crop&q=75&w=1600', 0),
  (2, 'https://images.unsplash.com/photo-1639436926668-2f8b4f32e15a?auto=format&fit=crop&q=75&w=1600', 1),
  (2, 'https://images.unsplash.com/photo-1739301674016-45dddb02e2dd?auto=format&fit=crop&q=75&w=1600', 2),
  (2, 'https://images.unsplash.com/photo-1655720348590-c739c860beed?auto=format&fit=crop&q=75&w=1600', 3),
  (2, 'https://images.unsplash.com/photo-1547820256-8da1e13a8a06?auto=format&fit=crop&q=75&w=1600', 4),
  (2, 'https://images.unsplash.com/photo-1764674018212-dec46c09e59f?auto=format&fit=crop&q=75&w=1600', 5);

-- Pictures supplied by the church
INSERT INTO media (path, title, mime, size_bytes, width, height) VALUES
  ('assets/img/pastor-and-wife.jpg', 'Pastor Paschal Mande and his wife', 'image/jpeg', 152584, 863, 1150),
  ('assets/img/tag-logo.jpg', 'Tanzania Assemblies of God logo', 'image/jpeg', 87719, 850, 850);

-- Temporary stock photos from Unsplash. Admin > Media Library > Replace swaps one everywhere it is used
INSERT INTO media (path, title, mime) VALUES
  ('https://images.unsplash.com/photo-1756136836696-0e3374ebfbac?auto=format&fit=crop&q=75&w=1600', 'Stock: Congregation with raised hands', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1639254241780-09c10527eb37?auto=format&fit=crop&q=75&w=1600', 'Stock: Worship service', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1538599365559-9da0c902715a?auto=format&fit=crop&q=75&w=1600', 'Stock: Man holding a Bible', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1604072424771-7300bc5de457?auto=format&fit=crop&q=75&w=1600', 'Stock: Family in church', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1639436926668-2f8b4f32e15a?auto=format&fit=crop&q=75&w=1600', 'Stock: Young people', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1739301674016-45dddb02e2dd?auto=format&fit=crop&q=75&w=1600', 'Stock: Women reading the Bible', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1764674018212-dec46c09e59f?auto=format&fit=crop&q=75&w=1600', 'Stock: Man reading with a child', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1571417800906-5a5058dbd45d?auto=format&fit=crop&q=75&w=1600', 'Stock: Children', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1629018896024-d29f1aa58d22?auto=format&fit=crop&q=75&w=1600', 'Stock: Choir', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1547820256-8da1e13a8a06?auto=format&fit=crop&q=75&w=1600', 'Stock: Group Bible reading', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1742659655740-4f352a66c6dd?auto=format&fit=crop&q=75&w=1600', 'Stock: Man in prayer', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1543525238-54e3d131f7ca?auto=format&fit=crop&q=75&w=1600', 'Stock: Man praying, black and white', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1533001236066-0d375adf514e?auto=format&fit=crop&q=75&w=1600', 'Stock: Open Bible', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1560253226-26f367c49ae2?auto=format&fit=crop&q=75&w=1600', 'Stock: Church building', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1763355873972-7c8d76b060ea?auto=format&fit=crop&q=75&w=1600', 'Stock: Raised hands in church', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1665391222532-9940e1a75660?auto=format&fit=crop&q=75&w=1600', 'Stock: Preaching', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1504052434569-70ad5836ab65?auto=format&fit=crop&q=75&w=1600', 'Stock: Bible in hands', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1565665580796-7258b3823736?auto=format&fit=crop&q=75&w=1600', 'Stock: Praying hands', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1655720348590-c739c860beed?auto=format&fit=crop&q=75&w=1600', 'Stock: Young people outdoors', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1752343809373-0600ccb3bcd2?auto=format&fit=crop&q=75&w=1600', 'Stock: Women smiling', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1635424906204-723908973078?auto=format&fit=crop&q=75&w=1600', 'Stock: Choir on stage', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1674334264912-704cb2a24b37?auto=format&fit=crop&q=75&w=1600', 'Stock: Dar es Salaam waterfront', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1673062187663-26bf343b1a79?auto=format&fit=crop&q=75&w=1600', 'Stock: Keyboard player', 'image/jpeg'),
  ('https://images.unsplash.com/photo-1647957902647-0337913440fc?auto=format&fit=crop&q=75&w=1600', 'Stock: Worship singer', 'image/jpeg');
