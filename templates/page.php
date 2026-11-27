<?php
/**
 * Public page template. Rendered to static HTML by TBE_Links_Publisher::render().
 *
 * @var array      $content
 * @var array      $settings
 * @var array      $palette
 * @var array|null $logo
 * @var string     $credit_url
 */

if (!defined('ABSPATH')) {
    exit;
}

$profile  = $content['profile'];
$name     = $profile['name'];
$subtitle = $profile['subtitle'] ?? '';
$desc     = $profile['description'] ?? '';
$meta     = trim($subtitle . ($subtitle && $desc ? '. ' : '') . $desc);
$icon_next = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 12h15M13 6l6 6-6 6"/></svg>';
$icon_ext  = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/></svg>';
$favicon  = get_site_icon_url(64);
?>
<!doctype html>
<html lang="<?php echo esc_attr(str_replace('_', '-', get_locale())); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (empty($settings['indexable'])): ?>
<meta name="robots" content="noindex, nofollow, noarchive">
<?php endif; ?>
<title><?php echo esc_html($name); ?></title>
<?php if ($meta !== ''): ?>
<meta name="description" content="<?php echo esc_attr($meta); ?>">
<meta property="og:description" content="<?php echo esc_attr($meta); ?>">
<?php endif; ?>
<meta property="og:title" content="<?php echo esc_attr($name); ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?php echo esc_url(TBE_Links_Publisher::public_url($settings['folder'])); ?>">
<link rel="canonical" href="<?php echo esc_url(TBE_Links_Publisher::public_url($settings['folder'])); ?>">
<meta name="theme-color" content="<?php echo esc_attr($palette['header']); ?>">
<?php if ($favicon): ?>
<link rel="icon" href="<?php echo esc_url($favicon); ?>">
<?php endif; ?>
<link rel="preload" href="assets/fonts/epilogue-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/inter-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/links.css?v=<?php echo esc_attr(TBE_LINKS_VERSION); ?>">
<style>:root{<?php
foreach ($palette as $key => $value) {
    echo '--' . esc_attr($key) . ':' . esc_attr($value) . ';';
}
?>}</style>
</head>
<body>
<a class="skip" href="#links"><?php esc_html_e('Skip to the links', 'tbe-links'); ?></a>

<header class="cover">
  <span class="column" aria-hidden="true"></span>
  <div class="cover__inner">
    <h1 class="cover__title"><?php echo esc_html($name); ?></h1>
    <hr class="rule" aria-hidden="true">
    <?php if ($subtitle !== ''): ?>
      <p class="cover__subtitle"><?php echo esc_html($subtitle); ?></p>
    <?php endif; ?>
    <?php if ($desc !== ''): ?>
      <p class="cover__text"><?php echo esc_html($desc); ?></p>
    <?php endif; ?>
    <?php if ($logo): ?>
      <img class="cover__logo" src="<?php echo esc_url($logo['url']); ?>" alt="<?php echo esc_attr($settings['logo_alt'] !== '' ? $settings['logo_alt'] : $name); ?>" width="<?php echo (int) $logo['width']; ?>" height="<?php echo (int) $logo['height']; ?>">
    <?php endif; ?>
  </div>
</header>

<main class="page" id="links">
<?php foreach ($content['groups'] as $i => $group):
    $links = array_filter($group['links'], static function ($l) { return !empty($l['active']) && $l['url'] !== ''; });
    if (!$links) {
        continue;
    }
    $title = trim((string) $group['title']);
    $id = 'group-' . $i;
?>
  <section<?php echo $title !== '' ? ' aria-labelledby="' . esc_attr($id) . '"' : ' aria-label="' . esc_attr__('Featured', 'tbe-links') . '"'; ?>>
    <?php if ($title !== ''): ?>
      <h2 class="heading" id="<?php echo esc_attr($id); ?>"><?php echo esc_html($title); ?></h2>
    <?php endif; ?>
    <ul class="list">
    <?php foreach ($links as $link):
        $external = TBE_Links_Publisher::is_external($link['url'], $settings);
    ?>
      <li>
        <a class="btn<?php echo empty($link['featured']) ? ' btn--secondary' : ''; ?> link" href="<?php echo esc_url(TBE_Links_Publisher::with_utm($link['url'], $settings['utm'])); ?>">
          <span class="link__text">
            <span class="link__title"><?php echo esc_html($link['title']); ?><?php if ($external): ?><span class="visually-hidden"> <?php esc_html_e('(external site)', 'tbe-links'); ?></span><?php endif; ?></span>
            <?php if (!empty($link['description'])): ?>
              <span class="link__description"><?php echo esc_html($link['description']); ?></span>
            <?php endif; ?>
          </span>
          <?php echo $external ? $icon_ext : $icon_next; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?>
        </a>
      </li>
    <?php endforeach; ?>
    </ul>
  </section>
<?php endforeach; ?>

<?php if (!empty($content['social'])): ?>
  <nav class="social" aria-labelledby="social-title">
    <h2 class="heading" id="social-title"><?php esc_html_e('Social networks', 'tbe-links'); ?></h2>
    <ul>
    <?php foreach ($content['social'] as $item): ?>
      <li><a class="btn btn--secondary" href="<?php echo esc_url($item['url']); ?>" rel="me"><?php echo esc_html($item['title']); ?></a></li>
    <?php endforeach; ?>
    </ul>
  </nav>
<?php endif; ?>
</main>

<footer class="footer">
  <p>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html($name); ?></p>
  <?php if (!empty($content['footer'])): ?>
    <ul>
    <?php foreach ($content['footer'] as $item): ?>
      <li><a class="text-link" href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a></li>
    <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if (!empty($settings['credit'])): ?>
    <p class="credit"><?php
        /* translators: %s: link to the plugin page. */
        printf(esc_html__('Made with %s', 'tbe-links'), '<a class="text-link" href="' . esc_url($credit_url) . '">TBE Links</a>');
    ?></p>
  <?php endif; ?>
</footer>
</body>
</html>
