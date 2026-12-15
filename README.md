# Student Hub (PHP + MySQL)

Needs PHP 8.1+ (extensions: pdo_mysql, curl, fileinfo, mbstring) and MySQL 8 or MariaDB 10.4+. No build step, no Composer.

## Put it online (no software needed on your computer)
1. Buy PHP + MySQL hosting with cPanel, and a domain. Switch on SSL (https).
2. cPanel > MySQL Databases: create a database and a user, and give the user all privileges on it.
3. cPanel > File Manager: upload the zip into `public_html` and Extract. Turn on "show hidden files": the `.htaccess` files are essential.
4. Copy `config.sample.php` to `config.php` (in File Manager) and fill in the database details, `site_url`, `setup_key` (12+ characters)
   and `app_key` (16+ random characters).
5. Open https://yourdomain.com/setup to create the tables and your admin account.
6. Admin > Brand: enter your business name, logo and colours. Admin > Homepage: change the hero.
7. Check that https://yourdomain.com/database/schema.sql is NOT downloadable.
8. For large digital files, raise `upload_max_filesize` and `post_max_size` in cPanel's PHP settings (app limit: 100MB).

The starting hero photo is by Sanket Mishra, free under the Unsplash License, loaded from images.unsplash.com.

## C. Paystack and email
- Put your **test** key in `paystack_secret`. In Paystack set the webhook to https://yourdomain.com/paystack/webhook
- Add a Resend key, verify your domain there, and set `mail_from`.
- Use the live Paystack key only after you have bought and downloaded a test product successfully.

## D. GitHub
Use GitHub Desktop: Add local repository > this folder > Publish (private). `config.php` and uploads are excluded by `.gitignore`.
GitHub only stores the code; it does not run PHP.

## Tests
`python3 tests/run.py` runs the whole site on a temporary SQLite database with a stand-in for Paystack.
Not covered: MySQL itself, Apache `.htaccess` rules, real Paystack and Resend.

## Running the extra features
- **Admin > Content:** finish and publish the draft policy pages, add free downloads, scholarships, the exam countdown and referral percent.
- **Admin > Products:** extra pictures, a PDF sample (public), bundles (tick the digital products inside) and video lessons
  (YouTube unlisted, Vimeo or Bunny links). Unlisted YouTube links can be shared by a buyer; use a private video host for paid courses.
- **Admin > Practice tests:** paste one question per line. Use only your own original questions.
- **Admin > Sellers and requests:** approve sellers, set commission, record payouts you made from your bank. Review a seller's file before publishing it.
- Buyers who already own a bundle do not get items you add to it later.
- A referrer's coupon appears under /refer. Refunds do not cancel it; delete it in phpMyAdmin if needed.

## Shop tools
- **Backups:** Admin > Backup (owner only) downloads the data and files. For a daily copy, add a cPanel cron job:
  `php /home/YOURNAME/public_html/scripts/backup.php` (keeps 7 on the server, so also download copies elsewhere).
  Restore: import `database/schema.sql` into an empty database, then `database.sql`, then copy the two file folders back. Practise this once.
- **Gift cards:** add a digital product and fill in "Gift card value". The code is emailed after payment.
- **Services** (CV review, tutoring): digital product with "This is a service" ticked. Contact the buyer from Admin > Orders.
- **Points:** 1 point for every N100 paid, 1 point = N1. To switch off, set `points_per_100` to 0 in the `settings` table.
- **Profit report:** enter "What it costs you" on each product. It is an estimate and ignores Paystack fees and expenses.
- **Emails:** Admin > Emails sends up to 90 per press. It does not send by itself each week.
- **Visitor counts** store only the page and day, no names or IP addresses.
- **Refunds:** mark the order refunded to remove access, points and gift cards, then send the money back in Paystack.
- Put an email in Admin > Brand to receive low-stock alerts.

This version added new database tables. If you imported an older `schema.sql`, start with an empty database and visit /setup again.

## Not built yet
Stripe (check that it accepts a business in your country first), product variants, review/profile photos.
