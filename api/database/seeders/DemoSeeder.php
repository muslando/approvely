<?php

namespace Database\Seeders;

use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus as S;
use App\Enums\ContentType as T;
use App\Enums\UserRole;
use App\Models\Content;
use App\Models\ContentImage;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Demo accounts (password: DEMO_PASSWORD) and realistic contents in every status.
 * History is produced through TransitionService so it is always consistent.
 */
class DemoSeeder extends Seeder
{
    /** Every account this seeder creates (email => name); demo:sync-accounts only touches these. */
    public const ACCOUNTS = [
        'elif@ajans.test' => 'Elif Aksoy',
        'can@ajans.test' => 'Can Demir',
        'zeynep@ajans.test' => 'Zeynep Arslan',
        'mert@ajans.test' => 'Mert Yılmaz',
        'ayse@deltaotel.test' => 'Ayşe Kaya',
        'deniz@deltaotel.test' => 'Deniz Öztürk',
        'burak@akdenizgida.test' => 'Burak Şahin',
        'kerem@akdenizgida.test' => 'Kerem Aslan',
        'selin@egetekstil.test' => 'Selin Aydın',
        'ece@egetekstil.test' => 'Ece Polat',
    ];

    /** Profile photos (email => URL) from randomuser.me's public portrait set. */
    public const AVATARS = [
        'elif@ajans.test' => 'https://randomuser.me/api/portraits/women/44.jpg',
        'can@ajans.test' => 'https://randomuser.me/api/portraits/men/32.jpg',
        'zeynep@ajans.test' => 'https://randomuser.me/api/portraits/women/26.jpg',
        'mert@ajans.test' => 'https://randomuser.me/api/portraits/men/75.jpg',
        'ayse@deltaotel.test' => 'https://randomuser.me/api/portraits/women/68.jpg',
        'deniz@deltaotel.test' => 'https://randomuser.me/api/portraits/men/22.jpg',
        'burak@akdenizgida.test' => 'https://randomuser.me/api/portraits/men/46.jpg',
        'kerem@akdenizgida.test' => 'https://randomuser.me/api/portraits/men/52.jpg',
        'selin@egetekstil.test' => 'https://randomuser.me/api/portraits/women/65.jpg',
        'ece@egetekstil.test' => 'https://randomuser.me/api/portraits/women/90.jpg',
    ];

    public function __construct(private readonly TransitionService $transitions) {}

    /** The demo account password; null (seed and sync do nothing) until DEMO_PASSWORD is set. There is no default. */
    public static function password(): ?string
    {
        $password = config('demo.password');

        return is_string($password) && trim($password) !== '' ? $password : null;
    }

