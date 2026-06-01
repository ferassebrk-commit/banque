<?php
session_start();

require "../configue.php"; 

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

$total_entree = 0;
$total_sortie = 0;
$transferts = [];
$account_id = 0;

if (isset($_GET['account_id']) && intval($_GET['account_id']) > 0) {
    $user_id = intval($_GET['account_id']);  
    $name = isset($_GET['name']) ? $_GET['name'] : 'Client';
     
    $stmt_acc = $conn->prepare("SELECT id FROM accounts WHERE user_id = :user_id LIMIT 1");
    $stmt_acc->execute(['user_id' => $user_id]);
    $account = $stmt_acc->fetch(PDO::FETCH_ASSOC);
    
    if ($account) {
        $account_id = $account['id'];  

        $sql = "SELECT 
                    tr.*,
                    sender_user.name AS sender_name,
                    receiver_user.name AS receiver_name
                FROM transactions tr
                LEFT JOIN accounts sender_acc ON sender_acc.id = tr.sender_account
                LEFT JOIN users sender_user ON sender_user.id = sender_acc.user_id
                LEFT JOIN accounts receiver_acc ON receiver_acc.id = tr.receiver_account
                LEFT JOIN users receiver_user ON receiver_user.id = receiver_acc.user_id
                WHERE tr.sender_account = :acc_id OR tr.receiver_account = :acc_id
                ORDER BY tr.id DESC"; 

        $stmt = $conn->prepare($sql);
        $stmt->execute(['acc_id' => $account_id]); 
        $transferts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach($transferts as $t) {
            if ($t['type'] == 'deposit') {
                $total_entree += $t['amount'];
            } elseif ($t['type'] == 'withdraw') {
                $total_sortie += $t['amount'];
            } elseif ($t['type'] == 'transfer') {
                if ($t['sender_account'] == $account_id) {
                    $total_sortie += $t['amount'];
                } else {
                    $total_entree += $t['amount'];
                }
            }
        }
    }
    
} else {
    header("Location: comptes.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Historique du Compte</title>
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
            --table-header-bg: #f1f5f9;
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
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
            transition: background-color 0.3s, color 0.3s;
        }

        h1, h2, p, span, table, th, td, .menu-link { transition: color 0.3s, background-color 0.3s, border-color 0.3s; }

        /* SIDEBAR UNIFORMISÉE */
        .sidebar { 
            width: 260px; 
            height: 100vh; 
            background-color: var(--sidebar-color); 
            color: white; 
            position: fixed; 
            padding: 20px; 
            border-right: 1px solid var(--border-color); 
            display: flex; 
            flex-direction: column; 
            justify-content: space-between; 
        }
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        
        .menu-link { 
            display: flex; align-items: center; gap: 15px; color: #94a3b8; 
            text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px; 
            background: transparent; border: none; width: 100%; cursor: pointer; text-align: left; font-size: 14px;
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
        .main-content {
            margin-left: 260px;
            width: calc(100% - 260px);
            padding: 40px;
        }
        .header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }
        .header-flex h1 {
            font-size: 26px;
            color: var(--text-main);
        }
        
        .admin-badge {
            background: var(--white); color: var(--text-main);
            padding: 8px 16px; border-radius: 50px; border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        /* SECTION TABLEAU */
        .table-section {
            background: var(--white);
            border-radius: 12px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        th, td {
            padding: 14px 20px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
        }
        th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: 600;
        }
        body.dark th {
            background-color: var(--table-header-bg);
            border-bottom: 2px solid #334155;
        }
        tr:hover {
            background-color: rgba(0, 0, 0, 0.02);
        }
        body.dark tr:hover {
            background-color: rgba(255, 255, 255, 0.02);
        }

        .badge {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .badge-in { background-color: #dcfce7; color: #15803d; }
        body.dark .badge-in { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
        
        .badge-out { background-color: #fee2e2; color: #b91c1c; }
        body.dark .badge-out { background: rgba(239, 68, 68, 0.15); color: #f87171; }
        
        .badge-virement { background-color: #fef3c7; color: #d97706; }
        body.dark .badge-virement { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
        
        .amount { font-weight: 600; }
        .amt-pos { color: var(--success); }     
        .amt-neg { color: var(--danger); }     

        .btn-back { display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: var(--text-main); background: var(--white); border: 1px solid var(--border-color); padding: 10px 18px; border-radius: 8px; font-weight: 600; transition: 0.2s; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .btn-back:hover { background: #cbd5e1; color: #1e293b; }
        body.dark .btn-back:hover { background: #334155; color: white; }
    </style>
</head>
<body id="body">

    <!-- Script d'anti-flash pour le Dark Mode -->
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <!-- BARRE DE NAVIGATION LATÉRALE HARMONISÉE -->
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

    <!-- CONTENU PRINCIPAL -->
    <main class="main-content">
        <div class="header-flex">
            <div style="display: flex; align-items: center; gap: 20px;">
                <a href="comptes.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour</a>
                <h1>Historique du Compte de : <span style="color: #3b82f6; font-weight: 700;"><?= htmlspecialchars($name) ?></span></h1>
            </div>
            <div class="admin-badge">
                <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong>
            </div>
        </div>
     
        <div class="table-section">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Expéditeur (Sender)</th>
                        <th>Destinataire (Receiver)</th>
                        <th>Type</th>
                        <th>Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($transferts)): ?>
                        <?php foreach($transferts as $transfert): 
                            $is_incoming = true;
                            if ($transfert['type'] == 'withdraw' || ($transfert['type'] == 'transfer' && $transfert['sender_account'] == $account_id)) {
                                $is_incoming = false;
                            }
                        ?>
                        <tr>
                            <td>#<?= htmlspecialchars($transfert['id']) ?></td>
                            <td><?= htmlspecialchars($transfert['created_at']) ?></td>
                            <td><?= htmlspecialchars($transfert['sender_name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($transfert['receiver_name'] ?? 'N/A') ?></td>
                            <td>
                                <?php if($transfert['type'] == "deposit"){ ?>
                                    <span class="badge badge-in"><i class="fas fa-arrow-down"></i> Dépôt</span>
                                <?php } elseif($transfert['type'] == "withdraw"){ ?>
                                    <span class="badge badge-out"><i class="fas fa-arrow-up"></i> Retrait</span>
                                <?php } else { ?>
                                    <span class="badge badge-virement">
                                        <i class="fas fa-exchange-alt"></i> Virement <?= $is_incoming ? '(Reçu)' : '(Envoyé)' ?>
                                    </span>
                                <?php } ?>
                            </td>
                            <td class="amount <?= $is_incoming ? 'amt-pos' : 'amt-neg' ?>">
                                <?= $is_incoming ? '+ ' : '- ' ?>
                                <?= number_format($transfert['amount'], 2, ',', ' ') ?> DH
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fas fa-folder-open" style="font-size: 28px; margin-bottom: 12px; display: block; color: var(--text-muted);"></i>
                                Aucune transaction trouvée pour ce compte.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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
    </script>
</body>
</html>