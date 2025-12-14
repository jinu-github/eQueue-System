# Update Automated SMS Notifications - Department-Specific Waiting-Time Logic

## Database Changes
- [x] Add `average_duration_minutes` field to departments table (default 15)
- [x] Run database migration to add the column

## Model Updates
- [x] Update Department.php to include get_average_duration method

## Service Updates
- [x] Modify SmsService.php proximity notification to calculate waiting_time_estimate = patients_ahead * department_average_duration
- [x] Update templates to use {estimated_wait} placeholder
- [x] Add debounce window (10-30 seconds) to prevent duplicate SMS
- [x] Add comprehensive logging for SMS sends with department_id, sender_id, recipient_id, template_id, timestamp, result

## Controller Updates
- [x] Update PatientController.php to trigger SMS when patient starts consultation (status → 'in consultation')
- [x] Update PatientController.php to trigger SMS when consultation ends (status → 'completed'/'done')

## Configuration Updates
- [x] Add SMS_DEBOUNCE_WINDOW constant to config.php
- [x] Update DEFAULT_PROXIMITY_TEMPLATE to include {estimated_wait}

## Testing
- [x] Test SMS triggers for consultation start/end
- [x] Test department-specific wait time calculations
- [x] Test debounce window functionality
- [x] Test logging functionality
- [x] Fix SMS logic: patients with 0 ahead get "your turn now" instead of proximity notification

# Admin Dashboard Updates
- [x] Remove audit logs section from admin dashboard (dashboard.php)
- [x] Update JavaScript comments and remove audit logs loading functionality
- [x] Fix edit and delete buttons functionality in admin dashboard
