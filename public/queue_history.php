<?php
session_start();

// Prevent browser from caching or showing this page from history
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Redirect if not logged in
if (!isset($_SESSION['staff_id'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

require_once '../config/config.php';
require_once '../app/models/QueueHistory.php';
require_once '../app/models/Department.php';

$queue_history_model = new QueueHistory($conn);
$department_model = new Department($conn);

// Get filter parameters
$department_id = $_GET['department'] ?? null;
$date_from = $_GET['date_from'] ?? null;
$date_to = $_GET['date_to'] ?? null;

// Get staff's department
$staff_department_id = $_SESSION['department_id'] ?? null;

// Get grouped activities based on filters and staff's department
if ($department_id) {
    // If a specific department is selected, check if staff can access it
    if ($staff_department_id && $department_id != $staff_department_id) {
        // Staff can only view their own department's history
        $grouped_activities = $queue_history_model->get_grouped_activities($staff_department_id);
    } else {
        $grouped_activities = $queue_history_model->get_grouped_activities($department_id);
    }
} else {
    // No department filter, show only staff's department
    if ($staff_department_id) {
        $grouped_activities = $queue_history_model->get_grouped_activities($staff_department_id);
    } else {
        $grouped_activities = $queue_history_model->get_grouped_activities();
    }
}

$departments = $department_model->get_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue History - eQueue</title>
    <link rel="stylesheet" href="css/components/queuehistory.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <!-- Removed duplicate Modal styles since modal is included in header_buttons.php -->
</head>
<body>
    <header>
        <h1>Queue History</h1>
        <?php include 'includes/header_buttons.php'; ?>
    </header>
    <div class="container">
        <main>
            <!-- Filters Section -->
            <div class="form-section">
                <h2>Filter Activities</h2>
                <form method="GET" action="queue_history.php" class="filter-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="department">Department</label>
                            <?php
                            $staff_dept_name = '';
                            if ($staff_department_id) {
                                $departments->data_seek(0);
                                while ($dept = $departments->fetch_assoc()) {
                                    if ($dept['id'] == $staff_department_id) {
                                        $staff_dept_name = htmlspecialchars($dept['name']);
                                        break;
                                    }
                                }
                            }
                            ?>
                            <input type="text" value="<?php echo $staff_dept_name ?: 'All Departments'; ?>" readonly style="background: #f3f4f6; cursor: not-allowed;">
                        </div>
                        <div class="form-group">
                            <label for="date_from">From Date</label>
                            <input type="date" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="form-group">
                            <label for="date_to">To Date</label>
                            <input type="date" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                        </div>
                    </div>
                    <div class="flex justify-between items-center mt-4">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="queue_history.php" class="btn btn-secondary">Clear Filters</a>
                    </div>
                </form>
            </div>

            <!-- Activities Table -->
            <div class="table-section">
                <div class="table-header" style="padding: 1rem 2rem; margin-bottom: 1rem;">
                    <h2 style="color: white; font-weight: bold; border-bottom: none; padding-bottom: 0;">All Queue History</h2>
                </div>

                <div class="table-actions" style="padding: 0 1rem; margin-bottom: 1rem;">
                    <button id="delete-selected" class="btn btn-danger" disabled>Remove Selected</button>
                    <button id="clear-all" class="btn btn-danger">Clear All History</button>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="select-all"></th>
                            <th>Patient</th>
                            <th>Check-in Time</th>
                            <th>Department</th>
                            <th>Staff</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $has_activities = false;
                        foreach ($grouped_activities as $patient_group):
                            $has_activities = true;
                            $patient_id = $patient_group['patient_id'];
                            $patient_name = htmlspecialchars($patient_group['patient_name'] ?? 'N/A');
                            $check_in_time = $patient_group['patient_check_in_time'] ? date('g:i A', strtotime($patient_group['patient_check_in_time'])) : 'N/A';
                            $department_name = htmlspecialchars($patient_group['department_name']);
                            $staff_name = htmlspecialchars($patient_group['department_staff_name'] ?? 'Not Assigned');
                            $actions = $patient_group['actions'];

                            // Check if patient has any 'removed' or 'cancelled' action
                            $has_removed_or_cancelled = false;
                            foreach ($actions as $action) {
                                if ($action['action'] == 'removed' || ($action['action'] == 'status_changed' && $action['new_status'] == 'cancelled')) {
                                    $has_removed_or_cancelled = true;
                                    break;
                                }
                            }
                        ?>
                            <tr>
                                <td><input type="checkbox" class="patient-checkbox" value="<?php echo $patient_id; ?>"></td>
                                <td><strong><?php echo $patient_name; ?></strong></td>
                                <td><?php echo $check_in_time; ?></td>
                                <td><?php echo $department_name; ?></td>
                                <td><?php echo $staff_name; ?></td>
                                <td>
                                    <details class="action-details">
                                        <summary class="action-summary">View Actions (<?php echo count($actions); ?>)</summary>
                                        <div class="action-list">
                                            <?php foreach ($actions as $action): ?>
                                                <div class="action-item">
                                                    <span class="action-time"><?php echo date('M j, Y g:i A', strtotime($action['created_at'])); ?></span>
                                                    <span class="action-badge <?php
                                                        $action_display = '';
                                                        $action_class = '';
                                                        if ($action['action'] == 'registered') {
                                                            $action_display = 'Registered';
                                                            $action_class = 'action-registered';
                                                        } elseif ($action['action'] == 'status_changed') {
                                                            if ($action['new_status'] == 'in consultation') {
                                                                $action_display = 'Started';
                                                                $action_class = 'action-started';
                                                            } elseif ($action['new_status'] == 'done') {
                                                                $action_display = 'Completed';
                                                                $action_class = 'action-completed';
                                                            } elseif ($action['new_status'] == 'cancelled') {
                                                                $action_display = 'Cancelled';
                                                                $action_class = 'action-cancelled';
                                                            } elseif ($action['new_status'] == 'no show') {
                                                                $action_display = 'No Show';
                                                                $action_class = 'action-no-show';
                                                            } else {
                                                                $action_display = 'Status Changed';
                                                                $action_class = 'action-status-changed';
                                                            }
                                                        } elseif ($action['action'] == 'removed') {
                                                            $action_display = 'Cancelled';
                                                            $action_class = 'action-cancelled';
                                                        } elseif ($action['action'] == 'requeued') {
                                                            $action_display = 'Requeued';
                                                            $action_class = 'action-requeued';
                                                        } else {
                                                            $action_display = ucwords(str_replace('_', ' ', $action['action']));
                                                            $action_class = 'action-' . strtolower(str_replace(' ', '-', $action['action']));
                                                        }
                                                        echo $action_class;
                                                    ?>">
                                                        <?php echo htmlspecialchars($action_display); ?>
                                                    </span>
                                                    <span class="action-dept"><?php echo htmlspecialchars($action['department_name']); ?></span>
                                                    <?php // Removed requeue button as requested ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$has_activities): ?>
                            <tr>
                                <td colspan="6" class="text-center" style="color: #6b7280; padding: 2rem;">
                                    No queue history found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('select-all');
            const checkboxes = document.querySelectorAll('.patient-checkbox');
            const deleteSelectedBtn = document.getElementById('delete-selected');
            const clearAllBtn = document.getElementById('clear-all');

            // Select all functionality
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                deleteSelectedBtn.disabled = !this.checked;
            });

            // Individual checkbox change
            checkboxes.forEach(cb => {
                cb.addEventListener('change', function() {
                    const checkedCount = document.querySelectorAll('.patient-checkbox:checked').length;
                    selectAll.checked = checkedCount === checkboxes.length;
                    deleteSelectedBtn.disabled = checkedCount === 0;
                });
            });

            // Delete selected - Note: This now deletes entire patient history groups
            deleteSelectedBtn.addEventListener('click', function() {
                const selectedIds = Array.from(checkboxes)
                    .filter(cb => cb.checked)
                    .map(cb => cb.value)
                    .join(',');

                if (selectedIds && confirm('Are you sure you want to delete the selected patient history groups? This will remove all history entries for these patients.')) {
                    fetch('../app/controllers/PatientController.php?action=delete_history&ids=' + selectedIds, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to delete selected history.');
                        }
                    })
                    .catch(error => {
                        alert('An error occurred while deleting.');
                    });
                }
            });

            // Clear all
            clearAllBtn.addEventListener('click', function() {
                if (confirm('Are you sure you want to clear all history? This action cannot be undone.')) {
                    fetch('../app/controllers/PatientController.php?action=clear_history', {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to clear history.');
                        }
                    })
                    .catch(error => {
                        alert('An error occurred while clearing history.');
                    });
                }
            });
        });
    </script>

<script>
window.addEventListener("pageshow", function(event) {
    if (event.persisted) {
        // If page was loaded from bfcache, force reload
        window.location.reload();
    }
});
</script>
</body>
</html>
