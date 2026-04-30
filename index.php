<?php
require_once 'config.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: dashboard');
    exit;
}

// Show landing page directly (no redirect, URL stays as /)
require 'login.php';
