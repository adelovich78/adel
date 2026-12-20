<?php
/**
 * Salle d'un événement, sur le site.
 *
 * L'académie ne peut pas diffuser de vidéo depuis son hébergement mutualisé :
 * il faudrait un serveur média. Le flux vient donc d'un service gratuit,
 * encastré dans la page — les participants restent sur xy-academy.net et ne
 * voient aucune marque extérieure. Tout le reste, l'attente, la discussion,
 * le nombre de présents et les demandes de parole, vit ici.
 */
declare(strict_types=1);

namespace App\Core;

final class Room
{
    /** Au-delà, la personne n'est plus comptée parmi les présents. */
    private const PRESENT_SECONDS = 70;

    /** Longueur maximale d'un message, coupée sans discussion. */
    private const MAX_BODY = 500;

    /**
     * Hôtes dont on accepte d'encastrer une page.
     *
     * Liste fermée, et jamais l'URL telle quelle : une adresse arbitraire
     * dans un iframe laisserait passer javascript: ou une page qui rejoue
     * l'apparence du site pour réclamer un mot de passe.
     */
    private const EMBED_HOSTS = [
        'youtube.com', 'www.youtube.com', 'youtu.be', 'm.youtube.com',
        'meet.jit.si', '8x8.vc',
        'player.vimeo.com', 'vimeo.com',
        'player.twitch.tv', 'twitch.tv', 'www.twitch.tv',
    ];

