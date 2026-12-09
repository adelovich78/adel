<?php
// /api/promo.php — codes de réduction (une ou plusieurs utilisations par code)
//   GET  ?action=check&code=XXX   (public)  → { valid }  sans consommer le code
//   GET                            (admin)   → liste des codes
//   GET  ?action=uses&id=          (admin)   → qui a utilisé ce code, et quand
//   POST { count, note, kind, value, maxUses } (admin) → génère de nouveaux codes
//        kind = 'percent' (value 1–100) ou 'amount' (value en TL)
//        maxUses = nombre d'utilisations autorisées par code (1 à 1000)
//   DELETE ?id=                    (admin)   → supprime un code encore inutilisé
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_promo.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && ($_GET['action'] ?? '') === 'check') {
    rate_limit('promo', 20);
    $code = promo_normalise((string)($_GET['code'] ?? ''));
    if ($code === '' || strlen($code) > 24) json_out(['valid' => false]);
    $st = db()->prepare('SELECT used_at, kind, value, max_uses, uses FROM promo_codes WHERE code = ?');
    $st->execute([$code]);
    $row = $st->fetch();
    $left = $row !== false ? promo_left($row) : 0;
    $valid = $row !== false && $left > 0;
    // « used » = code connu mais épuisé : le message du devis reste le même qu'avant
    json_out(['valid' => $valid, 'used' => $row !== false && $left === 0] + ($valid ? promo_rule($row) : []));
}

require_admin();

// Détail d'un code : la liste de ceux qui l'ont utilisé
if ($method === 'GET' && ($_GET['action'] ?? '') === 'uses') {
    $id = (string)($_GET['id'] ?? '');
    if (!preg_match('/^[0-9a-f-]{36}$/', $id)) fail('Identifiant invalide.', 422);
    $st = db()->prepare("SELECT name, email, DATE_FORMAT(used_at, '%Y-%m-%dT%H:%i:%s') AS used_at
        FROM promo_uses WHERE code_id = ? ORDER BY used_at DESC LIMIT 200");
    $st->execute([$id]);
    json_out(['items' => $st->fetchAll()]);
}

if ($method === 'GET') {
    $rows = db()->query("SELECT id, code, kind, value, note, used_name, used_email,
        max_uses, uses, GREATEST(max_uses - uses, 0) AS remaining,
        DATE_FORMAT(created_at, '%Y-%m-%dT%H:%i:%s') AS created_at,
        DATE_FORMAT(used_at, '%Y-%m-%dT%H:%i:%s') AS used_at
        FROM promo_codes ORDER BY (uses < max_uses) DESC, created_at DESC")->fetchAll();
    json_out(['items' => $rows]);
}

if ($method === 'POST') {
    $d = body();
    $count = max(1, min(50, (int)($d['count'] ?? 1)));
    $note = str_field($d, 'note', 120);
    $kind = ($d['kind'] ?? '') === 'percent' ? 'percent' : 'amount';
    $value = (int)($d['value'] ?? 0);
    if ($kind === 'percent' && ($value < 1 || $value > 100)) fail('Le pourcentage doit être entre 1 et 100.', 422);
    if ($kind === 'amount' && ($value < 1 || $value > 1000000)) fail('Indiquez un montant en TL.', 422);
    $maxUses = (int)($d['maxUses'] ?? 1);
    if ($maxUses < 1 || $maxUses > 1000) fail('Le nombre d\'utilisations doit être entre 1 et 1000.', 422);
    $st = db()->prepare('INSERT INTO promo_codes (id, code, kind, value, note, max_uses) VALUES (?, ?, ?, ?, ?, ?)');
    $made = [];
    while (count($made) < $count) {
        $code = promo_generate();
        try { $st->execute([uuid4(), $code, $kind, $value, $note, $maxUses]); $made[] = $code; }
        catch (PDOException $e) { if ($e->getCode() !== '23000') throw $e; } // doublon : on retire un code
    }
    json_out(['codes' => $made], 201);
}

if ($method === 'DELETE') {
    $id = (string)($_GET['id'] ?? '');
    if (!preg_match('/^[0-9a-f-]{36}$/', $id)) fail('Identifiant invalide.', 422);
    // Un code déjà employé est conservé : il sert de trace pour les devis passés
    db()->prepare('DELETE FROM promo_codes WHERE id = ? AND uses = 0')->execute([$id]);
    json_out(['ok' => true]);
}

fail('Méthode non autorisée.', 405);
