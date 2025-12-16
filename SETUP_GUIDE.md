# Secure File Sharing System - Setup Guide

## Table of Contents
1. [System Requirements](#system-requirements)
2. [Installation](#installation)
3. [Configuration](#configuration)
4. [Running the Application](#running-the-application)
5. [Architecture Overview](#architecture-overview)
6. [Security Features](#security-features)
7. [Usage Guide](#usage-guide)
8. [Troubleshooting](#troubleshooting)

---

## System Requirements

### Prerequisites
- XAMPP 8.0+ (with PHP 8.0+, Apache 2.4+, MySQL 8.0+)
- Composer 2.0+
- Git (optional, for version control)
- Node.js 16+ (for frontend dependencies)

### PHP Extensions Required
- OpenSSL (for encryption)
- PDO MySQL
- Mbstring
- Tokenizer
- XML

These are typically included with XAMPP.

---

## Installation

### Step 1: Start XAMPP Services
1. Open XAMPP Control Panel
2. Start **Apache** and **MySQL** services
3. Click "Admin" button next to MySQL to access phpMyAdmin

### Step 2: Create Database
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `secure_file_share`
3. Set UTF-8 as the default collation

### Step 3: Clone/Download Project
Place the project in XAMPP's `htdocs` directory:
```bash
cd C:\xampp\htdocs
# If using git:
git clone <repository-url> secure-file-share
# OR extract the project folder
```

### Step 4: Install Laravel Dependencies
```bash
cd C:\xampp\htdocs\secure-file-share
composer install
```

### Step 5: Configure Environment
1. Copy `.env.example` to `.env`
2. Edit `.env` file with these settings:

```env
APP_NAME="Secure File Sharing"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost/secure-file-share

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=secure_file_share
DB_USERNAME=root
DB_PASSWORD=

APP_KEY=base64:your_generated_key_here
```

### Step 6: Generate Application Key
```bash
php artisan key:generate
```

### Step 7: Run Migrations & Seeders
```bash
php artisan migrate
php artisan db:seed
```

This will:
- Create all database tables
- Create roles (admin, user)
- Seed test users

### Step 8: Create Required Directories
```bash
mkdir -p storage/app/encrypted-files
chmod 755 storage
chmod 755 storage/app
chmod 755 storage/app/encrypted-files
```

---

## Configuration

### Apache Virtual Host (Optional but Recommended)
Edit `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName secure-file-share.local
    DocumentRoot "C:\xampp\htdocs\secure-file-share\public"
    
    <Directory "C:\xampp\htdocs\secure-file-share\public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add to `C:\Windows\System32\drivers\etc\hosts`:
```
127.0.0.1 secure-file-share.local
```

### .env File Settings

Key configuration options in `.env`:

- **APP_DEBUG**: Set to `false` in production
- **APP_KEY**: Automatically generated (stores encryption master key)
- **SESSION_DRIVER**: Set to `database` (recommended)
- **CACHE_STORE**: Set to `database`
- **FILESYSTEM_DISK**: Default storage disk
- **LOG_LEVEL**: debug|info|notice|warning|error

---

## Running the Application

### Start Laravel Development Server
```bash
cd C:\xampp\htdocs\secure-file-share
php artisan serve
```

Access the application at: **http://localhost:8000**

### Or Use Apache Directly
If using XAMPP Apache:
- URL: `http://localhost/secure-file-share`

### Setup Laravel Scheduler (Optional)
For auto-deletion of expired files, add to Windows Task Scheduler:

Create a batch file `run-schedule.bat`:
```batch
@echo off
cd C:\xampp\htdocs\secure-file-share
php artisan schedule:run
```

Add to Windows Task Scheduler to run daily at 2 AM:
1. Open Task Scheduler
2. Create Basic Task
3. Set to run `run-schedule.bat`
4. Trigger: Daily at 02:00 AM

---

## Architecture Overview

### Project Structure
```
secure-file-share/
├── app/
│   ├── Console/
│   │   └── Commands/DeleteExpiredFiles.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   ├── AdminController.php
│   │   │   ├── DashboardController.php
│   │   │   └── FileController.php
│   │   └── Middleware/CheckRole.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Role.php
│   │   ├── File.php
│   │   └── DownloadLog.php
│   └── Services/FileEncryptionService.php
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── database.sqlite
├── resources/
│   └── views/
│       ├── layouts/app.blade.php
│       ├── auth/
│       ├── admin/
│       ├── files/
│       └── ...
├── routes/
│   └── web.php
├── storage/
│   └── app/encrypted-files/  (encrypted files stored here)
└── public/
```

### Database Schema

#### Users Table
- `id`: Primary Key
- `name`: User's name
- `email`: User's email (unique)
- `password`: Bcrypt hashed password
- `role_id`: Foreign key to roles table
- `bio`: Optional user biography
- `email_verified_at`: Nullable timestamp
- `remember_token`: Session token
- `created_at`, `updated_at`, `deleted_at`: Timestamps

#### Roles Table
- `id`: Primary Key (1=admin, 2=user)
- `name`: Role name
- `description`: Role description
- `created_at`, `updated_at`: Timestamps

#### Files Table
- `id`: Primary Key
- `user_id`: Foreign key to users
- `original_filename`: User-provided filename
- `stored_filename`: Encrypted filename on disk
- `mime_type`: File MIME type
- `file_size`: Original file size in bytes
- `sha256_hash`: SHA-256 hash of original file
- `encrypted_key`: Encrypted AES-256 key (encrypted with app key)
- `iv`: Initialization Vector (base64 encoded)
- `expires_at`: Optional expiry timestamp
- `downloaded_at`: Last download timestamp
- `download_count`: Total download count
- `is_available`: Boolean availability flag
- `created_at`, `updated_at`, `deleted_at`: Timestamps

#### Download_Logs Table
- `id`: Primary Key
- `user_id`: Foreign key to users
- `file_id`: Foreign key to files
- `ip_address`: Client IP address
- `user_agent`: Browser/client information
- `created_at`, `updated_at`: Timestamps

---

## Security Features

### 1. File Encryption

**Algorithm**: AES-256-CBC
- Each file gets a unique 256-bit encryption key
- Random 128-bit Initialization Vector (IV) per file
- Encrypted key stored using Laravel's application key

**Flow**:
```
User File → SHA-256 Hash → Encrypt with AES-256-CBC → Store securely
       ↓
   Metadata stored in database
```

### 2. File Storage Security

- Encrypted files stored **outside public directory** (`storage/app/encrypted-files/`)
- Not directly accessible via web requests
- Permissions set to 0600 (owner read/write only)
- Directory protected by `.htaccess` (Apache)

### 3. Data Integrity

- **SHA-256 hashing** of original file computed before encryption
- Hash verified during decryption to detect corruption
- Mismatch triggers error without serving file

### 4. Authentication & Authorization

- **Password Hashing**: Bcrypt (Laravel default, 12 rounds)
- **Role-Based Access Control (RBAC)**:
  - Admin: Full system access, can manage users/files
  - User: Can upload, download own files only
- **Middleware Protection**: All protected routes verify auth + role

### 5. CSRF Protection

- Laravel automatically includes CSRF tokens in forms
- Token validated on state-changing requests (POST, PUT, DELETE)
- Session-based token storage

### 6. Input Validation & Sanitization

- **File Uploads**:
  - Maximum 100MB file size
  - Whitelisted MIME types only
  - Filename sanitization to prevent injection
  - Directory traversal prevention (`../` checks)

- **User Input**:
  - Email validation (RFC 5322)
  - Password validation (minimum 8 chars, special chars recommended)
  - All inputs filtered and escaped

### 7. SQL Injection Prevention

- Laravel Eloquent ORM parameterizes queries
- No raw SQL in application code
- Query builder prevents injection

### 8. XSS Protection

- Blade template auto-escaping by default
- Raw output explicitly marked with `{!! !!}`
- Content Security Policy headers (can be added)

### 9. Download Logging

- Every download logged with:
  - User ID
  - File ID
  - Client IP address
  - User agent string
  - Timestamp
- Enables audit trail and abuse detection

### 10. File Expiry & Auto-Deletion

- Optional expiry timestamp per file
- Scheduled command runs daily to delete expired files
- Encrypted file deleted from disk, record soft-deleted in DB

---

## Usage Guide

### Default Login Credentials

**Admin Account:**
- Email: `admin@example.com`
- Password: `password`

**Regular User Account:**
- Email: `test@example.com`
- Password: `password`

### User Workflow

#### 1. Register New Account
- Navigate to Register page
- Enter name, email, password
- Automatic role assignment: "user"

#### 2. Upload File
- Click "Upload File" in dashboard
- Select file (max 100MB)
- Set optional expiry date/time
- Submit form
- File automatically encrypted and stored

#### 3. Manage Files
- View all uploaded files in "My Files"
- See file size, upload date, download count
- Download file (decrypted on-the-fly)
- Delete file (soft delete, can be restored by admin)

#### 4. Download File
- Click download button next to file
- File decrypted in memory
- Streamed to browser
- Download logged automatically

### Admin Workflow

#### Admin Dashboard
- View system statistics (users, files, downloads)
- See recent uploads and downloads

#### Manage Download Logs
- View all downloads across system
- Search by username or filename
- Filter by user or date range
- Export-ready format

#### User Management
- View all registered users
- Change user roles (admin/user)
- Deactivate users (soft delete)
- Reactivate deactivated users

#### Analytics
- View top downloaded files
- See most active users
- Download/upload trend data (last 30 days)

---

## API Endpoints

### Authentication
- `POST /login` - User login
- `POST /register` - New user registration
- `POST /logout` - User logout

### File Management
- `GET /files/upload` - Show upload form
- `POST /files/upload` - Upload file
- `GET /files/list` - List user's files
- `GET /files/download/{file}` - Download file
- `POST /files/delete/{file}` - Delete file

### Admin Routes
- `GET /admin/dashboard` - Admin dashboard
- `GET /admin/download-logs` - View download logs
- `GET /admin/users` - Manage users
- `POST /admin/users/{user}/role` - Update user role
- `POST /admin/users/{user}/deactivate` - Deactivate user
- `POST /admin/users/{userId}/reactivate` - Reactivate user
- `GET /admin/analytics` - View analytics

---

## Troubleshooting

### Database Connection Error
**Problem**: "Connection refused" when connecting to MySQL

**Solutions**:
1. Verify MySQL is running in XAMPP Control Panel
2. Check `.env` file has correct DB credentials:
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Verify database `secure_file_share` exists in phpMyAdmin

### 500 Server Error
**Problem**: Application returns 500 error

**Solutions**:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Ensure all directories are writable:
   ```bash
   chmod -R 755 storage
   chmod -R 755 bootstrap/cache
   ```
3. Run `php artisan cache:clear`
4. Run `php artisan config:clear`

### File Upload Issues
**Problem**: File upload fails

**Solutions**:
1. Check file size (max 100MB)
2. Verify MIME type is whitelisted
3. Ensure `storage/app/encrypted-files/` exists and is writable:
   ```bash
   mkdir -p storage/app/encrypted-files
   chmod 755 storage/app/encrypted-files
   ```
4. Check disk space availability

### Encryption/Decryption Errors
**Problem**: "Encryption failed" or "Decryption failed"

**Solutions**:
1. Verify OpenSSL extension is installed: `php -m | grep openssl`
2. Check `APP_KEY` is set in `.env`
3. Ensure encrypted files exist on disk
4. Verify file permissions (0600)

### Scheduler Not Running
**Problem**: Expired files not being deleted

**Solutions**:
1. For Windows Task Scheduler: Verify task is enabled and runs as schedule
2. Manual test: Run `php artisan files:delete-expired`
3. Check `storage/logs/laravel.log` for command output
4. On Linux/Mac: Add to crontab:
   ```
   * * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1
   ```

### Permission Denied Errors
**Problem**: "Permission denied" when accessing files

**Solutions**:
1. Set correct permissions:
   ```bash
   chmod -R 755 storage
   chmod -R 755 bootstrap/cache
   chmod 600 storage/app/encrypted-files/*
   ```
2. Verify PHP process owner can access directories
3. On Windows: Right-click folder → Properties → Security → Edit → Add user with Full Control

---

## Performance Optimization

### Caching
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Database Optimization
- Add indexes (already included in migrations)
- Monitor query performance with `query:listen`
- Use eager loading for relationships

### File Download Optimization
- Large files served via streaming (doesn't load entire file in memory)
- Gzip compression enabled for text responses

---

## Production Deployment

### Pre-Deployment Checklist
- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Run `php artisan config:cache`
- [ ] Setup HTTPS (SSL certificate)
- [ ] Configure mail driver for notifications
- [ ] Set up log rotation
- [ ] Backup database regularly
- [ ] Monitor disk space
- [ ] Setup automated backups

### HTTPS Configuration
```env
APP_URL=https://yourdomain.com
SESSION_SECURE_COOKIES=true
```

---

## Support & Documentation

For more information:
- Laravel Documentation: https://laravel.com/docs
- OpenSSL Documentation: https://www.openssl.org/docs/
- Bootstrap Documentation: https://getbootstrap.com/docs

---

**Last Updated**: November 29, 2025
**Version**: 1.0.0
