<?php
/**
 * Demande de cours (« Book a Lesson »).
 * Aucun paiement en ligne : toute demande reste « en attente de confirmation »
 * jusqu'à validation écrite par l'académie.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{DB, View, Auth, Booking, Mailer, Reminders};

final class BookingController
{
    public function wizard(): void
    {
        $programs = SiteController::programsAll();
        $teachers = SiteController::teachersBookable();
        // Tarifs du club après l'école : le parent doit voir l'écart avec et sans ramassage
        $afterSchool = DB::one("SELECT price, price_to FROM programs WHERE slug = 'after-school' AND is_active = 1");
        $me = Auth::user();
        View::render('booking/wizard', [
            'title' => 'Book a Lesson',
            'description' => 'Request an English lesson: choose your programme, online or face-to-face, and a time. We confirm by email.',
            'programs' => $programs,
            'teachers' => $teachers,
            'afterSchool' => $afterSchool,
            'me' => $me,
            'pre' => ['program' => input('program'), 'format' => input('format'), 'session' => (int)input('session')],
            'bodyClass' => 'is-booking',
            'scripts' => ['js/booking.js'],
        ]);
    }

    public function store(): void
    {
        // Pot de miel anti-spam
        if (input('website')) redirect('/book');

        $d = [
            'program_id' => (int)input('program_id'),
            'format' => in_array(input('format'), ['online', 'in_person'], true) ? input('format') : 'online',
            'name' => trim((string)input('name')),
            'email' => mb_strtolower(trim((string)input('email'))),
            'phone' => trim((string)input('phone')),
            'preferred' => trim((string)input('preferred')),
            'message' => trim((string)input('message')),
            'transport' => (int)(bool)input('transport'),
            'school' => trim((string)input('school')),
            'coupon' => '',
        ];
        $sessionId = (int)input('session_id');
        $errors = [];

        // Code de réduction : accepté seulement s'il est encore valide
        $typed = strtoupper(trim((string)input('coupon')));
        if ($typed !== '') {
            if (Booking::coupon($typed)) $d['coupon'] = $typed;
            else $errors[] = __('This discount code is not valid or has expired.');
        }

        if ($d['name'] === '') $errors[] = __('Please enter your name.');
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = __('Please enter a valid email address.');
        if (strlen(preg_replace('/\D+/', '', $d['phone'])) < 7) $errors[] = __('Please enter a phone number we can reach you on.');
        if (!input('terms')) $errors[] = __('Please accept the terms and the privacy notice.');
        if (!$sessionId && !$d['program_id']) $errors[] = __('Please choose a programme.');
        if ($errors) {
            keep_old($_POST);
            flash('error', implode(' ', $errors));
            redirect('/book?' . http_build_query(array_filter(['program' => input('program_slug'), 'format' => $d['format'], 'session' => $sessionId])));
        }

        // Sur un créneau déjà publié, la réservation ne porte pas ces deux champs :
        // on les joint au message pour ne rien perdre de la demande du parent.
        if ($sessionId && ($d['transport'] || $d['school'] !== '')) {
            $note = $d['transport'] ? __('Pick-up from school requested.') : __('No pick-up: the parent brings the child.');
            if ($d['school'] !== '') $note .= ' ' . __('School:') . ' ' . $d['school'];
            $d['message'] = trim($note . "\n" . $d['message']);
        }

        try {
            if ($sessionId) {
                $r = Booking::requestSeat($sessionId, $d);
                Booking::useCoupon($d['coupon']);
                Mailer::bookingRequested((int)$r['booking_id'], $r['status']);
                $_SESSION['booking_done'] = ['type' => $r['status'] === 'waitlist' ? 'waitlist' : 'session', 'id' => (int)$r['booking_id'], 'email' => $d['email']];
            } else {
                $id = Booking::requestOpen($d);
                Booking::useCoupon($d['coupon']);
                Mailer::lessonRequested($id);
                $_SESSION['booking_done'] = ['type' => 'open', 'id' => $id, 'email' => $d['email']];
            }
        } catch (\DomainException $e) {
            keep_old($_POST);
            flash('error', $e->getMessage());
            redirect('/book');
        }
        clear_old();
        redirect('/book/sent');
    }

    /** Page de confirmation après envoi */
    public function sent(): void
    {
        $r = $_SESSION['booking_done'] ?? null;
        if (!$r) redirect('/book');
        $booking = null;
        if (in_array($r['type'], ['session', 'waitlist'], true)) {
            $booking = DB::one('SELECT b.*, s.starts_at, s.ends_at, s.mode, s.venue, p.name AS program_name, p.name_tr AS program_name_tr, p.duration_min, p.price, p.price_to, t.display_name AS teacher_name
                                FROM bookings b JOIN sessions s ON s.id = b.session_id JOIN programs p ON p.id = s.program_id
                                LEFT JOIN teachers t ON t.id = s.teacher_id WHERE b.id = ?', [$r['id']]);
        }
        View::render('booking/sent', ['title' => 'Request sent', 'r' => $r, 'b' => $booking]);
    }

    /** Page personnelle d'un cours, accessible par le lien envoyé par e-mail. */
    public function lesson(string $token): void
    {
        $b = self::lessonByToken($token);
        if (!$b) abort(404, __('Lesson not found.'));
        View::render('booking/lesson', ['title' => __('Your lesson'), 'b' => $b]);
    }

    /** Demande de prolongation : enregistrée puis confirmée par l'académie. */
    public function extend(string $token): void
    {
        $b = self::lessonByToken($token);
        if (!$b) abort(404, __('Lesson not found.'));
        if ($b['extension_status'] === 'none') {
            DB::update('bookings', ['extension_status' => 'requested', 'extension_requested_at' => date('Y-m-d H:i:s')], 'id = ?', [$b['id']]);
            Mailer::extensionRequested((int)$b['id']);
            flash('success', __('Extension requested. We will confirm the new session with you by email.'));
        }
        redirect('/lesson/' . $token);
    }

    private static function lessonByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
        return DB::one('SELECT b.*, s.starts_at, s.ends_at, s.mode, s.venue, s.meeting_link,
                               p.name AS program_name, p.name_tr AS program_name_tr, p.duration_min, p.duration_to,
                               p.price, p.price_to, t.display_name AS teacher_name, t.photo AS teacher_photo
                        FROM bookings b JOIN sessions s ON s.id = b.session_id JOIN programs p ON p.id = s.program_id
                        LEFT JOIN teachers t ON t.id = s.teacher_id WHERE b.access_token = ?', [$token]);
    }

    public function cancel(string $id): void
    {
        $u = Auth::require();
        $b = DB::one('SELECT * FROM bookings WHERE id = ?', [(int)$id]);
        if (!$b || ((int)$b['booked_by'] !== (int)$u['id'] && !Auth::canActFor((int)$b['user_id']))) abort(403);
        try {
            Booking::cancel((int)$id, $u['role'] === 'admin');
            flash('success', __('Booking cancelled.'));
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
        }
        back();
    }

    /** Demande de place à un événement confirmé (sans paiement en ligne) */
    /**
     * Page d'annulation ouverte par le lien des e-mails.
     *
     * Elle ne fait qu'afficher : un logiciel de messagerie qui pre-charge les
     * liens d'un message annulerait la place sans que personne n'ait clique.
     * C'est le bouton de cette page, en POST, qui libere le siege.
     */
    public function cancelEvent(string $token): void
    {
        $r = self::eventByToken($token);
        if (!$r) abort(404, __('This registration was not found.'));
        View::render('booking/event-cancel', ['title' => __('Cancel my place'), 'r' => $r, 'token' => $token]);
    }

    /** Libere la place et coupe les rappels. */
    public function cancelEventConfirm(string $token): void
    {
        $r = self::eventByToken($token);
        if (!$r) abort(404, __('This registration was not found.'));

        if ($r['status'] !== 'cancelled') {
            DB::update('event_registrations', ['status' => 'cancelled'], 'id = ?', [$r['id']]);
            // Les rappels restants n'ont plus lieu d'etre : on les note comme
            // faits pour que le cron ne les envoie pas malgre l'annulation.
            foreach (array_keys(Reminders::STEPS) as $kind) {
                DB::q('INSERT IGNORE INTO event_reminders (registration_id, kind) VALUES (?, ?)', [$r['id'], $kind]);
            }
            Mailer::eventStatusChanged((int)$r['id']);
        }
        flash('success', __('Your place is cancelled. Thank you for letting us know.'));
        redirect('/events');
    }

    /** Inscription designee par un jeton d'annulation. */
    private static function eventByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
        return DB::one('SELECT r.id, r.status, e.title, e.title_tr, e.starts_at, e.location,
                               u.first_name, u.last_name, u.email
                          FROM event_registrations r
                          JOIN events e ON e.id = r.event_id
                          JOIN users  u ON u.id = r.user_id
                         WHERE r.cancel_token = ?', [$token]);
    }

    public function registerEvent(string $id): void
    {
        $u = Auth::user();
        $name = $u ? trim($u['first_name'] . ' ' . $u['last_name']) : trim((string)input('name'));
        $email = $u ? (string)$u['email'] : mb_strtolower(trim((string)input('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            flash('info', __('Tell us your name and email and we will save you a place.'));
            redirect('/contact?topic=Speaking events');
        }
        try {
            [$userId, $regId] = DB::tx(function () use ($id, $name, $email) {
                $e = DB::one('SELECT * FROM events WHERE id = ? AND is_published = 1 FOR UPDATE', [(int)$id]);
                if (!$e || strtotime($e['starts_at']) < time()) throw new \DomainException(__('This event is not available.'));
                $userId = Booking::learnerFor($name, $email);
                $ex = DB::one('SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?', [$e['id'], $userId]);
                if ($ex && $ex['status'] !== 'cancelled') throw new \DomainException(__('You already have a request for this event.'));
                $taken = (int)DB::val("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status IN ('pending','confirmed','attended')", [$e['id']]);
                $status = $taken >= (int)$e['capacity'] ? 'waitlist' : 'pending';
                if ($ex) { DB::update('event_registrations', ['status' => $status], 'id = ?', [$ex['id']]); $regId = (int)$ex['id']; }
                else $regId = DB::insert('event_registrations', ['event_id' => $e['id'], 'user_id' => $userId, 'status' => $status]);
                return [$userId, $regId];
            });

            // Compte ouvert dans la foulee : la personne repart connectee et n'a plus
            // rien a ressaisir sur les pages Dersler / Etkinlikler. On ne connecte que
            // les comptes sans mot de passe, ceux que nous venons de creer : sinon il
            // suffirait de taper l'adresse d'autrui pour entrer chez lui.
            $setupToken = null;
            if (!$u) {
                $acc = DB::one('SELECT id, password_hash, is_active FROM users WHERE id = ?', [$userId]);
                if ($acc && !$acc['password_hash'] && (int)$acc['is_active'] === 1) {
                    $setupToken = bin2hex(random_bytes(24));
                    DB::update('users', [
                        'reset_token'   => hash('sha256', $setupToken),
                        'reset_expires' => date('Y-m-d H:i:s', time() + 7 * 86400),
                    ], 'id = ?', [$userId]);
                    Auth::login((int)$userId);
                }
            }

            Mailer::eventRegistered($regId, $setupToken);
            flash('success', $setupToken
                ? __('Request received. We have opened an account for you — check your email.')
                : __('Request received. We will confirm your place by email.'));
        } catch (\DomainException $ex) {
            flash('error', $ex->getMessage());
        }
        back();
    }
}
