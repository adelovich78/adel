<?php
$heading = t('Speaking') . ' <span class="serif-italic">' . t('events.') . '</span>';
$eyebrow = __('Speaking Events');
$aside = t('Occasional speaking meetups, conversation tables, quiz and film evenings. An event appears here only once its date, venue, host and number of places are confirmed.');
require APP . '/views/partials/page-hero.php';
?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <?php if ($events): ?>
      <div class="events_list"><?php $withDesc = true; foreach ($events as $ev) include APP . '/views/partials/event-row.php'; ?></div>
      <p class="text-size-small text-color-muted margin-top margin-medium"><?= t('Requesting a place does not confirm it: we reply by email with the details and the number of places left.') ?></p>
    <?php else: ?>
      <div class="empty_state" style="padding:4rem 1.5rem">
        <h2 class="heading-style-h3" style="margin:0 0 .75rem"><?= t('No event is scheduled at the moment.') ?></h2>
        <p class="max-width-medium align-center"><?= t('Speaking events are occasional. The next date, venue and number of places will be published here as soon as they are confirmed.') ?></p>
        <div class="button-group is-center margin-top margin-medium">
          <a class="button" href="<?= url('contact?topic=Speaking events') ?>"><?= t('Keep me informed') ?></a>
          <a class="button is-secondary" href="<?= url('programs') ?>"><?= t('Explore Programmes') ?></a>
        </div>
      </div>
    <?php endif; ?>
  </div></div></div>
</section>
<?php require APP . '/views/partials/cta.php'; ?>
