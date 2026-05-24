<?php
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

 
$acc = '';

if($_SERVER['REQUEST_METHOD'] == 'GET'){
    $acc = trim($_GET['filter'] ?? '');
    if(empty($acc)){
        $sql = ("SELECT * FROM accounts acc
                JOIN   users u ON u.id = acc.user_id");
        $stmt = $conn->prepare($sql);
        $stmt->execute();
    }else{
        $sql = ("SELECT * FROM accounts acc 
            JOIN   users u ON u.id = acc.user_id
            WHERE account_number = :acc 
            OR u.name = :acc");
        $stmt = $conn->prepare($sql);
        $stmt->execute([':acc' => $acc]);
    }
    $accounts = $stmt->fetchAll(); 
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Gestion des Comptes</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="../icon's/icon_Banque.png">
    
    <style>
        /* Variables par défaut (Mode Clair) */
        :root {
            --primary-color: #2563eb;
            --bg-color: #f8fafc;
            --sidebar-color: #1e293b;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --white: #ffffff;
            --border-color: #e2e8f0;
            --success: #22c55e;
            --warning: #f59e0b;
            --table-header-bg: #f1f5f9;
            --btn-action-bg: #f1f5f9;
            --menu-link-color: #94a3b8;
        }

        /* Variables pour le Mode Sombre */
        body.dark {
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --sidebar-color: #020617;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --white: #1e293b;
            --border-color: #334155;
            --table-header-bg: #1e293b;
            --btn-action-bg: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); color: var(--text-main); display: flex; transition: background-color 0.3s, color 0.3s; }

        h1, h2, h3, p, span, th, td { transition: color 0.3s; }

        .sidebar {
            width: 260px; height: 100vh; background-color: var(--sidebar-color);
            color: white; position: fixed; padding: 20px; transition: background-color 0.3s;
        }
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        nav { list-style: none; }

        /* Style du bouton Dark Mode */
        .dark-btn-custom {
            border: none; 
            width: 100%; 
            cursor: pointer; 
            background: transparent; 
            text-align: left; 
            display: flex; 
            align-items: center; 
            gap: 15px; 
            padding: 12px 15px; 
            font-size: 14px;
            color: var(--menu-link-color);
            border-radius: 8px;
            transition: 0.3s;
            margin-bottom: 10px;
            font-weight: 600;
        }
        .dark-btn-custom:hover {
            background-color: var(--primary-color); 
            color: white;
        }

        .menu-link {
            display: flex; align-items: center; gap: 15px; color: #94a3b8;
            text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px;
        }
        .menu-link:hover, .menu-link.active { background-color: var(--primary-color); color: white; }

        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 30px; }
        
        .table-container {
            background: var(--white); padding: 20px; border-radius: 12px;
            border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            transition: background-color 0.3s, border-color 0.3s;
        }

        .filter-row form {
            display: flex; gap: 15px; margin-bottom: 20px; width: 100%;
        }

        .input-search {
            flex: 1; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px;
            background: var(--white); color: var(--text-main); transition: background-color 0.3s, border-color 0.3s;
        }

        table { width: 100%; border-collapse: collapse; }
        table th { text-align: left; padding: 15px; background: var(--table-header-bg); color: var(--text-muted); font-size: 12px; text-transform: uppercase; transition: background-color 0.3s; }
        table td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 14px; color: var(--text-main); }

        .rib { font-family: 'Courier New', Courier, monospace; font-weight: 600; color: var(--text-main); }
        .balance { font-weight: 700; color: var(--primary-color); }

        .actions-btns { display: flex; gap: 10px; }
        .btn-action { border: none; background: var(--btn-action-bg); padding: 8px; border-radius: 6px; cursor: pointer; transition: 0.2s; color: var(--text-main); }
        .btn-action:hover { background: var(--primary-color); color: white !important; }
        
        .btn-add {
            background-color: #007bff; 
            color: #ffffff;            
            padding: 10px 20px;        
            font-size: 16px;           
            font-weight: bold;       
            border-radius: 5px;       
            transition: background-color 0.3s ease, transform 0.1s ease;  
            display: inline-flex;
            align-items: center;
        }
         
        .btn-add:hover { background-color: #0056b3; }
        .btn-add:focus { outline: none; box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.5); }
        .btn-add:active { transform: scale(0.98); }
        .btn-add i { margin-right: 8px; }

        .status-badge {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 50px; font-size: 12px; font-weight: 600; text-transform: capitalize;
        }

        .status-active { background-color: #dcfce7; color: #15803d; }
        .status-blocked { background-color: #fee2e2; color: #b91c1c; }
        
        body.dark .status-active { background-color: #064e3b; color: #6ee7b7; }
        body.dark .status-blocked { background-color: #7f1d1d; color: #fca5a5; }

        .font-xs { font-size: 7px; }
    </style>
</head>
<body id="body">
    <!-- Check storage instantly to block light flash -->
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <div class="sidebar">
        <div class="logo"><i class="fas fa-university"></i> MyBank</div>
        <nav>
            <li>
                <button id="darkBtn" class="dark-btn-custom">
                    <i class="fas fa-moon" id="darkIcon"></i> <span id="darkText">Dark Mode</span>
                </button>
            </li>
            <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
            <a href="comptes.php" class="menu-link active"><i class="fas fa-wallet"></i> Comptes</a>
            <a href="transactions.php" class="menu-link"><i class="fas fa-exchange-alt"></i> Transactions</a>
            <a href="parametre.php" class="menu-link"><i class="fas fa-cog"></i> Paramètres</a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="table-container">
            <div class="filter-row">
                <form action="" method="GET">
                    <input type="text" name="filter" class="input-search" placeholder="Rechercher par RIB ou Nom du client..." value="<?= htmlspecialchars($acc) ?>">
                    <button type="submit" class="btn-add" style="border: none; cursor: pointer;">
                        <i class="fas fa-search"></i> Filtrer
                    </button>
                </form>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>RIB / Numéro</th>
                        <th>Client</th>
                        <th>Solde</th>
                        <th>Status</th>
                        <th>Date Ouverture</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($accounts as $account): ?>
                    <tr>
                        <td class="rib"><?=$account["account_number"]?></td>
                        <td><strong><?=$account["name"]?></strong></td>
                        <td class="balance"><?=$account["balance"]?> DH</td>
                        <td>
                            <?php if (strtolower(trim($account['status'] ?? 'Active')) == 'blocked'): ?>
                                <span class="status-badge status-blocked">
                                    <i class="fas fa-circle font-xs"></i> Bloqué
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-active">
                                    <i class="fas fa-circle font-xs"></i> Actif
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?=$account["created_at"]?></td>
                        <td class="actions-btns">
                            <a href="historique.php?account_id=<?= $account['id']?>&name=<?=$account["name"]?>" class="btn-action" title="Voir historique">
                                <i class="fas fa-eye"></i>
                            </a>

                            <a href="statistiques.php?id=<?= $account['id'] ?>" class="btn-action" style="color: #5eff00f1;" title="Statistiques">
                                <i class="fas fa-chart-bar"></i>
                            </a>
                             
                            <a href="block.php?account_id=<?=$account['id']?>&search=<?= urlencode($acc) ?>" class="btn-action" style="color: #ef4444;" title="Bloquer">
                                <i class="fas fa-ban"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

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

        // Sync initial UI state with localStorage setup
        if (localStorage.getItem('theme') === 'dark') {
            updateButtonUI(true);
        }
    </script>
</body>
</html>