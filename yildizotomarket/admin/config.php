<?php
// Configuration de l'administration de la boutique.
// Le mot de passe initial est remplacé dès qu'il est changé depuis l'admin
// (le nouveau est stocké dans shop-data/admin.json, qui n'est jamais écrasé par une mise à jour du site).
return [
    'default_password_hash' => '$2y$10$iuMTfVy02IDadQ5PEK0WL.ka4O1iIlaAH.Eqc7iXBP5I1H2omJfN2',
    'max_upload_mb' => 8,
];
