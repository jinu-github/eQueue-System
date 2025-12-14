<?php
/**
 * SMS Service for eQueue System
 * Using IPROG SMS API
 */
class SmsService {
    private $api_token;
    private $api_url;
    private $sender_name;
    private $clinic_name;
    private $debug_mode;
    private $conn;

    public function __construct($db = null, $debug = false) {
        $this->api_token = IPROG_API_TOKEN;
        $this->api_url = IPROG_API_URL;
        $this->sender_name = SMS_SENDER_NAME;
        $this->clinic_name = CLINIC_NAME;
        $this->debug_mode = $debug;
        $this->conn = $db;
    }

    /**
     * Core SMS sending function
     */
    public function send_sms($phone_number, $message) {
        try {
            // Normalize phone number to 63XXXXXXXXXX format
            $normalized_number = $this->normalize_phone_number($phone_number);
            
            if (!$normalized_number) {
                $this->log_error("Invalid phone number format: $phone_number");
                return false;
            }

            // Prepare API request data
            // Using temporary sender name due to IPROG SMS system update
            $post_data = [
                'api_token' => $this->api_token,
                'message' => $message,
                'phone_number' => $normalized_number,
                'sender_name' => 'Ka Prets'  // Temporary sender name - Nov 30, 2025
            ];

            $this->log_debug("Sending SMS", [
                'to' => $normalized_number,
                'message' => $message,
                'sender' => 'Ka Prets'  // Temporary
            ]);

            // Initialize cURL
            $ch = curl_init($this->api_url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($post_data),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => false, // Disable SSL verification for testing
                CURLOPT_SSL_VERIFYHOST => false, // Disable SSL host verification for testing
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/x-www-form-urlencoded'
                ]
            ]);

