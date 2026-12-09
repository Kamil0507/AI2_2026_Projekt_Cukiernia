# Plan projektu — System zamówień w cukierni z odbiorem osobistym

> Dokument roboczy zespołu. **Nie jest dokumentacją oddawaną na zaliczenie** — tą jest wyłącznie
> krótki `Readme.md`. Przed oddaniem projektu ten plik usuwamy z repo (albo przenosimy do brancha `docs`).

---

## 1. Założenia

Aplikacja do obsługi małej cukierni, która przyjmuje zamówienia online **wyłącznie z odbiorem
osobistym** w wybranym punkcie i o wybranej porze. Odwzorowujemy mechaniki sklepu
WordPress + WooCommerce (katalog, warianty, koszyk, checkout, statusy zamówień, kupony,
recenzje, role, raporty), zastępując wysyłkę **rezerwacją slotu odbioru** i **limitami dziennej
produkcji** — to daje naturalną logikę biznesową, operacje na datach i operacje pieniężne.

**Aspekt biznesowy:** cukiernia ma skończoną moc produkcyjną. Tort trzeba zamówić z wyprzedzeniem,
dziennie da się upiec N sztuk danego wyrobu, a przy ladzie w danym kwadransie da się obsłużyć
M odbiorów. Cały system kręci się wokół tych trzech ograniczeń.

### Role

| Rola | WooCommerce | Co może |
|---|---|---|
| Gość | `visitor` | katalog, karty produktów, recenzje, punkty odbioru, koszyk sesyjny |
| Klient | `customer` | zamówienia, profil, recenzje, ulubione, punkty lojalnościowe, TOTP |
| Cukiernik / obsługa | `shop_manager` | kolejka zamówień, statusy, produkty, kategorie, sloty, limity produkcji, moderacja recenzji |
| Administrator | `administrator` | wszystko + użytkownicy, kupony, ustawienia, raporty |

---

## 2. Mapowanie mechanik WooCommerce → nasz system

| WooCommerce | U nas | Uwagi |
|---|---|---|
| Produkt prosty / wariantowy | `products` + `product_variants` | wariant = rozmiar tortu (Ø18/Ø24), waga, liczba porcji |
| Atrybuty i opcje | `product_addons` + `product_addon_options` | napis na torcie (pole tekstowe), świeczki, pudełko ozdobne, bez laktozy |
| Kategorie (hierarchiczne) | `categories.parent_id` | Torty → Urodzinowe / Weselne |
| Galeria zdjęć produktu | `product_images` | upload w backendzie, oryginalne proporcje we froncie |
| Stan magazynowy / backorders | `daily_capacities` | limit sztuk na konkretny **dzień**, nie globalny stan |
| Strefy i metody wysyłki | `pickup_points` + `pickup_slots` | punkt odbioru + 15-minutowy slot z limitem obsługi |
| Koszyk (sesja / persistent cart) | `carts` + `cart_items` | gość po `session_token`, klient po `user_id`, scalanie przy logowaniu |
| Checkout | `POST /orders` | walidacja slotu, limitów, kuponu, przeliczenie kwot w transakcji DB |
| Zamówienie + statusy | `orders.status` + `order_status_history` | maszyna stanów, patrz §5 |
| Pozycje zamówienia (snapshot) | `order_items` | zamrożona nazwa, SKU, cena, VAT, dodatki |
| Kupony rabatowe | `coupons` + `coupon_usages` | procent / kwota, limity użyć, daty ważności, min. koszyk |
| Podatki | `products.tax_rate` | 5% wyroby ciastkarskie, 8% napoje, 23% akcesoria |
| Metody płatności | `orders.payment_method` | `on_pickup` (płatność przy odbiorze) i `online` (symulowana) |
| Recenzje produktów + moderacja | `reviews.status` | tylko po odebranym zamówieniu (*verified purchase*) |
| Lista życzeń (wtyczka) | `favorites` | |
| Punkty lojalnościowe (wtyczka) | `loyalty_transactions` | 1 pkt / 10 zł, 100 pkt = 10 zł rabatu |
| Raporty sprzedaży | `/admin/reports/*` | sprzedaż, top produkty, obłożenie slotów |
| Ustawienia sklepu | `settings` | lead time, próg darmowego pudełka, kurs punktów |

