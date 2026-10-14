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
            --btn-action-bg: #cbd5e1;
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
            justify-content: space-between;
            border-right: 1px solid var(--border-color);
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
        .main-wrapper { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin: 40px; }

        .table-container {
            background: var(--white); padding: 25px; border-radius: 12px;
            border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        /* BARRE DE FILTRES BIEN COORDONNÉE */
        .filter-bar form { display: flex; gap: 15px; margin-bottom: 25px; width: 100%; align-items: center; }
        .filter-bar select, .filter-bar input {
            padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;
            background-color: var(--input-bg); color: var(--text-main); outline: none;
        }
        .filter-bar select:focus, .filter-bar input:focus { border-color: var(--primary-color); }

        /* ORGANISATION & DESIGN DU TABLEAU */
        table { width: 100%; border-collapse: collapse; text-align: left; margin-top: 10px; }
        table th { padding: 16px 20px; background: var(--table-header-bg); color: var(--text-muted); font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        table td { padding: 16px 20px; border-bottom: 1px solid var(--border-color); font-size: 14px; color: var(--text-main); vertical-align: middle; }
        
        table tr:hover td { background-color: rgba(0, 0, 0, 0.015); }
        body.dark table tr:hover td { background-color: rgba(255, 255, 255, 0.015); }

        /* ICONS ET BADGES TYPES */
        .type-badge { display: inline-flex; align-items: center; gap: 8px; font-weight: 500; text-transform: capitalize; }
        .type-icon {
            width: 28px; height: 28px; border-radius: 6px; display: inline-flex;
            align-items: center; justify-content: center; font-size: 12px;
        }
        .bg-virement { background: #dbeafe; color: #1e40af; }
        .bg-depot { background: #dcfce7; color: #166534; }
        .bg-retrait { background: #fee2e2; color: #991b1b; }

        body.dark .bg-virement { background: rgba(30, 58, 138, 0.4); color: #93c5fd; }
        body.dark .bg-depot { background: rgba(6, 78, 59, 0.4); color: #6ee7b7; }
        body.dark .bg-retrait { background: rgba(127, 29, 29, 0.4); color: #fca5a5; }

        /* MONTANTS ET STATUTS */
        .amount { font-weight: 700; white-space: nowrap; }
        .amt-pos { color: var(--success); }
        .amt-neg { color: var(--danger); }

        .status-pill { padding: 5px 12px; border-radius: 50px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .status-ok { background: #dcfce7; color: #166534; }
        body.dark .status-ok { background: #064e3b; color: #6ee7b7; }

        /* BOUTONS ACTIONS */
        .btn-view { display: inline-flex; align-items: center; gap: 8px; border: none; background: var(--primary-color); color: white; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: 0.2s; }
        .btn-view:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-action { border: none; background: var(--btn-action-bg); padding: 8px 12px; border-radius: 6px; cursor: pointer; color: var(--text-main); transition: 0.2s; }
        .btn-action:hover { background: #cbd5e1; color: #0f172a; }
        body.dark .btn-action:hover { background: #475569; color: #ffffff; }
        /* Bouton ouvrir / fermer */
.menu-toggle {
    position: fixed;
    top: 20px;
    left: 210px;
    z-index: 1001;
    width: 40px;
    height: 40px;
    border: none;
    border-radius: 8px;
    background: var(--primary-color);
    color: white;
    font-size: 18px;
    cursor: pointer;
    transition: left 0.3s ease;
}

/* Animation sidebar */
.sidebar {
    transition: transform 0.3s ease;
}

.sidebar.closed {
    transform: translateX(-100%);
}

/* Agrandir le contenu */
.main-wrapper {
    transition: margin-left 0.3s ease, width 0.3s ease;
}

.main-wrapper.expanded {
    margin-left: 0;
    width: 100%;
}

/* Déplacer le bouton */
.menu-toggle.closed {
    left: 20px;
}
    </style>
</head>
<body id="body">
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>
    <button id="menuToggle" class="menu-toggle">
       <i class="fas fa-bars"></i>
    </button>
    <aside class="sidebar">
        <div>
            <div class="logo"><i class="fas fa-university"></i> MyBank</div>
            <nav style="display: flex; flex-direction: column;">
                <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
                <a href="comptes.php" class="menu-link"><i class="fas fa-wallet"></i> Comptes</a>
                <a href="transactions.php" class="menu-link active"><i class="fas fa-exchange-alt"></i> Transactions</a>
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

    <main class="main-wrapper">
        <div class="header-flex">
            <h1>Historique des Transactions</h1>
        </div>

        <div class="table-container">
            <div class="filter-bar">
                <form action="" method="GET">
                    <input type="text" name="RIB" placeholder="Rechercher par n° de compte (RIB)..." style="flex: 2;" value="<?= htmlspecialchars($_GET['RIB'] ?? '') ?>">
                    
                    <select name="choix" style="flex: 1;">
                        <option value="all">Tous les types</option>
                        <option value="transfer" <?= (isset($_GET['choix']) && $_GET['choix'] === 'transfer') ? 'selected' : '' ?>>Virement (Transfert)</option>
                        <option value="deposit" <?= (isset($_GET['choix']) && $_GET['choix'] === 'deposit') ? 'selected' : '' ?>>Dépôt (Deposit)</option>
                        <option value="withdraw" <?= (isset($_GET['choix']) && $_GET['choix'] === 'withdraw') ? 'selected' : '' ?>>Retrait (Withdraw)</option>
                    </select>
                    
                    <input type="date" name="date" style="flex: 1;" value="<?= htmlspecialchars($_GET['date'] ?? '') ?>">
                    
                    <button type="submit" class="btn-view">
                        <i class="fas fa-search"></i> Filtrer
                    </button>
                </form>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th style="width: 18%;">Date & Heure</th>
                        <th style="width: 15%;">Type</th>
                        <th style="width: 32%;">Acteurs (Source ➜ Destination)</th>
                        <th style="width: 18%;">Montant</th>
                        <th style="width: 12%;">Statut</th>
                        
                    </tr>
                </thead>
                <tbody>
                   <?php if (count($transferts) > 0): ?>
                        <?php foreach($transferts as $transfert): ?>
                        <tr>
                            <td style="color: var(--text-muted); font-size: 13px;"><?= htmlspecialchars($transfert['created_at']) ?></td>
                            <td>
                                <div class="type-badge">
                                    <?php if($transfert['type'] == "deposit"){ ?>
                                        <span class="type-icon bg-depot"><i class="fas fa-arrow-down"></i></span>
                                        Dépôt
                                    <?php } elseif($transfert['type'] == "transfer"){ ?>
                                        <span class="type-icon bg-virement"><i class="fas fa-exchange-alt"></i></span>
                                        Virement
                                    <?php } else { ?>
                                        <span class="type-icon bg-retrait"><i class="fas fa-arrow-up"></i></span>
                                        Retrait
                                    <?php } ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($transfert['type'] == 'deposit'): ?>
                                    <span style="color: var(--text-muted);">Vers :</span> <strong><?= htmlspecialchars($transfert['receiver_name'] ?? 'Inconnu') ?></strong>
                                <?php elseif ($transfert['type'] == 'withdraw'): ?>
                                    <span style="color: var(--text-muted);">Depuis :</span> <strong><?= htmlspecialchars($transfert['sender_name'] ?? 'Inconnu') ?></strong>
                                <?php else: ?>
                                    <strong><?= htmlspecialchars($transfert['sender_name'] ?? 'Inconnu') ?></strong> 
                                    <i class="fas fa-long-arrow-alt-right" style="color: var(--primary-color); margin: 0 6px;"></i> 
                                    <strong><?= htmlspecialchars($transfert['receiver_name'] ?? 'Inconnu') ?></strong>
                                <?php endif; ?>
                            </td>

                            <?php if($transfert['type'] == 'deposit'): ?>
                                <td class="amount amt-pos">+ <?= number_format($transfert['amount'], 2, ',', ' ') ?> DH</td>
                            <?php else: ?>
                                <td class="amount amt-neg">- <?= number_format($transfert['amount'], 2, ',', ' ') ?> DH</td>
                            <?php endif; ?>

                            <td><span class="status-pill status-ok"><?= htmlspecialchars($transfert['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fas fa-search" style="font-size: 24px; margin-bottom: 10px; display: block; color: var(--text-muted);"></i>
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

        // Appliquer l'état sauvegardé directement au chargement initial
        if (localStorage.getItem('theme') === 'dark') {
            updateButtonUI(true);
        }
        const menuToggle = document.getElementById('menuToggle');
const sidebar = document.querySelector('.sidebar');
const mainWrapper = document.querySelector('.main-wrapper');
const menuIcon = menuToggle.querySelector('i');

menuToggle.addEventListener('click', () => {
    sidebar.classList.toggle('closed');
    mainWrapper.classList.toggle('expanded');
    menuToggle.classList.toggle('closed');

    const isClosed = sidebar.classList.contains('closed');

    menuIcon.className = isClosed
        ? 'fas fa-bars'
        : 'fas fa-times';
});
    </script>
</body>
</html>