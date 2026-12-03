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
            'bodyClass' => 'is-home',
        ]);
    }

    public function programs(): void
    {
        View::render('pages/programs', [
            'title' => 'Programmes',
            'description' => 'Seven English programmes: small group conversation, one-to-one coaching, conversation tables, business English, pronunciation, kids and teens.',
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
            'title' => __('Teachers'),
            'teachers' => self::teachersAll(),
        ]);
    }

    public function organisations(): void
    {
        View::render('pages/organisations', ['title' => __('Companies & Schools')]);
    }

    public function howItWorks(): void
    {
        View::render('pages/how-it-works', [
            'title' => 'How it works',
            'description' => 'How to book an English lesson with XY Academy: choose a programme, pick online or face-to-face, send your request and receive a written confirmation.',
            'programs' => self::programsAll(),
        ]);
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
        if (!$d['name'] || !filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen((string)$d['message']) < 5) {
            keep_old($d);
            flash('error', __('Please fill in your name, a valid email and a message.'));
            redirect('/contact');
        }
        DB::insert('contact_messages', array_map(fn($v) => mb_substr((string)$v, 0, 5000), $d));
        Mailer::send((string)setting('contact_email', config('mail.from')), 'New contact message — ' . $d['topic'], '<p><b>' . e($d['name']) . '</b> (' . e($d['email']) . ')</p><p>' . nl2br(e($d['message'])) . '</p>');
        clear_old();
        flash('success', __('Thank you! We will get back to you as soon as possible.'));
        redirect('/contact');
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
                 ['/how-it-works', '0.7', 'monthly'], ['/book', '0.9', 'daily'], ['/events', '0.7', 'weekly'],
                 ['/contact', '0.6', 'monthly'], ['/level-test', '0.6', 'monthly'], ['/legal', '0.3', 'yearly']];
        foreach (self::programsAll() as $p) $urls[] = ['/programs/' . $p['slug'], '0.8', 'monthly'];
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as [$path, $prio, $freq]) {
            echo "  <url>\n    <loc>" . e(full_url(ltrim($path, '/'))) . "</loc>\n";
            foreach (array_keys(LANGS) as $code) {
                echo '    <xhtml:link rel="alternate" hreflang="' . $code . '" href="' . e(full_url(ltrim($path, '/')) . '?lang=' . $code) . "\"/>\n";
            }
            echo "    <changefreq>$freq</changefreq>\n    <priority>$prio</priority>\n  </url>\n";
        }
        echo "</urlset>\n";
        exit;
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        foreach (['/dashboard', '/admin', '/api/', '/login', '/register', '/forgot', '/reset', '/checkout', '/payment'] as $d) echo "Disallow: $d\n";
        echo "\nSitemap: " . full_url('sitemap.xml') . "\n";
        exit;
    }
}
