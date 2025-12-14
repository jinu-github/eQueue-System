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
require_once '../app/models/Department.php';
require_once '../app/models/Patient.php';

$department_model = new Department($conn);
$patient_model = new Patient($conn);

// Check user role - only receptionists can access this page
$user_role = $_SESSION['role'] ?? 'queue-manager';
if ($user_role !== 'receptionist') {
    header("Location: dashboard.php");
    exit();
}

$departments = $department_model->get_all()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/components/patient_registration.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <style>
        /* Toast Notification Styles */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .toast {
            min-width: 300px;
            max-width: 400px;
            padding: 16px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease-out;
            position: relative;
            overflow: hidden;
        }

        .toast::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
        }

        .toast.success::before {
            background: #10b981;
        }

        .toast.error::before {
            background: #ef4444;
        }

        .toast.warning::before {
            background: #f59e0b;
        }

        .toast.info::before {
            background: #3b82f6;
        }

        .toast-icon {
            font-size: 24px;
            flex-shrink: 0;
        }

        .toast.success .toast-icon {
            color: #10b981;
        }

        .toast.error .toast-icon {
            color: #ef4444;
        }

        .toast.warning .toast-icon {
            color: #f59e0b;
        }

        .toast.info .toast-icon {
            color: #3b82f6;
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            font-size: 14px;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .toast-message {
            font-size: 13px;
            color: #6b7280;
            line-height: 1.4;
        }

        .toast-close {
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            font-size: 18px;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .toast-close:hover {
            background: #f3f4f6;
            color: #4b5563;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(400px);
                opacity: 0;
            }
        }

        .toast.hiding {
            animation: slideOut 0.3s ease-in forwards;
        }

        .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: currentColor;
            opacity: 0.3;
            animation: progress 5s linear forwards;
        }

        @keyframes progress {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }
    </style>
