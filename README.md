# Bet Tracker

Aplikacja do śledzenia skuteczności typów i rozliczeń. Powstała z prawdziwej potrzeby:
kolega podawał typy, ja obstawiałem je za własne pieniądze, a od zysku naliczała się jego gaża.

**[Demo](https://demo.bettracker.aviatal.pl)**: przycisk „Wypróbuj demo”, bez rejestracji, fikcyjne dane, reset co noc.

![Lista kuponów i statystyki](docs/screenshots/dashboard.png)

## Co potrafi

- Kupony pojedyncze i łączone (AKO), przedmeczowe i na żywo.
- Odczyt kuponu ze zrzutu ekranu przez model OpenAI (w demo zwraca przykładowy wynik).
- Osobne statystyki dla kuponów faktycznie zagranych i dla wszystkich propozycji: widać, ile dałoby granie wszystkiego.
- Gaża eksperta liczona od zysku z zagranych kuponów (15%).
- E-mail o nowym kuponie, logowanie z 2FA.

![Formularz kuponu uzupełniony ze zrzutu ekranu](docs/screenshots/create-slip.png)

## Technologie

PHP 8.5, Laravel 12, Fortify, Inertia 2, Vue 3 z TypeScriptem, Tailwind CSS 4, Pest.
Wdrożenie przez GitHub Actions na VPS (nginx, PHP-FPM).

## Decyzje

- **Rejestracja wyłączona.** To narzędzie dla dwóch osób, a kupony nie mają właściciela.
- **Demo to osobna instalacja** z własną bazą SQLite. `demo:reset` odmawia działania, jeśli w bazie są inne konta.
- **W demo nie ma kosztów ani skutków ubocznych:** brak maili i wywołań OpenAI, a konta nie da się zmienić.

## Uruchomienie lokalne

```bash
composer setup
composer dev
```

Żeby mieć dane przykładowe, ustaw w `.env` `DEMO_MODE=true` i uruchom `php artisan demo:reset` (kasuje bazę).

Testy: `composer test`. Instalacja publicznego demo: [DEMO.md](DEMO.md).
