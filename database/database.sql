-- =====================================================================
--  The City of Refuge International Church (TCRIC) - database
--  MySQL 5.7+ / MariaDB 10+   |   Import this file once with phpMyAdmin.
--  It creates every table and adds the starting content.
-- =====================================================================
SET NAMES utf8mb4;
SET time_zone = '+03:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS activity_log, password_resets, login_attempts, rate_limits, subscribers, contact_messages,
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
  ('email', ''),
  ('notify_email', ''),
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
  ('pastor_welcome_en', 'Welcome to The City of Refuge International Church. In the Bible, a city of refuge was a place where anyone in trouble could run and be safe. That is what we want this church to be for you and your family.\nWhether you have followed Christ for years or you are walking into a church for the first time, there is a seat for you here. Come and pray with us, learn the Word with us, and find people who will walk with you.'),
  ('pastor_welcome_sw', 'Karibu The City of Refuge International Church, Mji wa Makimbilio. Katika Biblia, mji wa makimbilio ulikuwa mahali ambapo mtu yeyote aliye katika shida angeweza kukimbilia na kuwa salama. Ndivyo tunavyotaka kanisa hili liwe kwako na kwa familia yako.\nIwe umemfuata Kristo kwa miaka mingi au unaingia kanisani kwa mara ya kwanza, kuna nafasi yako hapa. Njoo uombe pamoja nasi, ujifunze Neno pamoja nasi, na upate watu watakaotembea nawe.'),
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
  ('footer_text_en', 'A church family in Msasani where people meet God, learn His Word and find people to walk with.'),
  ('footer_text_sw', 'Familia ya kanisa Msasani ambapo watu hukutana na Mungu, hujifunza Neno Lake na kupata watu wa kutembea nao.'),
  ('seo_title_en', 'The City of Refuge International Church (TCRIC), Msasani'),
  ('seo_title_sw', 'The City of Refuge International Church (TCRIC), Msasani'),
  ('seo_description_en', 'TCRIC is a church in Msasani, Dar es Salaam, opposite CCBRT Hospital. Join us on Sunday at 7:00 AM or 10:00 AM.'),
  ('seo_description_sw', 'TCRIC ni kanisa lililopo Msasani, Dar es Salaam, mkabala na Hospitali ya CCBRT. Karibu Jumapili saa 1:00 asubuhi au saa 4:00 asubuhi.');

