<?php
/** Demande de cours : programme → format → (professeur) → date → coordonnées */
$showTeachers = count($teachers) > 1;
$data = [
    'api' => url('api/v1/sessions'),
    'locale' => lang() === 'tr' ? 'tr-TR' : 'en-GB',
    'showTeachers' => $showTeachers,
    'programs' => array_map(fn($p) => [
        'slug' => $p['slug'], 'name' => tf($p, 'name'), 'tagline' => tf($p, 'tagline'),
        'id' => (int)$p['id'], 'capacity' => (int)$p['capacity'],
        'duration' => (int)$p['duration_min'] . ((int)($p['duration_to'] ?? 0) > (int)$p['duration_min'] ? '–' . (int)$p['duration_to'] : ''),
        'durationOnline' => lesson_duration('online', $p['duration_min'], $p['duration_to'] ?? null),
        'price' => money_range($p['price'], $p['price_to'] ?? null),
        'perLearner' => (int)$p['capacity'] > 1,
        'formats' => array_values(array_filter(explode(',', (string)$p['formats']))),
    ], $programs),
    'teachers' => array_map(fn($t) => ['id' => (int)$t['id'], 'name' => $t['display_name'], 'tags' => tf($t, 'headline'), 'initials' => initials($t['display_name']), 'photo' => $t['photo'] ? media_url($t['photo']) : null], $teachers),
    'pre' => $pre,
    'i18n' => [
        'loading' => __('Looking for available times'), 'loadError' => __('Could not load the times. Please refresh the page.'),
        'noTimes' => __('No published time for this choice yet.'), 'proposeOwn' => __('Tell us when suits you and we will propose a time.'),
        'anyTeacher' => __('Any trainer'), 'online' => __('Online'), 'inPerson' => __('Face-to-face'),
        'placesLeft' => __(':n places left'), 'onePlaceLeft' => __('1 place left'), 'full' => __('Fully booked — waiting list'),
        'with' => __('with :name'), 'min' => __('min'), 'perLearner' => __('per learner'), 'chosenTime' => __('Chosen time'),
        'ownTime' => __('Time to be agreed together'),
    ],
];
?>
<section class="section_page-hero" style="padding-bottom:2rem">
  <div class="page-hero_deco" aria-hidden="true"></div>
  <div class="padding-global"><div class="container-large">
    <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Book a Lesson') ?></div>
    <h1 class="heading-style-h1" data-split><span class="serif-italic"><?= t('Request your lesson') ?></span></h1>
    <p class="text-size-large text-color-muted margin-top margin-small max-width-large" data-reveal><?= t('Two minutes, no payment. Your request stays pending until we confirm the date, time and place with you by email.') ?></p>
    <div class="booking_test-note margin-top margin-small" data-reveal>
      <span class="booking_test-icon"><?= icon('chart') ?></span>
      <p><b><?= t('New here? Start with the free level test.') ?></b><br><span class="text-size-small text-color-muted"><?= t('A few questions and you will know which programme to request. Two minutes, no sign-up.') ?></span></p>
      <a class="button is-secondary is-small" href="<?= url('level-test') ?>"><?= t('Take the level test') ?></a>
    </div>
  </div></div>
</section>

