# FMovies

Author: fr0zen
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 5.0.2
License: All rights reserved
License URI: https://github.com/vincenzopiromalli/fmovies/blob/main/LICENSE

# Description

A theme for movies, anime and TV series, with a built-in TMDB importer. It is
mobile friendly, fast and light, and reads titles, posters and episodes from
The Movie Database.

# Installation

1. Upload the theme and activate it.
2. On activation the theme sets itself up: it creates its pages (Home,
   Favorites, Top IMDB, Most Watched, Contact, Request, FAQs, Filters, AZ List),
   the header and footer menus, the sidebar widgets, and the catalogue
   categories (Movies, TV Series, Slider, Trending, Recommended). Switching the
   theme off and on again restores them.
3. Open FMovies > Settings and enter your TMDB API key. Without a key the
   importer and the episode lists cannot read from The Movie Database.
4. The companion plugin "FMovies Companion" adds the catalogue taxonomies
   (actors, directors, countries, years...) and the shortcodes. Install and
   activate it so those features work; the theme shows a reminder until you do.

# Notes

- The categories "Movies", "TV Series", "Slider", "Trending" and
  "Recommended" can be renamed. If one is deleted, the theme creates it again
  the next time it needs it, and the importer always files movies under Movies
  and series under TV Series.
- Genres are linked to their TMDB genre, so they can be renamed or translated
  and the importer keeps using them.
- To put a title in the slider, the recommended tabs or the trending row, assign
  the post to the "Slider", "Recommended" or "Trending" category.
- To change the logo use the Customizer, or the Site Title under
  Settings > General.
- Player servers are set in FMovies > Settings > Player. The theme ships with
  no server; add your own there.
- A step-by-step setup guide comes with the theme package (guide/index.html).
- The theme runs on Apache and on nginx with WordPress's usual rules; it needs
  no rule of its own.
- Fonts and icons are served by the theme itself. The only outside addresses a
  page uses are the TMDB posters, the YouTube trailer (loaded when opened) and
  the player servers you add.
- Behind Cloudflare or another proxy, add to wp-config.php the header that
  carries the visitor address, for example:
  define( 'FMOVIE_TRUSTED_IP_HEADER', 'HTTP_CF_CONNECTING_IP' );

# Changelog 5.0.2

- Updated: PageSpeed and Lighthouse: posters and backdrops load in the size
  each screen needs, the picture at the top of a page loads first, theme
  images are WebP; phones download far less.
- Updated: Accessibility: one main heading per page with the others in order,
  zoom allowed on phones, larger footer links, labels on the page links, and
  the player toolbar works from the keyboard.
- Updated: Without an SEO plugin the theme prints a page description itself.
- Fixed: With Yoast SEO, imported titles share their poster on social media
  instead of the site's default image.
- Fixed: The title page and the Favorites page no longer jump while loading.
- Fixed: Posters and the logo keep their proportions instead of stretching.
- Updated: The footer credit links to the official FMovies WordPress Theme
  page and can be switched off in FMovies › Settings › Home.

# Changelog 5.0.1

- Added: Player servers are added and edited from the theme settings.
- Added: Native contact and request forms, no external plugin needed.
- Added: Native catalogue filters, no external plugin needed.
- Added: Function that remembers the last episode visited.
- Added: Customizable navigation menu, footer menus left and right.
- Added: Most Commented widget.
- Added: The FAQ page is edited from its page editor.
- Added: Posters from TMDB become the featured image without being uploaded.
- Added: Ready for Yoast SEO: title data in its schema graph, %%fmovie_year%%
  and %%fmovie_type%% variables, service categories kept out of the sitemap.
- Added: Star ratings appear in the structured data only when the site's own
  visitors have voted; TMDB scores are never used there.
- Added: Favorites page with filters (added today, this week, this month;
  movies or TV series) and buttons to remove one title or all of them.
- Added: After sending a form or a report, a visitor waits 10 minutes before
  sending it again; requests must come from a page of the site.
- Added: Step-by-step setup guide.
- Updated: The TMDB importer works in the block editor and the classic editor.
- Updated: Service categories and genres can be renamed; a deleted service
  category is created again and the importer keeps using the right one.
- Updated: Only the five tags shown on a title are imported.
- Updated: Fonts and icons are served by the theme, no Google Fonts and no CDN;
  the icon font holds only the icons the theme uses.
- Updated: Share buttons are plain links, no outside script.
- Updated: Comment avatars show the author's initial, no Gravatar requests.
- Updated: Code rewritten to the WordPress coding standards, no errors.
- Updated: Importer rewritten, simpler and faster.
- Updated: Texts are translated through language files (10 languages included)
  instead of the old Translate options.
- Fixed: The player and the episode lists work on nginx.
- Fixed: On phones and tablets the menu button and the other controls react
  to the first tap.
- Fixed: Header submenus stay open while the mouse reaches them; a click keeps
  them open.
- Fixed: Pages from older installs no longer show their form twice.
- Fixed: Sidebar widgets keep the same spacing and style whatever is added.
- Removed: Disqus comments; WordPress comments are used.
- Removed: Recent Posts widget.
- Removed: License key, encrypted files and the ionCube requirement.
- Removed: The built-in TMDB API key; each site uses its own key, and the
  importer says so when none is set.
- Removed: Unused images.

# Copyright

fr0zen 2024, all rights reserved.

Bundled third-party files keep their own licences, found next to them in
assets/fonts: Oswald and Work Sans (SIL Open Font License 1.1) and Bootstrap
Icons (MIT).
