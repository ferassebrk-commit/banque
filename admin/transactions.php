<?php
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

$sql = "SELECT 
            tr.*,  
            sender_user.name AS sender_name,    
            receiver_user.name AS receiver_name  
        FROM transactions tr
        LEFT JOIN accounts sender_acc ON sender_acc.id = tr.sender_account
        LEFT JOIN users sender_user ON sender_user.id = sender_acc.user_id
        LEFT JOIN accounts receiver_acc ON receiver_acc.id = tr.receiver_account
        LEFT JOIN users receiver_user ON receiver_user.id = receiver_acc.user_id";

$whereConditions = [];
$params = [];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $RIB = $_GET['RIB'] ?? null;
    $choix = $_GET['choix'] ?? null;
    $date = $_GET['date'] ?? null;

    if (!empty($RIB)) {
        $whereConditions[] = "(sender_acc.account_number = :rib OR receiver_acc.account_number = :rib)";
        $params[':rib'] = $RIB;
    }

    if (!empty($choix) && $choix !== 'all') {
        $whereConditions[] = "tr.type = :type";
        $params[':type'] = $choix;
    }
 
    if (!empty($date)) {
        $whereConditions[] = "DATE(tr.created_at) = :date";
        $params[':date'] = $date;
    }
}

if (!empty($whereConditions)) {
    $sql .= " WHERE " . implode(" AND ", $whereConditions);
}

