<?php
require_once 'C:\xampp\htdocs\multiservicio\app\Config\config.php';
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user_role_id'] = 1;
$_SESSION['user_role'] = 'ADMINISTRADOR';
$_SESSION['user_nick'] = 'admin';
$_SESSION['user_nombre'] = 'Administrador';
echo 'Session set up for testing' . PHP_EOL;