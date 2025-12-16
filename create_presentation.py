#!/usr/bin/env python3
"""
Convert presentation markdown to PowerPoint (.pptx)
"""

from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.enum.text import PP_ALIGN
from pptx.dml.color import RGBColor

def add_title_slide(prs, title, subtitle):
    """Add a title slide"""
    slide = prs.slides.add_slide(prs.slide_layouts[6])  # Blank layout
    background = slide.background
    fill = background.fill
    fill.solid()
    fill.fore_color.rgb = RGBColor(31, 78, 121)  # Dark blue
    
    # Title
    title_box = slide.shapes.add_textbox(Inches(0.5), Inches(2), Inches(9), Inches(2))
    title_frame = title_box.text_frame
    title_frame.word_wrap = True
    p = title_frame.paragraphs[0]
    p.text = title
    p.font.size = Pt(54)
    p.font.bold = True
    p.font.color.rgb = RGBColor(255, 255, 255)
    p.alignment = PP_ALIGN.CENTER
    
    # Subtitle
    subtitle_box = slide.shapes.add_textbox(Inches(0.5), Inches(4), Inches(9), Inches(2))
    subtitle_frame = subtitle_box.text_frame
    subtitle_frame.word_wrap = True
    p = subtitle_frame.paragraphs[0]
    p.text = subtitle
    p.font.size = Pt(24)
    p.font.color.rgb = RGBColor(200, 200, 200)
    p.alignment = PP_ALIGN.CENTER

def add_content_slide(prs, title, content_lines):
    """Add a content slide"""
    slide = prs.slides.add_slide(prs.slide_layouts[6])  # Blank layout
    background = slide.background
    fill = background.fill
    fill.solid()
    fill.fore_color.rgb = RGBColor(255, 255, 255)
    
    # Title bar
    title_shape = slide.shapes.add_shape(1, Inches(0), Inches(0), Inches(10), Inches(0.8))
    title_shape.fill.solid()
    title_shape.fill.fore_color.rgb = RGBColor(31, 78, 121)
    title_shape.line.color.rgb = RGBColor(31, 78, 121)
    
    # Title text
    title_frame = title_shape.text_frame
    p = title_frame.paragraphs[0]
    p.text = title
    p.font.size = Pt(40)
    p.font.bold = True
    p.font.color.rgb = RGBColor(255, 255, 255)
    p.space_before = Pt(5)
    p.space_after = Pt(5)
    
    # Content
    content_box = slide.shapes.add_textbox(Inches(0.5), Inches(1.2), Inches(9), Inches(6.3))
    text_frame = content_box.text_frame
    text_frame.word_wrap = True
    
    for i, line in enumerate(content_lines):
        if i > 0:
            text_frame.add_paragraph()
        p = text_frame.paragraphs[i]
        p.text = line
        p.font.size = Pt(18)
        p.font.color.rgb = RGBColor(0, 0, 0)
        p.space_after = Pt(12)
        if line.startswith('✅') or line.startswith('❌') or line.startswith('🔐') or line.startswith('✓'):
            p.level = 0
        else:
            p.level = 0

