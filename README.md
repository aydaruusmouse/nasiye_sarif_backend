# Nasiye Sarif license server

Backend for the **Nasiye Sarif** Android app (the *277* cash-exchange app). It is a separate server
from the Nasiye license server: its own database, its own signing keys, its own customers and its
own app releases. A Nasiye login token is not accepted here, and a Nasiye Sarif token is not
accepted there (different key pair and JWT audience `nasiye-sarif`).

Started as a copy of the Nasiye license server, plus:

- `POST /api/v1/exchange/jobs`: the main phone hands over a deposit when its SIM has used today's *277* chances.
- `POST /api/v1/exchange/jobs/claim`: a helper phone takes the oldest waiting job of its account.
- `POST /api/v1/exchange/jobs/{id}/result`: the helper reports `done | failed | unconfirmed | retry`.
- `POST /api/v1/exchange/jobs/status`: the main phone reads what the helpers did.
- `POST /api/v1/exchange/attempts`: every *277* attempt, for the portal.
- Portal → **Exchange**: attempts per phone today, jobs handed to helpers, all attempts.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# Own signing keys: never reuse the Nasiye server's.
mkdir -p storage/keys
openssl genrsa -out storage/keys/private.pem 2048
openssl rsa -in storage/keys/private.pem -pubout -out storage/keys/public.pem
php artisan migrate
```

In `.env`:

- `LICENSE_JWT_ISS`: this server's public address, e.g. `http://HOST:PORT`. It must equal
  `sarif.production.url` used to build the app.
- `LICENSE_JWT_AUD=nasiye-sarif`
- `LICENSE_KEY_SALT`: a long random string.
- Database settings.

The app ships with this server's `storage/keys/public.pem` as
`exchange-app/src/main/assets/license_public.pem`. If you generate a new key pair on the server,
copy the new `public.pem` into the app and rebuild it, or logins fail.

`storage/keys/private.pem` is not in git. Copy it to the production server by hand and keep a backup.

## Tests

```bash
php artisan test
```
