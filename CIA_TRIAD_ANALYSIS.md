# Secure File Sharing System - CIA Triad Analysis

## 🔐 CIA Triad Security Framework

The CIA Triad is the foundation of information security:
- **Confidentiality**: Only authorized users access data
- **Integrity**: Data remains accurate and unmodified
- **Availability**: Data/services accessible when needed

---

## 📋 CONFIDENTIALITY Functions

### Encryption & Key Management
1. **FileEncryptionService::encryptFile()**
   - AES-256-CBC encryption with per-file random keys
   - 256-bit encryption key generation
   - 128-bit random IV (Initialization Vector)
   - Application master key wrapping for key storage
   - Secure file path outside public directory

2. **FileEncryptionService::decryptFile()**
   - Decrypts files on-the-fly during download
   - Retrieves and decrypts stored encryption keys
   - Decodes IV from database
   - Returns decrypted content in memory only

3. **FileEncryptionService::deleteFile()**
   - Securely removes encrypted files from storage
   - Prevents recovery of sensitive data
   - Removes file from disk without restoration possibility

### Authentication & Authorization
4. **User Registration (RegisteredUserController::store())**
   - Bcrypt password hashing (12 rounds)
   - Email uniqueness validation
   - User role assignment

5. **User Login (AuthenticatedSessionController::store())**
   - Session-based authentication
   - Password verification against bcrypt hash
   - Session token generation
   - Guard-based access control

6. **GroupPolicy::view()**
   - Verifies group membership before access
   - Prevents unauthorized group viewing
   - Owner/admin bypass checks

7. **GroupPolicy::inviteUsers()**
   - Only managers/owners can invite
   - Authorization enforcement

8. **GroupPolicy::approveMember()**
   - Only owners/managers approve members
   - Controls group access

9. **GroupPolicy::removeMember()**
   - Instant access revocation on removal
   - Prevents access to group files

10. **GroupFilePolicy::view()**
    - Check approved group membership for file access
    - Prevents unauthorized file viewing

11. **GroupFilePolicy::download()**
    - File owner or group manager can download
    - Role-based download access

### Password Protection for Shared Files
12. **FileAccessManager::checkAccess()**
    - Verifies file permissions (read/edit)
    - Password verification against bcrypt hash
    - Session unlock tracking ('once' mode)
    - Returns access state and password requirement

13. **FileAccessManager::hasGroupAccess()**
    - Checks if user is approved group member
    - Grants file access via group membership
    - Private method for access validation

14. **FileController::verifyPassword()**
    - AJAX endpoint for password verification
    - Bcrypt password comparison
    - Session management for 'once' mode
    - Audit logging of attempts

### Session Management
15. **FileUserAccess::isUnlockedInSession()**
    - Checks if 'once' mode file is already unlocked
    - Session-based temporary unlock tracking
    - Prevents repeat password entry in session

16. **FileUserAccess::unlockInSession()**
    - Marks file as unlocked in current session
    - Temporary authorization for 'once' mode

### Privacy Controls (No Data Leakage)
17. **GroupController::searchUsers()**
    - Select only safe fields: id, name, department
    - Excludes email, phone, sensitive data
    - Department-filtered results

18. **GroupController::show()**
    - Select only safe columns from users: id, name, department
    - Privacy-safe member listings
    - No sensitive information in views

19. **User::hasGroupFileAccess() (private)**
    - Checks group-based file access
    - Validates group membership status
    - Enforces role-based permissions

### Access Control Middleware
20. **EnsureGroupMembership::handle()**
    - Middleware guards group routes
    - Verifies approved membership before access
    - Prevents non-members from viewing group files

---

## ✅ INTEGRITY Functions

### Data Validation & Verification
21. **FileEncryptionService::decryptFile()** (Integrity verification part)
    - SHA-256 hash computation on decryption
    - Hash comparison with stored hash
    - Detects file tampering or corruption
    - Throws exception if hashes don't match

22. **File Upload Validation (FileController::store())**
    - MIME type validation (whitelist)
    - File size limit (100MB max)
    - Original filename preservation
    - File existence checking

23. **File::archiveAsVersion()**
    - Preserves previous version before update
    - Maintains version history
    - Stores complete file metadata per version
    - Enables audit trail for changes

### File Versioning & History
24. **File::restoreVersion()**
    - Restores previous file version
    - Current version archived as new version
    - Version numbering maintained
    - Audit trail created

