# Quick Start Guide: Password-Protected File Sharing

## In 3 Minutes

### Step 1: Upload a File
1. Click "Upload New File" button
2. Select file and optionally set expiration
3. Click "Upload"

### Step 2: Share with Password
1. In file list, click the "Share" button (green) on your file
2. Select a user from the list
3. Choose permission:
   - **Read** = view only, no download
   - **Edit** = view and download
4. (Optional) Enter password in the "Password" field
5. Choose password mode:
   - **Always** = require password every access
   - **Once** = require password only first time per session
6. Click "Save Sharing Settings"

### Step 3: User Receives Access
1. Shared user sees file in their "My Files" list
2. Clicks "Preview" or "Download"
3. If password was set, sees password entry screen
4. Enters password
5. Click "Unlock" to access file

## Common Scenarios

### Scenario 1: Share without Password (Easy Access)
```
Owner → Share with User → Permission: Read → No password → Save
Result: User can view immediately
```

### Scenario 2: Share with Read-Only Access + Password (Secure View)
```
Owner → Share with User → Permission: Read → Password: "secret123" → Mode: Always → Save
Result: User must enter password each time they view
```

### Scenario 3: Share with Download + One-Time Password (Initial Verification)
```
Owner → Share with User → Permission: Edit → Password: "temp456" → Mode: Once → Save
Result: User enters password once, then can download multiple times in same session
```

### Scenario 4: Share Multiple Users, Different Passwords
```
Owner → Share with User1 → Password: "pwd1"
Owner → Share with User2 → Password: "pwd2"
Result: Each user has their own password
```

## Key Features

✅ **Two Password Modes**
- **Always**: Maximum security, password required every time
- **Once**: Balance of security and usability, password only once per session

✅ **Respects Permissions**
- Read-only users cannot download, even with password
- Edit users can download once password is verified
- Owner and admins bypass passwords entirely

✅ **Session-Based**
- "Once" mode expires when user logs out
- No database overhead for tracking
- Clean and simple

✅ **Secure**
- Passwords hashed with bcrypt (never stored plain)
- All attempts logged for audit trail
- Failed attempts tracked separately
- Each user/file has unique session key

## Security Tips

### For File Owners
1. Use **"Always"** mode for highly sensitive documents
2. Use **"Once"** mode for convenience when sharing within trusted circles
3. Change passwords periodically
4. Share passwords through separate secure channel (not in email with file link)
5. Remove access when no longer needed

### For Shared Users
1. Never write password down in email
2. Log out after accessing sensitive files
3. Report if you suspect password compromise
4. Use unique passwords per file when possible

## Troubleshooting

**Q: User says "Password Incorrect" but they entered the right password**
- A: Check that user didn't accidentally use caps lock
- A: If shared in "Once" mode, they might need to clear browser cookies/logout
- A: For "Always" mode, each access needs the password

**Q: User should have access but file says "Not shared with you"**
- A: Check file was actually shared in Share menu
- A: Verify permission is "Read" or "Edit", not "None"
- A: User may need to refresh page

**Q: Want to change password after sharing**
- A: Go to Share menu for that file
- A: Update password field
- A: Click Save
- A: Old password no longer works, new password required

**Q: Want to remove password**
- A: Go to Share menu
- A: Clear the password field (leave blank)
- A: Click Save
- A: File is now accessible without password

## Admin View: Audit Logs

Password events appear in Admin → Audit Logs:
- `password_verified` - User successfully entered password
- `password_failed` - User entered wrong password
- Shows: who, when, which file, IP address, user agent
- Used for security monitoring and troubleshooting

## Tips & Tricks

💡 **Generate Random Passwords**
Use a password manager to create strong passwords:
- Example: `K9mL$2xP@vQ4!`
- Share with user via encrypted email or chat
- Clear password from manager after sharing

💡 **Temporary Shares**
- Share with short expiration + password
- Both expire, access completely revoked
- Useful for one-time document access

💡 **Once Mode for Workflow**
- Share with "Once" mode password
- User downloads multiple times in same session
- Session expires at end of day
- Password required next day (freshness)

💡 **Always Mode for Vault**
- Sensitive documents use "Always" mode
- Forces authentication on each access
- Creates audit trail of every access
- Deters casual browsing

## Video Flow Example

**Owner's Perspective:**
```
Files List 
  → Click Share (file)
    → Share Form
      → Select User "John"
      → Choose Permission "Edit"
      → Type password "SecureDoc2024"
      → Set mode to "Once"
      → Save
    → Confirmation "Sharing settings updated"
```

**User's Perspective:**
```
Files List (see "document.pdf" shared by Owner)
  → Click Download
    → Password Entry Screen
      → Type "SecureDoc2024"
      → Click "Unlock Download"
    → File downloads successfully
  → Click Download again (same session)
    → Download starts immediately (no password)
  → Close browser and reopen
    → Click Download
      → Password Entry Screen appears again
        (session expired)
```

## Next Steps

- Review `PASSWORD_SHARING.md` for technical details
- Check `IMPLEMENTATION_SUMMARY.md` for architecture
- Test different scenarios with demo users
- Monitor audit logs for access patterns
- Set policies for password complexity in your org

## Support

For issues or questions:
1. Check troubleshooting section above
2. Review audit logs to see what happened
3. Contact system administrator
4. Check documentation in PASSWORD_SHARING.md

---

**Feature Status**: ✅ Ready for production
**Last Updated**: November 29, 2025
