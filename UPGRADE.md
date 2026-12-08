# Upgrade

## From 0.13 to 0.14

**The menus of the layout no longer come from `novactive/ezmenumanagerbundle`: they come from `masilia/ibexa-menus`.** `NovactiveMenuProvider` is removed; the alias of `Masilia\Contracts\IbexaBlocks\MenuProvider` is the one of `NullMenuProvider` (no menus) until a package overrides it, and `masilia/ibexa-menus` does.

1. If your project still has `novactive/ezmenumanagerbundle`, replace it by `masilia/ibexa-menus` (`composer require masilia/ibexa-menus`; its [UPGRADE.md](https://github.com/MasiliaLabs/ibexa-menus/blob/main/UPGRADE.md) says how: the tables and the field type of the menus are kept).
2. Nothing changes in `layout_menus` (`header`, `footer`, `footer_bottom` => the type of the menu) or in the templates: the layout gets the same KnpMenu items.
3. A project that has no package for menus and still configures `layout_menus` shows no menu, as before; the log now has a notice that says so (channel of the application, level `notice`).

## From 0.11 to 0.12

**The layout no longer includes the windows of a page or its notifications: the design does, in the `modals` block.** Until 0.11 `layout.twig` included, from the `components/` folder of the design, `subscribe-popup.twig`, `search-popup.twig`, `cookie-consent.twig` and the notifications (an ESI fragment). Now its `modals` block is empty. For each design:

1. Move the windows you have from `templates/themes/<design>/components/` to `templates/themes/<design>/modals/` (`git mv`); the other files of `components/` stay.
2. In the `layout.twig` of the design, fill the block:

   ```twig
   {% extends "@MasiliaIbexaBlocks/layout.twig" %}

   {% block modals %}
       {% include "@ibexadesign/modals/subscribe-popup.twig" ignore missing %}
       {% include "@ibexadesign/modals/search-popup.twig" ignore missing %}
       {% include "@ibexadesign/modals/cookie-consent.twig" ignore missing %}
       {# notifications: include your template (layout/parts/notification.html.twig) here, there is no ESI fragment any more #}
   {% endblock %}
   ```

   The subscribe window can come from `masilia/ibexa-newsletter` (its default is `modals/subscribe-popup.twig` in its `standard` theme, found through the design engine).
3. Delete `layout: { notifications: false }` from every `theme.yaml` (the section is gone; a `layout:` key fails with an `InvalidThemeManifest` that says so).
4. A design that did not move its windows shows none of them, and no error says so: look at a page of each site.

## From 0.10 to 0.11

**The deprecated newsletter configuration is gone.** The newsletter is configured in `masilia_ibexa_newsletter` (see `masilia/ibexa-newsletter`); `masilia_ibexa_blocks` no longer accepts the section `newsletter` nor `rate_limit.subscribe`, and the newsletter package no longer reads them. If a `cache:clear` says `Unrecognized option "newsletter"` (or `"subscribe"`) under `masilia_ibexa_blocks`, move the values:

```yaml
# before
masilia_ibexa_blocks:
    system:
        default:
            newsletter: { enabled: true, from_address: news@example.org, subject: 'Confirm your subscription', list_name: 'our newsletter' }
            rate_limit: { subscribe: { limit: 5, interval: '10 minutes' } }

# after
masilia_ibexa_newsletter:
    system:
        default:
            enabled: true
            from_address: news@example.org
            subject: 'Confirm your subscription'
            list_name: 'our newsletter'
            rate_limit: { subscribe: { limit: 5, interval: '10 minutes' } }
```

Update `masilia/ibexa-newsletter` with it (its fallbacks to the old section and its three deprecated route aliases are removed in the same release train).

## From 0.9 to 0.10

**The newsletter is the package [`masilia/ibexa-newsletter`](https://github.com/MasiliaLabs/ibexa-newsletter).** Nothing is lost: it keeps the same rows (the table `app_subscriber`, renamed `masilia_newsletter_subscriber` by the migrations of that package), the same URLs and the same behaviour.

1. `composer require masilia/ibexa-newsletter` and `php bin/console doctrine:migrations:migrate` (the migrations of the package adopt the table that exists; nothing is made twice).
2. Import its routes instead of `routing_newsletter.yaml` of this package:

   ```yaml
   # before
   masilia_ibexa_blocks_newsletter:
       resource: '@MasiliaIbexaBlocksBundle/Resources/config/routing_newsletter.yaml'
   # after
   masilia_ibexa_newsletter:
       resource: '@MasiliaIbexaNewsletterBundle/Resources/config/routing.yaml'
   ```

3. The settings `masilia_ibexa_blocks.system.<scope>.newsletter` and `rate_limit.subscribe` are still **accepted** here (deprecated) and are read by `masilia/ibexa-newsletter`, so nothing breaks at once; move them to `masilia_ibexa_newsletter.system.<scope>` when you can (same names, `rate_limit.subscribe` stays under `rate_limit`).
4. The names of the routes (`api_subscribe`, `subscription_confirm`, `subscription_unsubscribe`…) are deprecated aliases in the new package; the URLs are the same.
5. The contract `Masilia\Contracts\IbexaBlocks\Subscribers` is `Masilia\Contracts\IbexaNewsletter\Subscribers`. `masilia/ibexa-ai-craft` 5 reads it there.
6. `doctrine/orm` and `doctrine/doctrine-migrations-bundle` are not suggested by this package any more.

## From 0.7 to 0.8

Every setting is now **per site** and lives under `system`. A setting at the root of `masilia_ibexa_blocks` is refused when the container is compiled. Move each section under `system.default` (it is the global configuration: what all the sites share), and what differs for a site under its group (`<identifier>_group` with `masilia/ibexa-sites`) or siteaccess:

```yaml
# before
masilia_ibexa_blocks:
    forms: { from_address: contact@example.org }
    newsletter: { enabled: true, subject: 'Confirm' }
    search: { page: { items: 10 } }

# after
masilia_ibexa_blocks:
    system:
        default:
            forms: { from_address: contact@example.org }
            newsletter: { enabled: true, subject: 'Confirm' }
            search: { page: { items: 10 } }
        fossil_exit_group:
            newsletter: { subject: 'Confirm your subscription to Fossil Exit' }
```

The sections are `conventions`, `model`, `themes`, `blocks`, `search`, `fields`, `forms`, `newsletter` and `rate_limit`. A project that already uses `system` for `favicons`, `layout_remote_id` or `layout_menus` only adds `default`.

- **Icons belong to the site**: a `favicons` key in a `theme.yaml` is refused (`Theme "x": the icons are those of the site…`). Move it to the settings of each site that used the theme: `masilia_ibexa_blocks: { system: { <identifier>_group: { favicons: build/images/<site>/icons } } }` (same forms: a folder, a list of links or `''`). `theme:check` then checks the icons of the site. A theme layout that overrides the `favicons` block keeps working.

What to know:

- **Order**: registry of the sites (`site_email` is the sender of the forms and of the newsletter) → siteaccess → group → `default` → default of the code, setting by setting. A list or a table (`sorts`, `facets`, `variations`, `items_field_by_type`, `auto_item_sort_fields`) is replaced as a whole by the more specific scope, not merged. With `masilia/ibexa-sites`, a site whose registry has an email now sends its mails from it: before, every site sent from `forms.from_address`.
- **Site name**: like its address, the name of the site in the registry of the sites comes first: a site that has one gets "Confirm your subscription — <name>" and "the <name> newsletter" whatever `newsletter.subject` and `newsletter.list_name` say, unless the text says `{site_name}` (where the name goes: `subject: '[{site_name}] Please confirm'`). Without a name in the registry the configured texts apply.
- **Subscribers per list**: `app_subscriber` gets a `list_id` and the address is unique in a list, not in the table: run `doctrine:migrations:migrate` (the subscribers that exist go to the list `default`, whose id is that of every site that does not say `newsletter.list_id`). Sites that give the same `list_id` share their subscribers, the others have their own, and a link of a mail only works on the list of the site that sent it. `SubscriberStore::byEmail()` and `byToken()` take the list (default `default`); `Subscribers::count()` and `latest()` take an optional list (all of them by default) and the rows have a `list` key. The migration can be rolled back (the lists are merged: the oldest row of an address is kept).
- **Newsletter**: its services and routes exist once one scope has `newsletter.enabled: true`; the other sites get a `404` on the routes. The rate limit is read per site, and `symfony/rate-limiter` missing is reported at the first request that has a limit, no longer when the container is compiled.
- **Packages that add directories** (`themes.directories`, `model.directories`, by `prependExtensionConfig`) write `['system' => ['default' => ['model' => ['directories' => [...]]]]]`.
- **PHP**: `Conventions`, `SearchSettings`, `FormSettings`, `ContactSettings` and `NewsletterSettings` are not services any more, and the `masilia_blocks.conventions|search|forms|newsletter|fields.*|blocks.*` container parameters are gone: inject `Masilia\Bundle\IbexaBlocks\Site\SettingsProvider` and call `conventions()`, `search()`, `forms()`… when you need them (do not keep the result in a property of a service: it is the site of one request). A Twig global that gave `SearchSettings` gives the provider instead (`masilia_settings.search.popularSearches`).
- Commands (`theme:check`, `model:install`) read the settings of the default siteaccess; pass `--siteaccess` for another.

## From 0.6 to 0.7

Three changes of the base layout (`@MasiliaIbexaBlocks/layout.twig`) and of `theme.yaml` can break a theme. Run `bin/console masilia:blocks:theme:check <design>` after the upgrade.

### 1. `seo_metas` no longer wraps the icons and the fonts

The `<head>` of the layout is now made of sibling blocks: `favicons`, `preconnect`, `fonts`, `seo_metas` (the SEO metas only), `head_extra`, `stylesheets`.

A theme that overrode `seo_metas` to change the icons or the fonts overrides `favicons` or `fonts` instead.

```twig
{# before #}
{% block seo_metas %}
    <link rel="icon" href="{{ asset('build/images/site/logo.svg') }}">
    {% include "@NovaeZSEO/seometas_head.html.twig" %}
{% endblock %}

{# after #}
{% block favicons %}
    <link rel="icon" href="{{ asset('build/images/site/logo.svg') }}">
{% endblock %}
```

A theme that only wants other icons does not need Twig any more: say `favicons` in its `theme.yaml` (see 2).

### 2. `theme_layout('favicons')` is a list of links

It was the path of the folder of icons; it is now the list of the links to draw (`rel`, `href`, and `sizes` and `type` when there are some). A theme whose layout builds the paths itself (`favicons ~ '/favicon.ico'`) loops over the list:

```twig
{# before #}
<link rel="icon" href="{{ asset(favicons ~ '/favicon.ico') }}">

{# after #}
{% for icon in favicons %}
    <link rel="{{ icon.rel }}"{% if icon.type is defined %} type="{{ icon.type }}"{% endif %}{% if icon.sizes is defined %} sizes="{{ icon.sizes }}"{% endif %} href="{{ asset(icon.href) }}">
{% endfor %}
```

In `theme.yaml`, `favicons` is still a folder (only the files that are there are linked, under their exact name), and can also be a list of links, or `''` for no icon at all. A site can have its own with `masilia_ibexa_blocks.system.<siteaccess or group>.favicons`.

### 3. The preconnect links are the theme's to say

The layout used to link `preconnect` to `fonts.googleapis.com` and `fonts.gstatic.com` itself. It now links the origins of the new `preconnect` key of `theme.yaml`. A theme with Google Fonts has to say them, or the links are gone:

```yaml
preconnect:
  - https://fonts.googleapis.com
  - { origin: https://fonts.gstatic.com, crossorigin: true }
fonts:
  - https://fonts.googleapis.com/css2?family=Inter&display=swap
```

`preconnect: []` means none (self-hosted fonts, whose stylesheet is a path in `public/`, need no link). Like the other keys it comes from the first theme of the design that has it: a theme that changes `fonts:` says its `preconnect:` too.

### 4. Unsubscribing asks for a confirmation (newsletter)

The link at the end of the newsletter mails no longer unsubscribes by itself: it shows a page with a button, and the button posts to the same address. Nothing to change to keep it working: without a template of the theme, the page of the package is shown (plain, unstyled). To style it, write `emails/unsubscribe_confirm.html.twig` in the theme: it gets `title`, `message` and `button`, and its `<form method="post" action="">` must post to the current address. The confirmation of a subscription (`/subscription/confirm/{token}`) is unchanged.

### 5. The layout has a `<meta charset>`

It is the first thing in the `<head>`, in the new `charset` block. A theme that added its own `<meta charset>` (in `head_extra`, say) has it twice: remove it, or override `charset` to change it.
