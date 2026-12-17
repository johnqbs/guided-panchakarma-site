# Test report (December 16, 2026)

Tested locally (PHP built-in server, headless Chrome, Lighthouse 12) with the
placeholder images and `[FINAL-DOMAIN]` not yet filled in.

## Lighthouse

| Page | Device | Performance | Accessibility | Best Practices | SEO |
|---|---|---|---|---|---|
| index.html | mobile | 91 | 100 | 100 | 85 |
| index.html | desktop | 100 | 100 | 100 | 85 |
| register.html | mobile | 96 | 100 | 100 | 85 |
| register.html | desktop | 100 | 100 | 100 | 85 |

Mobile index: LCP 3.4 s (simulated slow 4G), CLS 0, TBT 0 ms, 591 KiB total.

- **SEO 85** comes only from the placeholders: robots.txt's sitemap URL and the
  canonical link both contain `[FINAL-DOMAIN]`. Running `scripts/set-domain.sh`
  fixes both.
- **LCP 3.4 s on mobile** (target 2.5 s). The LCP element is the hero image,
  preloaded with high priority. The illustrated placeholders have a heavy grain
  texture that compresses badly (146 KB for the 960px WebP). Real photos will
  likely be lighter; rerun Lighthouse after swapping them, and if it is still
  over 2.5 s, encode the hero at lower quality.

## Other checks

- No horizontal scrolling and exactly one H1 at 320, 360, 375, 393, 412, 768,
  820, 1024, 1280 and 1440px on all four pages; no console errors or failed requests.
- Bottom bar: hidden while the hero or contact Reserve button is on screen;
  the footer ends exactly at the top of the bar on phones (nothing covered).
- Sticky photos on desktop; photo-first stacking below 820px.
- Every image loads its WebP at the expected size; all but the hero are lazy.
- HTML: html-validate (recommended rules), no errors. JSON-LD parses.
- Form: empty submit shows 7 inline messages and focuses the first field; a
  valid submit reaches thank-you.html and sends 2 emails (checked through a fake
  sendmail: notification to both organizers with Reply-To the participant, and
  the acknowledgment with the participant's first name). Header injection, bad
  email, the honeypot and a submit under 3 seconds are all rejected.
  `?error=1#form-error` shows the error box with and without JavaScript.

## Not tested here (do before launch)

- Real email delivery from the host (mail() or SMTP), and spam-folder placement.
- Safari / iOS and Firefox, real devices, 200% zoom, VoiceOver/TalkBack.
- Rich Results Test and W3C validator on the live URL.
- `.htaccess` on the real Apache host (redirects, headers, compression).
- CSS is ~23 KB unminified (under the 30 KB budget); minify only if needed.
