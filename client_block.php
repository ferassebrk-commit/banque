<?php

session_start();

header("Refresh: 10; url=login.php");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="icon's/icon_Banque.png">
    <title>Compte Bloqué</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: #333;
        }

        .container {
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
            border-top: 5px solid #dc3545; /* Barre rouge pour signaler le blocage */
        }

        .icon {
            font-size: 64px;
            color: #dc3545;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 24px;
            margin-bottom: 15px;
            color: #212529;
        }

        p {
            font-size: 16px;
            color: #6c757d;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .timer-box {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            font-size: 14px;
            color: #495057;
            margin-bottom: 25px;
            border: 1px solid #dee2e6;
        }

        #countdown {
            font-weight: bold;
            color: #dc3545;
            font-size: 16px;
        }

        .btn-return {
            display: inline-block;
            background-color: #007bff;
            color: #ffffff;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 600;
            transition: background-color 0.2s ease;
        }

        .btn-return:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" viewBox="0 0 16 16">
                <path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2zm3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2zM5 8h6a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/>
            </svg>
        </div>

        <h1>Accès Refusé / Compte Inactif</h1>
        
        <p>
            Désolé, votre compte n'est pas actif ou a été suspendu par l'administration. 
            Veuillez contacter le support si vous pensez qu'il s'agit d'une erreur.
        </p>

        <div class="timer-box">
            Vous serez automatiquement redirigé vers la page de connexion dans <span id="countdown">10</span> secondes.
        </div>

        <a href="login.php" class="btn-return">Retourner à la connexion</a>
    </div>

    <script>
        // Gestion du compte à rebours visuel
        let timeLeft = 10;
        const countdownElement = document.getElementById('countdown');

        const interval = setInterval(() => {
            timeLeft--;
            countdownElement.textContent = timeLeft;

            if (timeLeft <= 0) {
                clearInterval(interval);
            }
        }, 1000);
    </script>

</body>
</html>