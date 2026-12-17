# The Guided Panchakarma Experience: website

A static site (plain HTML, CSS and a little JavaScript) with a PHP form handler.
No framework and no build step: upload the folder and it works.

```
index.html           landing page
register.html        registration form (posts to send.php)
thank-you.html       shown after a successful registration (noindex)
404.html             "page not found" (noindex)
send.php             form handler: validates, emails both organizers, emails the participant
config.php           recipients and mail settings (no passwords)
config.local.example.php   copy to config.local.php for passwords / overrides
css/styles.css       all styles (mobile-first)
js/main.js           small enhancements; every page works without it
fonts/               self-hosted Cormorant Garamond and Inter (WOFF2, Latin subset)
images/              photos: <name>.jpg originals + generated -640/-960/-1280/-1600 JPG and WebP
favicon.svg, favicon-32.png, apple-touch-icon.png, icon-192.png, icon-512.png, site.webmanifest
robots.txt, sitemap.xml, .htaccess
scripts/make-images.sh     regenerates image sizes, share image, Event crops and icons
scripts/set-domain.sh      fills in [FINAL-DOMAIN] everywhere
SEO_SUGGESTIONS.md   copy tweaks for the client to approve (none applied)
LIGHTHOUSE.md        test results and known issues
```

## Working with GitHub

This repository is the master copy of the site. Make changes here, not on the
server, so every edit has a history and can be undone.

- **Small text edits:** open the file on github.com, click the pencil icon,
  edit, and commit. Or ask Claude to make the change; it will open a pull
  request for you to review and merge.
- **Bigger changes:** work on a branch, open a pull request, review the diff,
  then merge into `main`.
- **`main` is what goes live.** Every change merged into `main` is uploaded to
  Hostinger automatically (see "Automatic deployment to Hostinger" below).
- **Never commit passwords.** `config.local.php` is git-ignored on purpose;
  keep it only on the server. This repository is public, so anything committed
  here can be read by anyone.

## Automatic deployment to Hostinger

`.github/workflows/deploy.yml` uploads the site over FTP (using `lftp`, which
retries dropped connections) whenever `main` changes. It skips `.github/`, the `.md` files, `scripts/` and
`config.local.php`, and it never deletes anything on the server, so
`config.local.php` and `lib/PHPMailer` there are safe. A file removed from the
repository has to be deleted from the server by hand (hPanel File Manager).

**One-time setup**

1. In Hostinger's hPanel, open the website, then **Files → FTP Accounts**.
   Note the **FTP IP** (or hostname) and **FTP username**. If you don't know
   the password, click **Change FTP password** and set a new one.
2. In GitHub, open this repository's **Settings → Secrets and variables →
   Actions** and click **New repository secret** three times:
   - `FTP_SERVER`: the FTP IP or hostname (no `ftp://`)
   - `FTP_USERNAME`: the FTP username
   - `FTP_PASSWORD`: the FTP password
3. The workflow uploads into the FTP account's own folder, which on Hostinger
   is already `public_html` (the log shows `"/public_html" is the current
   directory`). To upload somewhere else, add a repository **variable**
   (Variables tab, same page) named `FTP_SERVER_DIR`, e.g. `subfolder/`.
4. Start the first deploy: **Actions → Deploy to Hostinger → Run workflow**.
   Each run uploads the whole site (about 25 MB, a few minutes).

If a run fails, open it in the **Actions** tab: a login error means a secret is
wrong; "550" or "no such directory" means the folder in step 3 is wrong.
The run's "Connection test" section shows the FTP conversation.

Secrets stay hidden in GitHub, even though this repository is public.

## Deploy

1. Fill in the domain: `bash scripts/set-domain.sh yourdomain.com`
   (updates canonical URLs, Open Graph, structured data, robots.txt and sitemap.xml).
2. Edit `config.php`: set `$FROM_EMAIL` to an address on the site's own domain.
3. Merge into `main` and the workflow uploads it. To upload by hand
   instead, copy everything to the web root **except** `scripts/`, `README.md`,
   `SEO_SUGGESTIONS.md`, `LIGHTHOUSE.md` and `.gitignore` (the `.htaccess` blocks
   them anyway). Make sure `.htaccess` is uploaded; some FTP clients hide dotfiles.
4. Test a registration (see "Email" below), then work through the launch checklist.

The site assumes it is served from the domain root. In a subfolder, the pages
still work, but change `ErrorDocument` and `RewriteBase` in `.htaccess` and the
root-relative links in `404.html`.

## Email

`send.php` sends:
- one notification to every address in `$RECIPIENTS` (Marisa and Eva), with all
  fields in a table and **Reply-To set to the participant**;
