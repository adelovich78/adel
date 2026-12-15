<?php
/**
 * Copier ce fichier en config.php (ou utiliser /install.php qui le génère).
 * Les identifiants MySQL se créent dans cPanel > Bases de données MySQL.
 */
return [
    'app' => [
        'name' => 'XY Academy — English Speaking Café',
        'url' => '',                 // ex : https://www.mondomaine.com (vide = auto)
        'timezone' => 'Europe/Istanbul',
        'locale' => 'tr',            // langue par défaut : tr (turc) ou en
        'debug' => false,
        'payments_demo' => true,     // simulateur de paiement tant que Stripe n'est pas configuré
    ],
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'cpaneluser_cafe',
        'user' => 'cpaneluser_cafe',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'from' => 'info@mondomaine.com',       // doit etre une boite reelle du domaine
        'from_name' => 'XY Academy Speaking Café',
        // SMTP authentifie : a renseigner des que l'hebergeur bloque mail(),
        // ce qui est le cas sur la plupart des mutualises. Sans ces cles,
        // l'envoi repasse par mail().
        'smtp_host' => '',                     // ex. mail.mondomaine.com
        'smtp_port' => 465,                    // 465 = SSL, 587 = STARTTLS
        'smtp_secure' => 'ssl',                // 'ssl', 'tls' ou '' (sans chiffrement)
        'smtp_user' => '',                     // ex. info@mondomaine.com
        'smtp_pass' => '',                     // mot de passe de cette boite
    ],
    'stripe' => [
        'secret_key' => '',          // sk_live_... (Stripe > Developers > API keys)
        'webhook_secret' => '',      // whsec_... (endpoint : /stripe/webhook)
    ],
];