25. **FileVersions::delete() (soft delete)**
    - Safely removes specific versions
    - Prevents accidental data loss
    - Can be recovered if needed
    - Audit logging of deletions

### Audit Trail & Logging
26. **AuditLog::create()** (various actions)
    - Records all security-sensitive operations
    - User ID, IP address, user agent tracked
    - Timestamps for accountability
    - Actions tracked:
      - `upload` - File uploads
      - `download` - File downloads
      - `delete` - File deletions
      - `edit` - File updates
      - `password_verified` - Password checks
      - `password_failed` - Failed attempts
      - `preview` - File previews
      - `restore_version` - Version restores
      - `delete_version` - Version deletions
      - `group_invite_sent` - Invitations
      - `group_join_approved` - Member approvals
      - `group_member_removed` - Member removals
      - `group_member_role_updated` - Role changes
      - `group_deleted` - Group deletion

### Download Logging
27. **DownloadLog::create()**
    - Captures user, file, timestamp, IP, user agent
    - Complete audit trail of access
    - Enables forensic investigation

28. **FileController::download()** (logging part)
    - Records download event before serving file
    - Increment download counter
    - Update downloaded_at timestamp
    - Prevents log injection

### SHA-256 Integrity Hashing
29. **FileEncryptionService::generateStoredFilename()**
    - SHA-256 hash used for filename generation
    - Ensures unique filenames for same content
    - Detects duplicate uploads

---

## 🟢 AVAILABILITY Functions

### File Management
30. **FileController::list()**
    - Lists active/non-expired files for user
    - Displays upload history
    - Grace period files visible for recovery

31. **FileController::sharedWithMe()**
    - Shows all files shared with user
    - Filters by active share access
    - Displays available shared files

32. **FileController::download()**
    - Serves encrypted files to authorized users
    - Streams large files efficiently
    - On-the-fly decryption
    - Never stores decrypted content on disk

33. **FileController::preview()**
    - In-app file preview without download
    - Supports images, PDFs, DOCX, text
    - Memory-efficient viewing
    - Read-only for shared users

34. **File::isAvailable()**
    - Checks if file is available for access
    - Verifies not expired
    - Verifies is_available flag
    - Returns boolean availability status

### Scheduled Tasks & Automation
35. **Command::handle() - files:delete-expired**
    - Scheduled daily execution (2 AM UTC)
    - Identifies expired files past grace period
    - Permanently deletes from disk
    - Removes database records
    - Logs deletion events

36. **File::isExpired()**
    - Checks expiration date against current time
    - Boolean expiration status
    - Triggers in availability checks

37. **File::isInGracePeriod()**
    - Checks if within 7-day grace period
    - Allows recovery of recently expired files
    - Determines deletion eligibility

38. **File::shouldBeDeleted()**
    - Final check before deletion
    - Confirms grace period has ended
    - Prevents premature deletion

### Group Management & Collaboration
39. **GroupController::store()**
    - Creates new groups for collaboration
    - Enables file sharing at group level
    - Department-based grouping
    - Automatic owner assignment

40. **GroupController::show()**
    - Displays group interface
    - Lists members, files, comments
    - Shows collaboration space
    - Enables file/comment interaction

41. **GroupFileController::store()**
    - Attaches files to group
    - Makes files available to all members
    - Tracks who shared the file
    - Enables group-level file sharing

42. **GroupFileController::destroy()**
    - Removes files from group
    - Instant access revocation for all non-managers
    - Prevents orphaned file access
    - Manager/owner only

43. **GroupCommentController::store()**
    - Posts comments/updates in group
    - Enables group collaboration
    - Tracks author and timestamp
    - Notifies members

### Search & Discovery
44. **FileController::searchUsers()** (ShareController)
    - Finds users to share files with
    - Autocomplete user lookup
    - Returns safe user data (name, department)
    - Excludes private information

45. **GroupController::searchUsers()**
    - Finds users to invite to group
    - Autocomplete search
    - Department filtering
    - Privacy-safe results

### Access Control & Role Management
46. **GroupMember::isOwner()**
    - Helper to check owner role
    - Enables owner-only operations
    - Used in authorization checks

47. **GroupMember::isManager()**
    - Helper to check manager role
    - Enables manager operations
    - Role-based feature access

48. **GroupMember::isMember()**
    - Helper to check member role
    - Identifies basic members
    - Role validation

49. **GroupMember::canInvite()**
    - Checks if member can invite others
    - Owner/manager capability check
    - Permission validation

50. **GroupMember::canApproveMember()**
    - Checks if member can approve requests
    - Owner/manager capability check
    - Request approval validation

