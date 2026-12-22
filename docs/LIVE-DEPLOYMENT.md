# Going live on https://morethangiftz.com

Beta (https://beta.morethangiftz.com) stays as the test site. The live site gets its own folder,
database and `.env`. Both are deployed from the same GitHub repo by `.cpanel.yml`.

| | Beta (testing) | Live |
|---|---|---|
| cPanel clone folder | any name except `mtg-live` (the existing beta clone) | `/home/morethangiftz/repositories/mtg-live` |
| Branch | dev / test branch | `main` |
| Site folder (DEPLOYPATH) | `/home/morethangiftz/beta.morethangiftz.com` | `/home/morethangiftz/morethangiftz.com` |
| Document root | `…/beta.morethangiftz.com/public` | `…/morethangiftz.com/public` |
| Search engines | blocked (X-Robots-Tag: noindex, from `public/.htaccess`) | allowed |

`.cpanel.yml` picks the folder from the clone's name: a clone named exactly `mtg-live` deploys to the
live folder, any other clone to beta. It stops without copying anything if the target folder or its
`.env` does not exist.

## One-time setup (cPanel)

1. **Folder:** create `/home/morethangiftz/morethangiftz.com`.
2. **Document root:** point `morethangiftz.com` to `/home/morethangiftz/morethangiftz.com/public`
   (Domains → Manage). If cPanel won't change the main domain's root, ask hosting support to point
   `public_html` there (symlink).
3. **Database:** MySQL Databases → new database + user (all privileges). To start with beta's data,
   export the beta database in phpMyAdmin and import it into the new one.
4. **.env:** copy beta's `.env` into the live folder and change:
   - `APP_URL=https://morethangiftz.com`
   - `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error`
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` = the new database
   - `SESSION_SECURE_COOKIE=true`
   - `Google_redirect=` (leave empty: the site uses `https://morethangiftz.com/corporate/auth/google/callback`)
   - Keep `APP_KEY` the same as beta if you copied beta's database.
5. **Images:** copy `public/uploads/` and `public/upload/` from beta's folder to the live folder
   (File Manager → Copy). They are not in git, and deploys never touch them.
6. **SSL:** SSL/TLS Status → Run AutoSSL for `morethangiftz.com` and `www.morethangiftz.com`.
   `public/.htaccess` sends http:// and www. to https://morethangiftz.com.
7. **GitHub access:** Terminal → create a key and add the `.pub` line to GitHub → repo Settings →
   Deploy keys (read-only):
   ```
   ssh-keygen -t ed25519 -f ~/.ssh/github_mtg -N "" -C "cpanel-live"
   printf "Host github.com\n  IdentityFile ~/.ssh/github_mtg\n" >> ~/.ssh/config
   chmod 600 ~/.ssh/config
   cat ~/.ssh/github_mtg.pub
   ssh -T git@github.com
   ```
   (Skip if beta's clone already reads GitHub over SSH.)
8. **Clone:** Git Version Control → Create → Clone URL `git@github.com:chetanajmer/mtg.git`,
   Repository Path `/home/morethangiftz/repositories/mtg-live`, Name `mtg-live`.
   Manage → Checked-Out Branch `main` → Update.
9. **First deploy:** Pull or Deploy → Update from Remote → Deploy HEAD Commit. Then in Terminal:
   ```
   cd ~/morethangiftz.com
   composer install --no-dev --optimize-autoloader
   php artisan storage:link
   php artisan migrate --force
   php artisan optimize:clear
   ```
10. **Cron** (Cron Jobs, once a minute) for the daily Midocean product import:
    `cd /home/morethangiftz/morethangiftz.com && php artisan schedule:run >> /dev/null 2>&1`
11. **Outside accounts:**
    - Google Cloud Console → OAuth client: add redirect URI
      `https://morethangiftz.com/corporate/auth/google/callback` and JavaScript origin `https://morethangiftz.com`.
    - PayTabs merchant dashboard: website / return URL `https://morethangiftz.com/paytabs_response`.
    - Rotate the Google secret, mail password and PayTabs keys before go-live, and put the new
      values only in the server `.env`.

## Every release

1. Work locally, push to your dev branch.
2. Beta clone: Update from Remote → Deploy HEAD Commit. Test on https://beta.morethangiftz.com.
3. Merge into `main` and push.
4. `mtg-live` clone: Update from Remote → Deploy HEAD Commit.
5. Terminal:
   ```
   cd ~/morethangiftz.com
   php artisan migrate --force
   php artisan optimize:clear
   ```
   Run `composer install --no-dev --optimize-autoloader` too when `composer.lock` changed.

Never commit `.env`, `database/seeders/LocalTestAccountsSeeder.php` or uploaded images.
