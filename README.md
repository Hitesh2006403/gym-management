# IronPulse — Gym Management and Fitness Services Portal

A complete end-to-end web-based Gym Management System built with **HTML5, CSS3, JavaScript, jQuery, jQuery AJAX, PHP 8 (PDO), and MySQL**.

## Features & Modules

- **Role-Based Authentication**: Separate portals for **Admin**, **Trainer**, and **Member** with `password_hash()` / `password_verify()`, session management, and CSRF protection.
- **Admin Dashboard**: Live KPIs (Total Members, Active/Expired Memberships, Active Trainers, Today's Attendance, Monthly Revenue), recent registrations, recent payments, today's check-ins, and renewal alerts.
- **Member Management**: Register members with auto-generated unique Member IDs (`GYM-YYYY-XXXX`), search/filter, edit, view full member profile, and activate/deactivate accounts.
- **Membership Management**: Database-driven plans (`Monthly`, `Quarterly`, `Half-Yearly`, `Yearly`), server-side expiry date calculation, plan assignment/renewal, and `Active` / `Expired` / `Pending` status tracking.
- **Payment Management**: Record full or partial payments, real-time pending balance calculation, server-side rejection of negative or over-balance payments, auto-generated receipt numbers (`RCP-YYYY-XXXX`), and printable receipts.
- **Attendance Management**: Daily check-in and check-out with both database `UNIQUE(member_id, attendance_date)` constraint and server-side duplicate check-in prevention.
- **Trainer Management**: Add trainer profiles, track availability, and assign trainers to members.
- **Workout Plan Management**: Create structured workout routines (exercise name, sets, reps, schedule, start date) visible to assigned members.
- **Reports & Search**: Monthly revenue collections, payment method breakdown, and filterable membership/balance reports.
- **Member & Trainer Portals**: Strictly scoped views where members see only their own records and trainers manage workouts for their assigned members.

## Setup (XAMPP / Local MySQL + PHP 8)

1. **Import the Database**:
   - Start Apache & MySQL in XAMPP (or your local MySQL server).
   - Open phpMyAdmin or MySQL CLI and import `database/gym_management_db.sql`.
     ```bash
     mysql -u root < database/gym_management_db.sql
     ```
2. **Configure Database Connection**:
   - `config/db.php` defaults to `127.0.0.1:3306`, database `gym_management_db`, user `root`, empty password.
   - Override via environment variables (`GYM_DB_HOST`, `GYM_DB_PORT`, `GYM_DB_NAME`, `GYM_DB_USER`, `GYM_DB_PASS`, `GYM_DB_SOCKET`) if needed.
3. **Run the Application**:
   - Place the project folder in `htdocs` (XAMPP) or run PHP's built-in server from the project root:
     ```bash
     php -S 127.0.0.1:8080
     ```
   - Open `http://127.0.0.1:8080` in your browser.

## Demo Login Credentials

| Role | Email / Username | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@gym.local` / `admin` | `admin123` |
| **Trainer** | `vikram@gym.local` / `vikram` | `trainer123` |
| **Member** | `aarav@gym.local` / `aarav` | `member123` |

## Hosting on Aiven (`aiven.io`) + PHP Cloud Host (Render / Railway / Fly.io)

> **Important:** **Aiven (`aiven.io`)** is a **managed database host** (for MySQL), not a PHP web app host. To host the complete project online, host the **MySQL database on Aiven** and the **PHP 8 app** on a PHP/Docker host (such as Render, Railway, Fly.io, or a VPS).

1. **Create MySQL on Aiven (`aiven.io`)**:
   - Create a **MySQL** service in the Aiven Console.
   - Copy the **Service URI** (`mysql://avnadmin:PASSWORD@HOST:PORT/defaultdb?ssl-mode=REQUIRED`) and download the **`ca.pem`** SSL certificate.
2. **Import the Aiven Schema**:
   - Run the Aiven-compatible schema (imports directly into `defaultdb`):
     ```bash
     mysql "mysql://avnadmin:PASSWORD@HOST:PORT/defaultdb?ssl-mode=REQUIRED" < database/aiven_schema.sql
     ```
3. **Deploy the PHP App (using the included `Dockerfile`)**:
   - Push this folder to GitHub and deploy as a **Docker Web Service** on Render / Railway / Fly.io.
   - Place `ca.pem` in the container (or mount it) and set these environment variables on your PHP host:
     - `GYM_DB_URI` = your Aiven MySQL Service URI
     - `GYM_DB_SSL_CA` = path to `ca.pem` (e.g. `/var/www/html/config/ca.pem`)
