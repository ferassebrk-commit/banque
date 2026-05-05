<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyBank - Journal des Transactions</title>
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
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-color); display: flex; }

        /* --- Sidebar (Identique) --- */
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
        
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }

        /* --- Table & Filters --- */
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

        /* --- Transaction Specific Styles --- */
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

    <!-- Sidebar -->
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="header-flex">
            <h1>Historique des Transactions</h1>
            <button class="btn-view" style="background: var(--primary-color); color: white; padding: 10px 20px;">
                <i class="fas fa-download"></i> Exporter PDF
            </button>
        </div>

        <div class="table-container">
            <div class="filter-bar">
                <input type="text" placeholder="Rechercher par ID ou RIB..." style="flex: 2;">
                <select style="flex: 1;">
                    <option>Tous les types</option>
                    <option>Virement</option>
                    <option>Dépôt</option>
                    <option>Retrait</option>
                </select>
                <input type="date" style="flex: 1;">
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
                    <!-- Exemple Virement -->
                    <tr>
                        <td>05/05/2026 <small style="color: #94a3b8;">14:30</small></td>
                        <td>
                            <span class="type-icon bg-virement"><i class="fas fa-exchange-alt"></i></span>
                            Virement
                        </td>
                        <td>Ahmed E. <i class="fas fa-arrow-right" style="font-size: 10px;"></i> Sara M.</td>
                        <td class="amount amt-neg">- 1,200.00 DH</td>
                        <td><span class="status-pill status-ok">Réussi</span></td>
                        <td><button class="btn-view"><i class="fas fa-file-alt"></i></button></td>
                    </tr>
                    
                    <!-- Exemple Dépôt -->
                    <tr>
                        <td>05/05/2026 <small style="color: #94a3b8;">10:15</small></td>
                        <td>
                            <span class="type-icon bg-depot"><i class="fas fa-plus"></i></span>
                            Dépôt Cash
                        </td>
                        <td>Guichet Agence 01</td>
                        <td class="amount amt-pos">+ 5,000.00 DH</td>
                        <td><span class="status-pill status-ok">Réussi</span></td>
                        <td><button class="btn-view"><i class="fas fa-file-alt"></i></button></td>
                    </tr>

                    <!-- Exemple En attente -->
                    <tr>
                        <td>04/05/2026 <small style="color: #94a3b8;">18:00</small></td>
                        <td>
                            <span class="type-icon bg-virement"><i class="fas fa-exchange-alt"></i></span>
                            Virement Inter.
                        </td>
                        <td>Yassine B. <i class="fas fa-arrow-right" style="font-size: 10px;"></i> BMCE Bank</td>
                        <td class="amount amt-neg">- 8,500.00 DH</td>
                        <td><span class="status-pill status-pill status-pending">En attente</span></td>
                        <td><button class="btn-view"><i class="fas fa-check" style="color: var(--success);"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>