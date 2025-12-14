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

// Check if user is admin
$user_role = $_SESSION['role'] ?? 'staff';
if ($user_role !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

require_once '../config/config.php';
require_once '../app/models/Department.php';
require_once '../app/models/DepartmentSmsTemplate.php';

$department_model = new Department($conn);
$template_model = new DepartmentSmsTemplate($conn);

// Define available template types
$template_types = [
    'queue_status' => 'Queue Status Update',
    'your_turn' => 'Your Turn Notification'
];

// Handle form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $templates = $_POST['templates'] ?? [];

    $success_count = 0;
    $error_count = 0;

    foreach ($templates as $department_id => $dept_templates) {
        foreach ($dept_templates as $template_type => $message_template) {
            $message_template = trim($message_template);

            if (!empty($message_template)) {
                if ($template_model->save_template($department_id, $template_type, $message_template)) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            } else {
                // If empty, delete the template
                $template_model->delete_template($department_id, $template_type);
                $success_count++;
            }
        }
    }

    if ($success_count > 0) {
        $message = "Templates updated successfully.";
        $message_type = 'success';
    }
    if ($error_count > 0) {
        $message .= " {$error_count} template(s) failed to update.";
        $message_type = $message_type == 'success' ? 'warning' : 'error';
    }
}

// Get all departments
$departments = $department_model->get_all();

// Get all active templates
$all_templates = $template_model->get_all_active_templates();

// Organize templates by department and type
$templates_by_dept = [];
while ($template = $all_templates->fetch_assoc()) {
    $templates_by_dept[$template['department_id']][$template['template_type']] = $template['message_template'];
}

// Reset departments result pointer
$departments->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - SMS Templates - eQueue</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        header { margin-bottom: 0.5rem; }
        .container { padding-top: 1rem; }
        main { padding-top: 1rem; }

        .template-section {
            margin-bottom: 2rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 1rem;
        }

        .template-section h3 {
            margin-bottom: 1rem;
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 0.5rem;
        }

        .template-form {
            display: grid;
            gap: 1rem;
        }

        .template-item {
            display: flex;
            flex-direction: column;
        }

        .template-item label {
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #555;
        }

        .template-item textarea {
            padding: 0.75rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-family: inherit;
            resize: vertical;
            min-height: 80px;
        }

        .template-item textarea:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }

        .template-variables {
            font-size: 0.875rem;
            color: #666;
            margin-top: 0.25rem;
        }

        .template-variables strong {
            color: #007bff;
        }

        .form-actions {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #ddd;
        }

        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
    </style>
</head>
<body>
    <header>
        <div style="display: flex; align-items: center; width: 100%;">
            <h1><i class="fa-solid fa-comments"></i> eQueue - Admin SMS Templates</h1>
            <div style="margin-left: auto; margin-right: 2rem;">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </div>
        <?php include 'includes/header_buttons.php'; ?>
    </header>
    <div class="container">
        <main>
            <?php if(!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="template-form">
                <?php while ($department = $departments->fetch_assoc()): ?>
                    <div class="template-section">
                        <h3><?php echo htmlspecialchars($department['name']); ?> Department</h3>

                        <?php foreach ($template_types as $type => $label): ?>
                            <div class="template-item">
                                <label for="template_<?php echo $department['id']; ?>_<?php echo $type; ?>">
                                    <?php echo htmlspecialchars($label); ?>
                                </label>
                                <textarea
                                    id="template_<?php echo $department['id']; ?>_<?php echo $type; ?>"
                                    name="templates[<?php echo $department['id']; ?>][<?php echo $type; ?>]"
                                    placeholder="Enter SMS template message..."
                                ><?php echo htmlspecialchars($templates_by_dept[$department['id']][$type] ?? ''); ?></textarea>
                                <div class="template-variables">
                                    <strong>Available variables:</strong> {patient_name}, {queue_number}, {patients_ahead}, {department_name}, {clinic_name}, {estimated_wait}
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endwhile; ?>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save All Templates
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
        window.addEventListener("pageshow", function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>
