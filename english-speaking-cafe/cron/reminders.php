<?php
/**
 * Rappel « votre séance se termine bientôt » pour les cours en ligne confirmés.
 * À programmer dans cPanel > Tâches cron, toutes les 5 minutes :
 *   /usr/local/bin/php /home/UTILISATEUR/public_html/cron/reminders.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{DB, Mailer};

$notice = (int)setting('extension_notice_min', 10);
if ($notice < 1) { echo "Rappel désactivé (extension_notice_min = 0)\n"; exit; }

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
echo date('Y-m-d H:i') . " — {$sent} rappel(s) envoyé(s) sur " . count($rows) . " séance(s)\n";
