# Changelog

All notable changes to `masilia/ibexa-blocks` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/) (before 1.0, a minor version may contain breaking changes).

## [Unreleased]

## [0.17.0] - 2026-12-21

### Added
- Tags and categories can be taxonomy fields of `masilia/ibexa-taxonomies` (`^0.3`, a suggestion): a field of type `masilia_taxonomy_entry_assignment` is rendered as the list of its entries, `[{id, name}, …]` (hidden entries left out), instead of being ignored.
- The settings `search.category_taxonomy_field` and `search.tags_taxonomy_field` make the filters of the search use those fields, the value of a filter being the id of the entry, and the facets `categories` and `tags` come from them as `{entry id: name}` (Solr only: with the legacy engine such a facet is empty). Without them nothing changes.

## [0.16.1] - 2026-12-20

### Fixed
- The SEO metas field of `masilia/ibexa-seo` is never rendered, with either identifier of its field type (`novaseometas` and `masilia_seo_metas`): the field gives `null` without an error or a log, whatever `fields.unknown_type` says, and with no `fields.ignored_types` to write (the metas reach the page through the SEO head of the layout). `masilia:seo:migrate-field-type` of ibexa-seo moves a project to the new identifier; before this, a field of that type made an error on every page in debug and a log line in production. What a project lists in `fields.ignored_types` is kept in addition. A project renderer written for one of these two types is no longer called (the type is ignored first).

## [0.16.0] - 2026-12-19

### Added
- `Masilia\Contracts\IbexaBlocks\SeoHead` (`render(?object $content = null): string`) and the Twig function `masilia_seo_head(content)`: the SEO part of the `<head>`, given by the package that implements the contract (masilia/ibexa-seo); `NullSeoHead` by default, so a site without it has none.

### Changed
- The Composer suggestion for the SEO metas is `masilia/ibexa-seo` (it was `novactive/ezseobundle`, which it replaces).

### Fixed
- The `seo_metas` block of the layout included `@NovaeZSEO/seometas_head.html.twig` with `ignore missing`: that namespace no longer exists (the bundle is `masilia/ibexa-seo`, `@MasiliaIbexaSeo`), so the SEO metas were dropped without an error. The block now calls `masilia_seo_head(content)`.

## [0.15.0] - 2026-12-15

### Added
- `Masilia\Contracts\IbexaBlocks\CurrentPageMenuProvider` (optional, extends `MenuProvider`): a provider that works out the menu from the siteaccess of the request and is told the page that is shown (`menuFor($type, ?Location $current, ?string $currentUri = null)`: the page, and its address for the items that are an address and not a page). The layout asks it for the header with the page and its address and for the footer with neither; a provider that only implements `MenuProvider` is asked as before, with the root of the site.

## [0.14.0] - 2026-12-08

### Removed
- **Breaking:** `Masilia\Bundle\IbexaBlocks\Site\NovactiveMenuProvider`, and the wiring that gave the layout the menus of `novactive/ezmenumanagerbundle` when it was installed. The menus of the layout (`layout_menus`: header, footer, footer_bottom) are given by the package that overrides the alias of `Masilia\Contracts\IbexaBlocks\MenuProvider`: `masilia/ibexa-menus` does, and nothing else is needed. See [UPGRADE.md](UPGRADE.md).

### Changed
- `composer.json` suggests `masilia/ibexa-menus` (it suggested `novactive/ezmenumanagerbundle`).

### Added
- When the site configures a menu for the layout and no package gives menus, the layout now says so once (per request), as a notice in the log, naming `masilia/ibexa-menus`, instead of an empty header and footer without a word.

## [0.13.0] - 2026-12-06

### Changed
- The layout of a site comes from the registry of the sites when `masilia/ibexa-sites` is installed: for a front siteaccess, `LayoutProvider` asks `CurrentSite` (the contract of `masilia/ibexa-sites` 0.4) for the `layoutRemoteId` of its site, and falls back to the `layout_remote_id` setting when there is none (no `ibexa-sites`, an admin siteaccess, a siteaccess that no site holds, a site without layout). Until now `ibexa-sites` answered that setting for blocks by itself; from `ibexa-sites` 1.0 it does not any more, and this version is the one that reads it. Nothing changes for a project: the layout is the same.
- Requires PHP `^8.3` (it was `>=8.3`, which also allowed PHP 9).
- The shared workflows of `masilia/ibexa-dev-tools` 1.0 (`php.yml`, `release.yml`) are pinned to a tag, and the comparison with the previous version (`roave/backward-compatibility-check`) now stops a release that breaks without saying so. The development tools come from Packagist: no `repositories` entry is left.

