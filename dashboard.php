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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
 
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #2563eb;
            --bg-color: #f8fafc;
            --sidebar-color: #1e293b;
            --sidebar-hover: #334155;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --white: #ffffff;
            --border-color: #e2e8f0;
            --btn-secondary-bg: #f1f5f9;
            --btn-secondary-text: #1e293b;
            --menu-link-color: #94a3b8;
        }

        body.dark {
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --sidebar-color: #020617;
            --sidebar-hover: #0f172a;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
            --btn-secondary-bg: #334155;
            --btn-secondary-text: #f8fafc;
            --menu-link-color: #94a3b8;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            transition: background-color 0.3s, color 0.3s;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        h1, h2, h3, p, span, th, td {
            transition: color 0.3s;
        }
        
        /* --- SIDEBAR --- */
        .sidebar {
            background-color: var(--sidebar-color) !important;
            transition: background-color 0.3s;
            display: flex;
            flex-direction: column;
            width: 260px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            padding: 24px 16px;
            box-sizing: border-box;
            z-index: 100;
        }

        .brand-logo {
            font-size: 24px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 32px;
            padding-left: 12px;
            letter-spacing: 0.5px;
        }

        .brand-logo span {
            color: var(--primary-color) !important;
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .nav-links li {
            width: 100%;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            color: var(--menu-link-color);
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s ease-in-out;
            background: transparent;
            border: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            box-sizing: border-box;
        }

        .nav-item i {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        .nav-item:hover {
            background-color: var(--sidebar-hover);
            color: #ffffff;
            padding-left: 20px;
        }

        .nav-item.active {
            background-color: var(--primary-color);
            color: #ffffff;
            border-left: 4px solid #ffffff;
            border-radius: 4px 8px 8px 4px;
        }

        /* Footer de la sidebar regroupant Dark Mode et Logout */
        .sidebar-footer {
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            color: #f87171;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .logout-btn:hover {
            background-color: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            padding-left: 20px;
        }

        .app-wrapper {
            display: flex;
        }
        .main-content {
            margin-left: 260px;
            width: calc(100% - 260px);
            padding: 40px;
            box-sizing: border-box;
        }

        .card, .chart-card {
            background: var(--white) !important;
            border: 1px solid var(--border-color);
            color: var(--text-main) !important;
            transition: background-color 0.3s, border-color 0.3s, color 0.3s;
        }

        h1 span, header span {
            color: var(--primary-color) !important;
        }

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
        .account-box p { margin: 0; font-size: 18px; letter-spacing: 1px; color: white !important; }
        .account-box span { font-weight: bold; color: #ffd700 !important; }
        .account-box:hover { transform: translateY(-3px); transition: 0.3s; }
        
        .chart-card {
            margin-top: 20px;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .transaction-item {
            color: var(--text-main) !important;
            border-bottom: 1px solid var(--border-color);
        }

        .transaction-item p {
            color: var(--text-muted) !important;
        }

        .btn-secondary-custom {
            background: var(--btn-secondary-bg) !important;
            color: var(--btn-secondary-text) !important;
            border: 1px solid var(--border-color) !important;
            transition: background-color 0.3s, color 0.3s !important;
        }
    </style>
</head>
<body id="body">
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <div class="app-wrapper">
        <nav class="sidebar">
            <div class="brand-logo">My<span>Bank</span></div>
            
            <ul class="nav-links">
                <li>
                    <a href="dashboard.php" class="nav-item active">
                        <i class="fas fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="deposit.php" class="nav-item">
                        <i class="fas fa-wallet"></i>
                        <span>Deposit</span>
                    </a>
                </li>
                <li>
                    <a href="withdraw.php" class="nav-item">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Withdraw</span>
                    </a>
                </li>
                <li>
                    <a href="transfer.php" class="nav-item">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Transfer</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-footer">
                <button id="darkBtn" class="nav-item">
                    <i class="fas fa-moon" id="darkIcon"></i>
                    <span id="darkText">Dark Mode</span>
                </button>
                <a href="Logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </nav>

        <main class="main-content">
            <header style="margin-bottom: 40px; display: flex; justify-content: space-between; align-items: center;">
                <h1 style="color: var(--text-main);">Welcome back;<br><span> <?= htmlspecialchars($_SESSION['user_name'] ?? 'Client') ?></span></h1>
                <div class="account-box">
                    <p>Your account number: <span><?= htmlspecialchars($account['account_number']) ?></span></p>
                </div>
            </header>

            <div class="grid-container">
                <section>
                    <div class="card balance-card" style="background: var(--white);">
                        <p style="color: var(--text-muted);">Total Balance</p>
                        <h2 class="balance-amount" style="color: var(--text-main);"><?=$account['balance']?> DH</h2>
                    </div>
                    <div class="card" style="margin-top: 20px;">
                        <h3 style="margin-bottom: 20px; color: var(--text-main);">Recent Transactions</h3>
                        <?php foreach($transactions as $t):?>
                            <div class="transaction-item" style="display: flex; justify-content: space-between; padding: 10px 0;">
                                <div class="transaction-info">
                                    <p style="margin:0;"><?= ucfirst(htmlspecialchars($t['type']))?> • <?= htmlspecialchars($t['created_at']) ?></p>
                                </div>
                                <span class="amount" style="font-weight: 600;"><?= number_format($t['amount'], 2) ?> DH</span>
                            </div>
                        <?php endforeach ;?>
                    </div>
                </section>
                
                <aside>
                    <div class="card">
                        <h3 style="margin-bottom: 20px; color: var(--text-main);">Quick Actions</h3>
                        <a href="deposit.php" class="btn btn-primary" style="margin-bottom: 10px; display: block; text-align: center; text-decoration: none;">Deposit Money</a>
                        <a href="transfer.php" class="btn btn-secondary-custom" style="width: 100%; display: block; text-align: center; text-decoration: none; border-radius: 6px; padding: 10px;">Transfer Funds</a>
                    </div>
                    
                    <div class="chart-card">
                        <h3 style="margin-bottom: 15px; font-size: 16px; color: var(--text-main);">Analyse d'activité (DH)</h3>
                        <div style="position: relative; height: 250px; width: 100%;">
                            <canvas id="clientActivityChart"></canvas>
                        </div>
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
                    data: [<?= (float)$depot_total ?>, <?= (float)$transfer_total ?>],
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

    <script>
        const darkBtn = document.getElementById('darkBtn');
        const body = document.getElementById('body');
        const darkIcon = document.getElementById('darkIcon');
        const darkText = document.getElementById('darkText');

        function updateButtonUI(isDark) {
            if (isDark) {
                darkIcon.className = "fas fa-sun";
                darkText.textContent = "Light Mode";
            } else {
                darkIcon.className = "fas fa-moon";
                darkText.textContent = "Dark Mode";
            }
        }

        darkBtn.addEventListener('click', () => {
            body.classList.toggle('dark');
            const isDark = body.classList.contains('dark');
            
            if (isDark) {
                localStorage.setItem('theme', 'dark');
            } else {
                localStorage.setItem('theme', 'light');
            }
            updateButtonUI(isDark);
        });

        if (localStorage.getItem('theme') === 'dark') {
            body.classList.add('dark');
            updateButtonUI(true);
        }
    </script>
</body>
</html>