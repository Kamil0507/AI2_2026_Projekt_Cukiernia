# Projekt AI2

### Temat projektu

_System zamówień w cukierni z odbiorem osobistym_

---

### Zespół X <!-- wpisać literkę zespołu -->

---

## Opis projektu

Aplikacja do obsługi cukierni przyjmującej zamówienia online z odbiorem osobistym.
Klient przegląda katalog wyrobów, składa zamówienie i rezerwuje konkretny termin odbioru
w wybranym punkcie. Cukiernia ma skończoną moc produkcyjną, więc system pilnuje dziennych
limitów wypieku, czasu potrzebnego na przygotowanie (tort inaczej niż pączki) i obłożenia
stanowiska wydawania. Zamówieniami zarządza obsługa, całością — administrator.

Dostępne funkcjonalności:
* przeglądanie katalogu wyrobów bez logowania — sortowanie, filtrowanie, wyszukiwanie, paginacja,
* karta produktu z wariantami (rozmiar tortu), dodatkami (napis, świeczki) i galerią zdjęć,
* rejestracja, logowanie, reset hasła, uwierzytelnianie dwuskładnikowe (TOTP),
* koszyk dla gościa i dla zalogowanego klienta, scalany przy logowaniu,
* składanie zamówienia z rezerwacją punktu i terminu odbioru,
* kupony rabatowe i program lojalnościowy (punkty za zakupy),
* historia zamówień, anulowanie w dozwolonym oknie czasowym,
* recenzje wyrobów dostępne po odebranym zamówieniu, z moderacją,
* panel obsługi: kolejka zamówień, statusy, katalog, limity produkcji, terminy odbioru,
* panel administratora: użytkownicy, kupony, ustawienia, raporty i wykresy sprzedaży,
* jasny i ciemny motyw przełączany przez użytkownika.

### Narzędzia i technologie

* PHP 8.4
* Laravel 13.46 (REST API)
* PostgreSQL 18
* Angular 20.3 (SPA)
* Node.js 22
* Swagger / OpenAPI 3 — dokumentacja API
* Docker Compose — środowisko uruchomieniowe
* Mailpit — podgląd wiadomości e-mail (reset hasła)

### Uruchomienie

Wymagany jest **Docker Desktop** (z WSL2). PHP, Composer, Node i PostgreSQL działają
w kontenerach — nie trzeba instalować ich lokalnie.

```
start.bat
```

albo bez skryptu:

```
docker compose up --build
```

Pierwsze uruchomienie trwa kilka minut — pobierane są obrazy, instalowane zależności
i wypełniana baza danymi przykładowymi.

Po starcie:

| Adres | Co to jest |
|---|---|
| http://localhost:4200 | aplikacja (Angular) |
| http://localhost:8000/api/v1 | REST API |
| http://localhost:8000/api/documentation | dokumentacja API (Swagger) |
| http://localhost:8025 | podgląd wysłanych maili |

Zatrzymanie: `docker compose down`. Reset bazy: `docker compose down -v`.

Przykładowi użytkownicy aplikacji:
* administrator: admin@cukiernia.test / haslo1234
* obsługa cukierni: obsluga@cukiernia.test / haslo1234
* klient: klient@cukiernia.test / haslo1234

## Widoki

_Zrzuty ekranu do uzupełnienia przed oddaniem projektu._