---

## 3. Stos technologiczny

**Backend**
- PHP 8.4, Laravel 13.x
- PostgreSQL 18
- JWT — `php-open-source-saver/jwt-auth` (gdyby nie było zgodne z Laravel 13: własny guard na `firebase/php-jwt`)
- `darkaonline/l5-swagger` — OpenAPI 3 z adnotacji
- `pragmarx/google2fa` + `bacon/bacon-qr-code` — TOTP
- `intervention/image` — miniatury i walidacja obrazków
- `barryvdh/laravel-dompdf` — raporty PDF
- API Resources (transformacja odpowiedzi), Form Requests (walidacja), Policies (autoryzacja zasobów)

**Frontend**
- Angular 20 (standalone components, signals, `provideHttpClient` z interceptorami)
- Angular Material — slidery, date/time pickery, toggle, chipsy, stepper
- `ng2-charts` / Chart.js — wykresy
- Theming Material (jasny/ciemny motyw, zapis w `localStorage`)
- Wszystkie formularze z atrybutem `novalidate` (wymóg na demonstracji)

**Środowisko**
- Docker Compose: `db` (postgres:18), `api` (php-fpm + nginx), `web` (node:22 → nginx), `mailpit` (podgląd maili resetu hasła)
- Node 22, Angular CLI 20
- Repozytorium: GitHub, branch per zadanie, PR do `main`

> **Do zgłoszenia prowadzącemu:** używamy Mailpit w kontenerze do podglądu maili (reset hasła).
> Jeśli nie wolno — przechodzimy na `MAIL_MAILER=log`.

---

## 4. Model danych

Bez procedur składowanych, funkcji i wyzwalaczy — cała logika w PHP (wymóg).

### Konta i bezpieczeństwo
```
users              id, name, surname, email (unique), password, phone, role (enum: admin|staff|customer),
                   is_active, email_verified_at, avatar_path, loyalty_points (int),
                   totp_secret (nullable, encrypted), totp_enabled (bool), totp_confirmed_at,
                   no_show_count (int), created_at, updated_at
password_resets    email, token, created_at
refresh_tokens     id, user_id, token_hash, expires_at, revoked_at
```

### Katalog
```
categories         id, parent_id (FK self, nullable), name, slug (unique), description,
                   image_path, position (int), is_active
products           id, category_id, name, slug (unique), sku (unique), short_description, description,
                   price_net (decimal 10,2), tax_rate (decimal 4,2), type (simple|variable),
                   unit (piece|kg), lead_time_hours (int), allergens (jsonb), is_active, is_featured,
                   avg_rating (decimal 3,2), reviews_count (int), sold_count (int), published_at
product_images     id, product_id, path, alt, position, is_primary (bool)
product_variants   id, product_id, name, sku, price_net, weight_g (int), servings (int), is_active
product_addons     id, product_id, name, type (text|select|checkbox), is_required, max_length
addon_options      id, addon_id, label, price_net
```

### Produkcja i odbiór
```
pickup_points      id, name, street, city, postal_code, phone, latitude, longitude,
                   opening_hours (jsonb), is_active
pickup_slots       id, pickup_point_id, slot_date (date), start_time, end_time,
                   capacity (int), reserved_count (int)         -- unique(point, date, start_time)
daily_capacities   id, product_id (nullable = limit ogólny), capacity_date (date),
                   max_quantity (int), reserved_quantity (int)  -- unique(product_id, capacity_date)
```

### Koszyk
```
carts              id, user_id (nullable), session_token (nullable, unique), coupon_id, expires_at
cart_items         id, cart_id, product_id, variant_id (nullable), quantity,
                   unit_price_net (snapshot), addons (jsonb)
```

