<?php 
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

// Initialisation des variables pour éviter les erreurs de variables indéfinies
$total_depot = 0;
$total_retrait = 0;
$nb_depot = 0;
$nb_retrait = 0;
$total_op = 0;
$months = [];
$depots = [];
$retraits = [];
$client_info = null;

if($_SERVER['REQUEST_METHOD'] == 'GET'){

    // L'ID reçu est l'ID de l'utilisateur (u.id) passé depuis comptes.php
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if ($id > 0) {
        // 1. Récupérer les infos du client et de son compte associé
        $sql = "SELECT u.name, a.id AS account_id, a.account_number, a.balance 
                FROM users u
                JOIN accounts a ON a.user_id = u.id
                WHERE u.id = :id LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        $client_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if($client_info){
            $account_id = $client_info['account_id'];

            // 2. Requête Globale pour les compteurs (Boîtes de statistiques)
            $sql = "SELECT 
                SUM(CASE WHEN (type = 'deposit' OR type = 'transfer') AND receiver_account = :account_id THEN amount ELSE 0 END) AS total_depot,
                SUM(CASE WHEN (type = 'withdraw' OR type = 'transfer') AND sender_account = :account_id THEN amount ELSE 0 END) AS total_retrait,
                COUNT(CASE WHEN (type = 'deposit' OR type = 'transfer') AND receiver_account = :account_id THEN 1 END) AS nb_depot,
                COUNT(CASE WHEN (type = 'withdraw' OR type = 'transfer') AND sender_account = :account_id THEN 1 END) AS nb_retrait
                FROM transactions";

            $stmt = $conn->prepare($sql);
            $stmt->execute([':account_id' => $account_id]);
            $transactions = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($transactions) {
                $total_depot = $transactions['total_depot'] ?? 0;
                $total_retrait = $transactions['total_retrait'] ?? 0;
                $nb_depot = $transactions['nb_depot'] ?? 0;
                $nb_retrait = $transactions['nb_retrait'] ?? 0;
                $total_op = $nb_depot + $nb_retrait;
            }

            // 3. Requête par mois pour le Graphique Chart.js (Strictement filtrée)
            $sql = "SELECT 
                MONTHNAME(created_at) AS mois,
                SUM(CASE WHEN (type = 'deposit' OR type = 'transfer') AND receiver_account = :account_id THEN amount ELSE 0 END) AS depot,
                SUM(CASE WHEN (type = 'withdraw' OR type = 'transfer') AND sender_account = :account_id THEN amount ELSE 0 END) AS retrait
                FROM transactions
                WHERE sender_account = :account_id OR receiver_account = :account_id
                GROUP BY YEAR(created_at), MONTH(created_at), MONTHNAME(created_at)
                ORDER BY YEAR(created_at), MONTH(created_at)";

            $stmt = $conn->prepare($sql);
            $stmt->execute([':account_id' => $account_id]);
            $chartData = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach($chartData as $row){
                $months[] = $row['mois'];
                $depots[] = (float)$row['depot'];
                $retraits[] = (float)$row['retrait'];
            }
        }
    }
}

