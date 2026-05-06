<?php
session_start();
require "../configue.php";
if(!isset($_SESSION['id'])){
    header("Location:login.php");
    exit;
}
$sql = ("SELECT SUM(balance) AS solde_total_banque FROM accounts; ");
$stmt = $conn->prepare($sql);
$stmt->execute();
$data = $stmt->fetch();

$total_banque = $data['solde_total_banque'];


// partie de client
$sql =  ("SELECT COUNT(*) AS total FROM users 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY);");
$stmt= $conn->prepare($sql);
$stmt->execute();
$data_user = $stmt->fetch();
$user_mois = $data_user['total'];

// partie d'activité
$sql = ("SELECT ROUND(
        (COUNT(CASE WHEN balance > 0 THEN 1 END) * 100.0) / NULLIF(COUNT(*), 0), 
        2) AS taux_activite FROM accounts;");
$stmt = $conn->prepare($sql);
$stmt->execute();
$act = $stmt->fetch();
$activite = $act['taux_activite'];
 
// partie trans
$sql = "SELECT t.*, u.name AS sender_name FROM transactions t
        JOIN accounts a ON t.sender_account = a.id
        JOIN users u ON a.user_id = u.id 
        WHERE t.status = 'success'
        ORDER BY t.created_at DESC LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->execute();
$transactions = $stmt->fetchAll();
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank | Dashboard Administration</title>
    
    <!-- Polices et Icones -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1e40af;
            --sidebar: #0f172a;
            --bg-body: #f1f5f9;
            --white: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success: #22c55e;
            --danger: #ef4444;
        }

        * {
            margin: 0; padding: 0; box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: 260px;
            background-color: var(--sidebar);
            color: white;
            position: fixed;
            height: 100vh;
            padding: 24px;
            display: flex;
            flex-direction: column;
        }

        .logo {
            font-size: 22px;
            font-weight: 800;
            color: #3b82f6;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links { list-style: none; flex-grow: 1; }
        .nav-item { margin-bottom: 8px; }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #94a3b8;
            text-decoration: none;
            padding: 12px;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
        }
        .nav-link:hover, .nav-link.active {
            background: rgba(37, 99, 235, 0.1);
            color: #3b82f6;
        }
        .nav-link.active { background: var(--primary); color: white; }

        /* --- MAIN CONTENT --- */
        .main-wrapper {
            margin-left: 260px;
            width: calc(100% - 260px);
            padding: 40px;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: var(--white);
            padding: 8px 16px;
            border-radius: 50px;
            border: 1px solid var(--border);
        }

        /* --- STATS CARDS --- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: var(--white);
            padding: 24px;
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .stat-card h3 { font-size: 14px; color: var(--text-muted); margin-bottom: 8px; }
        .stat-card .amount { font-size: 28px; color:green; font-weight: 700; }
        .stat-card .badge {
            display: inline-block;
            margin-top: 10px;
            font-size: 12px;
            padding: 4px 8px;
            border-radius: 6px;
            font-weight: 600;
        }
        .badge-up { background: #dcfce7; color: #166534; }

        /* --- CONTENT GRID (Table + Chart) --- */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }

        .card-section {
            background: var(--white);
            padding: 24px;
            border-radius: 16px;
            border: 1px solid var(--border);
        }

        .card-section h2 { font-size: 18px; margin-bottom: 20px; }

        /* --- TABLE STYLE --- */
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; font-size: 12px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border); }
        td { padding: 16px 12px; border-bottom: 1px solid var(--border); font-size: 14px; }
        
        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
        .status-paid { background: #dcfce7; color: #15803d; }
        .status-wait { background: #fef9c3; color: #a16207; }

        /* --- CHART CONTAINER --- */
        .chart-box {
            position: relative;
            height: 300px;
            width: 100%;
        }

    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="logo"><i class="fas fa-shield-halved"></i> MyBank</div>
        <ul class="nav-links">
            <li class="nav-item"><a href="#" class="nav-link active"><i class="fas fa-grid-2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-users"></i> Clients</a></li>
            <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-exchange-alt"></i> Transactions</a></li>
            <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-wallet"></i> Comptes</a></li>
            <li class="nav-item" style="margin-top: 30px;"><a href="#" class="nav-link" style="color: var(--danger);"><i class="fas fa-power-off"></i> Déconnexion</a></li>
        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-wrapper">
        <header>
            <h1>Tableau de Bord</h1>
            <div class="user-info">
                <strong><?= $_SESSION['username']?></strong>
                <div style="width: 35px; height: 35px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-user"></i>
                </div>
            </div>
        </header>

        <!-- CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Solde Total Banque</h3>
                <div class="amount"><?= $total_banque ?> DH</div>
            </div>
            <div class="stat-card">
                <h3>Nouveaux Clients</h3>
                <div class="amount"><?= $user_mois ?> <small>ce mois-ci</small></div>
            </div>
            <div class="stat-card">
                <h3>Taux d'activité</h3>
                <div class="amount"><?=$activite?>%</div>
            </div>
        </div>

        <!-- GRID BAS -->
        <div class="content-grid">
            <!-- TABLEAU -->
            <section class="card-section">
                <h2>Transactions Récentes</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Bénéficiaire</th>
                            <th>Type</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($transactions as $tr): ?>
                        <tr>
                            <td><?= $tr['sender_name'] ?></strong></td>
                            <td><?= $tr['type']?></td>
                            <td><?= $tr['amount']?></td>
                            <td><span class="status status-paid"><?= $tr['status']?></span></td>
                        </tr>
                        <?php endforeach;?>
                    </tbody>
                </table>
            </section>

            <!-- CHART -->
            <section class="card-section">
                <h2>Analyse des Flux</h2>
                <div class="chart-box">
                    <canvas id="myBankChart"></canvas>
                </div>
            </section>
        </div>
    </main>

    <!-- SCRIPT CHART.JS -->
    <script>
        const ctx = document.getElementById('myBankChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Virements', 'Dépôts', 'Retraits'],
                datasets: [{
                    data: [45, 30, 25],
                    backgroundColor: ['#2563eb', '#22c55e', '#ef4444'],
                    hoverOffset: 20,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 25,
                            usePointStyle: true,
                            font: { size: 12, weight: '600' }
                        }
                    }
                },
                cutout: '75%'
            }
        });
    </script>
</body>
</html>