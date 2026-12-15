<?php
/**
 * Client SMTP minimal, en PHP pur (sockets) : aucune dependance, aucun Composer.
 *
 * Raison d'etre : sur beaucoup d'hebergements mutualises la fonction mail() est
 * desactivee ou ses messages sont jetes sans avertissement. Un envoi SMTP
 * authentifie sur le serveur de l'hebergeur passe, et il est signe (SPF/DKIM),
 * donc il arrive en boite de reception plutot qu'en indesirables.
 *
 * Configuration dans config/config.php, section 'mail' :
 *   'smtp_host' => 'mail.mondomaine.com',
 *   'smtp_port' => 465,              // 465 = SSL implicite, 587 = STARTTLS
 *   'smtp_user' => 'info@mondomaine.com',
 *   'smtp_pass' => '…',
 *   'smtp_secure' => 'ssl',          // 'ssl', 'tls' ou '' (aucun chiffrement)
 */
declare(strict_types=1);

namespace App\Core;

final class Smtp
{
    /** @var resource|null */
    private $sock = null;
    private string $log = '';

    /** Dialogue complet avec le serveur : utile pour comprendre un refus. */
    public function transcript(): string { return $this->log; }

    /**
     * @param array<string,string> $headers En-tetes deja formes (Content-Type, From…)
     * @throws \RuntimeException si le serveur refuse une etape
     */
    public function send(array $cfg, string $from, string $fromName, string $to, string $subject, string $html): void
    {
        $host   = (string)($cfg['smtp_host'] ?? '');
        $port   = (int)($cfg['smtp_port'] ?? 587);
        $secure = strtolower((string)($cfg['smtp_secure'] ?? ''));
        $user   = (string)($cfg['smtp_user'] ?? '');
        $pass   = (string)($cfg['smtp_pass'] ?? '');
        if ($host === '') throw new \RuntimeException('smtp_host manquant');

        // Port 465 : le chiffrement commence des la connexion. Port 587 : il est
        // negocie ensuite par STARTTLS.
        $dsn = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['SNI_enabled' => true]]);
        $this->sock = @stream_socket_client($dsn, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->sock) throw new \RuntimeException("connexion impossible a $dsn : $errstr ($errno)");
        stream_set_timeout($this->sock, 20);

        $this->expect('220');
        $ehlo = $this->cmd('EHLO ' . self::clientName(), '250');

        if ($secure === 'tls') {
            $this->cmd('STARTTLS', '220');
            $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (!@stream_socket_enable_crypto($this->sock, true, $crypto)) {
                throw new \RuntimeException('STARTTLS refuse par le serveur');
            }
            $ehlo = $this->cmd('EHLO ' . self::clientName(), '250');
        }

        if ($user !== '') {
            // AUTH LOGIN est le plus largement accepte ; PLAIN sert de repli.
            if (stripos($ehlo, 'AUTH') === false) throw new \RuntimeException('le serveur n\'annonce aucune authentification');
            if (stripos($ehlo, 'LOGIN') !== false) {
                $this->cmd('AUTH LOGIN', '334');
                $this->cmd(base64_encode($user), '334');
                $this->cmd(base64_encode($pass), '235');
            } else {
                $this->cmd('AUTH PLAIN ' . base64_encode("\0$user\0$pass"), '235');
            }
        }

        $this->cmd('MAIL FROM:<' . $from . '>', '250');
        $this->cmd('RCPT TO:<' . $to . '>', '250');
        $this->cmd('DATA', '354');

        $head = [
            'Date: ' . date('r'),
            'From: ' . mb_encode_mimeheader($fromName) . " <$from>",
            'To: <' . $to . '>',
            'Subject: ' . mb_encode_mimeheader($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . self::clientName() . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $body = chunk_split(base64_encode($html), 76, "\r\n");
        // Un point seul en debut de ligne terminerait le message : on le double.
        $data = implode("\r\n", $head) . "\r\n\r\n" . preg_replace('/^\./m', '..', $body);
        $this->write($data . "\r\n.");
        $this->expect('250');

        $this->cmd('QUIT', '221');
        $this->close();
    }

    private static function clientName(): string
    {
        $h = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        return preg_replace('/[^a-z0-9.\-]/i', '', explode(':', $h)[0]) ?: 'localhost';
    }

    private function cmd(string $line, string $code): string
    {
        $this->write($line);
        return $this->expect($code);
    }

    private function write(string $line): void
    {
        // On ne journalise jamais le mot de passe encode
        $this->log .= '> ' . (strlen($line) > 120 ? substr($line, 0, 60) . '…' : $line) . "\n";
        fwrite($this->sock, $line . "\r\n");
    }

    private function expect(string $code): string
    {
        $out = '';
        while (($line = fgets($this->sock, 1024)) !== false) {
            $out .= $line;
            // Reponse multi-ligne : « 250-… » continue, « 250 … » termine
            if (strlen($line) < 4 || $line[3] !== '-') break;
        }
        $this->log .= '< ' . trim($out) . "\n";
        if (strncmp(ltrim($out), $code, strlen($code)) !== 0) {
            $this->close();
            throw new \RuntimeException("attendu $code, recu : " . trim($out));
        }
        return $out;
    }

    private function close(): void
    {
        if ($this->sock) { @fclose($this->sock); $this->sock = null; }
    }
}
