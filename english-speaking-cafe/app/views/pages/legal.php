<?php
$heading = t('Terms, privacy &') . ' <span class="serif-italic">KVKK</span>';
$eyebrow = __('Legal');
require APP . '/views/partials/page-hero.php';
$hours = (int)setting('cancellation_hours', 24);
$email = setting('contact_email', '');
$company = setting('legal_company', '');
?>
<section><div class="padding-global"><div class="container-small"><div class="padding-section-medium text-size-medium legal_page">

  <?php if ($company): ?>
  <h2 class="heading-style-h4"><?= t('Service provider') ?></h2>
  <p><?= nl2br(e($company)) ?><?php if (setting('legal_tax')): ?><br><?= e(setting('legal_tax')) ?><?php endif; ?></p>
  <?php endif; ?>

  <h2 class="heading-style-h4"><?= t('Booking and confirmation') ?></h2>
  <p><?= t('A booking made on this website is a request, not a confirmed lesson. Your request stays “pending confirmation” until XY Academy confirms it by email. The confirmation email states the date, the time in Istanbul, the duration, the format (online or face-to-face), the place or connection link, the price and the cancellation conditions.') ?></p>

  <h2 class="heading-style-h4"><?= t('Prices and payment') ?></h2>
  <p><?= t('Prices are shown in Turkish lira (₺) and are per lesson; group prices are per learner. There is no online payment on this website and no card details are collected here. Payment is arranged directly with XY Academy after your lesson is confirmed.') ?></p>

  <h2 class="heading-style-h4"><?= t('Cancellation and refunds') ?></h2>
  <p><?= __('You may cancel or move a confirmed lesson free of charge up to :hours hours before it starts, by email or by phone. For later cancellations, please contact us: we will do our best to move the lesson. If XY Academy cancels a lesson, you are offered another date or a full refund of any amount already paid.', ['hours' => $hours]) ?></p>
  <p><?= t('Group lessons and speaking events run only if enough learners are registered. If a session does not run, you are offered another date or a full refund.') ?></p>

  <h2 class="heading-style-h4"><?= t('Distance sales information') ?></h2>
  <p><?= t('Lessons are a service delivered at a date agreed between you and XY Academy. Because the service is scheduled for a specific date and time, the right of withdrawal does not apply to lessons that have already taken place. The cancellation conditions above apply instead.') ?></p>

  <h2 class="heading-style-h4"><?= t('Personal data (KVKK / GDPR)') ?></h2>
  <p><?= t('We collect only the information needed to organise your lessons: your name, email address, phone number, the lessons you book and, if your trainer writes them, notes on your progress. This information is used to confirm and run your lessons and to answer your messages.') ?></p>
  <p><?= t('Your data is not sold and is not shared with third parties for marketing. It is kept for as long as you are a learner and for the period required by law, then deleted.') ?></p>
  <p><?= t('Under Turkish law no. 6698 (KVKK) and, where it applies, the GDPR, you may ask what data we hold about you, ask for it to be corrected or deleted, and object to its use.') ?><?php if ($email): ?> <?= t('To do so, write to') ?> <a class="text-link" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>.<?php endif; ?></p>

  <h2 class="heading-style-h4"><?= t('Cookies') ?></h2>
  <p><?= t('This website uses only the cookies it needs to work: your session when you sign in, your language choice and your light or dark theme preference. There is no advertising or third-party tracking cookie. You can delete these cookies at any time in your browser settings.') ?></p>

  <h2 class="heading-style-h4"><?= t('Content and intellectual property') ?></h2>
  <p><?= t('The texts, images, logo and teaching materials on this website belong to XY Academy and may not be reused without permission.') ?></p>

  <h2 class="heading-style-h4"><?= t('Contact') ?></h2>
  <p><?= t('For any question about these terms, about your data or about a booking, write to us from the') ?> <a class="text-link" href="<?= url('contact') ?>"><?= t('contact page') ?></a>.</p>
  <p class="text-size-small text-color-muted"><?= t('Last updated:') ?> <?= e(fmt_date(date('Y-m-d'), 'j F Y')) ?></p>
</div></div></div></section>
