# eQueue

A queue management system for hospitals and clinics. eQueue streamlines patient flow, reduces wait times, and keeps patients informed through automated SMS notifications.

> **Version:** 1.0 · **Last updated:** December 2025 · **Project:** eQueue Capstone Project

## Features

- **Real-time queue management** across multiple departments
- **Automated SMS notifications** (welcome, proximity alert, your turn, missed turn) via the IPROG SMS API
- **Multi-department support** with separate queues and staff assignments
- **Patient information management**, including vital signs
- **Role-based access control** for administrators, receptionists, and staff
- **Audit logging** of logins, status changes, SMS sends, and user management actions
- **Reports and analytics** on wait times, staff load, SMS delivery, and patient trends
- **Responsive interface** that works on desktop, tablet, and mobile

## Tech Stack

| Layer | Technology |
|-------|------------|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP 8.0+ (controllers and models) |
| Database | MySQL 5.7+ |
| SMS | IPROG SMS API |

## Supported Departments

| Department | Avg. Consultation |
|------------|-------------------|
| Laboratory | 20 min |
| Radiology | 25 min |
| TB DOTS Unit | 10 min |
| Outpatient Department (OPD) | 15 min |

The system can support additional departments, each with its own queue and staff.

## Requirements

- Web server (Apache or Nginx)
- PHP 8.0 or higher
- MySQL 5.7 or higher
- A modern web browser
- Internet connection (required for SMS)

## Installation

1. Extract the eQueue files into your web server directory.
2. Import `database/equeue.sql` into your MySQL database.
3. Configure the database connection in `config/config.php`.
4. Add your SMS API credentials to the configuration file.
5. Open the system in your web browser.

### First Login

| Field | Value |
|-------|-------|
| Username | `admin` |
| Password | `admin123` |

> ⚠️ **Change the default password immediately after your first login.**

## User Roles

| Role | Capabilities |
|------|--------------|
| **System Administrator** | Manage users, configure SMS templates, view audit logs, access all reports, system configuration |
| **Receptionist** | Register patients, assign departments and staff, view patient information, basic queue monitoring |
| **Staff** (doctors / medical assistants) | View department queues, update patient status, view patient info and vitals, send manual SMS |

## Usage

### Registering a Patient

1. Log in as a Receptionist or Administrator.
2. Open the Patient Registration page.
3. Enter the patient's details (name, birthdate, gender, civil status, contact number, address, reason for visit).
4. Select the department and staff, and add vital signs if available.
5. Click **Register Patient**. The system assigns a queue number and sends a welcome SMS.

### Managing the Queue

Patients move through these statuses:

`Waiting` → `In Consultation` → `Done`

Other statuses: `Cancelled`, `No Show`.

From the dashboard, staff can start a consultation, mark it complete, remove a patient, or view full patient details. Only one patient can be "In Consultation" per staff member at a time.

## SMS Notifications

| Notification | Trigger |
|--------------|---------|
| Welcome | Patient registration |
| Proximity alert | Patient is close to their turn |
| Your turn | Patient's turn has arrived |
| Missed turn | Patient missed their turn |

Administrators can customize templates per department using these variables: `{patient_name}`, `{queue_number}`, `{department_name}`, `{clinic_name}`, `{patients_ahead}`, `{estimated_wait}`.

**Default settings**

- Debounce window: 30 seconds (prevents duplicate SMS)
- Proximity threshold: 3 patients ahead
- Sender name: configurable

Phone numbers must use the format `63XXXXXXXXXX`.

## Reports

Administrators can generate and export:

- Queue history
- Department performance (wait times and consultation durations)
- Staff performance (patient load and completion rates)
- SMS logs and delivery status
- Patient statistics (registration trends and demographics)

## Troubleshooting

| Problem | Things to check |
|---------|-----------------|
| SMS not sending | API credentials in `config.php`, internet connection, SMS logs, phone number format |
| Cannot access dashboard | Credentials, user role permissions, browser cache, database connection |
| Queue not updating | Internet connection, refresh the page, user permissions, browser console errors |
| Patient info not saving | Required fields filled, database connection, user permissions |

**Common error messages**

- `Invalid phone number`: the number format is incorrect
- `Patient not found`: the patient ID doesn't exist
- `Permission denied`: the user lacks the required role
- `Database connection failed`: check the database configuration

## Maintenance

- Back up the database daily
- Rotate old log files regularly
- Monitor server resources
- Keep PHP and MySQL up to date

## Security

eQueue uses password hashing, role-based access control, and audit logging. Change the default admin credentials before deploying, and restrict access to `config/config.php`, since it holds your database and SMS API credentials.

## Support

For technical support, contact your system administrator or IT department.
