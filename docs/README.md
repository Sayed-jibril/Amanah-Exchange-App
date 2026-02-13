# Multi-Currency Exchange Management System

A complete web-based platform for managing currency exchange operations between SEK and TRY.

## Features

- ✅ User registration and admin approval workflow
- ✅ Transaction creation with automatic reference code generation
- ✅ Real-time exchange rate management
- ✅ Bank statement upload and automatic reconciliation
- ✅ Admin dashboard with analytics and reports
- ✅ User dashboard with transaction history
- ✅ PWA support - installable on mobile devices
- ✅ Responsive design - works on all screen sizes
- ✅ Notification system for users and admins
- ✅ Audit logging for all system actions
- ✅ RESTful API for integrations
- ✅ Rate alerts and notifications

## Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript, PWA
- **Backend**: PHP 7.4+ (Laravel-inspired architecture)
- **Database**: MySQL 5.7+
- **Cache**: File-based caching (Redis ready)
- **Security**: bcrypt, CSRF, XSS protection, SQL injection prevention

## Quick Start

1. Clone the repository
2. Import `sql/database.sql` to your MySQL database
3. Configure `config/database.php` with your credentials
4. Set proper permissions on `assets/uploads/` directory
5. Access the system via browser and run `install.php`
6. Login with default admin credentials: `admin@exchange.com` / `admin123`

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- mod_rewrite enabled
- 100MB disk space minimum
- SSL certificate for production

## Documentation

- [Installation Guide](INSTALL.md)
- [User Guide](USER_GUIDE.md)
- [Admin Guide](ADMIN_GUIDE.md)
- [API Documentation](API.md)

## License

Copyright © 2024. All rights reserved.
