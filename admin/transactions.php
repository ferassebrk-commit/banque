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
            --warning: #f59e0b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); display: flex; }

      
        .sidebar {
            width: 260px; height: 100vh; background-color: var(--sidebar-color);
            color: white; position: fixed; padding: 20px;
        }
        .logo { font-size: 24px; font-weight: 700; margin-bottom: 40px; color: #3b82f6; display: flex; align-items: center; gap: 10px; }
        .menu-link {
            display: flex; align-items: center; gap: 15px; color: #94a3b8;
            text-decoration: none; padding: 12px 15px; border-radius: 8px; transition: 0.3s; margin-bottom: 10px;
        }
        .menu-link:hover, .menu-link.active { background-color: var(--primary-color); color: white; }

     
        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 30px; }
        
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }

         
        .table-container {
            background: var(--white); padding: 20px; border-radius: 12px;
            border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; }
        .filter-bar select, .filter-bar input {
            padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 6px; font-size: 14px;
        }

        table { width: 100%; border-collapse: collapse; }
        table th { text-align: left; padding: 15px; background: #f1f5f9; color: var(--text-muted); font-size: 12px; text-transform: uppercase; }
        table td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 14px; }

        
        .type-icon {
            width: 30px; height: 30px; border-radius: 6px; display: inline-flex;
            align-items: center; justify-content: center; margin-right: 10px; font-size: 12px;
        }
        .bg-virement { background: #dbeafe; color: #1e40af; }
        .bg-depot { background: #dcfce7; color: #166534; }
        .bg-retrait { background: #fee2e2; color: #991b1b; }

        .amount { font-weight: 700; }
        .amt-pos { color: var(--success); }
        .amt-neg { color: var(--danger); }

        .status-pill {
            padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600;
        }
        .status-ok { background: #dcfce7; color: #166534; }
        .status-pending { background: #fef3c7; color: #92400e; }

        .btn-view { border: none; background: #f1f5f9; padding: 5px 10px; border-radius: 4px; cursor: pointer; color: var(--text-main); }
    </style>
</head>
<body>

     
    <div class="sidebar">
        <div class="logo"><i class="fas fa-university"></i> MyBank</div>
        <nav>
            <a href="dashboard.php" class="menu-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="clients.php" class="menu-link"><i class="fas fa-users"></i> Clients</a>
            <a href="comptes.php" class="menu-link"><i class="fas fa-wallet"></i> Comptes</a>
            <a href="transactions.php" class="menu-link active"><i class="fas fa-exchange-alt"></i> Transactions</a>
            <a href="parametre.php" class="menu-link"><i class="fas fa-cog"></i> Paramètres</a>
        </nav>
    </div>

 
    <div class="main-content">
        <div class="header-flex">
            <h1>Historique des Transactions</h1>
            <button class="btn-view" style="background: var(--primary-color); color: white; padding: 10px 20px;">
                <i class="fas fa-download"></i> Exporter PDF
            </button>
        </div>

        <div class="table-container">
            <div class="filter-bar">
                <form action="" method="GET">
                    <input type="text" name="RIB" placeholder="Rechercher par RIB..." style="flex: 2;">
                    <select name="choix" style="flex: 1;">
                        <option value="all">Tous les types</option>
  
                        <option value="transfer" <?php echo (isset($_GET['choix']) && $_GET['choix'] === 'transfer') ? 'selected' : ''; ?>>
                            Virement (Transfert)
                        </option>
                        
                        <option value="deposit" <?php echo (isset($_GET['choix']) && $_GET['choix'] === 'deposit') ? 'selected' : ''; ?>>
                            Dépôt (Deposit)
                        </option>
                    
                        <option value="withdraw" <?php echo (isset($_GET['choix']) && $_GET['choix'] === 'withdraw') ? 'selected' : ''; ?>>
                            Retrait (Withdraw)
                        </option>
                    </select>
                    <input type="date" name="date" style="flex: 1;">
                    <button type="submit" name="cherhcher" class="btn-view" style="background: var(--primary-color); color: white; padding: 10px 20px;">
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
                            <?= htmlspecialchars($transfert['sender_name']) ?> 
                            <?php if ($transfert['receiver_name'] !== $transfert['sender_name']) { ?>
                                <i class="fas fa-arrow-right" style="font-size: 10px;"></i> 
                                <?= htmlspecialchars($transfert['receiver_name']) ?>
                            <?php } ?>
                        </td>

                        
                        <?php if($transfert['type'] == 'deposit'){ ?>
                            <td class="amount amt-pos"> + <?= number_format($transfert['amount'], 2) ?> DH</td>
                        <?php } else { ?>
                            <td class="amount amt-neg"> - <?= number_format($transfert['amount'], 2) ?> DH</td>
                        <?php } ?>

                        <td><span class="status-pill status-ok"><?= htmlspecialchars($transfert['status']) ?></span></td>
                        <td><button class="btn-view"><i class="fas fa-file-alt"></i></button></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>