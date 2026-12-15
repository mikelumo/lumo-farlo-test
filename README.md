# Farlo Technical Test

A local WordPress catalogue of London theatre shows, built on Farlo's starter theme. The custom plugin handles the import, and the theme handles the archive and individual show pages.

## Set up from scratch

1. Install DDEV and Docker. On Windows 11 Home, I used Ubuntu in WSL2 with Docker CE.
2. Extract the ZIP or clone the repo. Open a terminal in the folder that contains this README.
3. Run `ddev start`. This starts the local web server and database, writes the local settings file, and installs WordPress and the PHP packages.
4. Open the URL DDEV prints and complete the WordPress installer. Create a local admin account.
5. In WordPress, go to **Appearance → Themes** and activate **Farlo**. Then go to **Plugins → Installed Plugins** and activate **Farlo Shows**. You can also use these commands:

   ```bash
   ddev wp theme activate Farlo
   ddev wp plugin activate farlo-shows
   ```

6. Build the styles and import the shows using the commands below.
7. Open **/shows/** on the local site. Click a show title to see its detail page.

The default URL is `https://lumo-farlo-test.ddev.site`. If the project name is already in use, run `ddev config --project-name=your-unique-name` before `ddev start`, then use the URL DDEV prints.

## Build the styles

From the project folder, run:

```bash
ddev exec --dir /var/www/html/web/app/themes/Farlo npm ci --ignore-scripts
ddev exec --dir /var/www/html/web/app/themes/Farlo npm run build
```

The first command installs the build tools. The second makes the CSS file the browser reads and copies the Manrope font and its licence into `dist/`. I used Sass because the pages only needed styles and a font.

If you're editing the styles, this command rebuilds them when you save:

```bash
ddev exec --dir /var/www/html/web/app/themes/Farlo npm run watch
```

## Import the shows

Run a small test with three shows:

```bash
ddev wp farlo shows import --limit=3
```

Import the full list:

```bash
ddev wp farlo shows import
```

The importer asks Official London Theatre for one batch of shows at a time. Each show has a number in the feed. I save that number on its WordPress post as `_olt_show_id`. On the next run, the importer looks for that number. If it finds it, it updates the same post. Otherwise, it creates one. Two shows can have the same title, so I use the number to tell them apart.

## Decisions I made/trade-offs

- **Dates.** I show when the show opens and use the booking-until date for the end. If that's missing, I use the closing date. The importer updates both dates on repeat runs.
- **Booking links.** I use the main ticket links first, then the alternative link if the feed provides one. If there's no valid link, I leave out the button so it doesn't send anyone to a dead end.
- **Prices.** I couldn't verify a minimum price in the feed samples. The card says **Price unavailable**. That means the numeric price requirement is still open.
- **Images.** I reuse images that have already been downloaded. One image request returned 401, which means the request was denied. The importer kept the show, reported the image issue, and continued. The page has a placeholder for missing artwork.
- **Missing shows.** If a show disappears from the feed, I leave the WordPress listing in place. I'd want to know whether the show ended or the feed had a problem before hiding it.
- **Design.** I wanted people to find a show quickly. I let the artwork stand out and kept the title, dates, and booking button easy to spot. I gave the description more room on the show page.

## What I checked

- The full repeat import updated 182 shows and created zero duplicates.
- I changed both dates for Tristan & Yseult, ran the importer again, and saw it restore the right dates on the same WordPress post.
- I set up a fresh copy, rebuilt the styles, and imported three shows. I checked the grid and show page, including on mobile.

## What I'd do before launch

1. **Confirm ticket prices.** Ask the feed provider where to get the minimum price and check a few shows against their booking pages. That tells me what I can display with confidence.
2. **Agree on when to hide a show.** Ask the site owner what should happen to old or missing listings. Test the rule before using it on the full catalogue, so a temporary feed issue doesn't hide active shows.
3. **Run the import on a schedule.** Agree on how often dates and links need refreshing. Schedule the existing command and have it skip a run if the previous one is still going.
4. **Find out quickly when imports keep failing.** Keep a record of each run and alert the team if the feed repeatedly fails. A missing image can remain a warning because the listing still works.
5. **Check whether the site needs speeding up.** Time the import and load the grid with a full set of shows. If the grid is slow, I'd test serving a saved copy of the page and check that fresh dates still appear after an import.
