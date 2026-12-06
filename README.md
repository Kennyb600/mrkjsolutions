# MRKJ Solutions Help Desk — Client Support & Issue Tracking Software

**MRKJ Solutions Help Desk** is a centralized, database-driven Help Desk software platform designed for companies and development teams to manage client support requests. Companies log software issues directly through the portal, while developers use a clean, card-based dashboard to track, prioritize, and resolve technical support tickets efficiently.

## System Requirements
- **Web Server:** Apache (XAMPP with `mod_rewrite` enabled)
- **PHP:** PHP 7.2+ / PHP 8.x (`pdo_mysql`, `gd`, `mbstring` extensions)
- **Database:** MariaDB 10.4+ or MySQL 8.0+
- **Dependency Manager:** Composer (for PHPMailer)
- **SMTP Sandbox:** Mailtrap (or another authenticated SMTP server) for transactional email testing

## Project Structure
```text
mrkjsolutions/
├── app/
│   ├── Controllers/      # AuthController, HomeController, TicketController, CategoryController, AdminController
│   ├── Core/             # Database (PDO), Auth, Env, Mailer, UploadHandler, Validator, Flash, View, Helpers
│   ├── Models/           # UserModel, ClientModel, CategoryModel, TicketRepository, ActivityLogModel
│   └── Views/            # Bootstrap 5 layouts, partials, auth forms, ticket cards, and admin views
├── database/
│   └── schema.sql        # Normalized 5-table MariaDB/MySQL schema + demonstration seed data
├── docs/
│   └── ERD.md            # Entity Relationship Diagram and schema notes
├── public/
│   ├── assets/           # Custom CSS and JavaScript
│   ├── uploads/          # Safe server-renamed screenshot uploads (.htaccess blocks script execution)
│   └── index.php         # Front controller & route dispatcher
├── vendor/               # Composer dependencies (PHPMailer)
├── .env.example          # Placeholder environment & SMTP configuration
└── composer.json         # Dependency manifest
```

## Setup Instructions (XAMPP)
1. Place the project folder in `c:\xampp\htdocs\mrkjsolutions`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Install PHP dependencies if `vendor/` is not present:
   ```bash
   composer install
   ```
4. Import [database/schema.sql](database/schema.sql) into MariaDB/MySQL (via phpMyAdmin or CLI):
   ```bash
   mysql -u root < database/schema.sql
   ```
5. Copy `.env.example` to `.env` and fill in your local database and SMTP credentials (never commit `.env` to GitHub).
6. Open `http://localhost:8080/mrkjsolutions/` (or `http://localhost/mrkjsolutions/` depending on your XAMPP Apache port).

## Demonstration Accounts
All seeded accounts use the password: `Password123!`

| Role | Email | Capabilities |
| :--- | :--- | :--- |
| `admin` (Help Desk Administration) | `admin@mrkjsolutions.local` | Full system access: triage/resolve tickets, manage categories, users/roles, CSV import/export, and activity logs |
| `technician` (Technician / Support Officer) | `tech@mrkjsolutions.local` | View all client tickets, assign/triage/resolve issues, and reply in ticket threads |
| `user` (Client) | `j.blake@acmelogistics.com` | Log tickets with screenshots; view, edit, delete, and reply on Acme Logistics tickets |
| `user` (Client) | `elena@northstarretail.io` | Log tickets with screenshots; view, edit, delete, and reply on Northstar Retail tickets |
| `user` (Client) | `j.wray@mrkjsolutions.local` | Joel Wray (Joel Ltd.) — password `P@$$w0rd` |
| `technician` (Technician / Support Officer) | `r.nunes@mrkjsolutions.local` | Royon Nunes — password `P@$$w0rd` |

## Implemented Features & Enhancements
- **Core CRUD & Workflow:** Card-based developer/client dashboard, ticket creation with optional screenshot upload, editing, developer triage/resolution notes, and `POST`-only deletion.
- **Authentication & Authorization:** Registration, login (`password_hash` / `password_verify`, `session_regenerate_id`), `POST` logout, ownership isolation (`user`), and elevated administrator controls (`admin`).
- **Transactional Email (PHPMailer SMTP):** Registration welcome email, new ticket confirmation email, and ticket status update email.
- **Enhancement 1 — Search & Filtering:** Keyword, status, and priority filtering on the ticket queue.
- **Enhancement 2 — Dashboard Statistics:** Live SQL-aggregated counts for Total, Open, In Progress, and Resolved/Closed tickets.
- **Enhancement 3 (Bonus) — CSV Import & Export (Admin Only):** Bulk ticket import from CSV (with downloadable sample template) and Excel-compatible CSV export.
- **Admin Audit & Governance:** Issue category management (`/categories`), user/role management with self-demotion/deactivation guard (`/admin/users`), and system activity log (`/admin/activity-log`).

## Security Controls
- PDO prepared statements for all database queries (`ATTR_EMULATE_PREPARES => false`).
- Output escaping via `e()` (`htmlspecialchars` with `ENT_QUOTES`).
- Per-session CSRF tokens (`csrf_token()` / `verify_csrf_token()`) on all `POST` forms.
- Safe image upload validation (MIME/header check, 2 MB limit, random server-generated filenames, `.htaccess` blocking script execution in `public/uploads/`).
- Environment secrets kept in `.env` (excluded via `.gitignore`; `.env.example` contains placeholders only).

## Known Limitations
- Transactional emails require valid SMTP credentials in `.env`; if unconfigured, ticket/account operations still succeed and SMTP failures are logged safely to the server error log.
- Bulk CSV import expects `.csv` files (Microsoft Excel `.xlsx` workbooks should be saved as **CSV (Comma delimited)** before uploading).
