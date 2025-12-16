# Secure File Sharing System

A comprehensive web application built with Laravel that provides secure file sharing with military-grade AES-256 encryption, role-based access control, download logging, and admin management features.

## ⚡ Features

### 🔐 Core Security Features
- **AES-256-CBC Encryption**: Military-grade file encryption with unique keys per file
- **SHA-256 Integrity Verification**: Ensures files haven't been corrupted or tampered with
- **Secure Key Management**: Encryption keys stored using Laravel's application key
- **Secure Storage**: Encrypted files stored outside public directory, inaccessible via web

### 👥 User Management
- **User Registration & Authentication**: Bcrypt password hashing with configurable rounds
- **Role-Based Access Control**: Admin and User roles with granular permissions
- **User Profiles**: Track user information and activity

### 📁 File Management
- **Secure Upload**: File validation, encryption, and metadata storage
- **Download Logs**: Track every file download with IP address and timestamp
- **File Expiry**: Set automatic expiration dates for files
- **Soft Deletes**: Safely delete files with recovery capability

### ⚙️ Admin Features
- **Admin Dashboard**: System-wide statistics and recent activity
- **Download Logs Viewer**: Search, filter, and analyze download history
- **User Management**: Manage users, roles, and access levels
- **Analytics**: Track file uploads/downloads over time

### 🛡️ Security Best Practices
- CSRF Protection
- SQL Injection Prevention
- XSS Protection
- Input Validation & Sanitization
- Directory Traversal Prevention
- Secure Session Management

## 🚀 Quick Start

### Prerequisites
- XAMPP 8.0+ (PHP 8.0+, Apache 2.4+, MySQL 8.0+)
- Composer 2.0+

### Installation (5 minutes)

1. **Install Laravel Project**
   ```bash
   cd C:\xampp\htdocs
   composer create-project laravel/laravel secure-file-share
   cd secure-file-share
   ```

2. **Configure .env**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=secure_file_share
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. **Setup Database**
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   mkdir storage/app/encrypted-files
   ```

4. **Start Application**
   ```bash
   php artisan serve
   ```

5. **Access Application**
   - URL: http://localhost:8000
   - Admin: admin@example.com / password
   - User: test@example.com / password

## 📚 Documentation

See `SETUP_GUIDE.md` for detailed setup and configuration instructions.

## 🏗️ Technology Stack

- **Backend**: Laravel 11 (PHP 8.0+)
- **Database**: MySQL 8.0+
- **Frontend**: Bootstrap 5, jQuery
- **Encryption**: OpenSSL (AES-256-CBC)
- **Server**: Apache 2.4+ (XAMPP)
