<?php
/**
 * Salle d'un événement : la page que voient les inscrits, et les trois
 * adresses que sa page interroge — relevé, message, main levée.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{DB, View, Room, Auth};

final class RoomController
{
    /** La salle elle-même. */
    public function show(string $id, string $token): void
    {
        $r = Room::byToken((int)$id, $token);
        if (!$r) abort(404, __('This room was not found.'));

        if ($r['status'] === 'cancelled') {
            flash('error', __('Your place for this event is cancelled.'));
            redirect('/events');
        }
        if (!(int)$r['room_enabled']) {
            // La salle n'est pas ouverte : le lien de réunion, s'il existe,
            // reste la seule porte d'entrée.
            flash('info', __('The room is not open for this event.'));
            redirect('/events');
        }

        $nom = trim($r['first_name'] . ' ' . $r['last_name']);
        $phase = Room::phase($r);
        $presents = $phase === 'over' ? 0 : Room::touch((int)$r['event_id'], (int)$r['id'], $nom);
        $staff = self::isStaff();

        View::render('booking/event-room', [
            'title'    => tf($r, 'title'),
            'r'        => $r,
            'token'    => $token,
            'nom'      => $nom,
            'phase'    => $phase,
            'presents' => $presents,
            'staff'    => $staff,
            'hands'    => $staff ? Room::hands((int)$r['event_id']) : [],
            'embed'    => Room::embed((string)$r['meeting_link']),
            'slides'   => Room::slides((int)$r['event_id']),
            'slide'    => Room::currentSlide((int)$r['event_id']),
            'messages' => Room::recent((int)$r['event_id']),
        ], 'room');
    }

    /**
     * Relevé appelé toutes les quelques secondes par la page : les messages
     * reçus depuis le dernier, le nombre de présents, et l'état de l'événement.
     */
    public function poll(string $id, string $token): void
    {
        $r = Room::byToken((int)$id, $token);
        if (!$r || $r['status'] === 'cancelled' || !(int)$r['room_enabled']) self::json(['error' => 'gone'], 404);

        $nom = trim($r['first_name'] . ' ' . $r['last_name']);
        $since = (int)input('since', 0);
        $phase = Room::phase($r);

        // Les mains levees ne regardent que l'academie : un participant n'a pas
        // a savoir qui d'autre demande la parole.
        $hands = self::isStaff()
            ? array_map(static fn(array $h): string => (string)$h['name'], Room::hands((int)$r['event_id']))
            : null;

        self::json([
            'phase'    => $phase,
            'present'  => Room::touch((int)$r['event_id'], (int)$r['id'], $nom),
            'hands'    => $hands,
            'slide'    => Room::currentSlide((int)$r['event_id']),
            'messages' => array_map(static fn(array $m): array => [
                'id'    => (int)$m['id'],
                'name'  => (string)$m['name'],
                'body'  => (string)$m['body'],
                'staff' => (bool)$m['is_staff'],
                'at'    => date('H:i', strtotime((string)$m['created_at'])),
            ], Room::messages((int)$r['event_id'], $since)),
        ]);
    }

    /** Un message envoyé depuis la salle. */
    public function say(string $id, string $token): void
    {
        $r = Room::byToken((int)$id, $token);
        if (!$r || $r['status'] === 'cancelled' || !(int)$r['room_enabled']) self::json(['error' => 'gone'], 404);
        if (Room::phase($r) === 'over') self::json(['error' => 'over'], 403);

        $nom = trim($r['first_name'] . ' ' . $r['last_name']);
        // L'académie parle sous son propre nom, repérable dans la discussion.
        $ok = Room::say((int)$r['event_id'], (int)$r['id'], $nom, (string)input('body', ''), self::isStaff());

        self::json(['ok' => $ok]);
    }

    /** Lever ou baisser la main. */
    public function hand(string $id, string $token): void
    {
        $r = Room::byToken((int)$id, $token);
        if (!$r || $r['status'] === 'cancelled' || !(int)$r['room_enabled']) self::json(['error' => 'gone'], 404);

        $up = (string)input('up', '0') === '1';
        Room::raiseHand((int)$r['event_id'], (int)$r['id'], $up);
        self::json(['ok' => true, 'up' => $up]);
    }

    /**
     * Changer la page montree. Reservee a l'academie : un participant qui
     * appellerait cette adresse ferait tourner les pages de tout le monde.
     */
    public function slide(string $id, string $token): void
    {
        $r = Room::byToken((int)$id, $token);
        if (!$r || $r['status'] === 'cancelled' || !(int)$r['room_enabled']) self::json(['error' => 'gone'], 404);
        if (!self::isStaff()) self::json(['error' => 'forbidden'], 403);

        self::json(['ok' => true, 'slide' => Room::setSlide((int)$r['event_id'], (int)input('n', 0))]);
    }

    /** L'academie, reconnue a son compte : elle anime, elle ne participe pas. */
    private static function isStaff(): bool
    {
        $u = Auth::user();
        return $u && in_array($u['role'] ?? '', ['admin', 'teacher'], true);
    }

    private static function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
