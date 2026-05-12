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
    $stmt = $conn->prepare("SELECT * FROM accounts WHERE user_id = ?");
    $stmt->execute([$id]);
    $client = $stmt->fetch();
    
    if(!$client){
        die("Client introuvable.");
    }
} else {
    header("Location: liste_clients.php");  
    exit;
}

 
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    $solde = $_POST['solde'];
    $type_compte = $_POST['type_compte'];

    $update = $conn->prepare("UPDATE accounts SET name = ?, email = ?, balance = ?, type_account = ? WHERE id = ?");
    
    if($update->execute([$nom, $email, $tel, $solde, $status, $type_compte, $id])){
        $message = "<div style='color: green; margin-bottom: 15px;'>Le compte a été mis à jour avec succès !</div>";
       
        $stmt = $conn->prepare("SELECT * FROM comptes WHERE id = ?");
        $stmt->execute([$id]);
        $client = $stmt->fetch();
    } else {
        $message = "<div style='color: red; margin-bottom: 15px;'>Erreur lors de la mise à jour.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration | Modifier Client</title>
    <style>
        
        :root {
            --primary-blue: #1e3a8a;  
            --secondary-blue: #3b82f6;
            --bg-gray: #f8fafc;
            --text-main: #334155;
            --border: #e2e8f0;
            --success: #10b981;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-gray);
            color: var(--text-main);
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 700px;
            padding: 20px;
        }

        .card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: 1px solid var(--border);
        }

        .card-header {
            background-color: var(--primary-blue);
            color: white;
            padding: 20px 30px;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
        }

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
            color: #64748b;
        }

        input, select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.2s;
        }

        input:focus {
            outline: none;
            border-color: var(--secondary-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        input[readonly] {
            background-color: #f1f5f9;
            cursor: not-allowed;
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
        .btn-secondary { background-color: #f1f5f9; color: #475569; }
        
        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="card-header">
            <h2>Modifier le profil client</h2>
        </div>
        
        <div class="card-body">
            <?php echo $message; ?>

            <form action="" method="POST">
                <div class="form-grid">
                  
                    <div class="form-group">
                        <label>ID / Référence (Fixe)</label>
                        <input type="text" value="<?php echo htmlspecialchars($client['id']); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Type de Compte</label>
                        <select name="type_compte">
                            <option value="courant" <?php echo ($client['type_compte'] == 'courant') ? 'selected' : ''; ?>>Compte Courant</option>
                            <option value="epargne" <?php echo ($client['type_compte'] == 'epargne') ? 'selected' : ''; ?>>Compte Épargne</option>
                        </select>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="nom">Nom complet du titulaire</label>
                        <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($client['nom']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email professionnel</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($client['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="solde">Solde Actuel (DH)</label>
                        <input type="number" id="solde" name="solde" step="0.01" value="<?php echo htmlspecialchars($client['solde']); ?>">
                    </div>

                </div>

                <div class="footer-actions">
                    <a href="liste_clients.php" class="btn btn-secondary">Retour à la liste</a>
                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>