<?php
// État de connexion du client, pour l'en-tête de la vitrine (React).
// Ne renvoie aucune donnée sensible : juste « connecté ou non » et le prénom.
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

$me = acc_current_soft();
$name = '';
if ($me) {
    $full = trim((string)($me['name'] ?? ''));
    $name = $full !== '' ? (explode(' ', $full)[0]) : (string)$me['email'];
}
echo json_encode(['logged' => (bool)$me, 'name' => $name], JSON_UNESCAPED_UNICODE);
