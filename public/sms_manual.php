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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Manual - eQueue</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        header { margin-bottom: 0.5rem; }
        .container { padding-top: 1rem; }
        main { padding-top: 1rem; }
        .manual-section { margin-bottom: 2rem; }
        .manual-section h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 0.5rem; }
        .manual-section h3 { color: #555; margin-top: 1.5rem; }
        .manual-section ul { margin-left: 1rem; }
        .manual-section li { margin-bottom: 0.5rem; }
        .highlight { background-color: #f8f9fa; padding: 1rem; border-left: 4px solid #007bff; margin: 1rem 0; }
        .feature-box { background-color: #e7f3ff; padding: 1rem; border-radius: 8px; margin: 1rem 0; border-left: 4px solid #0066cc; }
        .feature-box h4 { color: #0066cc; margin-top: 0; }
        .faq-item { margin-bottom: 1rem; }
        .faq-question { font-weight: bold; color: #007bff; }
        .faq-answer { margin-left: 1rem; }
        .new-badge { 
            background-color: #28a745; 
            color: white; 
            padding: 0.2rem 0.5rem; 
            border-radius: 4px; 
            font-size: 0.8rem; 
            margin-left: 0.5rem;
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fa-solid fa-book"></i> eQueue - SMS Manual</h1>
        <?php include 'includes/header_buttons.php'; ?>
    </header>
    <div class="container">
        <main>
            <div class="manual-section">
                <h2><i class="fas fa-info-circle"></i> SMS System Overview</h2>
                <p>The eQueue SMS system provides both manual and automated messaging capabilities to keep patients informed about their queue status and appointments. This manual explains how to use both features effectively.</p>
            </div>

            <div class="manual-section">
                <h2><i class="fas fa-hand-paper"></i> Manual SMS Feature <span class="new-badge">UPDATED</span></h2>
                <p>The manual SMS feature allows staff to send custom messages to selected patients directly from the SMS page. The system now includes advanced dynamic template capabilities for personalized messaging.</p>

                <h3>How to Send Manual SMS:</h3>
                <ol>
                    <li>Navigate to the SMS page from the main menu.</li>
                    <li>Select patients from the table by checking the checkboxes.</li>
                    <li>Use the "Select All" or "Unselect All" buttons for convenience.</li>
                    <li>Compose your message in the text area or choose from predefined templates.</li>
                    <li>Click "Send to Selected Patients" to deliver the messages.</li>
                </ol>

                <div class="highlight">
                    <strong>Available Templates:</strong>
                    <ul>
                        <li><strong>Queue Status Update</strong> <span class="new-badge">DYNAMIC</span> - Automatically calculates each patient's position</li>
                        <li><strong>Your Turn Notification</strong> <span class="new-badge">DYNAMIC</span> - Includes patient's queue number</li>
                        <li><strong>Missed Turn Notice</strong> - Standard template</li>
                        <li><strong>Appointment Reminder</strong> - Standard template</li>
                    </ul>
                </div>

                <h3><i class="fas fa-star"></i> New Dynamic Features</h3>
                
                <div class="feature-box">
                    <h4><i class="fas fa-magic"></i> 1. Dynamic Template Generation</h4>
                    <p>The system now generates personalized messages for each selected patient based on their real-time queue position and information.</p>
                    <ul>
                        <li><strong>How it works:</strong> When you select a dynamic template (Queue Status Update or Your Turn Notification), the system automatically generates a unique message for each patient.</li>
                        <li><strong>Personalization includes:</strong>
                            <ul>
                                <li>Patient's full name</li>
                                <li>Current queue number</li>
                                <li>Number of patients ahead in line</li>
                                <li>Estimated wait time (based on queue position)</li>
                            </ul>
                        </li>
                        <li><strong>Example:</strong> If you select 3 patients, the system creates 3 unique messages:
                            <ul>
                                <li>Patient A (Queue #5, 3 ahead): "Queue Update: 3 patients ahead of you (Queue #5)..."</li>
                                <li>Patient B (Queue #8, 6 ahead): "Queue Update: 6 patients ahead of you (Queue #8)..."</li>
                                <li>Patient C (Queue #2, 0 ahead): "Hi Patient C! You're NEXT in line..."</li>
                            </ul>
                        </li>
                    </ul>
                </div>

                <div class="feature-box">
                    <h4><i class="fas fa-eye"></i> 2. Smart Preview System</h4>
                    <p>Before sending dynamic templates, the system shows you a preview of what will be sent.</p>
                    <ul>
                        <li><strong>Preview Display:</strong> Shows the first generated message as a sample</li>
                        <li><strong>Multi-patient Indicator:</strong> If multiple patients are selected, displays "... and X more personalized message(s)"</li>
                        <li><strong>Edit Before Sending:</strong> You can review the preview and make adjustments if needed</li>
                        <li><strong>Automatic Detection:</strong> The system automatically recognizes whether you're sending a dynamic or static template</li>
                    </ul>
                    <div class="highlight">
                        <strong>Example Preview:</strong><br>
                        "Hi John Doe! Your turn is coming soon. 2 patients ahead of you. Please be ready.<br>
                        <em>... and 4 more personalized message(s)</em>"
                    </div>
                </div>

                <div class="feature-box">
                    <h4><i class="fas fa-calculator"></i> 3. Real-time Queue Calculations</h4>
                    <p>The system calculates accurate queue positions in real-time based on current department status.</p>
                    <ul>
                        <li><strong>What is calculated:</strong>
                            <ul>
                                <li>Number of patients with "waiting" status ahead of the selected patient</li>
                                <li>Only counts patients in the same department</li>
                                <li>Filters for today's date (queue resets daily)</li>
                                <li>Excludes patients with "done", "cancelled", or "in consultation" status</li>
                            </ul>
                        </li>
                        <li><strong>Smart Messaging:</strong>
                            <ul>
                                <li>0 patients ahead: "You're NEXT in line. Please prepare..."</li>
                                <li>1 patient ahead: "Your turn is coming soon. 1 patient ahead..."</li>
                                <li>2+ patients ahead: "Queue Update: X patients ahead. Estimated wait: Y minutes..."</li>
                            </ul>
                        </li>
                        <li><strong>Department-Specific:</strong> Queue calculations are isolated by department, ensuring accurate position information</li>
                        <li><strong>Always Current:</strong> Calculations happen at the moment you click the template, ensuring the most up-to-date information</li>
                    </ul>
                </div>

                <h3><i class="fas fa-lightbulb"></i> Best Practices for Dynamic Templates</h3>
                <ol>
                    <li><strong>Select patients carefully:</strong> Dynamic templates work best when selecting patients from the same department</li>
                    <li><strong>Review the preview:</strong> Always check the preview before sending to ensure accuracy</li>
                    <li><strong>Timing matters:</strong> Send queue status updates when positions have recently changed for maximum relevance</li>
                    <li><strong>Mix templates:</strong> Use dynamic templates for time-sensitive updates and static templates for general announcements</li>
                </ol>
            </div>

            <div class="manual-section">
                <h2><i class="fas fa-robot"></i> Automated SMS System</h2>
                <p>The automated SMS system sends timely notifications to patients based on their queue status and appointment schedules. These messages are triggered automatically by the system.</p>

                <h3>Types of Automated SMS:</h3>

                <h4>1. Welcome Message</h4>
                <p>Sent when a patient checks in at reception.</p>
                <div class="highlight">
                    <strong>Example:</strong> "Hello [Patient Name]! Your queue number is [Number] for [Department] at [Clinic Name]. We'll send you updates about your position."
                </div>

                <h4>2. Queue Status Update</h4>
                <p>Sent periodically to inform patients of their position in the queue.</p>
                <div class="highlight">
                    <strong>Examples:</strong>
                    <ul>
                        <li>"You're NEXT in line. Please prepare to proceed to the consultation area."</li>
                        <li>"Your turn is coming soon. 1 patient ahead of you. Please be ready."</li>
                        <li>"Queue Update: [X] patients ahead of you. Estimated wait: [Time] minutes."</li>
                    </ul>
                </div>

                <h4>3. Your Turn Notification</h4>
                <p>Sent when it's the patient's turn to be seen.</p>
                <div class="highlight">
                    <strong>Example:</strong> "Hi [Patient Name]! It's your turn now (Queue #[Number]). Please proceed to Room [Number]."
                </div>

                <h4>4. Next Patient Notification</h4>
                <p>Sent to the patient who is next in line.</p>
                <div class="highlight">
                    <strong>Example:</strong> "Hi [Patient Name]! You're NEXT in line for [Department] (Queue #[Number]). Estimated wait: [Time] minutes."
                </div>

                <h4>5. Missed Turn Notification</h4>
                <p>Sent when a patient misses their turn.</p>
                <div class="highlight">
                    <strong>Example:</strong> "Hi [Patient Name], you missed your turn for Queue #[Number]. Please check in at the reception desk to be re-queued."
                </div>

                <h4>6. Called But Not Present</h4>
                <p>Sent when a patient's number is called but they are not present.</p>
                <div class="highlight">
                    <strong>Example:</strong> "Hi [Patient Name], we called Queue #[Number] but you weren't present. Please approach the counter immediately."
                </div>

                <h4>7. Appointment Reminder</h4>
                <p>Sent to remind patients of upcoming appointments.</p>
                <div class="highlight">
                    <strong>Example:</strong> "Reminder: Hi [Patient Name], you have an appointment with Dr. [Name] on [Date] at [Time] at [Clinic Name]."
                </div>

                <h4>8. Same-Day Consultation Reminder</h4>
                <p>Sent for same-day appointments.</p>
                <div class="highlight">
                    <strong>Example:</strong> "Hi [Patient Name], your consultation with Dr. [Name] is scheduled for [Time] today at [Clinic Name]."
                </div>
            </div>

            <div class="manual-section">
                <h2><i class="fas fa-cogs"></i> How Automated SMS Works</h2>
                <p>The automated SMS system is powered by background scripts that monitor queue activity and patient status.</p>

                <h3>Key Components:</h3>
                <ul>
                    <li><strong>SmsService:</strong> Handles all SMS sending through the IPROG SMS API.</li>
                    <li><strong>Queue Scripts:</strong> Monitor patient positions and trigger appropriate notifications.</li>
                    <li><strong>Dynamic Queue Calculator:</strong> <span class="new-badge">NEW</span> Real-time calculation of patient positions for accurate updates.</li>
                    <li><strong>Phone Number Normalization:</strong> Automatically formats phone numbers to ensure delivery.</li>
                    <li><strong>Error Handling:</strong> Logs failed messages and provides feedback.</li>
                </ul>

                <h3>Trigger Events:</h3>
                <ul>
                    <li>Patient check-in at reception</li>
                    <li>Queue position changes</li>
                    <li>Patient's turn approaching or arrived</li>
                    <li>Missed turns or no-shows</li>
                    <li>Scheduled appointment reminders</li>
                </ul>
            </div>

            <div class="manual-section">
                <h2><i class="fas fa-question-circle"></i> Frequently Asked Questions</h2>

                <div class="faq-item">
                    <div class="faq-question">Q: How are phone numbers formatted for SMS?</div>
                    <div class="faq-answer">A: The system automatically normalizes phone numbers to the 63XXXXXXXXXX format required by the SMS provider.</div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Q: What's the difference between dynamic and static templates?</div>
                    <div class="faq-answer">A: Dynamic templates (Queue Status Update, Your Turn Notification) generate personalized messages with real-time queue data for each patient. Static templates send the same message to all selected patients.</div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Q: How accurate are the queue position calculations?</div>
                    <div class="faq-answer">A: Queue calculations are performed in real-time when you click the template button, ensuring the most current information. The system only counts patients with "waiting" status in the same department.</div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Q: Can I edit dynamic templates before sending?</div>
                    <div class="faq-answer">A: Yes! After generating a dynamic template, you can review the preview and edit the message in the text area before clicking "Send to Selected Patients."</div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Q: What happens if an SMS fails to send?</div>
                    <div class="faq-answer">A: Failed messages are logged in the system logs. The system will report how many messages were sent successfully and how many failed, allowing you to resend if needed.</div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Q: Can patients opt out of SMS notifications?</div>
                    <div class="faq-answer">A: Currently, SMS notifications are sent to all registered patients. Future updates may include opt-out options.</div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Q: How often are queue status updates sent?</div>
                    <div class="faq-answer">A: Updates are sent based on queue position changes and configurable intervals in the system scripts.</div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Q: Are SMS messages charged?</div>
                    <div class="faq-answer">A: SMS costs are handled through the IPROG SMS service provider. Contact administration for billing details.</div>
                </div>
            </div>

            <div class="manual-section">
                <h2><i class="fas fa-tools"></i> Troubleshooting</h2>
                <ul>
                    <li><strong>No SMS received:</strong> Check phone number format and network coverage.</li>
                    <li><strong>Messages not sending:</strong> Verify API credentials and check system logs.</li>
                    <li><strong>Wrong recipient:</strong> Ensure correct patient selection in manual SMS.</li>
                    <li><strong>Duplicate messages:</strong> May occur due to system retries; this is normal.</li>
                    <li><strong>Preview not showing:</strong> <span class="new-badge">NEW</span> Make sure at least one patient is selected before clicking a dynamic template.</li>
                    <li><strong>Incorrect queue position:</strong> <span class="new-badge">NEW</span> Verify patient status is set to "waiting" and they're in the correct department.</li>
                </ul>
            </div>

            <div style="margin-top: 2rem; text-align: center;">
                <a href="sms.php" class="btn btn-primary" style="padding: 0.75rem 1.5rem; text-decoration: none; display: inline-block;">
                    <i class="fas fa-arrow-left"></i> Back to SMS Page
                </a>
            </div>
        </main>
    </div>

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