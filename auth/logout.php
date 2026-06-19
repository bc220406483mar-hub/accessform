<?php
require_once __DIR__ . '/../includes/auth_check.php';
logout();
header('Location: /accessform/auth/login.php');
exit;