## [0.12.0] - 2026-11-30

### Removed
- **Breaking:** the layout no longer includes the windows of a page (`components/subscribe-popup.twig`, `components/search-popup.twig`, `components/cookie-consent.twig`) nor its notifications: its `modals` block is **empty**, and the layout of each design fills it, from a `modals/` folder (see [UPGRADE.md](UPGRADE.md)). A design that does not move its windows loses them, without an error.
- **Breaking:** the notifications of the layout: `LayoutController::notifications()` (the ESI fragment of `layout/parts/notification.html.twig`), `theme_layout('notifications')`, `ThemeSettings::notifications()`, the `notifications` value of `ThemeManifest` and the `layout:` section of `theme.yaml`, which was only that (a `layout:` key now fails with a message that says where the windows went). `theme:create --standalone` no longer writes `layout: { notifications: false }`.

## [0.11.0] - 2026-11-30

### Removed
- **Breaking:** the `newsletter` section of `masilia_ibexa_blocks` (`enabled`, `from_address`, `subject`, `list_name`, `list_id`, `confirmation_template`, `status_template`) and the `rate_limit.subscribe` limit. They were kept, deprecated, for `masilia/ibexa-newsletter` to read; that package has its own configuration (`masilia_ibexa_newsletter`) and no longer reads these. A project that still has them gets an "Unrecognized option" error at the first `cache:clear`: move them, see [UPGRADE.md](UPGRADE.md).

## [0.10.0] - 2026-11-30

### Removed
- **Breaking:** the newsletter (the endpoint, the subscribe, confirm and unsubscribe pages, the `Subscriber` entity and its migrations, the `Subscribers` contract) is the package `masilia/ibexa-newsletter`, see [UPGRADE.md](UPGRADE.md). The settings `newsletter` and `rate_limit.subscribe` stay accepted (deprecated) so that the new package can read them: nothing in a project's configuration breaks at once.
- `SettingsProvider::newsletter()`, `newsletterEnabled()`, `newsletterText()` and `siteName()` with `NewsletterSettings`; `masilia:blocks:settings` does not report the newsletter any more.

### Changed
- The logic that does not depend on the bundle (43 classes: the content model, the renderers of fields, the search, the themes, the mails, the site creation) is in `src/lib`, namespace `Masilia\IbexaBlocks\…`, instead of `src/bundle`, namespace `Masilia\Bundle\IbexaBlocks\…`. The bundle keeps what is wiring: commands, controllers, the extension, the Twig extension, the views and the routes. These classes were `@internal`, so no alias is left; what projects use stays where it is: `Content\RenderableContent`, `Content\ContentFactory`, `Site\SettingsProvider`, the value objects and the contracts. If a project replaced one of the moved services by its id (`Masilia\Bundle\IbexaBlocks\Theme\ThemeChecker`, say), the id is now `Masilia\IbexaBlocks\Theme\ThemeChecker`.
- The classes of the library (`src/lib`) and of the bundle (`src/bundle`) are marked `@internal`, with the exception of the bundle class: what a project can rely on is the contracts, the configuration, the console commands, the routes and the Twig functions, as it always was. Nothing changes at run time.
- The release workflow compares the version with the previous one (`roave/backward-compatibility-check`) and reports what it finds; it never stops a release.

## [0.9.0] - 2026-11-29

### Added
- `Masilia\Contracts\IbexaBlocks\SharedConventions`: how a site is built, for the site of the request, as a package that builds pages (an assistant, an importer) has to follow it. `SettingsProvider` implements it and the service is aliased: such a package no longer needs a class of this bundle.

