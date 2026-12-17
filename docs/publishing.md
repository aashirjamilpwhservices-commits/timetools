# Publishing guide

Plain steps for the site owner. Everything happens in the WordPress dashboard; no code.

## 1. One-time launch setup

1. **Install** the theme (`timetools-theme.zip`) and plugin (`timetools-core.zip`) from
   Appearance → Themes → Add New → Upload and Plugins → Add New → Upload. Activate both.
   Install and activate **Rank Math SEO** (free) from Plugins → Add New.
2. **Settings → Permalinks:** choose **Post name** and save.
3. **Settings → General:** Site Title **ClockMyPay**, Tagline **Count your hours. Know your
   pay.** (the tagline also heads the footer and `/llms.txt`). Launch content fills in the
   tagline if it is empty.
4. **Rank Math setup wizard** (or Rank Math → Titles & Meta / General Settings later):
   - Site type: **Small business / organization** (Organization, not Person), with your
     site name. Launch content adds the logo if none is set (see `brand.md`).
   - Titles & Meta → **Separator**: `-` (page titles end with " - Site Title").
   - General Settings → **Breadcrumbs: on**, separator `›`, show Home.
   - Sitemap: leave on. Leave **Content AI** and the **llms.txt module off** (the plugin
     serves `/llms.txt` in the required format).
5. **Tools → Launch content → Install missing content.** This creates the homepage
   calculator, the Military Time Chart, the timesheet guide and template, Blog, About,
   Contact, Privacy Policy, Terms, the three launch posts, categories and images, each with
   its Rank Math title, description, focus keyword and schema. It never changes or deletes
   anything that already exists, so it is safe to press again.
6. **Settings → Reading:** check that "Tool shown on the homepage" is **Time Card
   Calculator** and "Posts page" is **Blog** (the installer sets both on a fresh site).
7. **Contact form:** messages go to the Administration Email Address (Settings → General).
   Send yourself a test message from the Contact page.
8. **Caching (ask your host if unsure).** Theme and plugin files have a version in their
   address, so they can be cached for a year. On Apache hosting add this to `.htaccess`:

   ```apache
   <IfModule mod_headers.c>
     <FilesMatch "\.(css|js|woff2|webp|svg)$">
       Header set Cache-Control "public, max-age=31536000, immutable"
     </FilesMatch>
   </IfModule>
   ```

   Use a page cache if your host offers one, but exclude the Contact page (its form needs a
   fresh security token).

## 2. Publishing a blog post

1. Posts → Add New. Write the title (it becomes the page's H1) and the text with normal
   blocks. Use **Heading (H2)** for sections; the table of contents builds itself from them
   when there are three or more.
2. **Featured image:** a WebP image about 1200×675, with **Alternative text** that
   describes it and contains the focus keyword naturally. No AI photos of people.
3. **Category:** Guides, Overtime & Pay Rules or Timesheet Help. Add a few tags if useful.
4. **Rank Math panel:** focus keyword; SEO title 37–47 characters (Rank Math adds
   " - Site Title"); meta description 140–160 characters containing the keyword. Keep the
   keyword natural (at most 1% of the words). Ignore Rank Math's push to add more keyword
   uses, more words or Content AI — see DECISIONS.md.
5. Link to the homepage calculator and at least two other pages with descriptive link text.
   Cite only official sources (dol.gov, the FLSA, California DIR or a state labor office),
   and say "rules vary by state" where they do.
6. Publish. The sitemap, `/llms.txt`, breadcrumbs and Article schema update automatically.

## 3. Adding or editing FAQs

Use the **FAQ by Rank Math** block (search "FAQ" in the block inserter), once per page, at
the end. Each item is a question and an answer. The block prints the visible FAQ and the
FAQPage schema from the same text, so they always match. Aim for 5–6 real questions.

## 4. "Last updated"

The "Last updated Month Year" line uses the date WordPress records when you update a page.
Update a page only when its content really changes; a re-save without real changes shows a
newer date than the content deserves.

## 5. Adding analytics or ads later

The site sends a Content-Security-Policy that blocks scripts from other websites. Adding
analytics or ads needs their addresses added to it (a developer adds them with the
`timetools_csp_directives` filter). Ad slots are already reserved in the layout.
