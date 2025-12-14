<?php
class Department {
    private $conn;
    private $table_name = "departments";

    public $id;
    public $name;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function get_all() {
        $query = "SELECT * FROM " . $this->table_name;
        $result = $this->conn->query($query);
        return $result;
    }

    public function get_by_id($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function get_staff_by_department($department_id) {
        $query = "SELECT id, name
                  FROM department_staff
                  WHERE department_id = ?
                  ORDER BY name";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $department_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result;
    }

    public function get_average_duration($department_id) {
        $query = "SELECT average_duration_minutes FROM " . $this->table_name . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $department_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row ? $row['average_duration_minutes'] : 15; // Default to 15 minutes if not found
    }
}
?>