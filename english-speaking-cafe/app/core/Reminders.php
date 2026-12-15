<?php
/**
 * Rappels avant un événement.
 *
 * Quatre échéances : la veille (24 h), puis 2 h, 1 h et 10 minutes avant.
 * Appelé par un cron — en ligne de commande (tools/cron.php) ou par l'adresse
 * /cron/{clé} — aussi souvent que possible ; toutes les cinq minutes suffit.
 */
declare(strict_types=1);

namespace App\Core;

final class Reminders
{
    /** Échéances, en minutes avant le début, de la plus lointaine à la plus proche. */
    public const STEPS = ['24h' => 1440, '2h' => 120, '1h' => 60, '10m' => 10];

    /** Inscriptions encore vivantes : une place annulée ou en attente ne se rappelle pas. */
    private const ALIVE = "'pending','confirmed'";

    /**
     * Envoie ce qui est dû et rend le compte rendu.
     *
     * Une seule échéance part par inscription et par passage : celle qui colle
     * au temps restant. Les échéances plus lointaines, dépassées sans être
     * envoyées — le cron s'est tu, ou la personne s'est inscrite tard — sont
     * notées comme faites sans rien envoyer, pour qu'une inscription de
     * dernière minute ne déclenche pas les quatre messages d'un coup.
     *
     * @return array{sent:int, skipped:int, lines:string[]}
     */
    public static function run(): array
    {
        $sent = 0; $skipped = 0; $lines = [];

        $rows = DB::all(
            'SELECT r.id, e.starts_at,
                    TIMESTAMPDIFF(MINUTE, NOW(), e.starts_at)      AS reste,
                    TIMESTAMPDIFF(MINUTE, r.created_at, e.starts_at) AS depuis_inscription
               FROM event_registrations r
               JOIN events e ON e.id = r.event_id
              WHERE e.is_published = 1
                AND e.starts_at > NOW()
                AND r.status IN (' . self::ALIVE . ')
              ORDER BY e.starts_at'
        );

        foreach ($rows as $row) {
            $reste = (int)$row['reste'];
            $depuis = (int)$row['depuis_inscription'];
            $due = null;
            foreach (self::STEPS as $kind => $minutes) {
                if ($minutes >= $reste) { $due = $kind; }   // la plus proche qui soit déjà due
            }
            if ($due === null) continue;                     // l'événement est encore loin

            $regId = (int)$row['id'];
            foreach (self::STEPS as $kind => $minutes) {
                if ($minutes < self::STEPS[$due]) break;      // on ne touche pas aux suivantes
                // L'insertion fait office de verrou : deux crons qui se croisent
                // ne peuvent pas envoyer le même rappel deux fois.
                $neuf = DB::q('INSERT IGNORE INTO event_reminders (registration_id, kind) VALUES (?, ?)', [$regId, $kind]);
                if (!$neuf->rowCount()) continue;             // déjà parti

                if ($kind !== $due) { $skipped++; continue; } // rattrapage muet

                // L'échéance était déjà passée quand la personne s'est inscrite :
                // lui écrire « demain » à vingt minutes du début serait faux.
                // Elle vient d'avoir sa confirmation ; le rappel suivant suffira.
                if ($depuis < $minutes) { $skipped++; continue; }

                if (Mailer::eventReminder($regId, $kind)) {
                    $sent++;
                    $lines[] = "rappel $kind — inscription $regId";
                } else {
                    // L'envoi a échoué : on efface la marque pour réessayer au prochain passage.
                    DB::q('DELETE FROM event_reminders WHERE registration_id = ? AND kind = ?', [$regId, $kind]);
                    $lines[] = "ECHEC $kind — inscription $regId";
                }
            }
        }

        return ['sent' => $sent, 'skipped' => $skipped, 'lines' => $lines];
    }

    /** Jeton d'annulation de cette inscription, créé s'il manque. */
    public static function cancelToken(int $regId): string
    {
        $t = (string)DB::val('SELECT cancel_token FROM event_registrations WHERE id = ?', [$regId]);
        if ($t !== '') return $t;
        $t = bin2hex(random_bytes(16));
        DB::update('event_registrations', ['cancel_token' => $t], 'id = ?', [$regId]);
        return $t;
    }

    /** Adresse publique qui libère la place, sans mot de passe. */
    public static function cancelUrl(int $regId): string
    {
        return full_url('events/cancel/' . self::cancelToken($regId));
    }
}
