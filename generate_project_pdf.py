from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import inch
from reportlab.lib.colors import HexColor, white
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, PageBreak
from reportlab.lib.enums import TA_CENTER, TA_JUSTIFY
from datetime import datetime
import os

PRIMARY_COLOR = HexColor("#1f4e79")
SECONDARY_COLOR = HexColor("#4f81bd")

class PDFGenerator:
    def __init__(self, filename):
        self.filename = filename
        self.styles = getSampleStyleSheet()
        self.story = []
        self.setup_styles()

    def setup_styles(self):
        self.styles.add(ParagraphStyle(name="CustomTitle", parent=self.styles["Heading1"], fontSize=28, textColor=PRIMARY_COLOR, spaceAfter=30, alignment=TA_CENTER, fontName="Helvetica-Bold"))
        self.styles.add(ParagraphStyle(name="CustomHeading1", parent=self.styles["Heading1"], fontSize=18, textColor=PRIMARY_COLOR, spaceAfter=12, fontName="Helvetica-Bold"))
        self.styles.add(ParagraphStyle(name="CustomBody", parent=self.styles["BodyText"], fontSize=11, alignment=TA_JUSTIFY, spaceAfter=10, leading=14))

    def add_title_page(self):
        self.story.append(Spacer(1, 2*inch))
        self.story.append(Paragraph("Secure File Sharing System", self.styles["CustomTitle"]))
        self.story.append(Spacer(1, 0.3*inch))
        self.story.append(Paragraph("<b>Complete Project Documentation</b>", ParagraphStyle(name="Subtitle", parent=self.styles["Normal"], fontSize=16, textColor=SECONDARY_COLOR, alignment=TA_CENTER)))
        self.story.append(Spacer(1, 2*inch))
        info = f"<b>Project Name:</b> Secure File Sharing System<br/><b>Status:</b> Complete & Production Ready<br/><b>Technology:</b> Laravel 11 + PHP 8.2 + MySQL 8.0<br/><b>Date:</b> {datetime.now().strftime('%B %d, %Y')}<br/><b>Purpose:</b> Academic & Professional Documentation"
        self.story.append(Paragraph(info, ParagraphStyle(name="Info", parent=self.styles["Normal"], fontSize=12, alignment=TA_CENTER)))
        self.story.append(PageBreak())

    def add_section(self, title, content):
        self.story.append(Paragraph(title, self.styles["CustomHeading1"]))
        self.story.append(Spacer(1, 0.2*inch))
        for item in content:
            self.story.append(Paragraph(item, self.styles["CustomBody"]))
            self.story.append(Spacer(1, 0.1*inch))

    def generate(self):
        self.add_title_page()
        sections = {
            "Table of Contents": ["1. Project Overview | 2. Features & Functionality | 3. System Architecture | 4. Database Design | 5. Controllers & Functions | 6. Services & Business Logic | 7. Models & Relationships | 8. Security Features (CIA Triad) | 9. Installation & Setup | 10. Routes & Endpoints | 11. Code Locations | 12. Technology Stack | 13. Conclusion"],
            "1. Project Overview": ["<b>Project:</b> Secure File Sharing System - A full-stack web application", "<b>Purpose:</b> Secure file sharing with military-grade AES-256 encryption, role-based access control, and comprehensive audit trails", "<b>Status:</b> Complete and Production Ready", "<b>Key Feature:</b> 71 security functions implementing CIA Triad (20 Confidentiality, 20 Integrity, 31 Availability)", "<b>Applications:</b> Healthcare, Legal, Finance, Education, Enterprise"],
            "2. Features & Functionality": ["<b>Core Security:</b> AES-256-CBC encryption, SHA-256 integrity, Bcrypt hashing, CSRF/XSS/SQL injection protection", "<b>User Management:</b> Registration, authentication, role-based access, user profiles, department tracking", "<b>File Management:</b> Upload, download, preview, versioning, expiry (7-day grace period), soft deletes", "<b>Sharing & Protection:</b> Individual/group sharing, password protection (Always/Once modes), permission levels", "<b>Group Collaboration:</b> Department-based groups, membership approval, role management, comments, notifications", "<b>Admin Features:</b> Dashboard, download logs, audit logs (26 actions), user management, analytics"],
            "3. System Architecture": ["<b>Layered Design:</b> Presentation (Bootstrap 5)  Controllers (10)  Services (3)  Models (13)  Database (18 tables)", "<b>Patterns Used:</b> MVC, Service Pattern, Policy Pattern, Observer Pattern, Middleware Pattern", "<b>Encryption:</b> AES-256-CBC with per-file random 256-bit keys and 128-bit IVs", "<b>Database:</b> MySQL 8.0 with proper relationships, indexing, and soft deletes", "<b>Frontend:</b> Bootstrap 5 + Tailwind CSS with Blade templating"],
            "4. Database Design": ["<b>18 Tables:</b> Users, Roles, Files, FileUserAccess, FileVersions, DownloadLogs, AuditLogs, Groups, GroupMembers, GroupFiles, GroupComments, Notifications, GroupNotifications, FileAccessTokens, and supporting tables", "<b>User Table:</b> id, name, email, password (bcrypt), role_id, bio, department, timestamps, soft delete", "<b>File Table:</b> id, user_id, original_filename, stored_filename, mime_type, file_size, sha256_hash, encrypted_key, iv, expires_at, version, timestamps", "<b>FileUserAccess Table:</b> file_id, user_id, permission (read/edit), password_hash (bcrypt), password_mode (once/always), is_revoked, timestamps", "<b>Key Features:</b> Foreign keys, proper indexing, soft deletes for recovery, comprehensive relationships"],
            "5. Controllers & Functions": ["<b>FileController (794 lines)</b> - app/Http/Controllers/FileController.php: edit(), update(), store(), download(), preview(), verifyPassword(), sharedWithMe(), delete(), showVersions(), restoreVersion(), deleteVersion()", "<b>ShareController (336 lines)</b> - app/Http/Controllers/ShareController.php: show(), searchUsers(), store(), revokeAccess(), restoreAccess()", "<b>GroupController (532 lines)</b> - app/Http/Controllers/GroupController.php: index(), store(), show(), searchUsers(), invite(), requestJoin(), acceptInvite(), declineInvite(), approveMember(), rejectMember(), revokeMember(), updateRole(), deleteGroup()", "<b>AdminController (228 lines)</b> - app/Http/Controllers/AdminController.php: dashboard(), downloadLogs(), users(), updateUserRole(), deactivateUser(), reactivateUser(), analytics(), auditLogs()", "<b>Other Controllers:</b> DashboardController, NotificationController, ProfileController, GroupFileController, GroupCommentController, Auth controllers"],
            "6. Services & Business Logic": ["<b>FileEncryptionService (224 lines)</b> - app/Services/FileEncryptionService.php", "encryptFile(): Generates 256-bit random key, 128-bit IV, encrypts with AES-256-CBC, computes SHA-256, stores metadata", "decryptFile(): Retrieves and decrypts key, decodes IV, decrypts content, verifies SHA-256 hash, throws on mismatch", "deleteFile(): Securely removes encrypted files from storage", "<br/><b>FileAccessManager (188 lines)</b> - app/Services/FileAccessManager.php", "checkAccess(): Verifies permissions, password validation, session unlock tracking, returns access state", "hasGroupAccess(): Checks group-based file access (private)", "<br/><b>DocxConversionService (127 lines)</b> - app/Services/DocxConversionService.php", "convertToHtml(): Extracts and converts DOCX to styled HTML"],
            "7. Models & Relationships": ["<b>User Model (184 lines)</b> - app/Models/User.php: Relationships to Files, DownloadLogs, SharedFiles, Role. Methods: isAdmin(), isUser(), hasFilePermission(), hasGroupFileAccess()", "<b>File Model (243 lines)</b> - app/Models/File.php: Relationships to User, Versions, DownloadLogs, SharedUsers, Groups. Methods: isExpired(), archiveAsVersion(), restoreVersion(), permissionForUser()", "<b>FileUserAccess Model (159 lines)</b> - app/Models/FileUserAccess.php: Pivot model with methods for password management: verifyPassword(), isUnlockedInSession(), unlockInSession()", "<b>Group Model</b> - app/Models/Group.php: Relationships to Owner, Members, Files, Comments. Methods: isOwner(), isMember()", "<b>GroupMember Model</b> - app/Models/GroupMember.php: Tracks role (owner/manager/member) and status (invited/pending/approved/rejected/removed)", "<b>Additional Models:</b> FileVersion, AuditLog, DownloadLog, Notification, GroupComment, GroupNotification, FileAccessToken, Role"],
            "8. Security Features - CIA Triad": ["<b> CONFIDENTIALITY (20 Functions):</b>", "Encryption: AES-256-CBC with per-file random keys and IVs, secure key wrapping with application master key", "Authentication: Bcrypt password hashing (12 rounds), session-based auth, password verification", "Authorization: Role-based access control, group-based permissions, instant access revocation", "Password Protection: Two modes - Always (password required each time) and Once (password per session)", "<br/><b> INTEGRITY (20 Functions):</b>", "Verification: SHA-256 hash computation on every decryption, mismatch detection for tampering", "Versioning: Complete version history with restore capability, version numbering maintained", "Audit Trail: 26+ action types logged (upload, download, delete, edit, password_verified, password_failed, preview, restore_version, delete_version, group events)", "<br/><b> AVAILABILITY (31 Functions):</b>", "File Management: Listing, search, download, preview, soft deletes with recovery", "Group Collaboration: Create groups, manage members, share files, post comments, notifications", "Scheduling: Automatic file expiration with 7-day grace period, scheduled daily cleanup", "Admin Monitoring: Dashboard, download logs, audit logs, analytics, user management"],
            "9. Installation & Setup": ["<b>Requirements:</b> XAMPP 8.0+ (PHP 8.2, Apache 2.4, MySQL 8.0), Composer 2.0+, Node.js 16+", "<b>Step 1:</b> Start Apache and MySQL in XAMPP Control Panel", "<b>Step 2:</b> Create database 'secure_file_share' in phpMyAdmin with UTF-8 collation", "<b>Step 3:</b> Run: composer install", "<b>Step 4:</b> Copy .env.example to .env and configure database credentials", "<b>Step 5:</b> Run: php artisan key:generate && php artisan migrate --seed", "<b>Step 6:</b> Run: php artisan serve", "<b>Access:</b> http://localhost:8000", "<b>Credentials:</b> Admin: admin@example.com / password, User: test@example.com / password"],
            "10. Routes & Endpoints": ["<b>Authentication:</b> POST /register, POST /login, POST /logout", "<b>Files:</b> POST /files/upload, GET /files/download/{id}, GET /files/preview/{id}, POST /files/verify-password, GET /files/versions", "<b>Sharing:</b> GET /files/{id}/share, POST /files/{id}/share, POST /files/{id}/revoke/{user}", "<b>Groups:</b> POST /groups, GET /groups/{id}, POST /groups/{id}/invite, POST /groups/{id}/files", "<b>Admin:</b> GET /admin/dashboard, GET /admin/download-logs, GET /admin/audit-logs, GET /admin/analytics", "<b>Total:</b> 60+ RESTful endpoints with proper authentication and authorization"],
            "11. Code Locations Reference": ["<b>Controllers:</b> FileController.php (794 lines), ShareController.php (336 lines), GroupController.php (532 lines), AdminController.php (228 lines)", "<b>Services:</b> FileEncryptionService.php (224 lines), FileAccessManager.php (188 lines), DocxConversionService.php (127 lines)", "<b>Models:</b> User.php (184 lines), File.php (243 lines), FileUserAccess.php (159 lines), Group.php, GroupMember.php", "<b>Key Methods by Line Number:</b>", "FileController: edit(25), update(37), store(103), download(332), preview(417)", "ShareController: show(19), store(86), revokeAccess(180)", "FileEncryptionService: encryptFile(40), decryptFile(103), deleteFile(158)", "<b>Database:</b> 18 migration files in database/migrations/"],
            "12. Technology Stack": ["<b>Backend:</b> Laravel 11.31+, PHP 8.2+, MySQL 8.0+", "<b>Encryption:</b> OpenSSL (AES-256-CBC), Bcrypt (password hashing), SHA-256 (integrity)", "<b>Frontend:</b> Bootstrap 5, Tailwind CSS, Blade Templates, jQuery", "<b>Build Tools:</b> Vite, Node.js, Composer", "<b>Testing:</b> PHPUnit 11.0.1, Mockery 1.6", "<b>Server:</b> Apache 2.4+, XAMPP 8.0+"],
            "13. Conclusion": ["<b>Statistics:</b> 10 Controllers | 13 Models | 3 Services | 18 Tables | 60+ Routes | 71 Security Functions | 2000+ Lines", "<b>Security:</b> Military-grade AES-256-CBC | SHA-256 integrity | Bcrypt hashing | CSRF/XSS protection | 26 audit actions | Password protection | OWASP compliance", "<b>Status:</b> Production-ready system suitable for academic submission and professional deployment", "<b>Applications:</b> Healthcare (HIPAA-aligned), Legal (document management), Finance (secure data), Enterprise (department sharing)", "<b>Final Note:</b> This comprehensive documentation covers every aspect of the system, from architecture to implementation details, making it suitable for peer sharing, academic submission, and professional review."]
        }
        for title, content in sections.items():
            self.add_section(title, content)
            self.story.append(PageBreak())
        doc = SimpleDocTemplate(self.filename, pagesize=letter, rightMargin=0.75*inch, leftMargin=0.75*inch, topMargin=0.75*inch, bottomMargin=0.75*inch)
        doc.build(self.story)

if __name__ == "__main__":
    pdf_file = "Secure_File_Sharing_System_Documentation.pdf"
    generator = PDFGenerator(pdf_file)
    generator.generate()
    if os.path.exists(pdf_file):
        file_size = os.path.getsize(pdf_file) / 1024
        print(f" PDF Generated Successfully!")
        print(f" File: {pdf_file}")
        print(f" File Size: {file_size:.2f} KB")
        print(f" Location: {os.path.abspath(pdf_file)}")
        print(f" Document is ready to share with peers!")
