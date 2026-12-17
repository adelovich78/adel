<?php
// Client SMTP minimal (sans dépendance externe) : connexion, STARTTLS/SSL,
// authentification, envoi. Utilisé quand les e-mails ne partent pas par le
// serveur local (mail()) mais par un fournisseur extérieur (ör. TurkTicaret).
defined('YOM_LIB') || exit;

/** SMTP ayarları tamam mı? */
function smtp_ready(): bool
{
    return (string)cfg('mail.transport') === 'smtp'
        && trim((string)cfg('mail.host')) !== ''
        && trim((string)cfg('mail.user')) !== ''
        && trim((string)cfg('mail.pass')) !== '';
}

/** Eksik SMTP alanlarının listesi (ayarlar sayfasındaki uyarı için). */
function smtp_config_missing(): array
{
    $miss = [];
    if (trim((string)cfg('mail.host')) === '') $miss[] = 'Sunucu adresi';
    if ((int)cfg('mail.port') <= 0)            $miss[] = 'Port';
    if (trim((string)cfg('mail.user')) === '') $miss[] = 'Kullanıcı adı';
    if (trim((string)cfg('mail.pass')) === '') $miss[] = 'Şifre';
    return $miss;
}

/** Journal : le mot de passe et la chaîne AUTH ne doivent jamais y figurer. */
function smtp_scrub(string $s): string
{
    $pass = trim((string)cfg('mail.pass'));
    if ($pass !== '') {
        $s = str_replace([$pass, base64_encode($pass)], '***', $s);
    }
    // AUTH LOGIN/PLAIN satırlarındaki base64 veriyi de gizle.
    $s = preg_replace('/^(AUTH\s+(?:LOGIN|PLAIN))\s+\S+/im', '$1 ***', $s) ?? $s;
    return $s;
}

/** Hata metnine göre kullanıcıya ne yapacağını söyleyen ek açıklama. */
function smtp_hint(string $err, string $secure, int $port): string
{
    $e = mb_strtolower($err);
    if (str_contains($e, 'certificate verify failed') || str_contains($e, 'did not match')
        || str_contains($e, 'self-signed') || str_contains($e, 'self signed')
        || str_contains($e, 'unable to get local issuer')) {
        return ' Sunucu sertifikası doğrulanamadı. Sunucu adresini sağlayıcınızın verdiği gibi yazın; '
             . 'sorun sürerse “Sunucu sertifikasını doğrula” kutusunu kaldırın.';
    }
    if ($secure === 'ssl' && $port === 587) return ' Port 587 için güvenlik türü STARTTLS olmalıdır.';
    if ($secure === 'tls' && $port === 465) return ' Port 465 için güvenlik türü SSL / TLS olmalıdır.';
    if ($secure === 'none') return ' Sunucu şifresiz bağlantı kabul etmiyor olabilir; 587 + STARTTLS veya 465 + SSL deneyin.';
    return ' Sunucu adresi veya port yanlış olabilir.';
}

/** Çok satırlı SMTP yanıtını okur: "250-..." satırları bitene kadar. */
function smtp_read($fp, array &$trace): string
{
    $out = '';
    while (!feof($fp)) {
        $line = fgets($fp, 1024);
        if ($line === false) break;
        $out .= $line;
        $trace[] = '< ' . rtrim($line);
        // Son satır: "250 metin" (4. karakter boşluk)
        if (strlen($line) >= 4 && $line[3] === ' ') break;
    }
    return $out;
}

function smtp_cmd($fp, string $cmd, array &$trace): string
{
    $trace[] = '> ' . smtp_scrub($cmd);
    fwrite($fp, $cmd . "\r\n");
    return smtp_read($fp, $trace);
}

function smtp_code(string $resp): int
{
    return (int)substr(ltrim($resp), 0, 3);
}

/**
 * E-postayı SMTP ile gönderir.
 *
 * @param string[] $headers Hazır başlık satırları (From, Reply-To, MIME ...)
 * @return array{0:bool,1:string} [başarılı mı, günlük metni]
 */
