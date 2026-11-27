# TBE Links

A self-hosted link-in-bio page for WordPress. You manage the links from the dashboard and the plugin publishes a static page in a folder of your own site, such as `example.com/links/`.

It is the page we use at [Torresburriel Estudio](https://torresburriel.com/) instead of a third-party link-in-bio service. We have released it under the GPL so anyone can use it, study it and improve it.

![The public page on a laptop, a tablet and a phone](docs/devices.webp)

## Why

- **Your domain, your data.** The links live on your site, not on someone else's platform.
- **Fast.** Visitors get plain HTML and CSS. WordPress is not loaded on each visit.
- **Accessible.** Built on WCAG 2.2 AA: keyboard navigation, visible focus, a skip link, real headings, external links announced to screen readers and a contrast check on your colours.
- **No tracking.** The page sets no cookies and loads nothing from third parties. If you want to measure visits, you can add UTM parameters to links that point to your own domains.
- **Safe to edit.** Every change keeps the previous version, which you can restore with one click. You can also download and import backups as JSON.

## Features

- Header with name, subtitle, description and logo from the media library.
- Links grouped in blocks, with an optional title per block. Each link has a title, an optional description, an address (`https://`, `mailto:` or `tel:`), a visible switch and a featured switch.
- Social network buttons and footer links.
- Three colours (header, accent and lines). Text colours are worked out automatically to reach at least WCAG AA, and the settings screen warns you when a colour does not contrast enough.
- Optional UTM parameters for your own domains.
- Search engine indexing on or off.
- History of the last 20 versions, plus JSON export and import.
- Concurrent editing protection: if someone else saves while you are editing, nothing is overwritten.
- Interface in English and Spanish, ready for more translations.

![The editor in the WordPress dashboard](docs/admin-en.png)

## Requirements

- WordPress 6.0 or later.
- PHP 7.4 or later.
- WordPress must be able to write in the root folder of the site, because that is where the page folder is created. On most hosting this is already the case.

## Installation

1. Download `tbe-links-1.0.0.zip` from [torresburriel.com/promo/plugin-enlaces/en/](https://torresburriel.com/promo/plugin-enlaces/en/). If you prefer to build it from this repository, run `git archive --format=zip --prefix=tbe-links/ -o tbe-links.zip main`: the folder inside the zip must be called `tbe-links`.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, choose the zip and activate it.
3. Open **Links** in the dashboard menu. Choose the folder name, logo and colours in **Settings**, add your links in **Content** and press **Save and publish**.
4. Put the address of the page (for example `https://example.com/links/`) in your social profiles.

## How it works

- Content and settings are stored as WordPress options.
- On every save the plugin renders `templates/page.php` into `index.html` and copies the stylesheet and fonts into the page folder. It also writes a `.tbe-links` marker file.
- The plugin only ever writes in a folder that does not exist, is empty, or carries that marker. It will refuse to touch any other folder.
- If you change the folder name, the old folder stays on the server so links already shared keep working. Delete it yourself when you no longer need it.
- Deleting the plugin removes its options from the database but leaves the published folder in place.

![Settings with the colour preview](docs/settings-en.png)

## Customising

Two filters are available:

```php
// Who can edit the page. Default: edit_pages (editors and administrators).
add_filter('tbe_links_capability', fn () => 'manage_options');

// Where the page folder is created. Default: ABSPATH.
add_filter('tbe_links_root', fn () => WP_CONTENT_DIR . '/..');
```

To change the markup of the public page, edit `templates/page.php`. Its styles are in `public/links.css`.

## Translating

The text domain is `tbe-links` and the template is `languages/tbe-links.pot`. The public page is rendered in the site language set in **Settings → General**. Pull requests with new translations are welcome.

## Design

The interface and the public page follow the design system of Torresburriel Estudio: Epilogue for headings, Inter for text, square corners, thin lines and states that never depend on colour alone. The fonts are bundled with the plugin, so no request goes to Google Fonts.

## Contributing

Issues and pull requests are welcome. Please keep accessibility at WCAG 2.2 AA or above and keep the public page free of tracking and third-party requests.

## Licence

TBE Links is free software, released under the [GNU General Public License v2.0 or later](LICENSE).

The bundled fonts, [Epilogue](https://github.com/Etcetera-Type-Co/Epilogue) and [Inter](https://github.com/rsms/inter), are distributed under the SIL Open Font License 1.1. Their licence files are in `public/fonts/`.

Made by [Torresburriel Estudio](https://torresburriel.com/), Zaragoza. More about the plugin at [torresburriel.com/promo/plugin-enlaces/en/](https://torresburriel.com/promo/plugin-enlaces/en/).
