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
require_once '../app/models/Patient.php';
require_once '../app/models/Department.php';
require_once '../app/services/SmsService.php';

$patient_model = new Patient($conn);
$department_model = new Department($conn);

// Get staff's department
$staff_department_id = $_SESSION['department_id'] ?? null;

// Get patients only from staff's department
$patients = $staff_department_id ? $patient_model->get_all_by_department($staff_department_id) : null;
$departments = $department_model->get_all();

// Handle SMS sending and patient removal
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'remove_patients') {
        $removed_ids = $_POST['removed_ids'] ?? [];
        if (!isset($_SESSION['removed_patients'])) {
            $_SESSION['removed_patients'] = [];
        }
        $_SESSION['removed_patients'] = array_unique(array_merge($_SESSION['removed_patients'], $removed_ids));
        echo json_encode(['success' => true]);
        exit();
    }

    if ($action == 'send_sms') {
        $patient_ids = $_POST['patient_ids'] ?? [];
        $custom_message = trim($_POST['message']);
        $recipient_type = $_POST['recipient_type'];

        if (empty($custom_message)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a message to send.']);
            exit();
        } elseif (empty($patient_ids)) {
            echo json_encode(['success' => false, 'message' => 'Please select at least one patient.']);
            exit();
        } else {
            $sms_service = new SmsService();
            $sent_count = 0;
            $failed_count = 0;

            foreach ($patient_ids as $patient_id) {
                $patient = $patient_model->get_by_id($patient_id);
                if ($patient && $sms_service->send_sms($patient['contact_number'], $custom_message)) {
                    $sent_count++;
                } else {
                    $failed_count++;
                }
            }

            if ($sent_count > 0) {
                echo json_encode(['success' => true, 'message' => "SMS sent successfully to {$sent_count} patient(s)." . ($failed_count > 0 ? " {$failed_count} message(s) failed to send." : "")]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to send SMS messages.']);
            }
            exit();
        }
    }

    if ($action == 'generate_template') {
        $template_type = $_POST['template_type'];
        $patient_ids = $_POST['patient_ids'] ?? [];

        if (empty($patient_ids)) {
            echo json_encode(['success' => false, 'message' => 'No patients selected.']);
            exit();
        }

        $messages = [];
        $sms_service = new SmsService();

        foreach ($patient_ids as $patient_id) {
            $patient = $patient_model->get_by_id($patient_id);
            if ($patient) {
                $patient_name = $patient_model->combineNames($patient['first_name'], $patient['middle_name'], $patient['last_name']);

                if ($template_type == 'queue_status') {
                    // Calculate patients ahead in queue
                    $patients_ahead = $patient_model->get_patients_ahead_count($patient_id, $patient['department_id']);
                    $message = $sms_service->generate_queue_status_message($patient_name, $patient['queue_number'], $patients_ahead);
                } elseif ($template_type == 'your_turn') {
                    $message = $sms_service->generate_your_turn_message($patient_name, $patient['queue_number']);
                }

                $messages[] = $message;
            }
        }

        echo json_encode(['success' => true, 'messages' => $messages]);
        exit();
    }

    if ($action == 'send_template_sms') {
        $template_type = $_POST['template_type'];
        $patient_ids = $_POST['patient_ids'] ?? [];

        if (empty($patient_ids)) {
            echo json_encode(['success' => false, 'message' => 'No patients selected.']);
            exit();
        }

        $sms_service = new SmsService();
        $sent_count = 0;
        $failed_count = 0;

        foreach ($patient_ids as $patient_id) {
            $patient = $patient_model->get_by_id($patient_id);
            if ($patient) {
                $patient_name = $patient_model->combineNames($patient['first_name'], $patient['middle_name'], $patient['last_name']);

                if ($template_type == 'queue_status') {
                    // Calculate patients ahead in queue
                    $patients_ahead = $patient_model->get_patients_ahead_count($patient_id, $patient['department_id']);
                    $message = $sms_service->generate_queue_status_message($patient_name, $patient['queue_number'], $patients_ahead);
                } elseif ($template_type == 'your_turn') {
                    $message = $sms_service->generate_your_turn_message($patient_name, $patient['queue_number']);
                }

                if ($sms_service->send_sms($patient['contact_number'], $message)) {
                    $sent_count++;
                } else {
                    $failed_count++;
                }
            } else {
                $failed_count++;
            }
        }

        if ($sent_count > 0) {
            echo json_encode(['success' => true, 'message' => "Template SMS sent successfully to {$sent_count} patient(s)." . ($failed_count > 0 ? " {$failed_count} message(s) failed to send." : "")]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send template SMS messages.']);
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send SMS - eQueue</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="css/components/sms.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <style>
        header { margin-bottom: 0.5rem; }
        .container { padding-top: 1rem; }
        main { padding-top: 1rem; }
        
        .template-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .template-buttons .btn {
            text-align: left;
            padding: 0.75rem 1rem;
            white-space: normal;
            height: auto;
            line-height: 1.4;
        }
        
        .template-buttons .btn i {
            margin-right: 0.5rem;
        }
        
        .form-section {
            margin-bottom: 1.5rem;
        }
        
        .form-section h3 {
            margin-bottom: 0.75rem;
            color: #333;
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fa-solid fa-comments"></i> eQueue - Send SMS</h1>
        <?php include 'includes/header_buttons.php'; ?>
    </header>
    <div class="container">
        <main>

            <div style="margin-bottom: 1rem; text-align: right;">
                <a href="sms_manual.php" class="btn btn-info">
                    <i class="fas fa-book"></i> SMS Manual
                </a>
            </div>

            <div class="form-section">
                <h2>Send Manual SMS Messages</h2>

                <?php if(!empty($message)): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="controls">
                    <div class="selection-controls">
                        <button class="btn btn-primary" onclick="selectAll()">Select All</button>
                        <button class="btn btn-secondary" onclick="unselectAll()">Unselect All</button>
                        <span class="selected-count">Selected: <strong id="selectedCount">0</strong></span>
                    </div>
                </div>

                <div class="table-container">
                    <table id="patientTable">
                        <thead>
                            <tr>
                                <th class="checkbox-cell">
                                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleAll()">
                                </th>
                                <th>Patient Name</th>
                                <th>Queue Number</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody id="patientTableBody">
                            <?php
                            if ($patients && $patients->num_rows > 0) {
                                $patients->data_seek(0); // Reset pointer
                                while ($patient = $patients->fetch_assoc()):
                            ?>
                                <tr>
                                    <td class="checkbox-cell">
                                        <input type="checkbox" class="patient-checkbox" value="<?php echo $patient['id']; ?>" onchange="updateSelectedCount()">
                                    </td>
                                    <td><?php echo htmlspecialchars($patient_model->combineNames($patient['first_name'], $patient['middle_name'], $patient['last_name'])); ?></td>
                                    <td>#<?php echo htmlspecialchars($patient['queue_number']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['contact_number']); ?></td>
                                </tr>
                            <?php 
                                endwhile;
                            } else {
                            ?>
                                <tr>
                                    <td colspan="4" style="text-align: center;">No patients found</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="message-section" id="messageSection">
                    <div class="message-header">
                        <h3>📨 Compose Message</h3>
                    </div>
                    <textarea id="messageText" placeholder="Type your message here or select a template above..."></textarea>
                    <div style="display: flex; gap: 10px; margin-top: 15px;">
                        <button class="btn btn-success" onclick="sendMessages()">Send to Selected Patients</button>
                        <button class="btn btn-secondary" onclick="clearMessage()">Clear Message</button>
                    </div>
                </div>
            </div>

            <!-- Quick Message Templates -->
            <div class="form-section">
                <h3>Quick Message Templates</h3>
                <div class="template-buttons">
                    <button type="button" class="btn btn-secondary" onclick="useTemplate('queue_status')">
                        <i class="fas fa-info-circle"></i> Queue Status Update (Dynamic)
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="useTemplate('your_turn')">
                        <i class="fas fa-bell"></i> Your Turn Notification (Dynamic)
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="useTemplate('Medicare Community Hospital: You missed your turn. Please check in at reception to be re-queued.')">
                        <i class="fas fa-exclamation-triangle"></i> Missed Turn Notice
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="useTemplate('Medicare Community Hospital: Please arrive 15 minutes before your scheduled appointment time.')">
                        <i class="fas fa-calendar-check"></i> Appointment Reminder
                    </button>
                </div>
            </div>

        </main>
    </div>

    <script>
    // Store the current template type globally
    var currentTemplateType = null;

    $(document).ready(function() {
        updateSelectedCount();
    });

    function selectAll() {
        document.querySelectorAll('.patient-checkbox').forEach(function(checkbox) {
            checkbox.checked = true;
        });
        updateSelectedCount();
    }

    function unselectAll() {
        document.querySelectorAll('.patient-checkbox').forEach(function(checkbox) {
            checkbox.checked = false;
        });
        updateSelectedCount();
    }

    function toggleAll() {
        var selectAllCheckbox = document.getElementById('selectAllCheckbox');
        var checkboxes = document.querySelectorAll('.patient-checkbox');
        checkboxes.forEach(function(checkbox) {
            checkbox.checked = selectAllCheckbox.checked;
        });
        updateSelectedCount();
    }

    function updateSelectedCount() {
        var selectedCount = document.querySelectorAll('.patient-checkbox:checked').length;
        document.getElementById('selectedCount').textContent = selectedCount;
    }

    function useTemplate(templateType) {
        var selectedPatients = document.querySelectorAll('.patient-checkbox:checked');
        var patientIds = [];
        
        selectedPatients.forEach(function(checkbox) {
            patientIds.push(checkbox.value);
        });

        if (patientIds.length === 0) {
            alert('Please select at least one patient first.');
            return;
        }

        // For simple static templates, use the old method
        if (typeof templateType === 'string' && !['queue_status', 'your_turn'].includes(templateType)) {
            document.getElementById('messageText').value = templateType;
            currentTemplateType = null; // Reset template type
            showMessageSection();
            return;
        }

        // Store the template type for later use
        currentTemplateType = templateType;

        // For dynamic templates, generate preview
        $.post('sms.php', {
            action: 'generate_template',
            template_type: templateType,
            patient_ids: patientIds
        }, function(response) {
            var data = JSON.parse(response);
            if (data.success) {
                // Show preview of first message with count
                var preview = data.messages[0];
                if (data.messages.length > 1) {
                    preview += '\n\n... and ' + (data.messages.length - 1) + ' more personalized message(s)';
                }
                document.getElementById('messageText').value = preview;
                showMessageSection();
            } else {
                alert('Failed to generate template: ' + data.message);
            }
        }).fail(function() {
            alert('Error generating template.');
        });
    }

    function showMessageSection() {
        var messageSection = document.getElementById('messageSection');
        if (messageSection.style.display === 'none' || messageSection.style.display === '') {
            messageSection.style.display = 'block';
        }
        messageSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        document.getElementById('messageText').focus();
    }

    function clearMessage() {
        document.getElementById('messageText').value = '';
        currentTemplateType = null; // Reset template type
    }

    function sendMessages() {
        var selectedPatients = document.querySelectorAll('.patient-checkbox:checked');
        var patientIds = [];
        selectedPatients.forEach(function(checkbox) {
            patientIds.push(checkbox.value);
        });

        var message = document.getElementById('messageText').value.trim();

        if (patientIds.length === 0) {
            alert('Please select at least one patient.');
            return;
        }

        if (message === '') {
            alert('Please enter a message.');
            return;
        }

        // Check if this is a template message by using the stored template type
        var isTemplateMessage = currentTemplateType !== null;

        var action = isTemplateMessage ? 'send_template_sms' : 'send_sms';
        var postData = {
            action: action,
            patient_ids: patientIds,
            recipient_type: 'selected'
        };

        if (isTemplateMessage) {
            postData.template_type = currentTemplateType;
        } else {
            postData.message = message;
        }

        $.post('sms.php', postData, function(response) {
            var data = JSON.parse(response);
            if (data.success) {
                showAlert(data.message, 'success');
                document.getElementById('messageText').value = '';
                currentTemplateType = null; // Reset after sending
                unselectAll();
            } else {
                showAlert('Failed to send messages: ' + data.message, 'error');
            }
        }).fail(function() {
            showAlert('Error sending messages.', 'error');
        });
    }

    function showAlert(message, type) {
        var alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-' + type;
        alertDiv.innerHTML = message;
        alertDiv.style.position = 'fixed';
        alertDiv.style.top = '50%';
        alertDiv.style.left = '50%';
        alertDiv.style.transform = 'translate(-50%, -50%)';
        alertDiv.style.zIndex = '9999';
        alertDiv.style.maxWidth = '400px';
        alertDiv.style.textAlign = 'center';

        document.body.appendChild(alertDiv);

        // Remove alert after 3 seconds
        setTimeout(function() {
            if (alertDiv.parentNode) {
                alertDiv.parentNode.removeChild(alertDiv);
            }
        }, 3000);
    }

    window.addEventListener("pageshow", function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
    </script>
</body>
</html>