    public function run(): void
    {
        if (self::password() === null) {
            $this->command?->warn('DEMO_PASSWORD is not set, demo data skipped.');

            return;
        }

        $this->startImageIdsAtNow();

        $elif = $this->user('elif@ajans.test', UserRole::AccountManager);
        $can = $this->user('can@ajans.test', UserRole::AccountManager);
        $this->user('zeynep@ajans.test', UserRole::AccountManager);
        $this->user('mert@ajans.test', UserRole::AccountManager);

        $delta = Customer::create(['name' => 'Delta Otel', 'contact_email' => 'pazarlama@deltaotel.test', 'account_manager_id' => $elif->id]);
        $akdeniz = Customer::create(['name' => 'Akdeniz Gıda', 'contact_email' => 'iletisim@akdenizgida.test', 'account_manager_id' => $elif->id]);
        $ege = Customer::create(['name' => 'Ege Tekstil', 'contact_email' => 'marka@egetekstil.test', 'account_manager_id' => $can->id]);

        $ayse = $this->user('ayse@deltaotel.test', UserRole::Client, $delta);
        $burak = $this->user('burak@akdenizgida.test', UserRole::Client, $akdeniz);
        $selin = $this->user('selin@egetekstil.test', UserRole::Client, $ege);
        $this->user('deniz@deltaotel.test', UserRole::Client, $delta);
        $this->user('kerem@akdenizgida.test', UserRole::Client, $akdeniz);
        $this->user('ece@egetekstil.test', UserRole::Client, $ege);

        /*
         * Every item carries its own history: `at` lists [days ago, Istanbul time] for the creation
         * and then each step of the path to its status. Dates are relative to the seeding day, so the
         * dashboard always opens with approvals this week, a spread of waiting times and three late items.
         * Items with `image` get a pre-generated AI image; the rest are left for the "Görsel oluştur" demo.
         */
        try {
            $this->contents($delta, $elif, $ayse, [
                [
                    'title' => 'Kış kampanyası — Instagram', 'type' => T::Instagram, 'status' => S::InReview, 'due' => 2,
                    'image' => 'kis-kampanyasi',
                    'brief' => 'Kış sezonu erken rezervasyon kampanyası. Hedef: aileler. %20 indirim, 15 Aralık\'a kadar.',
                    'body' => "❄️ Kışın en sıcak kaçamağı Delta'da!\n\n15 Aralık'a kadar yapılan erken rezervasyonlarda %20 indirim sizi bekliyor. Isıtmalı kapalı havuz, spa ve çocuk kulübüyle tüm aile için sıcacık bir tatil.\n\nRezervasyon için profildeki bağlantıya dokunun.\n\n#DeltaOtel #KışTatili #ErkenRezervasyon #Antalya",
                    'at' => [[3, '10:15'], [1, '16:40']],
                ],
                [
                    'title' => 'Blog: Antalya kış rehberi', 'type' => T::Blog, 'status' => S::RevisionRequested, 'due' => 4,
                    'brief' => 'Kış sezonunda Antalya\'ya gelen aileler için otel çevresi rehberi, sıcak ton.',
                    'body' => "Antalya'da kış, denizin hâlâ ılık olduğu, sokakların sakinleştiği ve şehrin asıl ruhunu gösterdiği mevsimdir.\n\n## Kaleiçi'nde bir sabah\nDar sokaklardaki küçük kafelerde kahvaltı, ardından Hadrian Kapısı'ndan Yat Limanı'na uzanan kısa bir yürüyüş. Kalabalık olmadığı için fotoğraf için de en güzel mevsim.\n\n## Düden Şelalesi\nKış yağmurlarıyla en coşkulu hâline kavuşan şelale, otelimize 20 dakika uzaklıkta. Resepsiyondan ücretsiz servis saatlerini öğrenebilirsiniz.\n\n## Akşam: Spa ve sıcak bir çorba\nGünü otelimizin spa merkezinde tamamlayın; ardından restoranımızda şefimizin kış çorbalarıyla ısının.",
                    'note' => 'Daha kısa olsun, 15 Aralık kampanya tarihini ekleyin.',
                    'at' => [[6, '09:30'], [4, '11:00'], [2, '14:20']],
                ],
                [
                    'title' => 'Yılbaşı bülteni', 'type' => T::Email, 'status' => S::InReview, 'due' => -1,
                    'brief' => 'Yılbaşı gala yemeği ve konaklama paketi duyurusu, mevcut misafir listesine.',
                    'body' => "Konu: Yeni yıla Delta'da merhaba deyin\n\nSevgili misafirimiz,\n\n31 Aralık gecesi canlı müzik ve özel gala menüsüyle yeni yılı birlikte karşılayalım. Gala + 2 gece konaklama paketimiz sınırlı sayıdadır.\n\nYerinizi şimdiden ayırtın.",
                    'at' => [[7, '10:00'], [3, '15:30']],
                ],
                [
                    'title' => 'Açılış banner\'ı — spa', 'type' => T::Banner, 'status' => S::Approved, 'due' => 5,
                    'image' => 'spa-banner',
                    'brief' => 'Yenilenen spa merkezi için web sitesi ana sayfa banner\'ı.',
                    'first_body' => "Yenilenen spa'mızla tanışın\nİlk ziyaretinize özel masaj fırsatı",
                    'body' => "Yenilenen spa'mızla tanışın\nİlk ziyaretinizde masaj seanslarında %15 indirim",
                    'note' => 'Alt metinde indirim oranını belirtin.',
                    'at' => [[9, '09:45'], [8, '14:00'], [7, '10:30'], [3, '11:15'], [1, '10:20']],
                ],
                [
                    'title' => 'Sonbahar menüsü bülteni', 'type' => T::Email, 'status' => S::Published, 'due' => -18,
                    'brief' => 'Sonbahar menüsü ve hafta sonu şarap tadımları duyurusu, bülten aboneleri.',
                    'body' => "Konu: Sonbaharın lezzetleri Delta'da\n\nSevgili misafirimiz,\n\nŞefimiz sonbahar için menüsünü yeniledi: fırında balkabağı, kestaneli kuzu incik ve Toros otlarıyla hazırlanan çorbalar.\n\nHer cumartesi 19:00'da Ege bağlarından seçilmiş şaraplarla tadım akşamları düzenliyoruz. Kontenjan sınırlı; rezervasyon için resepsiyonu arayabilir ya da bu e-postayı yanıtlayabilirsiniz.\n\nSofranızda görüşmek üzere,\nDelta Otel",
                    'at' => [[24, '10:00'], [23, '15:00'], [22, '11:30'], [19, '09:00']],
                ],
                [
                    'title' => 'Yılbaşı gala daveti — video', 'type' => T::VideoScript, 'status' => S::Draft, 'due' => 10,
                    'brief' => '30 saniyelik Reels videosu: gala gecesi atmosferi, canlı müzik, havai fişek. Samimi ve heyecanlı ton.',
                    'body' => null,
                    'at' => [[2, '11:00']],
                ],
                [
                    'title' => 'Bahar erken rezervasyon', 'type' => T::Instagram, 'status' => S::Draft, 'due' => 6,
                    'brief' => 'Bahar 2027 erken rezervasyon dönemi açılıyor; %25 indirim, 31 Ocak\'a kadar.',
                    'body' => "🌸 Baharı şimdiden planlayın!\n\n31 Ocak'a kadar yapılan rezervasyonlarda %25 erken rezervasyon indirimi. Nisan ve mayısta Antalya'nın en güzel haliyle tanışın.\n\n#DeltaOtel #BaharTatili #ErkenRezervasyon",
                    'at' => [[1, '15:20']],
                ],
                [
                    'title' => 'Spa paketi — LinkedIn', 'type' => T::LinkedIn, 'status' => S::RevisionRequested, 'due' => 3,
                    'brief' => 'Kurumsal misafirler için hafta içi spa + toplantı paketi. Profesyonel ton.',
                    'body' => "Ekibinizle bir gün şehirden uzaklaşın.\n\nDelta Otel'in hafta içi toplantı + spa paketiyle sabah verimli bir oturum, öğleden sonra yenilenme. 10 kişiye kadar ekipler için özel fiyat.\n\n#KurumsalEtkinlik #DeltaOtel #Antalya",
                    'note' => 'Ton daha resmi olsun, fiyat bilgisini çıkaralım.',
                    'at' => [[8, '10:30'], [6, '16:00'], [3, '11:45']],
                ],
                [
                    'title' => 'Kahvaltı menüsü — Facebook', 'type' => T::Facebook, 'status' => S::InReview, 'due' => 4,
                    'brief' => 'Yeni açık büfe kahvaltı menüsü duyurusu, aile kitlesi.',
                    'body' => "Güne Delta'da başlamanın en güzel yolu: yenilenen açık büfe kahvaltımız!\n\nYöresel peynirler, köy yumurtası, taze sıkma meyve suları ve çocuklara özel kahvaltı köşesi her sabah 07:00–10:30 arasında sizi bekliyor. 🍳\n\nOtel dışından misafirlerimiz için hafta sonu rezervasyonları açık.",
                    'at' => [[8, '09:20'], [5, '14:10']],
                ],
            ]);

            $this->contents($akdeniz, $elif, $burak, [
                [
                    'title' => 'Yeni zeytinyağı serisi lansmanı', 'type' => T::Instagram, 'status' => S::InReview, 'due' => 3,
                    'image' => 'zeytinyagi-lansman',
                    'brief' => 'Erken hasat zeytinyağı serisinin lansmanı. Vurgu: Ayvalık, soğuk sıkım.',
                    'body' => "🫒 Erken hasadın en taze hâli!\n\nAyvalık'ın zeytinliklerinden, soğuk sıkım yeni serimiz raflarda. Yeşil, meyvemsi ve hafif acımsı; salatalarda ve çiğ kullanımda tadını en iyi gösterir.\n\nSınırlı üretim, online mağazamızda.\n\n#AkdenizGıda #Zeytinyağı #ErkenHasat",
                    'at' => [[5, '10:40'], [2, '17:05']],
                ],
                [
                    'title' => 'Blog: Akdeniz mutfağında 5 tarif', 'type' => T::Blog, 'status' => S::Approved, 'due' => 1,
                    'brief' => 'Zeytinyağlı 5 pratik tarif, SEO odaklı, ürün linkleriyle.',
                    'body' => "Akdeniz mutfağı sadeliğin ve iyi malzemenin mutfağıdır. İşte zeytinyağının yıldız olduğu beş pratik tarif.\n\n## 1. Zeytinyağlı enginar\nLimonlu suda bekletilen enginar kalpleri, havuç ve bezelyeyle kısık ateşte pişer; soğuk servis edilir.\n\n## 2. Fırında sebzeli bulgur\nKabak, biber ve domatesle iri bulgur tek tepside; üzerine bol zeytinyağı ve kekik.\n\n## 3. Limonlu kinoa salatası\nHaşlanmış kinoa, nane, maydanoz ve nar taneleri; sosu erken hasat zeytinyağı ve limon.\n\n## 4. Zeytinyağlı taze fasulye\nDomatesli, az sulu, ağır ateşte; ertesi gün daha da lezzetli.\n\n## 5. Portakallı zeytinyağlı kek\nTereyağı yerine zeytinyağıyla nemli ve hafif bir kek; portakal kabuğu rendesiyle.",
                    'at' => [[10, '09:10'], [4, '13:30'], [2, '16:45']],
                ],
                [
                    'title' => 'Menü görselleri metinleri', 'type' => T::Banner, 'status' => S::RevisionRequested, 'due' => -2,
                    'brief' => 'Restoran iş ortakları için menü kartı görsel metinleri.',
                    'body' => "Sızma Zeytinyağı — 1 L\nErken hasat, soğuk sıkım",
                    'note' => 'Ürün isimleri katalogdakiyle aynı olmalı: "Natürel Sızma Zeytinyağı 1 L".',
                    'at' => [[9, '11:00'], [7, '15:40'], [5, '10:05']],
                ],
                [
                    'title' => 'Zeytin hasadı bülteni', 'type' => T::Email, 'status' => S::Published, 'due' => -9,
                    'brief' => 'Hasat sezonunun açılışı ve yeni ürünler, bülten aboneleri.',
                    'body' => "Konu: Hasat başladı, sofralar Akdeniz'den\n\nMerhaba,\n\nAyvalık'taki zeytinliklerimizde hasat başladı. Bu yılın ilk ürünü olan erken hasat zeytinyağımız sınırlı sayıda şişelendi.\n\nAyrıca yeni nar ekşimiz ve güneşte kurutulmuş domates serimiz de online mağazamızda. Bülten abonelerimize özel ilk siparişte kargo ücretsiz.\n\nAfiyetle,\nAkdeniz Gıda",
                    'at' => [[15, '10:00'], [14, '11:30'], [13, '10:15'], [10, '09:30']],
                ],
                [
                    'title' => 'Fuar tanıtım videosu', 'type' => T::VideoScript, 'status' => S::Draft, 'due' => 14,
                    'brief' => 'Gıda fuarında stand tanıtımı için 45 saniyelik video senaryosu.',
                    'body' => null,
                    'at' => [[3, '14:00']],
                ],
                [
                    'title' => 'Yılbaşı hediye kutusu', 'type' => T::Instagram, 'status' => S::InReview, 'due' => 6, 'owner' => $can,
                    'brief' => 'Kurumsal yılbaşı hediye kutusu: zeytinyağı, nar ekşisi, kuru domates.',
                    'body' => "🎁 Yeni yıl hediyesi lezzetli olsun!\n\nZeytinyağı, nar ekşisi ve güneşte kurutulmuş domatesten oluşan kurumsal hediye kutularımız için sipariş zamanı. 50 kutu ve üzeri siparişlerde kartvizitinize özel not kartı hediye.\n\n#AkdenizGıda #KurumsalHediye",
                    'at' => [[4, '10:20'], [1, '11:50']],
                ],
                [
                    'title' => 'Hasat günü etkinliği — Facebook', 'type' => T::Facebook, 'status' => S::Draft, 'due' => 9,
                    'brief' => 'Ayvalık\'ta zeytin hasat günü etkinliğine davet; aileler ve takipçiler.',
                    'body' => null,
                    'at' => [[2, '16:30']],
                ],
                [
                    'title' => 'Zeytinyağı ipucu — X', 'type' => T::X, 'status' => S::Published, 'due' => -6,
                    'image' => 'zeytinyagi-ipucu',
                    'brief' => 'Kısa ipucu: zeytinyağı nasıl saklanır.',
                    'body' => 'Zeytinyağını ışıktan ve ısıdan uzak, kapağı sıkıca kapalı saklayın; tazeliği aylarca korunur. 🫒 #AkdenizGıda',
                    'at' => [[12, '10:00'], [11, '14:00'], [10, '09:40'], [7, '10:00']],
                ],
            ]);

            $this->contents($ege, $can, $selin, [
                [
                    'title' => 'Kış koleksiyonu lookbook', 'type' => T::Blog, 'status' => S::InReview, 'due' => 5,
                    'brief' => 'Kış koleksiyonu lookbook yazısı; kumaş ve renk paleti vurgusu.',
                    'body' => "Bu kış koleksiyonumuzda toprak tonları ve yün karışımlı kumaşlar başrolde.\n\n## Renk paleti\nKestane, hardal ve antrasit. Üç renk de birbiriyle ve kot ile kolayca eşleşiyor; tek bir kazakla haftanın her gününe farklı bir kombin.\n\n## Kumaşlar\nDenizli'deki atölyemizde dokunan yün karışımlar ve organik pamuk. Kalın ama nefes alan, ilk yıkamadan sonra da formunu koruyan dokular.\n\n## Öne çıkan parçalar\nÖrgü desenli balıkçı yaka kazak, yün karışımlı kumaş pantolon ve kemerli kaban.",
                    'at' => [[9, '10:00'], [4, '12:30']],
                ],
                [
                    'title' => 'Black Friday banner', 'type' => T::Banner, 'status' => S::Published, 'due' => -1,
                    'image' => 'black-friday',
                    'brief' => 'Black Friday web banner\'ı.',
                    'first_body' => "Black Friday'e özel: tüm koleksiyonda %40'a varan indirim\nOnline ve tüm mağazalarda",
                    'body' => "Black Friday'e özel: tüm koleksiyonda %40'a varan indirim\nYalnızca 4 gün, online ve tüm mağazalarda",
                    'note' => 'Alt satırda kampanyanın kaç gün süreceğini belirtelim.',
                    'at' => [[14, '10:00'], [12, '15:00'], [11, '10:30'], [10, '14:00'], [9, '11:20'], [3, '09:00']],
                ],
                [
                    'title' => 'Instagram: kumaş hikâyesi', 'type' => T::Instagram, 'status' => S::RevisionRequested, 'due' => 3,
                    'brief' => 'Bir kumaşın iplikten mağazaya yolculuğu. Kurumsal ama sıcak.',
                    'body' => "🧵 Bir kazağın hikâyesi iplikle başlar…\n\nDenizli'deki atölyemizde dokunan kumaşlarımız, ustalarımızın elinden geçerek size ulaşıyor. #EgeTekstil",
                    'note' => 'Ton daha kurumsal olmalı, emoji kullanmayalım.',
                    'at' => [[7, '11:00'], [5, '10:30'], [2, '15:10']],
                ],
                [
                    'title' => 'B2B bayi e-postası', 'type' => T::Email, 'status' => S::Approved, 'due' => 3,
                    'brief' => 'Bayilere yeni sezon sipariş takvimi duyurusu.',
                    'body' => "Konu: 2027 İlkbahar sezonu sipariş takvimi\n\nDeğerli iş ortağımız,\n\nİlkbahar sezonu ön sipariş dönemimiz önümüzdeki hafta başlıyor ve üç hafta sürecek. Bu dönemde verilen siparişlerde teslimat önceliği ve %8 erken sipariş indirimi uygulanacak.\n\nYeni sezon kataloğu ve güncel fiyat listesi bayi portalında yayında. Sorularınız için bölge temsilcinize ulaşabilirsiniz.\n\nSaygılarımızla,\nEge Tekstil Bayi İlişkileri",
                    'at' => [[8, '09:30'], [4, '16:00'], [1, '14:35']],
                ],
                [
                    'title' => 'Sürdürülebilirlik raporu duyurusu', 'type' => T::Blog, 'status' => S::Draft, 'due' => 12,
                    'brief' => '2026 sürdürülebilirlik raporunun öne çıkanları: su tasarrufu, geri dönüştürülmüş elyaf.',
                    'body' => null,
                    'at' => [[1, '10:45']],
                ],
                [
                    'title' => 'Fabrika turu videosu', 'type' => T::VideoScript, 'status' => S::InReview, 'due' => -3,
                    'brief' => 'Fabrika turu, 60 saniye, işe alım ve marka bilinirliği amaçlı.',
                    'body' => "Sahne 1 — Görüntü: Sabah, fabrika kapısı açılıyor. / Dış ses: \"Her gün 400 kişi aynı kapıdan geçiyor.\"\nSahne 2 — Görüntü: Dokuma tezgâhları, yakın plan iplik. / Dış ses: \"Ve her biri bir hikâye dokuyor.\"\nSahne 3 — Görüntü: Usta ile çırak kumaşı birlikte kontrol ediyor. / Dış ses: \"Bilgi burada nesilden nesile geçiyor.\"\nSahne 4 — Görüntü: Mağaza vitrini, aynı kumaştan bir kazak. / Dış ses: \"İplikten vitrine, hepsi Denizli'de.\"\nKapanış — Logo ve kariyer sayfası adresi.",
                    'at' => [[13, '10:00'], [9, '14:20']],
                ],
                [
                    'title' => 'Yeni koleksiyon — TikTok', 'type' => T::TikTok, 'status' => S::InReview, 'due' => 5,
                    'image' => 'tiktok-kombin',
                    'brief' => 'Kış koleksiyonu için 30 saniyelik kombin videosu; genç kitle.',
                    'body' => "Kanca: \"3 parça, 5 kombin. Hazır mısın?\"\nSahne 1 — Hardal kazak + antrasit pantolon.\nSahne 2 — Aynı kazak, kestane etekle.\nSahne 3 — Yün palto ile dış mekân.\nKapanış: \"Hepsi yerli üretim.\"\n\nAçıklama: Kış koleksiyonu mağazalarda ve online. #EgeTekstil #KışKombini #YerliÜretim",
                    'at' => [[6, '15:00'], [2, '10:10']],
                ],
                [
                    'title' => 'Atölye belgeseli — YouTube', 'type' => T::YouTube, 'status' => S::Draft, 'due' => 15,
                    'brief' => 'Denizli atölyesini anlatan 5 dakikalık mini belgesel için başlık ve açıklama.',
                    'body' => null,
                    'at' => [[4, '09:15']],
                ],
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * @param  list<array{title:string, type:T, status:S, due:int, brief:string, body:?string, first_body?:string, at:list<array{0:int,1:string}>, note?:string, image?:string, owner?:User}>  $items
     */
    private function contents(Customer $customer, User $am, User $client, array $items): void
    {
        Carbon::setTestNow(); // the previous customer left the clock in the past
        $today = now(Content::TIMEZONE);

        foreach ($items as $item) {
            $owner = $item['owner'] ?? $am;
            $note = $item['note'] ?? null;
            $steps = $this->path($item['status'], $note !== null);
            $times = array_map(
                fn (array $at) => $today->copy()->subDays($at[0])->setTimeFromTimeString($at[1]),
                $item['at'],
            );

            if (count($times) !== count($steps) + 1) {
                throw new LogicException("Seed history of \"{$item['title']}\" needs ".(count($steps) + 1).' timestamps.');
            }

            Carbon::setTestNow(array_shift($times));

            $content = Content::create([
                'customer_id' => $customer->id,
                'title' => $item['title'],
                'type' => $item['type'],
                'brief' => $item['brief'],
                'body' => $item['first_body'] ?? $item['body'],
                'due_date' => $today->copy()->addDays($item['due'])->toDateString(),
                'assignee_id' => $owner->id,
            ]);

            if (isset($item['image'])) {
                $bytes = (string) file_get_contents(database_path("seeders/images/{$item['image']}.jpg"));
                $image = ContentImage::store($content, $bytes, 'image/jpeg', null);
                $content->forceFill(['image_id' => $image->id])->save();
            }

            $this->transitions->recordCreation($content, $owner);

            foreach ($steps as $i => [$to, $actor, $stepNote]) {
                Carbon::setTestNow($times[$i]);
                // The revision round really changes the text: v1 is first_body, the resubmitted version is body.
                if ($to === S::InReview && $content->status === S::RevisionRequested && isset($item['first_body'])) {
                    $content->update(['body' => $item['body']]);
                }
                $user = $actor === 'am' ? $owner : $client;
                $content = $this->transitions->apply($content, $to, $user, $stepNote ? $note : null);
            }
        }
    }

    /**
     * Image URLs carry the image id and are cached as immutable. `demo:reset` recreates the
     * tables, so ids would restart at 1 and browsers would keep showing the previous demo's
     * bytes under the same URL. Starting the sequence at the current Unix time keeps every
     * reset's ids above all earlier ones.
     */
    private function startImageIdsAtNow(): void
    {
        DB::statement(
            "SELECT setval(pg_get_serial_sequence('content_images', 'id'), GREATEST(?, (SELECT COALESCE(MAX(id), 0) FROM content_images)))",
            [time()],
        );
    }

    /**
     * Steps from draft to the target status. When a revision note is given,
     * approved/published contents go through one revision round first.
     *
     * @return list<array{0:S,1:string,2:bool}>
     */
    private function path(S $target, bool $withRevision): array
    {
        $submit = [S::InReview, 'am', false];
        $revise = [S::RevisionRequested, 'client', true];
        $approve = [S::Approved, 'client', false];
        $publish = [S::Published, 'am', false];

        return match ($target) {
            S::Draft => [],
            S::InReview => [$submit],
            S::RevisionRequested => [$submit, $revise],
            S::Approved => $withRevision ? [$submit, $revise, $submit, $approve] : [$submit, $approve],
            S::Published => $withRevision ? [$submit, $revise, $submit, $approve, $publish] : [$submit, $approve, $publish],
        };
    }

    private function user(string $email, UserRole $role, ?Customer $customer = null): User
    {
        return User::create([
            'name' => self::ACCOUNTS[$email],
            'email' => $email,
            'avatar_url' => self::AVATARS[$email],
            'password' => self::password(),
            'role' => $role,
            'customer_id' => $customer?->id,
        ]);
    }
}
