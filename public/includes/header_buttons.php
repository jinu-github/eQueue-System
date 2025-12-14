<?php
// Ensure session is started outside before including this file
$user_role = $_SESSION['role'] ?? 'queue-manager';
$is_admin = ($user_role === 'admin');
?>
<style>
.logout-modal {
    display: none;
    position: fixed;
    z-index: 1100;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.logout-modal-content {
    background-color: #fefefe;
    margin: 15% auto;
    padding: 0;
    border: 1px solid #888;
    width: 80%;
    max-width: 400px;
    border-radius: 8px;
    text-align: center;
}

.logout-modal-header {
    padding: 1.5rem 1.5rem 1rem 1.5rem;
}

.logout-modal-header h2 {
    margin: 0;
    color: #0d6eb3;
    font-weight: 600;
}

.logout-modal-body {
    padding: 1rem 1.5rem !important;
    font-size: 1.1rem !important;
    margin: 1rem 0 !important;
    color: #333 !important;
    display: block !important;
}

.logout-modal-body p {
    margin: 0 !important;
    display: block !important;
    color: #333 !important;
}

.logout-modal-footer {
    display: flex;
    justify-content: center;
    gap: 1rem;
    padding: 1.2rem 1.5rem;
}

.logout-modal-footer .btn {
    padding: 0.65rem 1.6rem;
    font-weight: 600;
    border-radius: 8px;
    min-width: 120px;
    cursor: pointer;
    text-transform: none;
}

/* Burger Menu Styles */
.burger-container {
    position: relative;
}

.burger-icon {
    display: flex;
    flex-direction: column;
    cursor: pointer;
    padding: 10px;
    z-index: 1001;
    background: #0d6eb3;
    border-radius: 5px;
}

.burger-icon span {
    width: 25px;
    height: 3px;
    background-color: white;
    margin: 3px 0;
    transition: 0.3s;
    border-radius: 3px;
}

.burger-icon.active span:nth-child(1) {
    transform: rotate(-45deg) translate(-5px, 6px);
}

.burger-icon.active span:nth-child(2) {
    opacity: 0;
}

.burger-icon.active span:nth-child(3) {
    transform: rotate(45deg) translate(-5px, -6px);
}

.header-nav {
    position: fixed;
    top: 0;
    right: -100%;
    height: 100vh;
    width: 280px;
    background-color: #f8f9fa;
    flex-direction: column;
    padding: 80px 20px 20px;
    box-shadow: -2px 0 5px rgba(0,0,0,0.1);
    transition: right 0.3s ease-in-out;
    z-index: 999;
    display: flex;
    gap: 0;
    align-items: stretch;
}

.header-nav.active {
    right: 0;
}

.header-nav a {
    padding: 15px 20px;
    border-bottom: 1px solid #dee2e6;
    text-decoration: none;
    color: #333;
    transition: background-color 0.2s;
}

.header-nav a:hover {
    background-color: #e9ecef;
}

.header-nav a i {
    margin-right: 10px;
    width: 20px;
    display: inline-block;
}

.close-menu {
    position: absolute;
    top: 20px;
    right: 20px;
    font-size: 30px;
    color: #333;
    cursor: pointer;
    background: none;
    border: none;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: color 0.2s;
}

.close-menu:hover {
    color: #0d6eb3;
}
</style>

<?php if (!$is_admin): ?>
    <div class="burger-container" style="display:flex; align-items:center; gap: 10px;">
        <div class="burger-icon" onclick="toggleMenu()" style="cursor:pointer;">
            <span></span>
            <span></span>
            <span></span>
        </div>
        <button type="button" class="btn btn-danger" style="padding: 0.35rem 0.6rem; font-size: 1rem; height: 40px; display:flex; align-items:center;" onclick="openLogoutModal()" aria-label="Logout">
            <i class="fa-solid fa-right-from-bracket"></i>
        </button>

        <div class="header-nav" id="headerNav">
            <?php if (basename($_SERVER['PHP_SELF']) !== 'dashboard.php'): ?>
                <a href="dashboard.php"><i class="fa-solid fa-arrow-left"></i> Return to Dashboard</a>
            <?php endif; ?>
            <a href="display.php" target="_blank"><i class="fa-solid fa-tv"></i> Display Page</a>
            <a href="sms.php"><i class="fa-solid fa-comments"></i> Send SMS</a>
            <a href="queue_history.php"><i class="fa-solid fa-clock-rotate-left"></i> Queue History</a>
            <a href="reports.php"><i class="fa-solid fa-chart-column"></i> Reports</a>
            <a href="#" onclick="openLogoutModal()"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </div>
<?php else: ?>
    <div style="display:flex; align-items:center; gap: 10px;">
        <?php if (basename($_SERVER['PHP_SELF']) !== 'reports.php' && basename($_SERVER['PHP_SELF']) !== 'admin_sms_templates.php'): ?>
            <a href="reports.php" class="btn btn-info">
                <i class="fa-solid fa-chart-column"></i> Reports
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-danger" style="padding: 0.35rem 0.6rem; font-size: 1rem; height: 40px; display:flex; align-items:center;" onclick="openLogoutModal()" aria-label="Logout">
            <i class="fa-solid fa-right-from-bracket"></i>
        </button>
    </div>
<?php endif; ?>

<!-- Logout Confirmation Modal -->
<div id="logout-modal" class="logout-modal">
    <div class="logout-modal-content">
        <div class="logout-modal-header">
            <h2><i class="fa-solid fa-right-from-bracket"></i> Confirm Logout</h2>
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
function toggleMenu() {
    const nav = document.getElementById('headerNav');
    const burger = document.querySelector('.burger-icon');
    nav.classList.toggle('active');
    burger.classList.toggle('active');
}

function openLogoutModal() {
    document.getElementById('logout-modal').style.display = 'block';
    // Close mobile menu if open
    const nav = document.getElementById('headerNav');
    const burger = document.querySelector('.burger-icon');
    nav.classList.remove('active');
    burger.classList.remove('active');
}

function closeLogoutModal() {
    document.getElementById('logout-modal').style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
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

    // Close mobile menu when clicking on a link (except logout)
    document.querySelectorAll('.header-nav a').forEach(link => {
        link.addEventListener('click', function(e) {
            if (!this.getAttribute('onclick')?.includes('openLogoutModal')) {
                const nav = document.getElementById('headerNav');
                const burger = document.querySelector('.burger-icon');
                nav.classList.remove('active');
                burger.classList.remove('active');
            }
        });
    });
});
</script>