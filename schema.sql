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

-- Mga totoong movies (galing sa admin panel). Poster ay filename sa images/ folder
INSERT INTO movies (title, genre, runtime, description, price, poster, status) VALUES
('Lily', 'Adventure,Fantasy', '2h 04m', 'Keith Deligro’s take on the folklore horror genre is wildly chaotic but profoundly tragic. Lily follows the titular character (Shaina Magdayao), who is rumored to be an aswang, as she goes to Manila in search of her former lover who betrayed her.', 250, '196af2a29009e4ab.webp', 'now_showing'),
('Huwebes Huwebes', 'Sci-Fi,Action', '1h 52m', 'Three stories about drug-related issues: a fisherman who suspects his friend might be involved in drug dealing; a drug criminal who forms a connection with a blind young woman while infiltrating her home; and a young man dealing with his own aspirations in the middle of a drug war.', 280, '703a09277048b935.webp', 'now_showing'),
('Di Ingon Nato', 'Romance,Drama', '1h 48m', 'We hardly ever see local zombie movies, and the most famous one is Mikhail Red\'s Block Z. But have you considered checking out Di Ingon Nato (Not Like Us)?', 220, '7e0b4a2c52715443.webp', 'now_showing'),
('Ang Damgo ni Eleuteria (Eleuteria’s Dream)', 'Family,Animation', '1h 36m', 'Remton Siega Zuasola’s feature-film debut follows the story of a young island girl who is forced to marry a foreigner. We see her reluctantly travel to their island’s boat port together with her family and friends while they try to constantly convince and reassure her that this is all for the betterment of their family’s future and for herself as well.', 200, '06b43be95a904c8e.webp', 'now_showing'),
('Confessional', 'Mystery,Thriller', '2h 10m', 'Before he made the biggest historical Filipino epics like Heneral Luna and Goyo, Jerrold Tarog once created a satirical indie mockumentary that examines our Filipino culture and the concept of subjectivity in the media.', 260, '0efd11f0364c34c2.webp', 'now_showing'),
('Aberya', 'Comedy,Feel-good', '1h 42m', 'Four interconnected stories revolving around four interesting characters—Lourd, a popular egomaniac boxer; Angel, an abused nun-turned-prostitute seeking revenge; Mike, an eccentric drug dealer fascinated with time travel; and Eve, a woman caught up in an infamous sex scandal—collide in this visually trippy tale of sex, violence, and drugs.', 230, 'ba010798d05a6dd7.webp', 'now_showing'),
('Magbuwag Ta Kay…', 'Action', '1h 42m', 'Rowell Ucat, also known online as “Medyo Maldito”, once starred in a Cebuano romantic comedy centered around a couple on the verge of breaking up, while trying to cherish their last moments together. He was paired with Akiko Solon, the one who heavily carried the entirety of the movie.', 250, '527204bea2408295.webp', 'now_showing');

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
(6, CURDATE() + INTERVAL 2 DAY,    '18:30:00', 'Cinema 3'),
(7, CURDATE(),                     '18:30:00', 'Cinema 3'),
(7, CURDATE() + INTERVAL 1 DAY,    '12:30:00', 'Cinema 2');