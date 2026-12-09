<?php
// Outils communs aux codes de réduction

function promo_normalise(string $code): string {
    return strtoupper(preg_replace('/\s+/', '', $code));
}

// Format WB-XXXX-XXXX, sans caractères ambigus (0/O, 1/I/L)
function promo_generate(): string {
    $a = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $part = function () use ($a) {
        $s = '';
        for ($i = 0; $i < 4; $i++) $s .= $a[random_int(0, strlen($a) - 1)];
        return $s;
    };
    return 'WB-' . $part() . '-' . $part();
}

// Règle de réduction d'un code : ['kind' => 'percent'|'amount', 'value' => int|null]
// value null = ancien code : la réduction par défaut des tarifs (promoDiscount) s'applique
function promo_rule(array $row): array {
    $kind = ($row['kind'] ?? 'amount') === 'percent' ? 'percent' : 'amount';
    $value = isset($row['value']) && $row['value'] !== null ? (int)$row['value'] : null;
    return ['kind' => $kind, 'value' => $value];
}

// Utilisations restantes d'un code (un code vaut au moins une utilisation)
function promo_left(array $row): int {
    $max = max(1, (int)($row['max_uses'] ?? 1));
    return max(0, $max - (int)($row['uses'] ?? 0));
}

// Consomme une utilisation du code, de façon atomique : deux clients qui valident
// en même temps ne peuvent pas dépasser le quota, c'est la base de données qui tranche.
// Renvoie la règle de réduction, ou null si le code est inconnu ou épuisé.
function promo_consume(PDO $pdo, string $code, string $name, string $email): ?array {
    if ($code === '') return null;
    $name = mb_substr($name, 0, 120);
    $email = mb_substr($email, 0, 255);
    $st = $pdo->prepare('UPDATE promo_codes SET uses = uses + 1, used_at = NOW(), used_name = ?, used_email = ?
        WHERE code = ? AND uses < max_uses');
    $st->execute([$name, $email, $code]);
    if ($st->rowCount() !== 1) return null;
    $r = $pdo->prepare('SELECT id, kind, value FROM promo_codes WHERE code = ?');
    $r->execute([$code]);
    $row = $r->fetch() ?: [];
    if (!empty($row['id'])) {
        $pdo->prepare('INSERT INTO promo_uses (code_id, name, email) VALUES (?, ?, ?)')
            ->execute([$row['id'], $name, $email]);
    }
    return promo_rule($row);
}
