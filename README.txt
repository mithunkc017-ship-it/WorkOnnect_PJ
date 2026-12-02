WORKONNECT - QUICK SETUP

This project now uses MongoDB for normal operation. MySQL/phpMyAdmin are not
required for a fresh installation.

1. Copy the project to C:\xampp\htdocs\workonet.
2. Install and start MongoDB Community Server or configure a MongoDB Atlas cluster.
3. Open http://localhost/dashboard/phpinfo.php and install the matching PHP
   mongodb extension. Enable "extension=mongodb" in php.ini and restart Apache.
4. Create settings.php with private local configuration. At minimum:

   define("MONGO_URI", "mongodb://127.0.0.1:27017");
   define("MONGO_DB", "workonet");

   Also configure SMTP_* values, OTP_SECRET, RZP_KEY/RZP_SECRET, PLATFORM_UPI,
   PLATFORM_NAME, and optionally ADMIN_2FA. Keep settings.php out of Git.
5. Start Apache and MongoDB.
6. Open http://localhost/workonet/mongo_setup.php once.
7. Open http://localhost/workonet and register an account.
8. Make that account an administrator:

   C:\xampp\php\php.exe mongo_make_admin.php your@email.com

CONFIGURATION NOTES
- settings.php is ignored by Git and contains private credentials.
- Without SMTP, email text is written to mail_log.txt and demo OTP display can
  be enabled with SHOW_OTP_DEMO=true.
- Use Razorpay test keys for development.
- Set SHOW_OTP_DEMO=false before production deployment.
- Enable HTTPS and restrict MongoDB access before deployment.

FEATURES
- Customer jobs, worker offers, hiring, scheduling, live status, chat, and reviews.
- Worker verification, certificates, availability, addresses, coupons, and smart matching.
- Role-specific dash.php dashboard with KPIs and SVG charts.
- Analytics, disputes, announcements, QR payments, escrow, refunds, invoices,
  settlements, UPI split payments, and admin two-factor login.
- Installable PWA resources and English/Kannada interface support.

MIGRATION
Older MySQL data can be copied to MongoDB using:

php mongo_migrate_from_mysql.php localhost workerconnect root ""

Review mongo_schema.php and back up the source database first. The SQL files
database.sql and upgrade*.sql are retained for reference/migration and are not
required for a new MongoDB installation.
