<?php
/** Demande de devis : le visiteur décrit son besoin, l'académie chiffre par e-mail. */
$heading = t('Ask for a') . ' <span class="serif-italic">' . t('quote') . '</span>';
$eyebrow = __('Quote');
$aside = t('Tell us who the lessons are for and how often you would like them. We reply by email with a costed proposal, usually within one working day.');
require APP . '/views/partials/page-hero.php';

$audience = old('audience', input('audience', 'individual'));
$format   = old('format', 'either');
$progSel  = (int)old('program_id', input('program', 0));
?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
    <div class="split_component" style="align-items:start">

      <form method="post" action="<?= url('teklif') ?>" class="card" data-reveal>
        <?= csrf_field() ?>
        <input class="form_honeypot" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">

        <fieldset style="border:0;padding:0;margin:0 0 1.25rem">
          <legend class="form_label" style="padding:0"><?= t('Who are the lessons for?') ?></legend>
          <div class="form_grid" style="margin-top:.5rem">
            <?php foreach ([
              'individual' => 'One learner',
              'group'      => 'A group of friends or family',
              'company'    => 'A company',
              'school'     => 'A school',
            ] as $val => $label): ?>
            <label class="form_checkbox form_field" style="margin:0">
              <input type="radio" name="audience" value="<?= e($val) ?>" <?= $audience === $val ? 'checked' : '' ?>>
              <span><?= t($label) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="form_grid">
          <div class="form_field"><label class="form_label" for="q-name"><?= t('Name') ?></label><input class="form_input" id="q-name" name="name" value="<?= e(old('name')) ?>" required></div>
          <div class="form_field"><label class="form_label" for="q-email"><?= t('Email') ?></label><input class="form_input" id="q-email" type="email" name="email" value="<?= e(old('email')) ?>" required></div>
        </div>

        <div class="form_grid">
          <div class="form_field"><label class="form_label" for="q-phone"><?= t('Phone') ?></label><input class="form_input" id="q-phone" name="phone" value="<?= e(old('phone')) ?>" inputmode="tel"></div>
          <div class="form_field"><label class="form_label" for="q-org"><?= t('Company or school (optional)') ?></label><input class="form_input" id="q-org" name="org" value="<?= e(old('org')) ?>"></div>
        </div>

        <div class="form_grid">
          <div class="form_field"><label class="form_label" for="q-program"><?= t('Programme') ?></label>
            <select class="form_input" id="q-program" name="program_id">
              <option value=""><?= t('To be decided together') ?></option>
              <?php foreach ($programs as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= $progSel === (int)$p['id'] ? 'selected' : '' ?>><?= e(tf($p, 'name')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form_field"><label class="form_label" for="q-people"><?= t('Number of learners') ?></label><input class="form_input" id="q-people" type="number" name="people" min="1" max="200" value="<?= e(old('people', '1')) ?>"></div>
        </div>

        <div class="form_field"><label class="form_label" for="q-format"><?= t('Format') ?></label>
          <select class="form_input" id="q-format" name="format">
            <?php foreach (['either' => 'Online or face-to-face', 'online' => 'Online', 'in_person' => 'Face-to-face'] as $val => $label): ?>
            <option value="<?= e($val) ?>" <?= $format === $val ? 'selected' : '' ?>><?= t($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form_grid">
          <div class="form_field"><label class="form_label" for="q-freq"><?= t('Rhythm') ?></label><input class="form_input" id="q-freq" name="frequency" value="<?= e(old('frequency')) ?>" placeholder="<?= t('e.g. twice a week') ?>"></div>
          <div class="form_field"><label class="form_label" for="q-starts"><?= t('Starting') ?></label><input class="form_input" id="q-starts" name="starts" value="<?= e(old('starts')) ?>" placeholder="<?= t('e.g. in January') ?>"></div>
        </div>

        <div class="form_field"><label class="form_label" for="q-msg"><?= t('Your goal') ?></label><textarea class="form_input" id="q-msg" name="message" placeholder="<?= t('What do you want to be able to do in English?') ?>"><?= e(old('message')) ?></textarea></div>

        <div class="form_field"><label class="form_label" for="q-coupon"><?= t('Discount code (optional)') ?></label><input class="form_input" id="q-coupon" name="coupon" value="<?= e(old('coupon', input('coupon', ''))) ?>" autocapitalize="characters" style="text-transform:uppercase"></div>

        <p class="text-size-tiny text-color-muted"><?= t('By sending this request you accept our') ?> <a class="text-link" href="<?= url('legal') ?>"><?= t('privacy notice') ?></a>.</p>
        <button class="button" type="submit" data-magnetic><?= t('Send my request') ?> <?= icon('arrow', 'button_arrow') ?></button>
      </form>

      <div>
        <div class="feature_list" style="margin-top:0">
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('clock') ?></span><div><b><?= t('A reply within one working day') ?></b><p class="text-color-muted" style="margin:.25rem 0 0"><?= t('You receive a written proposal: programme, rhythm, price per session and total.') ?></p></div></div>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('users') ?></span><div><b><?= t('A price that follows the group') ?></b><p class="text-color-muted" style="margin:.25rem 0 0"><?= t('Group prices are per learner: the more of you there are, the lower the cost for each.') ?></p></div></div>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('ticket') ?></span><div><b><?= t('Discount codes accepted') ?></b><p class="text-color-muted" style="margin:.25rem 0 0"><?= t('If you have a code, enter it in the form: the proposal already includes it.') ?></p></div></div>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('mail') ?></span><div><b><?= t('No commitment') ?></b><p class="text-color-muted" style="margin:.25rem 0 0"><?= t('A quote binds you to nothing. If it does not suit you, tell us and we look at it again.') ?></p></div></div>
        </div>

        <?php $wa = preg_replace('/\D+/', '', (string)setting('whatsapp')); ?>
        <?php if ($wa || setting('contact_email')): ?>
        <div class="contact_actions margin-top margin-medium">
          <?php if ($wa): ?>
          <a class="button is-whatsapp" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> <?= t('Write on WhatsApp') ?></a>
          <?php endif; ?>
          <?php if (setting('contact_email')): ?>
          <a class="button is-secondary" href="mailto:<?= e(setting('contact_email')) ?>"><?= icon('mail') ?> <?= t('Email') ?></a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

    </div>
  </div></div></div>
</section>
