# Approvely — Müşteri ve İçerik Onay Platformu

Ajans hesap yöneticilerinin içerik hazırlayıp müşteri onayına sunduğu, müşterinin onayladığı ya da notla revizyon istediği bir MVP.

**Canlı demo:** <canlı-adres>

| Rol | E-posta |
|---|---|
| Hesap yöneticisi | `elif@ajans.test` |
| Müşteri onaycısı (Delta Otel) | `ayse@deltaotel.test` |

Canlı demonun şifresi teslim e-postasında paylaşılmıştır (repodaki `test-only-demo-password` yalnızca lokal geliştirme içindir; canlıda `DEMO_PASSWORD` ortam değişkeniyle değiştirilir). Diğer hesaplar: `can@ajans.test`, `burak@akdenizgida.test`, `selin@mavitekstil.test`. Lokal geliştirmede giriş ekranında tek tıkla giriş butonları vardır.

> Backend ücretsiz Render planında çalışır; uzun süre istek gelmezse ilk açılış 30–50 sn sürebilir. Giriş ekranı sunucuyu otomatik uyandırır.

## Özellikler

- **Onay akışı:** Taslak → Onayda → Revizyon istendi → Onaylandı → Yayında. Geçersiz geçişler sunucuda reddedilir (422), yanlış rol 403 alır.
- **İki rol, veri izolasyonu:** müşteri yalnızca kendi firmasının içeriklerini görür, taslakları hiç görmez (başka firmanın içeriğine erişim 404).
- **Geçmiş:** her durum değişikliği kim / ne zaman / not / o anki metnin kopyası ve versiyonuyla, yalnızca eklenebilir şekilde saklanır.
- **Onay ekranı:** solda "senin sıran / müşteride" kuyruğu, sağda içerik. Müşteri metinde cümle seçip numaralı not bırakır, notlar tek revizyon isteği olarak gider; yeni sürümde önceki sürümle kelime farkı gösterilir.
- **Kanallar:** Instagram, Facebook, LinkedIn, X, TikTok, YouTube, E-posta, Blog, Banner, Video senaryosu. Her içerik kendi kanalının biçiminde önizlenir (gönderi kartı, dikey/yatay video kapağı, e-posta…).
- **Özet ekranı:** onay bekleyen / revizyon / geciken sayıları, ortalama onay süresi, taslaktan yayına onay hattı ve ilk turda onay oranı (hafta/ay/çeyrek), haftalık teslim dağılımı, müşteri bazında durum dağılımı.
- **AI (Gemini):** brief'ten taslak metin üretme ve müşterinin revizyon notunu metne uygulama. Çıktı mevcut metinle farkı gösterilen bir öneri olarak gelir; uygulanmadan metin değişmez.
- İçerik listesi (durum sekmeleri) ve pano görünümü, kanal/müşteri/"benim sıram" filtreleri (URL'de saklanır), ay/hafta takvimi, hareket akışı, müşteri kartları. Masaüstü ve mobil uyumlu.

## Mimari

```
Tarayıcı ──► Vercel: Nuxt 4 (SSR) ── /backend/** proxy ──► Render: Laravel 13 API (Docker) ──► Neon: PostgreSQL 17
                                                               └──► Gemini API
```

Tarayıcı yalnızca Nuxt origin'iyle konuşur; Laravel'e Nuxt sunucusu üzerinden gidilir. Sanctum session cookie'si birinci taraf ve `HttpOnly` kalır, CORS ve token saklama sorunu olmaz. Ayrıntılar ve gerekçeler: [docs/NOT.md](docs/NOT.md).

```
api/   Laravel API — app/Domain/Approval (onay akışı), app/Domain/Ai (AI katmanı), tests/
web/   Nuxt 4 + Nuxt UI arayüzü
docs/  Teslim notu, tasarım dokümanı ve uygulama planı
```

## Lokal kurulum

Gereksinimler: PHP 8.4, Composer, Node 22+, Docker.

```bash
docker compose up -d db                 # PostgreSQL 17 → localhost:54329 (onay, onay_test)

cd api
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed              # demo hesaplar ve içerikler
php artisan serve --port=8000

cd ../web
npm install
npm run dev                             # http://localhost:3000
```

AI varsayılan olarak `AI_DRIVER=fake` ile çalışır (anahtar gerekmez). Gerçek çağrı için `api/.env` içinde `AI_DRIVER=gemini` ve `GEMINI_API_KEY` tanımlayın. Canlıda `AI_DAILY_LIMIT` ile günlük toplam AI isteği sınırlanır.

Demo verisini sıfırlamak: `php artisan demo:reset`

## Testler

```bash
cd api && ./vendor/bin/pest
```

93 test, PostgreSQL üzerinde çalışır (SQLite değil — CHECK constraint'ler ve satır kilidi gerçek veritabanında doğrulanır). Kapsam: geçerli 5 geçişin her biri, geçersiz 20 geçişin hepsi, yanlış rol, başka müşteri, bayat istek / eşzamanlılık, boş metinle gönderim, düzenleme kilidi, izolasyon (liste, detay, geçiş, AI), dashboard sayımları, AI sürücüsü (bozuk JSON, timeout, model fallback). CI: GitHub Actions.
