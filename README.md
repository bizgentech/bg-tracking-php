# BG Technologies Equipment Tracking System

A professional PHP/MySQL equipment tracking system for managing and monitoring equipment deliveries.

## Features

- **Admin Dashboard**: Full statistics, recent equipment, status overview
- **Equipment Management**: Complete CRUD operations for tracking equipment
- **Status Tracking**: Visual timeline of status changes with automatic history
- **End Client Management**: Manage client companies and contacts
- **User Management**: Admin and client user roles
- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Secure Authentication**: Session-based auth with password hashing

## Requirements

- PHP 8.0 or higher
- MySQL 5.7 or higher
- PDO PHP extension
- Apache/Nginx web server

## Installation

### 1. Upload Files

Upload all files to your Hostinger public_html directory or subdirectory.

### 2. Create Database

1. Log into Hostinger hPanel
2. Go to Databases > MySQL Databases
3. Create a new database (or use existing):
   - Database: `u822771143_bgtech_trackin`
   - User: `u822771143_bgtech_track`
   - Password: `Tr@cking.2026`

### 3. Import Schema

1. Go to Databases > phpMyAdmin
2. Select your database
3. Click "Import" tab
4. Upload and import `schema.sql`

### 4. Setup Passwords

Run the password setup script via SSH or browser:

```bash
php setup-passwords.php
```

Or visit: `https://your-domain.com/setup-passwords.php`

**Important**: Delete `setup-passwords.php` after running!

### 5. Configure (if needed)

Edit `config/config.php` if your database credentials differ:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'u822771143_bgtech_trackin');
define('DB_USER', 'u822771143_bgtech_track');
define('DB_PASS', 'Tr@cking.2026');
```

### 6. Set Permissions

```bash
chmod 755 /path/to/bg-tracking-php
chmod 644 /path/to/bg-tracking-php/*.php
chmod 644 /path/to/bg-tracking-php/config/*.php
```

## Login Credentials

### Admin
- **Email**: admin@bgtechnologies.com
- **Password**: Admin123!

### PO Users (Client Role)
- **Email**: claudia@positiveoutput.com
- **Email**: yarell@positiveoutput.com
- **Email**: omar@positiveoutput.com
- **Password**: PO123! (same for all)

## Directory Structure

```
bg-tracking-php/
├── config/
│   ├── config.php      # App settings & DB credentials
│   └── database.php    # PDO connection class
├── includes/
│   ├── auth.php        # Authentication functions
│   ├── functions.php   # Helper functions
│   ├── header.php      # Page header template
│   └── footer.php      # Page footer template
├── admin/
│   ├── dashboard.php   # Admin dashboard
│   ├── equipment-list.php
│   ├── equipment-add.php
│   ├── equipment-edit.php
│   ├── end-clients.php
│   └── po-users.php
├── client/
│   ├── dashboard.php   # Client dashboard
│   └── equipment-view.php
├── assets/
│   ├── css/style.css   # Stylesheet
│   └── js/main.js      # JavaScript
├── index.php           # Login page
├── logout.php          # Logout handler
├── schema.sql          # Database schema
└── README.md           # This file
```

## Equipment Statuses

| Status | Description |
|--------|-------------|
| IN_TRANSIT | Equipment is being shipped to BG |
| RECEIVED | Equipment arrived at BG |
| INSTALLING | Configuration/setup in progress |
| READY_FOR_DELIVERY | Setup complete, awaiting delivery |
| OUT_FOR_DELIVERY | Currently being delivered |
| DELIVERED | Successfully delivered to end client |

## Security Features

- PDO prepared statements (SQL injection prevention)
- Password hashing with `password_hash()`
- CSRF token protection on all forms
- Session-based authentication
- Input sanitization and validation
- Role-based access control

## Customization

### Change Colors

Edit CSS variables in `assets/css/style.css`:

```css
:root {
    --color-primary: #3B82F6;
    --color-navy: #0F172A;
    /* ... */
}
```

### Add New Status

1. Update `EQUIPMENT_STATUSES` in `config/config.php`
2. Update ENUM in database:
   ```sql
   ALTER TABLE equipment MODIFY status ENUM('IN_TRANSIT', ..., 'NEW_STATUS');
   ALTER TABLE status_history MODIFY status ENUM('IN_TRANSIT', ..., 'NEW_STATUS');
   ```

### Add Deliver To Options

Edit `DELIVER_TO_OPTIONS` in `config/config.php`:

```php
define('DELIVER_TO_OPTIONS', [
    'Claudia Exposito',
    'Yarell Ramos',
    'Omar Rodriguez',
    'New Person',
    'Other'
]);
```

## Troubleshooting

### Database Connection Error
- Verify credentials in `config/config.php`
- Ensure database exists and user has permissions
- Check if MySQL service is running

### Session Issues
- Ensure `session_start()` is called
- Check PHP session.save_path permissions
- Clear browser cookies

### 500 Internal Server Error
- Check PHP error logs
- Verify file permissions
- Ensure PHP version 8.0+

## Support

For issues or questions, contact BG Technologies support.

## License

Proprietary - BG Technologies
