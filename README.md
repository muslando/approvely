# Approvely

Ajanslar için müşteri ve içerik onay platformu. Hesap yöneticisi içeriği hazırlar ve müşteri onayına sunar; müşteri onaylar ya da metne not bırakarak revizyon ister. Her adım geçmişe yazılır.

## Özellikler

- **Onay akışı:** Taslak → Onayda → Revizyon istendi → Onaylandı → Yayında. Geçişler sunucuda tek bir kural tablosundan denetlenir; geçersiz geçiş 422, yetkisiz rol 403 alır.
- **İki rol ve veri izolasyonu:** hesap yöneticisi tüm müşterileri yönetir; müşteri onaycısı yalnızca kendi firmasının içeriklerini görür, taslakları hiç görmez.
- **Geçmiş:** her durum değişikliği kim, ne zaman, hangi not ve o anki metnin kopyasıyla, yalnızca eklenebilir şekilde saklanır. Yeni sürümde önceki sürümle kelime farkı gösterilir.
- **Onay ekranı:** müşteri metinde cümle seçip numaralı not bırakır; notlar tek bir revizyon isteği olarak gider.
- **Kanallar:** Instagram, Facebook, LinkedIn, X, TikTok, YouTube, e-posta, blog, banner ve video senaryosu; her içerik kendi kanalının biçiminde önizlenir.
- **Özet ekranı:** onay bekleyen, revizyondaki ve geciken içerikler, ortalama onay süresi, ilk turda onay oranı ve müşteri bazında durum dağılımı.
- **Yapay zekâ:** brief'ten taslak metin, revizyon notunu metne uygulama ve içerik görseli üretimi. Metin önerileri mevcut metinle farkı gösterilerek gelir; kullanıcı uygulamadan metin değişmez.
- Liste ve pano görünümü, URL'de saklanan filtreler, ay/hafta takvimi, hareket akışı, medya galerisi. Masaüstü ve mobil uyumlu.

## Mimari

```
Tarayıcı ──► Nuxt 4 (SSR) ── /backend/** proxy ──► Laravel 13 API ──► PostgreSQL 17
                                                        └──► AI sağlayıcıları (metin, görsel)
```

Tarayıcı yalnızca Nuxt ile konuşur; API'ye Nuxt sunucusu üzerinden gidilir. Böylece Sanctum oturum çerezi birinci taraf ve `HttpOnly` kalır, token tarayıcıda saklanmaz ve CORS sorunu oluşmaz. Kararlar ve gerekçeleri: [docs/NOT.md](docs/NOT.md).

```
api/   Laravel API: app/Domain/Approval (onay akışı), app/Domain/Ai (AI katmanı), tests/
web/   Nuxt 4 + Nuxt UI arayüzü
docs/  Mimari kararlar, ölçeklenme ve geliştirme notu
```

## Lokal kurulum

Gereksinimler: PHP 8.4, Composer, Node 22+, Docker.

```bash
docker compose up -d db                 # PostgreSQL 17 → localhost:54329

cd api
composer install
cp .env.example .env && php artisan key:generate
# .env içinde DEMO_PASSWORD'e bir parola yazın (varsayılan yok)
php artisan migrate --seed              # demo hesaplar ve içerikler
php artisan serve --port=8000

cd ../web
cp .env.example .env                    # aynı DEMO_PASSWORD
npm install
npm run dev                             # http://localhost:3000
```

`DEMO_PASSWORD` tanımlıysa lokal giriş ekranında her rol için tek tıkla giriş düğmeleri çıkar. Demo verisini sıfırlamak için: `php artisan demo:reset`.

AI varsayılan olarak sahte sürücüyle çalışır, anahtar gerekmez. Gerçek çağrılar için `api/.env` içinde:

| Değişken | Açıklama |
|---|---|
| `AI_DRIVER=gemini`, `GEMINI_API_KEY` | Metin üretimi |
| `AI_IMAGE_DRIVER=cloudflare`, `CLOUDFLARE_ACCOUNT_ID`, `CLOUDFLARE_API_TOKEN` | Görsel üretimi |
| `AI_DAILY_LIMIT` | Günlük toplam AI isteği sınırı |

## Testler

```bash
cd api && ./vendor/bin/pest             # 179 test, PostgreSQL üzerinde
cd web && npm test                      # Vitest
```

API testleri SQLite yerine gerçek PostgreSQL üzerinde çalışır; CHECK kısıtları ve satır kilidi böylece gerçekten doğrulanır. Kapsam: geçerli beş geçişin her biri ve geçersiz geçişlerin tamamı, yanlış rol, başka müşterinin içeriği, eşzamanlı ve bayat istekler, düzenleme kilidi, veri izolasyonu, özet sayımları ve AI sürücüsü hata durumları. Testler her push'ta GitHub Actions'ta koşar.
