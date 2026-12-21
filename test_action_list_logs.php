<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'C:\xampp\htdocs\multiservicio\app\Config\config.php';
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user_role_id'] = 1;
$_SESSION['user_role'] = 'ADMINISTRADOR';
$_SESSION['user_nick'] = 'admin';
$_SESSION['user_nombre'] = 'Administrador';

require_once 'C:\xampp\htdocs\multiservicio\app\Controllers\ControllerMantenimiento.php';

echo "Starting test...\n";
flush();
$controller = new ControllerMantenimiento();
echo "Controller created\n";
flush();
try {
    $result = $controller->actionListLogs();
    echo "Result: " . json_encode($result) . "\n";
    flush();
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
    flush();
}
echo "Done.\n";
flush();
exit;