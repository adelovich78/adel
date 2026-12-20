<?php
/**
 * Migrations automatiques (exécutées une seule fois, au premier chargement après mise à jour).
 * v2 : contenus en turc (colonnes *_tr) + textes turcs par défaut.
 */
declare(strict_types=1);

namespace App\Core;

final class Migrator
{
    public const VERSION = 32;

    public static function run(): void
    {
        $v = (int)(DB::val("SELECT `value` FROM settings WHERE `key` = 'schema_version'") ?? 1);
        if ($v >= self::VERSION) return;
        if ($v < 2) self::v2();
        if ($v < 3) self::v3();
        if ($v < 4) self::v4();
        if ($v < 5) self::v5();
        if ($v < 6) self::v6();
        if ($v < 7) self::v7();
        if ($v < 8) self::v8();
        if ($v < 9) self::v9();
        if ($v < 10) self::v10();
        if ($v < 11) self::v11();
        if ($v < 12) self::v12();
        if ($v < 13) self::v13();
        if ($v < 14) self::v14();
        if ($v < 15) self::v15();
        if ($v < 16) self::v16();
        if ($v < 17) self::v17();
        if ($v < 18) self::v18();
        if ($v < 19) self::v19();
        if ($v < 20) self::v20();
        if ($v < 21) self::v21();
        if ($v < 22) self::v22();
        if ($v < 23) self::v23();
        if ($v < 24) self::v24();
        if ($v < 25) self::v25();
        if ($v < 26) self::v26();
        if ($v < 27) self::v27();
        if ($v < 28) self::v28();
        if ($v < 29) self::v29();
        if ($v < 30) self::v30();
        if ($v < 31) self::v31();
        if ($v < 32) self::v32();
        DB::q("INSERT INTO settings (`key`, `value`, label) VALUES ('schema_version', ?, 'Schema version') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)", [(string)self::VERSION]);
    }