function smtp_send(string $to, string $subjectEncoded, string $body, array $headers, string $envelopeFrom): array
{
    $trace  = [];
    $host   = trim((string)cfg('mail.host'));
    $port   = (int)cfg('mail.port') ?: 587;
    $secure = (string)cfg('mail.secure');          // tls | ssl | none
    $user   = trim((string)cfg('mail.user'));
    $pass   = (string)cfg('mail.pass');
    $tmo    = max(5, min(60, (int)cfg('mail.timeout')));

    $target = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    // Sertifika doğrulaması varsayılan olarak açıktır. Bazı hosting firmalarında
    // SMTP sertifikası alan adıyla uyuşmaz; o durumda ayarlardan kapatılabilir
    // (bağlantı yine şifrelidir, yalnızca sunucu kimliği doğrulanmaz).
    $verify = (bool)cfg('mail.verify');
    $ctx = stream_context_create(['ssl' => [
        'SNI_enabled'       => true,
        'peer_name'         => $host,
        'verify_peer'       => $verify,
        'verify_peer_name'  => $verify,
        'allow_self_signed' => !$verify,
    ]]);

    // PHP, TLS hatasını uyarı olarak verir; @ ile yutulmasın diye yakalanır.
    $warn = '';
    set_error_handler(function ($no, $str) use (&$warn) { $warn .= ($warn !== '' ? ' · ' : '') . $str; return true; });
    $fp = stream_socket_client($target, $errno, $errstr, $tmo, STREAM_CLIENT_CONNECT, $ctx);
    restore_error_handler();
    if (!$fp) {
        $detail = trim(trim((string)$errstr) . ' ' . $warn);
        if ($detail === '') $detail = 'sunucudan yanıt yok';
        return [false, 'Bağlanılamadı (' . $target . ').' . smtp_hint($detail, $secure, $port) . "\n" . $detail];
    }
    stream_set_timeout($fp, $tmo);

    try {
        $greet = smtp_read($fp, $trace);
        if (smtp_code($greet) !== 220) {
            throw new RuntimeException('Sunucu karşılama vermedi.'
                . ($secure === 'tls' && $port === 465 ? ' Port 465 için güvenlik türü SSL / TLS olmalıdır.' : '')
                . ($secure === 'none' ? ' Sunucu şifreli bağlantı bekliyor olabilir.' : ''));
        }

        $ehloName = preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        $ehlo = smtp_cmd($fp, 'EHLO ' . $ehloName, $trace);
        if (smtp_code($ehlo) !== 250) {
            $ehlo = smtp_cmd($fp, 'HELO ' . $ehloName, $trace);
            if (smtp_code($ehlo) !== 250) throw new RuntimeException('EHLO reddedildi.');
        }

        if ($secure === 'tls') {
            $st = smtp_cmd($fp, 'STARTTLS', $trace);
            if (smtp_code($st) !== 220) throw new RuntimeException('STARTTLS reddedildi.');
            $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            foreach (['STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT',
                      'STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT',
                      'STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT'] as $c) {
                if (defined($c)) $crypto |= constant($c);
            }
            if (!@stream_socket_enable_crypto($fp, true, $crypto)) {
                throw new RuntimeException($verify
                    ? 'TLS el sıkışması başarısız. Sunucu sertifikası “' . $host . '” adıyla uyuşmuyor olabilir; '
                      . 'sağlayıcınızın verdiği tam sunucu adını yazın veya ayarlardan sertifika doğrulamasını kapatın.'
                    : 'TLS el sıkışması başarısız. Port veya güvenlik türü yanlış olabilir (587 = STARTTLS, 465 = SSL).');
            }
            $trace[] = '* TLS açıldı';
            $ehlo = smtp_cmd($fp, 'EHLO ' . $ehloName, $trace);   // TLS sonrası zorunlu
            if (smtp_code($ehlo) !== 250) throw new RuntimeException('TLS sonrası EHLO reddedildi.');
        }

        // Kimlik doğrulama : sunucunun bildirdiği yönteme göre.
        $adv = strtoupper($ehlo);
        if (str_contains($adv, 'AUTH') && str_contains($adv, 'PLAIN')) {
            $r = smtp_cmd($fp, 'AUTH PLAIN ' . base64_encode("\0" . $user . "\0" . $pass), $trace);
        } else {
            $r = smtp_cmd($fp, 'AUTH LOGIN', $trace);
            if (smtp_code($r) !== 334) throw new RuntimeException('AUTH LOGIN kabul edilmedi.');
            $r = smtp_cmd($fp, base64_encode($user), $trace);
            if (smtp_code($r) !== 334) throw new RuntimeException('Kullanıcı adı kabul edilmedi.');
            $trace[] = '> ***';                        // şifre satırı günlüğe yazılmaz
            fwrite($fp, base64_encode($pass) . "\r\n");
            $r = smtp_read($fp, $trace);
        }
        if (smtp_code($r) !== 235) throw new RuntimeException('Kullanıcı adı veya şifre reddedildi.');

        $r = smtp_cmd($fp, 'MAIL FROM:<' . $envelopeFrom . '>', $trace);
        if (smtp_code($r) !== 250) throw new RuntimeException('Gönderen adresi reddedildi: ' . rtrim($r));

        $r = smtp_cmd($fp, 'RCPT TO:<' . $to . '>', $trace);
        if (smtp_code($r) !== 250 && smtp_code($r) !== 251) throw new RuntimeException('Alıcı reddedildi: ' . rtrim($r));

        $r = smtp_cmd($fp, 'DATA', $trace);
        if (smtp_code($r) !== 354) throw new RuntimeException('DATA reddedildi.');

        // Gövdeyi base64 gönderdiğimiz için, çağıranın koyduğu
        // Content-Transfer-Encoding başlığı değiştirilir.
        $headers = array_values(array_filter($headers, fn($h) => stripos((string)$h, 'Content-Transfer-Encoding:') !== 0));
        $headers[] = 'Content-Transfer-Encoding: base64';

        $lines = array_merge($headers, [
            'To: ' . $to,
            'Subject: ' . $subjectEncoded,
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) . '>',
        ]);
        // Gövde base64 : uzun satır / 8bit sorunlarını tamamen ortadan kaldırır.
        $lines[] = '';
        $data = implode("\r\n", $lines) . "\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
        // Nokta ile başlayan satırlar kaçırılır (RFC 5321 §4.5.2).
        $data = preg_replace('/^\./m', '..', $data) ?? $data;

        fwrite($fp, $data . "\r\n.\r\n");
        $trace[] = '> [gövde ' . strlen($data) . ' bayt]';
        $r = smtp_read($fp, $trace);
        if (smtp_code($r) !== 250) throw new RuntimeException('Mesaj kabul edilmedi: ' . rtrim($r));

        @smtp_cmd($fp, 'QUIT', $trace);
        fclose($fp);
        return [true, implode("\n", $trace)];
    } catch (Throwable $e) {
        if (is_resource($fp)) { @fwrite($fp, "QUIT\r\n"); @fclose($fp); }
        // Sebep ilk satırda: işletmeci günlükte önce bunu görsün.
        array_unshift($trace, $e->getMessage());
        return [false, implode("\n", $trace)];
    }
}
