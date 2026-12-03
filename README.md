# Pawsome

Pawsome is a web-based pet grooming appointment and records management system built with PHP and MySQL.

## Features

- Public service, pricing, booking, and contact pages
- Customer registration and login
- Pet profiles and pet media uploads
- Grooming appointment booking and scheduling
- Customer appointment tracking and reviews
- Staff appointment and grooming records
- Administrator dashboards, reports, notifications, and account management

## Requirements

- PHP 8 or later
- MySQL or MariaDB
- Apache, or another PHP-enabled web server
- XAMPP is recommended for local Windows development

## Local setup

1. Place the project in your web server directory, such as `C:\xampp\htdocs\Pawsome`.
2. Start Apache and MySQL in XAMPP.
3. Create a database named `pawsome_db`, or use a different database name.
4. Configure the database connection in `config/database.php`. A template is available in `config/database.example.php`.
5. Apply the SQL files in `database/` to create and update the required tables and columns.
6. Open `http://localhost/Pawsome/test_connection.php` to verify the database connection.
7. Open `http://localhost/Pawsome/` to use the public website.

## Database migrations

SQL scripts are stored in `database/`. Apply them in a suitable order for the application's features. Review migration files before running them against an existing or production database.

When using notifications, apply `database/create_customer_notifications.sql` and the notification-related migrations required by the current database. Preserve database backups before making schema changes.

## Main areas

| Area | URL |
|---|---|
| Public website | `http://localhost/Pawsome/` |
| Customer login | `http://localhost/Pawsome/customer/login.php` |
| Customer registration | `http://localhost/Pawsome/customer/register.php` |
| Customer dashboard | `http://localhost/Pawsome/customer/dashboard.php` |
| Staff dashboard | `http://localhost/Pawsome/staff/dashboard.php` |
| Administrator dashboard | `http://localhost/Pawsome/admin/dashboard.php` |

## Project structure

- `admin/` - Administrator pages and tools
- `assets/` - CSS, JavaScript, and images
- `config/` - Database configuration
- `customer/` - Public customer account and booking pages
- `database/` - SQL schema and migration scripts
- `includes/` - Shared PHP helpers and page components
- `staff/` - Staff portal pages
- `uploads/` - Uploaded application media

## Documentation

See [USER_MANUAL.md](USER_MANUAL.md) for account, booking, staff, administrator, and troubleshooting instructions.
