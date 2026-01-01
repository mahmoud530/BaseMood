<?php
// ====== BaseMood Admin Logout ======
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'include/admin_functions.php';

logoutAdmin();

header('Location: login.php?logout=1');
exit;
?>