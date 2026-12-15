# Admin guide — scheduled task, discount codes, New Year event

## 1. Scheduled task (cPanel cron)

### End-of-lesson reminder and extension offer

cPanel → **Cron Jobs** → add a job that runs **every 5 minutes**:

    */5 * * * * /usr/local/bin/php /home/xya1e2emynet/public_html/cron/reminders.php >/dev/null 2>&1

The script emails learners whose **confirmed online lesson** is about to end
(setting *Extension reminder*, 10 minutes by default). The email contains the
learner's personal lesson link, from which they can ask for an extension.

Settings (Admin → Settings):

| Setting | What it does |
|---|---|
| `online_duration_min` / `online_duration_to` | duration shown for online lessons (45–50 min) |
| `extension_notice_min` | minutes before the end for the reminder; `0` turns it off |

Extension requests appear in **Bookings**, column *Extension*. Filter on
`requested` to see the ones waiting, then set the *Extension request* field to
**Confirmed** or **Not possible**. The extra lesson is invoiced directly by the
academy: there is no online payment on the website.

### Event reminders

The same scheduled task also emails everyone registered for an event, **24 h,
2 h, 1 h and 10 minutes before it starts**. Nothing to configure: it works as
soon as the job above runs every 5 minutes.

Each of those emails — and the first confirmation too — carries a link that
cancels the place and stops the reminders. The seat is freed straight away and
the registration shows as *cancelled* in **Event guests**.

Someone who registers at the last minute only gets the reminders still ahead of
them, never the ones already past.

If the cPanel cron job cannot be set up, open **/tasks/KEY** instead, where KEY
is the *Reminder key* in Admin → Settings. Any uptime monitor can call it every
5 minutes.

## 2. End-of-year campaign: discount code + welcome popup

Everything is ready but **switched off**, waiting for you to confirm the
discount rate and the end date.

1. **The code** — Admin → *Discount codes* → `YENIYIL2027`: adjust the value
   (20%), the end date (31/01/2027) and the maximum number of uses
   (`0` = unlimited), then set **Active** to *Yes*.
2. **The welcome popup** — Admin → *Settings*: the Turkish and English texts are
   already filled in (*Welcome popup: …*). Set **Welcome popup: show it** to `1`.
   It appears on the home page only, once per visitor, and shows again if you
   change the text or the code.
3. **What the learner sees** — an *İndirim kodu* (discount code) field appears at
   the last step of the lesson request. An expired or unknown code is refused
   with a message; a valid code is saved with the request, shown in the email and
   on the booking record (Admin → *Bookings* → *Discount code used*).
   The discount is applied when you invoice: there is no online payment.

## 3. New Year event in Bahçeşehir (RSVP)

Admin → *Events* → **New event**:

- **Type**: networking (or other); **Title**: e.g. "Yeni Yıl Konuşma Buluşması"
- **Starts**: the date you choose
- **Location**: `Bahçeşehir — mekân katılım sayısına göre duyurulacak`
  (the venue can stay undecided, but the field must not be empty, otherwise the
  event does not appear on the website)
- **Capacity**: the maximum number of guests you are prepared to host
- **Price**: `0` for a free evening
- **Published**: ticked

Sign-ups arrive in Admin → *Event guests*, with name, email and phone number:
that is the RSVP list you use to choose the venue. Guests do not need an account.

## 4. Getting found on Google and in AI answers

The site is technically ready (Lighthouse SEO 100/100 on every page). Two
things still have to be done once, from your own accounts.

### Google Search Console (15 minutes, once)

1. Go to https://search.google.com/search-console and sign in with the
   academy's Google account.
2. Add a property → **URL prefix** → `https://xy-academy.net`
3. Choose the verification method **HTML tag**. Copy the value inside
   `content="..."` (a long string of letters and numbers).
4. Paste it in Admin → *Settings* → **Google Search Console verification code**,
   save, then click **Verify** in Search Console.
5. Once verified: menu **Sitemaps** → type `sitemap.xml` → **Submit**.
6. Menu **URL inspection** → paste `https://xy-academy.net/` → **Request indexing**.
   Repeat for the pages that matter most: `/programs`, `/organisations`,
   `/book`, `/about`.

Indexing usually starts within a few days.

### Bing (and therefore Copilot and ChatGPT search)

1. Go to https://www.bing.com/webmasters, sign in, add `https://xy-academy.net`.
2. Bing can import everything from Search Console in one click, or give you a
   code to paste in Admin → *Settings* → **Bing Webmaster verification code**.
3. Submit `sitemap.xml` the same way.

### What is already in place

- `sitemap.xml`: 19 pages, both languages, with last-modified dates
- `robots.txt`: search engines and AI crawlers (GPTBot, ClaudeBot,
  PerplexityBot, Google-Extended, Applebot-Extended…) are allowed on the
  public pages and kept out of the private ones
- `llms.txt`: a plain-text summary of the academy, its programmes and prices,
  the format AI search engines read first
- Structured data on every page: EducationalOrganization, breadcrumbs,
  Course with price and duration on each programme, FAQPage on How It Works,
  Person for the trainers, Event for published speaking events
- A unique title and description per page, in Turkish and in English,
  with `hreflang` so Google serves the right language

### What helps most, after that

1. **Google Business Profile** (google.com/business): free, and the single
   biggest lever for "İngilizce kursu Bahçeşehir" type searches. Needs a real
   address or a service area, opening hours and photos.
2. Ask the first learners for Google reviews.
3. Keep the Speaking Events page alive: each published event is a new
   indexable page with its own structured data.
