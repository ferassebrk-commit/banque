<?php
session_start();
require "configue.php";
if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $amount = floatval($_POST['amount']);
    $user_id = $_SESSION['user_id'];

    if($amount <= 0){
        $_SESSION['error'] = "Invalid amount";
        header("Location: deposit.php");
        exit;
    }
    $sql = ("SELECT * FROM accounts WHERE user_id = :id");
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $user_id]);
    $account = $stmt->fetch();

    if(!$account){
        $_SESSION['error'] = "Account not found";
        header("Location: deposit.php");
        exit;
    }

    $conn->beginTransaction();
    $sql= ("INSERT INTO transactions(sender_account, receiver_account, type, amount, status)
        VALUES(:sender_account, :receiver_account, 'deposit', :amount, 'success')");
    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':sender_account' => $account['id'],
        ':receiver_account' => $account['id'] ,
        ':amount' => $amount
    ]);

    $sql= ("UPDATE accounts SET balance = balance + :amount WHERE id = :id");
    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':amount' => $amount,
        ':id' => $account['id']
    ]);

    $conn->commit();

    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit | MyBank</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="icon's/icon_Banque.png">
</head>
<body>
    <?php if(isset($_SESSION['error'])){?>
            <script>
                alert(<?= json_encode($_SESSION['error']) ?>);
            </script>
    <?php unset($_SESSION['error']);
           }
    ?>
    <div class="app-wrapper">
        <nav class="sidebar">
            <div class="brand-logo" style="color: white; text-align: left;">My<span>Bank</span></div>
            <ul class="nav-links">
                <li><a href="dashboard.php"><span>Dashboard</span></a></li>
                <li><a href="deposit.php" class="active"><span>Deposit</span></a></li>
                <li><a href="withdraw.php"><span>Withdraw</span></a></li>
                <li><a href="transfer.php"><span>Transfer</span></a></li>
            </ul>
        </nav>

        <main class="main-content">
            <div style="max-width: 600px; margin: 0 auto;">
                <div class="card">
                    <h2 style="margin-bottom: 25px;">Deposit Funds</h2>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Amount to Deposit ($)</label>
                            <input type="number" name="amount" placeholder="0.00" min="10" step="0.01" required>
                        </div>
                        <button type="submit" class="btn btn-primary" >Confirm Deposit</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>