// Valeurs par défaut pour éviter que Chart.js ne plante si le compte est tout neuf (0 transaction)
if (empty($months)) {
    $months = ['Aucune activité'];
    $depots = [0];
    $retraits = [0];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank | Statistiques du Compte</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            --warning: #f59e0b;
            --table-header-bg: #f1f5f9;
            --input-bg: #ffffff;
            --card-title-border: #f1f5f9;
        }

        body.dark {
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --sidebar-color: #0f172a;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
            --table-header-bg: #1e293b;
            --input-bg: #0f172a;
            --card-title-border: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { 
            background-color: var(--bg-color); 
            color: var(--text-main);
            display: flex; 
            min-height: 100vh; 
            transition: background-color 0.3s, color 0.3s;
        }

        h1, h2, h3, p, span, input, label, .account-card, .stat-box, .chart-container, .menu-link { transition: color 0.3s, background-color 0.3s, border-color 0.3s; }

        /* SIDEBAR UNIFORMISÉE */
        .sidebar {
            width: 260px; height: 100vh; background-color: var(--sidebar-color);
            color: white; position: fixed; padding: 20px;
            left: 0; top: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-right: 1px solid var(--border-color);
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

        .dark-mode-btn { background: none; border: none; color: #94a3b8; padding: 12px 15px; text-align: left; font-size: 16px; cursor: pointer; display: flex; align-items: center; gap: 15px; border-radius: 8px; transition: 0.3s; width: 100%; margin-top: auto; }
        .dark-mode-btn:hover { background-color: #334155; color: white; }

        .logout-box {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 15px;
            margin-top: 15px;
        }
        .logout-link { color: #ef4444 !important; }
        .logout-link:hover { background-color: rgba(239, 68, 68, 0.1) !important; color: #f87171 !important; }

        /* CONTENU MAIN */
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
        header h1 { color: var(--text-main); }
        
        .admin-badge {
            background: var(--white); color: var(--text-main);
            padding: 8px 16px; border-radius: 50px; border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .account-card { background: var(--white); padding: 25px; border-radius: 16px; border: 1px solid var(--border-color); margin-bottom: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .account-card h2 { color: var(--primary-color); margin-bottom: 12px; font-size: 22px; }
        .account-details { display: flex; gap: 40px; color: var(--text-muted); font-size: 14px; }
        .account-details strong { color: var(--text-main); }

        .stats-grid { display: flex; gap: 20px; margin-bottom: 30px; }
        .stat-box { flex: 1; background: var(--white); padding: 25px; border-radius: 16px; border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        
        .icon-depot { background: #dcfce7; color: var(--success); }
        body.dark .icon-depot { background: rgba(34, 197, 94, 0.15); }
        .icon-retrait { background: #fee2e2; color: var(--danger); }
        body.dark .icon-retrait { background: rgba(239, 68, 68, 0.15); }
        .icon-total { background: #e0f2fe; color: var(--primary-color); }
        body.dark .icon-total { background: rgba(37, 99, 235, 0.15); }
        
        .stat-info h3 { font-size: 13px; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
        .stat-info p { font-size: 22px; font-weight: 700; color: var(--text-main); }

        .btn-back { display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: var(--text-main); background: var(--white); border: 1px solid var(--border-color); padding: 10px 18px; border-radius: 8px; font-weight: 600; transition: 0.2s; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .btn-back:hover { background: #cbd5e1; color: #1e293b; }
        body.dark .btn-back:hover { background: #334155; color: white; }

        .error-card { background: #fee2e2; color: #b91c1c; padding: 20px; border-radius: 8px; border: 1px solid #fca5a5; text-align: center; font-weight: 600; }
        body.dark .error-card { background-color: #7f1d1d; color: #fca5a5; border: 1px solid #b91c1c; }
    </style>
     
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body id="body">

    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <aside class="sidebar">
        <div>
            <div class="logo"><i class="fas fa-university"></i> MyBank</div>
            <nav style="display: flex; flex-direction: column;">
                <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
                <a href="comptes.php" class="menu-link active"><i class="fas fa-wallet"></i> Comptes</a>
                <a href="transactions.php" class="menu-link"><i class="fas fa-exchange-alt"></i> Transactions</a>
                <a href="parametre.php" class="menu-link"><i class="fas fa-cog"></i> Paramètres</a>
            </nav>
        </div>
        
        <div>
            <button class="dark-mode-btn" id="darkBtn">
                <i class="fas fa-moon" id="darkIcon"></i> <span id="darkText">Dark Mode</span>
            </button>
            <div class="logout-box">
                <a href="../login.php" class="menu-link logout-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </aside>

    <main class="main-content">
        <header>
            <div style="display: flex; align-items: center; gap: 20px;">
                <a href="comptes.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour</a>
                <h1>Statistiques d'Activité</h1>
            </div>
            <div class="admin-badge">
                <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong>
            </div>
        </header>

        <?php if($client_info): ?>
            <div class="account-card">
                <h2><?= htmlspecialchars($client_info['name']) ?></h2>
                <div class="account-details">
                    <p>N° Compte (RIB) : <strong><?= htmlspecialchars($client_info['account_number']) ?></strong></p>
                    <p>Solde Actuel : <strong><?= number_format($client_info['balance'], 2, ',', ' ') ?> DH</strong></p>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-icon icon-depot"><i class="fas fa-arrow-down"></i></div>
                    <div class="stat-info">
                        <h3>Total des Dépôts</h3>
                        <p>+ <?= number_format($total_depot, 2, ',', ' ') ?> DH</p>
                        <span style="font-size: 12px; color: var(--text-muted);"><?= $nb_depot ?> opérations</span>
                    </div>
                </div>
     
                <div class="stat-box">
                    <div class="stat-icon icon-retrait"><i class="fas fa-arrow-up"></i></div>
                    <div class="stat-info">
                        <h3>Total des Retraits</h3>
                        <p>- <?= number_format($total_retrait, 2, ',', ' ') ?> DH</p>
                        <span style="font-size: 12px; color: var(--text-muted);"><?= $nb_retrait ?> opérations</span>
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

            <div class="chart-container" style="background: var(--white); padding: 25px; border-radius: 16px; border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-top: 25px;">
                <h3 style="font-size: 16px; color: var(--text-main); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-chart-line" style="color: var(--primary-color);"></i> Comparatif des Mouvements (Dépôts vs Retraits)
                </h3>
                <div style="position: relative; height:320px; width:100%;">
                    <canvas id="doubleTradingChart"></canvas>
                </div>
            </div>

        <?php else: ?>
            <div class="error-card">
                <i class="fas fa-exclamation-triangle"></i> Aucun client trouvé pour cet identifiant.
            </div>
        <?php endif; ?>
    </main>

    <script>
        const darkBtn = document.getElementById('darkBtn');
        const body = document.getElementById('body');
        const darkIcon = document.getElementById('darkIcon');
        const darkText = document.getElementById('darkText');

        function updateButtonUI(isDark) {
            if (isDark) {
                body.classList.add('dark');
                darkIcon.className = "fas fa-sun";
                darkText.textContent = "Light Mode";
            } else {
                body.classList.remove('dark');
                darkIcon.className = "fas fa-moon";
                darkText.textContent = "Dark Mode";
            }
        }

        darkBtn.addEventListener('click', () => {
            const isDark = body.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateButtonUI(isDark);
        });

        if (localStorage.getItem('theme') === 'dark') {
            updateButtonUI(true);
        }

        // Configuration Chart.js
        const ctx = document.getElementById('doubleTradingChart')?.getContext('2d');
        if (ctx) {
            const depositGradient = ctx.createLinearGradient(0, 0, 0, 300);
            depositGradient.addColorStop(0, 'rgba(34, 197, 94, 0.2)');
            depositGradient.addColorStop(1, 'rgba(34, 197, 94, 0.0)');

            const withdrawGradient = ctx.createLinearGradient(0, 0, 0, 300);
            withdrawGradient.addColorStop(0, 'rgba(239, 68, 68, 0.2)');
            withdrawGradient.addColorStop(1, 'rgba(239, 68, 68, 0.0)');

            new Chart(ctx, {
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
                                usePointStyle: true,
                                padding: 20
                            }
                        },
                        tooltip: {
                            backgroundColor: '#1e293b',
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
                            grid: { color: 'rgba(148, 163, 184, 0.1)' },
                            ticks: { 
                                font: { family: 'Inter', size: 12 }, 
                                color: '#64748b',
                                callback: function(value) { return value.toLocaleString() + ' DH'; }
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>