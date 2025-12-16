# File Versioning System

## Overview

The file versioning system allows users to upload updated versions of the same file without creating duplicates or errors. When a user uploads a file with the same name as an existing file, instead of showing an error, the system creates a new version while archiving the previous version.

This mirrors the behavior of real-world tools like Google Drive and OneDrive.

## Key Features

### 1. **Automatic Version Creation**
- When you upload a file with the same name as an existing file, a new version is created
- The current file is updated with the new content
- The previous version is archived and can be viewed, restored, or deleted

### 2. **Version Tracking**
- Each file has a version number (starting at v1)
- When a new version is uploaded, the version number increments
- Archived versions retain their original version numbers

### 3. **Version Management UI**
- **View All Versions**: Click the "Versions" button to see all versions of a file
- **Restore Version**: Click "Restore" to revert to a previous version (current version becomes a new version)
- **Delete Version**: Click "Delete" to permanently remove an archived version
- Only file owners and administrators can manage versions

### 4. **Audit Logging**
- Version uploads, restores, and deletions are logged in the audit system
- Actions tracked:
  - `upload_version` - when a new version is uploaded
  - `restore_version` - when a version is restored
  - `delete_version` - when a version is deleted
- Audit logs include file ID, version number, user, IP address, timestamp, and metadata

## Database Schema

### Files Table (Updated)
```sql
ALTER TABLE files ADD COLUMN version INT DEFAULT 1;
```

### File Versions Table (New)
```sql
CREATE TABLE file_versions (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  file_id BIGINT NOT NULL,
  version_number INT,
  stored_filename VARCHAR(255),
  mime_type VARCHAR(255),
  file_size BIGINT,
  sha256_hash VARCHAR(64),
  encrypted_key TEXT,
  iv VARCHAR(24),
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
  UNIQUE(file_id, version_number)
);
```

## Models

### File Model
Added methods:
- `versions()` - HasMany relationship to FileVersion
- `getNextVersionNumber()` - Calculate the next version number
- `archiveAsVersion()` - Archive the current file as a version
- `restoreVersion(FileVersion $version)` - Restore a specific version as current

### FileVersion Model
- Stores archived file metadata (filename, size, hash, encryption keys)
- Belongs to File model
- Immutable once created (read-only storage)

## Controller Methods

### FileController

#### `store(Request $request)`
**Updated** to detect duplicate filenames and create versions:
1. Check if user already has a file with the same name
2. If duplicate found:
   - Archive current file as a version
   - Create new version record
   - Update current file with new content
   - Log `upload_version` action
3. If new file:
   - Create file as normal
   - Log `upload` action

#### `showVersions(FileModel $file)`
Display all versions of a file with options to restore or delete.
- Authorization: Owner or Admin only
- Returns: View with file and all versions

#### `restoreVersion(FileModel $file, $versionId)`
Restore a specific archived version:
1. Validate authorization (owner/admin)
2. Archive current file as new version
3. Restore archived version as current (with new version number)
4. Log `restore_version` action
- Returns: Redirect to versions view with success message

#### `deleteVersion(FileModel $file, $versionId)`
Permanently delete a specific archived version:
1. Validate authorization (owner/admin)
2. Delete encrypted file from storage
3. Delete version record from database
4. Log `delete_version` action
- Returns: Redirect to versions view with success message

## Routes

```php
Route::get('{file}/versions', [FileController::class, 'showVersions'])->name('files.versions');
Route::post('{file}/versions/{versionId}/restore', [FileController::class, 'restoreVersion'])->name('files.restore-version');
Route::delete('{file}/versions/{versionId}', [FileController::class, 'deleteVersion'])->name('files.delete-version');
```

## Views

### `resources/views/files/versions.blade.php`
Shows all versions with:
- Version number and status (Current / Archived)
- File size
- Created timestamp
- Action buttons (Preview current, Restore old, Delete old)
- File details sidebar
- Helpful information about how versioning works

### `resources/views/files/list.blade.php`
**Updated** to add "Versions" button (green history icon) for owners/admins

## Workflow Examples

### Example 1: Upload v2 of report.pdf

1. User has `report.pdf` (v1) with 100KB
2. User uploads new `report.pdf` (150KB)
3. System:
   - Archives old report.pdf as FileVersion v1
   - Updates current file with new content (v2, 150KB)
   - Creates audit log entry
4. Result: User sees `report.pdf` v2 in file list
5. User can click "Versions" to see v1 and restore if needed

### Example 2: Restore v1 of report.pdf

1. User is viewing versions of `report.pdf` (v2)
2. User clicks "Restore" on v1
3. System:
   - Archives current file (v2) as new FileVersion
   - Restores v1 as current file (now v3)
   - Creates audit log entry
4. Result: File is back to v1 content, but versioned as v3

### Example 3: Delete v1 of report.pdf

1. User is viewing versions of `report.pdf`
2. User clicks "Delete" on v1
3. System:
   - Deletes encrypted file from storage
   - Removes version record from database
   - Creates audit log entry
4. Result: v1 is permanently gone, cannot be restored

## Testing

Feature tests are included in `tests/Feature/FileVersioningTest.php`:
- `test_can_upload_file_and_see_it_in_list` - Basic upload
- `test_uploading_same_filename_creates_version` - Duplicate detection
- `test_can_view_file_versions` - Versions view
- `test_non_owner_cannot_view_versions` - Authorization
- `test_can_restore_previous_version` - Restore functionality
- `test_can_delete_specific_version` - Delete functionality

Run tests:
```bash
php artisan test tests/Feature/FileVersioningTest.php
```

## Security Considerations

1. **Authorization**: Only file owners and admins can restore/delete versions
2. **Shared Files**: Shared users cannot manage versions (read-only policy)
3. **Audit Trail**: All version operations are logged with user, IP, timestamp
4. **Encryption**: Archived files remain encrypted; only current file is used
5. **Storage**: Old encrypted files are deleted from disk when versions are deleted

## Performance Notes

- Version lookup uses indexed queries (file_id, version_number)
- Versions are loaded on-demand in the versions view
- Archive operation is atomic (wrapped in transaction)
- Restore operation involves 2 updates but is fast

## Future Enhancements

- Version comments/annotations
- Diff viewer between versions
- Batch restore to specific point in time
- Configurable version retention policy
- Version comparison UI
- Scheduled version cleanup (keep only last N versions)