### Transakcje — **tabela transakcji wymagana przez prowadzącego: `orders`**
```
orders             id, number (unique, np. CK-2027-000123), user_id, pickup_point_id, pickup_slot_id,
                   pickup_at (datetime), status (enum, §5), payment_method (on_pickup|online),
                   payment_status (unpaid|paid|refunded),
                   subtotal_net, tax_total, discount_total, loyalty_discount, total_gross (decimal 10,2),
                   coupon_id, coupon_code (snapshot), points_earned, points_spent,
                   customer_note, internal_note, ready_at, picked_up_at, cancelled_at, cancel_reason,
                   created_at, updated_at
order_items        id, order_id, product_id, variant_id, name_snapshot, sku_snapshot,
                   unit_price_net, tax_rate, quantity, addons (jsonb), line_total_gross
order_status_history id, order_id, from_status, to_status, changed_by (user_id), comment, created_at
```

### Promocje i lojalność
```
coupons            id, code (unique), description, type (percent|fixed_cart|fixed_product), value,
                   min_cart_total, max_discount, starts_at, ends_at,
                   usage_limit, usage_limit_per_user, used_count, is_active
coupon_products    coupon_id, product_id        -- ograniczenie do produktów
coupon_categories  coupon_id, category_id       -- ograniczenie do kategorii
coupon_usages      id, coupon_id, user_id, order_id, discount_amount, used_at
loyalty_transactions id, user_id, order_id (nullable), points (+/-), type (earn|spend|adjust|refund), description
```

### Pozostałe
```
reviews            id, product_id, user_id, order_id, rating (1-5), title, content,
                   status (pending|approved|rejected), moderated_by, moderated_at
favorites          user_id, product_id          -- PK złożony
settings           key (PK), value (jsonb), description
```

**Typy inne niż tekst:** `decimal` (kwoty), `int` (ilości, punkty), `bool` (flagi), `date` / `time` /
`timestamp` (sloty, ważność kuponów), `enum` (statusy, role), `jsonb` (alergeny, dodatki, godziny otwarcia).

**Zasoby licznie występujące (SFWP backend + duże seedery):** `products` (~400), `orders` (~1500),
`order_items` (~5000), `reviews` (~2000), `pickup_slots` (~3000), `loyalty_transactions` (~3000),
`users` (~200).

---

## 5. Logika biznesowa

### Maszyna stanów zamówienia
```
            ┌──────────────────────────────────────────┐
new ──▶ confirmed ──▶ in_production ──▶ ready ──▶ picked_up   (stan końcowy)
 │          │               │             │
 └──────────┴───────────────┴─────────────┴──▶ cancelled      (stan końcowy)
                                          └──▶ no_show        (stan końcowy)
```
- przejścia tylko „do przodu"; każde zapisywane w `order_status_history` z autorem i komentarzem,
- `confirmed` → `in_production` → `ready` może zmieniać cukiernik/obsługa i admin,
- `cancelled` przez klienta tylko ze stanu `new`/`confirmed` i nie później niż **24 h** przed `pickup_at`
  (dla tortów na zamówienie — `lead_time_hours` produktu); później wyłącznie obsługa,
- `no_show` ustawiane przez obsługę po upływie slotu; zwiększa `users.no_show_count`,
  a przy 3 „nieodebranych" konto traci możliwość płatności przy odbiorze (zostaje tylko online).

### Walidacja terminu odbioru (`POST /orders`)
1. slot istnieje, należy do wybranego punktu, jest w przyszłości i mieści się w godzinach otwarcia,
2. `reserved_count < capacity` — inaczej 422 `slot_full`,
3. `pickup_at >= now + max(lead_time_hours pozycji koszyka)` — tort 48 h, pączki 4 h,
4. dla każdej pozycji: `daily_capacities(product, data) → reserved + qty <= max_quantity`,
5. wszystko w jednej transakcji DB z blokadą wierszy (`lockForUpdate`), żeby dwóch klientów
   nie zarezerwowało ostatniego tortu.

