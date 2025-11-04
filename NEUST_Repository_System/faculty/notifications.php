<?php
require_once '../includes/session.php';
require_once '../includes/db.php';

// Restrict access to faculty only
restrict_access(['faculty']);

$user_id = $_SESSION['user_id'];

// Mark notifications as read if requested
if (isset($_GET['mark_read']) && $_GET['mark_read'] == 'all') {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $_SESSION['message'] = "All notifications marked as read.";
    $_SESSION['message_type'] = "success";
    header("Location: notifications.php");
    exit;
}

// Get all notifications for this faculty
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$notifications = $result->fetch_all(MYSQLI_ASSOC);

// Mark notifications as read when viewed
$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();

include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="fas fa-bell me-2"></i> Notifications</h4>
                    <div>
                        <a href="dashboard.php" class="btn btn-light btn-sm">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['message'])): ?>
                        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['message']; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
                    <?php endif; ?>

                    <div class="d-flex justify-content-end mb-3">
                        <a href="?mark_read=all" class="btn btn-sm btn-secondary">
                            <i class="fas fa-check-double"></i> Mark All as Read
                        </a>
                    </div>

                    <?php if (count($notifications) > 0): ?>
                        <div class="list-group">
                            <?php foreach ($notifications as $notification): ?>
                                <div class="list-group-item list-group-item-action <?php echo $notification['is_read'] ? '' : 'list-group-item-primary'; ?>">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1">
                                            <?php if (!$notification['is_read']): ?>
                                                <span class="badge bg-primary me-2">New</span>
                                            <?php endif; ?>
                                            <?php 
                                            $icon = 'info-circle';
                                            if (strpos($notification['type'], 'verification') !== false) {
                                                $icon = 'user-check';
                                            } elseif (strpos($notification['type'], 'research') !== false) {
                                                $icon = 'file-alt';
                                            }
                                            ?>
                                            <i class="fas fa-<?php echo $icon; ?> me-2"></i>
                                            <?php echo htmlspecialchars($notification['message']); ?>
                                        </h5>
                                        <small><?php echo date('M d, Y h:i A', strtotime($notification['created_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> No notifications found.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>