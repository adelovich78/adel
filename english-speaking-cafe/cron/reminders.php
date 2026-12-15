<?php
/**
 * Tâches minutées du site, à programmer dans cPanel > Tâches cron,
 * toutes les 5 minutes :
 *   /usr/local/bin/php /home/UTILISATEUR/public_html/cron/reminders.php
 *
 * 1. Rappel « votre séance se termine bientôt » pour les cours en ligne.
 * 2. Rappels avant un événement : 24 h, 2 h, 1 h et 10 minutes avant.
 *
 * Cinq minutes est le pas le plus large possible : au-delà, le rappel de
 * dix minutes arriverait après le début.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{DB, Mailer, Migrator, Reminders};

// La base se met a jour ici aussi : le cron peut passer avant toute visite.
Migrator::run();

// --- 1. Rappels avant les événements
$ev = Reminders::run();
echo date('Y-m-d H:i'), " — événements : {$ev['sent']} rappel(s) envoyé(s)",
     $ev['skipped'] ? ", {$ev['skipped']} échéance(s) dépassée(s) sans envoi" : '', "\n";
foreach ($ev['lines'] as $l) echo "  $l\n";

// --- 2. Rappel de fin de séance en ligne
$notice = (int)setting('extension_notice_min', 10);
if ($notice < 1) { echo "Rappel de fin de séance désactivé (extension_notice_min = 0)\n"; exit; }

// Séances en ligne confirmées dont la fin tombe dans les prochaines minutes
$rows = DB::all(
    "SELECT b.id, s.ends_at
       FROM bookings b
       JOIN sessions s ON s.id = b.session_id
      WHERE b.status = 'confirmed'
        AND b.reminder_sent_at IS NULL
        AND s.mode = 'online'
        AND s.ends_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL ? MINUTE)",
    [$notice]
);

$sent = 0;
foreach ($rows as $r) {
    try {
        Mailer::lessonEnding((int)$r['id']);
        DB::update('bookings', ['reminder_sent_at' => date('Y-m-d H:i:s')], 'id = ?', [$r['id']]);
        $sent++;
    } catch (Throwable $e) {
        error_log('[reminders] booking ' . $r['id'] . ' : ' . $e->getMessage());
    }
}
echo date('Y-m-d H:i') . " — séances : {$sent} rappel(s) envoyé(s) sur " . count($rows) . "\n";
