# EMI website + admin panel — Hostinger deployment (PHP + MySQL)

Works on Hostinger **Premium / Single shared hosting** (PHP 8.1+, no Node, no Composer).

## 1. Create the database
hPanel → **Databases → MySQL Databases** → create a database + user. Note the three values:
`database name`, `user`, `password` (Hostinger prefixes them, e.g. `u123456789_emi`).

## 2. Import the tables and content (phpMyAdmin)
hPanel → Databases → **phpMyAdmin → Enter** → select your database → **Import**:
1. `database/emi_schema.sql`  — creates all 17 tables (**drops same-named tables first — run only on a fresh/empty DB**)
2. `database/emi_data.sql`    — loads the current website content (services, experts, awards, articles, 73 media records…)

## 3. Upload the site
hPanel → **File Manager** → `public_html` → upload everything in this folder **except** `database/` (optional to keep; it is blocked from the web) and `config.php` if present.
Easiest: upload the ZIP and use *Extract*. The `uploads/` folder (≈9 MB) holds the images and PDFs.

## 4. Configure
Copy `config.sample.php` → `config.php` and set:
```php
'db' => ['host'=>'localhost','port'=>3306,'name'=>'u123_emi','user'=>'u123_emi','pass'=>'…'],
'site_url'  => 'https://www.yourdomain.com',
'mail_from' => 'no-reply@yourdomain.com',   // a mailbox on your own domain
'debug'     => false,
```
Set PHP version: hPanel → **Advanced → PHP Configuration** → PHP 8.2 or 8.3, and make sure these extensions are ticked: `mbstring`, `pdo_mysql`, `gd`, `fileinfo`, `intl`, `exif`, `curl`. Raise `upload_max_filesize` / `post_max_size` to 32M if you upload large PDFs/videos.

## 5. First login
Open `https://yourdomain.com/admin` → you are redirected to **/admin/setup** (one time only) → create the Super Admin account (password ≥ 10 chars).
Then: **Site settings** → add the email(s) that should receive lead alerts, check phone/address, application-form links.

## 6. Go-live checklist
- SSL active → in `.htaccess` uncomment the 3 “force HTTPS” lines.
- Submit a test enquiry on the Contact page → it must appear in **Admin → Leads** (and email you).
- Add users under **Users & roles**: *Editor* = content only, *Sales* = leads only, *Super Admin* = everything.
- Optional spam shield: free Cloudflare Turnstile keys → `turnstile` in `config.php`.
- Replace the draft **Privacy Policy / Terms** text (in `index.php`) with text approved by your legal adviser.
- Back up regularly: phpMyAdmin → Export, plus the `uploads/` folder (Hostinger also keeps weekly backups).

## What the admin manages
Dashboard (KPIs, 30-day lead chart, pipeline, activity) · **Leads** (search, filters, status, owner, notes, WhatsApp/call links, CSV export) · **Articles** (rich editor, cover, PDFs, SEO, draft/scheduled/published) · **Media library** (multi-upload, auto-resize → WebP + thumbnail, PDFs, videos, gallery on/off) · **Hero banners** per page · **Services & curriculum** · Service groups · Founders · Experts · Councils (+members) · Awards · Webinars · Testimonials · Site settings · Users & roles · Activity log.

## Public JSON API
`POST /api/leads` · `GET /api/posts` · `GET /api/services` · `GET /api/gallery` · `GET /api/settings`

## Security notes
Passwords bcrypt-hashed · sessions HttpOnly/SameSite · CSRF token on every write · prepared SQL statements · login + form rate-limiting · uploads verified by real file type, PHP execution disabled in `/uploads` · article HTML sanitised · CSV export neutralises spreadsheet formulas · audit log of admin actions.
