<?php
session_start();
require "../configue.php";

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}
 
$search = isset($_GET['query']) ? trim($_GET['query']) : '';
 
$sql = "SELECT u.id, u.name, u.email, a.account_number, a.balance 
        FROM users u 
        INNER JOIN accounts a ON u.id = a.user_id";

if ($search !== '') {
    $sql .= " WHERE u.name LIKE :search 
               OR u.email LIKE :search 
               OR a.account_number LIKE :search";
}

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $searchTerm = "%$search%";
    $stmt->execute(['search' => $searchTerm]);
} else {
    $stmt->execute();
}
 
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Gestion Clients</title>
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

        /* SIDEBAR IDENTIQUE A TRANSACTIONS.PHP */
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
        .main-wrapper { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin: 30px; }

        .table-container {
            background: var(--white); padding: 25px; border-radius: 12px;
            border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        /* BARRE DE RECHERCHE COORDONNÉE */
        .filter-bar form { display: flex; gap: 15px; margin-bottom: 25px; width: 100%; align-items: center; }
        .filter-bar input {
            padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;
            background-color: var(--input-bg); color: var(--text-main); outline: none;
        }
        .filter-bar input:focus { border-color: var(--primary-color); }

        /* DESIGN DU TABLEAU */
        table { width: 100%; border-collapse: collapse; text-align: left; margin-top: 10px; }
        table th { padding: 16px 20px; background: var(--table-header-bg); color: var(--text-muted); font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        table td { padding: 16px 20px; border-bottom: 1px solid var(--border-color); font-size: 14px; color: var(--text-main); vertical-align: middle; }
        
        table tr:hover td { background-color: rgba(0, 0, 0, 0.015); }
        body.dark table tr:hover td { background-color: rgba(255, 255, 255, 0.015); }

        /* ÉLÉMENTS CLIENTS */
        .client-info { display: flex; align-items: center; gap: 12px; }
        .avatar { width: 35px; height: 35px; background: var(--table-header-bg); border: 1px solid var(--border-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--text-main); font-size: 12px; }

        .badge { padding: 5px 12px; border-radius: 50px; font-size: 13px; font-weight: 700; white-space: nowrap; }
        .badge-active { background: #dcfce7; color: #166534; }
        body.dark .badge-active { background: #064e3b; color: #6ee7b7; }

        /* BOUTONS ACTIONS */
        .btn-view { display: inline-flex; align-items: center; gap: 8px; border: none; background: var(--primary-color); color: white; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; transition: 0.2s; }
        .btn-view:hover { opacity: 0.9; transform: translateY(-1px); }
        
        .actions-btns { display: flex; gap: 10px; }
        .btn-action { display: inline-flex; align-items: center; justify-content: center; border: none; background: var(--btn-action-bg); width: 34px; height: 34px; border-radius: 6px; cursor: pointer; color: var(--text-main); transition: 0.2s; text-decoration: none; font-size: 14px; }
        .btn-action:hover { background: #cbd5e1; color: #0f172a; }
        body.dark .btn-action:hover { background: #475569; color: #ffffff; }
        
        .btn-edit { color: var(--primary-color); }
        .btn-delete { color: var(--danger); }
        .btn-delete:hover { background: rgba(239, 68, 68, 0.1) !important; color: var(--danger) !important; }
    .sidebar {
    transition: transform 0.3s ease;
}

.sidebar.closed {
    transform: translateX(-100%);
}

.main-wrapper {
    transition: margin-left 0.3s, width 0.3s;
}

.main-wrapper.expanded {
    margin-left: 0;
    width: 100%;
}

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
    transition: left 0.3s;
}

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

    <aside class="sidebar">
        <div>
            <div class="logo"><i class="fas fa-university"></i> MyBank</div>
            <nav style="display: flex; flex-direction: column;">
                <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="clients.php" class="menu-link active"><i class="fas fa-users"></i> Clients</a>
                <a href="comptes.php" class="menu-link"><i class="fas fa-wallet"></i> Comptes</a>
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
    <button id="menuToggle" class="menu-toggle">
        <i class="fas fa-bars"></i>
    </button>
    <main class="main-wrapper">
        <div class="header-flex">
            <h1>Liste des Clients</h1>
            <a href="ajouter_client.php" class="btn-view">
                <i class="fas fa-plus"></i> Nouveau Client
            </a>
        </div>

        <div class="table-container">
            <div class="filter-bar">
                <form action="" method="GET">
                    <input type="text" name="query" placeholder="Rechercher par nom, email ou n° de compte..." style="flex: 2;" value="<?= htmlspecialchars($search) ?>">
                    
                    <button type="submit" class="btn-view">
                        <i class="fas fa-search"></i> Filtrer
                    </button>
                    
                    <?php if($search !== ''): ?>
                        <a href="clients.php" class="btn-action" title="Effacer la recherche" style="width: auto; padding: 0 15px; font-size: 13px; font-weight: 500; height: 40px; align-items: center;"><i class="fas fa-times" style="margin-right: 5px;"></i> Effacer</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th style="width: 25%;">Client</th>
                        <th style="width: 20%;">Numéro du compte</th>
                        <th style="width: 25%;">Email</th>
                        <th style="width: 20%;">Solde</th>
                        <th style="width: 10%; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($clients) > 0): ?>
                        <?php foreach($clients as $client): 
                            $words = explode(" ", $client['name']);
                            $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                        ?>
                        <tr>
                            <td>
                                <div class="client-info">
                                    <div class="avatar"><?= $initials ?></div>
                                    <strong><?= htmlspecialchars($client['name']) ?></strong>
                                </div>
                            </td>
                            <td><code style="font-size: 13px; font-weight: 600; color: var(--primary-color);"><?= htmlspecialchars($client['account_number']) ?></code></td>
                            <td style="color: var(--text-muted);"><?= htmlspecialchars($client['email']) ?></td>
                            <td><span class="badge badge-active"><?= number_format($client['balance'], 2, ',', ' ') ?> DH</span></td>
                            <td>
                                <div class="actions-btns" style="justify-content: center;">
                                    <a href="modifier_clients.php?id=<?=$client['id']?>" class="btn-action btn-edit" title="Modifier"><i class="fas fa-edit"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                <i class="fas fa-users-slash" style="font-size: 24px; margin-bottom: 10px; display: block; color: var(--text-muted);"></i>
                                Aucun client trouvé.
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