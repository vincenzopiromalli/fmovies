<div align="center">

<img src="docs/images/banner.jpg" alt="FMovies WordPress Theme for movies, anime and TV series" width="100%">

<br>

[![Version](https://img.shields.io/badge/version-5.0.2-00acc1?style=for-the-badge)](https://github.com/vincenzopiromalli/fmovies/releases)
[![Live demo](https://img.shields.io/badge/live%20demo-fmovies.cool-0cce6b?style=for-the-badge)](https://fmovies.cool/)
[![PageSpeed](https://img.shields.io/badge/PageSpeed-98%20mobile%20%C2%B7%2099%20desktop-0cce6b?style=for-the-badge&logo=pagespeedinsights&logoColor=white)](#-speed-pagespeed-and-lighthouse)
[![WordPress](https://img.shields.io/badge/WordPress-6.5%2B-21759b?style=for-the-badge&logo=wordpress&logoColor=white)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![Languages](https://img.shields.io/badge/languages-10-00acc1?style=for-the-badge)](#-languages)
[![License](https://img.shields.io/badge/license-all%20rights%20reserved-555?style=for-the-badge)](LICENSE)

# FMovies WordPress Theme

### A fast, light WordPress theme for movies, anime and TV series.
**Import any title from TMDB in one click. Seasons, episodes, posters, cast and trailers included.**

[**Live demo**](https://fmovies.cool/) &nbsp;·&nbsp;
[**Download**](https://github.com/vincenzopiromalli/fmovies/releases/latest) &nbsp;·&nbsp;
[Features](#-features) &nbsp;·&nbsp;
[Speed](#-speed-pagespeed-and-lighthouse) &nbsp;·&nbsp;
[Tour](#-a-quick-tour) &nbsp;·&nbsp;
[Install](#-install-in-five-minutes) &nbsp;·&nbsp;
[Player servers](#%EF%B8%8F-player-servers-and-legal-notice) &nbsp;·&nbsp;
[FAQ](#-faq) &nbsp;·&nbsp;
[**Setup guide**](https://vincenzopiromalli.github.io/fmovies/guide/)

**⭐ Downloaded FMovies? [Give it a star](https://github.com/vincenzopiromalli/fmovies/stargazers): it is free and helps other people find the theme.**

</div>

<br>

> [!TIP]
> **This is the official FMovies WordPress Theme.** Version 5 is a complete rewrite: no licence key, no encrypted files, no ionCube. The copies shared on "nulled" sites are the old 4.x version, and files from those sites often come with hidden code added. Download the clean, up-to-date version only from the [Releases](https://github.com/vincenzopiromalli/fmovies/releases/latest) page.

> [!IMPORTANT]
> **FMovies hosts no video and ships with no streaming server.** It is a catalogue theme: titles, posters and episode lists come from [TMDB](https://www.themoviedb.org). The player stays empty until the site owner adds a server, and which servers to add is entirely the site owner's choice and responsibility. [Read the full notice](#%EF%B8%8F-player-servers-and-legal-notice).

<br>

## ✨ Features

<table>
<tr>
<td width="33%" valign="top">

### 🎬 TMDB importer
Search TMDB from the dashboard and import movies and series one by one or in bulk. Title, plot, poster, backdrop, genres, cast, directors, countries, runtime, rating and trailer are filled in for you. The same **Fetch** box works inside the block editor and the classic editor.

</td>
<td width="33%" valign="top">

### 📺 Seasons & episodes
Series pages list every season and episode, read live from TMDB, with a "go to episode" box. The theme remembers the last episode each visitor opened.

</td>
<td width="33%" valign="top">

### 🔎 Native filters
Filter the whole catalogue by type, genre, country, year and rating, and sort the results. No filter plugin is needed.

</td>
</tr>
<tr>
<td valign="top">

### ❤️ Favorites & ratings
Visitors bookmark titles and find them on their own Favorites page, filtered by date added (today, this week, this month) and by type. Star ratings come from the site's own visitors.

</td>
<td valign="top">

### 🧭 Built-in pages
Home, Top IMDB, Most Watched, Recently Updated, A–Z list, Filters, Favorites, FAQ, Contact and Request. They are all created when you activate the theme.

</td>
<td valign="top">

### 🧩 Widgets
Top titles by day, week or month, Most Commented and Genres widgets, plus a Recently Updated list on the home page. Every sidebar block keeps the same look.

</td>
</tr>
<tr>
<td valign="top">

### 🚀 Fast and private
Fonts and icons are served by the theme itself, with no Google Fonts, CDN, Gravatar or share script. The icon font holds only the 51 icons the theme uses, about 4 KB. Every poster and backdrop comes in the size the screen needs, so phones download far less. [See the scores](#-speed-pagespeed-and-lighthouse).

</td>
<td valign="top">

### 📈 SEO ready
Clean structured data, and ratings only when real visitors have voted. Works with Yoast SEO: title data in its schema graph, `%%fmovie_year%%` and `%%fmovie_type%%` variables, and helper categories kept out of the sitemaps.

</td>
<td valign="top">

### 🛡️ Hardened
Report, contact and request forms check a signed token and the page they come from, then make each visitor wait 10 minutes between sends. Front-end login is rate limited. Code follows the WordPress coding standards for sanitizing and escaping.

</td>
</tr>
</table>

<br>

## ⚡ Speed: PageSpeed and Lighthouse

**See it for yourself on the live demo: [fmovies.cool](https://fmovies.cool/).**

Version 5.0.2 was tuned page by page with Google Lighthouse. The live demo was measured twice on the same day, first on 5.0.1 and then on 5.0.2, with the same content and the same server. Only the theme changed.

<img src="docs/images/speed/summary.jpg" alt="Lighthouse scores on phones, 5.0.1 against 5.0.2: home 82 to 97, title page 67 to 99, genre 93 to 97, landing 100 to 100" width="100%">

### Google PageSpeed Insights

The home page of the live demo, tested by Google's own servers: **98 on mobile, 99 on desktop**, with 100 for Best Practices and SEO. [Open the full report](https://pagespeed.web.dev/analysis/https-fmovies-cool-home/7uf8rkvv63i5dhqejqlu17?form_factor=mobile).

<table>
<tr>
<td width="50%"><a href="https://pagespeed.web.dev/analysis/https-fmovies-cool-home/7uf8rkvv63i5dhqejqlu17?form_factor=mobile"><img src="docs/images/speed/psi-home-mobile.png" alt="PageSpeed Insights, home page, mobile: Performance 98, Accessibility 100, Best Practices 100, SEO 100"></a><p align="center"><b>Mobile</b>: 98 · 100 · 100 · 100</p></td>
<td width="50%"><a href="https://pagespeed.web.dev/analysis/https-fmovies-cool-home/7uf8rkvv63i5dhqejqlu17?form_factor=desktop"><img src="docs/images/speed/psi-home-desktop.png" alt="PageSpeed Insights, home page, desktop: Performance 99, Accessibility 96, Best Practices 100, SEO 100"></a><p align="center"><b>Desktop</b>: 99 · 96 · 100 · 100</p></td>
</tr>
</table>

### Lighthouse, page by page

Scores are Performance / Accessibility / Best Practices / SEO.

| Page | 5.0.1, mobile | **5.0.2, mobile** | **5.0.2, desktop** |
|---|:-:|:-:|:-:|
| [Landing](https://fmovies.cool/) | 100 / 92 / 100 / 100 | **100 / 100 / 100 / 100** | **100 / 100 / 100 / 100** |
| [Home](https://fmovies.cool/home/) | 82 / 88 / 96 / 100 | **97 / 100 / 100 / 100** | **99 / 96 / 100 / 100** |
| [Title page](https://fmovies.cool/9-1-1/) | 67 / 81 / 96 / 100 | **99 / 97 / 100 / 100** | **100 / 97 / 100 / 100** |
| [Genre](https://fmovies.cool/genre/action/) | 93 / 82 / 96 / 100 | **97 / 96 / 100 / 100** | **100 / 96 / 100 / 100** |

What a phone actually gets:

| Page | Downloaded | Main picture shows after | Layout shift |
|---|:-:|:-:|:-:|
| Landing | 502 KiB → **369 KiB** | 0.9 s → **0.9 s** | 0 → **0** |
| Home | 1,569 KiB → **518 KiB** | 4.9 s → **2.5 s** | 0.001 → **0.001** |
| Title page | 676 KiB → **308 KiB** | 3.6 s → **2.0 s** | 0.696 → **0.001** |
| Genre | 1,037 KiB → **535 KiB** | 3.3 s → **2.5 s** | 0.001 → **0.001** |

<details>
<summary><b>The Lighthouse reports, before and after</b></summary>
<br>

| | 5.0.1, mobile | 5.0.2, mobile | 5.0.2, desktop |
|---|---|---|---|
| Landing | <img src="docs/images/speed/before-landing-mobile.png" alt="5.0.1 landing, mobile"> | <img src="docs/images/speed/after-landing-mobile.png" alt="5.0.2 landing, mobile"> | <img src="docs/images/speed/after-landing-desktop.png" alt="5.0.2 landing, desktop"> |
| Home | <img src="docs/images/speed/before-home-mobile.png" alt="5.0.1 home, mobile"> | <img src="docs/images/speed/after-home-mobile.png" alt="5.0.2 home, mobile"> | <img src="docs/images/speed/after-home-desktop.png" alt="5.0.2 home, desktop"> |
| Title page | <img src="docs/images/speed/before-title-mobile.png" alt="5.0.1 title page, mobile"> | <img src="docs/images/speed/after-title-mobile.png" alt="5.0.2 title page, mobile"> | <img src="docs/images/speed/after-title-desktop.png" alt="5.0.2 title page, desktop"> |
| Genre | <img src="docs/images/speed/before-genre-mobile.png" alt="5.0.1 genre, mobile"> | <img src="docs/images/speed/after-genre-mobile.png" alt="5.0.2 genre, mobile"> | <img src="docs/images/speed/after-genre-desktop.png" alt="5.0.2 genre, desktop"> |

</details>

**What changed in 5.0.2**

- **Right-sized images.** Posters and backdrops come from TMDB in the size each screen needs, so a phone no longer downloads desktop pictures.
- **The top picture first.** The slider or title backdrop is requested before anything else; pictures further down wait until they are near.
- **No jumping.** Every image has its size reserved, so the page does not move while it loads.
- **Lighter files.** The theme's own images are WebP, and scripts no longer hold up the page.
- **Accessible.** One main heading per page with the others in order, zoom allowed on phones, larger tap targets, labelled page links, and a player toolbar that works from the keyboard.

<sub>Measured with Lighthouse 13.8.0 on the live demo on December 11, 2026 (mobile: simulated mid-range phone on a slow 4G connection). Scores change by a few points from one run to the next and depend on the server, the content and the plugins of each site.</sub>

<br>

## 📸 A quick tour

<table>
<tr>
<td width="50%"><img src="docs/images/home.jpg" alt="Home page with slider and trending row"><p align="center"><b>Home</b>: slider, trending row, recommended tabs</p></td>
<td width="50%"><img src="docs/images/single-tv.jpg" alt="Title page of a TV series"><p align="center"><b>Title page</b>: player, servers, actions</p></td>
</tr>
<tr>
<td><img src="docs/images/filters.jpg" alt="Filters page"><p align="center"><b>Filters</b>: type, genre, country, year, rating</p></td>
<td><img src="docs/images/top.jpg" alt="Top IMDB page with Top 10 widget"><p align="center"><b>Top IMDB</b> with the Top 10 widget</p></td>
</tr>
<tr>
<td><img src="docs/images/single-movie.jpg" alt="Title page of a movie"><p align="center"><b>Movie page</b></p></td>
<td><img src="docs/images/az.jpg" alt="A to Z list"><p align="center"><b>A–Z list</b></p></td>
</tr>
</table>

<details>
<summary><b>See the whole home page</b></summary>
<br>
<p align="center"><img src="docs/images/home-full.jpg" alt="Full home page" width="70%"></p>
</details>

### 📱 Made for phones

<table>
<tr>
<td width="25%"><img src="docs/images/m-home.jpg" alt="Home on a phone"></td>
<td width="25%"><img src="docs/images/m-menu.jpg" alt="Menu on a phone"></td>
<td width="25%"><img src="docs/images/m-single.jpg" alt="Episodes on a phone"></td>
<td width="25%"><img src="docs/images/m-filters.jpg" alt="Filters on a phone"></td>
</tr>
<tr>
<td align="center">Home</td>
<td align="center">Menu</td>
<td align="center">Servers & episodes</td>
<td align="center">Filters</td>
</tr>
</table>

### 🛠️ In the dashboard

<table>
<tr>
<td width="50%"><img src="docs/images/admin-importer.jpg" alt="TMDB importer"><p align="center"><b>Importer</b>: search, see what is already in the catalogue, bulk import</p></td>
<td width="50%"><img src="docs/images/admin-editor.jpg" alt="Fetch box in the post editor"><p align="center"><b>Fetch box</b>: fill a post from a TMDB or IMDb ID</p></td>
</tr>
<tr>
<td><img src="docs/images/admin-settings.jpg" alt="Theme settings"><p align="center"><b>Settings</b>: TMDB key and language</p></td>
<td><img src="docs/images/admin-player.jpg" alt="Player servers settings"><p align="center"><b>Player</b>: your own servers, with <code>{tmdb}</code> <code>{imdb}</code> <code>{season}</code> <code>{episode}</code></p></td>
</tr>
</table>

<br>

## 🚀 Install in five minutes

**Requirements:** WordPress 6.5 or newer, PHP 8.0 or newer, and a free [TMDB API key](https://www.themoviedb.org/settings/api). It runs on Apache and nginx with WordPress's usual rules.

1. **Download** `fmovie.zip` and `fmovies-companion.zip` from the [latest release](https://github.com/vincenzopiromalli/fmovies/releases/latest).
2. **Install the theme:** *Appearance › Themes › Add New › Upload Theme*, choose `fmovie.zip`, then **Activate**.
   The theme creates its pages, menus, widgets and categories by itself.
3. **Install the plugin:** *Plugins › Add New › Upload Plugin*, choose `fmovies-companion.zip`, then **Activate**.
   It adds the catalogue taxonomies (actors, directors, countries, years…) and the shortcodes.
4. **Add your TMDB key:** *FMovies › Settings › General*.
5. **Import titles:** *FMovies › Importer*, search, click **Import**. You're done. 🎉
6. **Star the repository** with the ⭐ **Star** button at the top of this page. It costs nothing and helps other people find FMovies.

Need more detail? The [step-by-step guide](https://vincenzopiromalli.github.io/fmovies/guide/) covers every setting, the home page rows, menus, SEO and troubleshooting. It also comes inside the package zip and works offline.

<br>

## ⚖️ Player servers and legal notice

<table>
<tr>
<td>

**FMovies is a WordPress theme, not a streaming service.**

- It **does not host, store, upload or distribute** any video file.
- It **ships with no player server**. A fresh install has an empty server list, so no video address exists anywhere in the code.
- Titles, plots, posters and episode lists come from **TMDB's public API**, under TMDB's terms.
- The *Player* settings only let the site owner type the address of an embed player they choose to use, for example their own media server, a licensed provider or a public-domain archive.

**Choosing whether to add servers, and which ones, is entirely up to the site owner.** The owner is solely responsible for the content their site embeds or links to, for holding the rights or licences it needs, and for following the laws of their country and the terms of every service they use. The author of this theme does not provide, recommend or endorse any third-party server and accepts no liability for how the theme is used.

</td>
</tr>
</table>

<br>

## 🌍 Languages

Every text of the theme is translatable, and these come ready:

| | | | | |
|:-:|:-:|:-:|:-:|:-:|
| 🇮🇹 Italiano | 🇩🇪 Deutsch | 🇪🇸 Español | 🇫🇷 Français | 🇧🇷 Português |
| 🇷🇺 Русский | 🇹🇷 Türkçe | 🇮🇩 Bahasa Indonesia | 🇮🇳 हिन्दी | 🇸🇦 العربية |

The theme follows the site language set in *Settings › General*. The `fmovie.pot` template is in `fmovie/languages/` for new translations. Imported titles and plots use the TMDB language chosen in the theme settings.

<br>

## 🔒 Privacy and speed

| What | How |
|---|---|
| Fonts | Oswald and Work Sans, served from the theme folder |
| Icons | A 4 KB subset of Bootstrap Icons, served from the theme folder |
| Avatars | The author's initial, with no Gravatar request |
| Sharing | Plain links, with no share script and no tracking |
| Posters | Loaded from TMDB in the size each screen needs; the ones below the fold wait until they are near |
| Trailers | YouTube loads only when a visitor opens the trailer |

The only outside addresses a page uses are the TMDB images, the trailer (on demand) and the player servers the site owner adds.

Behind Cloudflare or another proxy, tell the theme which header carries the visitor's address so the form limits work per visitor:

```php
// wp-config.php
define( 'FMOVIE_TRUSTED_IP_HEADER', 'HTTP_CF_CONNECTING_IP' );
```

<br>

## 📁 What's in this repository

```
fmovie/               the theme  (Appearance › Themes)
fmovies-companion/    the companion plugin  (Plugins)
guide/index.html      the setup guide, a single page that works offline
docs/images/          the pictures of this page
```

Release zips are built from these folders: [Releases](https://github.com/vincenzopiromalli/fmovies/releases).

<br>

## ❓ FAQ

<details>
<summary><b>Do I need a TMDB account?</b></summary>
<br>
Yes. A free account gives you an API key in a minute. Each site uses its own key, which you enter in <i>FMovies › Settings</i>.
</details>

<details>
<summary><b>Can I rename the Movies and TV Series categories, or the genres?</b></summary>
<br>
Yes, rename or translate them freely. The theme recognises its categories whatever their name or slug, and genres stay linked to their TMDB genre. If a helper category is deleted by mistake, the theme creates it again and the importer keeps filing movies and series correctly.
</details>

<details>
<summary><b>How do I put a title in the slider, the recommended tabs or the trending row?</b></summary>
<br>
Tick the <b>Slider</b>, <b>Recommended</b> or <b>Trending</b> category in the post editor. Those categories only arrange the home page and stay out of the sitemaps.
</details>

<details>
<summary><b>The player shows nothing. Why?</b></summary>
<br>
Because the theme ships with no server. Add the servers you have the right to use in <i>FMovies › Settings › Player</i>. See the <a href="#%EF%B8%8F-player-servers-and-legal-notice">legal notice</a>.
</details>

<details>
<summary><b>Does it work with nginx?</b></summary>
<br>
Yes. The theme needs no rewrite rule of its own, and the episode lists fall back to a plain address if the REST route is blocked.
</details>

<details>
<summary><b>Can I use Contact Form 7 instead of the built-in forms?</b></summary>
<br>
Yes. With Contact Form 7 active, put its shortcode in the Contact or Request page and the theme shows it in place of its own form.
</details>

<br>

## 🎨 Theme covers

Four covers for the theme. The first, *Premiere*, is the screenshot WordPress shows in *Appearance › Themes*.

<table>
<tr>
<td width="50%"><img src="docs/images/cover-v1.jpg" alt="Cover: Premiere"></td>
<td width="50%"><img src="docs/images/cover-v2.jpg" alt="Cover: Perspective"></td>
</tr>
<tr>
<td><img src="docs/images/cover-v3.jpg" alt="Cover: Bento"></td>
<td><img src="docs/images/cover-v4.jpg" alt="Cover: Poster wall"></td>
</tr>
</table>

<br>

## 📝 Changelog

The full list of changes is in [`fmovie/readme.txt`](fmovie/readme.txt).

**5.0.2** is the speed update: images in the right size for each screen, the top picture loaded first, no layout jumps, WebP theme images and better accessibility. See [Speed](#-speed-pagespeed-and-lighthouse). It also prints a page description when no SEO plugin is active, with Yoast SEO imported titles now share their own poster on social media, and the footer credit can be switched off in the settings.

**5.0.1** is a complete rewrite. It brings a new TMDB importer for both editors, native filters and forms, a Favorites page with filters, servers set from the settings, local fonts and icons, 10 translations and Yoast SEO support, and it removes the licence key and every encrypted file.

<br>

## 🙏 Credits

- Movie and TV data and images from **[TMDB](https://www.themoviedb.org)**. *This product uses the TMDB API but is not endorsed or certified by TMDB.*
- Icons: [Bootstrap Icons](https://icons.getbootstrap.com), MIT licence.
- Fonts: [Oswald](https://fonts.google.com/specimen/Oswald) and [Work Sans](https://fonts.google.com/specimen/Work+Sans), SIL Open Font Licence.
- Posters in the screenshots belong to their respective owners and are shown only to illustrate the theme.

## 📄 License

© 2024–2026 fr0zen. All rights reserved. See [LICENSE](LICENSE).
The bundled fonts and icons keep their own open licences.

<div align="center">
<br>
<sub>Made with ☕ and a lot of late nights by <b>fr0zen</b>.</sub>
</div>
