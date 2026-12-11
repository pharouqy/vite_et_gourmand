<?php
/**
 * Mail d'invitation envoyé à un nouvel employé.
 * Variables : $prenom, $email, $lien, $heures
 * Il ne contient JAMAIS de mot de passe : seulement un lien à usage unique.
 */
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #F8F6FA;
            margin: 0;
            padding: 0;
        }

        .wrapper {
            max-width: 580px;
            margin: 40px auto;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
        }

        .header {
            background: #4F345A;
            padding: 32px;
            text-align: center;
        }

        .header h1 {
            color: #C9F299;
            margin: 0;
            font-size: 22px;
        }

        .header p {
            color: rgba(255, 255, 255, .8);
            margin: 8px 0 0;
            font-size: 14px;
        }

        .body {
            padding: 32px;
            color: #2C2C2C;
            line-height: 1.6;
        }

        .body h2 {
            color: #4F345A;
            font-size: 18px;
        }

        .btn {
            display: inline-block;
            margin: 24px 0;
            padding: 14px 32px;
            background: #4F345A;
            color: #C9F299;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        .alerte {
            background: #fff8e1;
            border-left: 4px solid #f1c40f;
            padding: 12px 16px;
            border-radius: 4px;
            font-size: 13px;
            color: #856404;
        }

        .footer {
            background: #f0ebf5;
            padding: 16px 32px;
            text-align: center;
            font-size: 12px;
            color: #6b6b8a;
        }
    </style>
</head>

<body>
    <div class="wrapper">

        <div class="header">
            <h1>🍽 Vite & Gourmand</h1>
            <p>Votre compte employé</p>
        </div>

        <div class="body">
            <h2>Bienvenue dans l'équipe, <?= htmlspecialchars($prenom) ?> !</h2>

            <p>
                Un compte employé a été créé pour vous sur le site de
                <strong>Vite & Gourmand</strong>.
            </p>

            <p>
                <strong>Votre identifiant de connexion :</strong>
                <?= htmlspecialchars($email) ?>
            </p>

            <p>Pour activer votre compte, choisissez votre mot de passe :</p>

            <a href="<?= htmlspecialchars($lien) ?>" class="btn">
                Choisir mon mot de passe
            </a>

            <div class="alerte">
                ⚠️ Ce lien est valable <strong><?= (int) $heures ?> heures</strong>
                et ne peut être utilisé <strong>qu'une seule fois</strong>.<br>
                S'il a expiré, rendez-vous sur la page de connexion et cliquez sur
                « Mot de passe oublié » avec cette adresse email.
            </div>

            <p style="font-size:13px; color:#6b6b8a; margin-top:24px;">
                Si vous ne vous attendiez pas à ce message, ignorez-le : sans votre
                action, le compte reste inutilisable.
            </p>
        </div>

        <div class="footer">
            © <?= date('Y') ?> Vite & Gourmand — Tous droits réservés
        </div>

    </div>
</body>

</html>