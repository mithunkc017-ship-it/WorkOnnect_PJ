# WorkOnnect

<p>
  <strong>WorkOnnect</strong> is a web-based local services marketplace that connects customers with verified service professionals.
</p>

Customers can publish jobs, compare offers, schedule visits, communicate with workers, make payments, and submit reviews. Workers can manage profiles, availability, job offers, certificates, earnings, and work progress. Administrators operate the marketplace through verification, dispute, announcement, payment, settlement, and analytics tools.

---

## Table of Contents

- [Key Features](#key-features)
- [System Architecture](#system-architecture)
- [Technology Stack](#technology-stack)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Configuration](#configuration)
- [Database Setup and Migration](#database-setup-and-migration)
- [Application Roles](#application-roles)
- [Payment and Settlement Flow](#payment-and-settlement-flow)
- [Security Guidelines](#security-guidelines)
- [Operational Notes](#operational-notes)
- [Troubleshooting](#troubleshooting)
- [Maintenance](#maintenance)

---

## Key Features

### Customer

- Register and verify an account
- Recover a forgotten password
- Create service requests and saved addresses
- Search workers by skill, location, rating, and availability
- Receive offers and compare price, distance, rating, and experience
- Hire a worker and reserve a time slot
- Track job progress and live location
- Use wallet, cash, Razorpay, or UPI payment options
- View invoices and submit ratings or disputes

### Worker

- Create and maintain a professional profile
- Set service areas, working hours, and availability
- Browse open jobs and submit offers
- Upload certificates and before/after work photos
- Update arrival, progress, and completion status
- Track earnings, settlements, reviews, and wallet transactions
- Receive job, payment, and announcement notifications

### Administrator

- Manage users and categories
- Verify worker identities and certificates
- Use an additional email verification step for administrator sign-in
- Review complaints and service disputes
- Publish announcements
- Verify QR and split-QR payments
- Process settlements and monitor payment status
- View login history and marketplace analytics

### Account protection

- Email verification during account registration
- Password-reset flow for account recovery
- Session-based access checks for customer, worker, and administrator pages
- CSRF tokens on form submissions

---

## System Architecture

```mermaid
flowchart LR
    Customer[Customer] --> Browser
    Worker[Worker] --> Browser
    Admin[Administrator] --> Browser

    subgraph Browser["Web / PWA Client"]
        HTML[HTML]
        CSS[CSS]
        JS[JavaScript]
        PWA[Manifest and Service Worker]
    end

    subgraph Apache["Apache Web Server"]
        PHP[PHP Application Pages]
        Config[config.php<br/>Session, authorization, helpers]
        Adapter[MongoDB Adapter<br/>mongo_db.php]
    end

    subgraph MongoDB["MongoDB Database"]
        Users[(Users)]
        Jobs[(Jobs)]
        Offers[(Offers)]
        Payments[(Payments and escrow)]
        Chat[(Chat and notifications)]
        Reviews[(Reviews and disputes)]
        Other[(Addresses, certificates, logs)]
    end

    subgraph External["External Integrations"]
        SMTP[SMTP Email]
        Razorpay[Razorpay]
        UPI[UPI QR Payment]
        Maps[Maps and location]
    end

    Browser --> PHP
    PHP --> Config
    Config --> Adapter
    Adapter <--> MongoDB
    Config --> SMTP
    PHP --> Razorpay
    PHP --> UPI
    PHP --> Maps
```

### Job Lifecycle

```mermaid
flowchart TD
    A[Customer posts a job] --> B[Workers receive notifications]
    B --> C[Workers submit offers]
    C --> D[Customer compares offers]
    D --> E[Customer hires a worker]
    E --> F[Worker and customer schedule the visit]
    F --> G[Worker updates progress]
    G --> H[Before and after photos are added]
    H --> I[Customer confirms completion]
    I --> J{Payment method}
    J -->|Razorpay| K[Server verifies payment]
    J -->|UPI QR| L[Administrator verifies UTR]
    J -->|Cash or wallet| M[Payment is recorded]
    K --> N[Commission and worker earnings are calculated]
    L --> N
    M --> N
    N --> O[Customer submits a review]
```

### Request Lifecycle

```mermaid
sequenceDiagram
    actor User
    participant Browser
    participant PHPPage as PHP Page
    participant Config as config.php
    participant Adapter as MongoPDO
    participant MongoDB

    User->>Browser: Open or submit a page
    Browser->>PHPPage: HTTP request
    PHPPage->>Config: Load session and authorization
    Config->>Adapter: Execute application query
    Adapter->>MongoDB: Read or update collection
    MongoDB-->>Adapter: Return records
    Adapter-->>PHPPage: Return PHP-compatible data
    PHPPage-->>Browser: Render HTML or JSON
```

The application uses an SQL-style compatibility layer for maintainability. `mongo_db.php` translates application queries into MongoDB operations, while `mongo_schema.php` defines collections and indexes.

---

## Technology Stack

| Area | Technology |
| --- | --- |
| Server | Apache, PHP |
| Database | MongoDB Community Server or MongoDB Atlas |
| Frontend | HTML, CSS, JavaScript |
| Email | PHPMailer through Composer |
| Payments | Razorpay and UPI QR flows |
| PWA | `manifest.json`, `sw.js`, application icons |
| Charts | Inline SVG |
| Localization | English and Kannada |

---

## Project Structure

```text
workonet/
├── config.php                 # Shared bootstrap, session, security and helpers
├── settings.php               # Private environment-specific configuration
├── mongo_db.php               # MongoDB compatibility and query adapter
├── mongo_schema.php           # Collections and schema setup
├── mongo_setup.php            # Create indexes and default categories
├── mongo_make_admin.php       # Promote a registered user to administrator
├── mongo_migrate_from_mysql.php
│
├── index.php                  # Public landing page
├── landing_nav.php            # Landing navigation
├── landing_footer.php         # Landing footer
├── landing.css                # Landing-page styles
├── landing.js                 # Landing-page behavior
│
├── login.php                  # Account login
├── register.php               # Customer/worker registration
├── logout.php                 # Session logout
├── forgot.php                 # Password reset request
├── reset.php                  # Password reset
├── verify_email.php           # Email verification
├── admin_2fa.php              # Administrator two-factor login
│
├── dash.php                   # Role-specific dashboard
├── dashboard.php              # Account management and list views
├── dash_lib.php               # Dashboard helper functions
├── analytics.php              # Administrator analytics
│
├── post_job.php               # Create a job
├── open_jobs.php              # Worker open-job discovery
├── job.php                    # Job details and progress
├── job_actions.php            # Job state operations
├── offer_compare.php          # Compare worker offers
├── hire.php                   # Hire and slot booking
├── schedule.php               # Worker/customer schedule
│
├── worker.php                 # Public worker profile
├── workers.php                # Worker directory
├── profile.php                # Profile editing
├── portfolio.php              # Worker portfolio
├── certificates.php           # Skill certificates
├── verifications.php          # Worker ID verification
│
├── pay.php                    # Razorpay or standard payment
├── pay_qr.php                 # Generate UPI QR payment
├── qr_payments.php            # Administrator QR verification
├── payment_flow.php           # Payment workflow
├── upi_confirm.php            # Worker UPI confirmation
├── invoice.php                # Print-friendly invoice
├── earnings.php               # Worker earnings
├── settlements.php            # Administrator settlements
├── wallet.php                 # Wallet and transactions
│
├── chat.php                   # Job/chat communication
├── notif.php                  # Notification endpoint
├── notifications.php          # Notification list
├── dispute.php                # Submit or view a dispute
├── disputes.php               # Administrator disputes
├── complaints.php             # Complaint management
├── announcements.php          # Announcement management
│
├── style.css                  # Shared application styles
├── dash.css                  # Dashboard styles
├── theme.css                 # Theme variables
│
├── manifest.json              # PWA manifest
├── sw.js                      # PWA service worker
├── icons/                     # PWA icons
├── images/                    # Application image assets
├── assets/                    # Supporting assets
├── uploads/                   # User-uploaded files
│
├── composer.json              # Composer dependencies
├── composer.lock              # Locked dependency versions
├── vendor/                    # Installed Composer dependencies
├── database.sql               # Legacy MySQL reference
├── upgrade.sql ... upgrade18.sql
└── README.md                  # Project documentation
```

> Configuration files and secrets, environment files, log files, and user uploads are private or generated data and must not be committed.

---

## Getting Started

### Prerequisites

- Windows XAMPP or Apache and PHP
- MongoDB Community Server or MongoDB Atlas
- Matching PHP `mongodb` extension
- Composer

### Local Installation

1. Install and start MongoDB.
2. Place the project at `C:\xampp\htdocs\workonet`.
3. Open `http://localhost/dashboard/phpinfo.php`.
4. Verify the PHP version, architecture, and thread-safety setting.
5. Install the matching `mongodb` PHP extension.
6. Enable `extension=mongodb` in `php.ini`.
7. Restart Apache.
8. Create or update `settings.php` with private configuration.
9. Open `http://localhost/workonet/mongo_setup.php`.
10. Register an account and verify its email.
11. Promote the account to administrator:

```powershell
C:\xampp\php\php.exe mongo_make_admin.php your@email.com
```

The application automatically initializes required MongoDB structure on the first visit of a session.

---

## Configuration

Store private values in `settings.php`. `settings.php` is ignored by Git and must not be committed.

| Setting | Purpose |
| --- | --- |
| `MONGO_URI` | MongoDB server or Atlas connection string |
| `MONGO_DB` | MongoDB database name |
| `SMTP_HOST` | SMTP server |
| `SMTP_PORT` | SMTP port, usually `587` or `465` |
| `SMTP_USER` | SMTP login or sender account |
| `SMTP_PASS` | SMTP password or app password |
| `SMTP_FROM` | Sender email address |
| `SHOW_OTP_DEMO` | Display demonstration OTP codes |
| `OTP_SECRET` | Secret used to protect OTP hashes |
| `RZP_KEY` | Razorpay API key |
| `RZP_SECRET` | Razorpay API secret |
| `PLATFORM_UPI` | Platform UPI fallback |
| `PLATFORM_NAME` | Display name used for payments |
| `ADMIN_2FA` | Enable administrator email verification |

Example:

```php
define("MONGO_URI", "mongodb://127.0.0.1:27017");
define("MONGO_DB", "workonet");
define("SHOW_OTP_DEMO", true);
define("ADMIN_2FA", true);
```

Generate an OTP secret:

```powershell
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"
```

---

## Database Setup and Migration

### Initialize MongoDB

Open:

```text
http://localhost/workonet/mongo_setup.php
```

Or run:

```powershell
C:\xampp\php\php.exe mongo_setup.php
```

This operation creates indexes and default service categories. It can be repeated safely.

### Migrate Existing MySQL Data

Before migration:

1. Back up the MySQL database.
2. Verify MySQL connection credentials.
3. Start MongoDB.
4. Review `mongo_schema.php`.
5. Run the migration with an account that has appropriate database access.

```powershell
C:\xampp\php\php.exe mongo_migrate_from_mysql.php localhost workerconnect root ""
```

The legacy `database.sql` and `upgrade*.sql` files are retained for reference and migration purposes. They are not required for a fresh MongoDB installation.

---

## Application Roles

| Role | Primary capabilities |
| --- | --- |
| Customer | Jobs, offers, booking, chat, payments, reviews |
| Worker | Profile, open jobs, offers, availability, work updates |
| Administrator | Verifications, users, disputes, payments, settlements |

Routes are protected using `need()` and role checks from `config.php`. Sensitive POST requests use CSRF session tokens.

---

## Payment and Settlement Flow

Supported workflows include:

- Razorpay payment verification
- Cash and wallet records
- Customer-to-platform UPI QR payment
- Split payment to the worker and platform
- Escrow holding and release
- Refunds and dispute resolution
- Worker earnings and administrator settlements

For production use:

- Use payment provider live credentials only after verification
- Confirm UTR references against the payment account
- Restrict settlement confirmation to administrator accounts
- Enable HTTPS
- Audit payment and settlement changes
- Test refund and dispute behavior in advance

---

## Security Guidelines

- Never commit database credentials, SMTP passwords, OTP secrets, API keys, or payment secrets.
- Replace all demo values and placeholder UPI IDs.
- Enable HTTPS in production.
- Enable MongoDB authentication and network restrictions.
- Set `SHOW_OTP_DEMO` to `false` outside local development.
- Keep PHPMailer and PHP dependencies updated.
- Restrict access to `uploads/`, logs, and private configuration.
- Review user-uploaded files and enforce allowed file types and size limits.
- Rotate exposed or previously committed credentials immediately.

---

## Operational Notes

- MongoDB data is the authoritative application data for normal operation.
- Open jobs expire after the configured inactivity period.
- The notification system supports reminders and in-app alerts.
- The PWA service worker can be updated when static resources change.
- The legacy SQL files should be treated as migration reference files, not an active database schema.

---

## Troubleshooting

### Cannot connect to MongoDB

1. Verify MongoDB is running.
2. Confirm `MONGO_URI` and `MONGO_DB`.
3. Confirm the PHP `mongodb` extension is enabled.
4. Restart Apache after changing `php.ini`.

### Email or OTP is not sent

1. Verify SMTP values in `settings.php`.
2. Use a Gmail app password if applicable.
3. Confirm outbound SMTP ports are allowed.
4. Review `mail_log.txt` in local demo mode.

### Payment verification fails

1. Confirm the correct Razorpay test/live keys are configured.
2. Verify UPI reference numbers against the real account.
3. Confirm the job has not already been marked paid.
4. Review payment and dispute records before retrying.

### A PHP page returns a blank response

1. Enable PHP error reporting in the development environment.
2. Check Apache and PHP log files.
3. Run a syntax check:

```powershell
C:\xampp\php\php.exe -l page.php
```

---

## Maintenance

- Back up MongoDB regularly.
- Monitor Apache and MongoDB logs.
- Remove stale demo records before production launch.
- Test registration, booking, payment, dispute, and settlement workflows after updates.
- Update Composer dependencies and review PHP compatibility.
- Review terms and privacy content before public deployment.
