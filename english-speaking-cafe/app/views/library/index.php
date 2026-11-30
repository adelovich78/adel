<?php
use App\Core\Auth;
$me = Auth::user();
$heading = t('Learning') . ' <span class="serif-italic">' . t('library.') . '</span>';
$eyebrow = __('Library');
$aside = t('Practice material to go with your lessons.');
require APP . '/views/partials/page-hero.php';
$grouped = [];
foreach ($books as $b) $grouped[$b['level']][] = $b;
$maxIdx = $maxLevel ? cefr_index($maxLevel) : -1;
?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
  <?php if (!$books && !$filter): ?>
    <div class="empty_state" style="padding:4rem 1.5rem">
      <h2 class="heading-style-h3" style="margin:0 0 .75rem"><?= t('Coming soon') ?></h2>
      <p class="max-width-medium align-center"><?= t('We are preparing practice material to go with the lessons. It will appear here, organised by level, as soon as it is ready.') ?></p>
      <div class="button-group is-center margin-top margin-medium">
        <a class="button" href="<?= url('book') ?>"><?= t('Book a Lesson') ?></a>
        <a class="button is-secondary" href="<?= url('level-test') ?>"><?= t('Take the level test') ?></a>
      </div>
    </div>
  <?php else: ?>
    <div class="library_banner" data-reveal>
      <div class="cefr_ladder" aria-hidden="true"><?php foreach (CEFR as $k => $l): ?><span class="<?= $k <= $maxIdx ? 'is-on' : '' ?>" style="height:<?= 1.4 + $k * .55 ?>rem"><?= $l ?></span><?php endforeach; ?></div>
      <div><?php if ($me): ?><b><?= t('Your shelves: A1 → :level', ['level' => $maxLevel]) ?></b><br><span class="text-size-small text-color-muted"><?= t('Books above your level are visible but locked.') ?></span>
      <?php else: ?><b><?= t('Sign in to download') ?></b><br><span class="text-size-small text-color-muted"><?= t('Every learner gets free access to the books for their level and below.') ?></span><?php endif; ?></div>
      <?php if (!$me): ?><a class="button is-small" href="<?= url('login') ?>"><?= t('Sign in') ?></a><?php endif; ?>
    </div>
    <div class="library_filters" role="tablist">
      <a class="library_filter<?= !$filter ? ' is-active' : '' ?>" href="<?= url('library') ?>"><?= t('All levels') ?></a>
      <?php foreach (CEFR as $l): ?><a class="library_filter<?= $filter === $l ? ' is-active' : '' ?>" href="<?= url('library?level=' . $l) ?>"><?= $l ?><small><?= (int)($counts[$l] ?? 0) ?></small></a><?php endforeach; ?>
    </div>
    <?php if (!$books): ?><div class="empty_state"><?= t('No books on this shelf yet.') ?></div><?php endif; ?>
    <?php foreach ($grouped as $level => $list): $locked = cefr_index($level) > $maxIdx; ?>
    <div class="library_level">
      <div class="library_level-head"><span class="level-pill"><?= e($level) ?></span><h2 class="heading-style-h4"><?= e(cefr_label($level)) ?></h2></div>
      <div class="library_grid" data-books>
        <?php foreach ($list as $b): ?>
        <article class="book_component<?= ($me && $locked) ? ' is-locked' : '' ?>">
          <div class="book_cover" style="background:<?= e($b['cover_color']) ?>">
            <span class="book_level"><?= e($b['level']) ?></span>
            <span class="book_title"><?= e($b['title']) ?></span>
            <span class="book_brand">XY Academy · <?= e(__($b['category'])) ?></span>
            <?php if ($me && $locked): ?><span class="book_lock"><span><?= icon('lock') ?> <?= t('Level :level', ['level' => $b['level']]) ?></span></span><?php endif; ?>
          </div>
          <div class="book_info">
            <p class="text-size-small text-color-muted" style="margin:0"><?= e(__($b['category'])) ?></p>
            <div class="book_actions">
              <?php if (!$me): ?><a class="button is-tiny is-secondary" href="<?= url('login') ?>"><?= icon('lock') ?> <?= t('Sign in') ?></a>
              <?php elseif ($locked): ?><span class="text-size-tiny text-color-muted"><?= t('Keep speaking to unlock') ?></span>
              <?php else: ?><a class="button is-tiny" href="<?= url('library/download/' . (int)$b['id']) ?>" download><?= icon('download') ?> <?= t('Download') ?></a><?php endif; ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
  </div></div></div>
</section>
