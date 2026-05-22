# Room / Facility Booking System - CS382 Enhanced Version

A beginner-friendly college web project built with plain PHP, MySQL with PDO, external CSS, jQuery, AJAX, and a small OOP structure.

## CS382 Features

- User registration and login/logout with sessions
- User and admin roles
- View rooms and room details
- Submit booking requests with normal secure POST forms
- AJAX room availability checking on the booking page
- Live jQuery room search/filter on the rooms page
- jQuery fade-out behavior for success/error messages
- Admin dashboard
- Add, edit, and delete rooms
- Inline room delete confirmation without browser popups
- Approve or reject booking requests
- Prevent double booking for the same room, date, and overlapping time
- Booking statuses: pending, approved, rejected
- Input validation, prepared statements, output escaping, and CSRF protection
- Simple OOP classes for database, booking, and room logic

## Sample Accounts

Use these after importing `database.sql`.

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@example.com | password |
| User | user@example.com | password |

## Project Structure

```text
ticket-booking-system/
|-- admin/
|   |-- dashboard.php
|   `-- manage_rooms.php
|-- ajax/
|   `-- check_availability.php
|-- assets/
|   |-- css/
|   |   `-- style.css
|   |-- img/
|   |   `-- logo.svg
|   `-- js/
|       |-- jquery.min.js
|       `-- script.js
|-- classes/
|   |-- Booking.php
|   |-- Database.php
|   `-- Room.php
|-- config/
|   `-- db.php
|-- database_migrations/
|   `-- add_room_cancellation.sql
|-- includes/
|   |-- admin_check.php
|   |-- auth_check.php
|   |-- csrf.php
|   |-- footer.php
|   `-- header.php
|-- book.php
|-- database.sql
|-- index.php
|-- login.php
|-- logout.php
|-- my_bookings.php
|-- README.md
|-- register.php
|-- room.php
`-- rooms.php
```

## Setup with Laragon

1. Open Laragon and start Apache and MySQL.
2. Place this project folder inside:

```text
C:\laragon\www\ticket-booking-system
```

3. Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

4. Click **Import**, choose `database.sql`, and run the import.
5. Open the project in your browser:

```text
http://localhost/ticket-booking-system
```

## Database Configuration

The database connection is in `config/db.php`.

Default Laragon settings are already used:

```php
$host = 'localhost';
$dbname = 'room_booking_system';
$dbUser = 'root';
$dbPass = '';
```

The CS382 OOP helper in `classes/Database.php` uses the same database settings.

## Existing Database Migration

If you already imported an older version of the database, run this file in HeidiSQL before using room cancellation:

```text
database_migrations/add_room_cancellation.sql
```

This migration only alters existing tables. It does not drop the database, delete existing data, or reset sample records.

## AJAX Availability Check

The booking page checks room availability without reloading the page.

When a user chooses a booking date, start time, and end time, jQuery sends a POST request to:

```text
ajax/check_availability.php
```

The request sends:

```text
room_id
booking_date
start_time
end_time
csrf_token
```

The endpoint validates the input, checks the session, checks CSRF, uses the `Booking` class, and returns JSON.

The normal booking submit button still uses the secure PHP POST flow. AJAX does not insert bookings.

## Double Booking Rule

The system checks for overlapping pending or approved bookings before inserting a new request.

Two bookings overlap when:

```text
existing_start_time < new_end_time
AND
existing_end_time > new_start_time
```

Rejected bookings are ignored, so a rejected time slot can be requested again.

## Notes for Students

- This project intentionally avoids heavy frameworks and package managers.
- jQuery is stored locally in `assets/js/jquery.min.js`.
- All database queries use PDO prepared statements.
- CSRF tokens are generated in `includes/csrf.php` and added to POST forms.
- Simple OOP classes live in `classes/`.
- Admin accounts are created from `database.sql`.
- New registered users automatically receive the `user` role.
- Rooms with no bookings can be deleted after inline confirmation.
- Rooms with booking records cannot be deleted, preserving booking history.
