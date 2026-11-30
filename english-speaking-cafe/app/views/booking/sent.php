<?php /** Accusé de réception d'une demande de cours */ ?>
<section class="section_page-hero">
  <div class="page-hero_deco" aria-hidden="true"></div>
  <div class="padding-global"><div class="container-medium"><div class="padding-section-medium">
    <div class="card test_result" data-reveal>
      <span class="modal_icon" style="width:4rem;height:4rem;font-size:1.6rem;background:var(--sage-soft);color:var(--color-accent)"><?= icon('check') ?></span>
      <h1 class="heading-style-h2 margin-top margin-small"><?= t('Request sent.') ?></h1>
      <p class="text-size-large text-color-muted"><?= $r['type'] === 'waitlist'
        ? t('This time is fully booked, so you are on the waiting list. We will write to you as soon as a place opens.')
        : t('Your request is pending confirmation. We will reply by email, usually within one working day.') ?></p>
      <p class="text-size-small"><?= t('A receipt has been sent to :email.', ['email' => $r['email']]) ?></p>

      <?php if ($b): ?>
      <div class="card is-flat text-align-left margin-top margin-medium">
        <dl class="info_list" style="margin:0">
          <div><dt><?= t('Programme') ?></dt><dd><?= e(tf($b, 'program_name')) ?></dd></div>
          <div><dt><?= t('Date') ?></dt><dd><?= e(fmt_date($b['starts_at'], 'l j F Y')) ?></dd></div>
          <div><dt><?= t('Time (Istanbul)') ?></dt><dd><?= e(fmt_time($b['starts_at'])) ?><?= $b['ends_at'] ? ' – ' . e(fmt_time($b['ends_at'])) : '' ?></dd></div>
          <div><dt><?= t('Format') ?></dt><dd><?= $b['mode'] === 'online' ? t('Online') : t('Face-to-face') ?></dd></div>
          <div><dt><?= t('Price') ?></dt><dd><?= money_range($b['price'], $b['price_to'] ?? null) ?></dd></div>
        </dl>
      </div>
      <?php endif; ?>

      <p class="text-size-small text-color-muted margin-top margin-medium"><?= t('Nothing is charged now. Payment is arranged directly with us once your lesson is confirmed.') ?></p>
      <div class="button-group is-center margin-top margin-medium">
        <a class="button" href="<?= url('/') ?>"><?= t('Back to home') ?></a>
        <a class="button is-secondary" href="<?= url('programs') ?>"><?= t('Explore Programmes') ?></a>
      </div>
    </div>
  </div></div></div>
</section>
