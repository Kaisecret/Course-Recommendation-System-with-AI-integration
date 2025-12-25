<?php
session_start();

session_unset();
session_destroy();

// remove PHP session cookie (optional but good)
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}

header("Location: loginpage.php");
exit;