51. **GroupMember::canShareFile()**
    - Checks if member can share files
    - Approved membership validation
    - File sharing permission check

52. **GroupMember::canManageRoles()**
    - Checks if member can change roles
    - Owner-only capability
    - Role management permission

### Notifications & Alerts
53. **GroupNotification::create()**
    - Creates notifications for group events
    - Types: group_invite, group_join_request, etc.
    - Triggers alerts for pending actions
    - Tracks notification status

54. **NotificationController::index()**
    - Displays pending notifications
    - Shows unread count
    - Lists all notification types
    - Enables action on notifications

55. **NotificationController::accept()**
    - Accepts group invitations
    - Approves join requests
    - Updates notification status
    - Makes member approved

56. **NotificationController::decline()**
    - Rejects group invitations
    - Declines join requests
    - Updates notification status
    - Prevents member access

### Role Management
57. **GroupController::updateRole()**
    - Changes member roles (member ↔ manager)
    - Owner only capability
    - Prevents owner demotion
    - Tracks role changes in audit log

### Admin Dashboard & Monitoring
58. **AdminController::dashboard()**
    - Displays system statistics
    - Shows upload/download trends
    - Lists recent activity
    - Provides system overview

59. **AdminController::downloadLogs()**
    - Displays all download records
    - Search and filter capabilities
    - Shows user, file, IP, timestamp
    - Enables forensic analysis

60. **AdminController::auditLogs()**
    - Shows all audit trail events
    - User actions tracked
    - Security event logging
    - Compliance reporting

61. **AdminController::users()**
    - Displays user list
    - User management interface
    - Role assignment
    - User deactivation

62. **AdminController::analytics()**
    - Shows usage statistics
    - Download trends analysis
    - Upload patterns
    - System metrics

### File Access & Permissions
63. **User::hasFilePermission()**
    - Comprehensive permission check
    - Supports owner, admin, shared read/edit
    - Includes group-based file access
    - Returns true/false for permission level

64. **File::permissionForUser()**
    - Determines permission level for user
    - Returns 'owner', 'read', 'edit', or null
    - Used for feature availability decisions

### Group Access Control
65. **GroupController::acceptInvite()**
    - Accepts pending group invitations
    - Transitions member to approved
    - Makes group files accessible
    - Creates acceptance notification

66. **GroupController::declineInvite()**
    - Rejects group invitations
    - Prevents member access
    - Notifies group owner
    - Cleans up invitation record

67. **GroupController::requestJoin()**
    - Creates join request
    - Notifies group managers
    - Pending status assigned
    - Requires approval

68. **GroupController::approveMember()**
    - Approves pending member requests
    - Transitions to approved status
    - Grants group file access
    - Notifies approved member

69. **GroupController::rejectMember()**
    - Rejects join requests
    - Prevents member access
    - Notifies rejected user
    - Logs rejection

70. **GroupController::revokeMember()**
    - Removes member from group
    - Instant access revocation to group files
    - Notifies removed member
    - Updates member status to 'removed'

71. **GroupController::deleteGroup()**
    - Deletes entire group (owner only)
    - Cascades all related data
    - Removes members, files, comments
    - Cleans up notifications

---

## 🔑 Key Security Mechanisms by CIA Category

### CONFIDENTIALITY
- **Encryption**: AES-256-CBC with per-file random keys
- **Key Management**: Application master key wrapping
- **Access Control**: Role-based policies
- **Privacy**: No sensitive data in views/notifications
- **Password Protection**: Bcrypt hashing for shared files

### INTEGRITY
- **File Hashing**: SHA-256 verification on download
- **Versioning**: Complete audit trail of changes
- **Audit Logs**: All actions recorded with user/IP/timestamp
- **Validation**: MIME type and file size validation
- **Tampering Detection**: Hash mismatch triggers error

### AVAILABILITY
- **File Services**: Upload, download, preview, versioning
- **Collaboration**: Group-based file sharing and comments
- **Automation**: Scheduled deletion of expired files
- **Grace Period**: 7-day recovery window for expired files
- **Search**: User and file discovery for sharing
- **Notifications**: Event alerts and action requests
- **Monitoring**: Admin dashboard with analytics

---

## 📊 Statistics

- **Total Functions**: 71 security-relevant functions
- **Confidentiality Functions**: 20
- **Integrity Functions**: 20
- **Availability Functions**: 31

All functions work together to create a comprehensive secure file sharing system aligned with CIA Triad principles.
