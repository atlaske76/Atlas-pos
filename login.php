<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $username = $_POST['username'];
    $passcode = $_POST['passcode'];

    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($passcode, $user['passcode'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        // Determine redirect page based on role
        $redirect_page = "";
        switch ($user['role']) {
            case "admin":
            case "owner":   
                $redirect_page = "admin_dashboard.php";
                break;
            case "salesperson":
                $redirect_page = "sales_dashboard.php";
                break;
            case "storekeeper":
                $redirect_page = "storekeeper_dashboard.php";
                break;
            
            default:
                echo json_encode(["success" => false, "message" => "Invalid user role"]);
                exit;
        }

        echo json_encode(["success" => true, "redirect" => $redirect_page]);
    } else {
        echo json_encode(["success" => false, "message" => "Invalid username or password"]);
    }

    $stmt->close();
    $conn->close();
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .container {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .login-container {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px 0px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .logo {
            width: 150px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <img src="airways_logo.jpg" alt="Agrovet Logo" class="logo">
            <form id="loginForm">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>
                <div class="mb-3">
                    <label for="passcode" class="form-label">Password</label>
                    <input type="password" class="form-control" id="passcode" name="passcode" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
                <p class="error-message text-danger text-center mt-2" id="error-message"></p>
            </form>
        </div>
    </div>

    <script>
        document.getElementById("loginForm").addEventListener("submit", function(event) {
            event.preventDefault();

            let formData = new FormData(this);

            fetch("login.php", {
                method: "POST",
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    document.getElementById("error-message").innerText = data.message;
                }
            })
            .catch(error => console.error("Error:", error));
        });
    </script>
</body>
</html>
