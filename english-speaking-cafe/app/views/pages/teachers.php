<?php
$heading = t('The') . ' <span class="serif-italic">' . t('team.') . '</span>';
$eyebrow = __('XY Academy');
$aside = t('Two trainers, one approach: real conversation, personal feedback and lessons built around your goal.');
require APP . '/views/partials/page-hero.php';
?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
    <div class="teachers_grid"><?php $full = true; foreach ($teachers as $i => $t) include APP . '/views/partials/teacher-card.php'; ?></div>
  </div></div></div>
</section>
<?php require APP . '/views/partials/cta.php'; ?>