INSERT INTO hero_slides (image, title_en, title_sw, subtitle_en, subtitle_sw, button_text_en, button_text_sw, button_link, sort_order) VALUES
  ('https://images.unsplash.com/photo-1756136836696-0e3374ebfbac?auto=format&fit=crop&q=75&w=1600', 'Run to the refuge', 'Kimbilia kwenye makimbilio', 'God is our refuge and strength. Come as you are and meet Him with us this Sunday.', 'Mungu kwetu sisi ni kimbilio na nguvu. Njoo ulivyo, ukutane naye pamoja nasi Jumapili hii.', 'Plan your visit', 'Panga kuja kwako', 'contact', 1),
  ('https://images.unsplash.com/photo-1639254241780-09c10527eb37?auto=format&fit=crop&q=75&w=1600', 'Worship with us every Sunday', 'Abudu pamoja nasi kila Jumapili', 'First service 7:00 AM to 9:00 AM. Second service 10:00 AM to 1:00 PM.', 'Ibada ya kwanza saa 1:00 hadi 3:00 asubuhi. Ibada ya pili saa 4:00 asubuhi hadi 7:00 mchana.', 'See service times', 'Tazama ratiba ya ibada', 'services', 2),
  ('https://images.unsplash.com/photo-1538599365559-9da0c902715a?auto=format&fit=crop&q=75&w=1600', 'Let us pray with you', 'Tuombe pamoja nawe', 'Send your prayer request. You can ask us to keep it confidential.', 'Tuma ombi lako la maombi. Unaweza kutuomba tulitunze kwa siri.', 'Send a prayer request', 'Tuma ombi la maombi', 'prayer', 3);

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
  ('history', 'Our story', 'Historia yetu', '<p>The City of Refuge International Church (TCRIC) is a church family in Msasani, Dar es Salaam, opposite CCBRT Hospital. We are led by Pastor Paschal Mande and belong to Tanzania Assemblies of God.</p><p>Our name comes from the cities of refuge in the Bible, places where people in danger could run and be protected.</p>', '<p>The City of Refuge International Church (TCRIC) ni familia ya kanisa iliyopo Msasani, Dar es Salaam, mkabala na Hospitali ya CCBRT. Tunaongozwa na Mchungaji Paschal Mande na tuko chini ya Tanzania Assemblies of God.</p><p>Jina letu linatokana na miji ya makimbilio katika Biblia, mahali ambapo watu waliokuwa hatarini waliweza kukimbilia na kulindwa.</p>', ''),
  ('vision', 'Our vision', 'Maono yetu', '<p>To be a city of refuge where people from every background meet God, are made whole, and become disciples of Jesus Christ.</p>', '<p>Kuwa mji wa makimbilio ambapo watu wa kila hali hukutana na Mungu, hufanywa wazima, na kuwa wanafunzi wa Yesu Kristo.</p>', ''),
  ('mission', 'Our mission', 'Utume wetu', '<p>To preach the gospel, teach the Word of God, pray with people, and serve our community in Msasani and beyond.</p>', '<p>Kuhubiri injili, kufundisha Neno la Mungu, kuomba pamoja na watu, na kuihudumia jamii yetu Msasani na kwingineko.</p>', ''),
  ('beliefs', 'What we believe', 'Tunachokiamini', '<p>We firmly believe that the Bible is the guide for our faith and conduct in our Christian life. This statement is the basis of our fellowship (1 Cor. 1:10; Acts 2:42). The confession of our faith is built on these sixteen (16) foundations:</p><h3>Foundation 1: The Inspired Scriptures</h3><p>We believe that all the Scriptures of the Old Testament and the New Testament are truly inspired by God and are God''s revelation to mankind, the final authority of faith (2 Tim. 3:15-17; 1 Thess. 2:13; 2 Pet. 1:2).</p><h3>Foundation 2: The One Living and True God</h3><p>We believe that the one and only living and true God has revealed Himself as the eternal “I AM”, the Creator of heaven and earth and the Redeemer of the world and of mankind. He has further revealed Himself in relationship and fellowship as Father, Son and Holy Spirit (Deut. 6:4; Isa. 43:10,11; Matt. 28:19; Luke 3:22).</p><h3>Foundation 3: The Deity of the Lord Jesus</h3><p>We believe that the Lord Jesus Christ is the Son of God and has all the attributes of deity (John 1:1; 8:58; Isa. 9:6; 1 John 5:20). The Scriptures declare:</p><ol><li>His virgin birth (Matt. 1:23; Luke 1:31-35).</li><li>His sinless life (Heb. 7:26; 1 Pet. 2:22).</li><li>His miracles (Acts 2:22; 10:38).</li><li>His atoning work on the cross (1 Cor. 15:3; 2 Cor. 5:21).</li><li>His bodily resurrection from the dead (Matt. 28:6; Luke 24:39; 1 Cor. 15:4).</li><li>His exaltation to the right hand of God (Acts 1:9, 11; 2:33; Phil. 2:9-11; Heb. 1:3).</li></ol><h3>Foundation 4: The Fall of Man</h3><p>We believe that man was created in the image of God, good and upright, for God said: “Let us make man in our image, after our likeness”. Yet man, by his own willing disobedience, fell, and so brought on himself not only physical death but also spiritual death, which is separation from God (Gen. 1:26, 27; 2:17; 3:6; Rom. 5:12-19).</p><h3>Foundation 5: The Salvation of Man</h3><p>We believe that man''s only hope of redemption is through the shed blood of Jesus Christ, the Son of God.</p><p><strong>Conditions of salvation:</strong> We believe that salvation is received through repentance toward God and faith in the Lord Jesus Christ. Through the washing of renewal and new birth by the Holy Spirit, being justified by grace through faith, man becomes an heir of God according to the hope of eternal life (Luke 24:47; John 3:3; Rom. 10:13-15; Eph. 2:8; Titus 2:11; 3:5-17).</p><p><strong>Evidence of salvation:</strong> We believe that the inward evidence of salvation is the direct witness of the Holy Spirit (Rom. 8:16). The outward evidence to all people is righteousness and true holiness (Eph. 4:24; Titus 2:12).</p><h3>Foundation 6: The Ordinances of the Church</h3><p><strong>Baptism in water:</strong> We believe that the ordinance of baptism by immersion is given in the Scriptures. All who repent and believe in Christ as Saviour and Lord may be baptised. In this way they declare to the world that they have died with Christ and have also been raised with Him to walk in newness of life (Matt. 28:19; Mark 16:6; Acts 10:47, 48; Rom. 6:4).</p><p><strong>Holy Communion:</strong> We believe that the Lord''s Supper, made up of bread and the fruit of the vine, is a symbol that expresses our sharing in the divine nature of our Lord Jesus Christ (2 Pet. 1:4). It is a memorial of His suffering and death (1 Cor. 11:26), and is required of all believers until He comes.</p><h3>Foundation 7: The Baptism of the Holy Spirit</h3><p>We believe that all believers are entitled to seek, and should seek, the promise of the Father, that is, the baptism of the Holy Spirit, according to the command of our Lord Jesus Christ. This was the normal experience of all in the early Christian church. With this baptism comes power from on high for a life of service, and the giving of gifts and their use in ministry (Luke 24:49; Acts 1:4, 8; 1 Cor. 12:1-31).</p><p>This experience is quite distinct from the experience of the new birth, though in keeping with it (Acts 8:12-17; 10:44-46; 11:14-16; 15:7-9). With the baptism in the Holy Spirit come other experiences, such as being filled to overflowing with the Holy Spirit (Acts 2:43; Heb. 12:28), a deeper devotion to God and dedication to His work (Acts 2:42), and a more active love for Christ, for His Word and for the lost (Mark 16:20).</p><h3>Foundation 8: The Evidence of the Baptism in the Holy Spirit</h3><p>We believe that the baptism of believers in the Holy Spirit is witnessed by the outward physical sign of speaking in other tongues as the Spirit of God gives them utterance (Acts 2:4). This speaking in tongues is the same as the gift of various kinds of tongues (1 Cor. 12:4-10, 28), though it differs in purpose and use.</p><h3>Foundation 9: Sanctification</h3><p>We believe that sanctification is an act of being separated from what is evil and of dedicating oneself to God (Rom. 12:1, 2; 1 Thess. 5:23; Heb. 13:12). The Scriptures teach us about a life of holiness, without which no one will see God (Heb. 12:12-14). By the power of the Holy Spirit we are able to obey the command: “Be holy, as I am holy” (1 Pet. 1:15, 16).</p><p>Sanctification becomes real in the believer by recognising and understanding their identification with Christ in His death and resurrection, by faith counting themselves always to be in that union, and by continually yielding every part of the body to the rule of the Holy Spirit (Rom. 6:1-11, 13; 8:12, 13; Gal. 2:20; Phil. 2:12, 13; 1 Pet. 1:15).</p><h3>Foundation 10: The Church</h3><p>We believe that the Church is the body of Christ, the dwelling place of God through the Spirit, with divine appointments for the fulfilment of its great task. Every believer born of the Spirit is an essential part of the Church, which is the assembly of the firstborn whose names are written in heaven (Eph. 1:22, 23; 2:22; Heb. 12:23).</p><h3>Foundation 11: The Ministry</h3><p>We believe that the divine ministry and the service ordered by the Scriptures were given by our Lord for five purposes:</p><ol><li>Witnessing to the world (Mark 16:15);</li><li>Building up the body of Christ (Eph. 4:11-13);</li><li>Worship (John 4:23-24);</li><li>Service (1 Cor. 12; Rom. 12);</li><li>Fellowship (Acts 2:42-46).</li></ol><h3>Foundation 12: Divine Healing</h3><p>We believe that divine healing is an essential part of the gospel. Deliverance from sickness and from every kind of bondage is the right of everyone who believes (Isa. 53:4, 5; Matt. 8:16, 17; James 5:14-16).</p><h3>Foundation 13: The Blessed Hope</h3><p>We believe that the resurrection of those who have fallen asleep in Christ, and their being caught up together with those who are alive and remain until the coming of the Lord, is the blessed and great hope of the Church (1 Thess. 4:16, 17; Rom. 8:23; Titus 2:13; 1 Cor. 15:51, 52).</p><h3>Foundation 14: The Thousand-Year Reign of Christ</h3><p>We believe that the second coming of Christ includes the catching up of the saints, which is the blessed hope, followed by the visible return of Christ with His saints to reign here on earth for one thousand years (Zech. 14:5; Matt. 24:27, 30; Rev. 1:7; 19:11-14; 20:1-6). This thousand-year reign will bring salvation to Israel as a nation (Ezek. 37:21, 22; Zeph. 3:19; Ps. 72:3-8; Mic. 4:3, 4).</p><h3>Foundation 15: The Final Judgement</h3><p>We believe that there will be a final judgement in which the wicked dead will be raised and judged according to their works. Whoever is not found written in the Book of Life, together with Satan and his angels, the beast and the false prophet, will be cast into everlasting punishment in the lake that burns with fire and brimstone, which is the second death (Matt. 25:46; Mark 9:43-48; Rev. 19:20; 20:11-15; 21:8).</p><h3>Foundation 16: The New Heavens and the New Earth</h3><p>According to His promise, we look for new heavens and a new earth in which righteousness dwells (2 Pet. 3:13; Rev. 21 and 22).</p>', '<p>Tunaamini kwa dhati kuwa Biblia ndio Mwongozo wa Imani yetu na matendo katika maisha yetu ya Kikristo. Tamko hili ndilo msingi wa ushirika wetu (1Kor. 1:10; Mdo. 2:42). Ukiri wa Imani yetu umejengwa katika misingi kumi na sita (16) ifuatayo:</p><h3>Msingi wa 1: Maandiko Yaliyovuviwa</h3><p>Tunaamini kwamba Maandiko yote ya Agano la Kale na yale ya Agano Jipya yamevuviwa kihalisi na Mungu na ni Ufunuo wa Mungu kwa mwanadamu, ni mamlaka ya mwisho ya imani (2Tim. 3:15-17; 1The. 2:13; 2Pet. 1:2).</p><h3>Msingi wa 2: Mungu Mmoja aliye Hai na wa Kweli</h3><p>Tunaamini kwamba Mungu mmoja tu aliye hai na wa kweli amekwisha kujifunua mwenyewe kama “MIMI NIKO” wa milele, muumbaji wa mbingu na nchi na Mkombozi wa Ulimwengu na Wanadamu. Yeye pia amejifunua zaidi kama mwenye kufuata mwenendo na ushirikiano na uhusiano katika Baba, Mwana na Roho Mtakatifu (Kumb. 6:4; Isa. 43:10,11; Mat. 28:19; Lk. 3:22).</p><h3>Msingi wa 3: Uungu wa Bwana Yesu</h3><p>Tunaamini kwamba Bwana Yesu Kristo ni Mwana wa Mungu na ana sifa zote za Uungu (Yoh. 1:1; 8:58; Isa. 9:6; 1Yoh. 5:20). Maandiko yanatangaza:</p><ol><li>Kuzaliwa kwake na bikira (Mt. 1:23; Lk. 1:31-35).</li><li>Maisha yake yasiyo na dhambi (Ebr. 7:26; 1Pet. 2:22).</li><li>Miujiza yake (Mdo. 2:22, 10:38).</li><li>Kazi yake ya malipizi juu ya msalaba (1Kor. 15:3, 2Kor. 5:21).</li><li>Ufufuo wake kimwili kutoka katika wafu (Mt. 28:6; Lk. 24:39, 1Kor. 15:4).</li><li>Kutukuzwa kwake kwenye mkono wa kuume wa Mungu (Mdo. 1:9; 11; 2:33; Fil. 2:9-11; Ebr. 1:3).</li></ol><h3>Msingi wa 4: Anguko la Mwanadamu</h3><p>Tunaamini kwamba mwanadamu aliumbwa kwa mfano wa Mungu akiwa mzuri na mwema, maana Mungu alisema: “Na tufanye mtu kwa mfano wetu, kwa sura yetu”. Hata hivyo mwanadamu kwa uasi wa hiari yake mwenyewe alianguka na kwa njia hiyo akajiletea mauti siyo ya kimwili tu, bali pia mauti ya kiroho ambayo ni kutengwa na Mungu (Mwa. 1:26, 27; 2:17; 3:6; Rum. 5:12-19).</p><h3>Msingi wa 5: Wokovu wa Mwanadamu</h3><p>Tunaamini kwamba tumaini la pekee la mwanadamu la ukombozi ni kwa njia ya damu ya Yesu Kristo, mwana wa Mungu iliyomwagika.</p><p><strong>Masharti ya Wokovu:</strong> Tunaamini kwamba wokovu hupatikana kwa njia ya toba mbele za Mungu na imani kwa Bwana Yesu Kristo. Kwa kuoshwa kwa kufanywa upya na kuzaliwa mara ya pili kwa njia ya Roho Mtakatifu, kuhesabiwa haki kwa neema kwa njia ya imani, mwanadamu hufanyika mrithi wa Mungu kulingana na tumaini la uzima wa milele (Lk. 24:47; Yoh. 3:3; Rum. 10:13-15; Efe. 2:8; Tito 2:11; 3:5-17).</p><p><strong>Ushahidi wa Wokovu:</strong> Tunaamini kwamba ushahidi wa wokovu ulio wa ndani ni ushuhuda wa moja kwa moja wa Roho Mtakatifu (Rum. 8:16). Ushahidi wa nje kwa watu wote ni ya haki na utakatifu wa kweli (Efe. 4:24; Tito 2:12).</p><h3>Msingi wa 6: Maagizo ya Kanisa</h3><p><strong>Ubatizo katika Maji Mengi:</strong> Tunaamini juu ya agizo la ubatizo wa kuzamisha linatolewa katika Maandiko. Wote wanaotubu na kumwamini Kristo kama Mwokozi na Bwana wanaweza kubatizwa. Kwa njia hiyo, wanautangazia ulimwengu kwamba wao wamekufa pamoja na Kristo na pia kwamba wao wamefufuliwa pamoja naye ili kuenenda katika upya wa uzima (Mt. 28:19, Mk. 16:6; Mdo. 10:47, 48; Rum. 6:4).</p><p><strong>Ushirika Mtakatifu:</strong> Tunaamini juu ya meza ya Bwana ambayo ina mkate na matunda ya mzabibu ni mfano wa kuelezea ushirika wetu wa asili ya ki-Mungu na Bwana wetu Yesu Kristo (2Pet. 1:4). Ni kumbukumbu ya mateso yake na kifo chake (1Kor. 11:26) na ni sharti kwa waamini wote hata ajapo.</p><h3>Msingi wa 7: Ubatizo wa Roho Mtakatifu</h3><p>Tunaamini kwamba waamini wote wanatakiwa na wanayo haki ya kutafuta ahadi ya baba, yaani ubatizo wa Roho Mtakatifu, kulingana na agizo la Bwana wetu Yesu Kristo. Huu ulikuwa ni ujuzi wa kawaida kwa wote waliokuwemo katika kanisa la mwanzo la Kikristo. Pamoja na huo ubatizo huja uwezo kutoka kule juu kwa ajili ya maisha ya utumishi, na kutolewa kwa karama pamoja na matumizi yake katika huduma (Lk. 24:49; Mdo. 1:4; 8; 1Kor. 12:1-31).</p><p>Ujuzi huu ni tofauti kabisa ingawa unalingana na ujuzi wa kuzaliwa upya (Mdo. 8:12-17; 10:44-46; 11:14-16; 15:7-9). Pamoja na ujuzi huo wa ubatizo katika Roho Mtakatifu kunakuja ujuzi mwingine kama kujazwa mpaka kufurika kwa Roho Mtakatifu (Mdo. 2:43, Ebr. 12:28), kujitoa kwa hali ya juu kwa ajili ya Mungu na kujiweka wakfu kwa ajili ya kazi yake (Mdo. 2:42), pamoja na upendo wenye vitendo zaidi kwa Kristo na kwa Neno lake na kwa wanaopotea (Mk. 16:20).</p><h3>Msingi wa 8: Ushahidi wa Ubatizo katika Roho Mtakatifu</h3><p>Tunaamini kwamba ubatizo wa waamini katika Roho Mtakatifu unashuhudiwa kwa ishara ya nje iliyo ya kimwili ya kunena kwa lugha nyingine kama Roho wa Mungu anavyowajalia hao kutamka (Mdo. 2:4). Huku kusema kwa lugha ni sawa sawa na ile karama ya aina za lugha (1Kor. 12:4-10,28) ingawa ni tofauti katika makusudi na matumizi.</p><h3>Msingi wa 9: Utakaso</h3><p>Tunaamini kwamba utakaso ni tendo la kutengwa na kile kilicho kiovu na kujiweka wakfu kwa ajili ya Mungu (Rum. 12:1,2; 1Thes. 5:23; Ebr. 13:12). Maandiko yanatufundisha juu ya maisha ya utakatifu ambao pasipo huo hakuna mtu atakayemwona Mungu (Ebr. 12:12-14). Kwa uwezo wa Roho Mtakatifu sisi tunao uwezo wa kutii amri ile: “Iweni watakatifu kama mimi nami nilivyo Mtakatifu” (1Pet. 1:15,16).</p><p>Utakaso huwa halisi katika mwamini kwa kugundua na kufahamu utambulisho wake na Kristo katika kifo chake na kufufuka kwake, na kwa imani akijihesabia kila mara kwamba yumo katika muungano huo, na kwa kutoa kila kiungo kila mara kwa utawala wa Roho Mtakatifu (Rum. 6:1-11; 13; 8:12; 13; Gal. 2:20; Filp. 2:12; 13; 1Pet. 1:15).</p><h3>Msingi wa 10: Kanisa</h3><p>Tunaamini kwamba kanisa ni mwili wa Kristo, makao ya Mungu kwa njia ya Roho, lenye vyeo vya ki-Mungu kwa ajili ya utimizo wa kazi yake kuu. Kila mwamini aliyezaliwa kwa Roho ni sehemu muhimu ya kanisa ambalo ni kusanyiko la wazaliwa wa kwanza walioandikwa Mbinguni (Efe. 1:22; 23; 2:22; Ebr. 12:23).</p><h3>Msingi wa 11: Huduma</h3><p>Tunaamini kwamba huduma ya ki-Mungu pamoja na utumishi uliopangwa na maandiko umetolewa na Bwana wetu kwa makusudi matano:</p><ol><li>Kuushuhudia ulimwengu (Mk. 16:15);</li><li>Kujengwa kwa mwili wa Kristo (Efe. 4:11-13);</li><li>Kuabudu (Yh. 4:23-24);</li><li>Utumishi (1Kor. 12; Rum. 12);</li><li>Ushirika (Mdo. 2:42-46).</li></ol><h3>Msingi wa 12: Uponyaji wa Kimungu</h3><p>Tunaamini kwamba uponyaji wa kimungu ni sehemu muhimu ya Injili. Kufunguliwa kutoka magonjwa na vifungo mbalimbali ni haki ya kila anayeamini (Isa. 53:4; 5; Mt. 8:16; 17; Yak. 5:14-16).</p><h3>Msingi wa 13: Tumaini lenye Baraka</h3><p>Tunaamini juu ya ufufuo wa wale ambao wamelala katika Kristo na kunyakuliwa kwao pamoja na wale walio hai waliosalia mpaka wakati wa kuja kwake Bwana ndilo tumaini lenye baraka na lililo kuu la Kanisa (1Thes. 4:16, 17; Rum. 8:23; Tito 2:13; 1Kor. 15:51, 52).</p><h3>Msingi wa 14: Utawala wa Kristo wa miaka Elfu</h3><p>Tunaamini kuja kwa mara ya pili kwa Kristo ni pamoja na kunyakuliwa kwa Watakatifu ambalo ni tumaini lenye baraka, kukifuatiwa na kurudi kwa wazi kwa Kristo pamoja na Watakatifu wake kwa ajili ya kutawala hapa Ulimwenguni kwa muda wa miaka elfu moja (Zek. 14:5; Mt. 24:27; 30; Ufu. 1:7; 19:11-14; 20:1-6). Utawala huu wa miaka elfu moja utaleta wokovu kwa Israeli kama taifa (Eze. 37:21,22; Zef. 3:19, Zab. 72:3-8; Mika 4:3,4).</p><h3>Msingi wa 15: Hukumu ya Mwisho</h3><p>Tunaamini kwamba kutakuwepo na hukumu ya Mwisho ambayo humo wafu waovu watafufuliwa na kuhukumiwa sawa sawa na matendo yao. Yeyote, ambaye hatakutwa ameandikwa katika Kitabu cha Uzima, pamoja na Shetani na malaika zake, mnyama na nabii wa uongo, watatupwa katika adhabu ya milele katika ziwa liwakalo moto na kibiriti, ambayo ni mauti ya pili (Mt. 25:46; Mk. 9:43-48; Ufu. 19:20; 20:11-15; 21:8).</p><h3>Msingi wa 16: Mbingu Mpya na Nchi Mpya</h3><p>Kulingana na ahadi yake, tunatazamia mbingu mpya na nchi mpya ambamo haki yakaa ndani yake (2Pet. 3:13; Ufu. 21 na 22).</p>', 'https://images.unsplash.com/photo-1504052434569-70ad5836ab65?auto=format&fit=crop&q=75&w=1600'),
  ('tag', 'Part of Tanzania Assemblies of God', 'Sehemu ya Tanzania Assemblies of God', '<p>TCRIC is a local church under Tanzania Assemblies of God (TAG), a Pentecostal fellowship of churches across the country. We share its statement of faith and serve under its leadership.</p>', '<p>TCRIC ni kanisa la mahali pamoja lililo chini ya Tanzania Assemblies of God (TAG), ushirika wa makanisa ya Kipentekoste nchini kote. Tunashiriki tamko lake la imani na kutumika chini ya uongozi wake.</p>', 'assets/img/tag-logo.jpg'),
  ('give', 'Give', 'Toa sadaka', '<p>Thank you for giving. Your tithes and offerings support the work of the church and help us serve people in Msasani.</p><h3>How to give</h3><p>You can give at any service. To give by mobile money or bank, call or WhatsApp the church office on +255 718 164 850 and we will confirm the right number and name with you.</p>', '<p>Asante kwa kutoa. Zaka na sadaka zako zinasaidia kazi ya kanisa na kutuwezesha kuwahudumia watu wa Msasani.</p><h3>Namna ya kutoa</h3><p>Unaweza kutoa katika ibada yoyote. Kutoa kwa simu au benki, piga simu au tuma WhatsApp ofisi ya kanisa +255 718 164 850 nasi tutakuthibitishia namba na jina sahihi.</p>', 'https://images.unsplash.com/photo-1763355873972-7c8d76b060ea?auto=format&fit=crop&q=75&w=1600');

