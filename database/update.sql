-- For a TCRIC website that is already online. Import in phpMyAdmin.
-- It keeps your other content, and importing it twice does no harm.
SET NAMES utf8mb4;

-- 1. Special dates (Christmas, seminars, cancelled services)
CREATE TABLE IF NOT EXISTS special_services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('extra','instead','change','cancel') NOT NULL DEFAULT 'extra' COMMENT 'What happens to the normal timetable on these dates',
  service_id INT UNSIGNED NULL COMMENT 'For change and cancel. Empty = all services',
  name_en VARCHAR(120) NOT NULL,
  name_sw VARCHAR(120) NOT NULL DEFAULT '',
  date_from DATE NOT NULL,
  date_to DATE NULL COMMENT 'Empty = one day',
  start_time TIME NULL,
  end_time TIME NULL COMMENT 'Earlier than the start = ends after midnight',
  note_en TEXT NULL,
  note_sw TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_special_dates (is_active, date_from, date_to),
  CONSTRAINT fk_special_service FOREIGN KEY (service_id) REFERENCES services_timetable (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO special_services (kind, name_en, name_sw, date_from, start_time, end_time)
SELECT 'instead', 'Christmas Service', 'Ibada ya Krismasi', '2026-12-25', '08:00:00', '10:00:00' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM special_services WHERE date_from = '2026-12-25');

-- 2. The church's own place on the map, unless you already changed it
UPDATE settings SET svalue = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1980!2d39.2680164!3d-6.7694263!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x185c4d7542d11e3d%3A0x3028f9cd8a5aa7ba!2sTHE%20CITY%20OF%20REFUGE%20INTERNATIONAL%20CHURCH%20(TCRIC)!5e0!3m2!1sen!2stz'
WHERE skey = 'map_embed' AND svalue LIKE '%CCBRT%';
UPDATE settings SET svalue = 'https://www.google.com/maps/search/?api=1&query=The+City+of+Refuge+International+Church+(TCRIC)+67J9%2B566+Dar+es+Salaam'
WHERE skey = 'map_link' AND svalue LIKE '%CCBRT%';

