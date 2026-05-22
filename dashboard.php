<?php
session_start();

require "configue.php";
if(!isset($_SESSION['user_id'])){
    header("Location:login.php");
    exit;
}

$sql = "SELECT * FROM accounts WHERE user_id = :id";
$stmt = $conn->prepare($sql);
$stmt->execute([':id' => $_SESSION['user_id']]);
$account = $stmt->fetch();

if(!$account){
    echo "<script>alert('aucun account trouvé');window.location.href='login.php';</script>";
    exit;
}
 
$sql = "SELECT * FROM transactions 
        WHERE (sender_account = :id OR receiver_account = :id)
        AND status = 'success'
        ORDER BY created_at DESC LIMIT 3";
$stmt = $conn->prepare($sql);
$stmt->execute([':id' => $account['id']]);
$transactions = $stmt->fetchAll();


$sql_stats = "SELECT type, SUM(amount) as total FROM transactions 
              WHERE (sender_account = :id OR receiver_account = :id) 
              AND status = 'success' GROUP BY type";
$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->execute([':id' => $account['id']]);
$stats_data = $stmt_stats->fetchAll(PDO::FETCH_KEY_PAIR);


$depot_total = $stats_data['deposit'] ?? 0;
$transfer_total = ($stats_data['transfer'] ?? 0) + ($stats_data['withdraw'] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | MyBank</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="icon's/icon_Banque.png">
 
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .account-box {
            background: linear-gradient(135deg, #1e293b 0%, #0a0e27 100%);
            color: white;
            padding: 20px 15px;
            border-radius: 12px;
            width: fit-content;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            font-family: Arial, sans-serif;
            margin: 10px 0px;
        }
        .account-box p { margin: 0; font-size: 18px; letter-spacing: 1px; }
        .account-box span { font-weight: bold; color: #ffd700; }
        .account-box:hover { transform: translateY(-3px); transition: 0.3s; }
        header span { color: var(--primary); }
        
 
        .chart-card {
            margin-top: 20px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .dark{
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --sidebar-color: #020617;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
        }
    </style>
</head>
<body id="body">
    <div class="app-wrapper">
        <nav class="sidebar">
            <div class="brand-logo" style="color: white; text-align: left;">My<span>Bank</span></div>
            <ul class="nav-links">
                <button id="darkBtn" class="menu-link" style="border:none; width:100%; cursor:pointer;">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
                <li><a href="dashboard.php" class="active"><span>Dashboard</span></a></li>
                <li><a href="deposit.php"><span>Deposit</span></a></li>
                <li><a href="withdraw.php"><span>Withdraw</span></a></li>
                <li><a href="transfer.php"><span>Transfer</span></a></li>
            </ul>
            <div style="margin-top: auto;">
                <a href="Logout.php" style="color: #ef4444; text-decoration: none; font-size: 14px;">Logout</a>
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
                    <div class="card" style="margin-top: 20px;">
                        <h3 style="margin-bottom: 20px;">Recent Transactions</h3>
                        <?php foreach($transactions as $t):?>
                            <div class="transaction-item">
                                <div class="transaction-info">
                                    <p><?= ucfirst($t['type'])?> • <?=$t['created_at'] ?></p>
                                </div>
                                <span class="amount"><?= $t['amount']?> DH</span>
                            </div>
                        <?php endforeach ;?>
                    </div>



                </section>
                
                <aside>
                    <div class="card">
                        <h3 style="margin-bottom: 20px;">Quick Actions</h3>
                        <a href="deposit.php" class="btn btn-primary" style="margin-bottom: 10px; display: block; text-align: center; text-decoration: none;">Deposit Money</a>
                        <a href="transfer.php" class="btn" style="background: #f1f5f9; color: #1e293b; width: 100%; display: block; text-align: center; text-decoration: none; border: 1px solid #e2e8f0;">Transfer Funds</a>
                    </div>
                    <!-- LE CHART ICI -->
                    <div class="chart-card">
                        <h3 style="margin-bottom: 15px; font-size: 16px;">Analyse d'activité (DH)</h3>
                        <canvas id="clientActivityChart" style="max-height: 250px;"></canvas>
                    </div>
                </aside>
            </div>
        </main>
    </div>

    <script>
        const ctx = document.getElementById('clientActivityChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',  
            data: {
                labels: ['Entrées (Dépôts)', 'Sorties (Transferts/Retraits)'],
                datasets: [{
                    label: 'Volume en DH',
                    data: [<?= $depot_total ?>, <?= $transfer_total ?>],
                    backgroundColor: ['#22c55e', '#ef4444'],
                    borderRadius: 8,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, grid: { display: false } },
                    x: { grid: { display: false } }
                }
            }
        });
    </script>

    <!-- dark mode scrpipt -->
<script>

const darkBtn = document.getElementById('darkBtn');
const body = document.getElementById('body');

darkBtn.addEventListener('click', () => {

    body.classList.toggle('dark');

    if(body.classList.contains('dark')){

        localStorage.setItem('theme', 'dark');

    }else{

        localStorage.setItem('theme', 'light');
    }
});

if(localStorage.getItem('theme') === 'dark'){

    body.classList.add('dark');
}

</script>
</body>
</html>