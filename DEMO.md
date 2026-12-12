# Instalacja demo

Publiczna wersja aplikacji z fikcyjnymi danymi. **Osobny katalog, osobny `.env`, osobna baza.**
Nie kopiuj `.env` z produkcji (są w nim dane bazy i klucze API).

## Instalacja (na VPS, np. pod subdomeną)

```bash
git clone https://github.com/Aviatal/bet-tracker.git bet-tracker-demo
cd bet-tracker-demo
composer install --no-dev --optimize-autoloader
cp .env.example .env
```

W `.env` ustaw:

```ini
APP_NAME="Bet Tracker Demo"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://demo.twoja-domena.pl
DEMO_MODE=true
DB_CONNECTION=sqlite
QUEUE_CONNECTION=sync
MAIL_MAILER=log
OPENAI_API_KEY=
RESEND_API_KEY=
```

Potem:

```bash
php artisan key:generate
touch database/database.sqlite
npm ci && npm run build
php artisan demo:reset
php artisan optimize
```

Serwer WWW (PHP 8.5) musi wskazywać na katalog `public/` i mieć prawo zapisu do `storage/`,
`bootstrap/cache/` i `database/` (np. `chown -R www-data storage bootstrap/cache database`).

## Codzienny reset

Reset bazy o 04:00 uruchamia scheduler Laravela. Dodaj do crona (`crontab -e`, ten sam użytkownik co PHP):

```cron
* * * * * cd /sciezka/do/bet-tracker-demo && php artisan schedule:run >> /dev/null 2>&1
```

`demo:reset` odmówi działania, jeśli `DEMO_MODE` jest wyłączony albo w bazie są konta inne niż demo.

## Aktualizacja

Workflow `deploy.yml` wdraża tylko produkcję. Demo aktualizuj ręcznie:

```bash
git pull && composer install --no-dev --optimize-autoloader && npm ci && npm run build && php artisan demo:reset && php artisan optimize
```
