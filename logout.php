<?php
/**
 * logout.php
 * Secure logout with transaction logging
 */
require_once __DIR__ . '/bridge/auth.php';

// Initialize auth system
auth_init();

// Logout
logout();

// Redirect to login
header('Location: /PDAP-BI/login.php');
exit;