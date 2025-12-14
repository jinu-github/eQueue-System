<?php
// Script to send SMS reminders to patients who are 3-5 positions away in queue
// This script should be run periodically via a scheduled task (Windows Task Scheduler)

require_once '../../config/config.php';
require_once '../models/Patient.php';
require_once '../models/Department.php';
require_once '../services/SmsService.php';

// Initialize models
$patient_model = new Patient($conn);
$department_model = new Department($conn);
$sms_service = new SmsService();

// Get all departments
$departments = $department_model->get_all();

$reminders_sent = 0;

while ($department = $departments->fetch_assoc()) {
    $department_id = $department['id'];

    // Get patients who are 3-5 positions away from being next
    $almost_next_patients = $patient_model->get_almost_next_patients($department_id, 5);

    // Find the next patient (position 1)
    $next_patient = $patient_model->get_next_patient($department_id);

    if ($next_patient) {
        $next_queue_number = $next_patient['queue_number'];

        // Send reminders to patients 3-5 positions away
        foreach ($almost_next_patients as $patient) {
            $patients_ahead = $patient_model->get_patients_ahead_count($patient['id'], $department_id);

            // Only send if exactly 3-5 patients ahead (positions 3-5)
            if ($patients_ahead >= 3 && $patients_ahead <= 5) {
                $patient_name = $patient_model->combineNames($patient['first_name'], $patient['middle_name'], $patient['last_name']);

                // Send queue status update SMS
                if ($sms_service->send_queue_status_update($patient_name, $patient['contact_number'], $patient['queue_number'], $patients_ahead)) {
                    $reminders_sent++;
                    error_log("Queue reminder sent to patient {$patient['id']} - {$patients_ahead} patients ahead");
                } else {
                    error_log("Failed to send queue reminder to patient {$patient['id']}");
                }
            }
        }
    }
}

// Log the result
$log_message = date('Y-m-d H:i:s') . " - Queue reminders completed. Sent $reminders_sent reminders.\n";
file_put_contents('queue_reminders_log.txt', $log_message, FILE_APPEND);

// Optional: Output to console for debugging
echo "Queue reminders completed. Sent $reminders_sent reminders.\n";

?>