-- 3. What we believe / Tunachokiamini, unless it is already there
UPDATE pages SET title_sw = 'Tunachokiamini',
  body_en = '<p>We firmly believe that the Bible is the guide for our faith and conduct in our Christian life. This statement is the basis of our fellowship (1 Cor. 1:10; Acts 2:42). The confession of our faith is built on these sixteen (16) foundations:</p><h3>Foundation 1: The Inspired Scriptures</h3><p>We believe that all the Scriptures of the Old Testament and the New Testament are truly inspired by God and are God''s revelation to mankind, the final authority of faith (2 Tim. 3:15-17; 1 Thess. 2:13; 2 Pet. 1:2).</p><h3>Foundation 2: The One Living and True God</h3><p>We believe that the one and only living and true God has revealed Himself as the eternal “I AM”, the Creator of heaven and earth and the Redeemer of the world and of mankind. He has further revealed Himself in relationship and fellowship as Father, Son and Holy Spirit (Deut. 6:4; Isa. 43:10,11; Matt. 28:19; Luke 3:22).</p><h3>Foundation 3: The Deity of the Lord Jesus</h3><p>We believe that the Lord Jesus Christ is the Son of God and has all the attributes of deity (John 1:1; 8:58; Isa. 9:6; 1 John 5:20). The Scriptures declare:</p><ol><li>His virgin birth (Matt. 1:23; Luke 1:31-35).</li><li>His sinless life (Heb. 7:26; 1 Pet. 2:22).</li><li>His miracles (Acts 2:22; 10:38).</li><li>His atoning work on the cross (1 Cor. 15:3; 2 Cor. 5:21).</li><li>His bodily resurrection from the dead (Matt. 28:6; Luke 24:39; 1 Cor. 15:4).</li><li>His exaltation to the right hand of God (Acts 1:9, 11; 2:33; Phil. 2:9-11; Heb. 1:3).</li></ol><h3>Foundation 4: The Fall of Man</h3><p>We believe that man was created in the image of God, good and upright, for God said: “Let us make man in our image, after our likeness”. Yet man, by his own willing disobedience, fell, and so brought on himself not only physical death but also spiritual death, which is separation from God (Gen. 1:26, 27; 2:17; 3:6; Rom. 5:12-19).</p><h3>Foundation 5: The Salvation of Man</h3><p>We believe that man''s only hope of redemption is through the shed blood of Jesus Christ, the Son of God.</p><p><strong>Conditions of salvation:</strong> We believe that salvation is received through repentance toward God and faith in the Lord Jesus Christ. Through the washing of renewal and new birth by the Holy Spirit, being justified by grace through faith, man becomes an heir of God according to the hope of eternal life (Luke 24:47; John 3:3; Rom. 10:13-15; Eph. 2:8; Titus 2:11; 3:5-17).</p><p><strong>Evidence of salvation:</strong> We believe that the inward evidence of salvation is the direct witness of the Holy Spirit (Rom. 8:16). The outward evidence to all people is righteousness and true holiness (Eph. 4:24; Titus 2:12).</p><h3>Foundation 6: The Ordinances of the Church</h3><p><strong>Baptism in water:</strong> We believe that the ordinance of baptism by immersion is given in the Scriptures. All who repent and believe in Christ as Saviour and Lord may be baptised. In this way they declare to the world that they have died with Christ and have also been raised with Him to walk in newness of life (Matt. 28:19; Mark 16:6; Acts 10:47, 48; Rom. 6:4).</p><p><strong>Holy Communion:</strong> We believe that the Lord''s Supper, made up of bread and the fruit of the vine, is a symbol that expresses our sharing in the divine nature of our Lord Jesus Christ (2 Pet. 1:4). It is a memorial of His suffering and death (1 Cor. 11:26), and is required of all believers until He comes.</p><h3>Foundation 7: The Baptism of the Holy Spirit</h3><p>We believe that all believers are entitled to seek, and should seek, the promise of the Father, that is, the baptism of the Holy Spirit, according to the command of our Lord Jesus Christ. This was the normal experience of all in the early Christian church. With this baptism comes power from on high for a life of service, and the giving of gifts and their use in ministry (Luke 24:49; Acts 1:4, 8; 1 Cor. 12:1-31).</p><p>This experience is quite distinct from the experience of the new birth, though in keeping with it (Acts 8:12-17; 10:44-46; 11:14-16; 15:7-9). With the baptism in the Holy Spirit come other experiences, such as being filled to overflowing with the Holy Spirit (Acts 2:43; Heb. 12:28), a deeper devotion to God and dedication to His work (Acts 2:42), and a more active love for Christ, for His Word and for the lost (Mark 16:20).</p><h3>Foundation 8: The Evidence of the Baptism in the Holy Spirit</h3><p>We believe that the baptism of believers in the Holy Spirit is witnessed by the outward physical sign of speaking in other tongues as the Spirit of God gives them utterance (Acts 2:4). This speaking in tongues is the same as the gift of various kinds of tongues (1 Cor. 12:4-10, 28), though it differs in purpose and use.</p><h3>Foundation 9: Sanctification</h3><p>We believe that sanctification is an act of being separated from what is evil and of dedicating oneself to God (Rom. 12:1, 2; 1 Thess. 5:23; Heb. 13:12). The Scriptures teach us about a life of holiness, without which no one will see God (Heb. 12:12-14). By the power of the Holy Spirit we are able to obey the command: “Be holy, as I am holy” (1 Pet. 1:15, 16).</p><p>Sanctification becomes real in the believer by recognising and understanding their identification with Christ in His death and resurrection, by faith counting themselves always to be in that union, and by continually yielding every part of the body to the rule of the Holy Spirit (Rom. 6:1-11, 13; 8:12, 13; Gal. 2:20; Phil. 2:12, 13; 1 Pet. 1:15).</p><h3>Foundation 10: The Church</h3><p>We believe that the Church is the body of Christ, the dwelling place of God through the Spirit, with divine appointments for the fulfilment of its great task. Every believer born of the Spirit is an essential part of the Church, which is the assembly of the firstborn whose names are written in heaven (Eph. 1:22, 23; 2:22; Heb. 12:23).</p><h3>Foundation 11: The Ministry</h3><p>We believe that the divine ministry and the service ordered by the Scriptures were given by our Lord for five purposes:</p><ol><li>Witnessing to the world (Mark 16:15);</li><li>Building up the body of Christ (Eph. 4:11-13);</li><li>Worship (John 4:23-24);</li><li>Service (1 Cor. 12; Rom. 12);</li><li>Fellowship (Acts 2:42-46).</li></ol><h3>Foundation 12: Divine Healing</h3><p>We believe that divine healing is an essential part of the gospel. Deliverance from sickness and from every kind of bondage is the right of everyone who believes (Isa. 53:4, 5; Matt. 8:16, 17; James 5:14-16).</p><h3>Foundation 13: The Blessed Hope</h3><p>We believe that the resurrection of those who have fallen asleep in Christ, and their being caught up together with those who are alive and remain until the coming of the Lord, is the blessed and great hope of the Church (1 Thess. 4:16, 17; Rom. 8:23; Titus 2:13; 1 Cor. 15:51, 52).</p><h3>Foundation 14: The Thousand-Year Reign of Christ</h3><p>We believe that the second coming of Christ includes the catching up of the saints, which is the blessed hope, followed by the visible return of Christ with His saints to reign here on earth for one thousand years (Zech. 14:5; Matt. 24:27, 30; Rev. 1:7; 19:11-14; 20:1-6). This thousand-year reign will bring salvation to Israel as a nation (Ezek. 37:21, 22; Zeph. 3:19; Ps. 72:3-8; Mic. 4:3, 4).</p><h3>Foundation 15: The Final Judgement</h3><p>We believe that there will be a final judgement in which the wicked dead will be raised and judged according to their works. Whoever is not found written in the Book of Life, together with Satan and his angels, the beast and the false prophet, will be cast into everlasting punishment in the lake that burns with fire and brimstone, which is the second death (Matt. 25:46; Mark 9:43-48; Rev. 19:20; 20:11-15; 21:8).</p><h3>Foundation 16: The New Heavens and the New Earth</h3><p>According to His promise, we look for new heavens and a new earth in which righteousness dwells (2 Pet. 3:13; Rev. 21 and 22).</p>',
  body_sw = '<p>Tunaamini kwa dhati kuwa Biblia ndio Mwongozo wa Imani yetu na matendo katika maisha yetu ya Kikristo. Tamko hili ndilo msingi wa ushirika wetu (1Kor. 1:10; Mdo. 2:42). Ukiri wa Imani yetu umejengwa katika misingi kumi na sita (16) ifuatayo:</p><h3>Msingi wa 1: Maandiko Yaliyovuviwa</h3><p>Tunaamini kwamba Maandiko yote ya Agano la Kale na yale ya Agano Jipya yamevuviwa kihalisi na Mungu na ni Ufunuo wa Mungu kwa mwanadamu, ni mamlaka ya mwisho ya imani (2Tim. 3:15-17; 1The. 2:13; 2Pet. 1:2).</p><h3>Msingi wa 2: Mungu Mmoja aliye Hai na wa Kweli</h3><p>Tunaamini kwamba Mungu mmoja tu aliye hai na wa kweli amekwisha kujifunua mwenyewe kama “MIMI NIKO” wa milele, muumbaji wa mbingu na nchi na Mkombozi wa Ulimwengu na Wanadamu. Yeye pia amejifunua zaidi kama mwenye kufuata mwenendo na ushirikiano na uhusiano katika Baba, Mwana na Roho Mtakatifu (Kumb. 6:4; Isa. 43:10,11; Mat. 28:19; Lk. 3:22).</p><h3>Msingi wa 3: Uungu wa Bwana Yesu</h3><p>Tunaamini kwamba Bwana Yesu Kristo ni Mwana wa Mungu na ana sifa zote za Uungu (Yoh. 1:1; 8:58; Isa. 9:6; 1Yoh. 5:20). Maandiko yanatangaza:</p><ol><li>Kuzaliwa kwake na bikira (Mt. 1:23; Lk. 1:31-35).</li><li>Maisha yake yasiyo na dhambi (Ebr. 7:26; 1Pet. 2:22).</li><li>Miujiza yake (Mdo. 2:22, 10:38).</li><li>Kazi yake ya malipizi juu ya msalaba (1Kor. 15:3, 2Kor. 5:21).</li><li>Ufufuo wake kimwili kutoka katika wafu (Mt. 28:6; Lk. 24:39, 1Kor. 15:4).</li><li>Kutukuzwa kwake kwenye mkono wa kuume wa Mungu (Mdo. 1:9; 11; 2:33; Fil. 2:9-11; Ebr. 1:3).</li></ol><h3>Msingi wa 4: Anguko la Mwanadamu</h3><p>Tunaamini kwamba mwanadamu aliumbwa kwa mfano wa Mungu akiwa mzuri na mwema, maana Mungu alisema: “Na tufanye mtu kwa mfano wetu, kwa sura yetu”. Hata hivyo mwanadamu kwa uasi wa hiari yake mwenyewe alianguka na kwa njia hiyo akajiletea mauti siyo ya kimwili tu, bali pia mauti ya kiroho ambayo ni kutengwa na Mungu (Mwa. 1:26, 27; 2:17; 3:6; Rum. 5:12-19).</p><h3>Msingi wa 5: Wokovu wa Mwanadamu</h3><p>Tunaamini kwamba tumaini la pekee la mwanadamu la ukombozi ni kwa njia ya damu ya Yesu Kristo, mwana wa Mungu iliyomwagika.</p><p><strong>Masharti ya Wokovu:</strong> Tunaamini kwamba wokovu hupatikana kwa njia ya toba mbele za Mungu na imani kwa Bwana Yesu Kristo. Kwa kuoshwa kwa kufanywa upya na kuzaliwa mara ya pili kwa njia ya Roho Mtakatifu, kuhesabiwa haki kwa neema kwa njia ya imani, mwanadamu hufanyika mrithi wa Mungu kulingana na tumaini la uzima wa milele (Lk. 24:47; Yoh. 3:3; Rum. 10:13-15; Efe. 2:8; Tito 2:11; 3:5-17).</p><p><strong>Ushahidi wa Wokovu:</strong> Tunaamini kwamba ushahidi wa wokovu ulio wa ndani ni ushuhuda wa moja kwa moja wa Roho Mtakatifu (Rum. 8:16). Ushahidi wa nje kwa watu wote ni ya haki na utakatifu wa kweli (Efe. 4:24; Tito 2:12).</p><h3>Msingi wa 6: Maagizo ya Kanisa</h3><p><strong>Ubatizo katika Maji Mengi:</strong> Tunaamini juu ya agizo la ubatizo wa kuzamisha linatolewa katika Maandiko. Wote wanaotubu na kumwamini Kristo kama Mwokozi na Bwana wanaweza kubatizwa. Kwa njia hiyo, wanautangazia ulimwengu kwamba wao wamekufa pamoja na Kristo na pia kwamba wao wamefufuliwa pamoja naye ili kuenenda katika upya wa uzima (Mt. 28:19, Mk. 16:6; Mdo. 10:47, 48; Rum. 6:4).</p><p><strong>Ushirika Mtakatifu:</strong> Tunaamini juu ya meza ya Bwana ambayo ina mkate na matunda ya mzabibu ni mfano wa kuelezea ushirika wetu wa asili ya ki-Mungu na Bwana wetu Yesu Kristo (2Pet. 1:4). Ni kumbukumbu ya mateso yake na kifo chake (1Kor. 11:26) na ni sharti kwa waamini wote hata ajapo.</p><h3>Msingi wa 7: Ubatizo wa Roho Mtakatifu</h3><p>Tunaamini kwamba waamini wote wanatakiwa na wanayo haki ya kutafuta ahadi ya baba, yaani ubatizo wa Roho Mtakatifu, kulingana na agizo la Bwana wetu Yesu Kristo. Huu ulikuwa ni ujuzi wa kawaida kwa wote waliokuwemo katika kanisa la mwanzo la Kikristo. Pamoja na huo ubatizo huja uwezo kutoka kule juu kwa ajili ya maisha ya utumishi, na kutolewa kwa karama pamoja na matumizi yake katika huduma (Lk. 24:49; Mdo. 1:4; 8; 1Kor. 12:1-31).</p><p>Ujuzi huu ni tofauti kabisa ingawa unalingana na ujuzi wa kuzaliwa upya (Mdo. 8:12-17; 10:44-46; 11:14-16; 15:7-9). Pamoja na ujuzi huo wa ubatizo katika Roho Mtakatifu kunakuja ujuzi mwingine kama kujazwa mpaka kufurika kwa Roho Mtakatifu (Mdo. 2:43, Ebr. 12:28), kujitoa kwa hali ya juu kwa ajili ya Mungu na kujiweka wakfu kwa ajili ya kazi yake (Mdo. 2:42), pamoja na upendo wenye vitendo zaidi kwa Kristo na kwa Neno lake na kwa wanaopotea (Mk. 16:20).</p><h3>Msingi wa 8: Ushahidi wa Ubatizo katika Roho Mtakatifu</h3><p>Tunaamini kwamba ubatizo wa waamini katika Roho Mtakatifu unashuhudiwa kwa ishara ya nje iliyo ya kimwili ya kunena kwa lugha nyingine kama Roho wa Mungu anavyowajalia hao kutamka (Mdo. 2:4). Huku kusema kwa lugha ni sawa sawa na ile karama ya aina za lugha (1Kor. 12:4-10,28) ingawa ni tofauti katika makusudi na matumizi.</p><h3>Msingi wa 9: Utakaso</h3><p>Tunaamini kwamba utakaso ni tendo la kutengwa na kile kilicho kiovu na kujiweka wakfu kwa ajili ya Mungu (Rum. 12:1,2; 1Thes. 5:23; Ebr. 13:12). Maandiko yanatufundisha juu ya maisha ya utakatifu ambao pasipo huo hakuna mtu atakayemwona Mungu (Ebr. 12:12-14). Kwa uwezo wa Roho Mtakatifu sisi tunao uwezo wa kutii amri ile: “Iweni watakatifu kama mimi nami nilivyo Mtakatifu” (1Pet. 1:15,16).</p><p>Utakaso huwa halisi katika mwamini kwa kugundua na kufahamu utambulisho wake na Kristo katika kifo chake na kufufuka kwake, na kwa imani akijihesabia kila mara kwamba yumo katika muungano huo, na kwa kutoa kila kiungo kila mara kwa utawala wa Roho Mtakatifu (Rum. 6:1-11; 13; 8:12; 13; Gal. 2:20; Filp. 2:12; 13; 1Pet. 1:15).</p><h3>Msingi wa 10: Kanisa</h3><p>Tunaamini kwamba kanisa ni mwili wa Kristo, makao ya Mungu kwa njia ya Roho, lenye vyeo vya ki-Mungu kwa ajili ya utimizo wa kazi yake kuu. Kila mwamini aliyezaliwa kwa Roho ni sehemu muhimu ya kanisa ambalo ni kusanyiko la wazaliwa wa kwanza walioandikwa Mbinguni (Efe. 1:22; 23; 2:22; Ebr. 12:23).</p><h3>Msingi wa 11: Huduma</h3><p>Tunaamini kwamba huduma ya ki-Mungu pamoja na utumishi uliopangwa na maandiko umetolewa na Bwana wetu kwa makusudi matano:</p><ol><li>Kuushuhudia ulimwengu (Mk. 16:15);</li><li>Kujengwa kwa mwili wa Kristo (Efe. 4:11-13);</li><li>Kuabudu (Yh. 4:23-24);</li><li>Utumishi (1Kor. 12; Rum. 12);</li><li>Ushirika (Mdo. 2:42-46).</li></ol><h3>Msingi wa 12: Uponyaji wa Kimungu</h3><p>Tunaamini kwamba uponyaji wa kimungu ni sehemu muhimu ya Injili. Kufunguliwa kutoka magonjwa na vifungo mbalimbali ni haki ya kila anayeamini (Isa. 53:4; 5; Mt. 8:16; 17; Yak. 5:14-16).</p><h3>Msingi wa 13: Tumaini lenye Baraka</h3><p>Tunaamini juu ya ufufuo wa wale ambao wamelala katika Kristo na kunyakuliwa kwao pamoja na wale walio hai waliosalia mpaka wakati wa kuja kwake Bwana ndilo tumaini lenye baraka na lililo kuu la Kanisa (1Thes. 4:16, 17; Rum. 8:23; Tito 2:13; 1Kor. 15:51, 52).</p><h3>Msingi wa 14: Utawala wa Kristo wa miaka Elfu</h3><p>Tunaamini kuja kwa mara ya pili kwa Kristo ni pamoja na kunyakuliwa kwa Watakatifu ambalo ni tumaini lenye baraka, kukifuatiwa na kurudi kwa wazi kwa Kristo pamoja na Watakatifu wake kwa ajili ya kutawala hapa Ulimwenguni kwa muda wa miaka elfu moja (Zek. 14:5; Mt. 24:27; 30; Ufu. 1:7; 19:11-14; 20:1-6). Utawala huu wa miaka elfu moja utaleta wokovu kwa Israeli kama taifa (Eze. 37:21,22; Zef. 3:19, Zab. 72:3-8; Mika 4:3,4).</p><h3>Msingi wa 15: Hukumu ya Mwisho</h3><p>Tunaamini kwamba kutakuwepo na hukumu ya Mwisho ambayo humo wafu waovu watafufuliwa na kuhukumiwa sawa sawa na matendo yao. Yeyote, ambaye hatakutwa ameandikwa katika Kitabu cha Uzima, pamoja na Shetani na malaika zake, mnyama na nabii wa uongo, watatupwa katika adhabu ya milele katika ziwa liwakalo moto na kibiriti, ambayo ni mauti ya pili (Mt. 25:46; Mk. 9:43-48; Ufu. 19:20; 20:11-15; 21:8).</p><h3>Msingi wa 16: Mbingu Mpya na Nchi Mpya</h3><p>Kulingana na ahadi yake, tunatazamia mbingu mpya na nchi mpya ambamo haki yakaa ndani yake (2Pet. 3:13; Ufu. 21 na 22).</p>'
