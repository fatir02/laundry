<?php
/**
 * Logout Admin - KARTIKA LAUNDRY
 */
require_once __DIR__ . '/../config/database.php';

unset($_SESSION['isAdmin']);
session_destroy();

header('Location: ' . url('track'));
exit;
