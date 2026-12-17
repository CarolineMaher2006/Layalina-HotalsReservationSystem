-- Layalina schema (MySQL 8+ / MariaDB 10.5+)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications, booking_status_history, payments, bookings, room_availability_blocks,
  room_images, hotel_images, hotel_facilities, facilities, rooms, hotel_admin_assignments, hotels,
  cities, testimonials, images, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name     VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL,
  phone         VARCHAR(30)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('CUSTOMER','HOTEL_ADMIN','SYSTEM_ADMIN') NOT NULL DEFAULT 'CUSTOMER',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at TIMESTAMP NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Binary image store (photos are saved here and served by /media/{id}).
CREATE TABLE images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  mime_type  VARCHAR(60) NOT NULL,
  data       LONGBLOB NOT NULL,
  byte_size  INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cities (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name      VARCHAR(80) NOT NULL,
  name_ar   VARCHAR(80) NOT NULL,
  tagline   VARCHAR(160) NOT NULL DEFAULT '',
  tagline_ar VARCHAR(190) NOT NULL DEFAULT '',
  image_id  INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cities_name (name),
  CONSTRAINT fk_cities_image FOREIGN KEY (image_id) REFERENCES images(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hotels (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  city_id        INT UNSIGNED NOT NULL,
  name           VARCHAR(150) NOT NULL,
  name_ar        VARCHAR(150) NULL,
  address        VARCHAR(255) NOT NULL,
  address_ar     VARCHAR(255) NULL,
  short_description VARCHAR(220) NOT NULL DEFAULT '',
  description    TEXT NOT NULL,
  description_ar TEXT NULL,
  star_rating    TINYINT UNSIGNED NOT NULL DEFAULT 3,
  is_featured    TINYINT(1) NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_hotels_city (city_id, is_active),
  KEY idx_hotels_rating (star_rating),
  CONSTRAINT fk_hotels_city FOREIGN KEY (city_id) REFERENCES cities(id),
  CONSTRAINT chk_hotels_stars CHECK (star_rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hotel_admin_assignments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  hotel_id    INT UNSIGNED NOT NULL,
  assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_assignment (user_id, hotel_id),
  KEY idx_assignment_hotel (hotel_id),
  CONSTRAINT fk_assign_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_assign_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE facilities (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name    VARCHAR(80) NOT NULL,
  name_ar VARCHAR(80) NOT NULL,
  icon    VARCHAR(40) NOT NULL DEFAULT 'fa-star',
  PRIMARY KEY (id),
  UNIQUE KEY uq_facilities_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hotel_facilities (
  hotel_id    INT UNSIGNED NOT NULL,
  facility_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (hotel_id, facility_id),
  CONSTRAINT fk_hf_hotel    FOREIGN KEY (hotel_id)    REFERENCES hotels(id)     ON DELETE CASCADE,
  CONSTRAINT fk_hf_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rooms (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  hotel_id        INT UNSIGNED NOT NULL,
  name            VARCHAR(120) NOT NULL,
  name_ar         VARCHAR(120) NULL,
  description     TEXT NOT NULL,
  description_ar  TEXT NULL,
  bed_type        VARCHAR(60) NOT NULL,
  capacity        TINYINT UNSIGNED NOT NULL,
  price_per_night DECIMAL(10,2) NOT NULL,
  quantity        SMALLINT UNSIGNED NOT NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rooms_hotel (hotel_id, is_active),
  KEY idx_rooms_price (price_per_night),
  CONSTRAINT fk_rooms_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
  CONSTRAINT chk_rooms_price CHECK (price_per_night >= 0),
  CONSTRAINT chk_rooms_cap   CHECK (capacity >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hotel_images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  hotel_id   INT UNSIGNED NOT NULL,
  image_id   INT UNSIGNED NOT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_hi_hotel (hotel_id, sort_order),
  CONSTRAINT fk_hi_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
  CONSTRAINT fk_hi_image FOREIGN KEY (image_id) REFERENCES images(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE room_images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id    INT UNSIGNED NOT NULL,
  image_id   INT UNSIGNED NOT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_ri_room (room_id, sort_order),
  CONSTRAINT fk_ri_room  FOREIGN KEY (room_id)  REFERENCES rooms(id)  ON DELETE CASCADE,
  CONSTRAINT fk_ri_image FOREIGN KEY (image_id) REFERENCES images(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin-managed unavailability: "units" rooms of this type are unsellable between the dates.
CREATE TABLE room_availability_blocks (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id    INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date   DATE NOT NULL COMMENT 'exclusive, like check-out',
  units      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  reason     VARCHAR(160) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_block_room_dates (room_id, start_date, end_date),
  CONSTRAINT fk_block_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  CONSTRAINT chk_block_dates CHECK (end_date > start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference             VARCHAR(20) NOT NULL,
  user_id               INT UNSIGNED NOT NULL,
  hotel_id              INT UNSIGNED NOT NULL,
  room_id               INT UNSIGNED NOT NULL,
  check_in              DATE NOT NULL,
  check_out             DATE NOT NULL,
  nights                SMALLINT UNSIGNED NOT NULL,
  guests                TINYINT UNSIGNED NOT NULL,
  price_per_night       DECIMAL(10,2) NOT NULL COMMENT 'snapshot at booking time (FR-5.6)',
  total_price           DECIMAL(12,2) NOT NULL,
  status                ENUM('PENDING_PAYMENT','CONFIRMED','EXPIRED','CANCELLED','COMPLETED') NOT NULL DEFAULT 'PENDING_PAYMENT',
  expires_at            DATETIME NOT NULL COMMENT 'authoritative payment deadline (DB clock)',
  confirmed_at          DATETIME NULL,
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bookings_reference (reference),
  KEY idx_bookings_room_dates (room_id, check_in, check_out),
  KEY idx_bookings_status_exp (status, expires_at),
  KEY idx_bookings_user (user_id, created_at),
  KEY idx_bookings_hotel (hotel_id, status),
  CONSTRAINT fk_bookings_user  FOREIGN KEY (user_id)  REFERENCES users(id),
  CONSTRAINT fk_bookings_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id),
  CONSTRAINT fk_bookings_room  FOREIGN KEY (room_id)  REFERENCES rooms(id),
  CONSTRAINT chk_bookings_dates CHECK (check_out > check_in),
  CONSTRAINT chk_bookings_total CHECK (total_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id  INT UNSIGNED NOT NULL,
  method      ENUM('CARD','WALLET') NOT NULL,
  amount      DECIMAL(12,2) NOT NULL,
  status      ENUM('SUCCESSFUL','FAILED') NOT NULL,
  gateway_ref VARCHAR(40) NOT NULL,
  message     VARCHAR(190) NOT NULL DEFAULT '',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_payments_booking (booking_id),
  KEY idx_payments_status (status, created_at),
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking_status_history (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id  INT UNSIGNED NOT NULL,
  from_status VARCHAR(20) NULL,
  to_status   VARCHAR(20) NOT NULL,
  note        VARCHAR(190) NOT NULL DEFAULT '',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bsh_booking (booking_id, created_at),
  CONSTRAINT fk_bsh_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NULL,
  type       VARCHAR(30) NOT NULL,
  message    VARCHAR(255) NOT NULL,
  message_ar VARCHAR(255) NOT NULL DEFAULT '',
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read, created_at),
  CONSTRAINT fk_notif_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_notif_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE testimonials (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  author    VARCHAR(100) NOT NULL,
  location  VARCHAR(100) NOT NULL,
  quote     VARCHAR(400) NOT NULL,
  quote_ar  VARCHAR(500) NOT NULL DEFAULT '',
  rating    TINYINT UNSIGNED NOT NULL DEFAULT 5,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
