<?php
include 'config.php';

// Get user ID from URL
$user_id = isset($_GET['id']) ? $_GET['id'] : '';

// Fetch user details
$sql = "SELECT full_name, id_number, phone_number, username, role FROM users WHERE id = ? AND role != 'admin'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<div class="alert alert-danger text-center">User not found or cannot edit an admin.</div>';
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'] ?? '';
    $id_number = $_POST['id_number'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';
    $username = $_POST['username'] ?? '';
    $passcode = $_POST['passcode'] ?? '';
    $confirm_passcode = $_POST['confirm_passcode'] ?? '';
    $role = $_POST['role'] ?? '';

    // Server-side validation
    if (empty($full_name) || empty($id_number) || empty($phone_number) || empty($username) || empty($role)) {
        echo '<div class="alert alert-danger text-center">All fields except passcode are required.</div>';
    } elseif (!preg_match('/^\d{8}$/', $id_number)) {
        echo '<div class="alert alert-danger text-center">ID Number must be 8 digits.</div>';
    } elseif (!preg_match('/^\d{10}$/', $phone_number)) {
        echo '<div class="alert alert-danger text-center">Phone Number must be 10 digits.</div>';
    } elseif (!empty($passcode) && $passcode !== $confirm_passcode) {
        echo '<div class="alert alert-danger text-center">Passcode and Confirm Passcode do not match.</div>';
    } else {
        // Check if username or ID number is taken by another user
        $check_sql = "SELECT id FROM users WHERE (username = ? OR id_number = ?) AND id != ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ssi", $username, $id_number, $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            echo '<div class="alert alert-danger text-center">Username or ID Number already exists for another user.</div>';
        } else {
            // Prepare update query
            if (!empty($passcode)) {
                // Update with new hashed passcode
                $hashed_passcode = password_hash($passcode, PASSWORD_DEFAULT);
                $sql_update = "UPDATE users SET full_name = ?, id_number = ?, phone_number = ?, username = ?, passcode = ?, role = ? WHERE id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("ssssssi", $full_name, $id_number, $phone_number, $username, $hashed_passcode, $role, $user_id);
            } else {
                // Update without changing passcode
                $sql_update = "UPDATE users SET full_name = ?, id_number = ?, phone_number = ?, username = ?, role = ? WHERE id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->bind_param("sssssi", $full_name, $id_number, $phone_number, $username, $role, $user_id);
            }

            if ($stmt_update->execute()) {
                echo '<script>alert("User updated successfully!"); window.location.href = "admin_dashboard.php";</script>';
            } else {
                echo '<div class="alert alert-danger text-center">Error updating user: ' . $conn->error . '</div>';
            }
            $stmt_update->close();
        }
        $check_stmt->close();
    }
}
?>

<!-- Edit User Form -->
<div class="container">
    <h2 class="text-center mb-4">Edit User</h2>
    
    <form method="POST" action="" id="editUserForm" class="needs-validation" novalidate>
        <div class="mb-3">
            <label for="full_name" class="form-label">Full Name</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            <div class="invalid-feedback">Please enter the full name.</div>
        </div>
        <div class="mb-3">
            <label for="id_number" class="form-label">ID Number (8 digits)</label>
            <input type="text" id="id_number" name="id_number" class="form-control" pattern="\d{8}" maxlength="8" value="<?php echo htmlspecialchars($user['id_number']); ?>" required>
            <div class="invalid-feedback">Please enter an 8-digit ID number.</div>
        </div>
        <div class="mb-3">
            <label for="phone_number" class="form-label">Phone Number (10 digits)</label>
            <input type="text" id="phone_number" name="phone_number" class="form-control" pattern="\d{10}" maxlength="10" value="<?php echo htmlspecialchars($user['phone_number']); ?>" required>
            <div class="invalid-feedback">Please enter a 10-digit phone number.</div>
        </div>
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            <div class="invalid-feedback">Please enter a username.</div>
        </div>
        <div class="mb-3">
            <label for="passcode" class="form-label">Passcode (leave blank to keep unchanged)</label>
            <input type="password" id="passcode" name="passcode" class="form-control">
            <div class="invalid-feedback">Please enter a passcode if changing.</div>
        </div>
        <div class="mb-3">
            <label for="confirm_passcode" class="form-label">Confirm Passcode</label>
            <input type="password" id="confirm_passcode" name="confirm_passcode" class="form-control">
            <div class="invalid-feedback" id="confirm_passcode_feedback">Please confirm the passcode if changing.</div>
        </div>
        <div class="mb-3">
            <label for="role" class="form-label">Role</label>
            <select id="role" name="role" class="form-select" required>
                <option value="">Select Role</option>
                <option value="owner" <?php if ($user['role'] === 'owner') echo 'selected'; ?>>Owner</option>
                <option value="salesperson" <?php if ($user['role'] === 'salesperson') echo 'selected'; ?>>Salesperson</option>
                <option value="storekeeper" <?php if ($user['role'] === 'storekeeper') echo 'selected'; ?>>Storekeeper</option>
            </select>
            <div class="invalid-feedback">Please select a role.</div>
        </div>
        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-success">Update User</button>
            <a href="admin_dashboard.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<!-- Bootstrap CSS and JS (loaded via dashboard.php, included for standalone testing) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
    .container {
        max-width: 600px;
        margin: 0 auto;
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }
    .form-label {
        color: #555;
        font-weight: bold;
    }
    .form-control, .form-select {
        border: 1px solid #007bff;
    }
    .btn-success {
        background-color: #28a745;
        border: none;
    }
    .btn-success:hover {
        background-color: #218838;
    }
    .btn-secondary {
        background-color: #6c757d;
        border: none;
    }
    .btn-secondary:hover {
        background-color: #5a6268;
    }
    .alert {
        margin-bottom: 20px;
    }
    .text-center {
        color: #007bff;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editUserForm');
    const passcodeField = document.getElementById('passcode');
    const confirmPasscodeField = document.getElementById('confirm_passcode');
    const confirmFeedback = document.getElementById('confirm_passcode_feedback');

    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }

        if (passcodeField.value && passcodeField.value !== confirmPasscodeField.value) {
            confirmPasscodeField.setCustomValidity('Passcodes do not match.');
            confirmFeedback.textContent = 'Passcodes do not match.';
            event.preventDefault();
            event.stopPropagation();
        } else {
            confirmPasscodeField.setCustomValidity('');
            confirmFeedback.textContent = 'Please confirm the passcode if changing.';
        }

        form.classList.add('was-validated');
    });

    // Real-time validation
    confirmPasscodeField.addEventListener('input', function() {
        if (passcodeField.value && passcodeField.value !== this.value) {
            this.setCustomValidity('Passcodes do not match.');
            confirmFeedback.textContent = 'Passcodes do not match.';
        } else {
            this.setCustomValidity('');
            confirmFeedback.textContent = 'Please confirm the passcode if changing.';
        }
    });

    passcodeField.addEventListener('input', function() {
        if (confirmPasscodeField.value && this.value !== confirmPasscodeField.value) {
            confirmPasscodeField.setCustomValidity('Passcodes do not match.');
            confirmFeedback.textContent = 'Passcodes do not match.';
        } else {
            confirmPasscodeField.setCustomValidity('');
            confirmFeedback.textContent = 'Please confirm the passcode if changing.';
        }
    });
});
</script>