# Prompt: Implement Admin Backup Module

You are an expert Laravel developer tasked with implementing a comprehensive **Admin Backup Module** for the Document Tracking Management System (DTMS). The goal is to provide system administrators with tools to create, manage, and download backups of all system data, ensuring data integrity and disaster recovery.

---

## 🏗️ Context & Scope
The module must handle full database snapshots, document attachments, configuration files, and transaction history. It requires strict access control and high security (AES-256 encryption).

### **Required Role & Permissions**
- **Role**: `Admin`
- **Permissions**: `manage-backups`, `download-backups`, `view-backup-history`, `restore-backups`

---

## 🛠️ Technical Requirements

### 1. **Core Features**
Implement the following backup strategies:
- **Full System Backups**: Database snapshots (`.sql.gz`) + Document archives (`.zip`).
- **Selective Backups**: Filter by date range, department, status, or priority.
- **Data Formats**: SQL for full backups; XLSX/CSV/JSON for selective data exports.

### 2. **Backend Logic & CLI**
Create a robust service layer and Artisan commands:
- `php artisan backup:create {--full|--type=selective|--type=documents}`
- `php artisan backup:list`: List available backups with metadata.
- `php artisan backup:restore {backup_id}`: Overwrite current data with a warning/confirmation.
- `php artisan backup:verify {backup_id}`: Perform integrity checks using checksums.

### 3. **UI / Frontend (Admin Panel)**
Develop the management interface following this path: `Dashboard → Admin Panel → Backup Management`.
- **Dashboard**: Quick backup button, recent history, and scheduler status.
- **Config Wizard**: 5-step process for creating backups (Select Type → Configure Filters → Set Timing → Notifications → Confirm).
- **History Table**: Columns for ID, Type, Created At, Size, Status, Admin, and Actions (Download, Delete, Restore).

### 4. **Scheduling & Retention**
Implement a configurable schedule and automated cleanup:
- **Schedules**: Daily (Midnight), Weekly (Custom Day), Monthly (Custom Date).
- **Cleanup Policy**: 
    - Daily: 7 days retention.
    - Weekly: 4 weeks retention.
    - Monthly: 12 months retention.
- **Auto-Cleanup**: Delete oldest backups when storage exceeds a defined threshold (e.g., 50GB).

### 5. **Storage & Security**
- **Locations**: Local (`/storage/backups/`) and Cloud (AWS S3, Google Drive, or OneDrive).
- **Encryption**: AES-256 encryption for all backup files.
- **Audit Trail**: Log every backup creation, download, deletion, and restoration attempt.

---

## 📡 API Integration
Expose the following endpoints (protected by `auth:sanctum` or equivalent):
- `GET /api/admin/backups`: Fetch backup list.
- `POST /api/admin/backups`: Trigger new backup with JSON payload.
- `GET /api/admin/backups/{id}/download`: Secure download link.
- `DELETE /api/admin/backups/{id}`: Remove backup file and record.

---

## ⚠️ Restoration Workflow (Critical)
The restoration process must include:
1. **Integrity Check**: Validate checksum before starting.
2. **Warning**: Explicit user confirmation and admin password entry.
3. **Progress Tracking**: Real-time progress bar and logs.
4. **Validation**: Post-restore data consistency check.

---

## 🧪 Implementation Checklist
- [ ] Implement `BackupService` for file handling and encryption.
- [ ] Create `backups` migration table (id, type, size, status, path, hash, creator_id).
- [ ] Develop Blade templates for the Admin UI.
- [ ] Set up Laravel Task Scheduler for automated backups.
- [ ] Add unit tests for backup creation and restoration logic.
- [ ] Ensure `storage/backups` directory has correct permissions.

---

## 📄 File Naming Convention
Ensure files follow: `{type}_{timestamp}_{size}.{extension}`
*Example: `full_backup_2026-02-19_143022_145mb.sql.gz`*