-- Hidden examples: add the real name and photo, then tick Show on the website
INSERT INTO leaders (name, role_en, role_sw, bio_en, bio_sw, photo, sort_order, is_active) VALUES
  ('Leader name', 'Assistant Pastor', 'Mchungaji Msaidizi', '', '', '', 1, 0),
  ('Leader name', 'Church Secretary', 'Katibu wa Kanisa', '', '', '', 2, 0),
  ('Leader name', 'Church Treasurer', 'Mtunza Hazina', '', '', '', 3, 0);

-- The time of the Prayer Service is empty until the church confirms it
INSERT INTO services_timetable (day_of_week, name_en, name_sw, start_time, end_time, description_en, description_sw, sort_order, time_text_en, time_text_sw, link) VALUES
  (1, 'CA''s Service (Youth)', 'Ibada ya CA''s (Vijana)', '18:00:00', '19:30:00', 'Young people learn about God together, and about everyday life as young Christians.', 'Vijana hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku ya kijana Mkristo.', 1, '', '', ''),
  (2, 'WWK Service (Women)', 'Ibada ya WWK (Wanawake)', '18:00:00', '19:30:00', 'Women learn about God together, and share skills for life: caring for the family, cooking and more.', 'Wanawake hujifunza pamoja kuhusu Mungu, na kushirikishana stadi za maisha: malezi ya familia, mapishi na mengine.', 2, '', '', ''),
  (3, 'Bible Study Service', 'Ibada ya Kujifunza Biblia', '16:00:00', '18:00:00', 'A deeper look at the Bible, with room for questions.', 'Kujifunza Biblia kwa kina, na nafasi ya kuuliza maswali.', 3, '', '', ''),
  (4, 'Zone Service', 'Ibada ya Kanda', NULL, NULL, 'Fellowship in smaller groups, close to where you live.', 'Ushirika katika vikundi vidogo, karibu na unapoishi.', 4, 'Time depends on your zone', 'Muda hutegemea kanda yako', 'ministries/zones#zones'),
  (5, 'Prayer Service', 'Ibada ya Maombi', NULL, NULL, 'We pray together for our families, our church and our nation.', 'Tunaomba pamoja kwa ajili ya familia zetu, kanisa letu na taifa letu.', 5, '', '', ''),
  (7, 'First Service', 'Ibada ya Kwanza', '07:00:00', '09:00:00', 'Sunday worship and preaching of the Word.', 'Ibada ya Jumapili na mahubiri ya Neno.', 6, '', '', ''),
  (7, 'Second Service', 'Ibada ya Pili', '10:00:00', '13:00:00', 'Sunday worship and preaching of the Word.', 'Ibada ya Jumapili na mahubiri ya Neno.', 7, '', '', ''),
  (5, 'CMF Service (Men)', 'Ibada ya CMF (Wanaume)', NULL, NULL, 'Men learn about God together, and about everyday life at home, at work and in the church.', 'Wanaume hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku nyumbani, kazini na kanisani.', 8, 'After the Prayer Service', 'Baada ya Ibada ya Maombi', '');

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
  ('youth', 'CA''s (Youth)', 'CA''s (Vijana)', 'Young people growing in faith and friendship.', 'Vijana wanaokua katika imani na urafiki.', '<p>CA''s stands for Christ''s Ambassadors, our youth ministry. Young people learn about God together, and about everyday life as young Christians.</p><p>We meet every Monday from 6:00 PM to 7:30 PM. You are welcome to join us.</p>', '<p>CA''s ni kifupi cha Christ''s Ambassadors, huduma yetu ya vijana. Vijana hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku ya kijana Mkristo.</p><p>Tunakutana kila Jumatatu, saa 12:00 jioni hadi saa 1:30 usiku. Karibu ujiunge nasi.</p>', 'https://images.unsplash.com/photo-1639436926668-2f8b4f32e15a?auto=format&fit=crop&q=75&w=1600', '', 1),
  ('women', 'WWK (Women)', 'WWK (Wanawake)', 'Women learning about God, family and new skills together.', 'Wanawake wakijifunza pamoja kuhusu Mungu, familia na stadi mpya.', '<p>WWK stands for Wanawake Watumishi wa Kristo, which means Women Servants of Christ. We learn about God together, and we talk openly about the things women carry every day.</p><p>We also learn from one another: caring for the family, cooking, new skills and more.</p><p>We meet every Tuesday from 6:00 PM to 7:30 PM. You are welcome to join us.</p>', '<p>WWK ni kifupi cha Wanawake Watumishi wa Kristo. Tunajifunza pamoja kuhusu Mungu, na kuzungumza kwa uwazi kuhusu mambo ambayo wanawake hukutana nayo kila siku.</p><p>Pia tunajifunza kutoka kwa wenzetu: malezi ya familia, mapishi, stadi mpya na mengine mengi.</p><p>Tunakutana kila Jumanne, saa 12:00 jioni hadi saa 1:30 usiku. Karibu ujiunge nasi.</p>', 'https://images.unsplash.com/photo-1739301674016-45dddb02e2dd?auto=format&fit=crop&q=75&w=1600', '', 2),
  ('men', 'CMF (Men)', 'CMF (Wanaume)', 'Men building strong homes on the Word.', 'Wanaume wakijenga familia imara juu ya Neno.', '<p>CMF stands for Christian Men''s Fellowship. Men learn about God together, and about everyday life at home, at work and in the church.</p><p>We meet every Friday after the Prayer Service. You are welcome to join us.</p>', '<p>CMF ni kifupi cha Christian Men''s Fellowship, yaani Ushirika wa Wanaume Wakristo. Wanaume hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku nyumbani, kazini na kanisani.</p><p>Tunakutana kila Ijumaa baada ya Ibada ya Maombi. Karibu ujiunge nasi.</p>', 'https://images.unsplash.com/photo-1764674018212-dec46c09e59f?auto=format&fit=crop&q=75&w=1600', '', 3),
  ('children', 'Children and Sunday School', 'Watoto na Shule ya Jumapili', 'Bible teaching children can understand and enjoy.', 'Mafundisho ya Biblia ambayo watoto huyaelewa na kuyafurahia.', '<p>Our Sunday School teaches children the Bible through stories, songs and activities.</p><p>Speak to an usher when you arrive and they will take you to the children''s class.</p><p>The children also meet from 6:00 PM to 7:30 PM, to learn about God and about everyday life in a way that suits their age. Contact the church office to find out the day.</p>', '<p>Shule ya Jumapili huwafundisha watoto Biblia kupitia hadithi, nyimbo na michezo.</p><p>Zungumza na mhudumu unapofika, naye atakupeleka kwenye darasa la watoto.</p><p>Watoto pia hukutana saa 12:00 jioni hadi saa 1:30 usiku, kujifunza kuhusu Mungu na kuhusu maisha ya kila siku kwa namna inayofaa umri wao. Wasiliana na ofisi ya kanisa kujua siku.</p>', 'https://images.unsplash.com/photo-1571417800906-5a5058dbd45d?auto=format&fit=crop&q=75&w=1600', '', 4),
  ('choir', 'Choir, Praise and Worship', 'Kwaya, Sifa na Kuabudu', 'Leading the church in praise and worship.', 'Kuliongoza kanisa katika sifa na kuabudu.', '<p>The choir and the praise and worship team lead the church in song at our services.</p><p>If you sing or play an instrument, we would love to hear from you.</p>', '<p>Kwaya na timu ya sifa na kuabudu huliongoza kanisa kwa nyimbo katika ibada zetu.</p><p>Kama unaimba au unapiga chombo cha muziki, tungependa kusikia kutoka kwako.</p>', 'https://images.unsplash.com/photo-1629018896024-d29f1aa58d22?auto=format&fit=crop&q=75&w=1600', '', 5),
  ('zones', 'Zones and Cell Groups', 'Kanda na Vikundi vya Nyumbani', 'Church close to home, in small groups.', 'Kanisa karibu na nyumbani, katika vikundi vidogo.', '<p>Zones bring together members who live near each other to pray, study and care for one another.</p><p>Tell us where you live and we will connect you to your nearest zone.</p>', '<p>Kanda huwakutanisha washirika wanaoishi karibu ili kuomba, kujifunza na kutunzana.</p><p>Tuambie unapoishi nasi tutakuunganisha na kanda iliyo karibu nawe.</p>', 'https://images.unsplash.com/photo-1547820256-8da1e13a8a06?auto=format&fit=crop&q=75&w=1600', '', 6),
  ('intercession', 'Intercession', 'Maombezi', 'Standing in prayer for people and the nation.', 'Kusimama katika maombi kwa ajili ya watu na taifa.', '<p>The intercession team prays for the church, for the nation and for every request sent to us.</p><p>You can send a prayer request from this website at any time.</p>', '<p>Timu ya maombezi huliombea kanisa, taifa na kila ombi linalotumwa kwetu.</p><p>Unaweza kutuma ombi la maombi kupitia tovuti hii wakati wowote.</p>', 'https://images.unsplash.com/photo-1742659655740-4f352a66c6dd?auto=format&fit=crop&q=75&w=1600', '', 7);

