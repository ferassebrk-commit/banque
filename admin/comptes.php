<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Gestion des Comptes</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
            --warning: #f59e0b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); display: flex; }

        /* --- Sidebar (Identique au Dashboard) --- */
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

        /* --- Main Content --- */
        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 30px; }
        
        .header-actions {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;
        }
        
        .btn-create {
            background: var(--primary-color); color: white; padding: 10px 20px;
            border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;
            border: none; cursor: pointer;
        }

        /* --- Table Style --- */
        .table-container {
            background: var(--white); padding: 20px; border-radius: 12px;
            border: 1px solid var(--border-color); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .filter-row {
            display: flex; gap: 15px; margin-bottom: 20px;
        }

        .input-search {
            flex: 1; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px;
        }

        table { width: 100%; border-collapse: collapse; }
        table th { text-align: left; padding: 15px; background: #f1f5f9; color: var(--text-muted); font-size: 12px; text-transform: uppercase; }
        table td { padding: 15px; border-bottom: 1px solid var(--border-color); font-size: 14px; }

        .rib { font-family: 'Courier New', Courier, monospace; font-weight: 600; color: var(--text-main); }
        .balance { font-weight: 700; color: var(--primary-color); }

        .type-badge {
            padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600;
        }
        .type-courant { background: #eff6ff; color: #1e40af; }
        .type-epargne { background: #fef3c7; color: #92400e; }

        .actions-btns { display: flex; gap: 10px; }
        .btn-action { border: none; background: #f1f5f9; padding: 8px; border-radius: 6px; cursor: pointer; transition: 0.2s; color: var(--text-main); }
        .btn-action:hover { background: var(--primary-color); color: white; }

    </style>
</head>
<body>

    <!-- Sidebar -->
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="header-actions">
            <h1>Comptes Bancaires</h1>
            <button class="btn-create"><i class="fas fa-plus-circle"></i> Ouvrir un Compte</button>
        </div>

        <div class="table-container">
            <div class="filter-row">
                <input type="text" class="input-search" placeholder="Rechercher par RIB ou Nom du client...">
                <select class="btn-action" style="padding: 0 15px;">
                    <option>Tous les types</option>
                    <option>Courant</option>
                    <option>Épargne</option>
                </select>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>RIB / Numéro</th>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Solde</th>
                        <th>Date Ouverture</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Ligne 1 -->
                    <tr>
                        <td class="rib">1234 5678 9012 3456</td>
                        <td><strong>Ahmed El Amrani</strong></td>
                        <td><span class="type-badge type-courant">Courant</span></td>
                        <td class="balance">14,250.00 DH</td>
                        <td>12/02/2026</td>
                        <td class="actions-btns">
                            <button class="btn-action" title="Dépôt/Retrait"><i class="fas fa-money-bill-wave"></i></button>
                            <button class="btn-action" title="Voir historique"><i class="fas fa-eye"></i></button>
                            <button class="btn-action" style="color: #ef4444;" title="Bloquer"><i class="fas fa-ban"></i></button>
                        </td>
                    </tr>
                    
                    <!-- Ligne 2 -->
                    <tr>
                        <td class="rib">9876 5432 1098 7654</td>
                        <td><strong>Sara Mansouri</strong></td>
                        <td><span class="type-badge type-epargne">Épargne</span></td>
                        <td class="balance">55,000.00 DH</td>
                        <td>05/01/2026</td>
                        <td class="actions-btns">
                            <button class="btn-action"><i class="fas fa-money-bill-wave"></i></button>
                            <button class="btn-action"><i class="fas fa-eye"></i></button>
                            <button class="btn-action" style="color: #ef4444;"><i class="fas fa-ban"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>