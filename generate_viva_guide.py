from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import inch
from reportlab.lib.colors import HexColor
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, PageBreak
from reportlab.lib.enums import TA_CENTER, TA_JUSTIFY
from datetime import datetime
import os
from xml.sax.saxutils import escape

PRIMARY = HexColor("#c00000")
SECONDARY = HexColor("#1f4e79")

class VivaGuide:
    def __init__(self, filename):
        self.filename = filename
        self.styles = getSampleStyleSheet()
        self.story = []
        self.setup_styles()

    def setup_styles(self):
        self.styles.add(ParagraphStyle(name="MainTitle", parent=self.styles["Heading1"], fontSize=32, textColor=PRIMARY, spaceAfter=20, alignment=TA_CENTER, fontName="Helvetica-Bold"))
        self.styles.add(ParagraphStyle(name="SectionHead", parent=self.styles["Heading1"], fontSize=18, textColor=PRIMARY, spaceAfter=15, fontName="Helvetica-Bold"))
        self.styles.add(ParagraphStyle(name="Question", parent=self.styles["Normal"], fontSize=12, textColor=PRIMARY, fontName="Helvetica-Bold", spaceAfter=6, leftIndent=15))
        self.styles.add(ParagraphStyle(name="Answer", parent=self.styles["BodyText"], fontSize=10, alignment=TA_JUSTIFY, spaceAfter=10, leftIndent=25, leading=14))

    def add_title_page(self):
        self.story.append(Spacer(1, 2*inch))
        self.story.append(Paragraph("VIVA PREPARATION GUIDE", self.styles["MainTitle"]))
        self.story.append(Spacer(1, 0.2*inch))
        self.story.append(Paragraph("Secure File Sharing System", ParagraphStyle(name="SubT", parent=self.styles["Normal"], fontSize=18, textColor=SECONDARY, alignment=TA_CENTER, fontName="Helvetica-Bold")))
        self.story.append(Spacer(1, 1.5*inch))
        self.story.append(Paragraph(f"<b>Complete Q&amp;A Guide</b><br/><br/>50+ Questions with Detailed Answers<br/><br/>{datetime.now().strftime('%B %d, %Y')}", ParagraphStyle(name="InfoStyle", parent=self.styles["Normal"], fontSize=12, alignment=TA_CENTER)))
        self.story.append(PageBreak())

    def add_section(self, title, qas):
        self.story.append(Paragraph(escape(title), self.styles["SectionHead"]))
        self.story.append(Spacer(1, 0.1*inch))
        for qa in qas:
            safe_text = escape(qa).replace("'", "&apos;")
            if qa.startswith("Q:"):
                self.story.append(Paragraph(safe_text, self.styles["Question"]))
            else:
                self.story.append(Paragraph(safe_text, self.styles["Answer"]))

    def generate(self):
        self.add_title_page()
        
        sections = [
            ("1. PROJECT OVERVIEW", [
                "Q: Tell me about your project?",
                "My project is a Secure File Sharing System built with Laravel. It encrypts files with AES-256, allows secure sharing with password protection, includes role-based access control, file versioning, group collaboration, and complete audit logging. Its suitable for healthcare, legal, finance, and enterprise use.",
                "Q: Why did you choose this project?",
                "Data security is critical today. Organizations need to share sensitive files securely. Traditional systems lack encryption and access control. My system solves this with per-file encryption, granular permissions, and accountability through audit trails.",
                "Q: What problem does it solve?",
                "Three main problems: (1) Insecure storage - files are encrypted with unique keys. (2) Uncontrolled access - role-based permissions and password protection. (3) No accountability - comprehensive audit logs track everything.",
                "Q: What makes it unique?",
                "Unique features: Per-file encryption with random keys, two password modes (Always/Once per session), complete version history, group collaboration with approvals, and 71 security functions organized by CIA Triad."
            ]),
            
            ("2. TECHNICAL ARCHITECTURE", [
                "Q: What is your system architecture?",
                "5-layer MVC architecture: Presentation (Bootstrap 5), Controllers (10), Services (3), Models (13), Database (MySQL with 18 tables). This separation ensures maintainability and scalability.",
                "Q: Why Laravel framework?",
                "Laravel provides built-in security: CSRF protection, SQL injection prevention through Eloquent ORM, XSS protection through Blade, excellent encryption support, and clean MVC structure for organization.",
                "Q: Explain your database design?",
                "18 tables: Users (accounts with bcrypt passwords), Files (metadata with encryption keys), FileUserAccess (sharing permissions with passwords), Groups (team collaboration), AuditLogs (security events), DownloadLogs (access records). All have foreign keys and indexes.",
                "Q: What design patterns did you use?",
                "MVC (overall structure), Service (business logic encapsulation), Policy (authorization rules), Observer (audit logging), Middleware (request filtering)."
            ]),
            
            ("3. ENCRYPTION AND SECURITY", [
                "Q: How does encryption work?",
                "AES-256-CBC encryption. Generate random 256-bit key and 128-bit IV, encrypt file with OpenSSL, encrypt key with app master key, store encrypted file. Each file has unique keys for maximum security.",
                "Q: What is AES-256-CBC?",
                "Advanced Encryption Standard with 256-bit key (military-grade). CBC is Cipher Block Chaining mode where each block is XORed with previous encrypted block, making it stronger. Used by banks and governments.",
                "Q: What is IV and why needed?",
                "Initialization Vector - random value to start encryption. Without IV, same file encrypted twice produces same output (security risk). With random IV, same file produces different encrypted outputs each time.",
                "Q: How do you verify file integrity?",
                "Compute SHA-256 hash before encryption, store it. On decryption, recompute hash and compare. If they do not match, file was tampered with or corrupted. SHA-256 is cryptographically secure.",
                "Q: What is CIA Triad?",
                "Confidentiality, Integrity, Availability - three pillars of security. Confidentiality: encryption and access control (20 functions). Integrity: SHA-256 verification, versioning, audit logs (20 functions). Availability: file management, recovery (31 functions). Total 71 functions.",
                "Q: How is password hashing done?",
                "Bcrypt with 12 rounds. Its slow by design to prevent brute-force. Automatically generates salt for each password, so identical passwords have different hashes. Laravel handles via Hash::make() and Hash::check()."
            ]),
            
            ("4. FEATURES EXPLAINED", [
                "Q: Explain file upload process?",
                "(1) Validate MIME type and size (max 100MB), (2) Generate random 256-bit key and 128-bit IV, (3) Encrypt with AES-256-CBC, (4) Compute SHA-256 hash, (5) Encrypt key with app master key, (6) Store file in storage/app/encrypted-files, (7) Save metadata in database, (8) Create audit log.",
                "Q: How does file sharing work?",
                "Owner selects user, chooses permission (Read/Edit), optionally sets password with mode (Always/Once). Creates FileUserAccess record with bcrypt-hashed password. Shared user gets notification, must enter password if set. Owner can revoke anytime.",
                "Q: Explain password protection modes?",
                "Always mode: Password required every access - high security. Once mode: Password once per session, then unlocked - convenience. Unlock tracked in PHP session. Flexible based on needs.",
                "Q: What is file versioning?",
                "When file updated, current version archived first. Each version has complete metadata. Users view history and restore any version. Prevents data loss and allows reverting mistakes.",
                "Q: How do groups work?",
                "Users create department-based groups. Owner invites members who need approval. Three roles: Owner (full control), Manager (invite/approve), Member (view/comment). Files attached to groups become accessible to all approved members. Groups have discussion threads.",
                "Q: What are audit logs?",
                "Every action logged: upload, download, delete, password attempts, access revocations, group changes. Each entry records user, file, action, IP, user agent, timestamp, metadata. Admin can search and filter. Provides accountability."
            ]),
            
            ("5. CODE EXPLANATION", [
                "Q: Show encryption code location?",
                "FileEncryptionService.php line 40, encryptFile() method. Generates random key/IV using random_bytes(), encrypts with openssl_encrypt(), computes SHA-256 hash, encrypts key with Crypt::encrypt(). Returns encrypted file path and metadata.",
                "Q: Explain decryption code?",
                "Line 103, decryptFile() method. Decrypts key with Crypt::decrypt(), decodes IV from base64, decrypts content with openssl_decrypt(), recomputes hash, verifies against stored hash. Throws exception if mismatch.",
                "Q: How is file download handled?",
                "FileController.php line 332, download() method. Checks permissions, verifies password if needed, decrypts file using service, creates download log, increments counter, streams file with StreamedResponse. Never saves decrypted file to disk.",
                "Q: Explain password verification?",
                "Line 600+, verifyPassword() method. Receives password via AJAX POST, retrieves FileUserAccess record, uses Hash::check() for bcrypt verification. If correct and Once mode, calls unlockInSession(). Returns JSON. All attempts audit logged.",
                "Q: What is FileAccessManager?",
                "Service at app/Services/FileAccessManager.php, 188 lines. The checkAccess() method centralizes access control: checks owner/admin, direct sharing, group access, password verification, session unlocks. Returns allowed status and message."
            ]),
            
            ("6. DATABASE DETAILS", [
                "Q: Explain Files table?",
                "Columns: id, user_id, original_filename, stored_filename, mime_type, file_size, sha256_hash, encrypted_key (app key encrypted), iv (base64), expires_at, version, download_count, is_available, timestamps. Indexes on user_id and expires_at.",
                "Q: What is FileUserAccess table?",
                "Pivot table for sharing. Columns: file_id, user_id, permission (read/edit), password_hash (bcrypt), password_mode (once/always), is_revoked, revoked_at, revoked_by, timestamps. Unique constraint on (file_id, user_id).",
                "Q: Explain table relationships?",
                "User has many Files. File belongs to User, has many DownloadLogs and FileVersions. File many-to-many with Users via FileUserAccess. Group belongs to User (owner), many-to-many with Users via GroupMembers. All have foreign key constraints.",
                "Q: What indexes did you create?",
                "user_id in files/downloads/audit_logs for user filtering, expires_at in files for scheduled cleanup, created_at in download_logs for time queries, file_id for lookups, (group_id, status) composite in group_members. Indexes speed up queries."
            ]),
            
            ("7. IMPLEMENTATION DETAILS", [
                "Q: How many controllers?",
                "10 controllers: FileController (794 lines) - upload/download/preview/versioning, ShareController (336 lines) - sharing, GroupController (532 lines) - groups, AdminController (228 lines) - admin features, DashboardController, NotificationController, ProfileController, GroupFileController, GroupCommentController, Auth controllers.",
                "Q: What services did you create?",
                "Three: FileEncryptionService (224 lines) - encryption/decryption/verification, FileAccessManager (188 lines) - access control, DocxConversionService (127 lines) - DOCX to HTML conversion for preview.",
                "Q: How many models?",
                "13 models: User (184 lines), File (243 lines), FileUserAccess (159 lines) with password methods, Group, GroupMember with role/status methods, FileVersion, AuditLog, DownloadLog, Notification, GroupComment, GroupNotification, FileAccessToken, Role.",
                "Q: Explain middleware usage?",
                "Built-in: auth (checks login), verified (email verification), role (admin check). Custom: EnsureGroupMembership verifies approved group member before accessing group routes. Middleware protects routes from unauthorized access.",
                "Q: How many routes?",
                "60+ routes: Authentication (register/login/logout), File management (upload/download/preview/versions), Sharing (share/revoke/restore), Groups (create/view/invite/approve/files/comments), Notifications (list/accept/decline), Admin (dashboard/logs/users/analytics), Profile (edit/password). All with proper middleware."
            ]),
            
            ("8. TESTING AND DEPLOYMENT", [
                "Q: How did you test?",
                "Manual testing: Created test accounts, uploaded different file types/sizes, verified encryption (files unreadable in storage), tested sharing with permissions/passwords, tested groups with multiple users, tested admin features, tested expiration and revocation, attempted SQL injection and XSS attacks.",
                "Q: Unit testing approach?",
                "PHPUnit framework included. Can create tests for models (relationships/methods), services (encryption with known values), controllers (HTTP responses), policies (authorization). Tests in tests/Feature and tests/Unit, run with php artisan test.",
                "Q: How to deploy?",
                "Local: XAMPP with PHP/Apache/MySQL. Production: (1) Linux server with Apache/Nginx, (2) Install PHP 8.2+ with extensions, (3) Install Composer, run composer install, (4) Setup MySQL, (5) Configure .env, (6) Run migrations, (7) Set storage permissions, (8) Point web server to public/, (9) Enable SSL, (10) Setup scheduled tasks.",
                "Q: System requirements?",
                "Server: PHP 8.2+ with OpenSSL/PDO/Mbstring/XML extensions, MySQL 8.0+/MariaDB 10.3+, Apache 2.4+/Nginx, Composer 2.0+, Minimum 2GB RAM, 10GB disk. Node.js 16+ optional for assets."
            ]),
            
            ("9. CHALLENGES AND SOLUTIONS", [
                "Q: What challenges faced?",
                "(1) Key management - solved by encrypting keys with app master key. (2) Large file performance - solved by streaming downloads. (3) Session management for Once mode - solved with PHP sessions and unique keys. (4) Group permission complexity - solved with role hierarchy. (5) Audit log volume - solved with indexing and pagination.",
                "Q: Why not filesystem encryption?",
                "Filesystem encryption (BitLocker) encrypts entire disk with one key, anyone with server access can read. Per-file encryption gives granular control - unique key per file, user-specific access, secure sharing without sharing keys. Application-level security essential for multi-user systems.",
                "Q: How handle large files?",
                "Current: 100MB max with validation. Future: Chunked uploads (split into pieces, upload separately, reassemble and encrypt) or streaming encryption (encrypt chunks during upload) to reduce memory usage.",
                "Q: If app key compromised?",
                "Serious issue as its used to encrypt file keys. Prevention: (1) Store in .env outside public, (2) Use strong 32-char random key, (3) Never commit .env to git, (4) Restrict permissions (600), (5) Regularly rotate keys with re-encryption, (6) Environment-specific keys, (7) Server-level .env encryption."
            ]),
            
            ("10. ADVANCED CONCEPTS", [
                "Q: What is salt in password hashing?",
                "Random data added before hashing. Without salt, identical passwords produce identical hashes, enabling rainbow table attacks. Bcrypt auto-generates unique salt per password and stores with hash. Same password, different hashes. Makes precomputed tables useless.",
                "Q: Explain CSRF protection?",
                "Cross-Site Request Forgery tricks user into unwanted actions. Laravel generates unique CSRF token per session. Every form includes hidden _token field. On submit, verifies token matches session. If not, rejects request. Ensures requests from actual users, not malicious sites.",
                "Q: How prevent SQL injection?",
                "Use Eloquent ORM and Query Builder with prepared statements and parameter binding. User input never directly in SQL. File::where('user_id', $userId) internally creates prepared statement. Input treated as data, not SQL code. Makes injection impossible.",
                "Q: What is XSS and prevention?",
                "Cross-Site Scripting injects JavaScript into pages. Blade automatically escapes output: {{ $var }} converts script tags to HTML entities so it does not execute. Use {!! !!} only for trusted sanitized content. Validate all input, use Content Security Policy headers.",
                "Q: What are prepared statements?",
                "Separate SQL structure from data. Database compiles SQL template with placeholders: SELECT * FROM files WHERE id = ?. Then bind parameters separately. Database treats parameters as data only, not SQL code. Faster (compile once) and secure (prevents injection). Laravel auto-uses them."
            ]),
            
            ("11. REAL-WORLD USE CASES", [
                "Q: Where can this be used?",
                "Healthcare: Share patient records (HIPAA compliant). Legal: Law firms share contracts/cases. Finance: Banks share documents/reports. Education: Universities distribute exams/research. Government: Agencies share classified info. Enterprise: Companies manage internal documents with department access.",
                "Q: Different from Google Drive?",
                "Google Drive encrypts but Google has keys and can access files. My system: per-file encryption with unique keys, only authorized users decrypt, password protection (two modes), detailed audit trails, role-based group collaboration, complete version history. Designed for organizations needing full data control.",
                "Q: Can add two-factor authentication?",
                "Yes, integrate pragmarx/google2fa package. User enables 2FA, app generates secret key and QR code. User scans with Google Authenticator. At login, after password, prompt for 6-digit OTP. Verify using time-based algorithm. Extra security even if password compromised.",
                "Q: How scale for millions of users?",
                "Multiple strategies: (1) Database - read replicas, sharding by user ID. (2) Storage - distributed like S3. (3) Application - multiple servers with load balancer. (4) Caching - Redis for sessions/data. (5) Queue - Laravel queues for background tasks. (6) CDN - serve static assets."
            ]),
            
            ("12. FUTURE ENHANCEMENTS", [
                "Q: What improvements possible?",
                "(1) More file preview formats (Excel/video/audio), (2) Real-time notifications (WebSockets), (3) Advanced search with filters, (4) File comments/annotations, (5) Advanced analytics with graphs, (6) Mobile app (Flutter/React Native), (7) RESTful API for integrations, (8) Two-factor authentication, (9) Digital signatures, (10) Automated compliance reports.",
                "Q: Can add API endpoints?",
                "Yes, RESTful API with Laravel Sanctum authentication. Routes in routes/api.php: POST /api/upload, GET /api/files, GET /api/files/{id}/download, POST /api/share. JSON responses with status codes. API tokens authenticate. Allows mobile apps and external integrations.",
                "Q: Real-time notifications?",
                "Implement Laravel Echo with Pusher/Socket.io. When file shared, server broadcasts event to user channel. JavaScript listens, shows instant notification without refresh. User sees toast for shares/invitations/comments. Significantly improves experience."
            ]),
            
            ("QUICK REFERENCE - MEMORIZE", [
                "Q: Key statistics?",
                "10 Controllers, 13 Models, 3 Services, 18 Tables, 60+ Routes, 71 Security Functions, 2000+ Lines of Code.",
                "Q: Technologies used?",
                "Laravel 11, PHP 8.2, MySQL 8.0, Bootstrap 5, OpenSSL (AES-256-CBC), Bcrypt, SHA-256.",
                "Q: Main file locations?",
                "FileEncryptionService.php (224 lines) at app/Services/, FileController.php (794 lines) at app/Http/Controllers/, User.php at app/Models/, Migrations at database/migrations/.",
                "Q: Security numbers?",
                "CIA Triad: 20 Confidentiality + 20 Integrity + 31 Availability = 71 total functions. 26 audit action types. AES-256 (256-bit key), SHA-256 (hash), Bcrypt (12 rounds).",
                "Q: Key features summary?",
                "AES-256 encryption per file, Password-protected sharing (Always/Once), File versioning with restore, Group collaboration (Owner/Manager/Member), Complete audit logging, Admin dashboard with analytics, OWASP Top 10 compliance."
            ])
        ]
        
        for title, qas in sections:
            self.add_section(title, qas)
            self.story.append(PageBreak())
        
        doc = SimpleDocTemplate(self.filename, pagesize=letter, rightMargin=0.75*inch, leftMargin=0.75*inch, topMargin=0.75*inch, bottomMargin=0.75*inch)
        doc.build(self.story)

if __name__ == "__main__":
    pdf = "VIVA_PREPARATION_GUIDE.pdf"
    guide = VivaGuide(pdf)
    guide.generate()
    if os.path.exists(pdf):
        size_kb = os.path.getsize(pdf)/1024
        print(f"")
        print(f" VIVA GUIDE GENERATED SUCCESSFULLY!")
        print(f"")
        print(f" File: {pdf}")
        print(f" Size: {size_kb:.2f} KB")
        print(f" {os.path.abspath(pdf)}")
        print(f"")
        print(f" CONTAINS:")
        print(f"    50+ Viva Questions with Detailed Answers")
        print(f"    12 Major Topics Covered")
        print(f"    Simple Explanations for Complex Code")
        print(f"    Quick Reference Section to Memorize")
        print(f"")
        print(f" TIP: Read this guide multiple times before your viva!")
        print(f"")
