<?php
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

$sql = "SELECT SUM(balance) AS solde_total_banque FROM accounts";
$stmt = $conn->prepare($sql);
$stmt->execute();
$data_solde = $stmt->fetch();
$total_banque = $data_solde['solde_total_banque'] ?? 0;

$sql = "SELECT COUNT(*) AS total FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$stmt = $conn->prepare($sql);
$stmt->execute();
$data_user = $stmt->fetch();
$user_mois = $data_user['total'];

$sql = "SELECT ROUND((COUNT(CASE WHEN balance > 0 THEN 1 END) * 100.0) / NULLIF(COUNT(*), 0), 2) AS taux_activite FROM accounts";
$stmt = $conn->prepare($sql);
$stmt->execute();
$act = $stmt->fetch();
$activite = $act['taux_activite'] ?? 0;

$sql = "SELECT t.*, u.name AS sender_name FROM transactions t
        JOIN accounts a ON t.sender_account = a.id
        JOIN users u ON a.user_id = u.id 
        WHERE t.status = 'success'
        ORDER BY t.created_at DESC LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->execute();
$transactions = $stmt->fetchAll();

$sql = "SELECT type, COUNT(*) as total FROM transactions GROUP BY type";
$stmt = $conn->prepare($sql);
$stmt->execute();

$chart_counts = [
    'transfer' => 0,
    'deposit' => 0,
    'withdraw' => 0
];