Anulowanie zwalnia `pickup_slots.reserved_count` i `daily_capacities.reserved_quantity`,
zwraca wydane punkty i wycofuje wpis z `coupon_usages`.

### Przeliczanie kwot (kolejność ma znaczenie)
```
1. linia:        unit_price_net * qty + suma(addon_options.price_net) * qty
2. subtotal_net: suma linii
3. kupon:        percent → subtotal_net * value%   (ograniczone przez max_discount)
                 fixed_cart → min(value, subtotal_net)
                 fixed_product → value * qty pozycji objętych kuponem
                 rabat rozkładany proporcjonalnie na linie (żeby poprawnie policzyć VAT)
4. VAT:          per linia, od kwoty po rabacie, wg products.tax_rate; zaokrąglenie do groszy
5. punkty:       points_spent / 10 = złotówki rabatu, max 20% total_gross
6. total_gross = subtotal_net - discount_total + tax_total - loyalty_discount
7. naliczenie:   points_earned = floor(total_gross / 10), księgowane dopiero przy statusie picked_up
```

### Walidacja kuponu
aktywny • `now` w `[starts_at, ends_at]` • `used_count < usage_limit` •
użycia klienta `< usage_limit_per_user` • `subtotal_net >= min_cart_total` •
koszyk zawiera produkt/kategorię z listy ograniczeń (jeśli ustawiona).

### Recenzje
Klient może wystawić recenzję produktu **tylko** jeśli ma zamówienie w statusie `picked_up`
zawierające ten produkt, i tylko jedną na (produkt, zamówienie). Recenzja trafia do moderacji
(`pending`); zatwierdzenie przelicza `avg_rating` i `reviews_count` produktu.

### Statystyki i wykresy
- **Admin:** sprzedaż dzienna/miesięczna (wykres liniowy), udział kategorii (kołowy),
  top 10 produktów (słupkowy), obłożenie slotów (heatmapa godzina × dzień), średnia wartość zamówienia,
  skuteczność kuponów, liczba `no_show`.
- **Klient:** suma wydatków, liczba zamówień, ulubiona kategoria, saldo i historia punktów.

---

## 6. API REST (szkic, Richardson poziom 2)

Prefiks `/api/v1`. JSON, poprawne kody HTTP, paginacja w `meta`, błędy walidacji 422 w formacie Laravela.

**SFWP (wspólna konwencja):**
`?q=` szukaj • `?sort=price|-price|name|-created_at` • `?page=&per_page=` •
filtry per zasób, np. `?category=torty&price_min=50&price_max=200&allergen_free=gluten&rating_min=4`

### Publiczne
```
POST   /auth/register                     POST   /auth/password/forgot
POST   /auth/login            → 200 | 202 totp_required
POST   /auth/login/totp                   POST   /auth/password/reset
POST   /auth/refresh                      POST   /auth/logout

GET    /products                          GET    /categories
GET    /products/{slug}                   GET    /categories/{id}/products
GET    /products/{id}/variants            GET    /products/{id}/reviews
GET    /products/{id}/addons              GET    /pickup-points
GET    /pickup-points/{id}/slots?date=    GET    /settings/public
```

### Klient (JWT)
```
GET|PUT    /me                     POST   /me/avatar          PUT  /me/password
POST       /me/totp/setup          POST   /me/totp/confirm    DELETE /me/totp
GET        /me/favorites           POST|DELETE /me/favorites/{productId}
GET        /me/loyalty             GET    /me/stats

GET        /cart                   POST   /cart/items         PATCH|DELETE /cart/items/{id}
POST       /cart/coupon            DELETE /cart/coupon        POST /cart/preview-slot

POST       /orders                 GET    /orders             GET  /orders/{id}
GET        /orders/{id}/items      GET    /orders/{id}/history
POST       /orders/{id}/cancel     GET    /orders/{id}/receipt.pdf
POST       /products/{id}/reviews  PUT|DELETE /reviews/{id}
```

