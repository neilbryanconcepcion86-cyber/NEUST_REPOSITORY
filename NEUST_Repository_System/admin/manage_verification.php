<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!is_admin()) {
    header("Location: ../unauthorized.php");
    exit;
}

// Handle verification actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = $_GET['id'];

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE users SET status = 'approved', verified_at = NOW() WHERE id = ? AND role = 'student'");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $student = $stmt->get_result()->fetch_assoc();
            $message = "Student verification approved: " . $student['full_name'];
            $stmt = $conn->prepare("INSERT INTO notifications (message, type, created_at) VALUES (?, 'verification_approved', NOW())");
            $stmt->bind_param("s", $message);
            $stmt->execute();

            $_SESSION['message'] = "Student verification approved successfully.";
            $_SESSION['message_type'] = "success";
        }
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE users SET status = 'rejected', verified_at = NOW() WHERE id = ? AND role = 'student'");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $student = $stmt->get_result()->fetch_assoc();
            $message = "Student verification rejected: " . $student['full_name'];
            $stmt = $conn->prepare("INSERT INTO notifications (message, type, created_at) VALUES (?, 'verification_rejected', NOW())");
            $stmt->bind_param("s", $message);
            $stmt->execute();

            $_SESSION['message'] = "Student verification rejected.";
            $_SESSION['message_type'] = "warning";
        }
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("SELECT verification_id FROM users WHERE id = ? AND role = 'student'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!empty($user['verification_id']) && file_exists('../' . $user['verification_id'])) {
            unlink('../' . $user['verification_id']);
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Student verification deleted successfully.";
            $_SESSION['message_type'] = "success";
        }
    }

    header("Location: manage_verification.php");
    exit;
}

// Filters & Search
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

$sql = "SELECT id, full_name, email, department, year_section, verification_id AS id_image, status, created_at 
        FROM users 
        WHERE role = 'student'";

$params = [];
$types = "";

if ($status_filter !== 'all') {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $search_term = "%$search%";
    $sql .= " AND (full_name LIKE ? OR email LIKE ? OR department LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

$sql .= " ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$verifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<style>
.id-thumbnail {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
    cursor: pointer;
    transition: transform 0.2s;
}
.id-thumbnail:hover {
    transform: scale(1.1);
}
</style>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Manage Student Verifications</h5>
                </div>
                <div class="card-body">
                    <!-- Filters and Search -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <form action="manage_verification.php" method="GET" class="d-flex">
                                <select name="status" class="form-select me-2">
                                    <option value="all" <?= $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?= $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                                <button type="submit" class="btn btn-primary">Filter</button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <form action="manage_verification.php" method="GET" class="d-flex">
                                <input type="hidden" name="status" value="<?= $status_filter; ?>">
                                <input type="text" name="search" class="form-control me-2" placeholder="Search by name, email, or department" value="<?= htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-primary">Search</button>
                            </form>
                        </div>
                    </div>

                    <!-- Verifications Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student Name</th>
                                    <th>Email</th>
                                    <th>Department</th>
                                    <th>Year/Section</th>
                                    <th>ID Preview</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($verifications) > 0): ?>
                                    <?php foreach ($verifications as $v): ?>
                                        <tr>
                                            <td><?= $v['id']; ?></td>
                                            <td><?= htmlspecialchars($v['full_name']); ?></td>
                                            <td><?= htmlspecialchars($v['email']); ?></td>
                                            <td><?= htmlspecialchars($v['department']); ?></td>
                                            <td><?= htmlspecialchars($v['year_section']); ?></td>
                                            <td>
                                                <?php if (!empty($v['id_image'])): ?>
                                                    <img src="../<?= htmlspecialchars($v['id_image']); ?>" 
                                                         alt="ID Preview" 
                                                         class="id-thumbnail" 
                                                         data-bs-toggle="modal" 
                                                         data-bs-target="#idModal" 
                                                         data-bs-image="../<?= htmlspecialchars($v['id_image']); ?>">
                                                <?php else: ?>
                                                    No ID
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $v['status'] === 'approved' ? 'success' : ($v['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                    <?= ucfirst($v['status']); ?>
                                                </span>
                                            </td>
                                            <td><?= date("F j, Y, g:i a", strtotime($v['created_at'])); ?></td>
                                            <td>
                                                <a href="?action=approve&id=<?= $v['id']; ?>" class="btn btn-success btn-sm">Approve</a>
                                                <a href="?action=reject&id=<?= $v['id']; ?>" class="btn btn-warning btn-sm">Reject</a>
                                                <a href="?action=delete&id=<?= $v['id']; ?>" 
                                                   class="btn btn-danger btn-sm" 
                                                   onclick="return confirm('Are you sure you want to delete this verification?');">
                                                   Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="9" class="text-center">No verification requests found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ID Preview Modal -->
<div class="modal fade" id="idModal" tabindex="-1" aria-labelledby="idModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ID Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="modalImage" class="img-fluid" alt="ID Image">
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var idModal = document.getElementById('idModal');
    idModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var imageUrl = button.getAttribute('data-bs-image');
        var modalImage = idModal.querySelector('#modalImage');
        modalImage.src = imageUrl;
    });
});
</script>
