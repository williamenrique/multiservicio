<?php
require_once 'C:\xampp\htdocs\multiservicio\app\Config\config.php';
session_start();
echo 'Session ID: ' . session_id() . PHP_EOL;
echo 'Session user_id: ' . ($_SESSION['user_id'] ?? 'NOT SET') . PHP_EOL;
echo 'Session user_role_id: ' . ($_SESSION['user_role_id'] ?? 'NOT SET') . PHP_EOL;
echo 'Session user_role: ' . ($_SESSION['user_role'] ?? 'NOT SET') . PHP_EOL;
echo 'Session user_nick: ' . ($_SESSION['user_nick'] ?? 'NOT SET') . PHP_EOL;
echo 'Session user_nombre: ' . ($_SESSION['user_nombre'] ?? 'NOT SET') . PHP_EOL;
echo 'Session csrf_token: ' . (isset($_SESSION['csrf_token']) ? 'SET' : 'NOT SET') . PHP_EOL;