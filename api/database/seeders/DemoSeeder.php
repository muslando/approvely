<?php

namespace Database\Seeders;

use App\Domain\Approval\TransitionService;
use App\Enums\ContentStatus as S;
use App\Enums\ContentType as T;
use App\Enums\UserRole;
use App\Models\Content;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo accounts (password: test-only-demo-password) and realistic contents in every status.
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

    public static function password(): ?string
    {
        $password = config('demo.password');

        if (app()->environment('local', 'testing')) {
            return $password ?: 'test-only-demo-password';
        }

        return is_string($password) && trim($password) !== '' && $password !== 'test-only-demo-password'
            ? $password : null;
    }

    public function run(): void
    {
        if (self::password() === null) {
            return;
        }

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

        $now = now();

        try {
            // [title, type, target status, due offset (days), brief, body, revision note]
            $this->contents($delta, $elif, $ayse, [
                ['Kış kampanyası — Instagram', T::Instagram, S::InReview, 1,
                    'Kış sezonu erken rezervasyon kampanyası. Hedef: aileler. %20 indirim, 15 Aralık\'a kadar.',
                    "❄️ Kışın en sıcak kaçamağı Delta'da!\n\n15 Aralık'a kadar yapılan erken rezervasyonlarda %20 indirim sizi bekliyor. Kapalı havuz, spa ve çocuk kulübüyle tüm aile için sıcacık bir tatil.\n\n#DeltaOtel #KışTatili #ErkenRezervasyon #Antalya"],
                ['Blog: Antalya kış rehberi', T::Blog, S::RevisionRequested, 3,
                    'Kış sezonunda Antalya\'ya gelen aileler için otel çevresi rehberi, sıcak ton.',
                    "Antalya'da kış, denizin hâlâ ılık olduğu, sokakların sakinleştiği ve şehrin asıl ruhunu gösterdiği mevsimdir.\n\n## Kaleiçi'nde bir sabah\nDar sokaklarda kahvaltı, ardından Hadrian Kapısı'na kısa bir yürüyüş…\n\n## Düden Şelalesi\nKış yağmurlarıyla en coşkulu hâline kavuşan şelale, otelimize 20 dakika uzaklıkta.\n\n## Akşam: Spa ve sıcak bir çorba\nGünü otelimizin spa merkezinde tamamlayın.",
                    'Daha kısa olsun, 15 Aralık kampanya tarihini ekleyin.'],
                ['Yılbaşı bülteni', T::Email, S::InReview, -2,
                    'Yılbaşı gala yemeği ve konaklama paketi duyurusu, mevcut misafir listesine.',
                    "Konu: Yeni yıla Delta'da merhaba deyin\n\nSevgili misafirimiz,\n\n31 Aralık gecesi canlı müzik ve özel gala menüsüyle yeni yılı birlikte karşılayalım. Gala + 2 gece konaklama paketimiz sınırlı sayıdadır.\n\nYerinizi şimdiden ayırtın."],
                ['Açılış banner\'ı — spa', T::Banner, S::Approved, 5,
                    'Yenilenen spa merkezi için web sitesi ana sayfa banner\'ı.',
                    "Yenilenen spa'mızla tanışın\nİlk ziyaretinizde masaj seanslarında %15 indirim",
                    'Alt metinde indirim oranını belirtin.'],
                ['Ekim bülteni', T::Email, S::Published, -20,
                    'Ekim ayı etkinlikleri ve sonbahar menüsü.',
                    "Konu: Sonbaharın lezzetleri Delta'da\n\nEkim boyunca şefimizin sonbahar menüsü ve hafta sonu şarap tadımlarıyla sizi bekliyoruz."],
                ['Yılbaşı gala daveti — video', T::VideoScript, S::Draft, 10,
                    '30 saniyelik Reels videosu: gala gecesi atmosferi, canlı müzik, havai fişek. Samimi ve heyecanlı ton.',
                    null],
                ['Bahar erken rezervasyon', T::Instagram, S::Draft, -1,
                    'Bahar 2027 erken rezervasyon dönemi açılıyor; %25 indirim, 31 Ocak\'a kadar.',
                    "🌸 Baharı şimdiden planlayın! 31 Ocak'a kadar %25 erken rezervasyon indirimi."],
                ['Spa paketi — LinkedIn', T::LinkedIn, S::RevisionRequested, 2,
                    'Kurumsal misafirler için hafta içi spa + toplantı paketi. Profesyonel ton.',
                    "Ekibinizle bir gün şehirden uzaklaşın.\n\nDelta Otel'in hafta içi toplantı + spa paketiyle sabah verimli bir oturum, öğleden sonra yenilenme. 10 kişiye kadar ekipler için özel fiyat.\n\n#KurumsalEtkinlik #DeltaOtel #Antalya",
                    'Ton daha resmi olsun, fiyat bilgisini çıkaralım.'],
                ['Kahvaltı menüsü — Facebook', T::Facebook, S::InReview, 4,
                    'Yeni açık büfe kahvaltı menüsü duyurusu, aile kitlesi.',
                    "Güne Delta'da başlamanın en güzel yolu: yenilenen açık büfe kahvaltımız! Yöresel peynirler, taze sıkma meyve suları ve çocuklara özel köşe sizi bekliyor. 🍳"],
            ], $now);

            $this->contents($akdeniz, $elif, $burak, [
                ['Yeni zeytinyağı serisi lansmanı', T::Instagram, S::InReview, 2,
                    'Erken hasat zeytinyağı serisinin lansmanı. Vurgu: Ayvalık, soğuk sıkım.',
                    "🫒 Erken hasadın en taze hâli!\n\nAyvalık'ın zeytinliklerinden, soğuk sıkım yeni serimiz raflarda. Yeşil, meyvemsi ve hafif acımsı.\n\n#AkdenizGıda #Zeytinyağı #ErkenHasat"],
                ['Blog: Akdeniz mutfağında 5 tarif', T::Blog, S::Approved, -1,
                    'Zeytinyağlı 5 pratik tarif, SEO odaklı, ürün linkleriyle.',
                    "Akdeniz mutfağı sadeliğin ve iyi malzemenin mutfağıdır. İşte zeytinyağının yıldız olduğu beş pratik tarif.\n\n## 1. Zeytinyağlı enginar\n## 2. Fırında sebzeli bulgur\n## 3. Limonlu kinoa salatası\n## 4. Zeytinyağlı taze fasulye\n## 5. Portakallı zeytinyağlı kek"],
                ['Menü görselleri metinleri', T::Banner, S::RevisionRequested, -3,
                    'Restoran iş ortakları için menü kartı görsel metinleri.',
                    "Sızma Zeytinyağı — 1 L\nErken hasat, soğuk sıkım",
                    'Ürün isimleri katalogdakiyle aynı olmalı: "Natürel Sızma Zeytinyağı 1 L".'],
                ['Kasım e-bülteni', T::Email, S::Published, -10,
                    'Kasım kampanyaları ve yeni ürünler.',
                    "Konu: Kasım'da sofralar Akdeniz'den\n\nYeni ürünlerimiz ve bu aya özel kampanyalarımızla tanışın."],
                ['Fuar tanıtım videosu', T::VideoScript, S::Draft, 14,
                    'Gıda fuarında stand tanıtımı için 45 saniyelik video senaryosu.',
                    null],
                ['Yılbaşı hediye kutusu', T::Instagram, S::InReview, 6,
                    'Kurumsal yılbaşı hediye kutusu: zeytinyağı, nar ekşisi, kuru domates.',
                    "🎁 Yeni yıl hediyesi lezzetli olsun!\n\nZeytinyağı, nar ekşisi ve güneşte kurutulmuş domatesten oluşan kurumsal hediye kutularımız için sipariş zamanı.\n\n#AkdenizGıda #KurumsalHediye"],
                ['Hasat günü etkinliği — Facebook', T::Facebook, S::Draft, 9,
                    'Ayvalık\'ta zeytin hasat günü etkinliğine davet; aileler ve takipçiler.',
                    null],
                ['Zeytinyağı ipucu — X', T::X, S::Published, -6,
                    'Kısa ipucu: zeytinyağı nasıl saklanır.',
                    'Zeytinyağını ışıktan ve ısıdan uzak, kapağı sıkıca kapalı saklayın; tazeliği aylarca korunur. 🫒 #AkdenizGıda'],
            ], $now, assigneeOverride: [5 => $can]);

            $this->contents($ege, $can, $selin, [
                ['Kış koleksiyonu lookbook', T::Blog, S::InReview, 4,
                    'Kış koleksiyonu lookbook yazısı; kumaş ve renk paleti vurgusu.',
                    "Bu kış koleksiyonumuzda toprak tonları ve yün karışımlı kumaşlar başrolde.\n\n## Renk paleti\nKestane, hardal ve antrasit.\n\n## Kumaşlar\nYerli üretim yün karışımlar ve organik pamuk."],
                ['Black Friday banner', T::Banner, S::Published, -5,
                    'Black Friday web banner\'ı.',
                    "Black Friday'de tüm koleksiyonda %40'a varan indirim\nSadece 27–30 Kasım"],
                ['Instagram: kumaş hikâyesi', T::Instagram, S::RevisionRequested, 2,
                    'Bir kumaşın iplikten mağazaya yolculuğu. Kurumsal ama sıcak.',
                    "🧵 Bir kazağın hikâyesi iplikle başlar…\n\nDenizli'deki atölyemizde dokunan kumaşlarımız, ustalarımızın elinden geçerek size ulaşıyor. #EgeTekstil",
                    'Ton daha kurumsal olmalı, emoji kullanmayalım.'],
                ['B2B bayi e-postası', T::Email, S::Approved, 3,
                    'Bayilere yeni sezon sipariş takvimi duyurusu.',
                    "Konu: 2027 İlkbahar sezonu sipariş takvimi\n\nDeğerli iş ortağımız,\n\nİlkbahar sezonu ön sipariş dönemimiz 5 Aralık'ta başlıyor. Katalog ve fiyat listesi ektedir."],
                ['Sürdürülebilirlik raporu duyurusu', T::Blog, S::Draft, 12,
                    '2026 sürdürülebilirlik raporunun öne çıkanları: su tasarrufu, geri dönüştürülmüş elyaf.',
                    null],
                ['Fabrika turu videosu', T::VideoScript, S::InReview, -4,
                    'Fabrika turu, 60 saniye, işe alım ve marka bilinirliği amaçlı.',
                    "Sahne 1 — Görüntü: Sabah, fabrika kapısı açılıyor. / Dış ses: \"Her gün 400 kişi aynı kapıdan geçiyor.\"\nSahne 2 — Görüntü: Dokuma tezgâhları. / Dış ses: \"Ve her biri bir hikâye dokuyor.\""],
                ['Yeni koleksiyon — TikTok', T::TikTok, S::InReview, 5,
                    'Kış koleksiyonu için 30 saniyelik kombin videosu; genç kitle.',
                    "Kanca: \"3 parça, 5 kombin. Hazır mısın?\"\nSahne 1 — Hardal kazak + antrasit pantolon.\nSahne 2 — Aynı kazak, kestane etekle.\nSahne 3 — Yün palto ile dış mekân.\nKapanış: \"Hepsi yerli üretim.\"\n\nAçıklama: Kış koleksiyonu mağazalarda ve online. #EgeTekstil #KışKombini #YerliÜretim"],
                ['Atölye belgeseli — YouTube', T::YouTube, S::Draft, 15,
                    'Denizli atölyesini anlatan 5 dakikalık mini belgesel için başlık ve açıklama.',
                    null],
            ], $now);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * @param  list<array{0:string,1:T,2:S,3:int,4:string,5:?string,6?:string}>  $items
     * @param  array<int, User>  $assigneeOverride
     */
    private function contents(Customer $customer, User $am, User $client, array $items, Carbon $now, array $assigneeOverride = []): void
    {
        foreach ($items as $i => $item) {
            [$title, $type, $target, $dueOffset, $brief, $body] = $item;
            $note = $item[6] ?? null;
            $owner = $assigneeOverride[$i] ?? $am;

            // Spread history over the past days so the timeline looks real.
            $clock = $now->copy()->subDays(6 + $i)->setTime(9, 0);
            Carbon::setTestNow($clock);

            $content = Content::create([
                'customer_id' => $customer->id,
                'title' => $title,
                'type' => $type,
                'brief' => $brief,
                'body' => $body,
                'due_date' => $now->copy()->setTimezone(Content::TIMEZONE)->addDays($dueOffset)->toDateString(),
                'assignee_id' => $owner->id,
            ]);
            $this->transitions->recordCreation($content, $owner);

            foreach ($this->path($target, $note !== null) as [$to, $actor, $stepNote]) {
                $clock = $clock->copy()->addHours(5);
                Carbon::setTestNow($clock);
                $user = $actor === 'am' ? $owner : $client;
                $content = $this->transitions->apply($content, $to, $user, $stepNote === true ? $note : null);
            }
        }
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
            S::Published => [$submit, $approve, $publish],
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
