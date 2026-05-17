<?php
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}
if($_SERVER['REQUEST_METHOD'] == 'GET'){
    
    $id = $_GET['id']?? null;
    
    if($id){
        $sql = ("DELETE FROM accounts WHERE user_id = :id");
        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id]);

        $sql = ("DELETE FROM users WHERE id = :id");
        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id]);
    }
    

    header("Location: clients.php");
    exit();
}else{
    header("Location: clients.php");
    exit();
}
?>