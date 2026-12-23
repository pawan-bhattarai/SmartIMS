<?php

// SmartIMS Logout

// Start session
session_start();

// Clear session data
session_destroy();

// Go to login page
header("Location: login.php");

// Stop execution
exit();

?>