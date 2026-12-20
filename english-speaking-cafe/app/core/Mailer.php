<?php
/** Envoi d'e-mails via mail() (fonctionne nativement sur cPanel) */
declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    /** Derniere erreur d'envoi et dialogue serveur : lus par l'outil de diagnostic. */
    public static string $lastError = '';
    public static string $lastTranscript = '';

    public static function send(string $to, string $subject, string $html): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
        $from = self::fromBox();
        $name = (string)config('mail.from_name', 'XY Academy Speaking Café');
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . mb_encode_mimeheader($name) . " <$from>",
            'Reply-To: ' . $from,
        ];
        $body = '<div style="font-family:Arial,sans-serif;background:#f7f3ea;padding:32px"><div style="max-width:560px;margin:auto;background:#fff;border-radius:16px;padding:32px;color:#1f1a17">'
            . '<p style="font-family:Georgia,serif;font-size:22px;color:#0f4a37;margin:0 0 16px"><b>XY Academy</b> · Speaking Café</p>'
            . $html . '<p style="color:#8a7f72;font-size:12px;margin-top:32px">XY Academy</p></div></div>';

        // SMTP authentifie des qu'il est configure : sur mutualise, mail() est
        // souvent desactivee ou ses messages sont jetes sans avertissement.
        $cfg = (array)config('mail', []);
        if (!empty($cfg['smtp_host'])) {
            $smtp = new Smtp();
            try {
                $smtp->send($cfg, $from, $name, $to, $subject, $body);
                log_line('mail.log', "SENT $to — $subject (smtp)");
                return true;
            } catch (\Throwable $e) {
                // Conserve pour le diagnostic : le dialogue avec le serveur dit
                // precisement ou l'envoi a ete refuse.
                self::$lastError = $e->getMessage();
                self::$lastTranscript = $smtp->transcript();
                log_line('mail.log', "FAIL $to — $subject (smtp : " . $e->getMessage() . ')');
                return false;
            }
        }

        $ok = @mail($to, mb_encode_mimeheader($subject), $body, implode("\r\n", $headers));
        log_line('mail.log', ($ok ? 'SENT ' : 'FAIL ') . "$to — $subject" . ($ok ? '' : ' (mail() refuse)'));
        return $ok;
    }

    /** Bloc de détails commun aux e-mails de cours */
    private static function lessonBlock(array $b): string
    {
        $venue = $b['mode'] === 'online'
            ? ($b['meeting_link'] ?? '') ?: __('Online — the link is sent with your confirmation')
            : (($b['venue'] ?? '') ?: __('Venue in Istanbul — confirmed with you before the lesson'));
        $rows = [
            __('Programme') => tf($b, 'program_name'),
            __('Date') => fmt_date($b['starts_at'], 'l j F Y'),
            __('Time (Istanbul)') => fmt_time($b['starts_at']) . (!empty($b['ends_at']) ? ' – ' . fmt_time($b['ends_at']) : ''),
            __('Duration') => __(':n min', ['n' => lesson_duration($b['mode'] ?? 'online', $b['duration_min'] ?? 60, $b['duration_to'] ?? null)]),
            __('Format') => $b['mode'] === 'online' ? __('Online') : __('Face-to-face'),
            __('Place / link') => $venue,
            __('Price') => money_range($b['price'] ?? 0, $b['price_to'] ?? null),
        ];
        if (!empty($b['teacher_name'])) $rows[__('Trainer')] = $b['teacher_name'];
        if (!empty($b['coupon_code'])) $rows[__('Discount code')] = $b['coupon_code'];
        $html = '<table style="border-collapse:collapse;margin:16px 0;font-size:14px">';
        foreach ($rows as $k => $v) {
            $html .= '<tr><td style="padding:4px 16px 4px 0;color:#5E6E80">' . e($k) . '</td><td style="padding:4px 0"><b>' . e((string)$v) . '</b></td></tr>';
        }
        $html .= '</table>';
        if (!empty($b['access_token'])) {
            $link = url('lesson/' . $b['access_token']);
            $html .= '<p style="font-size:14px"><a href="' . e($link) . '" style="color:#0f4a37"><b>'
                . e(__('View your lesson or ask for an extension')) . '</b></a></p>';
        }
        return $html . '<p style="font-size:13px;color:#5E6E80">'
            . e(__('Free cancellation up to :hours hours before the lesson. Payment is arranged directly with us — there is no online payment.', ['hours' => (int)setting('cancellation_hours', 24)]))
            . '</p>';
    }

    private static function bookingRow(int $id): ?array
    {
        return DB::one('SELECT b.*, s.starts_at, s.ends_at, s.mode, s.venue, s.meeting_link, p.name AS program_name, p.name_tr AS program_name_tr,
                               p.duration_min, p.duration_to, p.price, p.price_to, t.display_name AS teacher_name, u.email AS learner_email
                        FROM bookings b JOIN sessions s ON s.id = b.session_id JOIN programs p ON p.id = s.program_id
                        LEFT JOIN teachers t ON t.id = s.teacher_id JOIN users u ON u.id = b.user_id WHERE b.id = ?', [$id]);
    }

    /** Accusé de réception d'une demande sur un créneau publié */
    public static function bookingRequested(int $bookingId, string $status): void
    {
        $b = self::bookingRow($bookingId);
        if (!$b) return;
        $intro = $status === 'waitlist'
            ? __('This time is fully booked, so you are on the waiting list. We will write to you as soon as a place opens.')
            : __('We have received your request. It is pending confirmation — we will reply by email shortly.');
        self::send((string)$b['learner_email'], __('Your lesson request — XY Academy'),
            '<p>' . e(__('Hello :name,', ['name' => $b['guest_name'] ?: ''])) . '</p><p>' . e($intro) . '</p>'
            . self::lessonBlock($b)
            . '<p style="font-size:13px;color:#5E6E80">' . e(__('This email is a receipt, not a confirmation.')) . '</p>');
        self::notifyAdmin(__('New lesson request'), '<p>' . e($b['guest_name'] . ' — ' . $b['learner_email'] . ' — ' . $b['guest_phone']) . '</p>' . self::lessonBlock($b));
    }

    /** Confirmation écrite envoyée par l'académie */
    public static function bookingConfirmed(int $bookingId): void
    {
        $b = self::bookingRow($bookingId);
        if (!$b || !$b['learner_email']) return;
        self::send((string)$b['learner_email'], __('Your lesson is confirmed — XY Academy'),
            '<p>' . e(__('Hello :name,', ['name' => $b['guest_name'] ?: ''])) . '</p>'
            . '<p>' . e(__('Your lesson is confirmed. Here are the details:')) . '</p>' . self::lessonBlock($b));
    }

    /** Demande sans créneau publié */
    public static function lessonRequested(int $id): void
    {
        $r = DB::one('SELECT lr.*, p.name AS program_name, p.name_tr AS program_name_tr FROM lesson_requests lr LEFT JOIN programs p ON p.id = lr.program_id WHERE lr.id = ?', [$id]);
        if (!$r) return;
        $detail = '<p>' . e(__('Programme')) . ': <b>' . e(tf($r, 'program_name') ?: '—') . '</b><br>'
            . e(__('Format')) . ': <b>' . e($r['format'] === 'online' ? __('Online') : __('Face-to-face')) . '</b>'
            . (!empty($r['transport']) ? '<br>' . e(__('Pick-up from school')) . ': <b>' . e(__('Yes')) . '</b>' : '')
            . (!empty($r['school']) ? '<br>' . e(__('School')) . ': <b>' . e($r['school']) . '</b>' : '')
            . ($r['preferred'] ? '<br>' . e(__('Preferred times')) . ': <b>' . e($r['preferred']) . '</b>' : '') . '</p>';
        self::send((string)$r['email'], __('Your lesson request — XY Academy'),
            '<p>' . e(__('Hello :name,', ['name' => $r['name']])) . '</p>'
            . '<p>' . e(__('We have received your request. It is pending confirmation — we will reply by email with the times we can offer you.')) . '</p>' . $detail);
        self::notifyAdmin(__('New lesson request'), '<p>' . e($r['name'] . ' — ' . $r['email'] . ' — ' . $r['phone']) . '</p>' . $detail . '<p>' . nl2br(e((string)$r['message'])) . '</p>');
    }

    /**
     * Message du formulaire de contact : accuse de reception a la personne,
     * message complet a l'academie. Sans l'accuse, le visiteur ne sait pas si
     * son message est parti.
     */
    public static function contactMessage(array $d): void
    {
        $nom     = trim((string)($d['name'] ?? ''));
        $email   = (string)($d['email'] ?? '');
        // Le sujet est stocke en anglais : on le traduit pour l'affichage
        $sujet   = __(trim((string)($d['topic'] ?? '')) ?: 'General');
        $message = (string)($d['message'] ?? '');

        $copie = '<p style="color:#8a7f72;font-size:13px">' . e(__('Your message')) . ' — <b>' . e($sujet) . '</b></p>'
            . '<blockquote style="margin:0;padding:12px 16px;border-left:3px solid #e6ddcc;color:#5a5048">'
            . nl2br(e($message)) . '</blockquote>';

        self::send($email, __('We have your message — XY Academy'),
            '<p>' . e(__('Hello :name,', ['name' => $nom])) . '</p>'
            . '<p>' . e(__('We have your message and will reply by email, usually within one working day.')) . '</p>'
            . $copie
            . '<p>' . e(__('If anything changes in the meantime, simply reply to this email.')) . '</p>');

        self::notifyAdmin(__('New contact message') . ' — ' . $sujet,
            '<p><b>' . e($nom) . '</b> — ' . e($email) . '</p><p>' . nl2br(e($message)) . '</p>');
    }

    /** Demande de devis : accusé de réception au demandeur, détail complet à l'académie. */
    public static function quoteRequested(int $id): void
    {
        $q = DB::one('SELECT q.*, p.name AS program_name, p.name_tr AS program_name_tr
                      FROM quote_requests q LEFT JOIN programs p ON p.id = q.program_id WHERE q.id = ?', [$id]);
        if (!$q) return;

        $audience = ['individual' => __('One learner'), 'group' => __('A group of friends or family'),
                     'company' => __('A company'), 'school' => __('A school')][$q['audience']] ?? '—';
        $format = ['online' => __('Online'), 'in_person' => __('Face-to-face')][$q['format']] ?? __('Online or face-to-face');

        $rows = [
            __('Who it is for') => $audience,
            __('Programme') => tf($q, 'program_name') ?: __('To be decided together'),
            __('Number of learners') => (string)(int)$q['people'],
            __('Format') => $format,
            __('Rhythm') => (string)$q['frequency'],
            __('Starting') => (string)$q['starts'],
            __('Organisation') => (string)$q['org'],
            __('Discount code') => (string)$q['coupon_code'],
        ];
        $detail = '<p>';
        foreach ($rows as $k => $v) {
            if (trim((string)$v) === '') continue;
            $detail .= e($k) . ': <b>' . e($v) . '</b><br>';
        }
        $detail = rtrim($detail, '<br>') . '</p>';

        self::send((string)$q['email'], __('Your quote request — XY Academy'),
            '<p>' . e(__('Hello :name,', ['name' => $q['name']])) . '</p>'
            . '<p>' . e(__('We have your request. We will study it and send you a costed proposal by email, usually within one working day.')) . '</p>'
            . $detail
            . '<p>' . e(__('If anything changes in the meantime, simply reply to this email.')) . '</p>');

        self::notifyAdmin(__('New quote request'),
            '<p><b>' . e($q['name']) . '</b> — ' . e($q['email']) . ' — ' . e((string)$q['phone']) . '</p>'
            . $detail
            . ($q['message'] !== '' ? '<p>' . nl2br(e((string)$q['message'])) . '</p>' : ''));
    }

    /**
     * Inscription a un evenement : confirmation a la personne, alerte a l'academie.
     * $setupToken, quand il est fourni, ouvre le lien de creation de mot de passe
     * du compte qui vient d'etre cree pour elle.
     */
    /**
     * Bouton « rejoindre », vide tant qu'aucune porte n'est ouverte.
     *
     * Quand la salle du site est active, c'est elle qu'on donne : l'adresse
     * est personnelle, la personne arrive sous son nom et n'a aucun compte a
     * creer. Sinon on donne le lien de reunion tel quel.
     */
    private static function joinButton(?string $lien, ?int $regId = null, ?array $ev = null): string
    {
        $salle = ($regId && $ev && !empty($ev['room_enabled'])) ? Room::url((int)$ev['event_id'], $regId) : '';
        $cible = $salle ?: trim((string)$lien);
        if ($cible === '') return '';
        return '<p style="margin:18px 0"><a href="' . e($cible) . '" style="background:#1B4332;color:#fff;padding:12px 22px;border-radius:999px;text-decoration:none;display:inline-block">'
            . e($salle ? __('Enter the room') : __('Join the meeting')) . '</a></p>'
            . '<p style="font-size:13px;color:#5E6E80">' . e($cible) . '</p>';
    }

    /**
     * Envoie le lien de visioconference a tous les inscrits d'un evenement.
     *
     * Declenche a la main depuis la fiche de l'evenement : le lien d'une
     * reunion n'existe souvent qu'une heure avant, bien apres les
     * inscriptions. Rend le nombre de personnes prevenues.
     */
    public static function eventLinkBlast(int $eventId): int
    {
        $e = DB::one('SELECT id, title, title_tr, starts_at, meeting_link, room_enabled FROM events WHERE id = ?', [$eventId]);
        if (!$e || (trim((string)$e['meeting_link']) === '' && !(int)$e['room_enabled'])) return 0;

        $lien  = trim((string)$e['meeting_link']);
        $titre = tf($e, 'title');
        $quand = date('d.m.Y · H:i', strtotime((string)$e['starts_at']));

        $gens = DB::all("SELECT r.id, u.first_name, u.last_name, u.email
                           FROM event_registrations r JOIN users u ON u.id = r.user_id
                          WHERE r.event_id = ? AND r.status IN ('pending','confirmed')", [$eventId]);

        $n = 0;
        foreach ($gens as $g) {
            if (!$g['email']) continue;
            $ok = self::send((string)$g['email'], __('Join link — :title', ['title' => $titre]),
                '<p>' . e(__('Hello :name,', ['name' => trim($g['first_name'] . ' ' . $g['last_name'])])) . '</p>'
                . '<p>' . e(__('Here is the link to join :title on :date.', ['title' => $titre, 'date' => $quand])) . '</p>'
                . self::joinButton($lien, (int)$g['id'], ['event_id' => $eventId, 'room_enabled' => $e['room_enabled']])
                . self::cancelFooter((int)$g['id']));
            if ($ok) $n++;
        }
        return $n;
    }

    /** Meme chose pour un creneau de cours en ligne. */
    public static function sessionLinkBlast(int $sessionId): int
    {
        $s = DB::one('SELECT s.id, s.starts_at, s.meeting_link, p.name AS program_name, p.name_tr AS program_name_tr
                        FROM sessions s JOIN programs p ON p.id = s.program_id WHERE s.id = ?', [$sessionId]);
        if (!$s || trim((string)$s['meeting_link']) === '') return 0;

        $lien  = trim((string)$s['meeting_link']);
        $titre = tf($s, 'program_name');
        $quand = date('d.m.Y · H:i', strtotime((string)$s['starts_at']));

        $gens = DB::all("SELECT b.id, u.first_name, u.last_name, u.email, payer.email AS payer_email
                           FROM bookings b
                           JOIN users u ON u.id = b.user_id
                           JOIN users payer ON payer.id = b.booked_by
                          WHERE b.session_id = ? AND b.status IN ('pending','confirmed')", [$sessionId]);

        $n = 0;
        foreach ($gens as $g) {
            $to = (string)($g['payer_email'] ?: $g['email']);
            if (!$to) continue;
            $ok = self::send($to, __('Join link — :title', ['title' => $titre]),
                '<p>' . e(__('Hello :name,', ['name' => trim($g['first_name'] . ' ' . $g['last_name'])])) . '</p>'
                . '<p>' . e(__('Here is the link to join :title on :date.', ['title' => $titre, 'date' => $quand])) . '</p>'
                . self::joinButton($lien));
            if ($ok) $n++;
        }
        return $n;
    }

    /**
     * Pied de page des courriers d'evenement : le lien qui libere la place.
     *
     * Il est dans chaque message, pas seulement le premier : quelqu'un qui
     * decide la veille au soir de ne pas venir cherche le dernier e-mail recu,
     * pas celui d'il y a trois semaines. Le jeton tient lieu de mot de passe,
     * il n'ouvre que cette inscription.
     */
    private static function cancelFooter(int $regId): string
    {
        $url = Reminders::cancelUrl($regId);
        return '<hr style="border:none;border-top:1px solid #E6E0D4;margin:22px 0">'
            . '<p style="font-size:13px;color:#5E6E80">' . e(__('Cannot make it?')) . ' '
            . '<a href="' . e($url) . '">' . e(__('Cancel my place and stop these reminders')) . '</a>.</p>';
    }

    /**
     * Rappel avant l'evenement : la veille, puis deux heures, une heure et dix
     * minutes avant. Rend vrai si le message est parti, pour que le cron sache
     * s'il doit reessayer.
     */
    public static function eventReminder(int $regId, string $kind): bool
    {
        $r = DB::one('SELECT r.status, e.id AS event_id, e.title, e.title_tr, e.starts_at, e.location, e.price,
                             e.meeting_link, e.room_enabled,
                             u.first_name, u.last_name, u.email
                      FROM event_registrations r
                      JOIN events e ON e.id = r.event_id
                      JOIN users  u ON u.id = r.user_id
                      WHERE r.id = ?', [$regId]);
        if (!$r || !$r['email']) return false;

        $name  = trim($r['first_name'] . ' ' . $r['last_name']);
        $title = tf($r, 'title');
        $when  = date('d.m.Y · H:i', strtotime((string)$r['starts_at']));

        [$sujet, $phrase] = match ($kind) {
            '24h' => [__('Tomorrow: :title', ['title' => $title]),
                      __('Your event is tomorrow. Here are the details one more time.')],
            '2h'  => [__('In two hours: :title', ['title' => $title]),
                      __('Your event starts in two hours.')],
            '1h'  => [__('In one hour: :title', ['title' => $title]),
                      __('Your event starts in one hour.')],
            default => [__('In ten minutes: :title', ['title' => $title]),
                        __('Your event starts in ten minutes. See you shortly!')],
        };

        $detail = '<p>' . e(__('Event')) . ': <b>' . e($title) . '</b><br>'
            . e(__('Date')) . ': <b>' . e($when) . '</b>'
            . ($r['location'] ? '<br>' . e(__('Where')) . ': <b>' . e((string)$r['location']) . '</b>' : '')
            . '</p>';

        return self::send((string)$r['email'], $sujet,
            '<p>' . e(__('Hello :name,', ['name' => $name])) . '</p>'
            . '<p>' . e($phrase) . '</p>'
            . $detail
            . self::joinButton((string)$r['meeting_link'], $regId, ['event_id' => (int)$r['event_id'], 'room_enabled' => $r['room_enabled']])
            . self::cancelFooter($regId));
    }

    public static function eventRegistered(int $regId, ?string $setupToken = null): void
    {
        $r = DB::one('SELECT r.status, e.id AS event_id, e.title, e.title_tr, e.starts_at, e.location, e.price,
                             e.meeting_link, e.room_enabled,
                             u.first_name, u.last_name, u.email
                      FROM event_registrations r
                      JOIN events e ON e.id = r.event_id
                      JOIN users  u ON u.id = r.user_id
                      WHERE r.id = ?', [$regId]);
        if (!$r || !$r['email']) return;

        $name  = trim($r['first_name'] . ' ' . $r['last_name']);
        $title = tf($r, 'title');
        $when  = date('d.m.Y · H:i', strtotime((string)$r['starts_at']));
        $price = (float)$r['price'] > 0 ? money((float)$r["price"]) : __('Free');

        $detail = '<p>' . e(__('Event')) . ': <b>' . e($title) . '</b><br>'
            . e(__('Date')) . ': <b>' . e($when) . '</b>'
            . ($r['location'] ? '<br>' . e(__('Where')) . ': <b>' . e((string)$r['location']) . '</b>' : '')
            . '<br>' . e(__('Price')) . ': <b>' . e($price) . '</b></p>';

        $lead = $r['status'] === 'waitlist'
            ? __('The event is full, so you are on the waiting list. We will write to you as soon as a place opens.')
            : __('Your place is reserved, pending our confirmation. We will write to you shortly.');

        // Le compte vient d'etre cree : on lui donne le lien pour choisir son mot de passe,
        // sinon il ne pourra jamais se reconnecter a son espace.
        $account = '';
        if ($setupToken) {
            $account = '<p>' . e(__('We have opened an account for you so you can follow your bookings.')) . '</p>'
                . '<p><a href="' . e(full_url('reset/' . $setupToken)) . '">'
                . e(__('Choose my password')) . '</a> — ' . e(__('this link is valid for 7 days.')) . '</p>';
        }

        self::send((string)$r['email'], __('Your place — :title', ['title' => $title]),
            '<p>' . e(__('Hello :name,', ['name' => $name])) . '</p>'
            . '<p>' . e($lead) . '</p>'
            . $detail
            . self::joinButton((string)$r['meeting_link'], $regId, ['event_id' => (int)$r['event_id'], 'room_enabled' => $r['room_enabled']])
            . $account
            . '<p>' . e(__('If anything changes in the meantime, simply reply to this email.')) . '</p>'
            . self::cancelFooter($regId));

        self::notifyAdmin(__('New event registration'),
            '<p><b>' . e($name) . '</b> — ' . e((string)$r['email']) . '</p>' . $detail
            . '<p>' . e(__('Status')) . ': <b>' . e($r['status']) . '</b></p>');
    }

    /**
     * L'academie a change le statut d'une inscription a un evenement : la
     * personne l'apprend par e-mail, dans la langue du site.
     */
    public static function eventStatusChanged(int $regId): void
    {
        $r = DB::one('SELECT r.status, e.title, e.title_tr, e.starts_at, e.location, e.price,
                             u.first_name, u.last_name, u.email
                      FROM event_registrations r
                      JOIN events e ON e.id = r.event_id
                      JOIN users  u ON u.id = r.user_id
                      WHERE r.id = ?', [$regId]);
        if (!$r || !$r['email']) return;

        $titre = tf($r, 'title');
        $quand = date('d.m.Y · H:i', strtotime((string)$r['starts_at']));

        // Un statut interne ne dit rien a la personne : chacun a sa phrase.
        [$sujet, $phrase] = match ((string)$r['status']) {
            'confirmed' => [__('Your place is confirmed — :title', ['title' => $titre]),
                            __('Your place is confirmed. We look forward to seeing you.')],
            'cancelled' => [__('Your registration was cancelled — :title', ['title' => $titre]),
                            __('Your registration has been cancelled. Write to us if this is a mistake.')],
            'waitlist'  => [__('You are on the waiting list — :title', ['title' => $titre]),
                            __('The event is full, so you are on the waiting list. We will write to you as soon as a place opens.')],
            'attended'  => [__('Thank you for coming — :title', ['title' => $titre]),
                            __('Thank you for coming. We hope to see you at the next one.')],
            default     => [__('Your place — :title', ['title' => $titre]),
                            __('Your place is reserved, pending our confirmation. We will write to you shortly.')],
        };

        $detail = '<p>' . e(__('Event')) . ': <b>' . e($titre) . '</b><br>'
            . e(__('Date')) . ': <b>' . e($quand) . '</b>'
            . ($r['location'] ? '<br>' . e(__('Where')) . ': <b>' . e((string)$r['location']) . '</b>' : '') . '</p>';

        // Le lien d'annulation n'a plus de sens sur une place deja annulee
        // ni sur un evenement passe.
        $pied = in_array((string)$r['status'], ['pending', 'confirmed', 'waitlist'], true)
            ? self::cancelFooter($regId) : '';

        self::send((string)$r['email'], $sujet,
            '<p>' . e(__('Hello :name,', ['name' => trim($r['first_name'] . ' ' . $r['last_name'])])) . '</p>'
            . '<p>' . e($phrase) . '</p>' . $detail
            . '<p>' . e(__('If anything changes in the meantime, simply reply to this email.')) . '</p>'
            . $pied);
    }

    /** Statut d'une reservation change par l'academie : la personne en est informee. */
    public static function bookingStatusChanged(int $bookingId): void
    {
        $b = self::bookingRow($bookingId);
        if (!$b || empty($b['learner_email'])) return;

        [$sujet, $phrase] = match ((string)$b['status']) {
            'confirmed' => [__('Your lesson is confirmed — XY Academy'), __('Your lesson is confirmed. Here are the details:')],
            'cancelled' => [__('Your lesson was cancelled — XY Academy'), __('Your booking has been cancelled. Write to us if this is a mistake.')],
            'waitlist'  => [__('You are on the waiting list — XY Academy'), __('This time is full, so you are on the waiting list. We will write to you as soon as a place opens.')],
            'attended'  => [__('Thank you for coming — XY Academy'), __('Thank you for coming. We hope to see you at the next one.')],
            default     => [__('Your lesson request — XY Academy'), __('We have received your request. It is pending confirmation — we will reply by email with the times we can offer you.')],
        };

        self::send((string)$b['learner_email'], $sujet,
            '<p>' . e(__('Hi :name,', ['name' => $b['guest_name'] ?: ''])) . '</p>'
            . '<p>' . e($phrase) . '</p>' . self::lessonBlock($b));
    }

    private static function notifyAdmin(string $subject, string $html): void
    {
        $to = self::adminBox();
        if ($to) self::send($to, $subject, $html);
    }

    /**
     * Adresse expeditrice : celle du site, pour tous les courriers. Une seule
     * boite a surveiller, et jamais d'envoi depuis un autre domaine, qui
     * echouerait a SPF et finirait en indesirables.
     */
    public static function fromBox(): string
    {
        return (string)config('mail.from', 'hello@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    }

    /** Adresse interne a prevenir : la boite de contact du site. */
    public static function adminBox(): string
    {
        return (string)setting('contact_email', (string)config('mail.from', ''));
    }

    public static function notifyPromotion(int $bookingId): void
    {
        $b = DB::one('SELECT b.status, u.email, u.first_name, p.name, s.starts_at, payer.email AS payer_email FROM bookings b JOIN users u ON u.id = b.user_id JOIN users payer ON payer.id = b.booked_by JOIN sessions s ON s.id = b.session_id JOIN programs p ON p.id = s.program_id WHERE b.id = ?', [$bookingId]);
        if (!$b) return;
        $msg = $b['status'] === 'confirmed' ? e(__('Your seat is confirmed.')) : e(__('A seat is held for you — please complete payment from your dashboard to confirm it.'));
        self::send($b['payer_email'] ?: (string)$b['email'], __('Good news: a seat just opened up'), '<p>' . e(__('Hi :name,', ['name' => $b['first_name']])) . '</p><p>' . e(__('A place opened up in :program on :date.', ['program' => $b['name'], 'date' => fmt_date($b['starts_at'], 'l j F, H:i')])) . ' ' . $msg . '</p><p><a href="' . e(full_url('dashboard')) . '">' . e(__('Open my dashboard')) . '</a></p>');
    }

    /** Rappel envoyé peu avant la fin d'une séance en ligne (tâche cron). */
    public static function lessonEnding(int $bookingId): void
    {
        $b = self::bookingRow($bookingId);
        if (!$b) return;
        $min = (int)setting('extension_notice_min', 10);
        $link = url('lesson/' . $b['access_token']);
        $html = '<p>' . e(__('Hello :name,', ['name' => $b['guest_name'] ?: ''])) . '</p>'
            . '<p>' . e(__('Your lesson ends in about :n minutes. Would you like to carry on for another session?', ['n' => $min])) . '</p>'
            . '<p><a href="' . e($link) . '" style="color:#0f4a37"><b>' . e(__('Ask for an extension')) . '</b></a></p>'
            . '<p style="font-size:13px;color:#5E6E80">' . e(__('An extension is a new session at the same price. We confirm it with you and it is paid directly with us.')) . '</p>';
        self::send((string)$b['learner_email'], __('Your lesson ends soon — XY Academy'), $html);
    }

    /** Demande de prolongation transmise à l'académie. */
    public static function extensionRequested(int $bookingId): void
    {
        $b = self::bookingRow($bookingId);
        if (!$b) return;
        self::send((string)$b['learner_email'], __('Extension requested — XY Academy'),
            '<p>' . e(__('We have received your extension request. We will confirm the new session with you by email.')) . '</p>' . self::lessonBlock($b));
        self::notifyAdmin(__('Extension requested'),
            '<p><b>' . e((string)$b['guest_name']) . '</b> — ' . e((string)$b['learner_email']) . '</p>' . self::lessonBlock($b));
    }
}
