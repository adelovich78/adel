<?php
// Sitede olmayan adres. Ana sayfaya yönlendirmek yerine gerçek 404 kodu verilir;
// aksi hâlde Google var olmayan sayfaları dizine almaya çalışır.
declare(strict_types=1);
require __DIR__ . '/api/lib.php';
page_lang(site_lang());
page_lang() === 'en'
    ? sayfa_yok('Page not found', 'This address does not exist or has changed. You can continue from the store or the categories below.')
    : sayfa_yok('Sayfa bulunamadı', 'Bu adres yok ya da değişmiş. Mağazadan veya aşağıdaki kategorilerden devam edebilirsiniz.');
