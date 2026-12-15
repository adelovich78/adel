<?php
/** Pages publiques du site */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{DB, View, Auth, Mailer, Booking};

final class SiteController
{
    public static function programsAll(): array
    {
        return DB::all('SELECT * FROM programs WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public static function teachersAll(): array
    {
        return DB::all('SELECT * FROM teachers WHERE is_active = 1 ORDER BY sort_order, id');
    }

    /** Seuls les profils réellement réservables apparaissent dans la demande de cours. */
    public static function teachersBookable(): array
    {
        return DB::all('SELECT * FROM teachers WHERE is_active = 1 AND is_bookable = 1 ORDER BY sort_order, id');
    }

    /** Événements publiés et confirmés uniquement (date, lieu et capacité renseignés) */
    public static function eventsUpcoming(int $limit = 12): array
    {
        return DB::all("SELECT e.*, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status IN ('pending','confirmed','attended')) AS taken
                        FROM events e
                        WHERE e.is_published = 1 AND e.starts_at > NOW()
                          AND e.location IS NOT NULL AND e.location <> '' AND e.capacity > 0
                        ORDER BY e.starts_at LIMIT $limit");
    }

    public function home(): void
    {
        View::render('pages/home', [
            'title' => 'English lessons and speaking practice',
            'description' => 'Speak English with confidence. Real conversation and personal guidance with Hatice Söz Xynidis — online or in welcoming local venues in Istanbul.',
            'programs' => self::programsAll(),
            'teacher' => DB::one('SELECT * FROM teachers WHERE is_active = 1 ORDER BY sort_order LIMIT 1'),
            'events' => self::eventsUpcoming(3),
            // Les créneaux publiés passent avant tout le reste : c'est ce qu'un
            // visiteur vient chercher, et ce qui se périme.
            'sessions' => array_slice(array_values(array_filter(
                Booking::availableSessions(['limit' => 12]),
                fn($s) => (int)$s['seats_left'] > 0
            )), 0, 4),
            'bodyClass' => 'is-home',
        ]);
    }

    public function programs(): void
    {
        View::render('pages/programs', [
            'title' => 'Programmes',
            'description' => 'English programmes in Istanbul and online: small group conversation, one-to-one coaching, conversation tables, business English, pronunciation, children, teenagers, after-school and daytime clubs.',
            'programs' => self::programsAll(),
        ]);
    }

    public function program(string $slug): void
    {
        $p = DB::one('SELECT * FROM programs WHERE slug = ? AND is_active = 1', [$slug]);
        if (!$p) abort(404, __('Programme not found.'));
        View::render('pages/program', [
            'title' => tf($p, 'name'),
            'description' => tf($p, 'tagline'),
            'p' => $p,
            'sessions' => Booking::availableSessions(['program' => $slug, 'limit' => 8]),
            'others' => DB::all('SELECT * FROM programs WHERE is_active = 1 AND id <> ? ORDER BY sort_order LIMIT 3', [$p['id']]),
        ]);
    }

    public function teachers(): void
    {
        View::render('pages/teachers', [
            'description' => __('Meet the XY Academy trainers: Hatice Söz Xynidis, founder and lead English trainer in Istanbul, and Nikolaos Can Xynidis, student contributor.'),
            'title' => __('Teachers'),
            'teachers' => self::teachersAll(),
        ]);
    }

    public function organisations(): void
    {
        View::render('pages/organisations', ['title' => __('Companies & Schools'),
            'description' => __('English lessons for companies at your offices, and speaking workshops for private schools and nurseries in Istanbul — programme, schedule and written agreement defined with you.')]);
    }

    public function howItWorks(): void
    {
        $faq = [
            ['Is my booking confirmed straight away?', 'No. Every request is reviewed by us and stays “pending confirmation” until you receive the confirmation email. Nothing is charged in the meantime.'],
            ['How do I pay?', 'Payment is arranged directly with XY Academy once your lesson is confirmed. There is no online payment or card form on this website.'],
            ['Can I cancel or move a lesson?', 'Yes. Tell us at least :hours hours before the lesson and we will move it or cancel it free of charge. Later than that, please contact us and we will do our best.'],
            ['Where do face-to-face lessons take place?', 'At a venue in Istanbul agreed with you before the lesson. The exact address is always written in your confirmation email.'],
            ['Which language is used in the lesson?', 'Lessons are in English, with Turkish used when it helps to explain something. Your trainer is fluent in both.'],
        ];
        View::render('pages/how-it-works', ['title' => __('How It Works'), 'faq' => $faq,
            'description' => __('How booking an English lesson at XY Academy works: choose a programme, pick a time, and receive a written confirmation by email with the date, Istanbul time, place or link and price.')]);
    }

    public function events(): void
    {
        View::render('pages/events', [
            'title' => 'Speaking events',
            'description' => 'Occasional speaking meetups, conversation tables, quiz and film evenings. Published only once the date, venue and capacity are confirmed.',
            'events' => self::eventsUpcoming(30),
        ]);
    }

    public function about(): void
    {
        View::render('pages/about', [
            'title' => 'About',
            'description' => 'XY Academy is a founder-led English education brand, founded and led by Hatice Söz Xynidis, Corporate English Trainer.',
            'teacher' => DB::one('SELECT * FROM teachers WHERE is_active = 1 ORDER BY sort_order LIMIT 1'),
        ]);
    }

    public function contact(): void
    {
        View::render('pages/contact', ['title' => 'Contact', 'description' => 'Contact XY Academy about lessons, programmes and speaking events.']);
    }

    public function contactSend(): void
    {
        $d = ['name' => input('name'), 'email' => mb_strtolower((string)input('email')), 'topic' => input('topic'), 'message' => input('message')];
        // Pot de miel anti-spam
        if (input('website')) redirect('/contact');
        // Chaque manque est nomme : un message « remplissez tout » laisse le
        // visiteur chercher, et un envoi refuse sans raison est un envoi perdu.
        $manque = [];
        if (trim((string)$d['name']) === '') $manque[] = __('your name');
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $manque[] = __('a valid email');
        if (mb_strlen(trim((string)$d['message'])) < 2) $manque[] = __('a message');
        if ($manque) {
            keep_old($d);
            flash('error', __('Please fill in :fields.', ['fields' => implode(', ', $manque)]));
            redirect('/contact');
        }
        $d = array_map(fn($v) => mb_substr((string)$v, 0, 5000), $d);
        DB::insert('contact_messages', $d);

        // Le sujet choisi dit ce que la personne attend. On la porte donc sur la
        // bonne liste de l'administration, et pas seulement dans la boite aux
        // messages, ou sa demande dormait au milieu des questions generales.
        $vers = '';
        if ($d['topic'] === 'Speaking events') {
            // Une place a l'evenement, pas un renseignement.
            if ($regId = Booking::joinNextEvent((string)$d['name'], (string)$d['email'])) {
                Mailer::eventRegistered($regId, null);
                $vers = 'event';
            }
        } elseif (in_array($d['topic'], ['Lesson request', 'Booking a lesson'], true)) {
            // Une demande de cours : elle rejoint les demandes a planifier.
            $reqId = Booking::requestOpen([
                'program_id' => null, 'name' => (string)$d['name'], 'email' => (string)$d['email'],
                'phone' => null, 'format' => 'online', 'preferred' => null,
                'message' => (string)$d['message'], 'transport' => 0, 'school' => null, 'coupon' => null,
            ]);
            if ($reqId) { Mailer::lessonRequested($reqId); $vers = 'lesson'; }
        }

        // Un seul accuse de reception : celui du flux emprunte. L'accuse general
        // ne part que si rien de plus precis n'a ete envoye, sans quoi la
        // personne recevrait deux fois le meme message.
        if ($vers === '') Mailer::contactMessage($d);

        clear_old();
        flash('success', match ($vers) {
            'event'  => __('Thank you! Your place is requested — we will confirm it by email.'),
            'lesson' => __('Thank you! We have your lesson request and will reply with the times we can offer.'),
            default  => __('Thank you! We will get back to you as soon as possible.'),
        });
        redirect('/contact');
    }

    /** Page « Teklif » : demande de devis pour un particulier, un groupe, une école ou une entreprise. */
    public function quote(): void
    {
        View::render('pages/quote', [
            'title' => 'Ask for a quote',
            'description' => 'Tell us who the lessons are for and we send you a costed proposal by email, usually within one working day.',
            'programs' => self::programsAll(),
        ]);
    }

    public function quoteSend(): void
    {
        // Pot de miel anti-spam : un robot remplit tous les champs, un humain non
        if (input('website')) redirect('/teklif');

        $audiences = ['individual', 'group', 'company', 'school'];
        $formats = ['online', 'in_person', 'either'];
        $d = [
            'name' => trim((string)input('name')),
            'email' => mb_strtolower(trim((string)input('email'))),
            'phone' => trim((string)input('phone')),
            'org' => trim((string)input('org')),
            'audience' => in_array(input('audience'), $audiences, true) ? (string)input('audience') : 'individual',
            'program_id' => (int)input('program_id') ?: null,
            'people' => max(1, min(200, (int)input('people') ?: 1)),
            'format' => in_array(input('format'), $formats, true) ? (string)input('format') : 'either',
            'frequency' => trim((string)input('frequency')),
            'starts' => trim((string)input('starts')),
            'message' => trim((string)input('message')),
            'coupon_code' => null,
        ];
        if ($d['name'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            keep_old($d);
            flash('error', __('Please fill in your name and a valid email.'));
            redirect('/teklif');
        }
        // Le code n'est pas consommé ici : il ne vaut qu'une fois le devis accepté
        $typed = strtoupper(trim((string)input('coupon')));
        if ($typed !== '' && Booking::coupon($typed)) $d['coupon_code'] = $typed;

        // Le programme doit exister et être actif, sinon on n'enregistre rien
        if ($d['program_id'] && !DB::val('SELECT id FROM programs WHERE id = ? AND is_active = 1', [$d['program_id']])) {
            $d['program_id'] = null;
        }
        foreach (['name' => 120, 'email' => 190, 'phone' => 40, 'org' => 160, 'frequency' => 60, 'starts' => 60] as $k => $max) {
            $d[$k] = mb_substr((string)$d[$k], 0, $max);
        }
        $d['message'] = mb_substr($d['message'], 0, 5000);

        $id = DB::insert('quote_requests', $d);
        Mailer::quoteRequested($id);
        clear_old();
        flash('success', __('Thank you! We have your request and will send you a costed proposal by email.'));
        redirect('/teklif');
    }

    public function library(): void
    {
        $u = Auth::user();
        $level = input('level');
        $where = 'is_published = 1';
        $params = [];
        if ($level && in_array($level, CEFR, true)) { $where .= ' AND level = ?'; $params[] = $level; }
        $books = DB::all("SELECT * FROM books WHERE $where ORDER BY FIELD(level,'A1','A2','B1','B2','C1','C2'), title", $params);
        View::render('library/index', [
            'title' => 'Library',
            'description' => __('Practice material by CEFR level to go with your XY Academy lessons: key phrases, dialogues and speaking prompts from A1 to C2.'),
            'books' => $books,
            'filter' => $level,
            'maxLevel' => self::maxLibraryLevel($u),
            'counts' => array_column(DB::all('SELECT level, COUNT(*) c FROM books WHERE is_published = 1 GROUP BY level'), 'c', 'level'),
        ]);
    }

    /** Niveau maximum accessible : propre niveau (ou celui des enfants/salariés), tout pour staff */
    public static function maxLibraryLevel(?array $u): ?string
    {
        if (!$u) return null;
        if (in_array($u['role'], ['admin', 'teacher'], true)) return 'C2';
        $levels = [$u['cefr_level']];
        if ($u['role'] === 'parent') $levels = array_merge($levels, array_column(DB::all('SELECT cefr_level FROM users WHERE parent_id = ?', [$u['id']]), 'cefr_level'));
        if ($u['role'] === 'corporate' && $u['company_id']) $levels = array_merge($levels, array_column(DB::all('SELECT cefr_level FROM users WHERE company_id = ?', [$u['company_id']]), 'cefr_level'));
        usort($levels, fn($a, $b) => cefr_index($b) <=> cefr_index($a));
        return $levels[0] ?? 'A1';
    }

    public function download(string $id): void
    {
        $u = Auth::require();
        $b = DB::one('SELECT * FROM books WHERE id = ? AND is_published = 1', [(int)$id]);
        if (!$b) abort(404, __('Book not found.'));
        $max = self::maxLibraryLevel($u);
        if (cefr_index($b['level']) > cefr_index($max)) {
            flash('error', __('This book unlocks at level :level. Keep speaking — you’ll get there!', ['level' => $b['level']]));
            redirect('/library');
        }
        $path = realpath(STORAGE . '/books/' . basename($b['file_path']));
        if (!$path || !str_starts_with($path, realpath(STORAGE . '/books'))) abort(404, __('File missing.'));
        DB::q('UPDATE books SET downloads = downloads + 1 WHERE id = ?', [$b['id']]);
        DB::insert('book_downloads', ['book_id' => $b['id'], 'user_id' => $u['id']]);
        $name = preg_replace('/[^A-Za-z0-9\-]+/', '-', $b['level'] . '-' . $b['title']) . '.' . pathinfo($path, PATHINFO_EXTENSION);
        header('Content-Type: ' . ((new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . trim($name, '-') . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function legal(): void
    {
        View::render('pages/legal', ['title' => 'Terms, privacy & KVKK', 'description' => 'Terms of use, privacy policy, KVKK notice, cookies, cancellation and distance sales information.']);
    }

    /** Plan du site (référencement) */
    public function sitemap(): void
    {
        $urls = [['/', '1.0', 'weekly'], ['/about', '0.8', 'monthly'], ['/programs', '0.9', 'weekly'],
                 ['/teachers', '0.7', 'monthly'], ['/organisations', '0.8', 'monthly'],
                 ['/how-it-works', '0.7', 'monthly'], ['/book', '0.9', 'daily'], ['/events', '0.7', 'weekly'],
                 ['/library', '0.5', 'monthly'], ['/contact', '0.6', 'monthly'],
                 ['/level-test', '0.7', 'monthly'], ['/teklif', '0.8', 'monthly'], ['/legal', '0.3', 'yearly']];
        foreach (self::programsAll() as $p) $urls[] = ['/programs/' . $p['slug'], '0.8', 'monthly'];
        $lastmod = date('Y-m-d');
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as [$path, $prio, $freq]) {
            echo "  <url>\n    <loc>" . e(full_url(ltrim($path, '/'))) . "</loc>\n";
            foreach (array_keys(LANGS) as $code) {
                echo '    <xhtml:link rel="alternate" hreflang="' . $code . '" href="' . e(full_url(ltrim($path, '/')) . '?lang=' . $code) . "\"/>\n";
            }
            echo "    <lastmod>$lastmod</lastmod>\n    <changefreq>$freq</changefreq>\n    <priority>$prio</priority>\n  </url>\n";
        }
        echo "</urlset>\n";
        exit;
    }

    public function robots(): void
    {
        $private = ['/dashboard', '/admin', '/api/', '/login', '/register', '/forgot', '/reset', '/lesson/'];
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        foreach ($private as $d) echo "Disallow: $d\n";
        echo "Allow: /\n\n";
        // Robots des moteurs de recherche génératifs : accès explicite au contenu public
        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-User', 'PerplexityBot',
                  'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bingbot', 'Amazonbot'] as $bot) {
            echo "User-agent: $bot\nAllow: /\n";
            foreach ($private as $d) echo "Disallow: $d\n";
            echo "\n";
        }
        echo "Sitemap: " . full_url('sitemap.xml') . "\n";
        exit;
    }

    /** Résumé lisible par les moteurs génératifs (convention llms.txt) */
    public function llms(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $out = "# XY Academy\n\n";
        $out .= "> " . __('Founder-led English education with Hatice Söz Xynidis in Istanbul: speaking-led lessons, online or face-to-face, for adults, professionals, teenagers and children.') . "\n\n";
        $out .= "XY Academy is an English language academy founded and led by Hatice Söz Xynidis in Istanbul, Türkiye.\n";
        $out .= "Lessons are speaking-led and take place online or at a venue agreed with the learner. XY Academy does not run a permanent café.\n";
        $out .= "Bookings are requests: every lesson is confirmed by email with the date, Istanbul time, duration, format, place or link, price and cancellation terms. There is no online payment.\n\n";
        $out .= "## " . __('Programmes') . "\n";
        foreach (self::programsAll() as $p) {
            $price = money_range($p['price'], $p['price_to'] ?? null);
            $dur = lesson_duration('online', $p['duration_min'], $p['duration_to'] ?? null);
            $out .= "- [" . $p['name'] . "](" . full_url('programs/' . $p['slug']) . "): " . trim((string)$p['tagline'])
                 . " — " . $price . ", " . __(':n min', ['n' => $dur]) . " online.\n";
        }
        $out .= "\n## " . __('Pages') . "\n";
        foreach ([['/', 'Home'], ['/about', 'About and founder CV'], ['/programs', 'Programmes and prices'],
                  ['/teachers', 'Trainers'], ['/organisations', 'Companies, private schools and nurseries'],
                  ['/how-it-works', 'How booking works'], ['/book', 'Request a lesson'],
                  ['/level-test', 'Free English level test'], ['/events', 'Speaking events'],
                  ['/contact', 'Contact'], ['/legal', 'Terms, privacy and KVKK']] as [$u, $label]) {
            $out .= "- [" . $label . "](" . full_url(ltrim($u, '/')) . ")\n";
        }
        $out .= "\n## " . __('Contact') . "\n";
        if (setting('contact_email')) $out .= "- Email: " . setting('contact_email') . "\n";
        if (setting('phone')) $out .= "- Phone: " . setting('phone') . "\n";
        $out .= "- Area served: Istanbul, Türkiye\n- Languages: Turkish, English\n";
        echo $out;
        exit;
    }
}
