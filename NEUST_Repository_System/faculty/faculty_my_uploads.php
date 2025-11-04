<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
restrict_access(['faculty']);

$faculty_id = $_SESSION['user_id'];
$uploads = $conn->query("SELECT * FROM research WHERE uploaded_by = $faculty_id ORDER BY created_at DESC");
?>

<?php include '../includes/header.php'; ?>
<link rel="stylesheet" href="faculty_dashboard.css">



<div class="main-content">
  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
      <h4 class="mb-0">My Uploaded Research</h4>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-primary">
            <tr>
              <th>Title</th>
              <th>Authors</th>
              <th>Department</th>
              <th>Year</th>
              <th>Status</th>
              <th>Date Uploaded</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($uploads->num_rows > 0): ?>
              <?php while($r = $uploads->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars($r['title']) ?></td>
                  <td><?= htmlspecialchars($r['authors']) ?></td>
                  <td><?= htmlspecialchars($r['department']) ?></td>
                  <td><?= htmlspecialchars($r['year_published']) ?></td>
                  <td><span class="badge bg-<?= $r['status'] == 'approved' ? 'success' : 'warning' ?>"><?= ucfirst($r['status']) ?></span></td>
                  <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
                  <td><a href="../<?= htmlspecialchars($r['file_path']) ?>" class="btn btn-sm btn-primary" target="_blank"><i class="fas fa-eye"></i> View</a></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="7" class="text-center text-muted">No uploads yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
