<?php
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

if (isset($_GET['account_id']) && intval($_GET['account_id']) > 0) {
    $user_id = intval($_GET['account_id']);  
    
     
    $search_param = "";
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $search_param = "&filter=" . urlencode(trim($_GET['search']));  
    }

    $sql = "SELECT status FROM accounts WHERE user_id = :user_id LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    $acc = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($acc) {
        $current_status = strtolower(trim($acc['status']));

        if ($current_status == 'blocked') {
            $sql = "UPDATE accounts SET status = 'Active' WHERE user_id = :user_id";
            $msg = "activated_success";
        } else {
            $sql = "UPDATE accounts SET status = 'Blocked' WHERE user_id = :user_id";
            $msg = "blocked_success";
        }
        
        $stmt = $conn->prepare($sql);
        if ($stmt->execute([':user_id' => $user_id])) {
             
            header("Location: comptes.php?msg=" . $msg . $search_param);
            exit;
        } else {
            echo "Erreur lors de la modification du statut.";
        }
    } else {
         
        $sql = "SELECT status FROM accounts WHERE id = :id LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $user_id]);
        $acc_by_id = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($acc_by_id) {
            $current_status = strtolower(trim($acc_by_id['status']));
            if ($current_status == 'blocked') {
                $sql = "UPDATE accounts SET status = 'Active' WHERE id = :id";
                $msg = "activated_success";
            } else {
                $sql = "UPDATE accounts SET status = 'Blocked' WHERE id = :id";
                $msg = "blocked_success";
            }
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([':id' => $user_id])) {
               
                header("Location: comptes.php?msg=" . $msg . $search_param);
                exit;
            }
        } else {
            echo "Aucun compte trouvé avec l'ID fourni (Recherche par user_id et id échouée). ID reçu: " . $user_id;
        }
    }
} else {
    header("Location: comptes.php");
    exit;
}
?>