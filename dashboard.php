<?php
session_start();
require "configue.php";
if(!isset($_SESSION['user_id'])){
    header("Location:login.php");
    exit;
}
$sql=("SELECT * FROM accounts WHERE user_id= :id");
$stmt= $conn->prepare($sql);
$stmt->execute([':id' => $_SESSION['user_id']]);
$account = $stmt->fetch();
if(!$account){
    echo"<script>alert('aucun account trouvé');window.location.href='login.php';</script>";
    exit;
}


$sql=("SELECT * FROM transactions 
        WHERE sender_account = :id OR receiver_account = :id
        ORDER BY created_at DESC LIMIT 3");
$stmt = $conn->prepare($sql);
$stmt->execute([':id' => $account['id']]);
$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | MyBank</title>
    <link rel="stylesheet" href="style.css">
    <style>
.account-box{
    background: linear-gradient(135deg, #1e293b 0%, #0a0e27 100%);
    color: white;
    padding: 20px 15px;
    border-radius: 12px;
    width: fit-content;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    font-family: Arial, sans-serif;
    margin: 10px 0px;

}

.account-box p{
    
    margin: 0;
    font-size: 18px;
    letter-spacing: 1px;
    transition: 0.3s;
}

.account-box span{
    font-weight: bold;
    color: #ffd700;
}

.account-box:hover {
    transform: translateY(-3px);
}
header span{
    color: var(--primary);
}
</style>
</head>
<body>
    <div class="app-wrapper">
        <nav class="sidebar">
            <div class="brand-logo" style="color: white; text-align: left;">My<span>Bank</span></div>
            <ul class="nav-links">
                <li><a href="dashboard.html" class="active"><span>Dashboard</span></a></li>
                <li><a href="deposit.html"><span>Deposit</span></a></li>
                <li><a href="withdraw.html"><span>Withdraw</span></a></li>
                <li><a href="transfer.html"><span>Transfer</span></a></li>
            </ul>
            <div style="margin-top: auto;">
                <a href="login.html" style="color: #ef4444; text-decoration: none; font-size: 14px;">Logout</a>
            </div>
        </nav>

        <main class="main-content">
            <header style="margin-bottom: 40px; display: flex; justify-content: space-between; align-items: center;">
                <h1>Welcome back;<br><span> <?= $_SESSION['user_name']?></span></h1>
                <div class="account-box">
                    <p>Your account number: <span><?= $account['account_number'] ?></span></p>
                </div>
            </header>

            <div class="grid-container">
                <section>
                    <div class="card balance-card">
                        <p style="opacity: 0.8;">Total Balance</p>
                        <h2 class="balance-amount"><?=$account['balance']?> DH</h2>
                    </div>
                        <div class="card">
                            <h3 style="margin-bottom: 20px;">Recent Transactions</h3>
                    <?php foreach($transactions as $t):?>
                        
                            <div class="transaction-item">
                                <div class="transaction-info">
                                    <p><?= $t['type']?> • <?=$t['created_at'] ?></p>
                                </div>
                                <span class="amount-negative"><?= $t['amount']?></span>
                            </div>
                            <?php endforeach ;?>
                        </div>
                </section>
                
                <aside>
                    <div class="card">
                        <h3 style="margin-bottom: 20px;">Quick Actions</h3>
                        <a href="deposit.html" class="btn btn-primary" style="margin-bottom: 10px;">Deposit Money</a>
                        <a href="transfer.html" class="btn" style="background: var(--bg-color); color: var(--text-main); width: 100%;">Transfer Funds</a>
                    </div>
                    <div class="card" style="background: var(--primary); color: white;">
                        <h4>Savings Goal</h4>
                        <p style="font-size: 14px; margin: 10px 0;">New Tesla Model S</p>
                        <div style="background: rgba(0,0,0,0.1); height: 8px; border-radius: 4px; margin: 10px 0;">
                            <div style="background: white; width: 65%; height: 100%; border-radius: 4px;"></div>
                        </div>
                        <p style="font-size: 12px;">65% of $90,000</p>
                    </div>
                </aside>
            </div>
        </main>
    </div>
</body>
</html>