            // Execute request
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);

            // Check for cURL errors
            if ($response === false) {
                $this->log_error("cURL Error: $curl_error");
                return false;
            }

            $this->log_debug("API Response", [
                'http_code' => $http_code,
                'response' => $response
            ]);

            // Check HTTP status
            if ($http_code !== 200) {
                $this->log_error("HTTP Error $http_code: $response");
                return false;
            }

            // Parse JSON response
            $response_data = json_decode($response, true);
            
            // Check if message was sent successfully
            if ($response_data && isset($response_data['status'])) {
                if ($response_data['status'] == 200 || $response_data['status'] == 'success') {
                    $this->log_debug("SMS sent successfully to $normalized_number");
                    return true;
                }
            }

            // If we got here, something went wrong
            $this->log_error("SMS failed: " . $response);
            return false;

        } catch (Exception $e) {
            $this->log_error("Exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Normalize phone number to 63XXXXXXXXXX format
     */
    private function normalize_phone_number($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Handle different formats
        if (strlen($phone) == 11 && substr($phone, 0, 1) == '0') {
            // 09171234567 -> 639171234567
            return '63' . substr($phone, 1);
        } elseif (strlen($phone) == 10) {
            // 9171234567 -> 639171234567
            return '63' . $phone;
        } elseif (strlen($phone) == 12 && substr($phone, 0, 2) == '63') {
            // 639171234567 -> 639171234567
            return $phone;
        }
        
        // Invalid format
        return false;
    }



    /**
     * Test SMS functionality
     */
    public function test_sms($test_number) {
        $message = "Test SMS from {$this->clinic_name} eQueue System. If you received this, SMS is working correctly!";
        return $this->send_sms($test_number, $message);
    }

    /**
     * Welcome message when patient checks in
     */
    public function send_welcome_message($patient_name, $phone_number, $queue_number, $department_name) {
        $message = "Hello {$patient_name}! Your queue number is {$queue_number} for {$department_name} at {$this->clinic_name}. We'll send you updates about your position.";
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Queue status update
     */
    public function send_queue_status_update($patient_name, $phone_number, $queue_number, $patients_ahead, $department_id = null) {
        if ($patients_ahead == 0) {
            $message = "Hi {$patient_name}! You're NEXT in line. Please prepare to proceed to the consultation area.";
        } elseif ($patients_ahead == 1) {
            $message = "Hi {$patient_name}! Your turn is coming soon. 1 patient ahead of you. Please be ready.";
        } else {
            $message = "Queue Update: {$patients_ahead} patients ahead of you (Queue #{$queue_number}).";
        }

        return $this->send_sms($phone_number, $message);
    }

    /**
     * Notify it's patient's turn
     */
    public function send_your_turn_notification($patient_name, $phone_number, $queue_number, $room_number = null) {
        if ($room_number) {
            $message = "Hi {$patient_name}! It's your turn now (Queue #{$queue_number}). Please proceed to Room {$room_number}.";
        } else {
            $message = "Hi {$patient_name}! It's your turn now (Queue #{$queue_number}). Please proceed to the consultation room.";
        }
        
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Notify next patient (almost their turn)
     */
    public function notify_next_patient($patient_name, $phone_number, $queue_number, $department_name, $department_id = null) {
        $message = "Hi {$patient_name}! You're NEXT in line for {$department_name} (Queue #{$queue_number}).";
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Missed turn notification
     */
    public function send_missed_turn_notification($patient_name, $phone_number, $queue_number) {
        $message = "Hi {$patient_name}, you missed your turn for Queue #{$queue_number}. Please check in at the reception desk to be re-queued.";
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Called but not present
     */
    public function send_called_but_not_present($patient_name, $phone_number, $queue_number) {
        $message = "Hi {$patient_name}, we called Queue #{$queue_number} but you weren't present. Please approach the counter immediately.";
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Appointment reminder
     */
    public function send_appointment_reminder($patient_name, $phone_number, $doctor_name, $appointment_date, $appointment_time) {
        $message = "Reminder: Hi {$patient_name}, you have an appointment with Dr. {$doctor_name} on {$appointment_date} at {$appointment_time} at {$this->clinic_name}.";
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Same-day consultation reminder
     */
    public function send_consultation_reminder($patient_name, $phone_number, $doctor_name, $appointment_time) {
        $message = "Hi {$patient_name}, your consultation with Dr. {$doctor_name} is scheduled for {$appointment_time} today at {$this->clinic_name}.";
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Generate queue status message for templates
     */
    public function generate_queue_status_message($patient_name, $queue_number, $patients_ahead, $department_id = null) {
        if ($patients_ahead == 0) {
            return "Hi {$patient_name}! You're NEXT in line. Please prepare to proceed to the consultation area.";
        } elseif ($patients_ahead == 1) {
            return "Hi {$patient_name}! Your turn is coming soon. 1 patient ahead of you. Please be ready.";
        } else {
           return "Hi {$patient_name}! You have {$patients_ahead} patients ahead of you. Your queue number is {$queue_number}. Please standby for your turn.";
        }
    }

    /**
     * Generate your turn message for templates
     */
    public function generate_your_turn_message($patient_name, $queue_number) {
        return "Hi {$patient_name}! It's your turn now. Please proceed to the consultation room. Your queue number is {$queue_number}.";
    }

    /**
     * Send department-specific welcome message
     */
    public function send_department_welcome_message($patient_name, $phone_number, $queue_number, $department_id, $department_name) {
        // Try to get department-specific template first
        $template = $this->get_department_template($department_id, 'welcome');

        if (!$template) {
            // Fallback to default template
            $template = DEFAULT_WELCOME_TEMPLATE;
        }

        // Replace variables
        $variables = [
            'patient_name' => $patient_name,
            'queue_number' => $queue_number,
            'department_name' => $department_name
        ];

        $message = $this->replace_template_variables($template, $variables);
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Send department-specific proximity notification
     */
    public function send_department_proximity_notification($patient_name, $phone_number, $queue_number, $patients_ahead, $department_id, $department_name, $patient_id = null) {
        // Try to get department-specific template first
        $template = $this->get_department_template($department_id, 'proximity');

        if (!$template) {
            // Fallback to default template
            $template = DEFAULT_PROXIMITY_TEMPLATE;
        }

        // Get fixed wait time text based on department
        $estimated_wait = $this->get_department_wait_time_text($department_id);

        // Replace variables
        $variables = [
            'patient_name' => $patient_name,
            'queue_number' => $queue_number,
            'patients_ahead' => $patients_ahead,
            'department_name' => $department_name,
            'estimated_wait' => $estimated_wait
        ];

        $message = $this->replace_template_variables($template, $variables);
        return $this->send_sms($phone_number, $message);
    }

    /**
     * Debug logging
     */
    private function log_debug($title, $data = []) {
        if (!$this->debug_mode && !DEVELOPMENT_MODE) {
            return;
        }
        
        $log_message = "[SMS DEBUG] $title";
        if (!empty($data)) {
            $log_message .= " - " . json_encode($data);
        }
        error_log($log_message);
    }

    /**
     * Get department-specific template or fallback to default
     */
    private function get_department_template($department_id, $template_type) {
        if (!$this->conn) {
            return null;
        }

        require_once '../models/DepartmentSmsTemplate.php';
        $template_model = new DepartmentSmsTemplate($this->conn);
        return $template_model->get_template($department_id, $template_type);
    }

    /**
     * Replace template variables with actual values
     */
    private function replace_template_variables($template, $variables) {
        $replacements = [
            '{patient_name}' => $variables['patient_name'] ?? '',
            '{queue_number}' => $variables['queue_number'] ?? '',
            '{patients_ahead}' => $variables['patients_ahead'] ?? '',
            '{department_name}' => $variables['department_name'] ?? '',
            '{clinic_name}' => $variables['clinic_name'] ?? $this->clinic_name,
            '{estimated_wait}' => $variables['estimated_wait'] ?? ''
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Get department wait time text based on average duration and patients ahead
     */
    private function get_department_wait_time_text($department_id) {
        require_once '../models/Department.php';
        $department = new Department($this->conn);
        $avg_duration = $department->get_average_duration($department_id);

        if ($avg_duration < 60) {
            return "approx {$avg_duration} mins";
        } else {
            $hours = floor($avg_duration / 60);
            $remaining_minutes = $avg_duration % 60;
            if ($remaining_minutes == 0) {
                return "approx {$hours} hour(s)";
            } else {
                return "approx {$hours} hour(s) {$remaining_minutes} mins";
            }
        }
    }

    /**
     * Format wait time for display
     */
    private function format_wait_time($minutes) {
        if ($minutes < 60) {
            return "approx {$minutes} mins";
        } else {
            $hours = floor($minutes / 60);
            $remaining_minutes = $minutes % 60;
            if ($remaining_minutes == 0) {
                return "approx {$hours} hour(s)";
            } else {
                return "approx {$hours} hour(s) {$remaining_minutes} mins";
            }
        }
    }

    /**
     * Log SMS send activity
     */
    public function log_sms_send($department_id, $sender_id, $recipient_id, $template_id, $result) {
        if (!$this->conn) {
            return;
        }

        $query = "INSERT INTO sms_log (department_id, sender_id, recipient_id, template_id, result, created_at)
                  VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iiiis", $department_id, $sender_id, $recipient_id, $template_id, $result);
        $stmt->execute();
    }

    /**
     * Check if SMS was sent recently to prevent duplicates
     */
    public function check_recent_sms($patient_id, $template_type, $window_seconds = SMS_DEBOUNCE_WINDOW) {
        if (!$this->conn) {
            return false;
        }

        $query = "SELECT COUNT(*) as count FROM sms_log
                  WHERE recipient_id = ? AND template_id = ?
                  AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("isi", $patient_id, $template_type, $window_seconds);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        return $result['count'] > 0;
    }



    /**
     * Error logging
     */
    private function log_error($message) {
        error_log("[SMS ERROR] $message");
    }
}
?>