### Changed
- `masilia:blocks:theme:check` loads its user with the user service instead of building Ibexa's internal `UserReference`; the command takes the `UserService` as its last argument (autowired).
- `RenderableContent::creationDate()` and `modificationDate()` return a `DateTimeInterface`, never null (a content always has both).
- PHPStan refuses an import of a class of another Masilia package (the rule of the layers of `masilia/ibexa-dev-tools` 0.2): a package uses another through its contracts. `masilia/ibexa-dev-tools` is `^0.2`.
- The code is formatted by PHP CS Fixer and refactored by Rector with the presets of `masilia/ibexa-dev-tools` (`@Symfony`, PHP 8.3, typed constants, attributes of Symfony), and the CI checks both. No behaviour changes.
- PHPStan runs at level 8 with the strict rules (the shared configuration of `masilia/ibexa-dev-tools`, a development dependency). What stays ignored is in `phpstan.neon.dist`, each with its reason: the properties that the values of Ibexa field types expose (and that their base class does not declare), what Ibexa marks `@internal` and this package has to read, the optional packages that it works with and does not require, and the entities of Doctrine. The CI uses the shared workflow (with a `--prefer-lowest` run).
- `ibexa/fieldtype-matrix` and `ibexa/fieldtype-richtext` are development dependencies: the renderers of those fields are analysed and tested against them.

### Fixed
- An image whose field is missing is left out instead of failing.
- A theme manifest whose `favicons` have a `sizes` or `type` that is not valid is refused for each of them, as before, with the favicon that is at fault named.

## [0.8.0] - 2026-11-27

### Changed
- **Breaking:** the icons are the site's, not the theme's. `favicons` of a theme.yaml (added in 0.7.0) is refused, with a message saying where it goes: `masilia_ibexa_blocks.system.<siteaccess or group>.favicons` (a folder of `public/`, a list of links, or `''`), so that two sites that share a design have their own icons. `theme:check` checks the icons of the site, not of the themes, and `masilia:blocks:themes` and the theme scaffold no longer mention them.
- **Breaking:** every setting is per site. `conventions`, `model`, `themes`, `blocks`, `search`, `fields`, `forms`, `newsletter` and `rate_limit` move from the root of `masilia_ibexa_blocks` to `system.default` (all the sites), `system.<group>` or `system.<siteaccess>` (what differs); a setting at the root is refused. See UPGRADE.md.
- Each setting is read when it is used, for the site of the request: siteaccess, then group, then `default`, then the default of the code, setting by setting (a list or a table is one setting that a more specific scope replaces). The `site_email` of the registry of the sites (`masilia/ibexa-sites`), when the site has one, is the address of the forms and of the newsletter before the configured one.
- The newsletter routes answer `404` for a site that does not turn the newsletter on; the list providers and the contact form answer only for the block types of the site; the rate limit is that of the site and a missing `symfony/rate-limiter` is reported at the first request, not at compilation.