WHERE slug = 'beliefs' AND body_sw NOT LIKE '%Msingi wa 1:%';

-- 4. The Tanzania Assemblies of God statement stays on the About page only
UPDATE settings SET svalue = REPLACE(svalue, ', a church under Tanzania Assemblies of God.</p>', '.</p>') WHERE skey = 'pastor_bio_en';
UPDATE settings SET svalue = REPLACE(svalue, ', kanisa lililo chini ya Tanzania Assemblies of God.</p>', '.</p>') WHERE skey = 'pastor_bio_sw';
UPDATE settings SET svalue = REPLACE(svalue, 'TCRIC is a Tanzania Assemblies of God church in Msasani', 'TCRIC is a church in Msasani') WHERE skey = 'seo_description_en';
UPDATE settings SET svalue = REPLACE(svalue, 'TCRIC ni kanisa la Tanzania Assemblies of God lililopo Msasani', 'TCRIC ni kanisa lililopo Msasani') WHERE skey = 'seo_description_sw';

-- 5. Photo of the pastor and his wife, unless you already uploaded another photo
UPDATE settings SET svalue = 'assets/img/pastor-and-wife.jpg' WHERE skey = 'pastor_photo' AND svalue LIKE '%photo-1616805765352%';
INSERT IGNORE INTO settings (skey, svalue)
SELECT x.k, x.v FROM (SELECT 'pastor_photo_text_en' AS k, 'Pastor Paschal Mande and his wife' AS v
  UNION ALL SELECT 'pastor_photo_text_sw', 'Mchungaji Paschal Mande na mkewe') x
