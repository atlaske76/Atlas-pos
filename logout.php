<?php
session_start();

// Clear session variables
$_SESSION = array();

// Delete session cookie if it exists
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Prevent back button from loading cached pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0"); 
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging Out...</title>
    <meta http-equiv="refresh" content="0;url=login.php"> <!-- Immediate redirect -->
</head>
<body>
    <script>
        // Prevent going back after logout
        history.replaceState(null, null, window.location.href);
        window.onpopstate = function () {
            history.go(1);
        };

        // Redirect immediately to login page
        window.location.href = 'login.php';
    </script>
</body>
</html>