### Added
- The settings are forgotten when Ibexa changes the scope of its configuration in the middle of a request (the preview of a content in another siteaccess), and `masilia:blocks:settings` shows the value the site really has (the registry's address and name, `-v` for what the code decides) and takes every group of a siteaccess.
- The settings of a site are read once per request (`SettingsProvider` is reset between two requests): 5 to 900 µs saved on each of the dozens of reads of a page (measured: `search()` 925 → 17 µs, `conventions()` 517 → 5 µs).
- `masilia:blocks:settings [--siteaccess=<name> | --all] [--strict]`: the settings of a site and the scope each value comes from, the registry values that come first, a warning for a scope under `system` that is no siteaccess nor group (a typo), and the check of the icons of every site (`theme:check` only sees the default siteaccess).
- `newsletter.list_id` (per site, `default`): the subscribers belong to a list, so that the same address can subscribe to the newsletters of two sites, and the link of a mail works only on the site that sent it. Needs the migration `Version20261127000000` (`list_id` column, unique `(email, list_id)`); `Subscribers::latest()` rows have a `list` key.
- The name of the site in the registry of the sites names the site in the newsletter (subject and list) before the configured texts; `{site_name}` in them says where it goes.
- `Masilia\Bundle\IbexaBlocks\Site\SettingsProvider`: the settings of the current site (`forms()`, `contact()`, `newsletter()`, `conventions()`, `search()`, `get($name)`). `Conventions`, `SearchSettings`, `FormSettings`, `ContactSettings` and `NewsletterSettings` are no longer services: ask the provider.

## [0.7.0] - 2026-11-27

### Added
- The layout no longer names a font provider. The origins to connect to early are listed by the theme, explicitly, in the new `preconnect` key of `theme.yaml` (a URL, or `{origin, crossorigin}`; `[]` for none), found like the other keys: the first theme of the design that has one. They are linked in the new `preconnect` block, before `fonts`. An entry of `fonts:` can now be a path in `public/` (`build/fonts/fonts.css`) as well as an https URL, so fonts can be self-hosted. `theme_layout('preconnect')` gives the origins.
- `favicons` of a theme.yaml can be a list of links (`{rel, href, sizes, type}`) for an icon set the convention does not know (an SVG logo, say), as well as a folder; `favicons: ''` means no icons and still stops the themes below.
- The setting `masilia_ibexa_blocks.system.<siteaccess or group>.favicons` gives a site its own icons over those of its theme (two sites that share a design no longer share their icons).
- `theme:check` checks the icons once the assets are built: an error for a declared file that is missing or spelled with another case (a 404 on a server that tells the two apart), for a folder that is not in `public/`, a notice for a standard icon the folder lacks.

- The public search is bounded: `search.api.max_term_length` (200 characters) cuts the term, the category and each tag, `search.api.max_tags` (10) drops the tags beyond it; a request used to send them to the index as they came.
- `search.api.suggestions_cache_ttl` (seconds, 0 by default: unchanged) lets the browser and the HTTP cache keep `GET /api/posts/suggestions`.
- `masilia_ibexa_blocks.rate_limit.forms_submit` and `.subscribe` (`{limit, interval}`, needs `symfony/rate-limiter`, nothing limited by default) limit how often an address may post a form or subscribe: over the limit the answer is `429` with `Retry-After`. `/api/subscribe` sends a mail to any address, so an open endpoint was a way to mail-bomb someone.
- The base layout has a `charset` block (`<meta charset="UTF-8">`) first in the `<head>`, where the HTML specification wants it (it had none), and sets `dir="rtl"` for Arabic, Hebrew, Persian, Urdu, Pashto, Sindhi, Uyghur, Yiddish and Dhivehi (it was Arabic only).
- `novactive/ezseobundle` is suggested in composer.json: the `seo_metas` block of the layout includes its head template and the page models have its `novaseometas` field. Both are optional: without the bundle the block is empty and `model:install` skips the field.

### Changed
- `theme:check` no longer reports as dead the template of the Featured list (it is named by `masilia_ibexa_blocks.blocks.lists.featured.template`) nor the files of a folder that a template of the same theme includes by a built name (`'cards/' ~ type ~ '.twig'`); a theme that names its templates is still checked, so a dead card of such a theme shows up.
- The link of the unsubscribe mail now only asks "do you want to stop receiving ...?": the change is made by the button, which posts to the same address. A mail scanner or a link preview that opens the link no longer unsubscribes anyone. The page is the package's (`newsletter/unsubscribe.html.twig`, unstyled); a theme writes its own as `emails/unsubscribe_confirm.html.twig` (it gets `title`, `message`, `button`; its form posts to the current address). The confirmation of a subscription is unchanged.
- **Breaking:** the layout no longer links `preconnect` to fonts.googleapis.com and fonts.gstatic.com by itself: a theme that has Google Fonts must say `preconnect: [https://fonts.googleapis.com, {origin: https://fonts.gstatic.com, crossorigin: true}]` in its theme.yaml, or the links are gone.
- The layout links only the icon files that exist, under their exact name, where it linked all six whatever the folder held. `theme_layout('favicons')` now gives the list of links (`rel`, `href`, `sizes`, `type`) instead of the folder path, so a theme that overrides the `favicons` block and builds the paths itself must loop over that list.
- **Breaking:** the base layout has no block that wraps the SEO metas, the icons and the fonts any more: its content is now three blocks of the `<head>`, `favicons`, `fonts` and `seo_metas` (which holds the SEO metas only), so a theme overrides only the part it needs (its own icons, say). A theme that overrode `seo_metas` to change the icons or the fonts must override `favicons` or `fonts` instead (`{{ parent() }}` of `favicons` and `fonts` keeps the icons and fonts of theme.yaml).

### Fixed
- A related content or a form that cannot be loaded for another reason than "not found / not allowed" is logged (warning) instead of vanishing: the block that should have shown it no longer disappears with no trace. The catches of the blocks-folder view provider and of the site tree initializer name the exceptions they expect, so a real fault is not taken for a normal answer.
- The contact mailer reads the flash bag only from a session that has one.

## [0.6.4] - 2026-11-24

### Fixed
- The search page (`/search`, route `search_page`) is no longer matched on the admin siteaccesses. It is loaded before Ibexa's routes (it must win on the front), so on an admin siteaccess it hid the admin's own `/search` and answered 500 (`Variable "logo_text" does not exist` in the front header). The route now carries the condition `not siteaccess_in_group('%admin_group_name%')`; `siteaccess_in_group()` is a new function of the routing expression language, provided by the bundle (the groups of a siteaccess are objects, so `in` cannot test them).
- Docs: the skill says to run `cache:pool:clear --all` after a database restore or an SQL change (the persistence cache of Ibexa is in the application pool, `cache:clear` leaves it).

## [0.6.3] - 2026-11-20

### Added
- `masilia:blocks:theme:check` reports an error for each entry of the themes of a design that is not in `public/build/entrypoints.json` (the pages of a site that uses it answer 500 "Could not find the entry ..."); nothing is said while the assets were never built.

### Fixed
- Docs: how the Encore build of a project gets the entries of the themes (the skeleton of Ibexa does not), in the README, the skill, `theme:create` and the recipe, which now copies the helper `assets/masilia-themes.js`.

## [0.6.2] - 2026-11-20

### Fixed
- Docs: a multi-line text field reaches a template as a `Text` value printed with `<br />`; `fields.<name>.rawText` is the text as written.

## [0.6.1] - 2026-11-20

### Added
- Docs: a *Stay informed* section in the README: how to be told of new releases (GitHub Watch, the releases feed, `composer outdated`, Dependabot) and where to read what changes.

## [0.6.0] - 2026-11-20

### Added
- The blocks of a page live in a folder under that page, named after it (`<page name> Blocks`, suffix `conventions.blocks_folder_suffix`), found by the remote id `<page remote id>_blocks`. `site:init` and `site:create` make the one of the home page. The full view of such a folder answers 404 (`BlocksFolderViewProvider`); a `content_view` of the project wins. `Masilia\IbexaBlocks\Content\BlocksFolder` holds the rules for the packages that make or find the folder. Settings `conventions.blocks_folder_suffix` and `conventions.folder_type`.
- `site:init` and `site:create` skip the folder of the home's blocks, with the way out (`model:install --allow-container`, then run again), when `home_page` is not a container yet: the rest of the tree is made as before.
- `masilia:blocks:model:install --allow-container`: makes a type a container when its definition says so and it is not yet (never the other way round), for the projects that installed `home_page` before it became a container.

### Changed
- **Breaking (the socle):** `home_page` is a container (so that its blocks can go under it). Projects that already have the type keep it as it is until `model:install --allow-container`.

## [0.5.4] - 2026-11-20

### Added
- `masilia:blocks:site:create --admin-host=<host>` registers an admin siteaccess `admin_<site>` on that host (in the languages of the site) with the draft site.

### Changed
- `theme:create --standalone` writes stubs for `layout/header.twig` and `layout/footer.twig` and sets `layout: { notifications: false }` in the manifest: the layout of the package asks the theme for them, and a standalone theme has no theme below it (a 500 "Unable to find template" otherwise). The message of `theme:create --extends=<theme>` for a theme without `theme.yaml` says to name an existing theme or use `--standalone`.

### Fixed
- Docs: the view types (`block_item` is the view type of `cards/`, `full` is not in the default `view_types`), where block contents live (`home_page` is not a container), and `--extends` needing an existing theme with a `theme.yaml`.

## [0.5.3] - 2026-11-19

### Added
- Docs: a *With Symfony Flex* section in the README and in the skill: the Masilia recipes (`MasiliaLabs/recipes`) enable the bundle and write its route and config files on `composer require`.

## [0.5.2] - 2026-11-19

### Fixed
- Docs: `model:install` says that the `metas` field is skipped, with a note, when Nova SEO is not installed; the skill says that Flex only enables the bundle (routes and config are written by hand).

## [0.5.1] - 2026-11-19

### Added
- An agent skill, `skills/masilia-ibexa-blocks`, for AI coding agents that work with the package; the README says how to install it.

### Changed
- A block says where it can be placed with `allowed_on: [page, home_page]` in its definition. `model:install` and `model:sync-blocks` add it only to the blocks field of those types (when that field restricts the types), instead of adding every block of the group to `page` and `home_page` as 0.5.0 did. A block with no `allowed_on` is left where it is.

## [0.5.0] - 2026-11-19

### Added
- The content model of a site comes with the package: `masilia:blocks:model:install` creates the groups and the content types `layout_config`, `site`, `home_page` and `page` (the socle), and the types the project defines as `*.yaml` files in `config/content_model/` (and in the directories of `masilia_ibexa_blocks.model.directories`, which a package can add by prepending the setting). It only creates and completes: a type or a field that exists is never changed or removed. Options: `--dry-run`, `--no-socle`, `--only`.
- Every content type of the group of the blocks is allowed in the blocks field of `page` and `home_page` when those fields restrict the types (`model:install`, and `masilia:blocks:model:sync-blocks` alone for an existing project).
- `masilia:blocks:site:init` starts the content tree of a site (container, layout, home page, media folder) with stable remote ids; `masilia:blocks:site:create` does it and then registers the site, as a draft, in `masilia/ibexa-sites` (refused before any content is written when the registry refuses it), or prints the siteaccess configuration to paste. It never activates a site.
- `masilia:blocks:theme:create --standalone`: a theme that builds on none. `theme:create` prints the `design_list` line to add (the list of designs stays yours), and `theme:check` reports a theme that is in no design.
- Settings `conventions.home_type` (default `home_page`) and `conventions.site_type` (default `site`).

## [0.4.1] - 2026-11-19

### Fixed
- A list block that fills itself (grid, slider, preview) sorts by the field of its content type only when that field exists and can be searched; otherwise by the date of publication. A type without a `title` (a partner, for instance) no longer fails the page.

## [0.4.0] - 2026-11-17

### Added
- `items_field_by_type`: the field that holds the child items of the block types that do not call it `items` (for example `info_cards: cards`).

### Changed
- Declares the dependencies the code uses directly (`twig/twig`, Symfony console and HTTP foundation, `psr/container`); examples and test fixtures are neutral.

## [0.3.0] - 2026-11-14

### Added
- Contracts for the packages that build on the blocks (`Themes`, `ShownViews`, `Subscribers`, `ListPreview`).

## [0.2.0] - 2026-11-13

### Added
- List blocks (auto items, featured, all posts) as providers driven by configuration.
- Contact forms from a matrix of questions (form builder, mailer, block provider).
- Newsletter subscription with double opt-in (entity and idempotent migration).
- `ShownBlocks`: the block types a design has a template for.

## [0.1.0] - 2026-11-13

First release.

### Added
- Themes and blocks: one controller, `theme.yaml`, providers instead of conditionals.
- The site around the page: layout, menus, languages, full views.
- Search and forms by mail, driven by configuration.
- Themes as a mechanism: base layout, theme tooling, asset discovery.

[Unreleased]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.17.0...HEAD
[0.17.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.16.1...0.17.0
[0.16.1]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.16.0...0.16.1
[0.16.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.15.0...0.16.0
[0.15.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.14.0...0.15.0
[0.14.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.13.0...0.14.0
[0.13.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.12.0...0.13.0
[0.12.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.11.0...0.12.0
[0.11.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.10.0...0.11.0
[0.10.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.9.0...0.10.0
[0.9.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.8.0...0.9.0
[0.8.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.7.0...0.8.0
[0.7.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.6.4...0.7.0
[0.6.4]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.6.3...0.6.4
[0.6.3]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.6.2...0.6.3
[0.6.2]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.6.1...0.6.2
[0.6.1]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.6.0...0.6.1
[0.6.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.5.4...0.6.0
[0.5.4]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.5.3...0.5.4
[0.5.3]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.5.2...0.5.3
[0.5.2]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.5.1...0.5.2
[0.5.1]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.5.0...0.5.1
[0.5.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.4.1...0.5.0
[0.4.1]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.4.0...0.4.1
[0.4.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/MasiliaLabs/ibexa-blocks/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/MasiliaLabs/ibexa-blocks/releases/tag/0.1.0
