<?php
/**
 * StockPro - Login Page
 */

define('STOCKPRO', true);
require_once __DIR__ . '/config/config.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirect(APP_URL . '/index.php');
}

$controller = new AuthController();
$controller->login();
