<?php
$host = 'localhost';
$dbname = 'bank_app_new';
$username = 'root';
$password = ''; 

try{
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
}catch(PDOException $e){
    error_log($e->getMessage());
    echo "Connection error ";
    exit;
}

?>
