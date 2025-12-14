<?php
// Script to handle next patient notifications and no-show checks
// This script should be run periodically via a scheduled task (Windows Task Scheduler)

require_once '../../config/config.php';
require_once '../models/Patient.php';
require_once '../models/Department.php';
require_once '../models/QueueHistory.php';
require_once '../services/SmsService.php';

// Initialize models and services
$patient_model = new Patient($conn);
$department_model = new Department($conn);
$queue_history_model = new QueueHistory($conn);
$sms_service = new SmsService();

// Log file for tracking notifications
$log_file = __DIR__ . '/next_patient_notifications.log';

// Function to log messages
function log_message($message) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $message\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

// Function to get notified patients who haven't shown up within 5 minutes
function get_no_show_notified_patients() {
    global $conn;
    $query = "SELECT p.*, d.name as department_name
              FROM patients p
              LEFT JOIN departments d ON p.department_id = d.id
              WHERE p.status = 'waiting'
              AND p.check_in_time <= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
              AND p.created_at >= DATE_SUB(NOW(), INTERVAL " . (AVG_WAIT_TIME + 5) . " MINUTE)";

    $result = $conn->query($query);
    $patients = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $patients[] = $row;
        }
    }
    return $patients;
}

// Function to mark patient as no-show and notify next
function handle_no_show($patient) {
    global $patient_model, $queue_history_model, $sms_service;

    // Update patient status to 'no show'
    $patient_model->update_status($patient['id'], 'no show');

    // Log the status change
    $queue_history_model->log_activity(
        $patient['id'],
        'status_changed',
        'waiting',
        'no show',
        $patient['department_id'],
        $patient['department_staff_id'],
        null
    );

    // Send missed turn notification
    $patient_name = $patient_model->combineNames($patient['first_name'], $patient['middle_name'], $patient['last_name']);
    $sms_service->send_missed_turn_notification($patient_name, $patient['contact_number'], $patient['queue_number']);

    log_message("Patient {$patient_name} (ID: {$patient['id']}) marked as no-show and notified");

    // Now notify the new next patient
    notify_next_patient_in_department($patient['department_id']);
}

// Function to notify next patient in a specific department
function notify_next_patient_in_department($department_id) {
    global $patient_model, $department_model, $sms_service;

    $next_patient = $patient_model->get_next_patient($department_id);
    if ($next_patient) {
        $department = $department_model->get_by_id($department_id);
        $patient_name = $patient_model->combineNames($next_patient['first_name'], $next_patient['middle_name'], $next_patient['last_name']);

        // Send notification
        $result = $sms_service->notify_next_patient(
            $patient_name,
            $next_patient['contact_number'],
            $next_patient['queue_number'],
            $department['name']
        );

        if ($result) {
            log_message("Notified next patient: {$patient_name} (Queue: {$next_patient['queue_number']}) in {$department['name']}");
        } else {
            log_message("Failed to notify next patient: {$patient_name} (Queue: {$next_patient['queue_number']}) in {$department['name']}");
        }
    } else {
        log_message("No next patient found in department ID: {$department_id}");
    }
}

// Main execution
log_message("Starting next patient notification check");

// Step 1: Check for no-show patients who were notified but didn't show within 5 minutes
$no_show_patients = get_no_show_notified_patients();
foreach ($no_show_patients as $patient) {
    handle_no_show($patient);
}

// Step 2: Notify next patients in all departments (only if no one is currently notified)
$departments = $department_model->get_all()->fetch_all(MYSQLI_ASSOC);
foreach ($departments as $dept) {
    // Check if there's already a notified patient in this department
    $query = "SELECT COUNT(*) as count FROM patients
              WHERE department_id = ? AND status = 'waiting'
              AND check_in_time > DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $dept['id']);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result['count'] == 0) {
        // No recently notified patient, so notify the next one
        notify_next_patient_in_department($dept['id']);
    }
}

log_message("Next patient notification check completed");
echo "Next patient notification check completed.\n";
?>