    private static function addColumn(string $table, string $col, string $def): void
    {
        $exists = DB::val('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $col]);
        if (!$exists) DB::pdo()->exec("ALTER TABLE `$table` ADD COLUMN `$col` $def");
    }

    /** Colonnes turques + traductions du contenu de départ (sans écraser une saisie existante) */
    private static function v2(): void
    {
        foreach (['name_tr' => 'VARCHAR(120) NULL', 'tagline_tr' => 'VARCHAR(190) NULL', 'description_tr' => 'TEXT NULL', 'audience_tr' => 'VARCHAR(120) NULL'] as $c => $d) self::addColumn('programs', $c, $d);
        foreach (['headline_tr' => 'VARCHAR(190) NULL', 'bio_tr' => 'TEXT NULL'] as $c => $d) self::addColumn('teachers', $c, $d);
        foreach (['tagline_tr' => 'VARCHAR(190) NULL', 'perks_tr' => 'TEXT NULL'] as $c => $d) self::addColumn('membership_plans', $c, $d);
        foreach (['title_tr' => 'VARCHAR(160) NULL', 'description_tr' => 'TEXT NULL'] as $c => $d) self::addColumn('events', $c, $d);

        $programs = [
            'conversation-groups' => ['Küçük Grup Sohbeti', 'Beş öğrenci. Bir anadili İngilizce öğretmen. Gerçek sohbet.', 'İmza formatımız. Beş kişilik bir masada, anadili İngilizce olan bir öğretmenle hayat, iş, seyahat ve fikirler üzerine konuşun. Her seansın bir teması ve hafif bir yapısı var; ama asıl odak konuşmak: klasik bir derse göre ortalama 12 kat daha fazla konuşursunuz.', '16 yaş üstü gençler, üniversite öğrencileri, yetişkinler'],
            'one-to-one' => ['Birebir Koçluk', 'Hedefleriniz. Temponuz. Koçunuz.', 'Size özel, anadili İngilizce olan bir koçla birebir seans: iş görüşmesi, sunum, sınav, aksan ya da sadece özgüven. Tek seans veya paket olarak, kafede ya da online.', 'Herkes'],
            'conversation-tables' => ['Sohbet Masaları', 'Uğrayın, kahvenizi alın, masaya katılın.', 'Anadili İngilizce olan bir sunucunun yönettiği rahat, randevusuz sohbet masaları. Hazırlık yok, baskı yok: bir konu kartı, güzel bir içecek ve dünyanın dört bir yanından yeni insanlar.', 'Yetişkinler ve üniversite öğrencileri'],
            'business-english' => ['İş İngilizcesi', 'Toplantılar, sunumlar ve müzakereler — İngilizce.', 'Profesyoneller için pratik İngilizce: toplantılar, sunumlar, müzakereler, e-postalar ve networking. Sektöre ve seviyeye göre küçük gruplar ya da şirketinize özel programlar.', 'Profesyoneller ve şirketler'],
            'pronunciation-lab' => ['Telaffuz Atölyesi', 'Net konuşun. Özgüvenle konuşun.', 'Sesler, vurgu, ritim ve tonlama üzerine uygulamalı bir atölye. Kendinizi kaydedin, net geri bildirim alın ve her gün çalışabileceğiniz alıştırmalarla ayrılın.', 'Tüm öğrenciler'],
            'kids-english' => ['Çocuk İngilizce Kulübü', 'Oyunlar, hikâyeler ve şarkılar — İngilizce.', '6–11 yaş için: anadili İngilizce olan bir öğretmenle, masa başına beş çocukla eğlenceli seanslar. Hikâyeler, oyunlar, el işleri ve şarkılar kelime dağarcığını ve özgüveni doğal yoldan geliştirir.', '6–11 yaş çocuklar'],
            'teens-english' => ['Genç İngilizce Atölyesi', 'Sesini yükselt. Kendin ol. İngilizce.', '12–17 yaş için: kafe ortamında anadili İngilizce olan öğretmenlerle münazaralar, podcast’ler, müzik, okul desteği ve sınav hazırlığı.', '12–17 yaş gençler'],
        ];
        foreach ($programs as $slug => [$n, $t, $d, $a]) {
            DB::q('UPDATE programs SET name_tr = COALESCE(name_tr, ?), tagline_tr = COALESCE(tagline_tr, ?), description_tr = COALESCE(description_tr, ?), audience_tr = COALESCE(audience_tr, ?) WHERE slug = ?', [$n, $t, $d, $a, $slug]);
        }

        $teachers = [
            'Olivia Bennett' => ['Danışmanlıktan İş İngilizcesi koçluğuna geçti', 'Olivia, öğretmenliğe âşık olmadan önce on yıl boyunca Londra’da yönetim kurullarına sunum yaptı. Profesyonellerin net, sıcak ve ikna edici konuşmasına yardımcı oluyor.'],
            'Liam O’Connor' => ['Hikâye anlatıcısı, podcast yapımcısı, sohbet ustası', 'Liam herkesin İngilizce anlatmaya değer bir hikâyesi olduğuna inanıyor. Masaları kahkahalarıyla ve şaşırtıcı derecede derin sohbetleriyle tanınıyor.'],
            'Maya Thompson' => ['Çocuk ve genç uzmanı, eski drama öğretmeni', 'Maya oyunlar, tiyatro ve bolca enerjiyle utangaç çocukları özgüvenli konuşmacılara dönüştürüyor. Veliler onun ayrıntılı gelişim notlarına bayılıyor.'],
            'James Carter' => ['Ses koçu ve telaffuz tutkunu', 'Fonetik ve ses eğitimi almış olan James, Telaffuz Atölyesi’ni yönetiyor. “th” sesinde, kelime vurgusunda ve kendi sesinizle — sadece daha net — konuşmada size yardımcı olur.'],
            'Isla MacLeod' => ['IELTS ve Cambridge sınav deneyimi', 'Isla sınav görevlilerinin neye dikkat ettiğini çok iyi biliyor. Yapılandırılmış ve cesaretlendirici tarzıyla yüzlerce öğrencinin hedef puanına ulaşmasına yardım etti.'],
            'Noah Williams' => ['Gezgin, sörfçü, günlük İngilizce meraklısı', 'Noah dört kıtada yaşadı ve İngilizceyi kolay ve eğlenceli hâle getiriyor. Seyahat İngilizcesi ve hızla özgüven kazanmak için ideal.'],
        ];
        foreach ($teachers as $name => [$h, $b]) {
            DB::q('UPDATE teachers SET headline_tr = COALESCE(headline_tr, ?), bio_tr = COALESCE(bio_tr, ?) WHERE display_name = ?', [$h, $b, $name]);
        }

        $plans = [
            'espresso' => ['Hafif ve düzenli', "Ayda 4 seans\nGruplar, masalar, atölyeler ve çocuk kulübü\nSeviyenize uygun kütüphane erişimi\nHer ay gelişim raporu"],
            'flat-white' => ['En sevilen ritim', "Ayda 8 seans\nTüm etkinlikler dahil (quiz, münazara, film gecesi…)\nSeviyenize uygun tam kütüphane erişimi\nAylık birebir gelişim değerlendirmesi\nBekleme listelerinde öncelik"],
            'club' => ['İngilizce yaşayın', "Sınırsız grup seansı ve sohbet masası\nTüm etkinlikler dahil\nAyda bir birebir koçluk\nÜyelere özel salon ve çalışma saatleri\nHer ay bir misafir davetiyesi"],
        ];
        foreach ($plans as $slug => [$t, $p]) {
            DB::q('UPDATE membership_plans SET tagline_tr = COALESCE(tagline_tr, ?), perks_tr = COALESCE(perks_tr, ?) WHERE slug = ?', [$t, $p, $slug]);
        }

        $events = [
            'Pub Quiz Night: Around the World' => ['Pub Quiz Gecesi: Dünya Turu', 'Beşer kişilik takımlar, sekiz tur, tek şampiyon masa. Genel kültür, müzik ve görsel turlar — hepsi İngilizce.'],
            'Debate Club: Should we work 4 days a week?' => ['Münazara Kulübü: Haftada 4 gün mü çalışmalıyız?', 'Tarafınızı seçin, argümanlarınızı kurun ve anadili İngilizce olan bir moderatörle savunun.'],
            'Movie Night: Classic British Comedy' => ['Film Gecesi: Klasik İngiliz Komedisi', 'Patlamış mısır, İngilizce altyazı ve ardından keyifli bir sohbet.'],
            'Afterwork Networking in English' => ['İngilizce Afterwork Networking', '20’den fazla ülkeden profesyonellerle tanışın. Buz kırıcı oyunları iş İngilizcesi koçlarımız yönetiyor.'],
            'Book Club: Short Stories Evening' => ['Kitap Kulübü: Kısa Öykü Akşamı', 'Önceden kısa bir öykü okuyor, kahve ve kek eşliğinde birlikte tartışıyoruz.'],
            'Karaoke Night: Sing it in English!' => ['Karaoke Gecesi: İngilizce Söyle!', 'Ayın en eğlenceli telaffuz dersi. Şarkı sözleri ekranda, yargı yok.'],
            'Quiz Night: Movies & Music' => ['Quiz Gecesi: Filmler ve Müzik', 'Şarkıyı bil, filmi tahmin et, kupayı kazan.'],
            'Debate Club: AI in education' => ['Münazara Kulübü: Eğitimde Yapay Zekâ', 'Yapay zekâ gelmiş geçmiş en iyi öğretmen mi, yoksa öğrenmenin sonu mu? Hadi tartışalım.'],
        ];
        foreach ($events as $title => [$t, $d]) {
            DB::q('UPDATE events SET title_tr = COALESCE(title_tr, ?), description_tr = COALESCE(description_tr, ?) WHERE title = ?', [$t, $d, $title]);
        }

        DB::q("INSERT IGNORE INTO settings (`key`, `value`, label) VALUES ('opening_hours_tr', 'Pzt–Cum 9:00–21:30 · Cmt 10:00–18:00', 'Opening hours (Turkish)')");
        DB::q("INSERT IGNORE INTO settings (`key`, `value`, label) VALUES ('hero_subtitle_tr', ?, 'Hero subtitle (Turkish)')",
            ['Anadili İngilizce olan öğretmenlerle, beş kişilik masalarda, güzel bir kahve eşliğinde gerçek İngilizce pratiği yaptığınız butik bir kafe.']);
    }

    /** v3 : l'équipe passe à 4 professeurs (photos, CV, textes EN/TR) */
    private static function v3(): void
    {
        // ancien nom (données de démo) => nouveau profil
        $team = [
            'Maya Thompson' => ['Hatice Söz Xynidis', 'hatice', 'Hatice', 'Söz Xynidis', 'London, UK', 'British', 75, 0, 'assets/img/teachers/hatice-soz-xynidis.jpg', 'Kids,Teens,IELTS,Pronunciation',
                'Co-founder & Director · Native speaker raised in London',
                'Born and raised in London to a Turkish family, Hatice is a native English speaker who is also fully fluent in Turkish — so she knows exactly where Turkish speakers get stuck. She holds a BA (Hons) in English Language & Linguistics, an MA in TESOL and the Cambridge CELTA, and has taught for more than 15 years in the UK and in Istanbul. She co-founded XY Academy with Nikolas Xynidis to create the place she always wished existed for her own students: a warm café where English is spoken, not just studied. Today she directs the academy, designs every program, trains the team and still teaches the Kids & Teens clubs and IELTS preparation.',
                'Kurucu ortak ve Direktör · Londra’da büyümüş, anadili İngilizce',
                'Türk bir ailenin kızı olarak Londra’da doğup büyüyen Hatice, anadili İngilizce olan ve Türkçeyi de akıcı konuşan bir eğitmen — bu yüzden Türkçe konuşanların nerede zorlandığını çok iyi biliyor. İngiliz Dili ve Dilbilimi lisans (BA Hons), TESOL yüksek lisans derecelerine ve Cambridge CELTA sertifikasına sahip; 15 yılı aşkın süredir Birleşik Krallık’ta ve İstanbul’da ders veriyor. XY Academy’yi Nikolas Xynidis ile birlikte, öğrencileri için hep hayal ettiği yeri yaratmak için kurdu: İngilizcenin sadece çalışıldığı değil, konuşulduğu sıcak bir kafe. Bugün akademiyi yönetiyor, tüm programları tasarlıyor, ekibi yetiştiriyor ve Çocuk-Genç kulüpleri ile IELTS hazırlığında hâlâ ders veriyor.'],
            'Olivia Bennett' => ['Julia Rombert', 'julia', 'Julia', 'Whitmore', 'Istanbul, Türkiye', 'American', 85, 1, 'assets/img/teachers/julia-whitmore.jpg', 'Business,Negotiation,Presentations,Networking',
                'International business expert · Business English coach',
                'Julia grew up in Salt Lake City and studied languages and linguistics at the University of Utah before building a career in international business — sales, negotiations and partnerships between the US, Europe and Türkiye. Now living in Istanbul, she coaches professionals and teams on meetings, presentations, negotiations and networking in English, with the real-world reflexes only a business insider can teach.',
                'Uluslararası iş uzmanı · İş İngilizcesi koçu',
                'Salt Lake City’de büyüyen Julia, University of Utah’ta diller ve dilbilim okuduktan sonra uluslararası iş dünyasında kariyer yaptı: ABD, Avrupa ve Türkiye arasında satış, müzakere ve ortaklıklar. Şimdi İstanbul’da yaşayan Julia, profesyonellere ve ekiplere İngilizce toplantı, sunum, müzakere ve networking koçluğu yapıyor — ancak iş dünyasının içinden biri olarak öğretilebilecek gerçek reflekslerle.'],
            'Liam O’Connor' => ['Nikolas Xynidis', 'nikolas', 'Nikolas', 'Xynidis', 'Istanbul, Türkiye', 'Canadian', 45, 2, 'assets/img/teachers/nikolas-xynidis.jpg', 'Conversation,Teens,University life,Business basics',
                'Co-founder · Conversation host · English & Business student',
                'Raised bilingual by a Canadian father, Nikolas speaks English as a native with a relaxed North-American accent. He is in the final year of his degree in English Language & International Business, which makes him the perfect host for university students, young professionals and teens: real-life topics, today’s vocabulary, zero pressure. He co-founded XY Academy with Hatice, runs our conversation tables and evening groups, and looks after the café’s community, events and partnerships.',
                'Kurucu ortak · Sohbet sunucusu · İngilizce ve İşletme öğrencisi',
                'Kanadalı babası sayesinde iki dilli büyüyen Nikolas, rahat bir Kuzey Amerika aksanıyla İngilizceyi anadili olarak konuşuyor. İngiliz Dili ve Uluslararası İşletme bölümünün son sınıfında; bu da onu üniversite öğrencileri, genç profesyoneller ve gençler için ideal bir sunucu yapıyor: gerçek hayat konuları, güncel kelimeler, sıfır baskı. XY Academy’yi Hatice ile birlikte kurdu; sohbet masalarımızı ve akşam gruplarımızı yönetiyor, kafenin topluluğu, etkinlikleri ve iş birliklerinden sorumlu.'],
            'James Carter' => ['Ethan Clarke', 'ethan', 'Ethan', 'Clarke', 'Melbourne, Australia', 'Australian', 65, 3, 'assets/img/teachers/ethan-clarke.jpg', 'Pronunciation,Public speaking,Everyday English,Travel',
                'Pronunciation & public-speaking coach',
                'A Melbourne native, Ethan trained as an actor before moving into teaching with the Cambridge CELTA and a specialism in phonetics. After five years teaching in Sydney, London and Barcelona, he settled in Istanbul, where he runs our Pronunciation Lab: sounds, stress, rhythm and intonation — and the confidence to use them. Learners love his energy and his very practical drills.',
                'Telaffuz ve topluluk önünde konuşma koçu',
                'Melbourne doğumlu Ethan, öğretmenliğe geçmeden önce oyunculuk eğitimi aldı; Cambridge CELTA sertifikası ve fonetik uzmanlığıyla Sidney, Londra ve Barselona’da beş yıl ders verdi. Şimdi İstanbul’da yaşıyor ve Telaffuz Atölyemizi yönetiyor: sesler, vurgu, ritim ve tonlama — ve bunları kullanma özgüveni. Öğrenciler enerjisini ve son derece pratik alıştırmalarını çok seviyor.'],
        ];
        $ids = [];
        foreach ($team as $old => [$name, $slug, $first, $last, $origin, $accent, $rate, $order, $photo, $spec, $head, $bio, $headTr, $bioTr]) {
            $row = DB::one('SELECT * FROM teachers WHERE display_name = ?', [$name]) ?? DB::one('SELECT * FROM teachers WHERE display_name = ?', [$old]);
            $data = ['display_name' => $name, 'origin' => $origin, 'accent' => $accent, 'hourly_rate' => $rate, 'sort_order' => $order, 'photo' => $photo, 'specialties' => $spec,
                     'headline' => $head, 'bio' => $bio, 'headline_tr' => $headTr, 'bio_tr' => $bioTr, 'is_active' => 1];
            if ($row) { DB::update('teachers', $data, 'id = ?', [$row['id']]); $id = (int)$row['id']; }
            else $id = DB::insert('teachers', $data);
            $ids[$old] = $id;
            // Compte de connexion lié : nouveau nom (+ e-mail de démo renommé)
            if ($row && $row['user_id']) {
                $u = DB::one('SELECT email FROM users WHERE id = ?', [$row['user_id']]);
                $upd = ['first_name' => $first, 'last_name' => $last];
                $newEmail = $slug . '@xyacademy.cafe';
                if ($u && $u['email'] && str_ends_with((string)$u['email'], '@xyacademy.cafe') && !DB::val('SELECT id FROM users WHERE email = ?', [$newEmail])) $upd['email'] = $newEmail;
                DB::update('users', $upd, 'id = ?', [$row['user_id']]);
            }
        }
        // Anciens profils de démo restants : séances et rapports réattribués, profils désactivés
        foreach (['Isla MacLeod' => 'Maya Thompson', 'Noah Williams' => 'James Carter'] as $gone => $to) {
            $g = DB::one('SELECT * FROM teachers WHERE display_name = ?', [$gone]);
            if (!$g) continue;
            DB::q('UPDATE sessions SET teacher_id = ? WHERE teacher_id = ?', [$ids[$to], $g['id']]);
            DB::q('UPDATE progress SET teacher_id = ? WHERE teacher_id = ?', [$ids[$to], $g['id']]);
            DB::update('teachers', ['is_active' => 0], 'id = ?', [$g['id']]);
            if ($g['user_id']) DB::update('users', ['is_active' => 0], 'id = ?', [$g['user_id']]);
        }
    }

    /** v4 : Julia change de nom de famille ; ordre d'affichage (cofondateurs en premier) */
    private static function v4(): void
    {
        $j = DB::one("SELECT * FROM teachers WHERE display_name = 'Julia Rombert'");
        if ($j) {
            DB::update('teachers', ['display_name' => 'Julia Whitmore', 'photo' => 'assets/img/teachers/julia-whitmore.jpg'], 'id = ?', [$j['id']]);
            if ($j['user_id']) DB::update('users', ['last_name' => 'Whitmore'], 'id = ?', [$j['user_id']]);
        }
        foreach (['Hatice Söz Xynidis' => 0, 'Nikolas Xynidis' => 1, 'Julia Whitmore' => 2, 'Ethan Clarke' => 3] as $name => $order) {
            DB::q('UPDATE teachers SET sort_order = ? WHERE display_name = ?', [$order, $name]);
        }
    }

    /**
     * v5 — Audit « Developer Brief 29/11/2026 » : crédibilité et transparence.
     * Supprime tout contenu non vérifié (faux professeurs, statistiques, témoignages,
     * événements et bibliothèque de démonstration), repositionne la marque et
     * applique la grille tarifaire en livres turques.
     */
    private static function v5(): void
    {
        foreach ([
            'programs' => ['price_to' => 'DECIMAL(8,2) NULL', 'duration_to' => 'SMALLINT UNSIGNED NULL', 'formats' => "VARCHAR(40) NOT NULL DEFAULT 'online,in_person'"],
            'bookings' => ['guest_name' => 'VARCHAR(160) NULL', 'guest_phone' => 'VARCHAR(40) NULL', 'format' => "ENUM('online','in_person') NULL", 'admin_note' => 'TEXT NULL'],
        ] as $table => $cols) {
            foreach ($cols as $c => $d) self::addColumn($table, $c, $d);
        }

        // --- 1. Professeurs : uniquement les personnes réelles et confirmées
        $hatice = DB::one("SELECT * FROM teachers WHERE display_name LIKE 'Hatice%'");
        $haticeId = $hatice['id'] ?? null;
        if ($haticeId) {
            DB::update('teachers', [
                'display_name' => 'Hatice Söz Xynidis',
                'origin' => 'İstanbul, Türkiye',
                'accent' => 'International',
                'photo' => 'assets/img/teachers/hatice-soz-xynidis.jpg',
                'specialties' => 'General English,Business English,Speaking,Professional Communication',
                'headline' => 'Founder & Lead English Trainer · Corporate English Trainer | Business & General English Instructor',
                'headline_tr' => 'Kurucu ve Baş İngilizce Eğitmeni · Kurumsal İngilizce Eğitmeni | İş ve Genel İngilizce Öğretmeni',
                'bio' => 'Hatice Söz Xynidis is the founder and lead English trainer at XY Academy, specialising in General English, Business English and speaking-focused programmes. With over 10 years of teaching experience, she designs practical, interactive learning experiences that help learners communicate with greater confidence in everyday and professional situations.',
                'bio_tr' => 'Hatice Söz Xynidis, XY Academy’nin kurucusu ve baş İngilizce eğitmenidir. Genel İngilizce, İş İngilizcesi ve konuşma odaklı programlarda uzmanlaşmaktadır. 10 yılı aşkın öğretmenlik deneyimiyle, öğrencilerin günlük ve profesyonel ortamlarda daha özgüvenli iletişim kurmalarını destekleyen pratik ve interaktif öğrenme deneyimleri tasarlamaktadır.',
                'hourly_rate' => 1100, 'sort_order' => 0, 'is_active' => 1,
            ], 'id = ?', [$haticeId]);
        }
        // Profils non vérifiés ou inventés : séances réattribuées puis suppression
        foreach (DB::all("SELECT id, user_id FROM teachers WHERE display_name NOT LIKE 'Hatice%'") as $t) {
            DB::q('UPDATE sessions SET teacher_id = ? WHERE teacher_id = ?', [$haticeId, $t['id']]);
            DB::q('UPDATE progress SET teacher_id = NULL WHERE teacher_id = ?', [$t['id']]);
            DB::q('DELETE FROM teachers WHERE id = ?', [$t['id']]);
            if ($t['user_id']) DB::q("DELETE FROM users WHERE id = ? AND role = 'teacher'", [$t['user_id']]);
        }

        // --- 2. Comptes et réservations de démonstration
        DB::q("DELETE FROM users WHERE email LIKE '%@demo.cafe' OR email LIKE '%@northwind.demo' OR last_name = 'Demo'");
        DB::q("DELETE FROM companies WHERE name = 'Northwind Logistics'");
        DB::q("DELETE FROM users WHERE email IS NULL AND role = 'student' AND password_hash IS NULL");
        // Créneaux sans aucune réservation réelle : fausse disponibilité
        DB::q('DELETE FROM sessions WHERE id NOT IN (SELECT DISTINCT session_id FROM bookings)');
        DB::q("DELETE FROM contact_messages WHERE email LIKE '%@example.com'");

        // --- 3. Événements : uniquement ceux dont la date, le lieu et la capacité sont confirmés
        DB::q("DELETE FROM event_registrations WHERE event_id IN (SELECT id FROM events WHERE location = 'XY Academy Speaking Café')");
        DB::q("DELETE FROM events WHERE location = 'XY Academy Speaking Café'");

        // --- 4. Bibliothèque : les fichiers de démonstration ne sont pas des ressources réelles
        DB::q('DELETE FROM book_downloads');
        DB::q('DELETE FROM books');

        // --- 5. Abonnements masqués pendant la phase pilote
        DB::q('UPDATE membership_plans SET is_active = 0');

        // --- 6. Programmes : intitulés, formats, durées et tarifs du brief
        $programs = [
            ['conversation-groups', 'Small Group Conversation', 'Küçük Grup Konuşma',
             'Speak more in a small group guided by your trainer.', 'Eğitmeniniz rehberliğinde küçük bir grupta daha çok konuşun.',
             'A guided conversation session in a small group. Each meeting has a clear topic and gives every learner plenty of speaking time, with feedback on fluency, vocabulary and pronunciation.',
             'Küçük bir grupta, eğitmen rehberliğinde konuşma seansı. Her buluşmanın net bir konusu vardır; her katılımcıya bolca konuşma zamanı tanınır ve akıcılık, kelime bilgisi ve telaffuz üzerine geri bildirim verilir.',
             'Adults and university students', 'Yetişkinler ve üniversite öğrencileri', 60, 75, 450, 500, 'online,in_person', 5],
            ['one-to-one', 'One-to-One Coaching', 'Birebir Koçluk',
             'A private lesson built entirely around your goals.', 'Tamamen sizin hedeflerinize göre kurgulanan özel ders.',
             'A private lesson designed around your objective: everyday confidence, work situations, interviews, presentations or exam speaking practice. Available online or face-to-face.',
             'Hedefinize göre tasarlanan özel ders: günlük özgüven, iş durumları, mülakatlar, sunumlar veya sınav konuşma pratiği. Online veya yüz yüze yapılabilir.',
             'All learners', 'Tüm öğrenciler', 60, null, 1100, 1200, 'online,in_person', 1],
            ['conversation-tables', 'Conversation Tables', 'Konuşma Masaları',
             'Relaxed group speaking practice on a set topic.', 'Belirlenen bir konu üzerine rahat grup konuşma pratiği.',
             'A relaxed speaking session around a prepared topic. Lower intensity than a full lesson: the focus is on practising, listening to others and building the habit of speaking English.',
             'Önceden hazırlanmış bir konu üzerine rahat bir konuşma seansı. Tam bir derse göre daha hafif: amaç pratik yapmak, başkalarını dinlemek ve İngilizce konuşma alışkanlığı kazanmaktır.',
             'Adults and university students', 'Yetişkinler ve üniversite öğrencileri', 45, 60, 350, 400, 'online,in_person', 6],
            ['business-english', 'Business English', 'İş İngilizcesi',
             'Meetings, presentations and professional communication.', 'Toplantılar, sunumlar ve profesyonel iletişim.',
             'Practical English for the workplace: meetings, presentations, business correspondence, phone and video calls, and real workplace scenarios adapted to your sector.',
             'İş hayatı için pratik İngilizce: toplantılar, sunumlar, iş yazışmaları, telefon ve video görüşmeleri ve sektörünüze uyarlanmış gerçek iş yeri senaryoları.',
             'Professionals and companies', 'Profesyoneller ve şirketler', 60, null, 1250, null, 'online,in_person', 1],
            ['pronunciation-workshop', 'Pronunciation Workshop', 'Telaffuz Atölyesi',
             'Work on sounds, word stress, rhythm and intonation.', 'Sesler, vurgu, ritim ve tonlama üzerine çalışın.',
             'A practical workshop on the sounds, word stress, rhythm and intonation of English, with exercises you can continue on your own between sessions.',
             'İngilizcenin sesleri, kelime vurgusu, ritmi ve tonlaması üzerine pratik bir atölye; seanslar arasında tek başınıza sürdürebileceğiniz alıştırmalarla birlikte.',
             'All learners', 'Tüm öğrenciler', 45, 60, 450, 500, 'online,in_person', 5],
            ['kids-english', 'Kids English Club', 'Çocuk İngilizce Kulübü',
             'Games, stories and songs for young learners.', 'Küçük yaş grubu için oyunlar, hikâyeler ve şarkılar.',
             'A playful club for young learners: games, stories, songs and simple speaking activities that build vocabulary and confidence step by step.',
             'Küçük öğrenciler için eğlenceli bir kulüp: oyunlar, hikâyeler, şarkılar ve kelime dağarcığını ve özgüveni adım adım geliştiren basit konuşma etkinlikleri.',
             'Children', 'Çocuklar', 60, 75, 500, 650, 'online,in_person', 6],
            ['teen-english', 'Teen English Workshop', 'Genç İngilizce Atölyesi',
             'Speaking, school support and exam practice for teenagers.', 'Gençler için konuşma, okul desteği ve sınav pratiği.',
             'A workshop for teenagers combining speaking practice, school support and exam preparation, with topics chosen to keep the group engaged.',
             'Gençler için konuşma pratiği, okul desteği ve sınav hazırlığını birleştiren bir atölye; grubun ilgisini canlı tutacak konularla.',
             'Teenagers', 'Gençler', 60, 75, 500, 650, 'online,in_person', 6],
        ];
        $keep = [];
        foreach ($programs as $i => $p) {
            [$slug, $name, $nameTr, $tag, $tagTr, $desc, $descTr, $aud, $audTr, $dur, $durTo, $price, $priceTo, $formats, $cap] = $p;
            $data = [
                'name' => $name, 'name_tr' => $nameTr, 'tagline' => $tag, 'tagline_tr' => $tagTr,
                'description' => $desc, 'description_tr' => $descTr, 'audience' => $aud, 'audience_tr' => $audTr,
                'duration_min' => $dur, 'duration_to' => $durTo, 'price' => $price, 'price_to' => $priceTo,
                'formats' => $formats, 'capacity' => $cap, 'min_level' => 'A1', 'max_level' => 'C2',
                'membership_eligible' => 0, 'is_active' => 1, 'sort_order' => $i,
            ];
            // Anciens intitulés du site pilote
            $old = ['pronunciation-workshop' => 'pronunciation-lab', 'teen-english' => 'teens-english'][$slug] ?? $slug;
            $row = DB::one('SELECT id FROM programs WHERE slug = ?', [$slug]) ?: DB::one('SELECT id FROM programs WHERE slug = ?', [$old]);
            if ($row) { DB::update('programs', $data + ['slug' => $slug], 'id = ?', [$row['id']]); $keep[] = (int)$row['id']; }
            else $keep[] = DB::insert('programs', $data + ['slug' => $slug, 'category' => 'group', 'color' => 'green']);
        }
        if ($keep) DB::q('UPDATE programs SET is_active = 0 WHERE id NOT IN (' . implode(',', $keep) . ')');
        // Catégories alignées sur les sept programmes
        foreach (['conversation-groups' => 'group', 'one-to-one' => 'one_to_one', 'conversation-tables' => 'table',
                  'business-english' => 'business', 'pronunciation-workshop' => 'pronunciation',
                  'kids-english' => 'kids', 'teen-english' => 'teens'] as $slug => $cat) {
            DB::q('UPDATE programs SET category = ? WHERE slug = ?', [$cat, $slug]);
        }

        // --- 7. Réglages : repositionnement de la marque, aucune statistique inventée
        $settings = [
            'currency' => 'TRY',
            'hero_tagline' => 'Speak English with confidence.',
            'hero_subtitle' => 'Real conversation. Personal guidance. Practical English for everyday life, work and study — online or in welcoming local venues.',
            'hero_subtitle_tr' => 'Gerçek sohbet, kişisel rehberlik. Günlük yaşam, iş ve eğitim için pratik İngilizce — online veya önceden planlanan buluşma mekânlarında.',
            'address' => '', 'opening_hours' => '', 'opening_hours_tr' => '',
            'stat_learners' => '', 'stat_countries' => '', 'stat_sessions' => '',
            'trial_price' => '', 'business_from_price' => '',
            'pack_4_price' => '4200', 'pack_8_price' => '8000',
            'booking_mode' => 'request', 'cancellation_hours' => '24',
        ];
        foreach ($settings as $k => $v) {
            DB::q('INSERT INTO settings (`key`, `value`, label) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', [$k, $v, $k]);
        }
        // Réglages obsolètes (café permanent, paiement non connecté)
        DB::q("DELETE FROM settings WHERE `key` IN ('allow_onsite_payment', 'booking_hold_minutes')");
    }

    /** v6 — Demandes de cours sans créneau fixe + lieu/lien de la séance */
    private static function v6(): void
    {
        self::addColumn('sessions', 'meeting_link', 'VARCHAR(255) NULL');
        self::addColumn('sessions', 'venue', 'VARCHAR(190) NULL');
        DB::pdo()->exec("CREATE TABLE IF NOT EXISTS lesson_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            program_id INT UNSIGNED NULL,
            user_id INT UNSIGNED NULL,
            name VARCHAR(160) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(40) NULL,
            format ENUM('online','in_person') NOT NULL DEFAULT 'online',
            preferred VARCHAR(190) NULL,
            message TEXT NULL,
            status ENUM('new','contacted','scheduled','declined') NOT NULL DEFAULT 'new',
            admin_note TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_status (status),
            CONSTRAINT fk_lr_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL,
            CONSTRAINT fk_lr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        foreach ([
            'legal_company' => '', 'legal_tax' => '',
            'default_venue' => '', 'default_meeting_link' => '',
        ] as $k => $v) {
            DB::q('INSERT IGNORE INTO settings (`key`, `value`, label) VALUES (?, ?, ?)', [$k, $v, $k]);
        }
    }

    /** v7 — Suppression des coordonnées fictives (aucune donnée inventée). */
    private static function v7(): void
    {
        // Numéro de démonstration français : effacé tant qu'un vrai numéro n'est pas fourni.
        DB::q("UPDATE settings SET `value` = '' WHERE `key` = 'phone' AND `value` LIKE '+33%'");
        // Adresse e-mail de démonstration : remplacée par le domaine réel du site.
        DB::q("UPDATE settings SET `value` = 'info@xy-academy.net' WHERE `key` = 'contact_email' AND `value` LIKE '%@xyacademy.cafe'");
    }

    /**
     * v8 — Remise en place de l'équipe complète et de la bibliothèque,
     * retirées par la v5. Hatice garde le profil issu de son CV officiel.
     */
    private static function v8(): void
    {
        $team = [
            ['Julia Whitmore', 'julia', 'Julia', 'Whitmore', 'Istanbul, Türkiye', 'American', 85, 1, 'assets/img/teachers/julia-whitmore.jpg', 'Business,Negotiation,Presentations,Networking',
                'International business expert · Business English coach',
                'Julia grew up in Salt Lake City and studied languages and linguistics at the University of Utah before building a career in international business — sales, negotiations and partnerships between the US, Europe and Türkiye. Now living in Istanbul, she coaches professionals and teams on meetings, presentations, negotiations and networking in English, with the real-world reflexes only a business insider can teach.',
                'Uluslararası iş uzmanı · İş İngilizcesi koçu',
                'Salt Lake City’de büyüyen Julia, University of Utah’ta diller ve dilbilim okuduktan sonra uluslararası iş dünyasında kariyer yaptı: ABD, Avrupa ve Türkiye arasında satış, müzakere ve ortaklıklar. Şimdi İstanbul’da yaşayan Julia, profesyonellere ve ekiplere İngilizce toplantı, sunum, müzakere ve networking koçluğu yapıyor — ancak iş dünyasının içinden biri olarak öğretilebilecek gerçek reflekslerle.'],
            ['Nikolas Xynidis', 'nikolas', 'Nikolas', 'Xynidis', 'Istanbul, Türkiye', 'Canadian', 45, 2, 'assets/img/teachers/nikolas-xynidis.jpg', 'Conversation,Teens,University life,Business basics',
                'Co-founder · Conversation host · English & Business student',
                'Raised bilingual by a Canadian father, Nikolas speaks English as a native with a relaxed North-American accent. He is in the final year of his degree in English Language & International Business, which makes him the perfect host for university students, young professionals and teens: real-life topics, today’s vocabulary, zero pressure. He co-founded XY Academy with Hatice, runs our conversation tables and evening groups, and looks after the community, events and partnerships.',
                'Kurucu ortak · Sohbet sunucusu · İngilizce ve İşletme öğrencisi',
                'Kanadalı babası sayesinde iki dilli büyüyen Nikolas, rahat bir Kuzey Amerika aksanıyla İngilizceyi anadili olarak konuşuyor. İngiliz Dili ve Uluslararası İşletme bölümünün son sınıfında; bu da onu üniversite öğrencileri, genç profesyoneller ve gençler için ideal bir sunucu yapıyor: gerçek hayat konuları, güncel kelimeler, sıfır baskı. XY Academy’yi Hatice ile birlikte kurdu; sohbet masalarını ve akşam gruplarını yönetiyor, topluluk, etkinlikler ve iş birliklerinden sorumlu.'],
            ['Ethan Clarke', 'ethan', 'Ethan', 'Clarke', 'Melbourne, Australia', 'Australian', 65, 3, 'assets/img/teachers/ethan-clarke.jpg', 'Pronunciation,Public speaking,Everyday English,Travel',
                'Pronunciation & public-speaking coach',
                'A Melbourne native, Ethan trained as an actor before moving into teaching with the Cambridge CELTA and a specialism in phonetics. After five years teaching in Sydney, London and Barcelona, he settled in Istanbul, where he runs our Pronunciation Workshop: sounds, stress, rhythm and intonation — and the confidence to use them. Learners love his energy and his very practical drills.',
                'Telaffuz ve topluluk önünde konuşma koçu',
                'Melbourne doğumlu Ethan, öğretmenliğe geçmeden önce oyunculuk eğitimi aldı; Cambridge CELTA sertifikası ve fonetik uzmanlığıyla Sidney, Londra ve Barselona’da beş yıl ders verdi. Şimdi İstanbul’da yaşıyor ve Telaffuz Atölyemizi yönetiyor: sesler, vurgu, ritim ve tonlama — ve bunları kullanma özgüveni. Öğrenciler enerjisini ve son derece pratik alıştırmalarını çok seviyor.'],
        ];
        foreach ($team as [$name, $slug, $first, $last, $origin, $accent, $rate, $order, $photo, $spec, $head, $bio, $headTr, $bioTr]) {
            $data = ['display_name' => $name, 'origin' => $origin, 'accent' => $accent, 'hourly_rate' => $rate, 'sort_order' => $order,
                     'photo' => $photo, 'specialties' => $spec, 'headline' => $head, 'bio' => $bio,
                     'headline_tr' => $headTr, 'bio_tr' => $bioTr, 'is_active' => 1];
            $row = DB::one('SELECT id, user_id FROM teachers WHERE display_name = ?', [$name]);
            if ($row) { DB::update('teachers', $data, 'id = ?', [$row['id']]); continue; }
            $email = $slug . '@xyacademy.cafe';
            $uid = DB::val('SELECT id FROM users WHERE email = ?', [$email]);
            if (!$uid) $uid = DB::insert('users', ['role' => 'teacher', 'first_name' => $first, 'last_name' => $last, 'email' => $email,
                'password_hash' => password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT), 'cefr_level' => 'C2']);
            DB::insert('teachers', $data + ['user_id' => $uid]);
        }
        // Hatice reste première dans la liste
        DB::q("UPDATE teachers SET sort_order = 0 WHERE display_name = 'Hatice Söz Xynidis'");

        // Bibliothèque : réinsertion depuis database/books.json
        if (!DB::val('SELECT COUNT(*) FROM books')) {
            $file = ROOT . '/database/books.json';
            $books = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
            foreach ($books as $b) {
                DB::insert('books', [
                    'title' => $b['title'], 'author' => 'XY Academy Editorial', 'level' => $b['level'], 'category' => $b['category'],
                    'description' => 'Units: ' . implode(' · ', $b['units']) . '. Key phrases, dialogues and speaking prompts for your lessons.',
                    'file_path' => $b['file'], 'cover_color' => $b['color'], 'pages' => $b['pages'], 'is_published' => 1,
                ]);
            }
        }
    }

    /**
     * v9 — L'équipe se limite à Hatice (eğitmen) et à Nikolaos Can Xynidis,
     * présenté comme contributeur étudiant / soutien académique, non réservable.
     */
    private static function v9(): void
    {
        if (!DB::val("SELECT COUNT(*) FROM information_schema.columns
                      WHERE table_schema = DATABASE() AND table_name = 'teachers' AND column_name = 'is_bookable'")) {
            DB::q("ALTER TABLE teachers ADD COLUMN is_bookable TINYINT(1) NOT NULL DEFAULT 1 AFTER is_active");
        }

        $hatice = DB::val("SELECT id FROM teachers WHERE display_name = 'Hatice Söz Xynidis'");

        // Profils retirés : séances et rapports réattribués à Hatice, puis désactivation
        foreach (['Julia Whitmore', 'Julia Rombert', 'Ethan Clarke'] as $gone) {
            $g = DB::one('SELECT id, user_id FROM teachers WHERE display_name = ?', [$gone]);
            if (!$g) continue;
            if ($hatice) {
                DB::q('UPDATE sessions SET teacher_id = ? WHERE teacher_id = ?', [$hatice, $g['id']]);
                DB::q('UPDATE progress SET teacher_id = ? WHERE teacher_id = ?', [$hatice, $g['id']]);
            }
            DB::update('teachers', ['is_active' => 0, 'is_bookable' => 0], 'id = ?', [$g['id']]);
            if ($g['user_id']) DB::update('users', ['is_active' => 0], 'id = ?', [$g['user_id']]);
        }

        // Nikolaos : nom complet et rôle réels, aucune mention d'enseignement
        $n = DB::one("SELECT id, user_id FROM teachers WHERE display_name IN ('Nikolas Xynidis', 'Nikolaos Can Xynidis')");
        $data = [
            'display_name' => 'Nikolaos Can Xynidis',
            'origin' => 'Istanbul, Türkiye',
            'accent' => '',
            'is_active' => 1,
            'is_bookable' => 0,
            'sort_order' => 1,
            'hourly_rate' => 0,
            'photo' => 'assets/img/teachers/nikolas-xynidis.jpg',
            'specialties' => 'Academic support,Materials,Events,Community',
            'headline' => 'Student Contributor / Academic Support',
            'headline_tr' => 'Öğrenci Katkı Sağlayıcı / Akademik Destek',
            'bio' => 'Nikolaos Can Xynidis supports XY Academy as a student contributor. He helps prepare and organise learning materials, assists with the academy’s speaking events and looks after community and communication. He does not teach lessons.',
            'bio_tr' => 'Nikolaos Can Xynidis, XY Academy’ye öğrenci katkı sağlayıcı olarak destek veriyor. Öğrenme materyallerinin hazırlanmasına ve düzenlenmesine yardımcı oluyor, akademinin konuşma etkinliklerinde görev alıyor, topluluk ve iletişim işleriyle ilgileniyor. Ders vermemektedir.',
        ];
        if ($n) {
            DB::update('teachers', $data, 'id = ?', [$n['id']]);
            if ($n['user_id']) DB::update('users', ['first_name' => 'Nikolaos', 'last_name' => 'Can Xynidis'], 'id = ?', [$n['user_id']]);
        } else {
            $uid = DB::insert('users', ['role' => 'teacher', 'first_name' => 'Nikolaos', 'last_name' => 'Can Xynidis',
                'email' => 'nikolaos@xyacademy.cafe', 'password_hash' => password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT), 'cefr_level' => 'C2']);
            DB::insert('teachers', $data + ['user_id' => $uid]);
        }
        if ($hatice) DB::update('teachers', ['sort_order' => 0, 'is_bookable' => 1], 'id = ?', [$hatice]);
    }

    /** v10 — Nikolaos rejoint l'équipe pédagogique : parcours universitaire réel, réservable. */
    private static function v10(): void
    {
        $data = [
            'display_name' => 'Nikolaos Can Xynidis',
            'origin' => 'Istanbul, Türkiye',
            'accent' => '',
            'is_active' => 1,
            'is_bookable' => 1,
            'sort_order' => 1,
            'hourly_rate' => 45,
            'photo' => 'assets/img/teachers/nikolas-xynidis.jpg',
            'specialties' => 'Conversation,Teens,University life,Academic English',
            'headline' => 'Conversation host · Chemical Engineering student (English-medium), Boğaziçi University',
            'headline_tr' => 'Sohbet sunucusu · Boğaziçi Üniversitesi, Kimya Mühendisliği (İngilizce) öğrencisi',
            'bio' => 'Nikolaos Can Xynidis studies Chemical Engineering at Boğaziçi University, in the English-medium programme of the Faculty of Engineering. He grew up bilingual — his father is a foreign national — and speaks English at a near-native level. At XY Academy he hosts the conversation tables and evening groups: real-life topics, today’s vocabulary and no pressure, which makes him a natural fit for university students, young professionals and teenagers.',
            'bio_tr' => 'Nikolaos Can Xynidis, Boğaziçi Üniversitesi Mühendislik Fakültesi’nin İngilizce Kimya Mühendisliği programında okuyor. Yabancı uyruklu babası sayesinde iki dilli büyüdü ve İngilizceyi anadiline yakın bir düzeyde konuşuyor. XY Academy’de sohbet masalarını ve akşam gruplarını yönetiyor: gerçek hayat konuları, güncel kelimeler ve sıfır baskı — üniversite öğrencileri, genç profesyoneller ve gençler için ideal.',
        ];
        $n = DB::one("SELECT id FROM teachers WHERE display_name = 'Nikolaos Can Xynidis'");
        if ($n) DB::update('teachers', $data, 'id = ?', [$n['id']]);
    }

    /**
     * v11 — Cours en ligne : durée plafonnée, rappel avant la fin
     * et demande de prolongation (confirmée par l'académie, réglée hors ligne).
     */
    private static function v11(): void
    {
        $cols = array_column(DB::all("SELECT column_name AS c FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'bookings'"), 'c');
        if (!in_array('access_token', $cols, true)) {
            DB::q("ALTER TABLE bookings ADD COLUMN access_token CHAR(32) NULL AFTER admin_note");
            DB::q("ALTER TABLE bookings ADD UNIQUE KEY uniq_access_token (access_token)");
        }
        if (!in_array('extension_status', $cols, true)) {
            DB::q("ALTER TABLE bookings
                   ADD COLUMN extension_status ENUM('none','requested','confirmed','declined') NOT NULL DEFAULT 'none' AFTER access_token,
                   ADD COLUMN extension_requested_at DATETIME NULL AFTER extension_status,
                   ADD COLUMN reminder_sent_at DATETIME NULL AFTER extension_requested_at");
        }
        // Jeton d'accès pour les demandes déjà enregistrées (lien envoyé par e-mail)
        foreach (DB::all('SELECT id FROM bookings WHERE access_token IS NULL') as $b) {
            DB::update('bookings', ['access_token' => bin2hex(random_bytes(16))], 'id = ?', [$b['id']]);
        }

        foreach ([
            'online_duration_min' => '45',
            'online_duration_to' => '50',
            'extension_notice_min' => '10',
        ] as $k => $v) {
            DB::q('INSERT IGNORE INTO settings (`key`, `value`, label) VALUES (?, ?, ?)', [$k, $v, $k]);
        }
    }

    /** v12 — Sous-titre du logo réglable (le « café » n'est plus une activité). */
    private static function v12(): void
    {
        DB::q("INSERT IGNORE INTO settings (`key`, `value`, label) VALUES ('logo_subtitle', 'SPEAKING CAFÉ', 'logo_subtitle')");
    }

    /** v13 — Révision linguistique turque des contenus stockés en base. */
    private static function v13(): void
    {
        $names = [
            'conversation-groups' => 'Küçük Grup Konuşma Dersi',
            'kids-english' => 'Çocuk İngilizcesi Kulübü',
            'teen-english' => 'Gençler İçin İngilizce Atölyesi',
        ];
        foreach ($names as $slug => $tr) {
            DB::update('programs', ['name_tr' => $tr], 'slug = ?', [$slug]);
        }
        // « seans » remplacé par « ders » pour rester cohérent avec l'interface
        foreach (['description_tr', 'tagline_tr'] as $col) {
            DB::q("UPDATE programs SET `$col` = REPLACE(`$col`, 'konuşma seansı', 'konuşma dersi')");
            DB::q("UPDATE programs SET `$col` = REPLACE(`$col`, 'seanslar arasında', 'dersler arasında')");
            DB::q("UPDATE programs SET `$col` = REPLACE(`$col`, ' seansı', ' dersi')");
        }
    }

    /** v14 — Page Facebook de l'académie. */
    private static function v14(): void
    {
        DB::q("INSERT IGNORE INTO settings (`key`, `value`, label) VALUES
              ('facebook', 'https://www.facebook.com/profile.php?id=61596739498915', 'facebook')");
    }

    /** v15 — Codes de réduction et fenêtre promotionnelle d'accueil. */
    private static function v15(): void
    {
        DB::q("CREATE TABLE IF NOT EXISTS coupons (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(32) NOT NULL,
            label VARCHAR(160) NULL,
            kind ENUM('percent','amount') NOT NULL DEFAULT 'percent',
            value DECIMAL(10,2) NOT NULL DEFAULT 0,
            valid_until DATE NULL,
            max_uses SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            used SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            note TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_code (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if (!DB::val("SELECT COUNT(*) FROM information_schema.columns
                      WHERE table_schema = DATABASE() AND table_name = 'bookings' AND column_name = 'coupon_code'")) {
            DB::q("ALTER TABLE bookings ADD COLUMN coupon_code VARCHAR(32) NULL AFTER admin_note");
        }
        if (!DB::val("SELECT COUNT(*) FROM information_schema.columns
                      WHERE table_schema = DATABASE() AND table_name = 'lesson_requests' AND column_name = 'coupon_code'")) {
            DB::q("ALTER TABLE lesson_requests ADD COLUMN coupon_code VARCHAR(32) NULL AFTER message");
        }

        foreach ([
            'promo_enabled' => '0',
            'promo_title' => '', 'promo_title_tr' => '',
            'promo_text' => '', 'promo_text_tr' => '',
            'promo_code' => '', 'promo_cta' => '', 'promo_cta_url' => '',
        ] as $k => $v) {
            DB::q('INSERT IGNORE INTO settings (`key`, `value`, label) VALUES (?, ?, ?)', [$k, $v, $k]);
        }
    }

    /**
     * v16 — Opération de fin d'année prête à activer : code de réduction et
     * fenêtre d'accueil. Le code reste inactif et la fenêtre masquée tant que
     * l'académie n'a pas validé le taux et la date (admin > Réglages).
     */
    private static function v16(): void
    {
        DB::q("INSERT IGNORE INTO coupons (code, label, kind, value, valid_until, max_uses, is_active, note)
               VALUES ('YENIYIL2027', 'Yeni yıl hediyesi', 'percent', 20, '2027-01-31', 0, 0,
                       'Taux et date à valider, puis passer Active à Yes.')");

        foreach ([
            'promo_title' => 'Happy New Year!',
            'promo_title_tr' => 'Yeni yılınız kutlu olsun!',
            'promo_text' => 'Start the year speaking. Use this code when you request your lesson and we apply the discount.',
            'promo_text_tr' => 'Yeni yıla konuşarak başlayın. Ders talebinizde bu kodu kullanın, indirimi uygulayalım.',
            'promo_code' => 'YENIYIL2027',
            'promo_cta' => '',
        ] as $k => $v) {
            DB::q("UPDATE settings SET `value` = ? WHERE `key` = ? AND (`value` = '' OR `value` IS NULL)", [$v, $k]);
        }
    }

    /**
     * v17 — Tarifs alignés sur le marché d'Istanbul (décembre 2026 : cours
     * particulier 690–1 620 ₺/h chez un enseignant indépendant, 950–2 300 ₺
     * en école de langues). Chaque prix n'est repris que s'il est encore à la
     * valeur de lancement : un prix déjà ajusté par l'académie est conservé.
     */
    private static function v17(): void
    {
        //  slug => [ancien from, ancien to, nouveau from, nouveau to]
        $grid = [
            'one-to-one'             => [1100, 1200, 1300, 1600],
            'business-english'       => [1250, null, 1600, 1900],
            'conversation-groups'    => [450, 500, 500, 650],
            'conversation-tables'    => [350, 400, 400, 500],
            'pronunciation-workshop' => [450, 500, 550, 700],
            'kids-english'           => [500, 650, 550, 700],
            'teen-english'           => [500, 650, 600, 750],
        ];
        foreach ($grid as $slug => [$oldFrom, $oldTo, $newFrom, $newTo]) {
            $p = DB::one('SELECT id, price, price_to FROM programs WHERE slug = ?', [$slug]);
            if (!$p) continue;
            if ((int)$p['price'] !== $oldFrom) continue;                       // prix déjà revu
            if ($oldTo !== null && (int)$p['price_to'] !== $oldTo) continue;
            DB::update('programs', ['price' => $newFrom, 'price_to' => $newTo], 'id = ?', [$p['id']]);
        }
        // Forfaits en ligne : tarif birebir moins une remise de volume
        DB::q("UPDATE settings SET `value` = '4800' WHERE `key` = 'pack_4_price' AND `value` = '4200'");
        DB::q("UPDATE settings SET `value` = '9200' WHERE `key` = 'pack_8_price' AND `value` = '8000'");
    }

    /** v18 — Rozet de certification de l'hébergeur (Turkticaret). */
    private static function v18(): void
    {
        DB::q("INSERT IGNORE INTO settings (`key`, `value`, label) VALUES
              ('trust_badge', 'cd8e3c149adf7f8a8576b8510fc757bd', 'trust_badge')");
    }

    /** v19 — Codes de vérification des moteurs de recherche. */
    private static function v19(): void
    {
        foreach (['google_verification', 'bing_verification'] as $k) {
            DB::q('INSERT IGNORE INTO settings (`key`, `value`, label) VALUES (?, ?, ?)', [$k, '', $k]);
        }
    }

    /** v20 — Nikolaos : certificats TOEFL et IELTS ajoutés à son profil. */
    private static function v20(): void
    {
        $n = DB::one("SELECT id FROM teachers WHERE display_name = 'Nikolaos Can Xynidis'");
        if (!$n) return;
        DB::update('teachers', [
            'specialties' => 'Conversation,Teens,University life,Academic English,TOEFL,IELTS',
            'headline' => 'Conversation host · TOEFL and IELTS certified · Chemical Engineering student (English-medium), Boğaziçi University',
            'headline_tr' => 'Sohbet sunucusu · TOEFL ve IELTS sertifikalı · Boğaziçi Üniversitesi, Kimya Mühendisliği (İngilizce) öğrencisi',
            'bio' => 'Nikolaos Can Xynidis studies Chemical Engineering at Boğaziçi University, in the English-medium programme of the Faculty of Engineering, and holds TOEFL and IELTS certificates. He grew up bilingual — his father is a foreign national — and speaks English at a near-native level. At XY Academy he hosts the conversation tables and evening groups: real-life topics, today’s vocabulary and no pressure, which makes him a natural fit for university students, young professionals and teenagers.',
            'bio_tr' => 'Nikolaos Can Xynidis, Boğaziçi Üniversitesi Mühendislik Fakültesi’nin İngilizce Kimya Mühendisliği programında okuyor; TOEFL ve IELTS sertifikalarına sahip. Yabancı uyruklu babası sayesinde iki dilli büyüdü ve İngilizceyi anadiline yakın bir düzeyde konuşuyor. XY Academy’de sohbet masalarını ve akşam gruplarını yönetiyor: gerçek hayat konuları, güncel kelimeler ve sıfır baskı — üniversite öğrencileri, genç profesyoneller ve gençler için ideal.',
        ], 'id = ?', [$n['id']]);
    }

    /** v21 — Baseline du logo réglable (vide = masquée). */
    private static function v21(): void
    {
        DB::q("INSERT IGNORE INTO settings (`key`, `value`, label) VALUES
              ('logo_baseline', 'ENGAGE  |  LEARN  |  CONNECT', 'logo_baseline')");
    }

    /** v22 — Titres de la bibliothèque : plus de référence au café. */
    private static function v22(): void
    {
        DB::q("UPDATE books SET title = 'First Words in English' WHERE title = 'First Words at the Café'");
        DB::q("UPDATE books SET title = 'Essays and Opinions' WHERE title = 'Essays from the Café Table'");
        DB::q("UPDATE books SET description = REPLACE(description, 'café dialogues', 'dialogues')");
        DB::q("UPDATE books SET description = REPLACE(description, 'to bring to your table', 'to use in your lessons')");
    }

    /** v23 — Jeton du rozet posé même si la ligne existait déjà, vide. */
    private static function v23(): void
    {
        DB::q("UPDATE settings SET `value` = 'cd8e3c149adf7f8a8576b8510fc757bd'
               WHERE `key` = 'trust_badge' AND (`value` = '' OR `value` IS NULL)");
    }

    /**
     * v24 — Nouveau programme : club d'anglais après l'école (16 h–19 h).
     * Deux formules, avec ou sans ramassage à l'école ; la demande porte donc
     * deux informations supplémentaires : le choix du service et l'école.
     */
    private static function v24(): void
    {
        foreach ([
            'transport' => "TINYINT(1) NOT NULL DEFAULT 0 AFTER format",
            'school' => "VARCHAR(160) NULL AFTER transport",
        ] as $col => $def) {
            if (!DB::one("SELECT 1 FROM information_schema.columns
                          WHERE table_schema = DATABASE() AND table_name = 'lesson_requests' AND column_name = ?", [$col])) {
                DB::q("ALTER TABLE lesson_requests ADD COLUMN `$col` $def");
            }
        }

        $data = [
            'name' => 'After-School English Club',
            'name_tr' => 'Okul Sonrası İngilizce Kulübü',
            'tagline' => 'Homework, games and real English from 16:00 to 19:00',
            'tagline_tr' => 'Ödev, oyun ve gerçek İngilizce — 16.00–19.00',
            'description' => 'A supervised after-school club held entirely in English, every weekday from 16:00 to 19:00, in groups of two to four children. The afternoon starts with homework and support on the school English programme, continues with guided speaking practice, and ends with games played only in English. Two options: we collect your child from school, or you drop them off and collect them at 19:00.',
            'description_tr' => 'Hafta içi her gün 16.00–19.00 arasında, iki ila dört çocuktan oluşan gruplarla tamamen İngilizce yürütülen gözetimli okul sonrası kulüp. Önce ödevler ve okuldaki İngilizce programına destek, ardından rehberli konuşma pratiği, son bölümde ise yalnızca İngilizce oynanan oyunlar. İki seçenek: çocuğunuzu okuldan biz alırız ya da siz bırakır ve 19.00’da teslim alırsınız.',
            'audience' => 'Primary school children up to 12',
            'audience_tr' => '12 yaşına kadar ilkokul öğrencileri',
            'duration_min' => 180, 'duration_to' => 180,
            'price' => 1500, 'price_to' => 2000,
            'formats' => 'in_person', 'capacity' => 4,
            'category' => 'kids', 'color' => 'amber',
            'min_level' => 'A1', 'max_level' => 'B1',
            'membership_eligible' => 0, 'is_active' => 1, 'sort_order' => 7,
        ];
        if ($row = DB::one("SELECT id FROM programs WHERE slug = 'after-school'")) {
            DB::update('programs', $data, 'id = ?', [$row['id']]);
        } else {
            DB::insert('programs', $data + ['slug' => 'after-school']);
        }
    }

    /**
     * v25 — Club de jour : créneau 13 h–16 h, pour qui a ses après-midi libres.
     * Anglais du voyage, conversation avec des étrangers et remise à niveau.
     */
    private static function v25(): void
    {
        $data = [
            'name' => 'Daytime English Club',
            'name_tr' => 'Gündüz İngilizce Kulübü',
            'tagline' => 'Travel, conversation and practice from 13:00 to 16:00',
            'tagline_tr' => 'Seyahat, sohbet ve pratik — hafta içi 13.00–16.00',
            'description' => 'English in small groups on weekday afternoons, between 13:00 and 16:00, for anyone whose free hours fall during the day. The club is built around three things: travel English — airport, hotel, restaurant, shopping, asking your way — relaxed conversation with people from other countries, and refreshing the English you already have. No grammar drills: you learn it by speaking it. Online or face-to-face, whichever suits your afternoon.',
            'description_tr' => 'Gündüz saatleri müsait olanlar için hafta içi 13.00–16.00 arasında küçük gruplarla İngilizce. Kulüp üç şey üzerine kurulu: seyahat İngilizcesi — havalimanı, otel, restoran, alışveriş, yol sorma —, başka ülkelerden insanlarla rahat sohbet ve mevcut İngilizcenizi tazeleyip geliştirmek. Dilbilgisi kuralları ezberletilmez; konuşarak öğrenirsiniz. Öğleden sonranıza göre online ya da yüz yüze katılabilirsiniz.',
            'audience' => 'Women at home and adults free during the day',
            'audience_tr' => 'Ev hanımları ve gündüzleri müsait olan yetişkinler',
            'duration_min' => 90, 'duration_to' => 90,
            'price' => 700, 'price_to' => 900,
            'formats' => 'online,in_person', 'capacity' => 6,
            'category' => 'group', 'color' => 'green',
            'min_level' => 'A1', 'max_level' => 'B2',
            'membership_eligible' => 1, 'is_active' => 1, 'sort_order' => 8,
        ];
        if ($row = DB::one("SELECT id FROM programs WHERE slug = 'daytime-club'")) {
            DB::update('programs', $data, 'id = ?', [$row['id']]);
        } else {
            DB::insert('programs', $data + ['slug' => 'daytime-club']);
        }
    }
    /**
     * v26 — Club senior : créneau 11 h–15 h, groupes de cinq à six,
     * tarif réduit de moitié pour les plus de soixante ans.
     */
    private static function v26(): void
    {
        $data = [
            'name' => 'Senior English Club',
            'name_tr' => 'Senior İngilizce Kulübü',
            'tagline' => 'Unhurried English from 11:00 to 15:00 — half price',
            'tagline_tr' => 'Acelesiz İngilizce — 11.00–15.00 · %50 indirimli',
            'description' => 'An unhurried club for older learners, on weekdays between 11:00 and 15:00, in groups of five to six. The pace is calm, every voice gets its turn, and nothing is rushed: we read a little, talk a lot, and come back to whatever needs repeating. Travel English, conversation with the grandchildren, films and books, keeping the mind busy. Half price throughout, online or face-to-face.',
            'description_tr' => 'Daha olgun öğrenciler için acelesi olmayan bir kulüp: hafta içi 11.00–15.00 arasında, beş ila altı kişilik gruplarla. Temponun yavaş olduğu, herkesin söz sırasının geldiği, hiçbir şeyin aceleye getirilmediği bir ortam; biraz okuruz, çok konuşuruz ve tekrar gerektiren her konuya yeniden döneriz. Seyahat İngilizcesi, torunlarla sohbet, filmler ve kitaplar, zihni diri tutmak. Tüm seanslarda %50 indirim; online ya da yüz yüze.',
            'audience' => 'Learners aged 60 and over',
            'audience_tr' => '60 yaş ve üzeri öğrenciler',
            'duration_min' => 90, 'duration_to' => 90,
            'price' => 350, 'price_to' => 450,
            'formats' => 'online,in_person', 'capacity' => 6,
            'category' => 'group', 'color' => 'espresso',
            'min_level' => 'A1', 'max_level' => 'B2',
            'membership_eligible' => 1, 'is_active' => 1, 'sort_order' => 9,
        ];
        if ($row = DB::one("SELECT id FROM programs WHERE slug = 'senior-club'")) {
            DB::update('programs', $data, 'id = ?', [$row['id']]);
        } else {
            DB::insert('programs', $data + ['slug' => 'senior-club']);
        }
    }

    /**
     * v27 — Demandes de devis (« teklif ») : un particulier, un groupe,
     * une école ou une entreprise décrit son besoin, l'académie chiffre.
     */
    private static function v27(): void
    {
        DB::q("CREATE TABLE IF NOT EXISTS quote_requests (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(40) NULL,
            org VARCHAR(160) NULL,
            audience ENUM('individual','group','company','school') NOT NULL DEFAULT 'individual',
            program_id INT UNSIGNED NULL,
            people SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            format ENUM('online','in_person','either') NOT NULL DEFAULT 'either',
            frequency VARCHAR(60) NULL,
            starts VARCHAR(60) NULL,
            message TEXT NULL,
            coupon_code VARCHAR(32) NULL,
            quoted_amount DECIMAL(10,2) NULL,
            status ENUM('new','quoted','won','lost') NOT NULL DEFAULT 'new',
            admin_note TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    /** v28 — Fenêtre d'accueil annonçant le prochain événement programmé. */
    private static function v28(): void
    {
        DB::q("INSERT INTO settings (`key`, `value`, label) VALUES ('event_popup', '1', 'Next event popup')
               ON DUPLICATE KEY UPDATE `key` = `key`");
    }

    /**
     * v29 — Rappels avant un événement, et lien d'annulation.
     *
     * Le jeton d'annulation vit sur l'inscription : il ouvre une page qui
     * libère la place sans mot de passe, depuis n'importe quel e-mail reçu.
     * La table des rappels note ce qui est déjà parti, pour qu'un cron qui
     * repasse — ou deux qui se croisent — n'envoie jamais deux fois le même.
     */
    private static function v29(): void
    {
        self::addColumn('event_registrations', 'cancel_token', 'VARCHAR(64) NULL');
        $idx = DB::val("SELECT COUNT(*) FROM information_schema.STATISTICS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'event_registrations'
                           AND INDEX_NAME = 'idx_cancel_token'");
        if (!$idx) DB::pdo()->exec('ALTER TABLE event_registrations ADD UNIQUE KEY idx_cancel_token (cancel_token)');

        // Les inscriptions deja prises recoivent leur jeton : sans lui, leurs
        // rappels partiraient sans lien pour se desinscrire.
        foreach (DB::all('SELECT id FROM event_registrations WHERE cancel_token IS NULL') as $r) {
            DB::update('event_registrations', ['cancel_token' => bin2hex(random_bytes(16))], 'id = ?', [$r['id']]);
        }

        DB::q("CREATE TABLE IF NOT EXISTS event_reminders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            registration_id INT UNSIGNED NOT NULL,
            kind VARCHAR(8) NOT NULL,
            sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_once (registration_id, kind)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Cle du cron : elle protege l'adresse qui declenche les rappels.
        DB::q("INSERT INTO settings (`key`, `value`, label) VALUES ('cron_key', ?, 'Reminder cron key')
               ON DUPLICATE KEY UPDATE `key` = `key`", [bin2hex(random_bytes(12))]);
    }

    /**
     * v30 — Lien de visioconference sur un evenement.
     *
     * Les cours en avaient deja un ; les evenements n'avaient que le lieu, si
     * bien qu'un atelier en ligne n'avait aucun moyen d'etre rejoint.
     */
    private static function v30(): void
    {
        self::addColumn('events', 'meeting_link', 'VARCHAR(255) NULL');
    }

    /**
     * v31 — Salle de l'evenement, sur le site.
     *
     * Les inscrits entrent par leur lien personnel : ecran d'attente, flux
     * video encastre, discussion et demandes de parole. Tout se passe sur
     * xy-academy.net, sans marque exterieure et sans compte a creer.
     */
    private static function v31(): void
    {
        self::addColumn('events', 'room_enabled', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumn('events', 'room_notice', 'VARCHAR(190) NULL');
        self::addColumn('events', 'room_notice_tr', 'VARCHAR(190) NULL');

        DB::q("CREATE TABLE IF NOT EXISTS event_chat (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            registration_id INT UNSIGNED NULL,
            name VARCHAR(80) NOT NULL,
            body VARCHAR(500) NOT NULL,
            is_staff TINYINT(1) NOT NULL DEFAULT 0,
            is_hidden TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_event (event_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Une ligne par personne presente : le compteur se lit en comptant
        // celles vues dans la derniere minute, sans rien conserver ensuite.
        DB::q("CREATE TABLE IF NOT EXISTS event_presence (
            event_id INT UNSIGNED NOT NULL,
            registration_id INT UNSIGNED NOT NULL,
            name VARCHAR(80) NOT NULL,
            hand_raised TINYINT(1) NOT NULL DEFAULT 0,
            last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (event_id, registration_id),
            KEY idx_seen (event_id, last_seen)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /** Diapositives de la salle : l'academie montre ses pages et sa camera ensemble. */
    private static function v32(): void
    {
        // La page affichee en ce moment. Zero = aucune : seule la video est vue.
        self::addColumn('events', 'slide_current', 'INT UNSIGNED NOT NULL DEFAULT 0');

        DB::q("CREATE TABLE IF NOT EXISTS event_slides (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            position INT UNSIGNED NOT NULL DEFAULT 0,
            image VARCHAR(190) NOT NULL,
            caption VARCHAR(190) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_event (event_id, position)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}
