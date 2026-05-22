<?php 
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'GET'){

    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    $sql = "SELECT * FROM users u
            JOIN accounts a ON a.user_id = u.id
            WHERE u.id = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':id' => $id
    ]);

    $acc = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if(!empty($acc)){

        $sql = "SELECT * FROM accounts 
                WHERE user_id = :id";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        $acc_id = $stmt->fetch(PDO::FETCH_ASSOC);

        /* =========================
           STATISTIQUES
        ==========================*/

        $sql = "SELECT 

        SUM(
            CASE 
                WHEN type = 'deposit'
                AND receiver_account = :account_id
                THEN amount

                WHEN type = 'transfer'
                AND receiver_account = :account_id
                THEN amount

                ELSE 0
            END
        ) AS total_depot,

        SUM(
            CASE 
                WHEN type = 'withdraw'
                AND sender_account = :account_id
                THEN amount

                WHEN type = 'transfer'
                AND sender_account = :account_id
                THEN amount

                ELSE 0
            END
        ) AS total_retrait,

        COUNT(
            CASE 
                WHEN (
                    type = 'deposit'
                    AND receiver_account = :account_id
                )

                OR (
                    type = 'transfer'
                    AND receiver_account = :account_id
                )

                THEN 1
            END
        ) AS nb_depot,

        COUNT(
            CASE 
                WHEN (
                    type = 'withdraw'
                    AND sender_account = :account_id
                )

                OR (
                    type = 'transfer'
                    AND sender_account = :account_id
                )

                THEN 1
            END
        ) AS nb_retrait

        FROM transactions";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':account_id' => $acc_id['id']
        ]);

        $transactions = $stmt->fetch(PDO::FETCH_ASSOC);

        $total_depot = $transactions['total_depot'] ?? 0;
        $total_retrait = $transactions['total_retrait'] ?? 0;

        $nb_depot = $transactions['nb_depot'] ?? 0;
        $nb_retrait = $transactions['nb_retrait'] ?? 0;

        $total_op = $nb_depot + $nb_retrait;

        /* =========================
           CHART DATA
        ==========================*/

        $sql = "SELECT 

        MONTHNAME(created_at) AS mois,

        SUM(
            CASE 
                WHEN type = 'deposit'
                AND receiver_account = :account_id
                THEN amount

                WHEN type = 'transfer'
                AND receiver_account = :account_id
                THEN amount

                ELSE 0
            END
        ) AS depot,

        SUM(
            CASE 
                WHEN type = 'withdraw'
                AND sender_account = :account_id
                THEN amount

                WHEN type = 'transfer'
                AND sender_account = :account_id
                THEN amount

                ELSE 0
            END
        ) AS retrait

        FROM transactions

        WHERE sender_account = :account_id
        OR receiver_account = :account_id

        GROUP BY YEAR(created_at), MONTH(created_at)

        ORDER BY YEAR(created_at), MONTH(created_at)";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':account_id' => $acc_id['id']
        ]);

        $chartData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $months = [];
        $depots = [];
        $retraits = [];

        foreach($chartData as $row){

            $months[] = $row['mois'];

            $depots[] = $row['depot'];

            $retraits[] = $row['retrait'];
        }
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Statistiques du Compte</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --success: #22c55e;
            --danger: #ef4444;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); display: flex; }
        
        .sidebar { width: 260px; height: 100vh; background-color: var(--sidebar-color); color: white; position: fixed; padding: 20px; }
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        .menu-link { display: flex; align-items: center; gap: 15px; color: #94a3b8; text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px; }
        .menu-link:hover, .menu-link.active { background-color: var(--primary-color); color: white; }
        
        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 30px; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        .account-card { background: var(--white); padding: 20px; border-radius: 12px; border: 1px solid var(--border-color); margin-bottom: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .account-card h2 { color: var(--primary-color); margin-bottom: 10px; }
        .account-details { display: flex; gap: 40px; color: var(--text-muted); font-size: 14px; }
        .account-details strong { color: var(--text-main); }

        .stats-grid { display: flex; gap: 20px; margin-bottom: 30px; }
        .stat-box { flex: 1; background: var(--white); padding: 25px; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .icon-depot { background: #dcfce7; color: var(--success); }
        .icon-retrait { background: #fee2e2; color: var(--danger); }
        .icon-total { background: #e0f2fe; color: var(--primary-color); }
        
        .stat-info h3 { font-size: 14px; color: var(--text-muted); margin-bottom: 5px; text-transform: uppercase; }
        .stat-info p { font-size: 22px; font-weight: 700; color: var(--text-main); }

        .btn-back { display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: var(--text-main); background: #e2e8f0; padding: 10px 16px; border-radius: 8px; font-weight: 600; transition: 0.2s; }
        .btn-back:hover { background: #cbd5e1; }
    </style>
     
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    
    <div class="sidebar">
        <div class="logo"><i class="fas fa-university"></i> MyBank</div>
        <nav>
            <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
            <a href="comptes.php" class="menu-link active"><i class="fas fa-wallet"></i> Comptes</a>
            <a href="transactions.php" class="menu-link"><i class="fas fa-exchange-alt"></i> Transactions</a>
            <a href="parametre.php" class="menu-link"><i class="fas fa-cog"></i> Paramètres</a>
        </nav>
    </div>

    
    <div class="main-content">
        <div class="header-flex">
            <h1>Statistiques d'Activité</h1>
            <a href="comptes.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>

        <?php foreach($acc as $client):?>
        <div class="account-card">
            <h2><?= $client['name']?></h2>
            <div class="account-details">
                <p>N° Compte (RIB) : <strong><?= $client['account_number']?></strong></p>
                <p>Solde Actuel : <strong><?= $client['balance']?> DH</strong></p>
            </div>
        </div>
        

        <div class="stats-grid">
   
            <div class="stat-box">
                <div class="stat-icon icon-depot"><i class="fas fa-arrow-down"></i></div>
                <div class="stat-info">
                    <h3>Total des Dépôts</h3>
                    <p>+ <?= $total_depot ?> DH</p>
                    <span style="font-size: 12px; color: var(--text-muted);"><?= $nb_depot ?> opérations effectuées</span>
                </div>
            </div>
 
            <div class="stat-box">
                <div class="stat-icon icon-retrait"><i class="fas fa-arrow-up"></i></div>
                <div class="stat-info">
                    <h3>Total des Retraits</h3>
                    <p>- <?= $total_retrait ?> DH</p>
                    <span style="font-size: 12px; color: var(--text-muted);"><?= $nb_retrait ?> opérations effectuées</span>
                </div>
            </div>
 
            <div class="stat-box">
                <div class="stat-icon icon-total"><i class="fas fa-calculator"></i></div>
                <div class="stat-info">
                    <h3>Mouvements de fonds</h3>
                    <p><?= $total_op ?> Opérations</p>
                    <span style="font-size: 12px; color: var(--text-muted);">Dépôts & Retraits cumulés</span>
                </div>
            </div>
        </div>
        <?php endforeach ?>
        <div class="chart-container" style="background: var(--white); padding: 25px; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-top: 25px;">
            <h3 style="font-size: 16px; color: var(--text-main); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-chart-line" style="color: var(--primary-color);"></i> Comparatif des Mouvements (Dépôts vs Retraits)
            </h3>
            <div style="position: relative; height:320px; width:100%;">
                <canvas id="doubleTradingChart"></canvas>
            </div>
        </div>
    </div>

 
    <script>
        const ctx = document.getElementById('doubleTradingChart').getContext('2d');
        
 
        const depositGradient = ctx.createLinearGradient(0, 0, 0, 300);
        depositGradient.addColorStop(0, 'rgba(34, 197, 94, 0.2)');
        depositGradient.addColorStop(1, 'rgba(34, 197, 94, 0.0)');

 
        const withdrawGradient = ctx.createLinearGradient(0, 0, 0, 300);
        withdrawGradient.addColorStop(0, 'rgba(239, 68, 68, 0.2)');
        withdrawGradient.addColorStop(1, 'rgba(239, 68, 68, 0.0)');

        const doubleChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($months) ?>,
                datasets: [
                    {
                        label: 'Dépôts (Deposit)',
                        data: <?= json_encode($depots) ?>,
                        borderColor: '#22c55e',
                        borderWidth: 3,
                        pointBackgroundColor: '#22c55e',
                        pointHoverRadius: 6,
                        tension: 0.35,
                        fill: true,
                        backgroundColor: depositGradient
                    },
                    {
                        label: 'Retraits (Withdraw)',
                        data: <?= json_encode($retraits) ?>,
                        borderColor: '#ef4444',
                        borderWidth: 3,
                        pointBackgroundColor: '#ef4444',
                        pointHoverRadius: 6,
                        tension: 0.35,
                        fill: true,
                        backgroundColor: withdrawGradient
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            font: { family: 'Inter', size: 13, weight: '600' },
                            boxWidth: 12,
                            boxHeight: 12,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleFont: { family: 'Inter', size: 13 },
                        bodyFont: { family: 'Inter', size: 14, weight: 'bold' },
                        padding: 12,
                        cornerRadius: 8,
                        usePointStyle: true,
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.dataset.label.split(' ')[0] + ' : ' + context.parsed.y.toLocaleString() + ' DH';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Inter', size: 12 }, color: '#64748b' }
                    },
                    y: {
                        grid: { color: '#f1f5f9' },
                        ticks: { 
                            font: { family: 'Inter', size: 12 }, 
                            color: '#64748b',
                            callback: function(value) { return value.toLocaleString() + ' DH'; }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>