$sql .= " ORDER BY tr.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$transferts = $stmt->fetchAll(PDO::FETCH_ASSOC); 
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Journal des Transactions</title>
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
            --btn-action-bg: #f1f5f9;
        }

        body.dark {
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --sidebar-color: #020617;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
            --table-header-bg: #1e293b;
            --input-bg: #0f172a;
            --btn-action-bg: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        body { 
            background-color: var(--bg-color); 
            color: var(--text-main);
            display: flex; 
            min-height: 100vh; 
            transition: background-color 0.3s, color 0.3s;
        }

        h1, p, span, th, td, table, input, select { transition: color 0.3s, background-color 0.3s, border-color 0.3s; }

        /* SIDEBAR UNIFORMISÉE */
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

        .logout-box {
            margin-top: auto;  
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 20px;
        }

        .logout-link { color: #ef4444 !important; }
        .logout-link:hover { background-color: rgba(239, 68, 68, 0.1) !important; color: #f87171 !important; }

        /* CONTENU MAIN */
        .main-wrapper { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }

        .table-container {
            background: var(--white); padding: 20px; border-radius: 12px;
            border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .filter-bar form { display: flex; gap: 10px; margin-bottom: 20px; width: 100%; }
        .filter-bar select, .filter-bar input {
            padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 6px; font-size: 14px;
            background-color: var(--input-bg); color: var(--text-main);
        }

        table { width: 100%; border-collapse: collapse; }
        table th { text-align: left; padding: 15px; background: var(--table-header-bg); color: var(--text-muted); font-size: 12px; text-transform: uppercase; }
        table td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 14px; color: var(--text-main); }

        .type-icon {
            width: 30px; height: 30px; border-radius: 6px; display: inline-flex;
            align-items: center; justify-content: center; margin-right: 10px; font-size: 12px;
        }
        .bg-virement { background: #dbeafe; color: #1e40af; }
        .bg-depot { background: #dcfce7; color: #166534; }
        .bg-retrait { background: #fee2e2; color: #991b1b; }

        body.dark .bg-virement { background: #1e3a8a; color: #93c5fd; }
        body.dark .bg-depot { background: #064e3b; color: #6ee7b7; }
        body.dark .bg-retrait { background: #7f1d1d; color: #fca5a5; }

        .amount { font-weight: 700; }
        .amt-pos { color: var(--success); }
        .amt-neg { color: var(--danger); }

        .status-pill { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .status-ok { background: #dcfce7; color: #166534; }
        body.dark .status-ok { background: #064e3b; color: #6ee7b7; }

        .btn-view { border: none; background: var(--btn-action-bg); padding: 10px 15px; border-radius: 6px; cursor: pointer; color: var(--text-main); transition: 0.2s; }
        .btn-view:hover { opacity: 0.9; }
    </style>
</head>
<body id="body">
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
            <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
            <a href="comptes.php" class="menu-link"><i class="fas fa-wallet"></i> Comptes</a>
            <a href="transactions.php" class="menu-link active"><i class="fas fa-exchange-alt"></i> Transactions</a>
            <a href="parametre.php" class="menu-link"><i class="fas fa-cog"></i> Paramètres</a>
            <div class="logout-box">
                <a href="../login.php" class="menu-link logout-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>
    </aside>

    <main class="main-wrapper">
        <div class="header-flex">
            <h1>Historique des Transactions</h1>
            <button class="btn-view" style="background: var(--primary-color); color: white; padding: 10px 20px;">
                <i class="fas fa-download"></i> Exporter PDF
            </button>
        </div>

        <div class="table-container">
            <div class="filter-bar">
                <form action="" method="GET">
                    <input type="text" name="RIB" placeholder="Rechercher par RIB..." style="flex: 2;" value="<?= htmlspecialchars($_GET['RIB'] ?? '') ?>">
                    
                    <select name="choix" style="flex: 1;">
                        <option value="all">Tous les types</option>
                        <option value="transfer" <?= (isset($_GET['choix']) && $_GET['choix'] === 'transfer') ? 'selected' : '' ?>>Virement (Transfert)</option>
                        <option value="deposit" <?= (isset($_GET['choix']) && $_GET['choix'] === 'deposit') ? 'selected' : '' ?>>Dépôt (Deposit)</option>
                        <option value="withdraw" <?= (isset($_GET['choix']) && $_GET['choix'] === 'withdraw') ? 'selected' : '' ?>>Retrait (Withdraw)</option>
                    </select>
                    
                    <input type="date" name="date" style="flex: 1;" value="<?= htmlspecialchars($_GET['date'] ?? '') ?>">
                    
                    <button type="submit" class="btn-view" style="background: var(--primary-color); color: white; padding: 10px 20px;">
                        <i class="fas fa-search"></i> Chercher
                    </button>
                </form>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Date & Heure</th>
                        <th>Type</th>
                        <th>Source / Destination</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                   <?php if (count($transferts) > 0): ?>
                       <?php foreach($transferts as $transfert): ?>
                        <tr>
                            <td><?= htmlspecialchars($transfert['created_at']) ?></td>
                            <td>
                                <?php if($transfert['type'] == "deposit"){ ?>
                                    <span class="type-icon bg-depot"><i class="fas fa-arrow-down"></i></span>
                                    <?= htmlspecialchars($transfert['type']) ?>
                                <?php } elseif($transfert['type'] == "transfer"){ ?>
                                    <span class="type-icon bg-virement"><i class="fas fa-exchange-alt"></i></span>
                                    <?= htmlspecialchars($transfert['type']) ?>
                                <?php } else { ?>
                                    <span class="type-icon bg-retrait"><i class="fas fa-arrow-up"></i></span>
                                    <?= htmlspecialchars($transfert['type']) ?>
                                <?php } ?>
                            </td>
                            <td>
                                <?php if ($transfert['type'] == 'deposit'): ?>
                                    <span style="color: var(--text-muted);">Dépôt sur :</span> <?= htmlspecialchars($transfert['receiver_name'] ?? 'Inconnu') ?>
                                <?php elseif ($transfert['type'] == 'withdraw'): ?>
                                    <span style="color: var(--text-muted);">Retrait de :</span> <?= htmlspecialchars($transfert['sender_name'] ?? 'Inconnu') ?>
                                <?php else: ?>
                                    <?= htmlspecialchars($transfert['sender_name'] ?? 'Inconnu') ?> 
                                    <i class="fas fa-arrow-right" style="font-size: 10px; margin: 0 4px;"></i> 
                                    <?= htmlspecialchars($transfert['receiver_name'] ?? 'Inconnu') ?>
                                <?php endif; ?>
                            </td>

                            <?php if($transfert['type'] == 'deposit'): ?>
                                <td class="amount amt-pos"> + <?= number_format($transfert['amount'], 2) ?> DH</td>
                            <?php else: ?>
                                <td class="amount amt-neg"> - <?= number_format($transfert['amount'], 2) ?> DH</td>
                            <?php endif; ?>

                            <td><span class="status-pill status-ok"><?= htmlspecialchars($transfert['status']) ?></span></td>
                            <td><button class="btn-view" style="padding: 5px 10px;"><i class="fas fa-file-alt"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">
                                Aucune transaction trouvée pour ces critères.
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
            updateButtonUI(true);
        }
    </script>
</body>
</html>