WHERE EXISTS (SELECT 1 FROM (SELECT svalue FROM settings WHERE skey = 'pastor_photo') p WHERE p.svalue = 'assets/img/pastor-and-wife.jpg');

-- 6. The TAG logo on the About page, unless you already added one
UPDATE pages SET image = 'assets/img/tag-logo.jpg' WHERE slug = 'tag' AND image = '';

-- 7. The same pictures in the media library
DELETE FROM media WHERE path LIKE '%photo-1616805765352%';
INSERT INTO media (path, title, mime, size_bytes, width, height)
SELECT x.* FROM (SELECT 'assets/img/pastor-and-wife.jpg' AS p, 'Pastor Paschal Mande and his wife' AS t, 'image/jpeg' AS m, 152584 AS s, 863 AS w, 1150 AS h
  UNION ALL SELECT 'assets/img/tag-logo.jpg', 'Tanzania Assemblies of God logo', 'image/jpeg', 87719, 850, 850) x
WHERE NOT EXISTS (SELECT 1 FROM media m WHERE m.path = x.p);

-- 8. Appointments. The list of types is filled only the first time.
CREATE TABLE IF NOT EXISTS appointment_types (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name_en VARCHAR(120) NOT NULL,
  name_sw VARCHAR(120) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- told_at: when the office said that the visitor has been told
CREATE TABLE IF NOT EXISTS appointments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type_en VARCHAR(120) NOT NULL,
  type_sw VARCHAR(120) NOT NULL DEFAULT '',
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  contact_by ENUM('whatsapp','call','sms','email') NOT NULL DEFAULT 'whatsapp',
  prefer_date DATE NOT NULL,
  prefer_part ENUM('any','morning','afternoon','evening') NOT NULL DEFAULT 'any',
  area VARCHAR(190) NOT NULL DEFAULT '',
  details TEXT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'en',
  status ENUM('new','confirmed','declined','done') NOT NULL DEFAULT 'new',
  meet_at DATETIME NULL,
  place VARCHAR(190) NOT NULL DEFAULT '',
  moved TINYINT(1) NOT NULL DEFAULT 0,
  office_note TEXT NULL,
  told_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_appointment_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO appointment_types (name_en, name_sw, sort_order)
SELECT x.* FROM (SELECT 'Meet the pastor' AS a, 'Kuonana na mchungaji' AS b, 1 AS c
  UNION ALL SELECT 'Counselling', 'Ushauri', 2
  UNION ALL SELECT 'Home visit', 'Kutembelewa nyumbani', 3
  UNION ALL SELECT 'Prayer in person', 'Kuombewa ana kwa ana', 4
  UNION ALL SELECT 'Something else', 'Jambo lingine', 5) x
WHERE NOT EXISTS (SELECT 1 FROM appointment_types) AND NOT EXISTS (SELECT 1 FROM settings WHERE skey = 'home_show_app');

-- 9. Online prayer on Google Meet, and the "Install as an app" part of the homepage. Your own later changes stay.
INSERT IGNORE INTO settings (skey, svalue) VALUES
  ('online_prayer_show', '1'), ('online_prayer_link', 'https://meet.google.com/pjc-rsau-dpt'), 
  ('online_prayer_when_en', 'Every morning, 5:00 AM – 6:00 AM\nEvery afternoon, 12:00 noon – 1:00 PM\nEvery night, 9:00 PM – 10:00 PM'),
  ('online_prayer_when_sw', 'Kila asubuhi, saa 11:00 – 12:00\nKila mchana, saa 6:00 – 7:00\nKila usiku, saa 3:00 – 4:00'),
  ('home_show_app', '1');

-- 10. The church's Facebook link, unless you already changed it
UPDATE settings SET svalue = 'https://www.facebook.com/share/1E8desSRu7/' WHERE skey = 'social_facebook' AND svalue LIKE '%facebook.com/tcric_onlinetv%';

-- 11. A shorter homepage and bigger pastor photo (22 December 2026). Done once only, so what you tick or write later stays.
SET @once = (SELECT COUNT(*) = 0 FROM settings WHERE skey = 'update_layout');
UPDATE settings SET svalue = '0' WHERE @once AND skey IN ('home_show_news', 'home_show_books', 'home_show_app', 'home_show_social');
UPDATE events SET status = 'draft' WHERE @once AND title_en LIKE 'Sample event:%' AND slug LIKE 'sample-%';
UPDATE gallery_albums SET is_active = 0 WHERE @once AND title_en LIKE 'Sample album:%' AND slug LIKE 'sample-%';
UPDATE pages SET image = '' WHERE @once AND slug = 'history' AND image LIKE 'https://images.unsplash.com/%';
UPDATE pages SET body_en = REPLACE(body_en, ' We are still writing down how our church began, and the full story will be published here.', ''),
  body_sw = REPLACE(body_sw, ' Bado tunaandika jinsi kanisa letu lilivyoanza, na historia kamili itawekwa hapa.', '') WHERE slug = 'history';
UPDATE settings SET svalue = REPLACE(svalue, '<p>The full profile is being prepared and will be published here soon.</p>', '') WHERE skey = 'pastor_bio_en';
UPDATE settings SET svalue = REPLACE(svalue, '<p>Wasifu wake kamili unaandaliwa na utawekwa hapa hivi karibuni.</p>', '') WHERE skey = 'pastor_bio_sw';
UPDATE pages SET body_en = REPLACE(body_en, '<h3>Mobile money</h3><p>The church M-Pesa, Tigo Pesa and Airtel Money numbers will be published here. Until then, please call or WhatsApp the church office on +255 718 164 850 to confirm how to give.</p><h3>Bank</h3><p>The church bank account details will be published here.</p>', '<h3>How to give</h3><p>You can give at any service. To give by mobile money or bank, call or WhatsApp the church office on +255 718 164 850 and we will confirm the right number and name with you.</p>'),
  body_sw = REPLACE(body_sw, '<h3>Simu</h3><p>Namba za kanisa za M-Pesa, Tigo Pesa na Airtel Money zitawekwa hapa. Kwa sasa, tafadhali piga simu au tuma WhatsApp ofisi ya kanisa +255 718 164 850 ili kuthibitisha namna ya kutoa.</p><h3>Benki</h3><p>Taarifa za akaunti ya benki ya kanisa zitawekwa hapa.</p>', '<h3>Namna ya kutoa</h3><p>Unaweza kutoa katika ibada yoyote. Kutoa kwa simu au benki, piga simu au tuma WhatsApp ofisi ya kanisa +255 718 164 850 nasi tutakuthibitishia namba na jina sahihi.</p>') WHERE slug = 'give';
DELETE FROM settings WHERE skey IN ('pastor_face', 'home_welcome_image');
DELETE FROM media WHERE path = 'assets/img/pastor-face.jpg';
INSERT IGNORE INTO settings (skey, svalue) VALUES ('update_layout', '1');

-- 12. The church's own department names: CA's (Youth), WWK (Women), CMF (Men). Only where the first wording is still there, so your own changes stay.
UPDATE ministries SET name_en = 'CMF (Men)' WHERE name_en = 'Men' AND slug = 'men';
UPDATE ministries SET name_sw = 'CMF (Wanaume)' WHERE name_sw = 'Wanaume' AND slug = 'men';
UPDATE ministries SET body_en = '<p>CMF, our men''s ministry, encourages men to lead with integrity at home, at work and in the church.</p><p>Contact the church office to find out when the men meet next.</p>' WHERE body_en = '<p>The men''s ministry encourages men to lead with integrity at home, at work and in the church.</p><p>Contact the church office to find out when the men meet next.</p>' AND slug = 'men';
UPDATE ministries SET body_sw = '<p>CMF, huduma yetu ya wanaume, huwatia moyo wanaume kuongoza kwa uadilifu nyumbani, kazini na kanisani.</p><p>Wasiliana na ofisi ya kanisa kujua lini wanaume watakutana tena.</p>' WHERE body_sw = '<p>Huduma ya wanaume huwatia moyo wanaume kuongoza kwa uadilifu nyumbani, kazini na kanisani.</p><p>Wasiliana na ofisi ya kanisa kujua lini wanaume watakutana tena.</p>' AND slug = 'men';
UPDATE ministries SET name_en = 'WWK (Women)' WHERE name_en = 'Women' AND slug = 'women';
UPDATE ministries SET name_sw = 'WWK (Wanawake)' WHERE name_sw = 'Wanawake' AND slug = 'women';
UPDATE ministries SET body_en = '<p>WWK, our women''s ministry, is a place to pray, study the Bible and carry one another''s burdens.</p><p>Join us at the WWK Service on Tuesday.</p>' WHERE body_en = '<p>The women''s ministry is a place to pray, study the Bible and carry one another''s burdens.</p><p>Join us at the Women Service on Tuesday.</p>' AND slug = 'women';
UPDATE ministries SET body_sw = '<p>WWK, huduma yetu ya wanawake, ni mahali pa kuomba, kujifunza Biblia na kubebeana mizigo.</p><p>Karibu kwenye Ibada ya WWK siku ya Jumanne.</p>' WHERE body_sw = '<p>Huduma ya wanawake ni mahali pa kuomba, kujifunza Biblia na kubebeana mizigo.</p><p>Karibu kwenye Ibada ya Wanawake siku ya Jumanne.</p>' AND slug = 'women';
UPDATE ministries SET name_en = 'CA''s (Youth)' WHERE name_en = 'Youth' AND slug = 'youth';
UPDATE ministries SET name_sw = 'CA''s (Vijana)' WHERE name_sw = 'Vijana' AND slug = 'youth';
UPDATE ministries SET body_en = '<p>CA''s, our youth ministry, helps young people know Christ, use their gifts and stand firm in their faith.</p><p>Join us at the CA''s Service on Monday.</p>' WHERE body_en = '<p>The youth ministry helps young people know Christ, use their gifts and stand firm in their faith.</p><p>Join us at the Youth Service on Monday.</p>' AND slug = 'youth';
UPDATE ministries SET body_sw = '<p>CA''s, huduma yetu ya vijana, huwasaidia vijana kumjua Kristo, kutumia karama zao na kusimama imara katika imani.</p><p>Karibu kwenye Ibada ya CA''s siku ya Jumatatu.</p>' WHERE body_sw = '<p>Huduma ya vijana huwasaidia vijana kumjua Kristo, kutumia karama zao na kusimama imara katika imani.</p><p>Karibu kwenye Ibada ya Vijana siku ya Jumatatu.</p>' AND slug = 'youth';
UPDATE services_timetable SET name_en = 'CA''s Service (Youth)' WHERE name_en = 'Youth Service';
UPDATE services_timetable SET name_sw = 'Ibada ya CA''s (Vijana)' WHERE name_sw = 'Ibada ya Vijana';
UPDATE services_timetable SET name_en = 'WWK Service (Women)' WHERE name_en = 'Women Service';
UPDATE services_timetable SET name_sw = 'Ibada ya WWK (Wanawake)' WHERE name_sw = 'Ibada ya Wanawake';

-- 13. A time in words for services without a clock time, and the men's service (CMF) on Friday after the Prayer Service. Added once: if you delete that service, it stays deleted.
SET @new = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services_timetable' AND COLUMN_NAME = 'time_text_en');
SET @sql = IF(@new, 'ALTER TABLE services_timetable ADD COLUMN time_text_en VARCHAR(120) NOT NULL DEFAULT '''' COMMENT ''Shown when start_time is empty, such as After the Prayer Service'' AFTER end_time, ADD COLUMN time_text_sw VARCHAR(120) NOT NULL DEFAULT '''' AFTER time_text_en', 'DO 0');
PREPARE add_time_text FROM @sql;
EXECUTE add_time_text;
DEALLOCATE PREPARE add_time_text;
INSERT INTO services_timetable (day_of_week, name_en, name_sw, time_text_en, time_text_sw, description_en, description_sw, sort_order)
SELECT 5, 'CMF Service (Men)', 'Ibada ya CMF (Wanaume)', 'After the Prayer Service', 'Baada ya Ibada ya Maombi', 'Men learn about God together, and about everyday life at home, at work and in the church.', 'Wanaume hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku nyumbani, kazini na kanisani.', 8 FROM DUAL
WHERE @new AND NOT EXISTS (SELECT 1 FROM services_timetable WHERE name_en LIKE '%CMF%');

-- 14. Times for CA's (Monday) and WWK (Tuesday), full names, and what each department does. Times are filled in only where they are empty; words only where the first wording is still there.
UPDATE services_timetable SET start_time = '18:00:00', end_time = '19:30:00' WHERE start_time IS NULL AND end_time IS NULL AND day_of_week = 1 AND (name_en LIKE '%CA''s%' OR name_en LIKE '%Youth%');
UPDATE services_timetable SET start_time = '18:00:00', end_time = '19:30:00' WHERE start_time IS NULL AND end_time IS NULL AND day_of_week = 2 AND (name_en LIKE '%WWK%' OR name_en LIKE '%Women%');
UPDATE ministries SET body_en = '<p>CA''s stands for Christ''s Ambassadors, our youth ministry. Young people learn about God together, and about everyday life as young Christians.</p><p>We meet every Monday from 6:00 PM to 7:30 PM. You are welcome to join us.</p>' WHERE body_en = '<p>CA''s, our youth ministry, helps young people know Christ, use their gifts and stand firm in their faith.</p><p>Join us at the CA''s Service on Monday.</p>' AND slug = 'youth';
UPDATE ministries SET body_sw = '<p>CA''s ni kifupi cha Christ''s Ambassadors, huduma yetu ya vijana. Vijana hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku ya kijana Mkristo.</p><p>Tunakutana kila Jumatatu, saa 12:00 jioni hadi saa 1:30 usiku. Karibu ujiunge nasi.</p>' WHERE body_sw = '<p>CA''s, huduma yetu ya vijana, huwasaidia vijana kumjua Kristo, kutumia karama zao na kusimama imara katika imani.</p><p>Karibu kwenye Ibada ya CA''s siku ya Jumatatu.</p>' AND slug = 'youth';
UPDATE ministries SET summary_en = 'Women learning about God, family and new skills together.' WHERE summary_en = 'Women praying, learning and serving together.' AND slug = 'women';
UPDATE ministries SET summary_sw = 'Wanawake wakijifunza pamoja kuhusu Mungu, familia na stadi mpya.' WHERE summary_sw = 'Wanawake wakiomba, kujifunza na kutumika pamoja.' AND slug = 'women';
UPDATE ministries SET body_en = '<p>WWK stands for Wanawake Watumishi wa Kristo, which means Women Servants of Christ. We learn about God together, and we talk openly about the things women carry every day.</p><p>We also learn from one another: caring for the family, cooking, new skills and more.</p><p>We meet every Tuesday from 6:00 PM to 7:30 PM. You are welcome to join us.</p>' WHERE body_en = '<p>WWK, our women''s ministry, is a place to pray, study the Bible and carry one another''s burdens.</p><p>Join us at the WWK Service on Tuesday.</p>' AND slug = 'women';
UPDATE ministries SET body_sw = '<p>WWK ni kifupi cha Wanawake Watumishi wa Kristo. Tunajifunza pamoja kuhusu Mungu, na kuzungumza kwa uwazi kuhusu mambo ambayo wanawake hukutana nayo kila siku.</p><p>Pia tunajifunza kutoka kwa wenzetu: malezi ya familia, mapishi, stadi mpya na mengine mengi.</p><p>Tunakutana kila Jumanne, saa 12:00 jioni hadi saa 1:30 usiku. Karibu ujiunge nasi.</p>' WHERE body_sw = '<p>WWK, huduma yetu ya wanawake, ni mahali pa kuomba, kujifunza Biblia na kubebeana mizigo.</p><p>Karibu kwenye Ibada ya WWK siku ya Jumanne.</p>' AND slug = 'women';
UPDATE ministries SET body_en = '<p>CMF stands for Christian Men''s Fellowship. Men learn about God together, and about everyday life at home, at work and in the church.</p><p>We meet every Friday after the Prayer Service. You are welcome to join us.</p>' WHERE body_en = '<p>CMF, our men''s ministry, encourages men to lead with integrity at home, at work and in the church.</p><p>Contact the church office to find out when the men meet next.</p>' AND slug = 'men';
UPDATE ministries SET body_sw = '<p>CMF ni kifupi cha Christian Men''s Fellowship, yaani Ushirika wa Wanaume Wakristo. Wanaume hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku nyumbani, kazini na kanisani.</p><p>Tunakutana kila Ijumaa baada ya Ibada ya Maombi. Karibu ujiunge nasi.</p>' WHERE body_sw = '<p>CMF, huduma yetu ya wanaume, huwatia moyo wanaume kuongoza kwa uadilifu nyumbani, kazini na kanisani.</p><p>Wasiliana na ofisi ya kanisa kujua lini wanaume watakutana tena.</p>' AND slug = 'men';
UPDATE ministries SET body_en = '<p>Our Sunday School teaches children the Bible through stories, songs and activities.</p><p>Speak to an usher when you arrive and they will take you to the children''s class.</p><p>The children also meet from 6:00 PM to 7:30 PM, to learn about God and about everyday life in a way that suits their age. Contact the church office to find out the day.</p>' WHERE body_en = '<p>Our Sunday School teaches children the Bible through stories, songs and activities.</p><p>Speak to an usher when you arrive and they will take you to the children''s class.</p>' AND slug = 'children';
UPDATE ministries SET body_sw = '<p>Shule ya Jumapili huwafundisha watoto Biblia kupitia hadithi, nyimbo na michezo.</p><p>Zungumza na mhudumu unapofika, naye atakupeleka kwenye darasa la watoto.</p><p>Watoto pia hukutana saa 12:00 jioni hadi saa 1:30 usiku, kujifunza kuhusu Mungu na kuhusu maisha ya kila siku kwa namna inayofaa umri wao. Wasiliana na ofisi ya kanisa kujua siku.</p>' WHERE body_sw = '<p>Shule ya Jumapili huwafundisha watoto Biblia kupitia hadithi, nyimbo na michezo.</p><p>Zungumza na mhudumu unapofika, naye atakupeleka kwenye darasa la watoto.</p>' AND slug = 'children';
UPDATE services_timetable SET description_en = 'Young people learn about God together, and about everyday life as young Christians.' WHERE description_en = 'Young people meeting to worship, learn the Word and encourage one another.';
UPDATE services_timetable SET description_sw = 'Vijana hujifunza pamoja kuhusu Mungu, na kuhusu maisha ya kila siku ya kijana Mkristo.' WHERE description_sw = 'Vijana hukutana kuabudu, kujifunza Neno na kutiana moyo.';
UPDATE services_timetable SET description_en = 'Women learn about God together, and share skills for life: caring for the family, cooking and more.' WHERE description_en = 'Women of the church praying, studying Scripture and supporting each other.';
UPDATE services_timetable SET description_sw = 'Wanawake hujifunza pamoja kuhusu Mungu, na kushirikishana stadi za maisha: malezi ya familia, mapishi na mengine.' WHERE description_sw = 'Wanawake wa kanisa huomba, hujifunza Maandiko na kusaidiana.';

-- 15. Bible Study time, and the Thursday zones with their ushers. The eight zones are added once: what you change or delete afterwards stays that way.
SET @new = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services_timetable' AND COLUMN_NAME = 'link');
SET @sql = IF(@new, 'ALTER TABLE services_timetable ADD COLUMN link VARCHAR(255) NOT NULL DEFAULT '''' COMMENT ''Where the time leads to, such as the zones'' AFTER time_text_sw', 'DO 0');
PREPARE add_link FROM @sql;
EXECUTE add_link;
DEALLOCATE PREPARE add_link;
UPDATE services_timetable SET start_time = '16:00:00', end_time = '18:00:00' WHERE start_time IS NULL AND end_time IS NULL AND day_of_week = 3 AND name_en LIKE '%Bible%';
UPDATE services_timetable SET time_text_en = 'Time depends on your zone', time_text_sw = 'Muda hutegemea kanda yako', link = 'ministries/zones#zones' WHERE @new AND time_text_en = '' AND day_of_week = 4 AND name_en LIKE '%Zone%';
SET @new = (SELECT COUNT(*) = 0 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'zones');
CREATE TABLE IF NOT EXISTS zones (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  place VARCHAR(120) NOT NULL DEFAULT '',
  start_time TIME NULL COMMENT 'On Thursday. Empty = not shown',
  end_time TIME NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS zone_ushers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  zone_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Name and number are public only when 1',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_usher_zone (zone_id, sort_order),
  CONSTRAINT fk_usher_zone FOREIGN KEY (zone_id) REFERENCES zones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO zones (name, place, sort_order)
SELECT x.* FROM (SELECT 'Antiokia & Samaria' AS n, 'Goba' AS p, 1 AS o
  UNION ALL SELECT 'Bethelehemu', 'Kanisani', 2
  UNION ALL SELECT 'Betheli', 'Msasani', 3
  UNION ALL SELECT 'Galilaya', 'Kinondoni', 4
  UNION ALL SELECT 'Jerusalem A', 'Namanga', 5
  UNION ALL SELECT 'Jerusalem B', 'Macho', 6
  UNION ALL SELECT 'Kinyerezi', 'Kinyerezi', 7
  UNION ALL SELECT 'Masaki', 'Masaki', 8) x
WHERE @new;
