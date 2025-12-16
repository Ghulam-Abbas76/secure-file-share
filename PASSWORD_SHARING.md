# Password-Protected File Sharing

## Overview

The password-protected file sharing feature allows file owners to set optional passwords on shared files. When a user tries to access a password-protected file, they must enter the correct password before viewing or downloading the file.

This feature supports two password modes:
- **Always**: Require password every time the file is accessed
- **Once**: Require password only on first access (tracked via session)

## Key Features

### 1. **Optional Password Protection**
- File owners can set passwords when sharing files
- Passwords are hashed using Laravel's Hash facade (bcrypt)
- No password required if field is left empty
- Works with existing permission system (read/edit)

### 2. **Two Password Modes**

#### Always Mode
- User must enter password every time they access the file
- No session persistence
- Useful for highly sensitive documents requiring repeated authentication

#### Once Mode
- User must enter password on first access
- Password requirement is bypassed for subsequent accesses in the same session
- Tracked via Laravel session (cleared when session expires)
- Useful for initial verification with ease of use

### 3. **Clean Access Control**
- Owners and admins have unrestricted access (no password required)
- Shared users must provide correct password
- Session tracking is per-file, per-user
- Failed attempts are logged in audit system

### 4. **Permission Integration**
- Password protection respects existing permission levels
- Read-only users cannot download (even with password)
- Edit users can download if password is correct
- Edit users can still only edit if they have edit permission

### 5. **Audit Logging**
- All password verification attempts logged
- Failed attempts tracked with IP, user agent, timestamp
- Successful attempts tracked separately
- Admin can view password events in audit logs

## Database Schema

### file_user_access Table Changes
```sql
ALTER TABLE file_user_access ADD COLUMN password_hash TEXT NULL;
ALTER TABLE file_user_access ADD COLUMN password_mode ENUM('once', 'always') DEFAULT 'always';
```

## Models

### FileUserAccess (Pivot Model)
Represents a shared file with permissions and optional password protection.

**Key Methods:**
- `isPasswordProtected(): bool` - Check if this share has a password
- `setPassword(?string $password): void` - Hash and store password
- `verifyPassword(string $password): bool` - Verify password attempt
- `getSessionKey(): string` - Get session key for tracking unlocks
- `isUnlockedInSession(): bool` - Check if already unlocked in session
- `unlockInSession(): void` - Mark as unlocked in session
- `clearSessionUnlock(): void` - Clear session unlock flag

### File Model (Updated)
```php
public function sharedUsers()
{
    return $this->belongsToMany(User::class, 'file_user_access')
        ->using(FileUserAccess::class)
        ->withPivot('permission', 'password_hash', 'password_mode')
        ->withTimestamps();
}
```

## Services

### FileAccessManager
Central service for managing file access control.

**Key Methods:**
- `checkAccess(File $file, User $user, ?string $password = null): array`
  - Returns: `['allowed' => bool, 'requiresPassword' => bool, 'message' => string]`
  - Checks permissions, password protection, and session state
  - Logs password verification attempts
  - Unlocks session if password correct and mode is 'once'

## Controllers

### ShareController (Updated)

**show()** - Display share form
- Shows all users and current permission levels
- Shows password status for each shared user
- Displays password mode setting

**store()** - Save sharing settings
- Accepts: permissions, passwords, password_modes arrays
- Validates all inputs
- Handles password hashing via FileUserAccess model
- Logs sharing changes

### FileController (Updated)

**preview()** - Preview file content
- Checks basic permissions first
- Calls FileAccessManager to check password
- If password needed, shows password-required view
- If approved, shows file content

**download()** - Download file
- Checks basic permissions first
- Calls FileAccessManager to check password
- If password needed, shows password-required view
- If approved, streams file and logs download

**verifyPassword()** - JSON endpoint for password verification
- Accepts: password, accessType (preview/download)
- Uses FileAccessManager to verify
- Returns: `{'success': bool, 'message': string}`
- HTTP 401 if password incorrect

## Views

