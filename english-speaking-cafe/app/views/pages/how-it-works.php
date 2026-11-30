<?php
$heading = t('How it') . ' <span class="serif-italic">' . t('works.') . '</span>';
$eyebrow = __('How It Works');
$aside = t('Booking a lesson takes two minutes and commits you to nothing until we confirm it with you in writing.');
require APP . '/views/partials/page-hero.php';
?>
<section>
  <div class="padding-global"><div class="container-medium"><div class="padding-section-large">
    <ol class="steps_list">
      <?php foreach ([
        ['Choose your programme', 'Pick the format that fits your goal: one-to-one, small group, conversation table, business English, pronunciation, kids or teens.'],
        ['Online or face-to-face', 'Say whether you prefer to meet online or in person. Face-to-face lessons take place at a venue we confirm with you — XY Academy does not run a permanent café.'],
        ['Pick a time', 'You only ever see times that are actually open. If nothing suits you, tell us in the message field and we will propose another slot.'],
        ['Leave your details', 'Your name, email and phone number, so we can confirm with you. You also accept the terms and the privacy notice at this step.'],
        ['We confirm by email', 'Your request stays “pending confirmation” until we reply. The confirmation email contains the date, Istanbul time, duration, format, place or link, price and cancellation conditions.'],
        ['Your lesson', 'Join online or meet at the agreed venue. Payment is arranged directly with us — there is no online payment on this website.'],
      ] as $k => $st): ?>
      <li data-reveal><span class="steps_num"><?= str_pad((string)($k + 1), 2, '0', STR_PAD_LEFT) ?></span><div><h2 class="heading-style-h4"><?= t($st[0]) ?></h2><p class="text-color-muted" style="margin:.4rem 0 0"><?= t($st[1]) ?></p></div></li>
      <?php endforeach; ?>
    </ol>
  </div></div></div>
</section>
<section style="background:var(--color-surface-2)">
  <div class="padding-global"><div class="container-medium"><div class="padding-section-large">
    <h2 class="heading-style-h2 margin-bottom margin-large" data-split><?= t('Good to know') ?></h2>
    <?php foreach ([
      ['Is my booking confirmed straight away?', 'No. Every request is reviewed by us and stays “pending confirmation” until you receive the confirmation email. Nothing is charged in the meantime.'],
      ['How do I pay?', 'Payment is arranged directly with XY Academy once your lesson is confirmed. There is no online payment or card form on this website.'],
      ['Can I cancel or move a lesson?', 'Yes. Tell us at least :hours hours before the lesson and we will move it or cancel it free of charge. Later than that, please contact us and we will do our best.'],
      ['Where do face-to-face lessons take place?', 'At a venue in Istanbul agreed with you before the lesson. The exact address is always written in your confirmation email.'],
      ['Which language is used in the lesson?', 'Lessons are in English, with Turkish used when it helps to explain something. Your trainer is fluent in both.'],
    ] as $f): ?>
    <div class="faq_item" data-faq><button class="faq_question" type="button" aria-expanded="false"><?= t($f[0]) ?><span class="faq_icon"><?= icon('plus') ?></span></button><div class="faq_answer"><div><p><?= e(__($f[1], ['hours' => (int)setting('cancellation_hours', 24)])) ?></p></div></div></div>
    <?php endforeach; ?>
  </div></div></div>
</section>
<?php require APP . '/views/partials/cta.php'; ?>
