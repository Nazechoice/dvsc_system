# DCVS System

DCVS is a simple PHP and MySQL certificate verification system with separate admin and user workspaces. Administrators can create student accounts, upload certificates, assign them to student emails, and let students verify authenticity from a public verification portal.

## Features

- Role-based authentication for `admin` and `user`
- Admin-created student and staff accounts
- Admin dashboard with certificate, user, and verification activity overview
- Certificate upload with student email ownership and image storage
- Certificate search and management
- Student certificate ID delivery on login through email when server mail is configured
- Public verification portal with result logging
- User profile management
- Password update flow from the profile page
- Activity logging for sign-ins, uploads, and verification checks

## Admin Setup

Create at least one admin account directly in the `users` table or through your preferred setup script before using the admin area. The automatic default admin bootstrap is disabled in the application code for security.

## Tech Stack

- PHP
- MySQL / MariaDB
- Tailwind CSS via CDN
- XAMPP-friendly local setup

## Project Structure

```text
dcvs-system/
|-- admin/          # Admin dashboard and certificate management pages
|-- auth/           # Login, registration, and logout
|-- config/         # Database and shared app helpers
|-- database/       # SQL schema
|-- logs/           # Activity logs
|-- uploads/        # Uploaded certificate images
|-- user/           # User dashboard and profile/security pages
|-- verify/         # Public certificate verification flow
`-- index.php       # Landing page
```

## Local Setup

### 1. Put the project in XAMPP

Place the project inside your XAMPP web root:

```text
c:\xampp\htdocs\dcvs-system
```

### 2. Start Apache and MySQL

Open XAMPP Control Panel and start:

- Apache
- MySQL

### 3. Create the database

Create a database named:

```sql
dcvs_db
```

### 4. Import the schema

Import [database/schema.sql](/abs/path/c:/xampp/htdocs/dcvs-system/database/schema.sql:1) into `dcvs_db`.

This creates:

- `users`
- `certificates`
- `verification_logs`
- `email_notifications`

### 5. Confirm database connection settings

The current database config in [config/db.php](/abs/path/c:/xampp/htdocs/dcvs-system/config/db.php:1) is:

```php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "dcvs_db";
```

Update these values if your local MySQL setup is different.

### 6. Open the app

Visit:

```text
http://localhost/dcvs-system/
```

## How to Use

### Admin

1. Log in with an admin account.
2. Open the admin dashboard.
3. Create student accounts from the users page when needed.
4. Upload certificate records from the upload page using the student's email address.
5. Review certificates, users, and verification activity.

### User

1. Register with the same email address the admin used on your certificate, or let the admin create your account.
2. Log in to access the user dashboard.
3. After login, the system attempts to send your certificate IDs to your email.
4. View your assigned certificate IDs in the dashboard and use them in the verification portal.
5. Update your profile and password from the profile page.

### Verification Portal

Visitors can verify certificates by:

- Certificate ID
- Student name

Each search is logged in the `verification_logs` table.

## Notes

- Uploaded certificate images are stored in the `uploads/` directory.
- The server uses PHP `mail()` for certificate ID email delivery. If mail is not configured in XAMPP, delivery attempts are logged and users still see their assigned IDs in the dashboard.
- Activity entries are appended to `logs/activity.log`.
- The app uses server-side session handling for authentication state.
- Passwords are stored with hashing support, with fallback support for older plain-text records during login migration.

## Recommended Next Steps

- Add certificate edit and delete actions
- Add search filters by date or course
- Add pagination for long certificate and user lists
- Add SMTP or API-based email delivery for production
- Move Tailwind from CDN to a compiled asset pipeline for production
- Add CSRF protection and stronger production hardening

## License

No license has been defined yet.
