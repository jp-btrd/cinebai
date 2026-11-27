-- ============================================================
-- Cine Bai - database schema (PF102 Final Project)
-- Paano i-import: phpMyAdmin > Import > piliin itong file > Go.
-- BABALA: dina-drop nito ang mga table para fresh ulit, kaya
-- mabubura lahat ng data pag na-import ulit.
-- ============================================================

CREATE DATABASE IF NOT EXISTS cinebai_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinebai_db;

-- i-drop muna yung may foreign key (child tables), tsaka yung parents
DROP TABLE IF EXISTS booking_seats;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS showtimes;
DROP TABLE IF EXISTS movies;
DROP TABLE IF EXISTS users;

-- USERS: ang _ci na collation ay hindi case-sensitive,
-- kaya "Wilzone" at "wilzone" ay pareho lang sa UNIQUE
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  category      ENUM('regular','student','pwd','senior') NOT NULL DEFAULT 'regular',
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- MOVIES: genre ay comma-separated, hal. 'Adventure,Fantasy' (ipinapakita sa page na may ' · ')
-- poster ay filename lang (hal. img1.jpg), nasa images/ folder yung file
CREATE TABLE movies (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  genre       VARCHAR(100) NOT NULL,
  runtime     VARCHAR(20)  NOT NULL,          -- text, hal. '2h 04m'
  description TEXT NOT NULL,
  price       DECIMAL(8,2) NOT NULL,          -- default na presyo ng ticket
  poster      VARCHAR(255) NOT NULL DEFAULT '',
  trailer_url VARCHAR(255) NOT NULL DEFAULT '',
  status      ENUM('now_showing','coming_soon') NOT NULL DEFAULT 'now_showing',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- SHOWTIMES: price ay optional, pag NULL ginagamit yung price ng movie
-- Pag nabura ang movie na WALANG booking, kasama nang mabubura ang showtimes niya (CASCADE).
-- Pag may booking, hindi mabubura kasi RESTRICT ang bookings.showtime_id
CREATE TABLE showtimes (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  movie_id  INT UNSIGNED NOT NULL,
  show_date DATE NOT NULL,
  show_time TIME NOT NULL,
  hall      VARCHAR(30) NOT NULL,
  price     DECIMAL(8,2) NULL DEFAULT NULL,
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- BOOKINGS
CREATE TABLE bookings (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reference        VARCHAR(20) NOT NULL UNIQUE,
  user_id          INT UNSIGNED NOT NULL,
  showtime_id      INT UNSIGNED NOT NULL,
  quantity         INT UNSIGNED NOT NULL,
  original_total   DECIMAL(10,2) NOT NULL,
  discount_percent INT UNSIGNED NOT NULL DEFAULT 0,
  total            DECIMAL(10,2) NOT NULL,
  status           ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  booked_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- RESTRICT = bawal burahin ang user o showtime na may booking pa.
  -- Para hindi aksidenteng mabura ang booking history
  FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE RESTRICT,
  FOREIGN KEY (showtime_id) REFERENCES showtimes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- BOOKING_SEATS: ang UNIQUE(showtime_id, seat_code) ang pumipigil
-- na maibook ng dalawang tao yung parehong upuan sa iisang showtime
CREATE TABLE booking_seats (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id  INT UNSIGNED NOT NULL,
  showtime_id INT UNSIGNED NOT NULL,
  seat_code   VARCHAR(5) NOT NULL,            -- hal. A1, C7
  UNIQUE KEY unique_seat (showtime_id, seat_code),
  -- pag nabura ang booking, kasama nang mabubura yung mga seat niya (CASCADE)
  FOREIGN KEY (booking_id)  REFERENCES bookings(id)  ON DELETE CASCADE,
  FOREIGN KEY (showtime_id) REFERENCES showtimes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin account. username: admin   password: Admin@12345
-- Ang hash ay ginawa gamit ang PHP: password_hash('Admin@12345', PASSWORD_DEFAULT)
INSERT INTO users (username, email, password_hash, category, role) VALUES
('admin', 'admin@cinebai.local', '$2y$10$U56VBLetDscoT3h8M60b8Ol8GA6Gw3jVW4WaQojQ6IaOiVJOjmQsK', 'regular', 'admin');

-- Yung 6 na movies galing sa dating get_movies()
INSERT INTO movies (title, genre, runtime, description, price, poster, status) VALUES
('ANG HULING MWAH',        'Adventure,Fantasy', '2h 04m', 'till we kiss forever',                    250, 'img1.jpg', 'now_showing'),
('ANG PANDAY',             'Sci-Fi,Action',     '1h 52m', 'sword attackers',                         280, 'img2.jpg', 'now_showing'),
('PANO MO NASABE?',        'Romance,Drama',     '1h 48m', 'how do you know?, im not you!',           220, 'img3.jpg', 'now_showing'),
('STOP, LOOK, AND LISTEN!','Family,Animation',  '1h 36m', 'i cant speak tagalog, pure english only', 200, 'img4.jpg', 'now_showing'),
('AKO ANG PUMATAY',        'Mystery,Thriller',  '2h 10m', 'me, myself, and I',                       260, 'img5.jpg', 'now_showing'),
('THE LAST WATER BENDER',  'Comedy,Feel-good',  '1h 42m', 'water gun master',                        230, 'img6.jpg', 'now_showing');

-- Sample showtimes: CURDATE() ay petsa ngayon, kaya laging upcoming kahit kailan i-import
INSERT INTO showtimes (movie_id, show_date, show_time, hall) VALUES
(1, CURDATE(),                     '15:30:00', 'Cinema 1'),
(1, CURDATE() + INTERVAL 1 DAY,    '18:30:00', 'Cinema 1'),
(2, CURDATE(),                     '18:30:00', 'Cinema 2'),
(2, CURDATE() + INTERVAL 1 DAY,    '21:00:00', 'Cinema 2'),
(3, CURDATE(),                     '12:30:00', 'Cinema 3'),
(3, CURDATE() + INTERVAL 1 DAY,    '15:30:00', 'Cinema 3'),
(4, CURDATE(),                     '12:30:00', 'Cinema 1'),
(4, CURDATE() + INTERVAL 1 DAY,    '12:30:00', 'Cinema 1'),
(5, CURDATE(),                     '21:00:00', 'Cinema 2'),
(5, CURDATE() + INTERVAL 2 DAY,    '21:00:00', 'Cinema 2'),
(6, CURDATE() + INTERVAL 1 DAY,    '15:30:00', 'Cinema 3'),
(6, CURDATE() + INTERVAL 2 DAY,    '18:30:00', 'Cinema 3');
