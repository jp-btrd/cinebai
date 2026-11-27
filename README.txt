CINE BAI CINEMA - PF102 FINAL PROJECT
=====================================
A cinema website made with plain PHP (PDO) and MySQL/MariaDB (XAMPP + phpMyAdmin).
Two kinds of accounts: USER (books tickets) and ADMIN (manages the cinema).

HOW TO RUN (XAMPP)
1. Open the XAMPP Control Panel and start Apache and MySQL.
2. Copy the "cinebai" folder to C:\xampp\htdocs\
3. Open http://localhost/phpmyadmin, click Import, choose schema.sql, then click Go.
   (This creates the database cinebai_db with its tables and sample data.
    WARNING: importing again deletes all data and starts fresh.)
4. Open http://localhost/cinebai/login.php
   Database settings are in db.php (host localhost, user root, empty password, database cinebai_db).

DEMO ACCOUNT
- Admin:  username admin   password Admin@12345
- Users:  click "Create an account" on the login page (new accounts are always regular users).

FEATURES
User side
- Register and log in (username or email), with a "remember my username" cookie.
- Browse movies: Now Showing / Coming Soon tabs, search by title, filter by genre.
- Movie details page with upcoming showtimes and trailer link.
- Choose a showtime and seats on a seat map. Taken seats are disabled.
- Discount by customer category (Student, PWD, Senior = 20%); the price is computed on the server.
- My bookings: Upcoming and Past, status, seats, cancel (before the showtime), printable e-ticket.
- Profile: change username and password.
Admin side
- Dashboard: movies, users, bookings, tickets sold, total sales (confirmed bookings only),
  sales per movie, and the 5 latest bookings.
- Movies: Create, Read, Update, Delete with poster upload.
- Showtimes: Create, Read, Update, Delete (movie, date, time, hall, optional price).
  A hall cannot be double-booked at the same date and time.
  A showtime that already has bookings is locked (only its price can be changed).
- Bookings: list with filters (reference/username, movie, date, status) and cancel.
- Users: change role (user/admin) and category (discount), delete users.
  Rules: an admin cannot change or delete themselves, the last admin cannot be removed,
  and a user with bookings cannot be deleted (booking history is kept).

SECURITY (what to explain in the presentation)
- Prepared statements (PDO ?) for every query that uses user input.
- Passwords are stored with password_hash and checked with password_verify.
- Output is escaped with e() (htmlspecialchars).
- Sessions: session_regenerate_id on login, session cookie settings (httponly, samesite),
  require_login() and require_admin() guards. The role and category are re-read from the
  database on every page, so a demoted admin loses access immediately.
- CSRF tokens on every POST form (including logout).
- Server-side validation: seats, showtimes, prices, uploads. The server never trusts a total,
  role, category or price sent by the browser.
- Poster upload: size limit, extension whitelist, getimagesize() check, random file name,
  and images/.htaccess so no PHP file can run inside images/.
- Bookings use a database transaction, and UNIQUE(showtime_id, seat_code) stops two people
  from booking the same seat. Booking history is protected with ON DELETE RESTRICT.

DATABASE TABLES (schema.sql)
users, movies, showtimes, bookings, booking_seats

FOLDER STRUCTURE
cinebai/
  login.php, register.php, logout.php, profile.php   - accounts
  movies.php, movie.php                              - movie list and details
  book.php, bookings.php, booking_cancel.php, ticket.php - booking, My bookings, cancel, e-ticket
  includes.php                                       - shared functions (session, guards, CSRF, discounts, seats)
  db.php                                             - PDO database connection
  header.php, footer.php, style.css                  - shared layout and design
  admin/                                             - admin pages
    dashboard.php
    movies.php, movie_add.php, movie_edit.php, movie_delete.php, movie_form.php, movie_helpers.php
    showtimes.php, showtime_add.php, showtime_edit.php, showtime_delete.php, showtime_form.php, showtime_helpers.php
    bookings.php, booking_cancel.php
    users.php, user_role.php, user_category.php, user_delete.php, user_helpers.php
    admin_nav.php
  images/                                            - movie posters (uploads go here too) + .htaccess
  schema.sql                                         - database structure and sample data

Every PHP file starts with a short comment that says what the file does, which tables it uses,
and which PHP concepts it shows.

NOTE FOR THE PROFESSOR (SUBMISSION CONTENTS)
The project instructions say the zip should contain code files only. This zip also contains
a few non-code files on purpose, because the system does not run without them:
- schema.sql - the database structure and sample data, imported through phpMyAdmin.
- images/ (and images/.htaccess) - the movie posters shown on the pages.
- README.txt - this file.
The old data/users.json from the midterm is no longer used. All accounts are now in MySQL.

TEAM
- John Wilson Babiera
- Edgardo Ortega
- John Patrick Butardo
Midterm roles: Babiera - accounts and login; Ortega - movies and booking; Butardo - design and documentation.
Final project duties: (group to fill in)
