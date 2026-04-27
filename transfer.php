<?php
session_start();
require "configue.php";
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $account_number = trim($_POST['account_number']);
    $amount = floatval($_POST['amount']);

    $sql = ("SELECT * FROM accounts WHERE account_number = :num");
    $stmt = $conn->prepare($sql);
    $stmt->execute([':num' => $account_number]);
    $account = $stmt->fetch();
    if(!$account){
        $_SESSION['msg'] = "The account could not be found.";
        header("Location: transfer.php");
        exit();
    }
   
    $sql = ("SELECT * FROM accounts WHERE user_id = :id");
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if($account_number == $user['account_number']){
        $_SESSION['msg'] = "You cannot use your own account number. Please enter a different one";
        header("Location: transfer.php");
        exit();
    }
    if($amount > $user['balance'] ){
            $_SESSION['msg'] = "Insufficient funds in your account";
            header("Location: transfer.php");
            exit();
        }
    try{
       
        if($amount <= $user['balance'] && $amount > 0){
            $conn->beginTransaction();
            $sql = ("UPDATE accounts SET balance = balance - :amount WHERE  user_id = :id");
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':amount' => $amount,
                ':id' => $_SESSION['user_id']
                ]);
                
            $sql = ("UPDATE accounts SET balance = balance + :amount WHERE account_number = :num");
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':amount' => $amount,
                ':num' => $account_number
            ]);

            $sql= ("INSERT INTO transactions(sender_account, receiver_account, type, amount, status)
                    VALUES(:sender_account, :receiver_account, 'transfer', :amount, 'success')");
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':sender_account' => $user['id'],
                ':receiver_account' => $account['id'],
                ':amount' => $amount
            ]);
            $conn->commit();
            header("Location: dashboard.php");
            exit();
        }

    }catch(Exception $e){
        $conn->rollBack();
        header("location: transfer.php");
        exit();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer | MyBank</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="icon's/icon_Banque.png">
</head>
<body>
    <?php if(isset($_SESSION['msg'])){?>
            <script>
                alert(<?= json_encode($_SESSION['msg']) ?>);
            </script>
    <?php unset($_SESSION['msg']);
           }
    ?>
    <div class="app-wrapper">
        <nav class="sidebar">
            <div class="brand-logo" style="color: white; text-align: left;">My<span>Bank</span></div>
            <ul class="nav-links">
                <li><a href="dashboard.php"><span>Dashboard</span></a></li>
                <li><a href="deposit.php"><span>Deposit</span></a></li>
                <li><a href="withdraw.php"><span>Withdraw</span></a></li>
                <li><a href="transfer.php" class="active"><span>Transfer</span></a></li>
            </ul>
        </nav>

        <main class="main-content">
            <div style="max-width: 600px; margin: 0 auto;">
                <div class="card">
                    <h2 style="margin-bottom: 25px;">Internal Transfer</h2>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Receiver account number :</label>
                            <input type="text" name='account_number' placeholder="FBK............07" required>
                        </div>
                        <div class="form-group">
                            <label>Amount ($)</label>
                            <input type="number" name="amount" placeholder="0.00" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Send Money Instantly</button>
                    </form>
                </div>
                
                <div class="card" style="border: 1px dashed var(--border-color); box-shadow: none; background: transparent;">
                    <p style="text-align: center; color: var(--text-muted); font-size: 14px;">
                        Transfers between MyBank accounts are always free and instant.
                    </p>
                </div>
            </div>
        </main>
    </div>
</body>
</html>