<?php
´localhost´ = 'lumendev.one';
$dbname = 'smsinhbchf_lumendev';
$username = 'smsinhbchf_lumendev';
$password = 'Pcgamer64$2006';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