while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    $type_bdd = strtolower(trim($row['type']));
    if ($type_bdd == 'transfer' || $type_bdd == 'virement') $chart_counts['transfer'] += (int)$row['total'];
    if ($type_bdd == 'deposit' || $type_bdd == 'depot')    $chart_counts['deposit'] += (int)$row['total'];
    if ($type_bdd == 'withdraw' || $type_bdd == 'retrait') $chart_counts['withdraw'] += (int)$row['total'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank | Dashboard Administration</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="icon" href="../icon's/icon_Banque.png">
    <style>
        :root {
            --primary-color: #2563eb;
            --bg-color: #f8fafc;
            --sidebar-color: #1e293b;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --white: #ffffff;
            --border-color: #e2e8f0;
        }

        body.dark {
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --sidebar-color: #020617;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { 
            background-color: var(--bg-color); 
            color: var(--text-main);
            display: flex; 
            min-height: 100vh; 
            transition: background-color 0.3s, color 0.3s;
        }

        .sidebar {
            width: 260px; height: 100vh; background-color: var(--sidebar-color);
            color: white; position: fixed; padding: 20px;
            left: 0; top: 0;
            display: flex;
            flex-direction: column;
            transition: background-color 0.3s;
        }
        
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        
        .menu-link {
            display: flex; align-items: center; gap: 15px; color: #94a3b8;
            text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px;
            background: transparent;
            border: none;
            width: 100%;
            cursor: pointer;
            text-align: left;
            font-size: 14px;
        }
        .menu-link:hover, .menu-link.active { background-color: var(--primary-color); color: white; }

        .main-wrapper {
            margin-left: 260px; 
            padding: 40px;
            width: calc(100% - 260px);
        }
        
        .logout-box {
            margin-top: auto;  
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 20px;
        }

        .logout-link {
            color: #ef4444 !important;  
        }

        .logout-link:hover {
            background-color: rgba(239, 68, 68, 0.1) !important;
            color: #f87171 !important;
        }

        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
        header h1 { color: var(--text-main); }
        
        .admin-badge {
            background: var(--white); 
            color: var(--text-main);
            padding: 8px 16px; 
            border-radius: 50px; 
            border: 1px solid var(--border-color);
            transition: background-color 0.3s, border-color 0.3s;
        }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; margin-bottom: 32px; }
        
        .stat-card { 
            background: var(--white); 
            padding: 24px; 
            border-radius: 16px; 
            border: 1px solid var(--border-color); 
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: background-color 0.3s, border-color 0.3s;
        }
        .stat-card h3 { font-size: 14px; color: var(--text-muted); margin-bottom: 8px; }
        .stat-card .amount { font-size: 28px; color: #16a34a; font-weight: 700; }

        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; }
      
        @media (max-width: 1100px) {
            .content-grid { grid-template-columns: 1fr; }
        }

        .card-section { 
            background: var(--white); 
            padding: 24px; 
            border-radius: 16px; 
            border: 1px solid var(--border-color);
            transition: background-color 0.3s, border-color 0.3s;
        }
        .card-section h2 { color: var(--text-main); margin-bottom: 15px; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; font-size: 12px; color: var(--text-muted); border-bottom: 1px solid var(--border-color); }
        td { padding: 16px 12px; border-bottom: 1px solid var(--border-color); font-size: 14px; color: var(--text-main); }
        
        .status { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; background: #dcfce7; color: #15803d; }
        
        .chart-box { position: relative; height: 300px; width: 100%; }
    </style>
</head>
<body id="body">
    <!-- Check and apply theme instantly before UI renders to avoid white flash -->
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <aside class="sidebar">
        <div class="logo"><i class="fas fa-university"></i> MyBank</div>
        <button id="darkBtn" class="menu-link">
            <i class="fas fa-moon" id="darkIcon"></i> <span id="darkText">Dark Mode</span>
        </button>
        <nav style="display: flex; flex-direction: column; height: 100%;">
            <a href="dashboard.php" class="menu-link active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
            <a href="comptes.php" class="menu-link"><i class="fas fa-wallet"></i> Comptes</a>
            <a href="transactions.php" class="menu-link"><i class="fas fa-exchange-alt"></i> Transactions</a>
            <a href="parametre.php" class="menu-link "><i class="fas fa-cog"></i> Paramètres</a>
            <div class="logout-box">
                <a href="../login.php" class="menu-link logout-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>
    </aside>

    <main class="main-wrapper">
        <header>
            <h1>Tableau de Bord</h1>
            <div class="admin-badge">
                <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong>
            </div>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Solde Total</h3>
                <div class="amount"><?= number_format($total_banque, 2) ?> DH</div>
            </div>
            <div class="stat-card">
                <h3>Nouveaux Clients</h3>
                <div class="amount"><?= $user_mois ?> <small style="color: var(--text-muted); font-weight:lighter; font-size: 16px;"> ce mois-ci</small></div>
            </div>
            <div class="stat-card">
                <h3>Taux d'activité</h3>
                <div class="amount"><?= $activite ?>%</div>
            </div>
        </div>

        <div class="content-grid">
            <section class="card-section">
                <h2>Transactions Récentes</h2>
                <table>
                    <thead><tr><th>Client</th><th>Type</th><th>Montant</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php foreach($transactions as $tr): ?>
                        <tr>
                            <td><?= htmlspecialchars($tr['sender_name']) ?></td>
                            <td><?= ucfirst(htmlspecialchars($tr['type'])) ?></td>
                            <td><?= number_format($tr['amount'], 2) ?> DH</td>
                            <td><span class="status"><?= htmlspecialchars($tr['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section class="card-section">
                <h2>Analyse des Flux</h2>
                <div class="chart-box"><canvas id="myBankChart"></canvas></div>
            </section>
        </div>
    </main>

    <script>
        const counts = <?= json_encode(array_values($chart_counts)) ?>;
        const ctx = document.getElementById('myBankChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Transfers', 'Deposits', 'Withdrawals'],
                datasets: [{
                    label: 'Nombre de transactions',
                    data: counts,
                    backgroundColor: ['#2563eb', '#22c55e', '#ef4444'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false 
                    }
                },
                scales: { 
                    y: { 
                        beginAtZero: true,
                        ticks: { stepSize: 1 },
                        grid: {
                            display: false 
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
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

        // Sync initial state with current theme
        if (localStorage.getItem('theme') === 'dark') {
            body.classList.add('dark');
            updateButtonUI(true);
        }
    </script>
</body>
</html>