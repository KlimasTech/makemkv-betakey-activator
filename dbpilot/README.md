# ✈️ DBPilot

**Web panel do zarządzania bazami MariaDB/MySQL**

Dark mode · Multi-host · Backup · Restore · Web-cron · Discord

---

## Funkcje

| Moduł | Opis |
|---|---|
| 🖥️ Multi-host | Zarządzaj wieloma serwerami MySQL/MariaDB |
| 💾 Backup | mysqldump z gzip, rotacja po X dniach |
| ♻️ Restore | Upload .sql/.gz lub restore z istniejącego backupu |
| ⏱️ Harmonogram | Web-cron bez systemowego crontab |
| 🔔 Discord | Powiadomienia webhook o backupach i błędach |
| 📋 Logi | Historia operacji z filtrowaniem |
| 🔐 Auth | Sesje PHP, CSRF, bcrypt |

## Wymagania

- PHP 8.0+
- Rozszerzenia: `pdo`, `pdo_mysql`, `json`
- `mysqldump` i `mysql` w PATH serwera
- Apache z `mod_rewrite` (opcjonalnie dla .htaccess)

## Instalacja

1. Wgraj katalog na serwer PHP
2. Otwórz `install.php` w przeglądarce
3. Przejdź przez 3-krokowy kreator (wymagania → konfiguracja → gotowe)
4. **Usuń `install.php`** po instalacji!

## Domyślne dane logowania

```
user: admin
pass: admin
```
Zmień hasło natychmiast po pierwszym logowaniu (Ustawienia → Bezpieczeństwo).

## Konfiguracja Discord

W panelu: **Ustawienia → Discord**

1. Stwórz Webhook w Discord (Ustawienia kanału → Integracje → Webhooks)
2. Wklej URL webhooka
3. Włącz powiadomienia
4. Wyślij wiadomość testową

**Co jest notyfikowane:** backup OK, błąd backupu, restore OK, błąd restore.

## Web-cron (bez systemowego crontab)

Dodaj 1 linię do crontab lub użyj zewnętrznego monitora (UptimeRobot itp.):

```bash
* * * * * curl -s "https://twojadomena.pl/dbpilot/cron.php?key=TOKEN" > /dev/null
```

Token znajdziesz w: **Ustawienia → Cron / API**.

## Struktura plików

```
dbpilot/
├── install.php       ← kreator instalacji (usuń po instalacji!)
├── login.php / logout.php
├── index.php         ← dashboard
├── hosts.php         ← hosty DB (dodaj/edytuj/usuń/test)
├── databases.php     ← bazy per host + rozmiar
├── backup.php        ← backup + lista + pobieranie
├── restore.php       ← restore z uploadu lub backupu
├── schedule.php      ← harmonogram zadań
├── logs.php          ← logi operacji
├── settings.php      ← Discord, hasło, token, retencja
├── cron.php          ← endpoint web-cron
├── lib/              ← biblioteki PHP
│   ├── auth.php
│   ├── db.php
│   ├── backup.php
│   ├── restore.php
│   ├── discord.php
│   ├── logger.php
│   ├── scheduler.php
│   └── layout.php
├── api/              ← endpointy AJAX
│   ├── hosts.php
│   └── backup.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
└── data/             ← dane (auto-tworzone, zablokowane przez .htaccess)
    ├── hosts.json
    ├── users.json
    ├── settings.json
    ├── tasks.json
    ├── backups/
    └── logs/
```

## Bezpieczeństwo

- Sesje PHP z rotating session ID
- CSRF tokeny na wszystkich formularzach
- `hash_equals()` dla tokenów cron (timing-safe)
- `.htaccess` blokuje dostęp do `data/` i plików JSON
- Hasła bcrypt
- Brak publicznego dostępu do credentials DB

## Licencja

MIT © KlimasTech
