<section class="section_cta">
  <video class="cta_video" data-lazy-video autoplay muted loop playsinline preload="none" poster="<?= asset('img/poster-lamps.jpg') ?>" aria-hidden="true"><source data-src="<?= url('assets/video/lamps.mp4') ?>" type="video/mp4"></video>
  <div class="padding-global">
    <div class="container-large">
      <div class="padding-section-large">
        <div class="cta_component">
          <div class="eyebrow margin-bottom margin-medium" style="color:rgba(245,240,231,.72)" data-reveal><?= t('Ready when you are') ?></div>
          <h2 class="cta_heading" data-split><em><?= t('Book your first lesson') ?></em></h2>
          <p class="text-size-large margin-top margin-medium max-width-medium align-center" style="opacity:.85" data-reveal><?= t('Send a request in two minutes. We confirm the date, time and place with you by email before anything is final.') ?></p>
          <div class="button-group is-center margin-top margin-large" data-reveal>
            <a href="<?= url('book') ?>" class="button is-cream" data-magnetic><?= t('Book a Lesson') ?> <?= icon('arrow', 'button_arrow') ?></a>
            <a href="<?= url('contact') ?>" class="button is-ghost-light"><?= t('Ask a question') ?></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
