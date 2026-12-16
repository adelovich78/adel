<?php
// Abonnés (bülten / ticari elektronik ileti) — double opt-in + preuve de consentement.
defined('YOM_LIB') || exit;

function subs_load(): array { return array_values(array_filter(read_json(SUBSCRIBERS_FILE) ?? [], 'is_array')); }
function subs_save(array $l): void { write_json(SUBSCRIBERS_FILE, array_values($l)); }

function sub_find(string $email): ?array
{
    $email = mb_strtolower(trim($email));
    foreach (subs_load() as $s) if (mb_strtolower((string)($s['email'] ?? '')) === $email) return $s;
    return null;
}

function sub_find_token(string $token): ?array
{
    if ($token === '') return null;
    foreach (subs_load() as $s) if (hash_equals((string)($s['token'] ?? ''), $token)) return $s;
    return null;
}

function sub_upsert(array $rec): array
{
    return with_lock('subs', function () use ($rec) {
        $list = subs_load();
        $email = mb_strtolower(trim((string)$rec['email']));
        foreach ($list as $i => $s) {
            if (mb_strtolower((string)($s['email'] ?? '')) !== $email) continue;
            $list[$i] = array_merge($s, $rec, ['email' => $email]);
            subs_save($list);
            return $list[$i];
        }
        $rec['email'] = $email;
        $rec['created'] = $rec['created'] ?? date('c');
        $rec['token'] = $rec['token'] ?? new_token(16);
        array_unshift($list, $rec);
        subs_save($list);
        return $rec;
    });
}

function sub_set_status(string $token, string $status): ?array
{
    return with_lock('subs', function () use ($token, $status) {
        $list = subs_load();
        foreach ($list as $i => $s) {
            if (!hash_equals((string)($s['token'] ?? ''), $token)) continue;
            $list[$i]['status'] = $status;
            $list[$i][$status === 'confirmed' ? 'confirmed_at' : 'changed_at'] = date('c');
            if ($status === 'unsubscribed') $list[$i]['unsubscribed_at'] = date('c');
            subs_save($list);
            return $list[$i];
        }
        return null;
    });
}

function sub_delete(string $email): void
{
    with_lock('subs', function () use ($email) {
        $email = mb_strtolower(trim($email));
        $list = array_values(array_filter(subs_load(), fn($s) => mb_strtolower((string)($s['email'] ?? '')) !== $email));
        subs_save($list);
    });
}

function sub_status_label(string $s): string
{
    return ['pending' => 'Onay bekliyor', 'confirmed' => 'Onaylı', 'unsubscribed' => 'Abonelikten çıktı'][$s] ?? $s;
}

function valid_email(string $e): bool
{
    $e = trim($e);
    return $e !== '' && mb_strlen($e) <= 190 && (bool)filter_var($e, FILTER_VALIDATE_EMAIL);
}