<section>
  <div class="padding-global"><div class="container-large"><div style="padding-bottom:6rem">
    <div class="booking_layout" data-booking>
      <div>
        <div class="booking_steps" data-steps>
          <?php $steps = ['Programme', 'Format']; if ($showTeachers) $steps[] = 'Trainer'; $steps[] = 'Time'; $steps[] = 'Your details';
          foreach ($steps as $k => $s): ?>
          <button type="button" class="booking_step-tab<?= $k === 0 ? ' is-active' : '' ?>" data-step-tab="<?= $k ?>" <?= $k ? 'disabled' : '' ?>><i><?= $k + 1 ?></i><?= t($s) ?></button>
          <?php endforeach; ?>
        </div>

        <form method="post" action="<?= url('book') ?>" data-book-form novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="program_id" data-f-program>
          <input type="hidden" name="program_slug" data-f-slug>
          <input type="hidden" name="format" data-f-format value="online">
          <input type="hidden" name="session_id" data-f-session>
          <input class="form_honeypot" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">

          <div class="booking_panel is-active" data-panel="0">
            <h2 class="heading-style-h3 margin-bottom margin-small"><?= t('Which programme?') ?></h2>
            <p class="text-color-muted margin-bottom margin-medium"><?= t('Not sure which one fits? Choose the closest and tell us in the message — we will advise you.') ?></p>
            <div class="choice_grid" data-programs><?php
              // Première étape rendue par le serveur : la page s'affiche sans attendre le script
              foreach ($data['programs'] as $bp): ?>
              <button type="button" class="choice_card" data-program="<?= e($bp['slug']) ?>">
                <span class="choice_title"><?= e($bp['name']) ?></span>
                <span class="choice_desc"><?= e($bp['tagline']) ?></span>
                <span class="choice_desc" style="margin-top:.45rem"><b><?= e($bp['price']) ?></b><?= $bp['perLearner'] ? ' · ' . t('per learner') : '' ?> · <?= e($bp['duration']) ?> <?= t('min') ?></span>
              </button>
              <?php endforeach; ?></div>
          </div>

          <div class="booking_panel" data-panel="1">
            <h2 class="heading-style-h3 margin-bottom margin-small"><?= t('Online or face-to-face?') ?></h2>
            <p class="text-color-muted margin-bottom margin-medium"><?= t('Face-to-face lessons take place at a venue in Istanbul confirmed with you before the lesson.') ?></p>
            <div class="choice_grid" data-formats></div>
          </div>

          <?php if ($showTeachers): ?>
          <div class="booking_panel" data-panel="2">
            <h2 class="heading-style-h3 margin-bottom margin-medium"><?= t('Any preferred trainer?') ?></h2>
            <div class="choice_grid" data-teachers></div>
          </div>
          <?php endif; ?>

          <div class="booking_panel" data-panel="<?= $showTeachers ? 3 : 2 ?>">
            <h2 class="heading-style-h3 margin-bottom margin-small"><?= t('Pick a time') ?></h2>
            <p class="text-color-muted margin-bottom margin-medium"><?= t('Only times that are really open are shown. If none suits you, choose the last option and propose your own.') ?></p>
            <div class="slot_days" data-days></div>
            <div class="slot_list" data-slots><div class="empty_state loading_dots"><?= t('Looking for available times') ?></div></div>
            <label class="slot_item is-own" data-own-slot>
              <input type="radio" name="__slot" value="own" class="sr-only">
              <span class="slot_time"><?= icon('calendar') ?></span>
              <span><b><?= t('None of these times suit me') ?></b><br><span class="text-size-small text-color-muted"><?= t('Tell us your availability and we will propose a time.') ?></span></span>
            </label>
            <div class="form_field margin-top margin-small" data-preferred hidden>
              <label class="form_label" for="b-pref"><?= t('When would suit you?') ?></label>
              <input class="form_input" id="b-pref" name="preferred" value="<?= e(old('preferred')) ?>" placeholder="<?= t('e.g. weekday evenings after 18:00, or Saturday mornings') ?>">
            </div>
          </div>

          <div class="booking_panel" data-panel="<?= $showTeachers ? 4 : 3 ?>">
            <h2 class="heading-style-h3 margin-bottom margin-small"><?= t('Your details') ?></h2>
            <p class="text-color-muted margin-bottom margin-medium"><?= t('We use them only to confirm your lesson.') ?></p>
            <div class="form_grid">
              <div class="form_field"><label class="form_label" for="b-name"><?= t('Full name') ?></label><input class="form_input" id="b-name" name="name" required value="<?= e(old('name', $me ? trim($me['first_name'] . ' ' . $me['last_name']) : '')) ?>" autocomplete="name"></div>
              <div class="form_field"><label class="form_label" for="b-email"><?= t('Email') ?></label><input class="form_input" id="b-email" type="email" name="email" required value="<?= e(old('email', $me['email'] ?? '')) ?>" autocomplete="email"></div>
            </div>
            <div class="form_field"><label class="form_label" for="b-phone"><?= t('Phone') ?></label><input class="form_input" id="b-phone" type="tel" name="phone" required value="<?= e(old('phone', $me['phone'] ?? '')) ?>" autocomplete="tel" placeholder="+90 ..."></div>
            <?php /* Club après l'école : ramassage à l'école ou non, et de quelle école */ ?>
            <div data-transport hidden>
              <label class="form_checkbox form_field"><input type="checkbox" name="transport" value="1" <?= old('transport') ? 'checked' : '' ?>> <span><?php
                if (!empty($afterSchool) && $afterSchool['price_to']) {
                    echo t('Collect my child from school (:fee per session instead of :base)', ['fee' => money($afterSchool['price_to']), 'base' => money($afterSchool['price'])]);
                } else { echo t('Collect my child from school'); }
              ?></span></label>
              <div class="form_field"><label class="form_label" for="b-school"><?= t('Which school does your child attend?') ?></label><input class="form_input" id="b-school" name="school" value="<?= e(old('school')) ?>" placeholder="<?= t('School name and district') ?>"></div>
            </div>
            <div class="form_field"><label class="form_label" for="b-msg"><?= t('Anything we should know? (optional)') ?></label><textarea class="form_input" id="b-msg" name="message" style="min-height:5rem"><?= e(old('message')) ?></textarea></div>
            <div class="form_field"><label class="form_label" for="b-coupon"><?= t('Discount code (optional)') ?></label><input class="form_input" id="b-coupon" name="coupon" value="<?= e(old('coupon', input('coupon', ''))) ?>" autocapitalize="characters" style="text-transform:uppercase"></div>
            <label class="form_checkbox form_field"><input type="checkbox" name="terms" value="1" required> <span><?= t('I accept the') ?> <a class="text-link" href="<?= url('legal') ?>" target="_blank"><?= t('terms and the privacy notice') ?></a>.</span></label>
            <button class="button is-full" type="submit" data-submit data-magnetic><?= t('Send my request') ?> <?= icon('arrow', 'button_arrow') ?></button>
            <p class="text-size-tiny text-color-muted margin-top margin-xsmall"><?= t('No payment is taken on this website. Your request is confirmed by email before anything is final.') ?></p>
          </div>

          <div class="button-group margin-top margin-large" style="justify-content:space-between">
            <button type="button" class="button is-secondary" data-prev hidden>← <?= t('Back') ?></button>
            <button type="button" class="button" data-next disabled><?= t('Continue') ?> <?= icon('arrow', 'button_arrow') ?></button>
          </div>
        </form>
      </div>

      <aside class="card booking_summary" aria-live="polite">
        <div class="eyebrow margin-bottom margin-small"><?= t('Your request') ?></div>
        <div class="summary_row"><span><?= t('Programme') ?></span><span data-s-program>—</span></div>
        <div class="summary_row"><span><?= t('Format') ?></span><span data-s-format>—</span></div>
        <?php if ($showTeachers): ?><div class="summary_row"><span><?= t('Trainer') ?></span><span data-s-teacher>—</span></div><?php endif; ?>
        <div class="summary_row"><span><?= t('Time') ?></span><span data-s-when>—</span></div>
        <div class="summary_total"><span><?= t('Price') ?></span><span data-s-price>—</span></div>
        <p class="text-size-tiny text-color-muted" data-s-note></p>
        <p class="text-size-tiny text-color-muted" style="border-top:1px solid var(--color-border);padding-top:.75rem;margin-top:.75rem"><?= t('Pending confirmation — nothing is charged now.') ?></p>
      </aside>
    </div>
  </div></div></div>
</section>
<script type="application/json" id="booking-data"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