-- Real videos from the church YouTube channel
INSERT INTO sermons (slug, title_en, title_sw, preacher, series, sermon_date, youtube_url, description_en, description_sw, is_featured) VALUES
  ('second-service-6-december-2026', 'Second service, 6 December 2026', 'Ibada ya pili, 6 Desemba 2026', '', 'Sunday services', '2026-12-06', 'https://www.youtube.com/watch?v=llyxrh7AiaE', 'The full second service from TCRIC Msasani.', 'Ibada kamili ya pili kutoka TCRIC Msasani.', 1),
  ('second-service-20-september-2026', 'Second service, 20 September 2026', 'Ibada ya pili, 20 Septemba 2026', '', 'Sunday services', '2026-09-20', 'https://www.youtube.com/watch?v=9UaovAsGjlo', 'The full second service from TCRIC Msasani.', 'Ibada kamili ya pili kutoka TCRIC Msasani.', 0),
  ('revival-and-meeting-god', 'Revival and meeting God', 'Uamsho na kukutana na Mungu', '', 'Uamsho (Revival)', '2026-06-07', 'https://www.youtube.com/watch?v=ToNph78PVtg', 'Teaching from the first service, in Kiswahili.', 'Somo kutoka ibada ya kwanza.', 0);

INSERT INTO categories (id, type, slug, name_en, name_sw) VALUES
  (1, 'news', 'announcements', 'Announcements', 'Matangazo'),
  (2, 'news', 'church-life', 'Church life', 'Maisha ya kanisa'),
  (3, 'article', 'devotionals', 'Devotionals', 'Tafakari'),
  (4, 'article', 'teaching', 'Teaching', 'Mafundisho');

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