### Obsługa / admin (JWT + policy)
```
CRUD   /admin/products             POST|DELETE /admin/products/{id}/images
CRUD   /admin/products/{id}/variants   CRUD /admin/products/{id}/addons
CRUD   /admin/categories           CRUD /admin/pickup-points
CRUD   /admin/pickup-points/{id}/slots  POST /admin/slots/generate
CRUD   /admin/capacities           CRUD /admin/coupons
CRUD   /admin/users (tylko admin)  PATCH /admin/users/{id}/role
GET    /admin/orders               PATCH /admin/orders/{id}/status
GET    /admin/reviews              PATCH /admin/reviews/{id}/status
GET    /admin/reports/sales        GET  /admin/reports/top-products
GET    /admin/reports/slots        GET  /admin/reports/sales.pdf
```

**Zasoby zagnieżdżone:** `/products/{id}/reviews`, `/products/{id}/variants`, `/products/{id}/addons`,
`/orders/{id}/items`, `/orders/{id}/history`, `/categories/{id}/products`,
`/pickup-points/{id}/slots`, `/cart/items/{id}`.

---

## 7. Podział zadań — zespół 4-osobowy

Każdy ma **pełny CRUD jednego zasobu w trybie full-stack** (migracja + model + policy + kontroler +
walidacja + Swagger + widoki Angulara) oraz dokumentację swoich endpointów.

### Osoba 1 — **lider** · Konta, bezpieczeństwo, infrastruktura
- pełna obsługa **CRUD zasobu `users`** w panelu admina (lista z SFWP, blokowanie konta, zmiana roli),
- uwierzytelnianie i autoryzacja tokenami JWT; role `admin` / `staff` / `customer`, policies i middleware,
- rejestracja i logowanie użytkowników, panel użytkownika z zarządzaniem swoimi danymi i avatarem,
- reset hasła z poziomu niezalogowanego (mail + token),
- **TOTP**: generowanie sekretu, kod QR, potwierdzenie kodem, dwukrokowe logowanie,
- konfiguracja Swaggera (`l5-swagger`) i wspólnych schematów odpowiedzi,
- `docker-compose.yaml` + `start.bat` stawiające bazę, backend i frontend,
- szkielet Angulara: routing, guardy, interceptor JWT, odświeżanie tokenu.

### Osoba 2 — Katalog produktów
- pełna obsługa **CRUD zasobu `products`** w panelu cukierni (wraz z wariantami i dodatkami),
- CRUD **kategorii** (hierarchia `parent_id`) + zasób zagnieżdżony `/categories/{id}/products`,
- **dynamiczne obrazki**: upload do backendu, galeria, zmiana kolejności, zdjęcie główne,
  wyświetlanie we froncie w **oryginalnych proporcjach**,
- przeglądanie katalogu przez **niezalogowanego** z SFWP **po stronie backendu i frontendu**,
  z kontrolkami: slider zakresu ceny, chipsy kategorii/alergenów, toggle „tylko dostępne dziś", sortowanie,