</head>
<body>
    <!-- Toast Container -->
    <div class="toast-container" id="toast-container"></div>

    <!-- User Actions - Top Right -->
    <div class="user-actions">
        <button class="btn-icon" onclick="window.location.href='receptionist_history.php'" title="History">
            <i class="fas fa-history"></i>
        </button>
        <button class="btn-icon" onclick="openLogoutModal()" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </button>
    </div>

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-icon">
            <i class="fas fa-clipboard-list"></i>
        </div>
        <h1>Patient Registration</h1>
    </div>

    <div class="container">
        <main>
            <div class="dashboard-layout">
                <!-- Registration Form -->
                <div class="form-container">
                    <div class="form-header">
                       <h2><i class="fas fa-user"></i> Register New Patient</h2>
                    </div>

                    <div class="form-body">
                        <form action="../app/controllers/PatientController.php" method="POST">
                            <input type="hidden" name="action" value="register">

                            <div class="grid">
                                <!-- Personal Information Section -->
                                <div class="section-title">Personal Information</div>

                                <div class="field">
                                    <label for="first_name">First Name <span class="required">*</span></label>
                                    <input type="text" id="first_name" name="first_name" required placeholder="First">
                                </div>

                                <div class="field">
                                    <label for="middle_name">Middle Name</label>
                                    <input type="text" id="middle_name" name="middle_name" placeholder="Middle">
                                </div>

                                <div class="field">
                                    <label for="last_name">Last Name <span class="required">*</span></label>
                                    <input type="text" id="last_name" name="last_name" required placeholder="Last">
                                </div>

                                <div class="field">
                                    <label for="birthdate">Birthdate <span class="required">*</span></label>
                                    <input type="date" id="birthdate" name="birthdate" required>
                                </div>

                                <div class="field">
                                    <label for="age">Age</label>
                                    <input type="number" id="age" name="age" readonly>
                                </div>

                                <div class="field">
                                    <label for="gender">Gender</label>
                                    <select id="gender" name="gender">
                                        <option value="" disabled selected>Select Gender</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="prefer not to say">Prefer not to say</option>
                                    </select>
                                </div>

                                <div class="field">
                                    <label for="civil_status">Civil Status</label>
                                    <select id="civil_status" name="civil_status">
                                        <option value="" disabled selected>Select Status</option>
                                        <option value="single">Single</option>
                                        <option value="married">Married</option>
                                        <option value="widow">Widow</option>
                                    </select>
                                </div>

                                <div class="field span-2">
                                    <label for="parent_guardian">Parent/Guardian</label>
                                    <input type="text" id="parent_guardian" name="parent_guardian" placeholder="If minor">
                                </div>

                                <!-- Contact Information Section -->
                                <div class="section-title">Contact Information</div>

                                <div class="field">
                                    <label for="contact_number">Contact Number</label>
                                    <input type="text" id="contact_number" name="contact_number" required placeholder="+63">
                                </div>

                                <div class="field span-2">
                                    <label for="address">Address</label>
                                    <textarea id="address" name="address" placeholder="Street, Barangay, City"></textarea>
                                </div>

                                <!-- Visit Information Section -->
                                <div class="section-title">Visit Information</div>

                                <div class="field">
                                    <label for="registration_datetime">Registration Date</label>
                                    <input type="datetime-local" id="registration_datetime" name="registration_datetime">
                                </div>

                                <div class="field span-2">
                                    <label for="reason_for_visit">Reason for Visit <span class="required">*</span></label>
                                    <select id="reason_for_visit" name="reason_for_visit" required>
                                        <option value="" disabled selected>Select Reason</option>
                                        <option value="Check-up">Check-up</option>
                                        <option value="Follow-up">Follow-up</option>
                                        <option value="Prescription">Prescription</option>
                                        <option value="Laboratory">Laboratory</option>
                                        <option value="Vaccination">Vaccination</option>
                                        <option value="Consultation">Consultation</option>
                                        <option value="Others">Others</option>
                                    </select>
                                </div>

                                <!-- Vital Signs Section -->
                                <div class="section-title">Vital Signs</div>

                                <div class="field">
                                    <label for="bp">Blood Pressure</label>
                                    <input type="text" id="bp" name="bp" placeholder="120/80">
                                </div>

                                <div class="field">
                                    <label for="temp">Temperature</label>
                                    <input type="text" id="temp" name="temp" placeholder="36.5°C">
                                </div>

                                <div class="field">
                                    <label for="cr_pr">Pulse Rate</label>
                                    <input type="text" id="cr_pr" name="cr_pr" placeholder="80 bpm">
                                </div>

                                <div class="field">
                                    <label for="rr">Respiratory Rate</label>
                                    <input type="text" id="rr" name="rr" placeholder="16/min">
                                </div>

                                <div class="field">
                                    <label for="wt">Weight</label>
                                    <input type="text" id="wt" name="wt" placeholder="70 kg">
                                </div>

                                <div class="field">
                                    <label for="o2sat">Oxygen Sat.</label>
                                    <input type="text" id="o2sat" name="o2sat" placeholder="98%">
                                </div>

                                <!-- Department Assignment Section -->
                                <div class="section-title">Department Assignment</div>

                                <div class="field">
                                    <label for="department_id">Department <span class="required">*</span></label>
                                    <select id="department_id" name="department_id" required>
                                        <option value="" disabled selected>Select Department</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field span-2">
                                    <label for="department_staff_id">Assign Staff</label>
                                    <select id="department_staff_id" name="department_staff_id" required>
                                        <option value="">Select Department First</option>
                                    </select>
                                </div>
                            </div>

                            <div class="button-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-user-plus"></i> Register Patient
                                </button>
                                <button type="reset" class="btn btn-secondary">
                                    <i class="fas fa-redo"></i> Clear Form
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Queue Overview Card -->
                <div class="queue-overview-card">
                    <div class="card-header">
                        <h3><i class="fas fa-users"></i> Current Queue</h3>
                        <button id="refresh-queue-btn" class="btn-sm" title="Refresh">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                    <div class="card-body" id="queue-overview-content">
                        <!-- Queue data will be loaded here -->
                    </div>
                    <div class="card-footer">
                        <small class="text-muted">Auto-refreshes every 5 seconds</small>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Logout Confirmation Modal -->
    <div id="logout-modal" class="logout-modal">
        <div class="logout-modal-content">
            <div class="logout-modal-header">
                <h2><i class="fas fa-sign-out-alt"></i> Confirm Logout</h2>
            </div>
            <div class="logout-modal-body">
                <p>Are you sure you want to logout?</p>
            </div>
            <div class="logout-modal-footer">
                <button id="confirm-logout" class="btn btn-danger">Yes, Logout</button>
                <button id="cancel-logout" class="btn btn-secondary">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        // Toast Notification Function
        function showToast(type, title, message, duration = 5000) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-exclamation-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle'
            };
            
            toast.innerHTML = `
                <i class="fas ${icons[type]} toast-icon"></i>
                <div class="toast-content">
                    <div class="toast-title">${title}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" onclick="closeToast(this)">
                    <i class="fas fa-times"></i>
                </button>
                <div class="toast-progress"></div>
            `;
            
            container.appendChild(toast);
            
            // Auto remove after duration
            setTimeout(() => {
                closeToast(toast.querySelector('.toast-close'));
            }, duration);
        }

        function closeToast(btn) {
            const toast = btn.closest('.toast');
            toast.classList.add('hiding');
            setTimeout(() => {
                toast.remove();
            }, 300);
        }

        // Check for URL parameters and show toast
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const message = urlParams.get('message');
            const error = urlParams.get('error');

            if (message) {
                showToast('success', 'Success!', decodeURIComponent(message));
                // Remove the parameter from URL without reloading
                const newUrl = window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
            }

            if (error) {
                showToast('error', 'Error!', decodeURIComponent(error));
                // Remove the parameter from URL without reloading
                const newUrl = window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
            }

            // Set max date for birthdate to today
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('birthdate').max = today;

            // Logout modal functionality
            document.getElementById('confirm-logout').addEventListener('click', function() {
                window.location.href = '../app/controllers/StaffController.php?action=logout';
            });

            document.getElementById('cancel-logout').addEventListener('click', function() {
                closeLogoutModal();
            });

            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                var modal = document.getElementById('logout-modal');
                if (event.target == modal) {
                    closeLogoutModal();
                }
            });
        });

        // Logout modal functionality
        function openLogoutModal() {
            document.getElementById('logout-modal').style.display = 'block';
        }

        function closeLogoutModal() {
            document.getElementById('logout-modal').style.display = 'none';
        }

        // Load department_staff based on department selection
        function loadDepartmentStaff(departmentId) {
            var departmentStaffSelect = $('#department_staff_id');

            if (departmentId) {
                // Show loading state
                departmentStaffSelect.html('<option value="">Loading staff...</option>');

                $.ajax({
                    url: 'get_department_staff.php',
                    type: 'GET',
                    data: { department_id: departmentId },
                    dataType: 'json',
                    success: function(staff) {
                        departmentStaffSelect.empty().append('<option value=""> Select Staff </option>');
                        $.each(staff, function(key, member) {
                            departmentStaffSelect.append('<option value="' + member.id + '">' + member.name + '</option>');
                        });
                    },
                    error: function() {
                        departmentStaffSelect.html('<option value="">Error loading staff</option>');
                        showToast('error', 'Error', 'Failed to load staff. Please check the connection.');
                    }
                });
            } else {
                departmentStaffSelect.empty().append('<option value=""> Select Department First </option>');
            }
        }

        // Handle department change
        $('#department_id').change(function() {
            var selectedDepartmentId = $(this).val();
            loadDepartmentStaff(selectedDepartmentId);
        });

        // Function to calculate age from birthdate
        function calculateAge(birthdate) {
            if (!birthdate) return '';
            const birth = new Date(birthdate);
            const today = new Date();
            let age = today.getFullYear() - birth.getFullYear();
            const monthDiff = today.getMonth() - birth.getMonth();
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
                age--;
            }
            return age;
        }

        // Calculate age on birthdate change
        $('#birthdate').change(function() {
            const birthdate = $(this).val();
            const age = calculateAge(birthdate);
            $('#age').val(age);
            updateParentGuardianField(age);
        });

        // Function to update Parent/Guardian field based on age
        function updateParentGuardianField(age) {
            const parentGuardianField = $('#parent_guardian');
            if (age <= 17) {
                parentGuardianField.prop('required', true);
                parentGuardianField.val('');
                parentGuardianField.attr('placeholder', 'Enter parent or guardian name (required)');
            } else if (age > 18) {
                parentGuardianField.prop('required', false);
                parentGuardianField.val('N/A');
                parentGuardianField.attr('placeholder', 'N/A (optional to enter parent/guardian name)');
            } else {
                // Age is 18
                parentGuardianField.prop('required', false);
                parentGuardianField.val('');
                parentGuardianField.attr('placeholder', 'Optional: Enter parent or guardian name');
            }
        }

        // Update Parent/Guardian field on age change
        $('#age').change(function() {
            const age = parseInt($(this).val());
            updateParentGuardianField(age);
        });

        // Auto-add °C to temperature field
        $('#temp').on('input', function() {
            let value = $(this).val();
            // Remove any existing °C and non-numeric characters except decimal point
            value = value.replace(/[^0-9.]/g, '');
            // If there's a valid number, add °C
            if (value && !isNaN(value)) {
                $(this).val(value + '°C');
            }
        });

        // Form validation on submit
        $('form[action*="PatientController.php"]').on('submit', function(e) {
            const age = parseInt($('#age').val());
            const parentGuardian = $('#parent_guardian').val().trim();
            if (age <= 17) {
                if (parentGuardian === '' || parentGuardian.toLowerCase() === 'n/a') {
                    e.preventDefault();
                    showToast('warning', 'Validation Error', 'Parent/Guardian name is required for patients 17 years or younger and cannot be "N/A".');
                    $('#parent_guardian').focus();
                    return false;
                }
            }
        });

        // Function to load queue overview
        function loadQueueOverview() {
            var contentDiv = $('#queue-overview-content');

            $.ajax({
                url: '../app/controllers/PatientController.php',
                type: 'GET',
                data: { action: 'get_all_queue_overview' },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.overview) {
                        contentDiv.empty();
                        response.overview.forEach(function(dept) {
                            var nextQueue = dept.next_queue || 'None';
                            var waitingCount = dept.waiting_count || 0;
                            var inConsultationCount = dept.in_consultation_count || 0;

                            var html = `
                                <div class="queue-dept-item" id="dept-${dept.id}">
                                    <div class="dept-name">${dept.name}</div>
                                    <div class="queue-stats">
                                        <div class="stat-item">
                                            <span class="stat-label">Next:</span>
                                            <span class="stat-value queue-number">${nextQueue}</span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-label">Waiting:</span>
                                            <span class="stat-value waiting-count">${waitingCount}</span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-label">In Consultation:</span>
                                            <span class="stat-value consultation-count">${inConsultationCount}</span>
                                        </div>
                                    </div>
                                </div>
                            `;
                            contentDiv.append(html);
                        });
                    } else {
                        contentDiv.html('<div class="no-data">No patients waiting</div>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading queue overview:', error);
                    contentDiv.html('<div class="error-message">Error loading queue data</div>');
                }
            });
        }

        // Manual refresh button
        $('#refresh-queue-btn').on('click', function() {
            var btn = $(this);
            var icon = btn.find('i');
            icon.addClass('fa-spin');
            btn.prop('disabled', true);

            loadQueueOverview();

            setTimeout(function() {
                icon.removeClass('fa-spin');
                btn.prop('disabled', false);
            }, 1000);
        });

        // Auto-refresh every 5 seconds
        setInterval(loadQueueOverview, 5000);

        // Load queue overview on page load
        loadQueueOverview();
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