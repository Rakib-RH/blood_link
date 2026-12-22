# Blood Link / Blood Connect — Smart Blood Bank Management System

**Live Website:** [https://bloodlink-rh.free.nf/](https://bloodlink-rh.free.nf/)

A full-stack **Blood Bank & Voluntary Donor Management System** built with **PHP (PDO)**, **MySQL**, **HTML/CSS**, and **Vanilla JavaScript**. Blood Link connects emergency patients, hospitals, and verified voluntary donors with real-time blood stock tracking, automatic 90-day medical cooldown management, an interactive eligibility checker, a database-connected smart assistant, and privacy-first in-app messaging.

---

## Key Features

- **Real-Time Donor Search & Filtering** — Search available donors by blood group (`A+`, `A-`, `B+`, `B-`, `O+`, `O-`, `AB+`, `AB-`), district, and neighborhood/area via AJAX (`api/search_donors.php`).
- **Automatic 90-Day Cooldown System** — Donors who log a donation are automatically marked as `Not Available (Cooldown)` for 90 days and restored to `Available` once eligible again.
- **Live Blood Bank Stock Inventory** — Displays up-to-date blood bag availability for all 8 blood groups, managed directly from the Admin Panel.
- **Emergency & Normal Blood Requests** — Users can submit blood requests with urgency levels (`Emergency` / `Normal`), hospital details, and required dates; admins review, approve, and mark requests fulfilled.
- **Donation Eligibility Checker** — Interactive `eligibility.php` tool to help prospective donors verify whether they meet medical criteria before donating.
- **Smart Database-Connected Assistant** — Built-in floating assistant (`api/assistant.php`) that queries live MySQL donor availability, cooldown counts, and blood stock in real time.
- **Privacy-First In-App Messaging** — Direct private messaging between donors, receivers, and administrators (`user/messages.php`, `admin/messages.php`, `api/message_handler.php`) without exposing personal phone numbers unless opted in.
- **Role-Based Dashboards**
  - **User / Donor Dashboard:** Profile management, donation history, cooldown countdown, request tracking, and inbox.
  - **Admin Dashboard:** Manage users & donor verification, approve/fulfill blood requests, update blood stock units, and respond to user messages.
- **Security Best Practices** — PDO prepared statements, CSRF token verification on forms, password hashing, HTML output escaping (`htmlspecialchars`), and role-based route protection (`includes/auth_check.php`).

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8+ (PDO, strict types) |
| Database | MySQL 8.0 / MariaDB 10.4+ |
| Frontend | HTML5, CSS3, Vanilla JavaScript (Fetch/AJAX) |
| Local Server | XAMPP (Apache + MySQL) |

---

## Project Structure

```text
blood_link/
├── admin/
│   ├── dashboard.php          # Admin overview & metrics
│   ├── manage_requests.php    # Approve / fulfill blood requests
│   ├── manage_stock.php       # Manage 8 blood group inventories
│   ├── manage_users.php       # User & donor verification management
│   └── messages.php           # Admin inbox
├── api/
│   ├── assistant.php          # Live MySQL-backed smart assistant endpoint
│   ├── message_handler.php    # AJAX private messaging endpoint
│   └── search_donors.php      # AJAX donor search & filter endpoint
├── assets/
│   ├── css/style.css          # Application stylesheet
│   └── js/
│       ├── assistant.js       # Floating assistant UI logic
│       └── main.js            # Core UI & AJAX interactions
├── config/
│   └── db.php                 # PDO connection, CSRF, flash & cooldown helpers
├── database/
│   └── blood_link.sql         # Complete schema & demo seed data
├── includes/
│   ├── auth_check.php         # Session & role guards
│   ├── footer.php             # Shared footer & chatbot widget
│   └── header.php             # Shared navigation bar
├── user/
│   ├── dashboard.php          # Donor/user overview & cooldown status
│   ├── messages.php           # User private inbox
│   ├── my_requests.php        # User's blood requests
│   └── profile.php            # Profile & availability settings
├── eligibility.php            # Interactive donation eligibility checker
├── index.php                  # Public landing page & live blood stock
├── login.php                  # User & admin login
├── logout.php                 # Session logout
├── register.php               # Donor/user registration
├── requests.php               # Public approved blood requests board
└── search.php                 # Donor search page
```

---

## Local Setup (XAMPP)

1. **Clone the repository** into your XAMPP `htdocs` folder:
   ```bash
   git clone https://github.com/Rakib-RH/blood_link.git
   ```
2. **Start Apache & MySQL** from the XAMPP Control Panel.
3. **Import the database:**
   - Open phpMyAdmin at `http://localhost/phpmyadmin`.
   - Import `database/blood_link.sql` (this automatically creates the `bloodlink` database, all 5 tables, and realistic demo data).
4. **Configure database credentials (optional):**
   - Default XAMPP credentials (`localhost`, `root`, empty password, database `bloodlink`) are pre-configured in `config/db.php`. Update them if your MySQL setup differs.
5. **Run the application:**
   - Open `http://localhost/blood_link/` in your browser.
   - Demo login accounts are listed at the top of `database/blood_link.sql`.

---

## Database Schema

The `bloodlink` database consists of 5 relational tables:
- `users` — Donors, receivers, and admin accounts with blood group, location, verification, and cooldown status.
- `blood_stock` — Available blood bag units for all 8 blood groups.
- `blood_requests` — Patient blood requests with urgency (`Normal` / `Emergency`) and status (`Pending` / `Approved` / `Fulfilled`).
- `donations` — Historical log of completed donations.
- `messages` — Private in-app messages between users and admins.

---

## Author

**Md. Rakib Hasan** — [@Rakib-RH](https://github.com/Rakib-RH)
