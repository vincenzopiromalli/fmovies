# Contributing to FMovies

Thanks for taking the time to help.

## Before you open an issue

- **Setup questions are not answered in issues.** Installing and configuring the theme is covered step by step in the [setup guide](https://vincenzopiromalli.github.io/fmovies/guide/) (also inside `fmovies-5.0.2-package.zip`). Please read it first.
- **Servers are not discussed here.** The theme ships with no player server, and which servers a site uses is up to its owner. Issues asking for server addresses are closed.
- Search the existing issues: your problem may already be known.

## Reporting a bug

Open a **Bug report** issue and fill in every field: theme version, WordPress version, PHP version, the steps that show the bug, what you expected and what happened. A screenshot or the error from the PHP log helps a lot.

## Suggesting a feature

Open a **Feature request** issue and explain the problem it solves for your site.

## Security problems

Never report them in a public issue. Follow [SECURITY.md](SECURITY.md).

## Pull requests

Small, focused pull requests are welcome:

- one change per pull request;
- follow the WordPress coding standards; JavaScript and CSS are formatted with Prettier (`.prettierrc`);
- every visible text goes through the `fmovie` text domain;
- no comments in files a visitor can open (templates, CSS, JS); short notes in PHP are fine;
- test on PHP 8.0 or newer and on the latest WordPress.

The code is not under an open-source licence (see [LICENSE](LICENSE)). By opening a pull request you agree that your change may be included in FMovies and distributed with it under the project's licence.

## Code of conduct

Everyone taking part follows the [Code of Conduct](CODE_OF_CONDUCT.md).