    /**
     * Adresse à mettre dans l'iframe, ou null si le lien ne s'encastre pas.
     *
     * Rend aussi le type, pour savoir s'il faut demander la caméra et le micro
     * (une salle de conversation) ou non (une diffusion).
     *
     * @return array{src:string, kind:string}|null
     */
    public static function embed(?string $url): ?array
    {
        $url = trim((string)$url);
        if ($url === '') return null;

        $p = parse_url($url);
        if (!$p || ($p['scheme'] ?? '') !== 'https' || empty($p['host'])) return null;

        $host = strtolower($p['host']);
        if (!in_array($host, self::EMBED_HOSTS, true)) return null;

        $path = (string)($p['path'] ?? '');
        parse_str((string)($p['query'] ?? ''), $q);

        // --- YouTube : la page de visionnage ne s'encastre pas, l'adresse
        //     d'intégration oui. On accepte les trois formes publiées.
        if (str_contains($host, 'youtube.com') || $host === 'youtu.be') {
            $id = '';
            if ($host === 'youtu.be')                      $id = trim($path, '/');
            elseif (str_starts_with($path, '/live/'))      $id = substr($path, 6);
            elseif (str_starts_with($path, '/embed/'))     $id = substr($path, 7);
            elseif (!empty($q['v']))                       $id = (string)$q['v'];
            $id = preg_replace('/[^A-Za-z0-9_-]/', '', explode('/', $id)[0] ?? '');
            if ($id === '') return null;
            return ['src' => 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0&modestbranding=1', 'kind' => 'broadcast'];
        }

        // --- Jitsi : salle de conversation, chacun avec sa caméra.
        if ($host === 'meet.jit.si' || $host === '8x8.vc') {
            $salle = preg_replace('/[^A-Za-z0-9_-]/', '', trim($path, '/'));
            if ($salle === '') return null;
            return ['src' => 'https://' . $host . '/' . $salle . '#config.prejoinPageEnabled=false', 'kind' => 'meeting'];
        }

        // --- Vimeo et Twitch : diffusion seule.
        if (str_contains($host, 'vimeo.com')) {
            $id = preg_replace('/[^0-9]/', '', $path);
            if ($id === '') return null;
            return ['src' => 'https://player.vimeo.com/video/' . $id . '?autoplay=1', 'kind' => 'broadcast'];
        }
        if (str_contains($host, 'twitch.tv')) {
            $chaine = preg_replace('/[^A-Za-z0-9_]/', '', trim($path, '/'));
            if ($chaine === '') return null;
            return ['src' => 'https://player.twitch.tv/?channel=' . $chaine . '&parent=' . urlencode((string)($_SERVER['HTTP_HOST'] ?? 'localhost')), 'kind' => 'broadcast'];
        }

        return null;
    }

    /** Inscription désignée par son jeton, avec l'événement attaché. */
    public static function byToken(int $eventId, string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
        return DB::one(
            "SELECT r.id, r.status, e.id AS event_id, e.title, e.title_tr, e.description, e.description_tr,
                    e.starts_at, e.ends_at, e.location, e.meeting_link, e.room_enabled,
                    e.room_notice, e.room_notice_tr,
                    u.first_name, u.last_name, u.email
               FROM event_registrations r
               JOIN events e ON e.id = r.event_id
               JOIN users  u ON u.id = r.user_id
              WHERE r.cancel_token = ? AND e.id = ?",
            [$token, $eventId]
        );
    }

    /** Note le passage de la personne et rend le nombre de présents. */
    public static function touch(int $eventId, int $regId, string $name): int
    {
        DB::q(
            'INSERT INTO event_presence (event_id, registration_id, name, last_seen)
             VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE last_seen = NOW(), name = VALUES(name)',
            [$eventId, $regId, mb_substr($name, 0, 80)]
        );
        return self::presentCount($eventId);
    }

    public static function presentCount(int $eventId): int
    {
        return (int)DB::val(
            'SELECT COUNT(*) FROM event_presence
              WHERE event_id = ? AND last_seen >= DATE_SUB(NOW(), INTERVAL ? SECOND)',
            [$eventId, self::PRESENT_SECONDS]
        );
    }

    /** Mains levées, pour que l'académie voie qui veut parler. */
    public static function hands(int $eventId): array
    {
        return DB::all(
            'SELECT registration_id, name FROM event_presence
              WHERE event_id = ? AND hand_raised = 1
                AND last_seen >= DATE_SUB(NOW(), INTERVAL ? SECOND)
              ORDER BY last_seen',
            [$eventId, self::PRESENT_SECONDS]
        );
    }

    public static function raiseHand(int $eventId, int $regId, bool $up): void
    {
        DB::q('UPDATE event_presence SET hand_raised = ? WHERE event_id = ? AND registration_id = ?',
            [$up ? 1 : 0, $eventId, $regId]);
    }

    /**
     * Ajoute un message. Rend false si le message est vide ou si la personne
     * écrit trop vite : deux secondes entre deux messages suffisent à tenir
     * une conversation et coupent court à l'inondation.
     */
    public static function say(int $eventId, ?int $regId, string $name, string $body, bool $staff = false): bool
    {
        $body = trim(preg_replace('/\s+/u', ' ', $body) ?? '');
        if ($body === '') return false;

        if ($regId !== null && !$staff) {
            $dernier = DB::val(
                'SELECT created_at FROM event_chat WHERE event_id = ? AND registration_id = ? ORDER BY id DESC LIMIT 1',
                [$eventId, $regId]
            );
            if ($dernier && (time() - strtotime((string)$dernier)) < 2) return false;
        }

        DB::insert('event_chat', [
            'event_id' => $eventId,
            'registration_id' => $regId,
            'name' => mb_substr($name, 0, 80),
            'body' => mb_substr($body, 0, self::MAX_BODY),
            'is_staff' => $staff ? 1 : 0,
        ]);
        return true;
    }

    /** Messages postés après $since, les plus anciens d'abord. */
    public static function messages(int $eventId, int $since = 0, int $limit = 60): array
    {
        return DB::all(
            'SELECT id, name, body, is_staff, created_at FROM event_chat
              WHERE event_id = ? AND id > ? AND is_hidden = 0
              ORDER BY id LIMIT ' . max(1, min(200, $limit)),
            [$eventId, $since]
        );
    }

    /** Les derniers messages, pour quelqu'un qui arrive en cours de route. */
    public static function recent(int $eventId, int $limit = 40): array
    {
        $rows = DB::all(
            'SELECT id, name, body, is_staff, created_at FROM event_chat
              WHERE event_id = ? AND is_hidden = 0
              ORDER BY id DESC LIMIT ' . max(1, min(200, $limit)),
            [$eventId]
        );
        return array_reverse($rows);
    }

    /**
     * Où en est l'événement : avant, pendant, ou terminé.
     *
     * Sans heure de fin, on laisse la salle ouverte trois heures : mieux vaut
     * une salle encore ouverte qu'une porte fermée au nez des participants.
     */
    public static function phase(array $e): string
    {
        $debut = strtotime((string)$e['starts_at']);
        $fin = !empty($e['ends_at']) ? strtotime((string)$e['ends_at']) : $debut + 3 * 3600;
        $maintenant = time();
        if ($maintenant < $debut - 15 * 60) return 'early';   // la salle ouvre un quart d'heure avant
        if ($maintenant > $fin) return 'over';
        return 'live';
    }

    /* ---------------------------------------------------------------
       Diapositives : l'académie montre ses pages et reste en vidéo.
       Les pages sont des images déposées dans l'administration ; une
       seule colonne en base dit laquelle tout le monde regarde, si bien
       que le relevé qui porte déjà la discussion la porte aussi.
       --------------------------------------------------------------- */

    /** Les pages de l'événement, dans l'ordre choisi. */
    public static function slides(int $eventId): array
    {
        return DB::all('SELECT id, position, image, caption FROM event_slides
                         WHERE event_id = ? ORDER BY position, id', [$eventId]);
    }

    /** Numéro de la page montrée en ce moment ; 0 = aucune, la vidéo seule. */
    public static function currentSlide(int $eventId): int
    {
        return (int)DB::val('SELECT slide_current FROM events WHERE id = ?', [$eventId]);
    }

    /**
     * Change la page montrée à tout le monde.
     *
     * On borne au nombre de pages déposées : une valeur venue du navigateur
     * ne doit jamais laisser la salle sur une page qui n'existe pas.
     */
    public static function setSlide(int $eventId, int $position): int
    {
        $total = (int)DB::val('SELECT COUNT(*) FROM event_slides WHERE event_id = ?', [$eventId]);
        $position = max(0, min($position, $total));
        DB::update('events', ['slide_current' => $position], 'id = ?', [$eventId]);
        return $position;
    }

    /** Adresse personnelle de la salle, donnée dans les e-mails. */
    public static function url(int $eventId, int $regId): string
    {
        return full_url('events/' . $eventId . '/room/' . Reminders::cancelToken($regId));
    }
}
