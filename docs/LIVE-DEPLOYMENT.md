# Deploying to https://morethangiftz.com (live) and beta

Both sites are deployed from the same GitHub repo by `.cpanel.yml`. The branch checked out in the
cPanel clone decides where the code goes:

| Branch in the cPanel clone | Goes to | Site |
|---|---|---|
| `main` | `/home/morethangiftz/public_html` | https://morethangiftz.com (live) |
| any other (e.g. `dev-naresh`) | `/home/morethangiftz/beta.morethangiftz.com` | https://beta.morethangiftz.com (testing, noindex) |

A clone folder named `mtg-live` always goes to live, whatever its branch.

The deploy stops without copying anything if the target folder or its `.env` is missing. It never
copies `.env`, uploaded images (`public/uploads/`, `public/upload/`) or the root `.htaccess` (cPanel
keeps the PHP version there), so those stay as they are on the server.

## Every release to live

1. Push to `main` (local work → `dev-naresh` → merged into `main`).
2. cPanel → Git Version Control → the clone → Manage → Basic Information: Checked-Out Branch is `main`.
3. Pull or Deploy → **Update from Remote** → **Deploy HEAD Commit**.
   The deploy log shows `Deploying branch main to /home/morethangiftz/public_html`.
4. Terminal:
   ```
   cd ~/public_html
   php artisan migrate --force
   php artisan optimize:clear
   ```
   Also run `composer install --no-dev --optimize-autoloader` when `composer.lock` changed.
5. Open https://morethangiftz.com with Ctrl+F5.

## Testing on beta first (optional)

In the clone, set Checked-Out Branch to `dev-naresh` → Update → Update from Remote → Deploy HEAD Commit.
Then in Terminal `cd ~/beta.morethangiftz.com` and run the same artisan commands. Switch the branch
back to `main` before the next live release.

## Live .env (in public_html, never in git)

- `APP_URL=https://morethangiftz.com`
- `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error`
- `SESSION_SECURE_COOKIE=true`
- `Google_redirect=` empty (the site uses `https://morethangiftz.com/corporate/auth/google/callback`)
- Database settings of the live database

## Outside accounts

- Google Cloud Console → OAuth client: redirect URI `https://morethangiftz.com/corporate/auth/google/callback`,
  JavaScript origin `https://morethangiftz.com`.
- PayTabs: return URL `https://morethangiftz.com/paytabs_response`.
- Cron (once a minute): `cd /home/morethangiftz/public_html && php artisan schedule:run >> /dev/null 2>&1`

Never commit `.env`, `database/seeders/LocalTestAccountsSeeder.php` or uploaded images.