def create_presentation():
    """Create the PowerPoint presentation"""
    prs = Presentation()
    prs.slide_width = Inches(10)
    prs.slide_height = Inches(7.5)
    
    # Slide 1: Title
    add_title_slide(prs, "Secure File Sharing System", 
                   "A Comprehensive Web Application with Military-Grade Security\n\nDecember 5, 2025")
    
    # Slide 2: Problem & Solution
    add_content_slide(prs, "Problem Statement & Motivation", [
        "The Challenge:",
        "• Organizations need secure file sharing without compromising security",
        "• Risk of unauthorized access to sensitive documents",
        "• Need for audit trails and accountability",
        "",
        "Our Solution:",
        "✅ Military-grade AES-256-CBC encryption",
        "✅ Role-based access control",
        "✅ Complete audit trail",
        "✅ Collaborative group features",
        "✅ Instant access revocation"
    ])
    
    # Slide 3: Project Overview
    add_content_slide(prs, "Project Overview", [
        "Core Statistics:",
        "• Total Security Functions: 71",
        "• Encryption Standard: AES-256-CBC",
        "• Integrity Verification: SHA-256 Hashing",
        "• Database Tables: 15+",
        "• User Roles: Admin, Manager, Member",
        "• File Support: PDF, DOCX, Images, Text",
        "",
        "Technology Stack:",
        "Backend: Laravel 11 | PHP 8.2 | MySQL 8.0 | Bootstrap 5"
    ])
    
    # Slide 4: System Architecture
    add_content_slide(prs, "System Architecture", [
        "Three-Tier Architecture:",
        "",
        "Presentation Layer (Frontend)",
        "→ User Interface with Bootstrap 5, Real-time search, Interactive forms",
        "",
        "Application Layer (Backend)",
        "→ Laravel 11, Business Logic, Encryption Services, RBAC",
        "",
        "Data Layer (Persistence)",
        "→ MySQL 8.0, Secure encrypted storage, Audit logs and versioning"
    ])
    
    # Slide 5: CIA Triad
    add_content_slide(prs, "CIA Triad Implementation", [
        "🔐 CONFIDENTIALITY (20 Functions)",
        "✅ AES-256-CBC Encryption per file with random keys & IVs",
        "✅ Password-protected shared files",
        "✅ Role-based access control | ✅ No sensitive data leakage",
        "",
        "✅ INTEGRITY (20 Functions)",
        "✅ SHA-256 hash verification | ✅ File versioning & history",
        "✅ Audit trail (26 action types) | ✅ Tamper detection",
        "",
        "🟢 AVAILABILITY (31 Functions)",
        "✅ 24/7 file access | ✅ Automatic expiration handling",
        "✅ Grace period recovery (7 days) | ✅ Group collaboration"
    ])
    
    # Slide 6: Encryption Process
    add_content_slide(prs, "Encryption & Security", [
        "File Upload & Encryption:",
        "1. File uploaded & validated (MIME, size)",
        "2. Generate random 256-bit encryption key",
        "3. Generate random 128-bit IV",
        "4. Encrypt with AES-256-CBC",
        "5. Compute SHA-256 hash for integrity",
        "6. Encrypt key with app master key",
        "7. Store securely outside public directory",
        "8. Save metadata to database"
    ])
    
    # Slide 7: User Roles
    add_content_slide(prs, "User Roles & Permissions", [
        "👑 Owner (Group)",
        "✅ Full control of group | ✅ Delete group",
        "✅ Manage member roles | ✅ Approve/reject requests",
        "",
        "🔧 Manager (Group)",
        "✅ Approve join requests | ✅ Invite users",
        "✅ Manage shared files | ✅ Delete comments",
        "",
        "👤 Member (Group)",
        "✅ View group files | ✅ Share own files",
        "✅ Post comments | ✅ Delete own comments"
    ])
    
    # Slide 8: Access Control
    add_content_slide(prs, "Access Control Policies", [
        "GroupPolicy Authorization:",
        "✅ view() - Only group members",
        "✅ update() - Only owner",
        "✅ delete() - Only owner",
        "✅ inviteUsers() - Owner & managers",
        "✅ approveMember() - Owner & managers",
        "",
        "GroupFilePolicy Authorization:",
        "✅ view() - Approved members only",
        "✅ download() - Managers only",
        "✅ removeFromGroup() - Owner, manager, or file owner"
    ])
    
    # Slide 9: Group Management
    add_content_slide(prs, "Group Management", [
        "Create Group:",
        "→ Owner creates group | Auto-added with owner role",
        "→ Department auto-set from profile | Ready for invitations",
        "",
        "Invite Members:",
        "→ Search for users (department-filtered)",
        "→ Send invitations | Users accept/decline",
        "",
        "Manage Members:",
        "→ Approve pending requests | Change member roles",
        "→ Remove members | Instant access revocation"
    ])
    
    # Slide 10: File Sharing in Groups
    add_content_slide(prs, "File Sharing in Groups", [
        "Traditional Sharing (Individual):",
        "→ User A shares with User B, User C individually",
        "→ Requires separate sharing for each user",
        "",
        "Group Sharing (Collaborative):",
        "→ User A shares file with entire GROUP",
        "→ All approved members get access instantly",
        "→ No individual sharing needed",
        "",
        "Instant Access Revocation:",
        "→ Remove user from group → Access INSTANTLY DENIED",
        "→ No individual share revocation needed"
    ])
    
    # Slide 11: Password Protection
    add_content_slide(prs, "Password-Protected Sharing", [
        "🔒 Always Mode:",
        "✅ Password required EVERY TIME | Maximum security",
        "✅ Best for highly sensitive files",
        "",
        "🔐 Once Mode:",
        "✅ Password required ONCE per session",
        "✅ Good balance of security + usability",
        "✅ Password expires when user logs out",
        "",
        "Password Features:",
        "✅ Bcrypt hashing (12 rounds) | ✅ Separate from encryption",
        "✅ Permission-aware | ✅ Failed attempts logged"
    ])
    
    # Slide 12: File Versioning
    add_content_slide(prs, "File Versioning System", [
        "Version Control:",
        "Day 1: Upload v1 → Day 5: Upload v2 → Day 10: Upload v3",
        "",
        "Version Operations:",
        "✅ View History - See all previous versions with dates",
        "✅ Compare - Preview side-by-side",
        "✅ Restore - Restore any previous version",
        "✅ Delete - Permanently remove specific version",
        "",
        "Benefits:",
        "✅ Never lose work | ✅ Track document evolution",
        "✅ Recovery from accidental edits | ✅ Compliance ready"
    ])
    
    # Slide 13: Audit Trail
    add_content_slide(prs, "Audit Trail & Logging", [
        "26 Tracked Actions:",
        "🔐 Authentication: Login, logout, password verification",
        "📁 Files: Upload, download, preview, delete, restore",
        "🔗 Sharing: Share file, revoke access, change permission",
        "👥 Groups: Member invite, approve, remove, role change",
        "",
        "Log Details:",
        "✅ User ID - Who performed action",
        "✅ IP Address - From where (forensics)",
        "✅ User Agent - Browser/device info",
        "✅ Timestamp - When exactly"
    ])
    
    # Slide 14: Security Best Practices
    add_content_slide(prs, "Security Best Practices", [
        "✅ Input Validation - MIME whitelist, file size limit, sanitization",
        "✅ SQL Injection Prevention - Eloquent ORM, parametrized queries",
        "✅ CSRF Protection - CSRF tokens on all forms",
        "✅ XSS Prevention - Blade template auto-escaping",
        "✅ Session Security - Secure cookies, timeout, logout on sensitive ops",
        "✅ File Security - Outside web root, permissions 0600",
        "✅ Encryption - Files encrypted at rest and in transit",
        "✅ Monitoring - Complete audit trail and logging"
    ])
    
    # Slide 15: Data Privacy
    add_content_slide(prs, "Data Privacy by Design", [
        "Personal Data Protection:",
        "✅ Never display email addresses in UI",
        "✅ Never display phone numbers",
        "✅ Show only: name, department",
        "✅ No logs contain sensitive data",
        "",
        "File Privacy:",
        "✅ Encrypted before storage",
        "✅ Decrypted only in memory",
        "✅ Deleted securely after use",
        "",
        "Access & Notification Privacy:",
        "✅ Users see only their files and group files",
        "✅ No user can see other users' files"
    ])
    
    # Slide 16: Database Schema
    add_content_slide(prs, "Key Database Tables", [
        "Users Table:",
        "→ id, name, email, password_hash, role_id, department",
        "",
        "Files Table:",
        "→ id, user_id, filename, encrypted_key, iv, sha256_hash",
        "",
        "FileUserAccess Table (Sharing):",
        "→ file_id, user_id, permission, password_hash",
        "",
        "Groups & GroupMembers:",
        "→ Group: id, name, description, owner_id, department",
        "→ GroupMembers: group_id, user_id, role, status",
        "",
        "GroupFiles Table:",
        "→ group_id, file_id, added_by, timestamps"
    ])
    
    # Slide 17: API Endpoints
    add_content_slide(prs, "API Endpoints Overview", [
        "File Management:",
        "POST /files/upload | GET /files/list",
        "GET /files/{file}/download | GET /files/{file}/preview",
        "",
        "File Sharing:",
        "GET /files/{file}/share | POST /files/{file}/share",
        "POST /files/{file}/verify-password",
        "",
        "Group Operations:",
        "GET /groups | POST /groups | GET /groups/{group}",
        "POST /groups/{group}/invite | PUT /groups/{group}/members/{member}/role",
        "",
        "Group Files & Comments:",
        "POST /groups/{group}/files | DELETE /groups/{group}/files/{file}",
        "POST /groups/{group}/comments | DELETE /groups/{group}/comments/{comment}"
    ])
    
    # Slide 18: Use Case - Individual Sharing
    add_content_slide(prs, "Use Case: Individual File Sharing", [
        "Scenario:",
        "1. User A uploads confidential file",
        "2. File encrypted with AES-256-CBC",
        "3. User A shares with User B (read-only)",
        "4. Protected with password (always mode)",
        "5. User B downloads, password required",
        "6. Download logged with IP/timestamp",
        "",
        "Security Benefits:",
        "✅ File encrypted end-to-end",
        "✅ Only intended recipient can access",
        "✅ Complete audit trail of access",
        "✅ Can revoke access anytime"
    ])
    
    # Slide 19: Use Case - Group Collaboration
    add_content_slide(prs, "Use Case: Group Collaboration", [
        "Scenario:",
        "1. Manager creates 'Project X' group",
        "2. Invites team members (3 people)",
        "3. Team members accept invitations",
        "4. Member 1 shares design.psd with group",
        "5. All members instantly get access",
        "6. Member 2 uploads feedback.txt",
        "7. Members see discussion thread",
        "8. Manager removes inactive member",
        "9. Inactive member loses access instantly",
        "",
        "Benefits:",
        "✅ Centralized collaboration | ✅ Instant access revocation"
    ])
    
    # Slide 20: Use Case - Compliance & Audit
    add_content_slide(prs, "Use Case: Compliance & Audit", [
        "Scenario:",
        "1. Admin needs to audit file access",
        "2. Checks download logs for specific file",
        "3. Sees all downloads: who, when, where",
        "4. Checks audit trail for any changes",
        "5. Finds version history for compliance",
        "6. Exports audit report for regulators",
        "",
        "Compliance Features:",
        "✅ 26 tracked actions | ✅ Immutable audit logs",
        "✅ IP address tracking | ✅ Timestamp precision",
        "✅ User agent logging | ✅ Download logs"
    ])
    
    # Slide 21: Technology Decisions
    add_content_slide(prs, "Technology Stack Decisions", [
        "Why Laravel 11?",
        "✅ Built-in security features (CSRF, XSS protection)",
        "✅ Eloquent ORM prevents SQL injection",
        "✅ Easy policy-based authorization",
        "",
        "Why AES-256-CBC?",
        "✅ Military-grade encryption",
        "✅ Fast performance, hardware-accelerated",
        "",
        "Why MySQL 8.0?",
        "✅ Enterprise-grade, ACID compliance",
        "",
        "Why Bootstrap 5?",
        "✅ Responsive design, accessibility built-in"
    ])
    
    # Slide 22: Performance Optimization
    add_content_slide(prs, "Performance Optimization", [
        "Caching Strategy:",
        "✅ Route Cache - Speeds up routing",
        "✅ View Cache - Compiles templates",
        "✅ Query Caching - Reduces database hits",
        "",
        "Database Optimization:",
        "✅ Indexes - Faster lookups",
        "✅ Eager Loading - Reduces N+1 queries",
        "",
        "File Handling:",
        "✅ Streaming Downloads - Large files don't load in memory",
        "✅ Gzip Compression - Reduces transfer size",
        "",
        "Performance Metrics:",
        "Average page load: < 500ms",
        "Encryption overhead: ~10-15%"
    ])
    
    # Slide 23: Project Statistics
    add_content_slide(prs, "Project Statistics", [
        "Codebase Metrics:",
        "• PHP Files: 40+",
        "• Models: 12",
        "• Controllers: 8",
        "• Policies: 2",
        "• Database Tables: 15+",
        "• Routes: 50+",
        "• Views: 25+",
        "",
        "Development Metrics:",
        "• Lines of Code: 10,000+",
        "• Security Functions: 71",
        "• Audit Actions: 26",
        "• Documentation: 5+ guides"
    ])
    
    # Slide 24: Security Comparison
    add_content_slide(prs, "Before vs After Comparison", [
        "File Encryption: Before ❌ | After ✅ AES-256-CBC",
        "Access Control: Before ❌ Basic | After ✅ Policy-based RBAC",
        "Audit Trail: Before ❌ None | After ✅ 26 action types",
        "Version History: Before ❌ No | After ✅ Full versioning",
        "Group Sharing: Before ❌ No | After ✅ Group-level",
        "Password Protection: Before ❌ No | After ✅ 2 modes",
        "Instant Revocation: Before ❌ No | After ✅ Instant",
        "Integrity Checking: Before ❌ No | After ✅ SHA-256",
        "Download Logging: Before ❌ No | After ✅ IP & timestamp",
        "Compliance Ready: Before ❌ No | After ✅ GDPR-aligned"
    ])
    
    # Slide 25: Real-World Applications
    add_content_slide(prs, "Real-World Applications", [
        "Healthcare:",
        "→ Patient records sharing, HIPAA compliance, secure medical reports",
        "",
        "Legal:",
        "→ Contract sharing, confidential agreements, compliance audit",
        "",
        "Finance:",
        "→ Financial reports, tax documents, regulatory compliance",
        "",
        "Education:",
        "→ Assignment submission, thesis collaboration, research documents",
        "",
        "Enterprise:",
        "→ Employee onboarding, confidential memos, client deliverables"
    ])
    
    # Slide 26: Lessons Learned
    add_content_slide(prs, "Lessons Learned", [
        "Technical Insights:",
        "✅ Encryption complexity - Always use tested libraries",
        "✅ Key management - Per-file random keys essential",
        "✅ Permission checks - Needed on every endpoint",
        "✅ Audit trails - Invaluable for investigations",
        "",
        "Security Lessons:",
        "✅ Defense in depth - Multiple security layers",
        "✅ Principle of least privilege - Minimum needed access",
        "✅ Privacy by design - Never collect unnecessary data",
        "",
        "Development Lessons:",
        "✅ Start with security - Build it in from day one",
        "✅ Test security - Test as much as functionality"
    ])
    
    # Slide 27: Key Achievements
    add_content_slide(prs, "Project Achievements", [
        "✅ Complete implementation of secure file sharing system",
        "✅ Military-grade encryption with per-file random keys",
        "✅ Role-based access control with instant revocation",
        "✅ Comprehensive audit trail for compliance",
        "✅ Group collaboration features",
        "✅ Password-protected sharing with 2 modes",
        "✅ File versioning with full history",
        "✅ Privacy by design - no data leakage",
        "✅ 71 security functions implemented",
        "✅ 26 tracked audit actions"
    ])
    
    # Slide 28: Roadmap & Future
    add_content_slide(prs, "Roadmap & Future Enhancements", [
        "Planned Features:",
        "□ Two-factor authentication (2FA)",
        "□ OAuth2 integration (Google, Microsoft)",
        "□ File watermarking",
        "□ Digital signatures",
        "□ Biometric authentication",
        "□ Mobile app (React Native)",
        "□ Advanced analytics dashboard",
        "□ Custom branding options",
        "",
        "Scalability:",
        "✅ Handles 1000+ users | ✅ 100MB+ files",
        "✅ Horizontal scaling ready | ✅ Load balancer support"
    ])
    
    # Slide 29: Deployment
    add_content_slide(prs, "Deployment & Installation", [
        "Quick Start (5 minutes):",
        "1. composer install",
        "2. cp .env.example .env && php artisan key:generate",
        "3. php artisan migrate --seed",
        "4. mkdir -p storage/app/encrypted-files",
        "5. php artisan serve",
        "",
        "System Requirements:",
        "• PHP 8.0+ with OpenSSL",
        "• MySQL 8.0+",
        "• Apache/Nginx",
        "",
        "Production Deployment:",
        "✅ APP_DEBUG=false | ✅ HTTPS/SSL configured",
        "✅ Backups configured | ✅ Error monitoring"
    ])
    
    # Slide 30: Technical Summary
    add_content_slide(prs, "Technical Summary", [
        "Encryption:",
        "→ AES-256-CBC per file, 256-bit random keys, 128-bit random IVs",
        "",
        "Authentication & Authorization:",
        "→ Laravel Auth, Bcrypt hashing, Policy-based RBAC",
        "",
        "Data Integrity:",
        "→ SHA-256 hashing, File versioning, Audit logging (26 actions)",
        "",
        "Access Control:",
        "→ GroupPolicy, GroupFilePolicy, Role-based permissions",
        "",
        "Audit & Compliance:",
        "→ Download logs, Audit trail, IP tracking, Grace period recovery"
    ])
    
    # Slide 31: Q&A
    add_content_slide(prs, "Questions & Discussion", [
        "Key Questions:",
        "❓ How does this system improve upon traditional file sharing?",
        "❓ What happens when a user is removed from a group?",
        "❓ How are encryption keys protected?",
        "❓ Can admins see file content?",
        "❓ What is the grace period for expired files?",
        "",
        "Resources:",
        "📄 Documentation: CIA_TRIAD_ANALYSIS.md",
        "📄 Setup Guide: SETUP_GUIDE.md",
        "📄 Security Analysis: ROLE_BASED_GROUPS.md",
        "",
        "Thank You! 🎉"
    ])
    
    # Save presentation
    prs.save('SECURE_FILE_SHARING_PRESENTATION.pptx')
    print("✅ PowerPoint presentation created: SECURE_FILE_SHARING_PRESENTATION.pptx")
    print(f"📊 Total slides: {len(prs.slides)}")

if __name__ == '__main__':
    create_presentation()
