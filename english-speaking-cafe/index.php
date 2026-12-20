<?php
/**
 * XY Academy — English Speaking Café
 * Contrôleur frontal unique (toutes les URL passent ici via .htaccess)
 */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use App\Core\Router;
use App\Controllers\{SiteController as Site, AuthController as AuthC, BookingController as Book, DashboardController as Dash, AdminController as Admin, ApiController as Api, PlacementController as Test, RoomController as RoomC};

$r = new Router();

// --- Pages publiques
$r->get('/', [Site::class, 'home']);
$r->get('/programs', [Site::class, 'programs']);
$r->get('/programs/{slug}', [Site::class, 'program']);
$r->get('/how-it-works', [Site::class, 'howItWorks']);
$r->get('/organisations', [Site::class, 'organisations']);
$r->get('/events', [Site::class, 'events']);
$r->get('/about', [Site::class, 'about']);
// Anciennes adresses conservées pour le référencement
$r->get('/one-to-one', fn() => redirect('/programs/one-to-one'));
$r->get('/business', fn() => redirect('/programs/business-english'));
$r->get('/teachers', [Site::class, 'teachers']);
$r->get('/memberships', fn() => redirect('/programs'));
$r->get('/programs/pronunciation-lab', fn() => redirect('/programs/pronunciation-workshop'));
$r->get('/programs/teens-english', fn() => redirect('/programs/teen-english'));
$r->get('/teklif', [Site::class, 'quote']);
$r->post('/teklif', [Site::class, 'quoteSend']);
$r->get('/quote', fn() => redirect('/teklif'));
$r->get('/contact', [Site::class, 'contact']);
$r->post('/contact', [Site::class, 'contactSend']);
$r->get('/library', [Site::class, 'library']);
$r->post('/admin/requests/{id}/status', [Admin::class, 'requestStatus']);
$r->get('/library/download/{id}', [Site::class, 'download']);
$r->get('/legal', [Site::class, 'legal']);
$r->get('/privacy', [Site::class, 'legal']);
$r->get('/kvkk', [Site::class, 'legal']);
$r->get('/sitemap.xml', [Site::class, 'sitemap']);
$r->get('/robots.txt', [Site::class, 'robots']);
$r->get('/llms.txt', [Site::class, 'llms']);
$r->get('/level-test', [Test::class, 'show']);
$r->post('/level-test', [Test::class, 'submit']);
$r->get('/level-test/result', [Test::class, 'result']);
$r->post('/level-test/save', [Test::class, 'save']);

// --- Authentification
$r->get('/login', [AuthC::class, 'loginForm']);
$r->post('/login', [AuthC::class, 'login']);
$r->get('/register', [AuthC::class, 'registerForm']);
$r->post('/register', [AuthC::class, 'register']);
$r->post('/logout', [AuthC::class, 'logout']);
$r->get('/forgot', [AuthC::class, 'forgotForm']);
$r->post('/forgot', [AuthC::class, 'forgot']);
$r->get('/reset/{token}', [AuthC::class, 'resetForm']);
$r->post('/reset/{token}', [AuthC::class, 'reset']);

// --- Réservation & paiement
$r->get('/book', [Book::class, 'wizard']);
$r->post('/book', [Book::class, 'store']);
$r->get('/book/sent', [Book::class, 'sent']);
$r->get('/lesson/{token}', [Book::class, 'lesson']);
$r->post('/lesson/{token}/extend', [Book::class, 'extend']);
$r->post('/bookings/{id}/cancel', [Book::class, 'cancel']);
$r->post('/events/{id}/register', [Book::class, 'registerEvent']);
// Lien d'annulation des e-mails : la page affiche, le bouton libere la place
$r->get('/events/cancel/{token}', [Book::class, 'cancelEvent']);
$r->post('/events/cancel/{token}', [Book::class, 'cancelEventConfirm']);
// Salle de l'evenement : la page, puis les trois adresses qu'elle interroge
$r->get('/events/{id}/room/{token}', [RoomC::class, 'show']);
$r->get('/events/{id}/room/{token}/poll', [RoomC::class, 'poll']);
$r->post('/events/{id}/room/{token}/say', [RoomC::class, 'say']);
$r->post('/events/{id}/room/{token}/hand', [RoomC::class, 'hand']);
$r->post('/events/{id}/room/{token}/slide', [RoomC::class, 'slide']);

