# eQueue System User Manual

## Table of Contents
1. [Introduction](#introduction)
2. [System Overview](#system-overview)
3. [User Roles and Permissions](#user-roles-and-permissions)
4. [Getting Started](#getting-started)
5. [Patient Registration](#patient-registration)
6. [Queue Management](#queue-management)
7. [SMS Notifications](#sms-notifications)
8. [Reports and Analytics](#reports-and-analytics)
9. [Admin Functions](#admin-functions)
10. [Troubleshooting](#troubleshooting)
11. [FAQ](#faq)

## Introduction

Welcome to eQueue, a comprehensive queue management system designed specifically for hospitals and clinics. eQueue streamlines patient flow, reduces wait times, and enhances communication between healthcare providers and patients through automated SMS notifications.

### Key Features
- **Real-time Queue Management**: Monitor and manage patient queues across multiple departments
- **Automated SMS Notifications**: Keep patients informed about their queue status
- **Multi-department Support**: Handle different specialties with separate queues
- **Patient Information Management**: Comprehensive patient records including vital signs
- **Role-based Access Control**: Different permissions for admins, receptionists, and staff
- **Audit Logging**: Track all system activities for compliance and security

## System Overview

eQueue is built with PHP and MySQL, featuring a web-based interface that works on desktop and mobile devices. The system consists of:

- **Frontend**: Responsive web interface using HTML, CSS, and JavaScript
- **Backend**: PHP controllers and models handling business logic
- **Database**: MySQL database storing patient, staff, and queue information
- **SMS Integration**: Automated notifications via IPROG SMS API

### Supported Departments
- Laboratory Department (20-minute average consultation)
- Radiology Department (25-minute average consultation)
- TB DOTS Unit (10-minute average consultation)
- Outpatient Department (OPD) (15-minute average consultation)

## User Roles and Permissions

### System Administrator
**Responsibilities**: Complete system management and user administration
- Manage user accounts (create, edit, delete)
- Configure SMS templates per department
- View system audit logs
- Access all reports and analytics
- System configuration and maintenance

### Receptionist
**Responsibilities**: Patient registration and initial coordination
- Register new patients
- Assign patients to appropriate departments and staff
- View patient information
- Basic queue monitoring

### Staff (Doctors/Medical Assistants)
**Responsibilities**: Patient consultation and queue management
- View assigned department queues
- Update patient status (waiting → in consultation → done)
- Access patient information and vital signs
- Send manual SMS notifications
- Monitor queue progress

## Getting Started

### System Requirements
- Web server (Apache/Nginx)
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Modern web browser
- Internet connection for SMS functionality

### Installation
1. Extract the eQueue files to your web server directory
2. Import the `database/equeue.sql` file into your MySQL database
3. Configure database connection in `config/config.php`
4. Set up SMS API credentials in the configuration file
5. Access the system through your web browser

### First Login
- **Default Admin Account**: username: `admin`, password: `admin123`
- Change the default password immediately after first login
- Create additional user accounts as needed

## Patient Registration

### Accessing Patient Registration
1. Log in as a Receptionist or Administrator
2. Navigate to the Patient Registration page
3. Fill in the patient information form

### Required Information
- **Personal Information**:
  - Full Name (First, Middle, Last)
  - Birthdate and Age
  - Gender
  - Civil Status
  - Contact Number (required for SMS)
  - Address

- **Visit Information**:
  - Reason for Visit
  - Parent/Guardian (if applicable)
  - Department Assignment
  - Preferred Staff/Doctor

### Optional Information
- Vital Signs (Blood Pressure, Temperature, etc.)
- Registration Date/Time (defaults to current time)

### Registration Process
1. Enter patient details
2. Select appropriate department and staff
3. Add vital signs if available
4. Click "Register Patient"
5. System assigns queue number and sends welcome SMS

## Queue Management

### Viewing Queues
Staff members can view queues for their assigned department through the dashboard. The interface shows:
- Queue number
- Patient name
- Current status
- Check-in time
- Assigned staff

### Patient Status Management
Patients progress through these statuses:
- **Waiting**: Patient has checked in and is waiting
- **In Consultation**: Patient is currently being seen
- **Done**: Consultation completed successfully
- **Cancelled**: Patient removed from queue
- **No Show**: Patient missed their turn

### Managing Patient Flow
1. **Start Consultation**: Click the consultation icon for the next patient
2. **Complete Consultation**: Click the checkmark when consultation is finished
3. **Remove Patient**: Use the trash icon to remove patients from queue
4. **View Details**: Click the eye icon to see complete patient information

### Queue Rules
- Only one patient can be "In Consultation" at a time per staff member
- Patients must complete consultation before the next patient can start
- SMS notifications are automatically sent based on queue position

## SMS Notifications

### Automatic Notifications
The system sends SMS notifications automatically for:
- **Welcome Message**: Sent upon patient registration
- **Proximity Alert**: Notifies patients when they're close to their turn
- **Your Turn**: Alerts patient when it's their turn
- **Missed Turn**: Notifies if patient misses their appointment

### Department-Specific Templates
Each department can have customized SMS templates. Default templates include:
- Welcome: "Hello {patient_name}! Your queue number is {queue_number} for {department_name} at {clinic_name}."
- Proximity: "Hi {patient_name}! You have {patients_ahead} patients ahead. Estimated wait: {estimated_wait}."
- Your Turn: "Hi {patient_name}! It's your turn now. Please proceed to the consultation room."

### Manual SMS Sending
Staff can send manual SMS notifications:
1. Go to the SMS page from the dashboard
2. Select patients to notify
3. Choose notification type
4. Send messages

### SMS Settings
- **Debounce Window**: Prevents duplicate SMS (default: 30 seconds)
- **Proximity Threshold**: Number of patients to notify ahead (default: 3)
- **Sender Name**: Configurable SMS sender identifier

## Reports and Analytics

### Available Reports
- **Queue History**: Complete log of patient movements
- **Department Performance**: Average wait times and consultation durations
- **Staff Performance**: Patient load and completion rates
- **SMS Logs**: All sent SMS messages and delivery status
- **Patient Statistics**: Registration trends and demographics

### Accessing Reports
1. Log in as Administrator
2. Navigate to the Reports section
3. Select report type and date range
4. Export reports as needed

### Key Metrics
- Average wait time per department
- Patient satisfaction (based on completion rates)
- Staff utilization
- SMS delivery success rate

## Admin Functions

### User Management
**Creating Users**:
1. Go to User Management section
2. Click "Add New Staff"
3. Fill in user details (name, username, email, role)
4. Assign department (for staff roles)
5. Set initial password

**Editing Users**:
1. Click the edit button next to any user
2. Modify information as needed
3. Save changes

**Deleting Users**:
1. Click the delete button next to the user
2. Confirm deletion (this action cannot be undone)

### SMS Template Management
1. Access SMS Templates from the admin dashboard
2. Select department
3. Choose template type (welcome, proximity, etc.)
4. Customize message content
5. Save template

### System Configuration
- Database settings
- SMS API configuration
- System timeouts and limits
- Security settings

### Audit Logs
The system maintains comprehensive audit logs for:
- User logins/logouts
- Patient status changes
- SMS sends
- User management actions

## Troubleshooting

### Common Issues

**SMS Not Sending**
- Check SMS API credentials in config.php
- Verify internet connection
- Check SMS logs for error messages
- Ensure phone numbers are in correct format (63XXXXXXXXXX)

**Cannot Access Dashboard**
- Verify user credentials
- Check user role permissions
- Clear browser cache
- Check database connection

**Queue Not Updating**
- Check internet connection
- Refresh the page
- Verify user permissions
- Check browser console for JavaScript errors

**Patient Information Not Saving**
- Ensure all required fields are filled
- Check database connection
- Verify user permissions

### Error Messages
- **"Invalid phone number"**: Phone number format is incorrect
- **"Patient not found"**: Patient ID doesn't exist in database
- **"Permission denied"**: User doesn't have required role
- **"Database connection failed"**: Check database configuration

### System Maintenance
- **Regular Backups**: Backup database daily
- **Log Rotation**: Clean old log files regularly
- **Performance Monitoring**: Monitor server resources
- **Software Updates**: Keep PHP and MySQL updated

## FAQ

### General Questions

**Q: How many departments can the system handle?**
A: The system can support unlimited departments, each with their own queue and staff assignments.

**Q: Can patients be transferred between departments?**
A: Yes, administrators can re-queue patients to different departments through the patient management interface.

**Q: How does the SMS system work?**
A: The system integrates with IPROG SMS API to send automated notifications. Messages are sent based on queue position and status changes.

**Q: Is the system mobile-friendly?**
A: Yes, the interface is fully responsive and works on tablets and smartphones.

### Technical Questions

**Q: What are the system requirements?**
A: PHP 8.0+, MySQL 5.7+, modern web browser, and internet connection for SMS functionality.

**Q: How secure is patient data?**
A: The system uses password hashing, role-based access control, and audit logging to ensure data security and compliance.

**Q: Can I customize SMS messages?**
A: Yes, administrators can create department-specific SMS templates with customizable variables.

**Q: How do I backup the system?**
A: Regular database backups should be performed. The system also logs all activities for audit purposes.

### User Management

**Q: How do I reset a user's password?**
A: Administrators can reset passwords through the User Management interface. Users can also use the forgot password feature.

**Q: Can staff work in multiple departments?**
A: Currently, staff are assigned to one department, but this can be changed by administrators.

**Q: What permissions do receptionists have?**
A: Receptionists can register patients, view basic information, but cannot modify patient status or access advanced features.

### Queue Management

**Q: What happens if a patient misses their turn?**
A: The system marks them as "no show" and sends an SMS notification. They can be re-queued at the reception desk.

**Q: Can I prioritize urgent patients?**
A: Yes, urgent patients can be moved to the front of the queue through the admin interface.

**Q: How does the system calculate wait times?**
A: Wait times are calculated based on department average consultation duration multiplied by the number of patients ahead.

---

## Support and Contact

For technical support or questions about the eQueue system, please contact your system administrator or IT department.

**Version**: 1.0
**Last Updated**: December 2025
**System**: eQueue Capstone Project
