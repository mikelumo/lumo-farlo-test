# Farlo Technical Test

A local WordPress catalogue of London theatre shows, built on Farlo’s starter theme. The custom plugin handles the import, and the theme handles the archive and individual show pages.

## Set up from scratch

1. Install DDEV and a supported Docker provider. On Windows 11 Home, I used Ubuntu in WSL2 with Docker CE.
2. Clone this repository or extract the submission ZIP. Open a terminal in the project folder.
3. Run `ddev start`. The startup hooks generate the local `.env` and install WordPress and the PHP dependencies through Composer inside DDEV.
4. Open the local URL printed by DDEV and complete the WordPress installation. Use local admin credentials.
5. In WordPress, go to **Appearance → Themes** and activate the **Farlo** theme. Then go to **Plugins → Installed Plugins** and activate **Farlo Shows**. You can also activate both from the project folder:

   ```bash
   ddev wp theme activate Farlo
   ddev wp plugin activate farlo-shows
   ```

6. Build the front-end assets and import the shows using the commands below.
7. Open `/shows/` on the local site. Click a show title to open its detail page.

The default local URL is `https://lumo-farlo-test.ddev.site`. If that project name is already in use, run `ddev config --project-name=your-unique-name` before starting and use the URL DDEV prints.

## Build the front-end assets

Run these commands from the project folder:

```bash
ddev exec --dir /var/www/html/web/app/themes/Farlo npm ci --ignore-scripts
ddev exec --dir /var/www/html/web/app/themes/Farlo npm run build
```

The build compiles SCSS to `dist/theme.css` and copies the local Manrope font and its licence into `dist/`. DDEV supplies Node.js, and the npm lockfile pins the dependencies. For live SCSS compilation during development:

```bash
ddev exec --dir /var/www/html/web/app/themes/Farlo npm run watch
```

I used Sass directly because the two views only need a stylesheet and a local font. The archive and single show pages work without custom JavaScript.

## Run the importer

```bash
ddev wp farlo shows import
```

To try a small batch first:

```bash
ddev wp farlo shows import --limit=3
```

The importer reads the Official London Theatre API in pages. It stores each remote show ID in `_olt_show_id` and uses that ID on repeat runs to update the same WordPress post. It also reuses local image attachments by remote media ID. A failed listing page or show save makes the command report an error. An image failure is reported separately, so the show can still be saved and displayed with an artwork fallback.

## Design choices

I wanted the catalogue to feel easy to browse. The theatre artwork already gives each show its own personality, so I kept the layout quiet and put the title, dates and booking link in consistent places. I used Manrope for a clean rhythm across the headings and cards. The grid gives you enough to choose what to open. The individual page gives the description room to breathe and makes booking easy to find.

## Data and trade-offs

- The importer stores opening and end dates in `YYYY-MM-DD` format. It uses the booking-until date first, then falls back to the closing date. Both dates are refreshed on repeat imports.
- Booking links come from `show_ticket_urls` when available, with `alternative_ticketing_url` as a fallback. Shows without a valid booking link have no booking button.
- I couldn’t verify numeric minimum prices in the supplied feed samples. The grid displays **Price unavailable** in place of a minimum price. This is a limitation of the submission against the grid requirement.
- One media record returned HTTP 401 during testing. The listing still imported, and the importer reports the inaccessible image as a warning.
- The importer leaves existing listings in place when they disappear from the feed. I’d agree on an archive policy before automating removals.

## What I verified

- A three-show batch reused the same WordPress post IDs on a second run.
- A full rerun processed 182 listings and created no duplicates.
- I changed both dates on a local post and confirmed that a rerun restored the dates from the feed.
- I opened the archive and the single show page in the browser with real imported data.

## What I’d do before launch

I’d confirm the pricing source and listing expiry rules with the data provider. I’d schedule imports, prevent overlapping runs, and alert on persistent failures. With real traffic and import timings, I’d decide where caching would help and measure it before adding more infrastructure.
