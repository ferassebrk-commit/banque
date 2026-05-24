<?php
session_start();
require "../configue.php";  

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

$message = ""; 
$id = $_GET['id'] ?? null;
$client = null;

if($id){
    $stmt = $conn->prepare("SELECT u.name, u.email, a.balance, a.id as account_id 
                            FROM accounts a 
                            JOIN users u ON a.user_id = u.id 
                            WHERE a.user_id = ?");
    $stmt->execute([$id]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$client){
        header("Location: clients.php");
        exit;
    }
} else {
    header("Location: clients.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $nom = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $solde = $_POST['solde'] ?? 0;
     
    try {
        // Début d'une transaction SQL pour garantir la modification simultanée des 2 tables
        $conn->beginTransaction();

        // 1. Mise à jour de l'utilisateur
        $updateUser = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        $updateUser->execute([$nom, $email, $id]);

        // 2. Mise à jour du solde du compte lié
        $updateAccount = $conn->prepare("UPDATE accounts SET balance = ? WHERE user_id = ?");
        $updateAccount->execute([$solde, $id]);
        
        // Validation des requêtes
        $conn->commit();

        // Redirection vers la liste principale avec succès
        header("Location: clients.php");
        exit;

    } catch (Exception $e) {
        // En cas de pépin, on annule tout pour éviter les données asynchrones
        $conn->rollBack();
        $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-circle'></i> Erreur : " . $e->getMessage() . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../icon's/icon_Banque.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Administration | Modifier Client</title>
    <style>
        /* Variables Mode Clair */
        :root {
            --primary-blue: #1e3a8a;  
            --secondary-blue: #3b82f6;
            --bg-gray: #f8fafc;
            --text-main: #334155;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --card-bg: #ffffff;
            --input-readonly: #f1f5f9;
        }

        /* Variables Mode Sombre */
        body.dark {
            --primary-blue: #3b82f6;
            --secondary-blue: #2563eb;
            --bg-gray: #0f172a;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border: #334155;
            --card-bg: #1e293b;
            --input-readonly: #0f172a;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-gray);
            color: var(--text-main);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            transition: background-color 0.3s, color 0.3s;
        }

        .container {
            width: 100%;
            max-width: 700px;
            padding: 20px;
        }

        .card {
            background: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: 1px solid var(--border);
            transition: background-color 0.3s, border-color 0.3s;
        }

        .card-header {
            background-color: #1e3a8a; /* Garde une identité institutionnelle */
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        body.dark .card-header {
            background-color: #020617;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
        }

        /* Bouton Switch discret dans le header de la carte */
        .theme-toggle-mini {
            background: transparent;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            font-size: 18px;
            transition: color 0.2s;
        }
        .theme-toggle-mini:hover { color: #ffffff; }

        .card-body {
            padding: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--text-muted);
        }

        input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            background-color: var(--card-bg);
            color: var(--text-main);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.2s;
        }

        input:focus {
            outline: none;
            border-color: var(--secondary-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        input[readonly] {
            background-color: var(--input-readonly);
            cursor: not-allowed;
            color: var(--text-muted);
        }

        .footer-actions {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.2s;
            border: none;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary { background-color: var(--secondary-blue); color: white; }
        .btn-secondary { background-color: var(--input-readonly); color: var(--text-main); }
        .btn:hover { opacity: 0.9; }

        /* Alertes */
        .alert-danger {
            padding: 12px;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        body.dark .alert-danger { background: #7f1d1d; color: #fca5a5; border-color: #b91c1c; }
        
        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
        }
    </style>
</head>
<body id="body">
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

<div class="container">
    <div class="card">
        <div class="card-header">
            <h2>Modifier le profil client</h2>
            <button id="miniThemeToggle" class="theme-toggle-mini" title="Changer de thème">
                <i class="fas fa-moon" id="miniThemeIcon"></i>
            </button>
        </div>
        
        <div class="card-body">
            <?= $message; ?>
            <form action="" method="POST">
                <div class="form-grid">
                    
                    <div class="form-group">
                        <label>ID Utilisateur (Fixe)</label>
                        <input type="text" value="<?= htmlspecialchars($id); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="solde">Solde Actuel (DH)</label>
                        <input type="number" id="solde" name="solde" step="0.01" value="<?= htmlspecialchars($client['balance'] ?? 0); ?>" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="nom">Nom complet</label>
                        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($client['name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <label for="email">Email professionnel</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($client['email'] ?? ''); ?>" required>
                    </div>

                </div>

                <div class="footer-actions">
                    <a href="clients.php" class="btn btn-secondary">Retour à la liste</a>
                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const miniThemeToggle = document.getElementById('miniThemeToggle');
    const body = document.getElementById('body');
    const miniThemeIcon = document.getElementById('miniThemeIcon');

    function syncIconTheme(isDark) {
        if (isDark) {
            miniThemeIcon.className = "fas fa-sun";
        } else {
            miniThemeIcon.className = "fas fa-moon";
        }
    }

    miniThemeToggle.addEventListener('click', () => {
        body.classList.toggle('dark');
        const isDark = body.classList.contains('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        syncIconTheme(isDark);
    });

    // Configuration de l'icône au démarrage
    if (localStorage.getItem('theme') === 'dark') {
        syncIconTheme(true);
    }
</script>
</body>
</html>