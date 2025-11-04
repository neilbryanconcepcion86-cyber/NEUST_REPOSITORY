<?php
require_once '../includes/session.php';
require_once '../includes/db.php';

// Restrict access to faculty only
restrict_access(['faculty']);

$faculty_id = $_SESSION['user_id'];

// Fetch faculty research
$faculty_research = $conn->query("
    SELECT * 
    FROM research 
    WHERE uploaded_by = $faculty_id 
    ORDER BY created_at DESC
");

// Count total research
$total_research = $conn->query("
    SELECT COUNT(*) as count 
    FROM research 
    WHERE uploaded_by = $faculty_id
")->fetch_assoc()['count'];

// Fetch unread notifications
$notifications = $conn->query("
    SELECT * FROM notifications 
    WHERE user_id = $faculty_id 
    ORDER BY created_at DESC 
    LIMIT 5
");

$unread_count = $conn->query("
    SELECT COUNT(*) AS count 
    FROM notifications 
    WHERE user_id = $faculty_id AND is_read = 0
")->fetch_assoc()['count'];
?>

<?php include '../includes/header.php'; ?>

<style>
body {
    background: #f4f6f9;
    font-family: "Poppins", sans-serif;
    margin: 0;
    overflow-x: hidden;
}

/* ===== Sidebar ===== */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #002B5B;
    position: fixed;
    top: 0;
    left: 0;
    color: white;
    display: flex;
    flex-direction: column;
    padding-top: 20px;
    box-shadow: 3px 0 8px rgba(0,0,0,0.15);
    z-index: 1000;
    transition: all 0.3s ease;
}
.sidebar.collapsed {
    left: -250px;
}
.sidebar h4 {
    text-align: center;
    font-weight: 700;
    margin-bottom: 25px;
    letter-spacing: 1px;
}
.sidebar a {
    color: white;
    text-decoration: none;
    display: block;
    padding: 12px 22px;
    font-size: 15px;
    transition: 0.3s;
}
.sidebar a:hover,
.sidebar a.active {
    background: #004080;
    border-left: 4px solid #ffc107;
}
.sidebar .logout {
    margin-top: auto;
    background: #dc3545;
    text-align: center;
}
.sidebar .logout:hover {
    background: #b52b34;
}

/* ===== Main Content ===== */
.main-content {
    margin-left: 250px;
    padding: 30px;
    transition: margin-left 0.3s ease;
}
.sidebar.collapsed + .main-content {
    margin-left: 0;
}

/* ===== Toggle Button ===== */
.toggle-btn {
    background: #002B5B;
    color: white;
    border: none;
    font-size: 20px;
    padding: 8px 15px;
    border-radius: 5px;
    cursor: pointer;
    transition: 0.3s;
}
.toggle-btn:hover {
    background: #004080;
}

/* ===== Header ===== */
.card-header.bg-primary {
    background-color: #002B5B !important;
    border-bottom: none;
}

/* ===== Notification Bell ===== */
.notification-bell {
    position: relative;
    cursor: pointer;
    margin-left: 15px;
}
.notification-bell i {
    font-size: 20px;
    color: white;
}
.notification-count {
    position: absolute;
    top: -5px;
    right: -8px;
    background: red;
    color: white;
    border-radius: 50%;
    font-size: 12px;
    padding: 2px 6px;
}
.notification-dropdown {
    position: absolute;
    top: 45px;
    right: 0;
    width: 320px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    display: none;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    z-index: 1000;
}
.notification-dropdown.show {
    display: block;
}
.notification-dropdown ul {
    list-style: none;
    margin: 0;
    padding: 0;
}
.notification-dropdown li {
    padding: 10px 15px;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}
.notification-dropdown li:hover {
    background: #f5f5f5;
}
.notification-dropdown .no-notif {
    padding: 15px;
    text-align: center;
    color: #777;
}

/* ===== Quick Actions ===== */
.quick-actions {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    padding: 20px;
    margin-bottom: 30px;
}
.quick-actions h5 {
    background-color: #002B5B;
    color: white;
    padding: 10px 15px;
    border-radius: 5px;
    margin-bottom: 15px;
}
.action-buttons {
    display: flex;
    justify-content: space-around;
}
.action-buttons a {
    background-color: #0047b3;
    color: white;
    border: none;
    padding: 20px 30px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 500;
    font-size: 16px;
    width: 30%;
    text-align: center;
    transition: background 0.3s;
}
.action-buttons a:hover {
    background-color: #005be0;
}
.action-buttons i {
    font-size: 22px;
    display: block;
    margin-bottom: 5px;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const bell = document.getElementById("notificationBell");
    const dropdown = document.getElementById("notificationDropdown");
    const sidebar = document.querySelector(".sidebar");
    const toggleBtn = document.getElementById("toggleSidebar");

    // Toggle sidebar
    toggleBtn.addEventListener("click", () => {
        sidebar.classList.toggle("collapsed");
    });

    // Notifications
    bell.addEventListener("click", () => {
        dropdown.classList.toggle("show");
        fetch("mark_notifications_read.php").then(() => {
            document.getElementById("notifCount").style.display = "none";
        });
    });

    document.addEventListener("click", (e) => {
        if (!bell.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove("show");
        }
    });
});
</script>

<!-- ===== Sidebar ===== -->
<div class="sidebar">
    <h4> <img src="https://scontent.fcrk3-3.fna.fbcdn.net/v/t1.15752-9/368852880_1691969887957331_4119019868230079561_n.png?stp=dst-png_p480x480&_nc_cat=111&ccb=1-7&_nc_sid=0024fc&_nc_ohc=K0qPkeWgY_MQ7kNvwG-bvi5&_nc_oc=Adnebeieyee3tIEpCStjUvId7n5dGiOhfi8_DHFx2-lMrzXyRNsgYoxetGISyiqUdww&_nc_ad=z-m&_nc_cid=0&_nc_zt=23&_nc_ht=scontent.fcrk3-3.fna&oh=03_Q7cD3wEQ0hELfh790xqCdhu2W-F7Xghpti2HEUCzucJi5lgH5Q&oe=6930303A" alt="NEUST Logo" height="40">Faculty Panel</h4>
    <a href="faculty_dashboard.php" class="active"><i class="fas fa-home me-2"></i> Dashboard</a>
    <a href="../views/upload_research.php"><i class="fas fa-upload me-2"></i> Upload Research</a>
    <a href="faculty_my_uploads.php"><i class="fas fa-folder-open me-2"></i> My Uploads</a>
    <a href="../views/search.php"><i class="fas fa-search me-2"></i> Search Repository</a>
    <a href="#" data-bs-toggle="modal" data-bs-target="#profileModal"><i class="fas fa-user-edit me-2"></i> Edit Profile</a>
    <a href="../logout.php" class="logout"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
</div>

<!-- ===== Main Content ===== -->
<div class="main-content">
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <button id="toggleSidebar" class="toggle-btn me-3"><i class="fas fa-bars"></i></button>
                <h3 class="mb-0">Faculty Dashboard</h3>
            </div>
            <div class="d-flex align-items-center">
                <div class="notification-bell" id="notificationBell">
                    <i class="fas fa-bell"></i>
                    <?php if ($unread_count > 0): ?>
                        <span class="notification-count" id="notifCount"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <ul>
                            <?php if ($notifications->num_rows > 0): ?>
                                <?php while ($notif = $notifications->fetch_assoc()): ?>
                                    <li>
                                        <?php echo htmlspecialchars($notif['message']); ?><br>
                                        <small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?></small>
                                    </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li class="no-notif">No new notifications</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-white" style="background:#004080;">
                <div class="card-body">
                    <h5 class="card-title">My Research Papers</h5>
                    <h2><?php echo $total_research; ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h5>Quick Actions</h5>
        <div class="action-buttons">
            <a href="../views/upload_research.php"><i class="fas fa-upload"></i> Upload Research</a>
            <a href="../views/search.php"><i class="fas fa-search"></i> Search Repository</a>
            <a href="#" data-bs-toggle="modal" data-bs-target="#profileModal"><i class="fas fa-user-edit"></i> Edit Profile</a>
        </div>
    </div>

    <!-- Research Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">My Research Papers</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>Title</th>
                            <th>Authors</th>
                            <th>Year</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Date Uploaded</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($faculty_research && $faculty_research->num_rows > 0): ?>
                            <?php while ($research = $faculty_research->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($research['title']); ?></td>
                                    <td><?php echo htmlspecialchars($research['authors']); ?></td>
                                    <td><?php echo htmlspecialchars($research['year_published']); ?></td>
                                    <td><?php echo htmlspecialchars($research['department']); ?></td>
                                    <td>
                                        <?php
                                            $status = strtolower($research['status']);
                                            if ($status == 'approved' || $status == 'public')
                                                echo '<span class="badge bg-success">Approved</span>';
                                            elseif ($status == 'rejected')
                                                echo '<span class="badge bg-danger">Rejected</span>';
                                            else
                                                echo '<span class="badge bg-warning text-dark">Pending</span>';
                                        ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($research['created_at'])); ?></td>
                                    <td>
                                        <a href="../<?php echo htmlspecialchars($research['file_path']); ?>" class="btn btn-sm btn-primary" target="_blank">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center text-muted">No research uploaded yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-end mt-3">
                <a href="../views/upload_research.php" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Upload New Research
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
