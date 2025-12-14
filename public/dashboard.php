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

// Check user role
$user_role = $_SESSION['role'] ?? 'staff'; // Default to staff if not set

// Redirect receptionists to patient registration page
if ($user_role === 'receptionist') {
    header("Location: patient_registration.php");
    exit();
}

require_once '../config/config.php';
require_once '../app/models/Department.php';
require_once '../app/models/Patient.php';

$department_model = new Department($conn);
$patient_model = new Patient($conn);

$is_admin = ($user_role === 'admin');

// For staff, get only their assigned department; for admin, no departments needed
if ($is_admin) {
    $departments = []; // Admin doesn't manage specific departments
    $staff_department = null;
} else {
    $staff_department = $department_model->get_by_id($_SESSION['department_id']);
    $departments = [$staff_department]; // Make it an array for compatibility
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eQueue - Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/components/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <style>
        header { margin-bottom: 0.5rem; }
        .container { padding-top: 1rem; }
        main { padding-top: 1rem; }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-tachometer-alt"></i> eQueue - Dashboard</h1>
        <?php include 'includes/header_buttons.php'; ?>
    </header>
    <div class="container">
    
        <main>
            <!-- Admin User Management Section - Only show for admin -->
            <?php if ($is_admin): ?>
                <div class="admin-section">
                    <div class="section-header">
                        <h2><i class="fas fa-users-cog"></i> User Management</h2>
                    </div>

                    <!-- Add New Staff Button -->
                    <div class="admin-actions">
                        <button id="add-staff-btn" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add New Staff
                        </button>
                    </div>

                    <!-- Staff List Table -->
                    <div class="table-section">
                        <table id="staff-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Department</th>
                                    <th>Last Login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="staff-table-body">
                                <!-- Staff data will be loaded here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Patient Queues Section - Only show for staff -->
            <?php if (!$is_admin): ?>
                <div class="queue-sections">
                    <div class="section-header">
                        <h2 style="display: inline-block; margin-right: 15px;">Department Queues</h2>
                        <a href="sms.php" class="btn btn-info" style="display: inline-block;">
                            <i class="fas fa-comments"></i> Send SMS
                        </a>
                    </div>

                    <?php foreach ($departments as $dept): ?>
                        <div class="table-section">
                            <div class="table-header">
                                <h3 style="color: white;"><?php echo $dept['name']; ?></h3>
                            </div>

                            <table>
                                <thead>
                                    <tr>
                                        <th>Queue</th>
                                        <th>Patient Name</th>
                                        <th>Status</th>
                                        <th>Check-in Time</th>
                                        <th>Staff</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $patients = $patient_model->get_all_by_department($dept['id']);
                                    $has_patients = false;
                                    $previous_patient_completed = true; // First patient can always start
                                    while ($patient = $patients->fetch_assoc()):
                                        $has_patients = true;
                                    ?>
                                        <tr>
                                            <td>
                                                <span class="queue-number"><?php echo $patient['queue_number']; ?></span>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($patient_model->combineNames($patient['first_name'], $patient['middle_name'], $patient['last_name'])); ?></strong>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $patient['status'])); ?>">
                                                    <?php echo $patient['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('g:i A', strtotime($patient['check_in_time'])); ?></td>
                                            <td><?php echo htmlspecialchars($patient['department_staff_name'] ?? 'Not Assigned'); ?></td>
                                            <td>
                                                <div class="actions">
                                                    <button type="button" class="btn btn-secondary view-patient-btn" data-patient-id="<?php echo $patient['id']; ?>" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if($patient['status'] !== 'in consultation' && $previous_patient_completed): ?>
                                                        <a href="../app/controllers/PatientController.php?action=update_status&id=<?php echo $patient['id']; ?>&status=in consultation"
                                                        class="btn btn-warning" title="Start Consultation">
                                                            <img src="img/doctor-consultation.png" alt="Start Consultation" style="width: 16px; height: 16px;" />
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if($patient['status'] === 'in consultation'): ?>
                                                        <a href="../app/controllers/PatientController.php?action=update_status&id=<?php echo $patient['id']; ?>&status=done"
                                                        class="btn btn-success" title="Complete">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="#" class="btn btn-danger remove-patient" data-id="<?php echo $patient['id']; ?>" title="Remove">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php
                                        // Update for next patient: can start only if current patient is done
                                        $previous_patient_completed = ($patient['status'] === 'done');
                                    endwhile; ?>

                                    <?php if (!$has_patients): ?>
                                        <tr>
                                            <td colspan="6" class="text-center" style="color: #6b7280; padding: 2rem;">
                                                No patients in queue for this department
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>



    <!-- Modal for viewing patient summary (staff only) -->
    <div id="patient-form-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Patient Information Summary</h2>
                <span class="close-modal">&times;</span>
            </div>
            <div class="modal-body">
                <div id="patient-summary-content">
                    <!-- Patient summary will be populated here -->
                </div>
            </div>
        </div>
    </div>


<script>
    $(document).ready(function() {


        // Handle remove patient button clicks
        $(document).on('click', '.remove-patient', function(e) {
            e.preventDefault();

            var patientId = $(this).data('id');
            var patientRow = $(this).closest('tr');

            // Remove the row immediately
            patientRow.fadeOut(300, function() {
                $(this).remove();
                // Check if table is empty and show no patients message if needed
                var tbody = patientRow.closest('tbody');
                if (tbody.find('tr').length === 1 && tbody.find('tr').text().includes('No patients')) {
                    // Already has no patients message
                } else if (tbody.find('tr').length === 0) {
                    tbody.append('<tr><td colspan="6" class="text-center" style="color: #6b7280; padding: 2rem;">No patients in queue for this department</td></tr>');
                }
            });

            // Send AJAX request to delete from database
            $.ajax({
                url: '../app/controllers/PatientController.php',
                type: 'GET',
                data: {
                    action: 'delete',
                    id: patientId
                },
                dataType: 'json',
                success: function(response) {
                    if (!response.success) {
                        // If deletion failed, show error but row is already removed
                        alert('Failed to remove patient from database: ' + (response.message || 'Unknown error'));
                        console.log('Delete response:', response);
                        // Optionally, you could reload the page or add the row back
                        location.reload();
                    } else {
                        console.log('Patient deleted successfully');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error Details:', {
                        status: xhr.status,
                        statusText: xhr.statusText,
                        responseText: xhr.responseText,
                        readyState: xhr.readyState
                    });
                    alert('Error removing patient. Check console for details. Page will reload.');
                    location.reload();
                }
            });
        });





        // Modal functionality for staff to view patient summary
        // Use event delegation to handle dynamically created buttons
        $(document).on('click', '.view-patient-btn', function() {
            var patientId = $(this).data('patient-id');

            // Fetch specific patient data by ID
            $.ajax({
                url: '../app/controllers/PatientController.php',
                type: 'GET',
                data: {
                    action: 'get_patient_by_id',
                    id: patientId
                },
                dataType: 'json',
                success: function(patient) {
                    var summaryContent = $('#patient-summary-content');

                    if (patient) {
                        // Build patient summary HTML
                        var summaryHTML = `
                            <div class="patient-summary">
                                <div class="summary-section">
                                    <h3>Personal Information</h3>
                                    <div class="summary-grid">
                                        <div class="summary-item">
                                            <strong>Full Name:</strong> ${patient.first_name || 'N/A'} ${patient.middle_name || ''} ${patient.last_name || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Birthdate:</strong> ${patient.birthdate ? new Date(patient.birthdate).toLocaleDateString() : 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Age:</strong> ${patient.age || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Gender:</strong> ${patient.gender || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Civil Status:</strong> ${patient.civil_status || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Contact Number:</strong> ${patient.contact_number || 'N/A'}
                                        </div>
                                        <div class="summary-item full-width">
                                            <strong>Address:</strong> ${patient.address || 'N/A'}
                                        </div>
                                    </div>
                                </div>

                                <div class="summary-section">
                                    <h3>Visit Information</h3>
                                    <div class="summary-grid">
                                        <div class="summary-item">
                                            <strong>Department:</strong> ${patient.department_name || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Staff:</strong> ${patient.department_staff_name || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Reason for Visit:</strong> ${patient.reason_for_visit || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Parent/Guardian:</strong> ${patient.parent_guardian || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Registration Date:</strong> ${patient.registration_datetime ? new Date(patient.registration_datetime).toLocaleString() : 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Queue Number:</strong> ${patient.queue_number || 'N/A'}
                                        </div>
                                    </div>
                                </div>

                                <div class="summary-section">
                                    <h3>Vital Signs</h3>
                                    <div class="summary-grid">
                                        <div class="summary-item">
                                            <strong>BP:</strong> ${patient.latest_bp || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Temperature:</strong> ${patient.latest_temp || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>CR/PR:</strong> ${patient.latest_cr_pr || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>RR:</strong> ${patient.latest_rr || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>Weight:</strong> ${patient.latest_wt || 'N/A'}
                                        </div>
                                        <div class="summary-item">
                                            <strong>O2SAT:</strong> ${patient.latest_o2sat || 'N/A'}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;

                        summaryContent.html(summaryHTML);
                    } else {
                        summaryContent.html('<p class="no-patient">No patient information available for this department.</p>');
                    }
                    $('#patient-form-modal').show();
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching patient data:', error);
                    alert('Failed to load patient information. Please try again.');
                }
            });
        });

        $('.close-modal').on('click', function() {
            $('#patient-form-modal').hide();
        });

        // Close modal when clicking outside
        $(window).on('click', function(event) {
            if (event.target == $('#patient-form-modal')[0]) {
                $('#patient-form-modal').hide();
            }
        });

        // Admin functionality - Load staff data
        <?php if ($is_admin): ?>

        function loadStaffData() {
            $.ajax({
                url: '../app/controllers/StaffController.php',
                type: 'GET',
                data: { action: 'get_all_staff' },
                dataType: 'json',
                success: function(staff) {
                    var tbody = $('#staff-table-body');
                    tbody.empty();

                    if (staff && staff.length > 0) {
                        $.each(staff, function(index, member) {
                            var lastLogin = member.last_login ? new Date(member.last_login).toLocaleString() : 'Never';
                            var departmentName = member.department_name || 'N/A';

                            var row = `
                                <tr>
                                    <td>${member.name}</td>
                                    <td>${member.username}</td>
                                    <td><span class="role-badge role-${member.role}">${member.role}</span></td>
                                    <td>${departmentName}</td>
                                    <td>${lastLogin}</td>
                                    <td>
                                        <div class="actions">
                                            <button class="btn btn-secondary edit-staff" data-id="${member.id}">Edit</button>
                                            <button class="btn btn-danger delete-staff" data-id="${member.id}">Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                            tbody.append(row);
                        });
                    } else {
                        tbody.append('<tr><td colspan="6" class="text-center" style="color: #6b7280; padding: 2rem;">No staff members found</td></tr>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading staff data:', error);
                    $('#staff-table-body').html('<tr><td colspan="6" class="text-center" style="color: #dc3545; padding: 2rem;">Error loading staff data</td></tr>');
                }
            });
        }

        // Load staff data on page load
        loadStaffData();

        // Handle add staff button
        $('#add-staff-btn').on('click', function() {
            // Redirect to staff registration page or show modal
            window.location.href = 'register.php?type=staff';
        });

        // Handle edit staff button
        $(document).on('click', '.edit-staff', function() {
            var staffId = $(this).data('id');
            window.location.href = 'edit_staff.php?id=' + staffId;
        });

        // Handle delete staff button
        $(document).on('click', '.delete-staff', function() {
            var staffId = $(this).data('id');

            if (confirm('Are you sure you want to delete this staff member? This action cannot be undone.')) {
                $.ajax({
                    url: '../app/controllers/StaffController.php',
                    type: 'POST',
                    data: {
                        action: 'delete',
                        id: staffId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('Staff member deleted successfully');
                            loadStaffData(); // Reload the staff list
                        } else {
                            alert('Failed to delete staff member: ' + (response.message || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error deleting staff:', error);
                        alert('Error deleting staff member. Please try again.');
                    }
                });
            }
        });
        <?php endif; ?>



        // Auto-refresh queue data every 3 seconds for staff
        <?php if (!$is_admin): ?>
        function refreshQueueData() {
            $('.table-section').each(function() {
                var tableSection = $(this);
                var departmentId = tableSection.find('.reset-queue-btn').data('department-id');
                var tbody = tableSection.find('tbody');

                if (departmentId) {
                    $.ajax({
                        url: '../app/controllers/PatientController.php',
                        type: 'GET',
                        data: {
                            action: 'get_queue_data',
                            department_id: departmentId
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success && response.patients) {
                                tbody.empty();
                                var hasPatients = false;

                                response.patients.forEach(function(patient, index) {
                                    hasPatients = true;
                                    var previousPatientCompleted = (index === 0) ? true : (response.patients[index - 1].status === 'done');

                                    var row = `
                                        <tr>
                                            <td>
                                                <span class="queue-number">${patient.queue_number}</span>
                                            </td>
                                            <td>
                                                <strong>${patient.first_name || ''} ${patient.middle_name || ''} ${patient.last_name || ''}</strong>
                                            </td>
                                            <td>
                                                <span class="status-badge status-${patient.status.toLowerCase().replace(' ', '-')}">
                                                    ${patient.status}
                                                </span>
                                            </td>
                                            <td>${new Date(patient.check_in_time).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true })}</td>
                                            <td>${patient.department_staff_name || 'Not Assigned'}</td>
                                            <td>
                                                <div class="actions">
                                                    <button type="button" class="btn btn-secondary view-patient-btn" data-patient-id="${patient.id}"><strong>View</strong></button>
                                                    <a href="edit_patient.php?id=${patient.id}" class="btn btn-secondary">Edit</a>
                                                    ${patient.status !== 'in consultation' && previousPatientCompleted ? `<a href="../app/controllers/PatientController.php?action=update_status&id=${patient.id}&status=in consultation" class="btn btn-warning"><img src="img/line.png" alt="Start Consultation" /></a>` : ''}
                                                    ${patient.status === 'in consultation' ? `<a href="../app/controllers/PatientController.php?action=update_status&id=${patient.id}&status=done" class="btn btn-success">Complete</a>` : ''}
                                                    <a href="#" class="btn btn-danger remove-patient" data-id="${patient.id}">Remove</a>
                                                </div>
                                            </td>
                                        </tr>
                                    `;
                                    tbody.append(row);
                                });

                                if (!hasPatients) {
                                    tbody.append('<tr><td colspan="6" class="text-center" style="color: #6b7280; padding: 2rem;">No patients in queue for this department</td></tr>');
                                }
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Error refreshing queue data:', error);
                        }
                    });
                }
            });
        }

        // Refresh queue data every 3 seconds
        setInterval(refreshQueueData, 3000);
        <?php endif; ?>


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
