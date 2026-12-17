/* Adres alanları: il seçilince ilçe listesi, ilçe seçilince mahalle listesi
   ve mahalle seçilince posta kodu kendiliğinden gelir.
   Listeler <datalist> ile verilir: JavaScript çalışmazsa alanlar normal
   metin kutusu olarak kalır, form yine doldurulabilir. */
(function () {
  'use strict';
  var API = '/api/adres.php';

  function el(id) { return document.getElementById(id); }

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }

  function fill(list, values) {
    list.textContent = '';
    var frag = document.createDocumentFragment();
    for (var i = 0; i < values.length; i++) {
      var o = document.createElement('option');
      o.value = values[i];
      frag.appendChild(o);
    }
    list.appendChild(frag);
  }

  function get(url) {
    return fetch(url, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .catch(function () { return null; });
  }

  // Türkçe harf farkını yok sayan karşılaştırma (Kepez = kepez = KEPEZ)
  function norm(s) {
    return String(s || '').trim()
      .replace(/İ/g, 'i').replace(/I/g, 'ı')
      .replace(/[âÂ]/g, 'a').replace(/[îÎ]/g, 'i').replace(/[ûÛ]/g, 'u')
      .toLocaleLowerCase('tr');
  }

  function setup(root) {
    var city = root.querySelector('[name="city"]');
    var dist = root.querySelector('[name="district"]');
    var mah  = root.querySelector('[name="mahalle"]');
    var zip  = root.querySelector('[name="zip"]');
    if (!city || !dist) return;

    var dlD = document.createElement('datalist');
    dlD.id = 'dl-ilce-' + Math.random().toString(36).slice(2, 8);
    document.body.appendChild(dlD);
    dist.setAttribute('list', dlD.id);
    dist.setAttribute('autocomplete', 'off');

    var dlM = null;
    if (mah) {
      dlM = document.createElement('datalist');
      dlM.id = 'dl-mah-' + Math.random().toString(36).slice(2, 8);
      document.body.appendChild(dlM);
      mah.setAttribute('list', dlM.id);
      mah.setAttribute('autocomplete', 'off');
    }

    var mahData = [];          // [[ad, posta kodu], ...]
    var loadedCity = '', loadedDist = '';

    function loadIlce(keep) {
      var v = city.value;
      if (!v) { fill(dlD, []); return Promise.resolve(); }
      if (norm(v) === norm(loadedCity)) return Promise.resolve();
      loadedCity = v;
      return get(API + '?il=' + encodeURIComponent(v)).then(function (d) {
        fill(dlD, (d && d.ilceler) || []);
        if (!keep) { dist.value = ''; if (mah) mah.value = ''; if (zip) zip.value = ''; }
        loadedDist = '';
        if (mah) fill(dlM, []);
        mahData = [];
      });
    }

    function loadMah(keep) {
      if (!mah) return Promise.resolve();
      var c = city.value, d0 = dist.value;
      if (!c || !d0) { fill(dlM, []); mahData = []; return Promise.resolve(); }
      if (norm(d0) === norm(loadedDist) && norm(c) === norm(loadedCity)) return Promise.resolve();
      loadedDist = d0;
      return get(API + '?il=' + encodeURIComponent(c) + '&ilce=' + encodeURIComponent(d0)).then(function (d) {
        mahData = (d && d.mahalleler) || [];
        fill(dlM, mahData.map(function (x) { return x[0]; }));
        if (!keep) { mah.value = ''; if (zip) zip.value = ''; }
      });
    }

    function applyZip() {
      if (!mah || !zip) return;
      var n = norm(mah.value);
      if (!n) return;
      for (var i = 0; i < mahData.length; i++) {
        if (norm(mahData[i][0]) === n) {
          if (mahData[i][1]) zip.value = mahData[i][1];
          return;
        }
      }
    }

    city.addEventListener('change', function () { loadIlce(false); });
    dist.addEventListener('change', function () { loadMah(false); });
    dist.addEventListener('blur', function () { loadMah(false); });
    if (mah) {
      mah.addEventListener('change', applyZip);
      mah.addEventListener('input', applyZip);
    }

    // Sayfa açılışında dolu gelen alanlar (kayıtlı adres, hatalı form) korunur.
    if (city.value) {
      loadIlce(true).then(function () { return loadMah(true); }).then(applyZip);
    }
  }

  ready(function () {
    var forms = document.querySelectorAll('[data-adres]');
    for (var i = 0; i < forms.length; i++) setup(forms[i]);
  });
})();
