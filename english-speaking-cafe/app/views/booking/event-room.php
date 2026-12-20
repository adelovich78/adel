<?php
/**
 * Salle de l'événement : écran d'attente, flux encastré, pages projetées,
 * discussion, nombre de présents et demande de parole.
 */
$titre   = tf($r, 'title');
$avis    = tf($r, 'room_notice');
$debut   = strtotime((string)$r['starts_at']);
$base    = url('events/' . (int)$r['event_id'] . '/room/' . $token);
$salle   = $embed && $embed['kind'] === 'meeting';
$pages   = $slides ?? [];
$montree = max(0, min((int)($slide ?? 0), count($pages)));
// Les pages passent devant dès qu'il y en a une d'ouverte ; la vidéo
// recule en vignette, sans jamais être rechargée — sinon le direct repart.
$vue     = $montree > 0 ? 'slide' : 'video';
?>
<main class="room" data-room
      data-poll="<?= e($base . '/poll') ?>"
      data-say="<?= e($base . '/say') ?>"
      data-hand="<?= e($base . '/hand') ?>"
      data-slide="<?= e($base . '/slide') ?>"
      data-starts="<?= (int)$debut ?>"
      data-phase="<?= e($phase) ?>"
      data-csrf="<?= e(\App\Core\Csrf::token()) ?>">

  <section class="room_stage">
    <div class="room_stage-head">
      <div>
        <div class="eyebrow"><?= $phase === 'live' ? t('Live now') : ($phase === 'over' ? t('This event is over') : t('Starting soon')) ?></div>
        <h1 class="room_title"><?= e($titre) ?></h1>
        <p class="room_meta"><?= e(fmt_date($r['starts_at'], 'l j F')) ?> · <?= e(fmt_time($r['starts_at'])) ?><?= $r['location'] ? ' · ' . e((string)$r['location']) : '' ?></p>
      </div>
      <div class="room_count" title="<?= t('People in the room') ?>">
        <?= icon('users') ?> <span data-room-present><?= (int)$presents ?></span>
      </div>
    </div>

    <div class="room_screen" data-room-screen data-view="<?= e($vue) ?>" data-current="<?= (int)$montree ?>">
      <?php if ($phase === 'over'): ?>
        <div class="room_wait">
          <h2 class="heading-style-h3"><?= t('This event is over') ?></h2>
          <p class="text-color-muted"><?= t('Thank you for coming. The next dates are on the events page.') ?></p>
          <a class="button is-secondary margin-top margin-small" href="<?= url('events') ?>"><?= t('All events') ?></a>
        </div>

      <?php elseif ($phase === 'early' || (!$embed && !$pages)): ?>
        <?php /* Rien à montrer encore : l'attente est une page en soi, avec le
                 compte à rebours, pour que personne ne croie à une panne. */ ?>
        <div class="room_wait" data-room-wait>
          <div class="room_clock" aria-hidden="true"><?= icon('calendar') ?></div>
          <h2 class="heading-style-h3"><?= t('We are starting soon') ?></h2>
          <p class="room_countdown" data-room-countdown>—</p>
          <p class="text-color-muted"><?= $avis ?: t('Keep this page open: the broadcast appears here by itself.') ?></p>
        </div>

      <?php else: ?>
        <?php if ($embed): ?>
        <?php /* Une seule iframe pour toute la séance : elle change de taille,
                 jamais d'adresse, sans quoi le direct repartirait du début. */ ?>
        <div class="room_frame" data-room-frame>
          <iframe src="<?= e($embed['src']) ?>"
                  title="<?= e($titre) ?>"
                  allow="autoplay; fullscreen; picture-in-picture<?= $salle ? '; camera; microphone; display-capture' : '' ?>"
                  allowfullscreen
                  referrerpolicy="origin"></iframe>
        </div>
        <?php endif; ?>

        <?php if ($pages): ?>
        <?php /* Toutes les pages sont posées d'avance : on n'en montre qu'une,
                 et le passage de l'une à l'autre est alors immédiat. */ ?>
        <div class="room_slides" data-room-slides>
          <?php foreach ($pages as $i => $p): ?>
            <img class="room_slide" data-n="<?= $i + 1 ?>"
                 src="<?= e(media_url((string)$p['image'])) ?>"
                 alt="<?= e(((string)($p['caption'] ?? '')) ?: t('Slide :n', ['n' => $i + 1])) ?>"
                 <?= ($i + 1) === $montree ? '' : 'hidden' ?>>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($embed && $pages): ?>
          <button type="button" class="room_swap" data-room-swap
                  aria-label="<?= t('Swap the slide and the video') ?>" title="<?= t('Swap the slide and the video') ?>">
            <?= icon('swap') ?>
          </button>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <?php if ($phase !== 'over' && $pages && !empty($staff)): ?>
    <?php /* Commandes de l'académie : la page changée ici change chez tout le
             monde au relevé suivant, sans que personne ne recharge quoi que ce soit. */ ?>
    <div class="room_deck" data-room-deck>
      <button type="button" class="button is-tiny is-secondary" data-room-prev aria-label="<?= t('Previous slide') ?>">←</button>
      <span class="room_deck-count"><b data-room-deck-n><?= (int)$montree ?></b> / <?= count($pages) ?></span>
      <button type="button" class="button is-tiny is-secondary" data-room-next aria-label="<?= t('Next slide') ?>">→</button>
      <button type="button" class="button is-tiny is-ghost" data-room-hide><?= t('Video only') ?></button>
      <span class="room_deck-help"><?= t('Arrow keys work too.') ?></span>
    </div>
    <?php endif; ?>

    <?php if ($phase !== 'over'): ?>
    <div class="room_actions">
      <button type="button" class="button is-secondary is-small" data-room-hand aria-pressed="false"
              data-up="<?= t('Request to speak') ?>" data-down="<?= t('Lower my hand') ?>">
        <span data-room-hand-label><?= t('Request to speak') ?></span>
      </button>
      <?php if ($embed && $phase === 'live'): ?>
        <a class="button is-small is-ghost" href="<?= e((string)$r['meeting_link']) ?>" target="_blank" rel="noopener"><?= t('Open in a new tab') ?></a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </section>

  <aside class="room_side">
    <?php if (!empty($staff)): ?>
    <?php /* L'academie seule voit qui demande la parole : la liste disparait
             d'elle-meme des que la main se baisse ou que la personne part. */ ?>
    <div class="room_hands" data-room-hands<?= $hands ? '' : ' hidden' ?>>
      <div class="room_hands-head"><?= icon('hand') ?> <b><?= t('Want to speak') ?></b> <span data-room-hands-count><?= count($hands) ?></span></div>
      <div class="room_hands-list" data-room-hands-list>
        <?php foreach ($hands as $h): ?><span class="room_hand"><?= e((string)$h['name']) ?></span><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    <div class="room_side-head"><?= icon('message') ?> <b><?= t('Chat') ?></b><?= !empty($staff) ? ' <span class="room_staff-tag">' . t('You host') . '</span>' : '' ?></div>

    <div class="room_chat" data-room-chat>
      <?php foreach ($messages as $m): ?>
        <div class="room_msg<?= $m['is_staff'] ? ' is-staff' : '' ?>" data-id="<?= (int)$m['id'] ?>">
          <b><?= e((string)$m['name']) ?></b>
          <span><?= e((string)$m['body']) ?></span>
        </div>
      <?php endforeach; ?>
      <?php if (!$messages): ?><p class="room_empty" data-room-empty><?= t('No messages yet. Say hello!') ?></p><?php endif; ?>
    </div>

    <?php if ($phase !== 'over'): ?>
    <form class="room_form" data-room-form autocomplete="off">
      <input class="form_input" type="text" name="body" maxlength="500" required
             placeholder="<?= t('Type your message…') ?>" aria-label="<?= t('Your message') ?>">
      <button class="button is-small" type="submit" aria-label="<?= t('Send') ?>"><?= icon('arrow', 'button_arrow') ?></button>
    </form>
    <p class="room_youare"><?= t('You are :name', ['name' => e($nom)]) ?></p>
    <?php endif; ?>
  </aside>
</main>
