# Role-Based Group Access Control Implementation

## Overview
Implemented comprehensive role-based access control (RBAC) for groups with three distinct member roles, file sharing at group level, and strict privacy/access enforcement.

## Key Features Implemented

### 1. Role-Based Membership System

**Owner Role**
- Full control over the group
- Can manage members (approve, reject, remove)
- Can assign/change member roles (except their own)
- Can delete the entire group
- Can invite users and share files
- Can manage all group files and comments

**Manager Role**
- Can approve or reject join requests
- Can invite users to the group
- Can manage shared files (attach, remove, verify access)
- Can delete comments
- Cannot delete the group
- Cannot assign roles to other members

**Member Role**
- Can view files shared with the group
- Can upload/share their own files with the group
- Can post comments and discussions
- Can delete their own comments
- Cannot approve other members or invite users
- Cannot manage roles or delete the group

### 2. File Access Control

#### Group-Level File Sharing
- Files can be attached to an entire group at once
- All approved members can preview files based on their role
- Managers can download and edit
- Members can only view/read

#### Instant Access Revocation
- **Critical Feature**: When a user is removed from a group, they instantly lose access to all group-attached files
- Access is enforced in `User::hasFilePermission()` which checks group membership status
- No individual file share needed; group membership = access

### 3. Privacy & Security Controls

**No Sensitive Information Leaks**
- User selection fields only show: `id`, `name`, `department`
- No email, phone, or personal data in group views or invitations
- Audit logs track actions without exposing sensitive data
- Notifications contain only essential information (group name, department)

**Access Control Middleware & Policies**
- `GroupPolicy`: Authorizes all group operations
- `GroupFilePolicy`: Controls file access within group context
- `EnsureGroupMembership` middleware: Guards group file preview/download routes
- All resource methods use `$this->authorize()` to enforce policies

### 4. Database Schema

**Groups Table Changes**
- Added `allow_file_sharing` boolean field (default: true)
- Supports group-level file sharing settings

**GroupMember Pivot**
- `role`: 'owner' | 'manager' | 'member'
- `status`: 'approved' | 'invited' | 'pending' | 'rejected' | 'removed'
- `approved_at` timestamp for tracking approval time
- `invited_by` foreign key to track who invited

**GroupFiles Pivot**
- Links files to groups
- `added_by` tracks which member shared the file
- Created/updated timestamps for audit trail

### 5. Controllers & Authorization

**GroupController**
- All methods enforce policies via `$this->authorize()`
- `show()`: Displays group with role-based controls
- `updateRole()`: Manage member roles (owner only)
- `deleteGroup()`: Delete entire group with cascade cleanup (owner only)
- `searchUsers()`: Only shows non-members, privacy-safe

**GroupFileController**
- `store()`: Attach files to group (approved members)
- `destroy()`: Remove files (manager, file owner, or adder)
- Validates group membership on all operations

**GroupCommentController**
- `store()`: Post comments (approved members only)
- `destroy()`: Delete comments (author or manager)

### 6. View Layer

**Group Show Template** (`resources/views/groups/show.blade.php`)
- Members section shows role badge and dropdown for role management
- Actions menu appears only for users with `canApprove` permission
- "Promote to Manager" / "Demote to Member" options
- "Remove from Group" with confirmation
- Danger zone for group deletion (owner only)
- Privacy-safe: only shows name and department

**File Sharing Section**
- Members can select their own files to share with group
- Preview button for approved members
- Remove button for managers/file owner/adder
- No sensitive file data displayed

**Pending Requests**
- Only visible to managers/owners
- Approve/Reject buttons with role assignment on approval
- Shows only essential user info

### 7. Helper Methods Added

**GroupMember Model**
- `isOwner()`, `isManager()`, `isMember()`: Role checks
- `canInvite()`: Permission check
- `canApproveMember()`: Permission check
- `canShareFile()`: Permission check
- `canManageRoles()`: Permission check

**Group Model**
- `isOwner(int $userId)`: Check if user owns group
- `isMember(int $userId)`: Check if user is approved member
- `getRoleMemberCount(string $role)`: Count members by role

**User Model**
- `hasGroupFileAccess()`: Private helper to check group-based file access
- Extends `hasFilePermission()` to support group-attached files

### 8. Notification Privacy

Notifications sent for group events show only:
- Group name
- Department
- User name (never email/phone)
- Action context

Example notification structure:
```json
{
  "group": "Sales Team",
  "department": "Sales",
  "member": "John Doe"
}
```

### 9. Audit Trail

All role-based actions logged:
- `group_member_role_updated`: Tracks role changes
- `group_deleted`: Logs group deletion
- Existing: `group_invite_sent`, `group_join_approved`, `group_member_removed`

## Usage Guide

### As an Owner
1. Create group → automatically owner
2. View "Danger Zone" card to delete entire group
3. In Members section, click Actions → role management
4. Share files with group → all members get access based on role
5. Manage approvals in Pending Requests section

### As a Manager
1. Approve/reject pending join requests
2. Invite users from search
3. Share files with group
4. Remove members from group
5. Delete comments (own or any)

### As a Member
1. View group files (preview only)
2. Share personal files with group
3. Download files (if manager) or preview (if member)
4. Post and delete own comments

### Instant Access Revocation Workflow
1. Manager removes a member: `groups.members.revoke`
2. GroupMember status → 'removed'
3. User's `hasFilePermission()` fails because:
   - Not direct share recipient
   - No approved GroupMember for any group with file
4. File preview/download instantly denied
5. No individual file share needed to revoke

## Routes Added

```
PUT    /groups/{group}/members/{member}/role   → updateRole
DELETE /groups/{group}                          → deleteGroup
```

Existing routes now respect role-based authorization:
- POST   /groups/{group}/invite
- POST   /groups/{group}/members/{member}/approve
- POST   /groups/{group}/members/{member}/reject
- POST   /groups/{group}/members/{member}/revoke

## Security Notes

- All operations check group membership and roles
- No direct access to group data without membership
- Sensitive data (email, phone) never exposed in views/notifications
- File access tied to group membership, not individual shares
- Removal from group = instant access revocation
- Audit trail tracks all role changes and group operations
- User model prevents accessing sensitive user fields in group context
