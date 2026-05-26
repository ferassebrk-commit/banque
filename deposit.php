<?php
session_start();
require "configue.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $amount = floatval($_POST['amount']);
    $user_id = $_SESSION['user_id'];

    if($amount <= 0){
        $_SESSION['error'] = "Invalid amount";
        header("Location: deposit.php");
        exit;
    }
    
    $sql = "SELECT * FROM accounts WHERE user_id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $user_id]);
    $account = $stmt->fetch();

    if(!$account){
        $_SESSION['error'] = "Account not found";
        header("Location: deposit.php");
        exit;
    }

    try {
        $conn->beginTransaction();
        
        $sql = "INSERT INTO transactions(sender_account, receiver_account, type, amount, status)
                VALUES(:sender_account, :receiver_account, 'deposit', :amount, 'success')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':sender_account' => $account['id'],
            ':receiver_account' => $account['id'],
            ':amount' => $amount
        ]);

        $sql = "UPDATE accounts SET balance = balance + :amount WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':amount' => $amount,
            ':id' => $account['id']
        ]);

        $conn->commit();
        header("Location: dashboard.php");
        exit;

    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Transaction failed: " . $e->getMessage();
        header("Location: deposit.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit | MyBank</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="icon's/icon_Banque.png">
    
    <style>
        /* Variables complémentaires pour gérer le Dark Mode (s'ajoutent à ton style.css) */
        :root {
            --bg-color: #f8fafc;
            --sidebar-color: #1e293b;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --input-bg: #ffffff;
            --primary-blue: #3b82f6;
        }

        body.dark {
            --bg-color: #0f172a;
            --sidebar-color: #020617;
            --card-bg: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --input-bg: #0f172a;
        }

        /* Override propre pour l'adaptation structurelle */
        body {
            background-color: var(--bg-color) !important;
            color: var(--text-main) !important;
            transition: background-color 0.3s, color 0.3s;
        }

        h2, label, input, .sidebar, .card, .nav-links a {
            transition: background-color 0.3s, color 0.3s, border-color 0.3s;
        }

        .sidebar { background-color: var(--sidebar-color) !important; }
        .card { 
            background: var(--card-bg) !important; 
            border: 1px solid var(--border-color);
            color: var(--text-main) !important;
        }

        .form-group label { color: var(--text-main) !important; }
        .form-group input {
            background-color: var(--input-bg) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--border-color) !important;
        }

        /* Style pour le bouton Dark Mode dans le menu */
        .theme-toggle-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            width: 100%;
            text-align: left;
            padding: 15px 20px;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            transition: 0.3s;
        }
        .theme-toggle-btn:hover {
            color: white;
            background: rgba(255, 255, 255, 0.05);
        }
    </style>
</head>
<body id="body">
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <?php if(isset($_SESSION['error'])){?>
            <script>
                alert(<?= json_encode($_SESSION['error']) ?>);
            </script>
    <?php unset($_SESSION['error']);
           }
    ?>
    <div class="app-wrapper">
        <nav class="sidebar">
            <div class="brand-logo" style="color: white; text-align: left; padding: 20px;">My<span>Bank</span></div>
            <ul class="nav-links">
                <li>
                    <button id="themeToggle" class="theme-toggle-btn">
                        <i class="fas fa-moon" id="themeIcon"></i> <span id="themeText">Dark Mode</span>
                    </button>
                </li>
                <li><a href="dashboard.php"><span>Dashboard</span></a></li>
                <li><a href="deposit.php" class="active"><span>Deposit</span></a></li>
                <li><a href="withdraw.php"><span>Withdraw</span></a></li>
                <li><a href="transfer.php"><span>Transfer</span></a></li>
            </ul>
        </nav>

        <main class="main-content">
            <div style="max-width: 600px; margin: 80px auto 0 auto;">
                <div class="card">
                    <h2 style="margin-bottom: 25px;">Deposit Funds</h2>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Amount to Deposit ($)</label>
                            <input type="number" name="amount" placeholder="0.00" min="10" step="0.01" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Confirm Deposit</button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        const themeToggle = document.getElementById('themeToggle');
        const body = document.getElementById('body');
        const themeIcon = document.getElementById('themeIcon');
        const themeText = document.getElementById('themeText');

        function updateInterfaceTheme(isDark) {
            if (isDark) {
                themeIcon.className = "fas fa-sun";
                themeText.textContent = "Light Mode";
            } else {
                themeIcon.className = "fas fa-moon";
                themeText.textContent = "Dark Mode";
            }
        }

        themeToggle.addEventListener('click', () => {
            body.classList.toggle('dark');
            const isDarkActive = body.classList.contains('dark');
            
            if (isDarkActive) {
                localStorage.setItem('theme', 'dark');
            } else {
                localStorage.setItem('theme', 'light');
            }
            updateInterfaceTheme(isDarkActive);
        });

        // Applique l'état correct des icônes au chargement initial
        if (localStorage.getItem('theme') === 'dark') {
            updateInterfaceTheme(true);
        }
    </script>
</body>
</html>