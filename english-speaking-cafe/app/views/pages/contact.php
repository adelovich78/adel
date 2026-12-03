<?php
$heading = t('Get in') . ' <span class="serif-italic">' . t('touch.') . '</span>';
$eyebrow = __('Contact');
$aside = t('A question about a programme, a group for your company, or the next speaking event? Write to us and we reply by email.');
require APP . '/views/partials/page-hero.php';
$topic = old('topic', input('topic', 'General'));
?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
    <div class="split_component" style="align-items:start">
      <form method="post" action="<?= url('contact') ?>" class="card" data-reveal>
        <?= csrf_field() ?>
        <input class="form_honeypot" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="form_grid">
          <div class="form_field"><label class="form_label" for="c-name"><?= t('Name') ?></label><input class="form_input" id="c-name" name="name" value="<?= e(old('name')) ?>" required></div>
          <div class="form_field"><label class="form_label" for="c-email"><?= t('Email') ?></label><input class="form_input" id="c-email" type="email" name="email" value="<?= e(old('email', input('email', ''))) ?>" required></div>
        </div>
        <div class="form_field"><label class="form_label" for="c-topic"><?= t('Topic') ?></label>
          <select class="form_input" id="c-topic" name="topic"><?php foreach (['General', 'Booking a lesson', 'Business English', 'Companies & Schools', 'Kids & teens', 'Speaking events', 'Other'] as $tp): ?><option value="<?= e($tp) ?>" <?= $tp === $topic ? 'selected' : '' ?>><?= t($tp) ?></option><?php endforeach; ?></select></div>
        <div class="form_field"><label class="form_label" for="c-msg"><?= t('Message') ?></label><textarea class="form_input" id="c-msg" name="message" required><?= e(old('message')) ?></textarea></div>
        <p class="text-size-tiny text-color-muted"><?= t('By sending this message you accept our') ?> <a class="text-link" href="<?= url('legal') ?>"><?= t('privacy notice') ?></a>.</p>
        <button class="button" type="submit" data-magnetic><?= t('Send message') ?> <?= icon('arrow', 'button_arrow') ?></button>
      </form>
      <div>
        <?php $wa = preg_replace('/\D+/', '', (string)setting('whatsapp')); ?>
        <div class="contact_actions">
          <?php if ($wa): ?>
          <a class="button is-whatsapp" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> <?= t('Write on WhatsApp') ?></a>
          <?php endif; ?>
          <?php if (setting('phone')): ?>
          <a class="button is-secondary" href="tel:<?= e(preg_replace('/\s+/', '', (string)setting('phone'))) ?>"><?= icon('phone') ?> <?= t('Call us') ?></a>
          <?php endif; ?>
          <a class="button" href="<?= url('contact?topic=' . rawurlencode('Companies & Schools')) ?>#c-topic"><?= t('Ask for a quote') ?> <?= icon('arrow', 'button_arrow') ?></a>
        </div>
        <div class="feature_list" style="margin-top:0">
          <?php if (setting('contact_email')): ?>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('mail') ?></span><div><b><?= t('Email') ?></b><p style="margin:.25rem 0 0"><a class="text-link" href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></p></div></div>
          <?php endif; ?>
          <?php if (setting('phone')): ?>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('phone') ?></span><div><b><?= t('Phone') ?></b><p style="margin:.25rem 0 0"><a class="text-link" href="tel:<?= e(preg_replace('/\s+/', '', (string)setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p></div></div>
          <?php endif; ?>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('pin') ?></span><div><b><?= t('Where lessons take place') ?></b><p class="text-color-muted" style="margin:.25rem 0 0"><?= t('Online, or at a venue in Istanbul confirmed with you before the lesson.') ?></p></div></div>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('clock') ?></span><div><b><?= t('Reply time') ?></b><p class="text-color-muted" style="margin:.25rem 0 0"><?= t('We answer messages and booking requests by email, usually within one working day.') ?></p></div></div>
        </div>
        <?php $social = array_filter(['instagram' => setting('instagram'), 'facebook' => setting('facebook'), 'linkedin' => setting('linkedin')]); ?>
        <?php if ($social): ?>
        <div class="social_row margin-top margin-small" data-reveal>
          <?php foreach ($social as $net => $href): ?>
          <a class="social_link" href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($net)) ?>" title="<?= e(ucfirst($net)) ?>"><?= icon($net === 'linkedin' ? 'globe' : $net) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="contact-logo_component margin-top margin-medium" data-reveal="scale" aria-hidden="true"><?= logo('full', 'contact-logo_svg') ?></div>
      </div>
    </div>
  </div></div></div>
</section>