- the acknowledgment to the participant (subject "Your Guided Panchakarma
  Journey Begins Here", HTML plus plain text, Reply-To both organizers).

On success it redirects to `thank-you.html`; if the notification can't be sent,
back to `register.html?error=1#form-error`, which shows both contact emails.

**Default: PHP `mail()`.** Works on most shared hosts with no setup. Deliverability
is much better if `$FROM_EMAIL` is on the site's domain and that domain has SPF/DKIM.

**Recommended: SMTP via PHPMailer.**
1. Install PHPMailer, either `composer require phpmailer/phpmailer` in the site
   folder, or download it from https://github.com/PHPMailer/PHPMailer and copy its
   `src/` folder to `lib/PHPMailer/src/`.
2. Copy `config.local.example.php` to `config.local.php` and fill in the SMTP
   host, port, user and password (or set `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`…
   as environment variables). Never commit `config.local.php`.

**Spam protection:** a hidden honeypot field, and a minimum of 3 seconds between
page load and submit (stamped by JavaScript). Bots that trip either are sent to
the thank-you page without any email being sent. Visitors with JavaScript off
skip the timing check; their notification says so.

**Testing safely:** in `config.local.php` set `$RECIPIENTS = ['you@example.com'];`
so test registrations don't reach the organizers. Errors are written to the PHP
error log with the prefix `[registration]`.

## Replacing the photos

1. Replace `images/<name>.jpg` with the real photo, **keeping the file name**
   (largest size you have, ideally 1600px+ on the long edge; portraits square).
2. Run `bash scripts/make-images.sh` (needs ImageMagick with WebP support).
   It regenerates every size, `og-image.jpg`, the Event crops and the icons.
   Photos are never enlarged: if a photo is narrower than a size, that size is
   saved at the photo's own width.
3. Check the `alt` text in `index.html` still describes the new photo.

The current images are illustrated placeholders, 1000px wide at most, so the
1280 and 1600 files are currently the same as the 1000px original.

| File | Used for |
|---|---|
| kerala-misty-hills-sunrise | opening screen, share image, Event crops |
| kerala-backwaters-morning | What is Panchakarma? and the registration page |
| ayurvedic-oil-and-herbs | What makes this experience different? |
| ayurvedic-spices-cooking | Your journey at a glance |
| ayurvedic-herb-leaves | Learn |
| rasayana-villa-kerala | Experience, gallery |
| morning-herbal-tea-ritual | Integrate |
| rasayana-ayurveda-centre-villas | Where you will stay |
| rasayana-garden-pathway, ayurvedic-treatment-room-lamp | gallery |
| marisa-toriggino, eva-madhavan | portraits |
| western-ghats-kerala-landscape | Your investment |
| lotus-pond-kerala | FAQ |
| kerala-palms-sunset | Contact |

## Editing text

Text lives directly in the HTML files. When you change `css/styles.css` or
`js/main.js`, bump the `?v=1` on their links in every HTML file so browsers
fetch the new version (they are cached for a year).

## Placeholders and guesses (get from the client)

| Placeholder | Where |
|---|---|
| `[FINAL-DOMAIN]` | all pages, robots.txt, sitemap.xml (use `scripts/set-domain.sh`) |
| `no-reply@yourdomain.com` | config.php `$FROM_EMAIL` |
| `[ADDRESS]`, `[TOWN]`, `[POSTCODE]` of Rasayana | index.html structured data |
| `[SOCIAL PROFILE URL]` ×2 | index.html structured data, organizer `sameAs` (delete the entry if they have none) |
| `[LAUNCH-DATE]` | index.html structured data, `offers.validFrom` (YYYY-MM-DD) |
| `http://` links to rasayanaayurveda.co.in, shelteringskys.com, thecompassionateayurvedist.com | kept as http because https could not be checked from the build machine; switch to https if those sites support it |
| `© 2026` | footer, copied from the mock |

## Launch checklist

1. Replace `[FINAL-DOMAIN]` and the other placeholders above, and swap in real
   photos (rerun `scripts/make-images.sh`).
2. Validate the HTML (https://validator.w3.org), the structured data
   (https://search.google.com/test/rich-results and https://validator.schema.org)
   and run Lighthouse on mobile and desktop.
3. Send a test registration and confirm both organizers and the participant get their email.
4. Add the site to Google Search Console and Bing Webmaster Tools, then submit `sitemap.xml`.
5. Ask both practitioners to link to the page from their sites, with descriptive
   anchor text such as "Guided Panchakarma Retreat in Kerala". For a new page,
   these links are the biggest single ranking help.
6. After the retreat, keep the page live and update the dates. If it's cancelled
   or postponed, set the Event's `eventStatus` to match.