- recenzje produktów: wystawianie przez klienta, moderacja przez obsługę, przeliczanie średniej oceny,
- logika rankingowania produktów (ocena, liczba sprzedaży, „polecane").

### Osoba 3 — Koszyk, zamówienia, odbiór osobisty
- koszyk: sesyjny dla gościa, trwały dla zalogowanego, scalanie po zalogowaniu,
- **składanie zamówienia (transakcja)** przez zalogowanego klienta — walidacja slotu, lead time,
  limitów produkcji, blokady wierszy w transakcji DB,
- pełna obsługa **CRUD zasobu `pickup_points` + `pickup_slots`** w panelu obsługi,
  generator slotów na zakres dat, **date picker i time picker** we froncie,
- CRUD **limitów dziennej produkcji** (`daily_capacities`),
- historia zamówień klienta i szczegóły zamówienia (`/orders/{id}/items`, `/orders/{id}/history`),
- logika **anulowania** (okno czasowe, zwrot punktów, zwolnienie rezerwacji) i **kar** (`no_show`),
- panel obsługi: kolejka zamówień na dziś, zmiana statusów wg maszyny stanów.

### Osoba 4 — Promocje, pieniądze, statystyki, obsługa błędów
- pełna obsługa **CRUD zasobu `coupons`** w panelu admina (typy, limity, daty, ograniczenia produktowe),
- logika **rabatów i promocji**: walidacja kuponu, proporcjonalny rozkład rabatu, przeliczanie VAT,
  zaokrąglenia groszowe — wspólny serwis `CartCalculator` używany przez koszyk i checkout,
- **program lojalnościowy**: naliczanie i wydawanie punktów, historia `loyalty_transactions`,
- **statystyki i wykresy**: dashboard admina (sprzedaż, top produkty, obłożenie slotów, udział kategorii)
  oraz „moje statystyki" w panelu klienta,
- **raporty PDF** (sprzedaż za okres, potwierdzenie zamówienia),
- **widoki błędów HTTP** 401 / 403 / 404 / 422 / 500 + globalny interceptor błędów i toasty,
- stany ładowania: skeletony, spinnery, blokada przycisków przed podwójnym wysłaniem formularza,
- **jasny i ciemny motyw** przełączany przez użytkownika, zapamiętywany między sesjami.

### Wspólne (cały zespół)
seedery z dużą liczbą rekordów • `novalidate` we wszystkich formularzach • testy ręczne na czystym
`docker compose up` • krótki `Readme.md` ze zrzutami ekranu • próba uruchomienia na komputerze w sali.

---

## 8. Harmonogram do 4 stycznia 2027

| Tydzień | Zakres | Kto |
|---|---|---|
| 9–15 XII | repo, docker-compose, migracje całego schematu, seedery, szkielet Angulara, JWT + role | wszyscy, koordynuje lider |
| 16–22 XII | CRUD-y backendowe + Swagger: produkty, kategorie, punkty odbioru, kupony, użytkownicy | 1 / 2 / 3 / 4 |
| 23–29 XII | koszyk, checkout z pełną walidacją, maszyna stanów, kalkulator kwot, TOTP, reset hasła | 1 / 3 / 4 |
| 30 XII–3 I | frontend: katalog z SFWP, karta produktu, koszyk, checkout ze slotami, panele, wykresy, motywy, widoki błędów | wszyscy |
| 4 I | testy na czystym środowisku, seed demo, `Readme.md`, zrzuty ekranu, próba w sali 227/240 | wszyscy |

---

## 9. Checklista wymagań prowadzącego

**Backend**
- [ ] Laravel 13.x
- [ ] każdy członek zespołu ma przynajmniej jeden pełny CRUD (users / products / pickup-points / coupons)
- [ ] tabela transakcji — `orders`
- [ ] kolumny innych typów niż tekst — decimal, int, bool, date, time, enum, jsonb
- [ ] operacje na datach (sloty, lead time, ważność kuponów) i pieniężne (netto, VAT, rabaty, punkty)
- [ ] seed bazy przykładowymi danymi + „dużo" rekordów dla zasobów licznych
- [ ] przeglądanie zasobów publicznych bez logowania
- [ ] administrator zarządzający zasobami i użytkownikami
- [ ] samodzielna rejestracja, logowanie, zarządzanie swoimi danymi i zasobami
- [ ] walidacja po stronie backendu (Form Requests)
- [ ] `docker-compose.yaml` + `start.bat`
- [ ] REST min. poziom 2 Richardsona
- [ ] pełna interaktywna dokumentacja API (Swagger, uzupełniona opisami i przykładami)
- [ ] uwierzytelnianie tokenami (JWT + refresh)
- [ ] dynamiczne obrazki zasobów przechowywane w backendzie, zarządzane przez użytkownika
- [ ] zasoby zagnieżdżone
- [ ] transformacja odpowiedzi (API Resources)
- [ ] logika biznesowa (sloty, limity produkcji, rabaty, punkty, statusy, anulowanie, kary)
- [ ] SFWP po stronie backendu dla zasobów licznych
- [ ] brak błędów kontroli dostępu (policies + testy przypadków obcego zasobu)
- [ ] TOTP
- [ ] reset hasła
- [ ] **zero procedur składowanych, funkcji i wyzwalaczy w bazie**

**Frontend**
- [ ] Angular ≥ 20
- [ ] obrazki w oryginalnych proporcjach
- [ ] SFWP po stronie frontendu dla zasobów średnio licznych
- [ ] walidacja po stronie frontendu (i `novalidate` w każdym formularzu)
- [ ] inne kontrolki: slider, date/time picker, toggle, chipsy, rating, stepper
- [ ] wyliczone informacje: statystyki i wykresy
- [ ] widoki błędów dla kodów HTTP
- [ ] informowanie o trwających operacjach i blokada pochopnych działań
- [ ] jasny i ciemny motyw przełączany przez użytkownika

---

## 10. Ryzyka

| Ryzyko | Reakcja |
|---|---|
| `jwt-auth` może nie mieć wydania pod Laravel 13 | własny guard na `firebase/php-jwt` (ok. 150 linii) — decyzja w pierwszym tygodniu. Laravel 13.17 jest sprawdzony w projekcie rodzinna |
| Projekt nie uruchomi się w sali | co tydzień test na czystym klonie i `docker compose up --build`, bez plików spoza repo |
| Wyścig przy rezerwacji ostatniego tortu | transakcja + `lockForUpdate` na `daily_capacities` i `pickup_slots`, test dwoma równoległymi żądaniami |
| Rozjazd kontraktu API między backendem a frontem | Swagger jako źródło prawdy, generowanie modeli TS z OpenAPI |
| Zakres zbyt duży | priorytet: katalog → koszyk → checkout → panele → statystyki. Czat i mapa OSM to opcje „jeśli zostanie czas" |

---

## 11. Co bierzemy z projektu „rodzinna"

Projekt `C:\Users\creospace\Desktop\rodzinna` to **Laravel 13.17 + Filament 5 + Spatie Media Library** —
CMS strony firmowej z panelem administracyjnym. Przeglądnięty 9 XII 2026.

### Decyzja architektoniczna: bierzemy wzorce, nie Filamenta

Filament to panel renderowany po stronie serwera (Blade + Livewire). Nasz przedmiot wymaga, żeby
**SPA w Angularze korzystała z zasobów przez REST API** — panel Filamenta omijałby API w całości.
Dodatkowo kryteria oceny frontendu (SFWP po stronie frontu, motywy, widoki błędów HTTP, stany
ładowania, wykresy) dotyczą właśnie paneli. Panel admina i panel cukiernika budujemy więc
**w Angularze na naszym API**, a z „rodzinnej" przenosimy rozwiązania i konwencje.

Pomijamy: `app/Blocks/`, `app/Cms/Blocks/`, `app/Cms/Library/` (edytor bloków — odpowiednik ACF),
SEO, przekierowania, menu, sitemap, robots, frontend w Blade.

### Bierzemy wprost

| Z „rodzinnej" | Gdzie u nas | Dlaczego |
|---|---|---|
| `UserRole` jako enum z metodami (`isAdmin()`, `managesConfiguration()`) | `App\Enums\UserRole` + `OrderStatus`, `PaymentStatus` | rola w kodzie, nie magiczny string; `label()`/`color()` wystawiamy w API Resource, Angular rysuje z tego badge |
| `UserPolicy` — nie usuniesz siebie ani ostatniego administratora | `UserPolicy` + analogicznie `OrderPolicy`, `ReviewPolicy` | wprost punkt „brak błędów kontroli dostępu"; te dwa zabezpieczenia to gotowy przypadek testowy |
| `StoreImageDimensions` — zapis `width`/`height` przy uploadzie | serwis obrazków produktów | pozwala wysłać wymiary w API, a Angularowi ustawić `width`/`height` na `<img>` → **oryginalne proporcje bez skakania układu**. Wprost wymóg prowadzącego |
| `ImageData` — readonly DTO z `url`, `alt`, `width`, `height`, `webpSources`, `fullUrl` | `ProductImageResource` | dokładnie to, co ma zwracać API Resource; konwersje (thumb/medium/large, webp) liczone raz przy wgraniu |
| Spatie Media Library + kolekcje i konwersje w modelu | `products`, `categories`, avatary | sprawdzone w tym projekcie, zdejmuje z nas miniatury i walidację MIME |
| `SettingsRepository` + `SiteSettings` (jeden wiersz JSON → typowany readonly DTO z domyślnymi wartościami) | tabela `settings` | literówka w nazwie ustawienia jest błędem typu, a nie cichym nullem; świeża instalacja działa przed pierwszym wejściem do panelu — ważne przy demo w sali |
| `CmsCache` — unieważnianie stemplem wersji zamiast tagów | cache katalogu i ustawień | tagi nie działają na sterownikach `file`/`database`; prosty licznik wersji wystarcza |
| `declare(strict_types=1)`, klasy `final`, readonly DTO, promocja właściwości w konstruktorze, typy zwrotne, PHPDoc z kształtami tablic, cast `encrypted` na sekrecie TOTP | cały backend | przy czterech osobach spójna konwencja jest ważniejsza niż gust pojedynczej osoby |
| `pint.json`, `.editorconfig`, `.gitattributes` | kopiujemy do repo | jeden format, zero commitów „zmienił się cały plik" |
| Skrypt `composer setup` (install → .env → key → migrate → npm install → build) | baza dla `start.bat` i `Dockerfile` | |

### Bierzemy jako specyfikację interfejsu (przepisujemy do Angulara)

Tabele Filamenta w „rodzinnej" to gotowy opis tego, jak mają wyglądać nasze listy w panelu:

- kolumna z **drugą linią opisu** (nazwisko, a pod nim e-mail) zamiast dwóch osobnych kolumn,
- **badge** dla wartości z enuma, kolor z enuma (`OrderStatus::color()`),
- **ikona boolean z tooltipem** (np. „2FA włączone" → u nas „opłacone", „odebrane"),
- kolumny **przełączalne** (`toggleable`) — użytkownik decyduje, co widzi,
- filtry: **select** dla enuma, **ternary** dla pola nullable z datą (`read_at` → u nas `picked_up_at`),
- **domyślne sortowanie** ustawione sensownie dla każdej listy,
- akcje w wierszu + **akcje masowe**, plus szybka akcja kontekstowa
  (`Oznacz jako przeczytane` → u nas `Oznacz jako gotowe do odbioru`),
- **wyróżnienie nieprzeczytanych** pogrubieniem — u nas nowe zamówienia w kolejce,
- **grupy w menu bocznym**: u nich „Treść strony / Skrzynka / Ustawienia",
  u nas **„Sprzedaż / Katalog / Produkcja / Ustawienia"**.

Ekran `Submissions` (zgłoszenia z formularza: nieprzeczytane pogrubione, `read_at`, filtr ternary,
podgląd, szybkie oznaczenie) to niemal gotowy wzór **kolejki zamówień** — ta sama mechanika,
tylko zamiast dwóch stanów mamy maszynę stanów z §5.

### Co to zmienia w planie

- **Ryzyko z `jwt-auth` zostaje, ale ryzyko Laravela 13 znika** — „rodzinna" działa na 13.17,
  więc framework w tej wersji jest sprawdzony.
- TOTP: Filament 5 trzyma sekret z castem `encrypted` i dokłada **kody odzyskiwania**.
  Nasz własny TOTP (pragmarx/google2fa) robimy tak samo — szyfrowany sekret, a kody odzyskiwania
  jako dodatek ponad wymagania.
- Osoba 2 (katalog) zaczyna od przeniesienia obsługi mediów — to najbardziej gotowy
  do przeszczepu fragment „rodzinnej".
