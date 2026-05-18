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
            --danger: #ef4444;
            --success: #22c55e;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); display: flex; }

        .sidebar {
            width: 260px;
            height: 100vh;
            background-color: var(--sidebar-color);
            color: white;
            position: fixed;
            padding: 20px;
        }
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        .menu-link {
            display: flex; align-items: center; gap: 15px; color: #94a3b8;
            text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px;
        }
        .menu-link:hover, .menu-link.active { background-color: var(--primary-color); color: white; }
 
        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 30px; }
        
        .header-actions {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;
        }
        
        .btn-add {
            background: var(--primary-color); color: white; padding: 10px 20px;
            border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;
        }

        .table-container {
            background: var(--white); padding: 20px; border-radius: 12px;
            border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .search-bar {
            margin-bottom: 20px; width: 100%; max-width: 300px;
            padding: 10px; border: 1px solid var(--border-color); border-radius: 8px;
        }

        table { width: 100%; border-collapse: collapse; }
        table th { text-align: left; padding: 15px; background: #f1f5f9; color: var(--text-muted); font-size: 13px; text-transform: uppercase; }
        table td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 14px; }

        .client-info { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 35px; height: 35px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--sidebar-color); font-size: 12px; }

        .badge { padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .badge-active { background: #dcfce7; color: #166534; }
        
        .actions-btns { display: flex; gap: 10px; }
        .btn-icon { border: none; background: none; cursor: pointer; font-size: 16px; transition: 0.2s; }
        .btn-edit { color: var(--primary-color); }
        .btn-delete { color: var(--danger); }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="logo"><i class="fas fa-university"></i> MyBank</div>
        <nav>
            <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="admin_clients.php" class="menu-link active"><i class="fas fa-users"></i> Clients</a>
            <a href="comptes.php" class="menu-link"><i class="fas fa-wallet"></i> Comptes</a>
            <a href="transactions.php" class="menu-link"><i class="fas fa-exchange-alt"></i> Transactions</a>
            <a href="parametre.php" class="menu-link"><i class="fas fa-cog"></i> Paramètres</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="header-actions">
            <h1>Liste des Clients</h1>
            <a href="ajouter_client.php" class="btn-add"><i class="fas fa-plus"></i> Nouveau Client</a>
        </div>

        <div class="table-container">
            <form action="" method="GET" style="margin-bottom: 20px; display: flex; gap: 10px;">
                <input type="text" name="query" class="search-bar" 
                    placeholder="Nom, Email ou N° de compte..." 
                    value="<?= htmlspecialchars($search) ?>" 
                    style="margin-bottom: 0;">
                <button type="submit" class="btn-add" style="border: none; cursor: pointer;">
                    <i class="fas fa-search"></i> Filtrer
                </button>
                <?php if($search !== ''): ?>
                    <a href="clients.php" class="btn-icon" style="align-self: center; color: var(--danger); text-decoration: none; font-size: 14px;">Effacer</a>
                <?php endif; ?>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Numero du compte</th>
                        <th>Email</th>
                        <th>Solde</th>
                        <th>Actions</th>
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
                                    <span><?= htmlspecialchars($client['name']) ?></span>
                                </div>
                            </td>
                            <td><strong><?= htmlspecialchars($client['account_number']) ?></strong></td>
                            <td><?= htmlspecialchars($client['email']) ?></td>
                            <td><span class="badge badge-active"><?= number_format($client['balance'], 2) ?> DH</span></td>
                            <td class="actions-btns">
                                <a href="modifier_clients.php?id=<?=$client['id']?>"  class="btn-icon btn-edit" title="Modifier"><i class="fas fa-edit"></i></a>
                                <a href="delete_client.php?id=<?=$client['id']?>" class="btn-icon btn-delete" title="Supprimer"> <i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 30px; color: var(--text-muted);">
                                Aucun client trouvé.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>