### files.share (Updated)
The file sharing form with password fields:
- Permission selector (None/Read/Edit)
- Password input field (optional, disabled if permission=None)
- Password mode selector (Always/Once)
- Helpful info about password modes
- JavaScript to enable/disable password fields based on permission

**Form Structure:**
```html
<select name="permissions[user_id]">None/Read/Edit</select>
<input type="password" name="passwords[user_id]">
<select name="password_modes[user_id]">Always/Once</select>
```

### files.password-required
New view shown when user tries to access password-protected file:
- Clean, centered modal-like design
- Password input field
- Submit button
- Error message display
- JavaScript form handler that:
  - Submits to verify-password endpoint
  - Shows errors or redirects on success
  - Handles loading state

## Workflow

### Owner Sets Password
1. Owner clicks "Share" button on file
2. Opens share form
3. Selects user
4. Selects permission (Read or Edit)
5. Enters password in password field (optional)
6. Selects password mode (Always or Once)
7. Clicks "Save Sharing Settings"
8. Password is hashed and stored with pivot record

### Shared User Accesses File
1. Shared user opens files list
2. Clicks "Preview" or "Download" button
3. System checks access:
   - Is user owner? → Allow immediately
   - Is file shared with user? → Continue
   - Does share have password? → Continue
   - Is mode 'once' and already unlocked in session? → Allow
   - Otherwise → Show password prompt

### Password Verification Flow
1. User sees password-required view
2. User enters password
3. JavaScript submits to `/files/{id}/verify-password`
4. Backend calls FileAccessManager::checkAccess() with password
5. If incorrect:
   - Returns error message
   - Logs failed attempt
   - User remains on password page
6. If correct:
   - If mode 'once', unlock in session
   - Log successful attempt
   - Return success
   - User is redirected to preview/download

## Security Considerations

1. **Password Hashing**
   - Passwords never stored in plain text
   - bcrypt with default cost (12 rounds)
   - Using Laravel's Hash facade

2. **Session Security**
   - Session keys are per-file, per-user: `file_access_{file_id}_{user_id}`
   - Session expires when user logs out or session times out
   - 'Once' mode only applies within current session

3. **Audit Trail**
   - Password verification attempts logged with IP, user agent, timestamp
   - Failed attempts distinguish from successful
   - Admin can view all attempts in audit logs

4. **Permission Integration**
   - Password cannot bypass permission levels
   - Read-only users still cannot download
   - Edit permission still required for downloads

5. **API Endpoint Protection**
   - verify-password endpoint requires authentication
   - Requires valid CSRF token
   - Rate limiting recommended (can be added)

## Configuration

No environment variables required. Password protection is built-in.

Optional: Add rate limiting to verify-password endpoint in middleware.

## Testing

### Test Scenarios

1. **Share without password**
   - Share file with user without setting password
   - User can access without prompt

2. **Share with password - Always mode**
   - Share file with password, mode = 'always'
   - User accesses, sees password prompt
   - User enters wrong password, sees error
   - User enters correct password, gets access
   - User accesses again, sees password prompt again (not in session)

3. **Share with password - Once mode**
   - Share file with password, mode = 'once'
   - User accesses, sees password prompt
   - User enters correct password, gets access
   - User is redirected and can access file
   - User accesses again without password prompt (session active)
   - Session expires, password prompt shows again

4. **Permission respect**
   - Share with 'read' + password
   - User can preview, not download
   - User enters password, still cannot download button

5. **Owner access**
   - Owner's own file never prompts for password

6. **Admin access**
   - Admin accessing shared file still respects password

## Audit Logging

Actions logged in `audit_logs` table:
- `password_verified` - Successful password entry
- `password_failed` - Failed password attempt

Metadata includes:
- `access_action` - 'preview' or 'download'
- `success` - boolean

## Future Enhancements

- Rate limiting on password attempts (e.g., max 5 attempts per 15 minutes)
- Password expiration (require re-entry after N days)
- Temporary password links with expiration
- Password complexity requirements
- Force password change on first access
- Two-factor authentication integration
- Passwordless access (token-based)
- Bulk password management UI
- Password change history
