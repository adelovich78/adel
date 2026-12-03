<footer class="footer_component">
  <div class="padding-global">
    <div class="container-large">
      <div class="padding-section-medium">
        <div class="footer_top">
          <div>
            <a href="<?= url('/') ?>" class="footer_logo"><?= logo('horizontal') ?></a>
            <p class="text-size-medium" style="margin-top:1.5rem;max-width:24rem;color:rgba(245,240,231,.78)"><?= t('Founder-led English education. Real conversation and personal guidance, online or in welcoming local venues.') ?></p>
            <p class="text-size-small" style="color:rgba(245,240,231,.6)"><?= t('Founded and led by Hatice Söz Xynidis') ?></p>
          </div>
          <div>
            <div class="footer_title"><?= t('Learn') ?></div>
            <a class="footer_link" href="<?= url('programs') ?>"><?= t('Programmes') ?></a>
            <a class="footer_link" href="<?= url('how-it-works') ?>"><?= t('How It Works') ?></a>
            <a class="footer_link" href="<?= url('book') ?>"><?= t('Book a Lesson') ?></a>
            <a class="footer_link" href="<?= url('level-test') ?>"><?= t('Level Test') ?></a>
          </div>
          <div>
            <div class="footer_title"><?= t('XY Academy') ?></div>
            <a class="footer_link" href="<?= url('about') ?>"><?= t('About') ?></a>
            <a class="footer_link" href="<?= url('events') ?>"><?= t('Speaking Events') ?></a>
            <a class="footer_link" href="<?= url('contact') ?>"><?= t('Contact') ?></a>
            <a class="footer_link" href="<?= url('legal') ?>"><?= t('Terms, privacy & KVKK') ?></a>
          </div>
          <div>
            <div class="footer_title"><?= t('Your account') ?></div>
            <a class="footer_link" href="<?= url('login') ?>"><?= t('Student & parent sign in') ?></a>
            <a class="footer_link" href="<?= url('login') ?>"><?= t('Corporate sign in') ?></a>
            <a class="footer_link" href="<?= url('register') ?>"><?= t('Create your account') ?></a>
            <a class="footer_link" href="<?= url('organisations') ?>"><?= t('Companies & Schools') ?></a>
          </div>
          <div>
            <div class="footer_title"><?= t('Contact') ?></div>
            <?php if (setting('contact_email')): ?><a class="footer_link" href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a><?php endif; ?>
            <?php if (setting('phone')): ?><a class="footer_link" href="tel:<?= e(preg_replace('/\s+/', '', (string)setting('phone'))) ?>"><?= e(setting('phone')) ?></a><?php endif; ?>
            <?php $wa = preg_replace('/\D+/', '', (string)setting('whatsapp')); ?>
            <?php $social = array_filter(['whatsapp' => $wa ? 'https://wa.me/' . $wa : '', 'instagram' => setting('instagram'), 'facebook' => setting('facebook'), 'linkedin' => setting('linkedin')]); ?>
            <?php if ($social): ?>
            <div class="social_row is-footer">
              <?php foreach ($social as $net => $href): ?>
              <a class="social_link" href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($net)) ?>" title="<?= e(ucfirst($net)) ?>"><?= icon($net === 'linkedin' ? 'globe' : $net) ?></a>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <p class="text-size-small" style="color:rgba(245,240,231,.6);margin-top:.75rem"><?= t('Lessons take place online or at a venue confirmed with you before the lesson.') ?></p>
          </div>
        </div>
        <?php $grp = '<div class="footer_wordmark-group"><span>' . e(t('Speak English')) . '</span><i>✦</i><em>' . e(t('with confidence')) . '</em><i>✦</i></div>'; ?>
        <div class="footer_wordmark" aria-hidden="true" data-footer-wordmark>
          <div class="footer_wordmark-track" data-marquee><?= $grp . $grp . $grp ?></div>
        </div>
      </div>
      <?php if (setting('trust_badge')): ?>
      <!--
        Sertifika rozeti (Turkticaret). Leur script attend un élément d'id
        « belgecontainer » (l'extrait du panneau indique « documentcontainer »,
        qui ne correspond à rien) et il se charge après #oatb, sinon il ne
        trouve pas son conteneur. Style « tl » : le rozet se place en haut à
        gauche du bloc, qui est positionné relativement.
      -->
      <div class="footer_badge">
        <div id="belgecontainer">
          <div id="oatb" onmouseover="gst()" onmouseout="gz()" token="<?= e(setting('trust_badge')) ?>" styleType="tl" imgsize="small" position="absolute"></div>
        </div>
        <script src="https://www.turkticaret.net/siberhosting/js/tescilbelge.js"></script>
      </div>
      <?php endif; ?>
      <div class="footer_bottom">
        <span>© <?= date('Y') ?> XY Academy. <?= t('All rights reserved.') ?> · <a class="footer_admin-link" href="<?= url('login') ?>"><?= t('Admin') ?></a></span>
        <a class="footer_credit" href="https://webina.com.tr" target="_blank" rel="noopener">
          <span><?= t('Created and developed by') ?> <b>Webina</b><small>webina.com.tr</small></span>
          <img src="<?= asset('logo/webina-light.png') ?>" alt="Webina — Digital Creation Agency" width="58" height="47" loading="lazy">
        </a>
      </div>
    </div>
  </div>
</footer>

<!-- Bandeau cookies : uniquement des cookies strictement nécessaires (session, langue, thème). -->
<div class="cookie_bar" data-cookie-bar hidden>
  <p class="cookie_bar-text"><?= t('This website only uses the cookies it needs to work: your session, your language and your theme. No advertising or tracking.') ?>
    <a class="text-link" href="<?= lang_url('/legal') ?>"><?= t('Learn more') ?></a>
  </p>
  <button type="button" class="button is-small" data-cookie-ok><?= t('Got it') ?></button>
</div>

<!-- Retour en haut de page -->
<button type="button" class="to-top" data-to-top hidden aria-label="<?= t('Back to top') ?>" title="<?= t('Back to top') ?>">
  <?= icon('arrow', 'to-top_icon') ?>
</button>
