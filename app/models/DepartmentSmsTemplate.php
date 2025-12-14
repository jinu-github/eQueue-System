<?php
/**
 * Department SMS Template Model
 * Handles department-specific SMS message templates
 */
class DepartmentSmsTemplate {
    private $conn;
    private $table_name = "department_sms_templates";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get SMS template for a specific department and template type
     */
    public function get_template($department_id, $template_type) {
        $query = "SELECT message_template FROM " . $this->table_name . "
                  WHERE department_id = ? AND template_type = ? AND is_active = 1
                  LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("is", $department_id, $template_type);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['message_template'];
        }

        return null; // No custom template found
    }

    /**
     * Get all templates for a department
     */
    public function get_department_templates($department_id) {
        $query = "SELECT * FROM " . $this->table_name . "
                  WHERE department_id = ?
                  ORDER BY template_type";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $department_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    /**
     * Create or update a template
     */
    public function save_template($department_id, $template_type, $message_template) {
        // Check if template already exists
        $existing = $this->get_template($department_id, $template_type);

        if ($existing !== null) {
            // Update existing template
            $query = "UPDATE " . $this->table_name . "
                      SET message_template = ?, is_active = 1
                      WHERE department_id = ? AND template_type = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("sis", $message_template, $department_id, $template_type);
        } else {
            // Create new template
            $query = "INSERT INTO " . $this->table_name . "
                      (department_id, template_type, message_template, is_active)
                      VALUES (?, ?, ?, 1)";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iss", $department_id, $template_type, $message_template);
        }

        return $stmt->execute();
    }

    /**
     * Delete a template (set inactive)
     */
    public function delete_template($department_id, $template_type) {
        $query = "UPDATE " . $this->table_name . "
                  SET is_active = 0
                  WHERE department_id = ? AND template_type = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("is", $department_id, $template_type);
        return $stmt->execute();
    }

    /**
     * Get all active templates grouped by department
     */
    public function get_all_active_templates() {
        $query = "SELECT dst.*, d.name as department_name
                  FROM " . $this->table_name . " dst
                  JOIN departments d ON dst.department_id = d.id
                  WHERE dst.is_active = 1
                  ORDER BY d.name, dst.template_type";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->get_result();
    }

    /**
     * Replace template variables with actual values
     */
    public function replace_template_variables($template, $variables) {
        $replacements = [
            '{patient_name}' => $variables['patient_name'] ?? '',
            '{queue_number}' => $variables['queue_number'] ?? '',
            '{patients_ahead}' => $variables['patients_ahead'] ?? '',
            '{department_name}' => $variables['department_name'] ?? '',
            '{clinic_name}' => $variables['clinic_name'] ?? CLINIC_NAME,
            '{estimated_wait}' => $variables['estimated_wait'] ?? ''
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
}
?>