// --- Tableaux de bord
$r->get('/dashboard', [Dash::class, 'index']);
$r->post('/dashboard/profile', [Dash::class, 'profile']);
$r->post('/dashboard/children', [Dash::class, 'addChild']);
$r->post('/dashboard/employees', [Dash::class, 'addEmployee']);
$r->post('/dashboard/attendance/{id}', [Dash::class, 'attendance']);
$r->post('/dashboard/progress', [Dash::class, 'saveProgress']);
$r->post('/dashboard/note/{id}', [Dash::class, 'note']);
$r->post('/dashboard/api-token', [Dash::class, 'apiToken']);

// --- Administration (CRUD générique)
$r->get('/admin', [Admin::class, 'index']);
$r->get('/admin/settings', [Admin::class, 'settings']);
$r->post('/admin/settings', [Admin::class, 'saveSettings']);
$r->post('/admin/payments/{id}/paid', [Admin::class, 'markPaid']);
$r->post('/admin/bookings/{id}/status', [Admin::class, 'bookingStatus']);
$r->post('/admin/sessions/generate', [Admin::class, 'generateSessions']);
// Avant les routes generiques, sinon /admin/{entity}/{id}/... les avalerait
$r->post('/admin/{entity}/{id}/send-link', [Admin::class, 'sendLink']);
$r->get('/admin/events/{id}/room', [Admin::class, 'enterRoom']);
$r->post('/admin/events/{id}/slides', [Admin::class, 'addSlides']);
$r->post('/admin/events/{id}/slides/{sid}/delete', [Admin::class, 'deleteSlide']);
$r->get('/admin/{entity}', [Admin::class, 'list']);
$r->get('/admin/{entity}/new', [Admin::class, 'form']);
$r->get('/admin/{entity}/{id}/edit', [Admin::class, 'form']);
$r->post('/admin/{entity}/save', [Admin::class, 'save']);
$r->post('/admin/{entity}/{id}/delete', [Admin::class, 'delete']);

// --- API v1 (app mobile, IA, e-learning)
$r->get('/api/v1', [Api::class, 'index']);
$r->get('/api/v1/programs', [Api::class, 'programs']);
$r->get('/api/v1/teachers', [Api::class, 'teachers']);
$r->get('/api/v1/sessions', [Api::class, 'sessions']);
$r->get('/api/v1/events', [Api::class, 'events']);

// --- Declencheur de secours des taches minutees, si le cron en ligne de
//     commande n'est pas disponible. L'adresse ne peut pas commencer par
//     /cron : ce dossier existe vraiment et Apache le servirait directement.
$r->get('/tasks/{key}', function (string $key) {
    $attendue = (string)setting('cron_key', '');
    if ($attendue === '' || !hash_equals($attendue, $key)) abort(404, 'Not found');
    \App\Core\Migrator::run();
    $bilan = \App\Core\Reminders::run();
    header('Content-Type: text/plain; charset=utf-8');
    echo "envoyes: {$bilan['sent']}\ndepasses: {$bilan['skipped']}\n", implode("\n", $bilan['lines']), "\n";
    exit;
});
$r->get('/api/v1/books', [Api::class, 'books']);
$r->post('/api/v1/auth/token', [Api::class, 'token']);
$r->get('/api/v1/me', [Api::class, 'me']);
$r->get('/api/v1/me/bookings', [Api::class, 'myBookings']);
$r->get('/api/v1/me/progress', [Api::class, 'myProgress']);
$r->post('/api/v1/bookings', [Api::class, 'book']);
$r->post('/api/v1/ai/pronunciation', [Api::class, 'aiPronunciation']);
$r->post('/api/v1/ai/speaking', [Api::class, 'aiSpeaking']);

try {
    \App\Core\Migrator::run(); // mises à jour de base automatiques (une seule fois)
    $r->dispatch();
} catch (\PDOException $e) {
    log_line('db.log', $e->getMessage());
    abort(500, config('app.debug') ? $e->getMessage() : 'Database unavailable. Please try again in a moment.');
}
