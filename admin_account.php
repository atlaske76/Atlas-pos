<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Admin';
$email = $_SESSION['email'] ?? 'admin@example.com'; // Assuming email is stored

// Fetch all users (example)
$sql_users = "SELECT id, username, role, status FROM users ORDER BY id";
$result_users = $conn->query($sql_users);
?>

<div class="account-section">
    <h2 class="text-center mb-4">Admin Account</h2>

    <!-- User Info -->
    <div class="card mb-4">
        <div class="card-body">
            <h5>User Details</h5>
            <p><strong>ID:</strong> <?php echo htmlspecialchars($user_id); ?></p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($user_name); ?></p>
            <p><strong>Role:</strong> Admin</p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
        </div>
    </div>

    <!-- Change Password -->
    <div class="card mb-4">
        <div class="card-body">
            <h5>Change Password</h5>
            <form method="POST" action="update_password.php">
                <div class="mb-3">
                    <label for="current_password" class="form-label">Current Password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">New Password</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                </div>
                <button type="submit" class="btn btn-primary">Update Password</button>
            </form>
        </div>
    </div>

    <!-- User Management -->
    <div class="card mb-4">
        <div class="card-body">
            <h5>User Management</h5>
            <table class="table table-bordered table-striped">
                <thead class="table-primary">
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $result_users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo $user['status']; ?></td>
                            <td>
                                <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="deactivate_user.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger">Deactivate</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .account-section { padding: 20px; width: 90%; margin: 20px auto; background: white; border-radius: 10px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); }
    .table-primary th { background-color: #007bff; color: white; }
</style>

<?php $conn->close(); ?>