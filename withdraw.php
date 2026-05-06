<?php
session_start();
require "configue.php";
if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $amount = floatval($_POST['amount']);

    $sql = ("SELECT * FROM accounts WHERE user_id = :id");
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $account = $stmt->fetch();
    if($account){
        if($amount <= 0){
            $_SESSION['error'] = "Please enter a valid amount";
            header("Location: withdraw.php");
            exit();
        }
        if($amount > $account['balance']){
            $_SESSION['error'] = "Insufficient funds.";
            header("Location: withdraw.php");
            exit();

        }
        if($amount <= $account['balance'] && $amount > 0){

            $sql = (" UPDATE accounts SET balance = balance - :amount  WHERE user_id = :id ");
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':amount' => $amount,
                ':id' => $_SESSION['user_id']
            ]);
            $sql= ("INSERT INTO transactions(sender_account, receiver_account, type, amount, status)
                VALUES(:sender_account, :receiver_account, 'withdraw', :amount, 'success')");
            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':sender_account' => $account['id'],
                ':receiver_account' => $account['id'],
                ':amount' => $amount
            ]);
            header("Location: dashboard.php");
            exit();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw | MyBank</title>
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
                <li><a href="deposit.php"><span>Deposit</span></a></li>
                <li><a href="withdraw.php" class="active"><span>Withdraw</span></a></li>
                <li><a href="transfer.php"><span>Transfer</span></a></li>
            </ul>
        </nav>

        <main class="main-content">
            <div style="max-width: 600px; margin: 0 auto;">
                <div class="card">
                    <h2 style="margin-bottom: 25px;">Withdraw Funds</h2>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Amount to Withdraw ($)</label>
                            <input type="number" name="amount" placeholder="0.00" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="background: var(--accent-navy);">Process Withdrawal</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>