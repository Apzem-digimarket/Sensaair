<?php
/**
 * Builds the public pages from _cms/template.html + the content files in _cms/data (products, range, sections):
 * index.html (home page, products listed as cards by category) and products/<slug>/index.html (one page per product).
 * Template slots: <!--CMS:HEAD-->, <!--CMS:NAV_PRODUCTS-->, <!--CMS:MOBILE_PRODUCTS-->, <!--CMS:CATEGORIES-->, <!--CMS:PRODUCTS-->,
 * <!--CMS:QUOTE_OPTIONS-->, <!--CMS:FOOTER_CATEGORIES-->, <!--CMS:FOOTER_LINKS-->.
 */

/** Site-root address for a stored image path (assets/… → /assets/…), so it works on every page, not just the home page. */
function asset_url(string $path): string
{
    return ($path === '' || preg_match('~^(/|[a-z][a-z0-9+.-]*:)~i', $path)) ? $path : '/' . $path;
}

function image_tag(string $path, string $alt, string $extra = ''): string
{
    $size = '';
    $info = $path !== '' ? @getimagesize(ROOT_DIR . '/' . ltrim($path, '/')) : false;
    if ($info) {
        $size = ' width="' . (int) $info[0] . '" height="' . (int) $info[1] . '"';
    }
    return '<img src="' . e(asset_url($path)) . '" alt="' . e($alt) . '"' . $size . $extra . '>';
}

function visible_products(array $c): array
{
    return array_values(array_filter($c['products'], function ($p) { return $p['visible']; }));
}

function product_name(array $p): string
{
    return trim($p['title'] . ' ' . $p['titleAccent']);
}

/** Address of a product's own page, e.g. /products/sa-fm100/ */
function product_url(array $p): string
{
    return '/products/' . rawurlencode($p['slug']) . '/';
}

/**
 * Visible products grouped by category, in the order the categories are listed.
 * Products without a (known) category come last, in a group with no heading.
 * @return array<int, array{cat: ?array, products: array}>
 */
function product_groups(array $c): array
{
    $groups = [];
    foreach ($c['section']['categories'] as $cat) {
        $groups[$cat['id']] = ['cat' => $cat, 'products' => []];
    }
    $rest = [];
    foreach (visible_products($c) as $p) {
        if ($p['category'] !== '' && isset($groups[$p['category']])) {
            $groups[$p['category']]['products'][] = $p;
        } else {
            $rest[] = $p;
        }
    }
    $groups = array_values(array_filter($groups, function ($g) { return $g['products']; }));
    if ($rest) {
        $groups[] = ['cat' => null, 'products' => $rest];
    }
    return $groups;
}

function render_product(array $p, bool $flip, bool $pageTitle = false): string
{
    $o = [];
    $o[] = '    <!-- ' . e(strtoupper(trim($p['title'] . ' ' . $p['titleAccent']))) . ' -->';
    $o[] = '    <article class="product' . ($flip ? ' flip' : '') . '" id="' . e($p['slug']) . '">';
    $o[] = '      <div class="p-media">';
    if ($p['mediaLabel'] !== '') {
        $o[] = '        <p class="eyebrow" style="align-self:flex-start">' . e($p['mediaLabel']) . '</p>';
    }
    if ($p['customMedia'] !== '') {
        $o[] = '        ' . $p['customMedia'];   // admin-provided drawing (validated: no scripts/handlers)
    } elseif ($p['image'] !== '') {
        $o[] = '        <div class="shot" style="max-width:360px">';
        $o[] = '          ' . image_tag($p['image'], $p['alt'] !== '' ? $p['alt'] : trim($p['title'] . ' ' . $p['titleAccent']));
        $o[] = '        </div>';
    }
    if ($p['taglineBold'] !== '' || $p['taglineText'] !== '') {
        $line = $p['taglineBold'] !== '' ? '<b>' . e($p['taglineBold']) . '</b>' : '';
        $line .= ($p['taglineBold'] !== '' && $p['taglineText'] !== '' ? ' · ' : '') . e($p['taglineText']);
        $o[] = '';
        $o[] = '        <p class="tagline">' . $line . '</p>';
    }
    $o[] = '      </div>';
    $o[] = '      <div class="p-copy">';
    if ($p['kicker'] !== '') {
        $o[] = '        <span class="p-kicker">' . e($p['kicker']) . '</span>';
    }
    $tag = $pageTitle ? 'h1' : 'h3';
    $o[] = '        <' . $tag . ' class="p-title">' . e($p['title']) . ($p['titleAccent'] !== '' ? ' <span class="alt">' . e($p['titleAccent']) . '</span>' : '') . '</' . $tag . '>';
    if ($p['subtitle'] !== '') {
        $o[] = '        <p class="p-sub">' . e($p['subtitle']) . '</p>';
    }
    if ($p['description'] !== '') {
        $o[] = '        <p class="p-desc">' . e($p['description']) . '</p>';
    }
    if ($p['features']) {
        $o[] = '';
        $o[] = '        <ul class="ticks" aria-label="Key features">';
        foreach ($p['features'] as $f) {
            $o[] = '          <li><svg><use href="#i-check"/></svg>' . e($f) . '</li>';
        }
        $o[] = '        </ul>';
    }
    if ($p['highlights']) {
        $o[] = '';
        $o[] = '        <div class="hl">';
        foreach ($p['highlights'] as $h) {
            $o[] = '          <div><b>' . e($h['title']) . '</b><span>' . e($h['text']) . '</span></div>';
        }
        $o[] = '        </div>';
    }
    if ($p['specs']) {
        $o[] = '';
        $o[] = '        <details class="spec" open>';
        $o[] = '          <summary><span class="sum-l"><svg><use href="#i-doc"/></svg>' . e($p['specsTitle'] !== '' ? $p['specsTitle'] : 'Specifications') . '</span><svg class="chev"><use href="#i-chev"/></svg></summary>';
        $o[] = '          <div class="tbl">';
        $o[] = '            <table>';
        foreach ($p['specs'] as $s) {
            $o[] = '              <tr><th>' . e($s['label']) . '</th><td>' . e($s['value']) . '</td></tr>';
        }
        $o[] = '            </table>';
        $o[] = '          </div>';
        $o[] = '        </details>';
    }
    if ($p['applications']) {
        $o[] = '';
        $o[] = '        <p class="eyebrow" style="margin-top:30px">' . e($p['applicationsTitle'] !== '' ? $p['applicationsTitle'] : 'Typical Applications') . '</p>';
        $o[] = '        <div class="apps4">';
        foreach ($p['applications'] as $a) {
            $img = $a['image'] !== '' ? image_tag($a['image'], $a['alt'] !== '' ? $a['alt'] : $a['title'], ' loading="lazy"') : '';
            $o[] = '          <figure>' . $img . '<figcaption><b>' . e($a['title']) . '</b>' . e($a['text']) . '</figcaption></figure>';
        }
        $o[] = '        </div>';
    }
    $o[] = '';
    $o[] = '        <div class="p-actions">';
    $o[] = '          <a href="#contact" class="btn btn--primary" data-product="' . e($p['quoteName']) . '">Request a quote <svg><use href="#i-arrow"/></svg></a>';
    if ($p['secondaryLabel'] !== '' && $p['secondaryLink'] !== '') {
        $o[] = '          <a href="' . e($p['secondaryLink']) . '" class="btn btn--ghost">' . e($p['secondaryLabel']) . '</a>';
    }
    $o[] = '        </div>';
    $o[] = '      </div>';
    $o[] = '    </article>';
    return implode("\n", $o);
}


/** Product cards; each card opens the product's own page. */
function render_product_cards(array $products): string
{
    $o = [];
    $o[] = '    <div class="pcards" role="list">';
    foreach ($products as $p) {
        $pic = $p['cardImage'] !== '' ? $p['cardImage'] : $p['image'];
        $media = $pic !== ''
            ? '<div class="pcard-img">' . image_tag($pic, '', ' loading="lazy"') . '</div>'
            : '<div class="pcard-img pcard-icon"><svg><use href="#i-particles"/></svg></div>';
        $o[] = '      <a class="pcard" role="listitem" href="' . e(product_url($p)) . '">' . $media
            . ($p['kicker'] !== '' ? '<span class="p-kicker">' . e($p['kicker']) . '</span>' : '')
            . '<h3 class="pcard-title">' . e($p['title']) . ($p['titleAccent'] !== '' ? ' <span class="alt">' . e($p['titleAccent']) . '</span>' : '') . '</h3>'
            . ($p['subtitle'] !== '' ? '<p>' . e($p['subtitle']) . '</p>' : '')
            . '<span class="pcard-more" aria-hidden="true">View product <svg><use href="#i-arrow"/></svg></span>'
            . '<span class="sr-only"> – open the ' . e(product_name($p)) . ' page</span></a>';
    }
    $o[] = '    </div>';
    return implode("\n", $o);
}

/** "Our products" on the home page: each category with its product cards, then "We specialize in". */
function render_products_section(array $c): string
{
    $s = $c['section'];
    $o = [];
    $o[] = '<section class="band" id="products">';
    $o[] = '  <div class="wrap">';
    $o[] = '    <div class="section-head">';
    $o[] = '      <p class="eyebrow">' . e($s['eyebrow']) . '</p>';
    $o[] = '      <h2 class="h2">' . e($s['title']) . '</h2>';
    if ($s['lede'] !== '') {
        $o[] = '      <p class="lede">' . e($s['lede']) . '</p>';
    }
    $o[] = '    </div>';
    $num = 0;
    foreach (product_groups($c) as $g) {
        $o[] = '';
        if ($g['cat'] !== null) {
            $cat = $g['cat'];
            $n = count($g['products']);
            $num++;
            $o[] = '    <!-- CATEGORY: ' . e(strtoupper($cat['title'])) . ' -->';
            $o[] = '    <div class="pcat" id="' . e($cat['id']) . '">';
            $o[] = '      <div class="pcat-head">';
            $o[] = '        <span class="pcat-num" aria-hidden="true">' . sprintf('%02d', $num) . '</span>';
            $o[] = '        <div>';
            $o[] = '          <p class="eyebrow">Product category · ' . $n . ($n === 1 ? ' product' : ' products') . '</p>';
            $o[] = '          <h2 class="h2">' . e($cat['title']) . '</h2>';
            if ($cat['lede'] !== '') {
                $o[] = '          <p class="lede">' . e($cat['lede']) . '</p>';
            }
            $o[] = '        </div>';
            $o[] = '      </div>';
        } else {
            $o[] = '    <div class="pcat">';
        }
        $o[] = render_product_cards($g['products']);
        $o[] = '    </div>';
    }
    $r = $c['range'];
    $items = array_values(array_filter($r['items'], function ($it) { return $it['visible']; }));
    if ($items) {
        $o[] = '';
        $o[] = '    <!-- RANGE -->';
        $o[] = '    <div class="range">';
        $o[] = '      <div class="section-head">';
        $o[] = '        <p class="eyebrow">' . e($r['eyebrow']) . '</p>';
        $o[] = '        <h2 class="h2">' . e($r['title']) . '</h2>';
        if ($r['lede'] !== '') {
            $o[] = '        <p class="lede">' . e($r['lede']) . '</p>';
        }
        $o[] = '      </div>';
        $o[] = '      <div class="range-grid">';
        foreach ($items as $it) {
            $pic = $it['image'] !== '' ? '<img src="' . e(asset_url($it['image'])) . '" alt="">'
                : '<svg><use href="#' . e($it['icon'] !== '' ? $it['icon'] : 'i-fan') . '"/></svg>';
            $ask = $it['inQuoteForm']
                ? '<a class="range-ask" href="#contact" data-product="' . e($it['title']) . '">Ask about this <svg><use href="#i-arrow"/></svg></a>'
                : '';
            $o[] = '        <div class="range-card"><div class="pic">' . $pic . '</div><h4>' . e($it['title']) . '</h4><p>' . e($it['text']) . '</p>' . $ask . '</div>';
        }
        $o[] = '      </div>';
        $o[] = '    </div>';
    }
    // Old links such as www.sensaair.com/#btfh-700 open the product's own page.
    $map = [];
    foreach (visible_products($c) as $p) {
        $map[$p['slug']] = product_url($p);
    }
    if ($map) {
        $o[] = '    <script>(function(){var m=' . json_encode($map, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
            . ',h=decodeURIComponent(location.hash.slice(1));if(Object.prototype.hasOwnProperty.call(m,h))location.replace(m[h]);})();</script>';
    }
    $o[] = '  </div>';
    $o[] = '</section>';
    return implode("\n", $o);
}

/** Category tiles under the hero: one per category, each jumping to its products. */
function render_category_strip(array $c): string
{
    $tiles = [];
    foreach (product_groups($c) as $g) {
        if ($g['cat'] === null) {
            continue;
        }
        $cat = $g['cat'];
        $names = implode(' · ', array_unique(array_map(function ($p) {
            return e($p['kicker'] !== '' ? $p['kicker'] : product_name($p));
        }, $g['products'])));
        $tiles[] = '      <a class="cat-tile" href="#' . e($cat['id']) . '">'
            . '<span class="ic"><svg><use href="#' . e($cat['icon'] !== '' ? $cat['icon'] : 'i-fan') . '"/></svg></span>'
            . '<span class="cat-txt"><b>' . e($cat['title']) . '</b><small>' . $names . '</small></span>'
            . '<svg class="cat-go" aria-hidden="true"><use href="#i-arrow"/></svg></a>';
    }
    if (!$tiles) {
        return '';
    }
    return "<nav class=\"cats\" aria-label=\"Product categories\">\n  <div class=\"wrap\">\n" . implode("\n", $tiles) . "\n  </div>\n</nav>";
}

/**
 * "Products" drop-down in the main menu: one column per category, each product linking to its page.
 * On phones the same list folds open under "Products" in the menu. $current = slug of the page being built.
 */
function render_nav_products(array $c, bool $mobile, string $current = ''): string
{
    $groups = product_groups($c);
    $link = function (array $p, string $class) use ($current) {
        $here = $p['slug'] === $current ? ' aria-current="page"' : '';
        return '<a' . ($class !== '' ? ' class="' . $class . '"' : '') . ' href="' . e(product_url($p)) . '"' . $here . '>' . e(product_name($p))
            . ($p['kicker'] !== '' ? '<small>' . e($p['kicker']) . '</small>' : '') . '</a>';
    };
    if ($mobile) {
        $o = '<details class="m-dd"' . ($current !== '' ? ' open' : '') . '>'
            . "\n        " . '<summary>Products<svg aria-hidden="true"><use href="#i-chev"/></svg></summary>';
        foreach ($groups as $g) {
            $o .= "\n        " . '<span class="m-dd-cat">' . e($g['cat'] !== null ? $g['cat']['title'] : 'More products') . '</span>';
            foreach ($g['products'] as $p) {
                $o .= "\n        " . $link($p, 'sub');
            }
        }
        return $o . "\n      </details>";
    }
    $cols = '';
    foreach ($groups as $g) {
        $links = '';
        foreach ($g['products'] as $p) {
            $links .= $link($p, '');
        }
        $head = $g['cat'] !== null
            ? '<a class="dd-cat" href="#' . e($g['cat']['id']) . '">' . e($g['cat']['title']) . '</a>'
            : '<a class="dd-cat" href="#products">More products</a>';
        $cols .= "\n          " . '<div class="dd-col">' . $head . $links . '</div>';
    }
    return '<div class="nav-dd">'
        . "\n        " . '<button type="button" class="nav-dd-btn' . ($current !== '' ? ' is-here' : '') . '" aria-expanded="false" aria-controls="productsMenu">Products<svg aria-hidden="true"><use href="#i-chev"/></svg></button>'
        . "\n        " . '<div class="nav-dd-panel" id="productsMenu">' . $cols . "\n        </div>"
        . "\n      </div>";
}

/** Options for the quote form's "Product of interest" list, grouped; $selected = quote name chosen by default. */
function render_quote_options(array $c, string $selected = ''): string
{
    $opt = function (string $n) use ($selected) {
        return "\n                <option" . ($selected !== '' && $n === $selected ? ' selected' : '') . '>' . e($n) . '</option>';
    };
    $products = [];
    foreach (product_groups($c) as $g) {
        foreach ($g['products'] as $p) {
            $products[$p['quoteName']] = true;
        }
    }
    $more = [];
    foreach ($c['range']['items'] as $it) {
        if ($it['visible'] && $it['inQuoteForm'] && !isset($products[$it['title']])) {
            $more[$it['title']] = true;
        }
    }
    $o = '';
    if ($products) {
        $o .= "\n                " . '<optgroup label="Products">' . implode('', array_map($opt, array_keys($products))) . "\n                </optgroup>";
    }
    if ($more) {
        $o .= "\n                " . '<optgroup label="' . e($c['range']['eyebrow'] !== '' ? $c['range']['eyebrow'] : 'Other solutions') . '">' . implode('', array_map($opt, array_keys($more))) . "\n                </optgroup>";
    }
    $o .= $opt('Not sure yet – please advise');
    return $o . "\n              ";
}

/** Footer list of the "Also available" items; each links to its product's page, or to the quote form with it chosen. */
function render_footer_links(array $c): string
{
    $urlById = [];
    foreach (visible_products($c) as $p) {
        $urlById[$p['id']] = product_url($p);
    }
    $li = '';
    foreach ($c['range']['items'] as $it) {
        if (!$it['visible']) {
            continue;
        }
        if (isset($urlById[$it['link']])) {
            $li .= '<li><a href="' . e($urlById[$it['link']]) . '">' . e($it['title']) . '</a></li>';
        } else {
            $li .= '<li><a href="#contact"' . ($it['inQuoteForm'] ? ' data-product="' . e($it['title']) . '"' : '') . '>' . e($it['title']) . '</a></li>';
        }
    }
    return '<ul>' . $li . '</ul>';
}

/** Category links in the footer's "Explore" list. */
function render_footer_categories(array $c): string
{
    $li = '';
    foreach (product_groups($c) as $g) {
        if ($g['cat'] !== null) {
            $li .= '<li><a href="#' . e($g['cat']['id']) . '">' . e($g['cat']['title']) . '</a></li>';
        }
    }
    return $li;
}

/**
 * Points in-page links at the right page. A link to a product's old anchor (#btfh-700) goes to its page.
 * On a product page, links to home-page sections (#how, #products…) go to the home page, the logo goes home,
 * and links to sections on the same page (#contact, #top, #soldering-risks…) stay on the page.
 */
function fix_links(string $html, array $c, bool $home): string
{
    $urls = [];
    foreach (visible_products($c) as $p) {
        $urls[$p['slug']] = product_url($p);
    }
    preg_match_all('/\sid="([^"]+)"/', $html, $idm);
    $ids = array_fill_keys($idm[1], true);
    return (string) preg_replace_callback('/<a\b[^>]*>/', function ($m) use ($urls, $home, $ids) {
        $tag = $m[0];
        if (!$home && preg_match('/\sclass="brand"/', $tag)) {
            return preg_replace('/\shref="#[^"]*"/', ' href="/"', $tag);
        }
        return preg_replace_callback('/\shref="#([^"]*)"/', function ($h) use ($urls, $home, $ids) {
            $id = html_entity_decode($h[1], ENT_QUOTES, 'UTF-8');
            if (isset($urls[$id])) {
                return ' href="' . e($urls[$id]) . '"';
            }
            if ($home || $id === '' || isset($ids[$id])) {
                return $h[0];
            }
            return ' href="/#' . $h[1] . '"';
        }, $tag);
    }, $html);
}

/** Absolute address on the live site, e.g. https://www.sensaair.com/products/sa-fm100/ */
function site_url(string $path): string
{
    return SITE_URL . '/' . ltrim(asset_url($path), '/');
}

function json_ld(array $data): string
{
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

/**
 * Address, link-preview (WhatsApp, LinkedIn, Facebook, X) and Google details for the <head>.
 * Home page: the business (name, logo, phone, email, Chennai) and the product list. Product page: its breadcrumb.
 */
function render_head(array $c, ?array $p, string $title, string $desc): string
{
    $url = $p === null ? SITE_URL . '/' : site_url(product_url($p));
    $img = $p === null ? '/assets/site/share.jpg' : ($p['image'] !== '' ? $p['image'] : ($p['cardImage'] !== '' ? $p['cardImage'] : '/assets/site/share.jpg'));
    $o = [];
    $o[] = '<link rel="canonical" href="' . e($url) . '">';
    $o[] = '<meta property="og:site_name" content="Sensaair">';
    $o[] = '<meta property="og:type" content="website">';
    $o[] = '<meta property="og:url" content="' . e($url) . '">';
    $o[] = '<meta property="og:title" content="' . e($title) . '">';
    $o[] = '<meta property="og:description" content="' . e($desc) . '">';
    $o[] = '<meta property="og:image" content="' . e(site_url($img)) . '">';
    $info = @getimagesize(ROOT_DIR . '/' . ltrim(asset_url($img), '/'));
    if ($info) {
        $o[] = '<meta property="og:image:width" content="' . (int) $info[0] . '"><meta property="og:image:height" content="' . (int) $info[1] . '">';
    }
    $o[] = '<meta property="og:locale" content="en_IN">';
    $o[] = '<meta name="twitter:card" content="summary_large_image">';
    $org = [
        '@type' => 'Organization', '@id' => SITE_URL . '/#org', 'name' => 'Sensaair', 'url' => SITE_URL . '/',
        'logo' => SITE_URL . '/assets/brand/sensaair-logo.webp', 'slogan' => 'Clean Air · Healthy Life',
        'email' => 'sales@sensaair.com', 'telephone' => '+91-81240-63355',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Chennai', 'addressRegion' => 'Tamil Nadu', 'addressCountry' => 'IN'],
    ];
    if ($p === null) {
        $o[] = '<link rel="preload" as="image" href="/assets/site/hero-monitor.webp" fetchpriority="high">';
        $items = [];
        foreach (product_groups($c) as $g) {
            foreach ($g['products'] as $q) {
                $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => product_name($q), 'url' => site_url(product_url($q))];
            }
        }
        $graph = [$org, ['@type' => 'WebSite', '@id' => SITE_URL . '/#website', 'url' => SITE_URL . '/', 'name' => 'Sensaair', 'publisher' => ['@id' => SITE_URL . '/#org']]];
        if ($items) {
            $graph[] = ['@type' => 'ItemList', 'name' => 'Sensaair products', 'itemListElement' => $items];
        }
        $o[] = json_ld(['@context' => 'https://schema.org', '@graph' => $graph]);
    } else {
        $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE_URL . '/']];
        foreach ($c['section']['categories'] as $cat) {
            if ($cat['id'] === $p['category']) {
                $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $cat['title'], 'item' => SITE_URL . '/#' . $cat['id']];
            }
        }
        $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => product_name($p), 'item' => $url];
        $o[] = json_ld(['@context' => 'https://schema.org', '@graph' => [$org, ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs]]]);
    }
    return implode("\n", $o);
}

/** sitemap.xml (home page + every product page) for Google. */
function render_sitemap(array $c): string
{
    $urls = [SITE_URL . '/'];
    foreach (product_groups($c) as $g) {
        foreach ($g['products'] as $p) {
            $urls[] = site_url(product_url($p));
        }
    }
    $o = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        $o .= '  <url><loc>' . e($u) . '</loc></url>' . "\n";
    }
    return $o . "</urlset>\n";
}

/**
 * Template blocks meant for one product's page, marked <!-- PRODUCT-EXTRA:<slug> --> … <!-- /PRODUCT-EXTRA -->.
 * They are left out of the home page and shown on that product's page under its details.
 */
const PRODUCT_EXTRA_RE = '~[ \t]*<!-- PRODUCT-EXTRA:([a-z0-9-]+)[^>]*-->(.*?)<!-- /PRODUCT-EXTRA -->[ \t]*\n?~s';

/** @return array<string, string> slug => block HTML */
function product_extras(string $tpl): array
{
    preg_match_all(PRODUCT_EXTRA_RE, $tpl, $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as $x) {
        $out[$x[1]] = ($out[$x[1]] ?? '') . $x[2];
    }
    return $out;
}

function check_slots(string $tpl, array $slots): void
{
    foreach (array_keys($slots) as $slot) {
        if (substr_count($tpl, $slot) !== 1) {
            throw new RuntimeException('Template slot missing or duplicated: ' . $slot);
        }
    }
}

/** The home page (index.html). */
function render_page(array $c): string
{
    $tpl = (string) preg_replace(PRODUCT_EXTRA_RE, '', (string) file_get_contents(TEMPLATE_FILE));
    preg_match('~<title>(.*?)</title>~s', $tpl, $t);
    preg_match('~<meta name="description" content="([^"]*)">~', $tpl, $d);
    $slots = [
        '<!--CMS:HEAD-->' => render_head($c, null, html_entity_decode($t[1] ?? 'Sensaair', ENT_QUOTES, 'UTF-8'), html_entity_decode($d[1] ?? '', ENT_QUOTES, 'UTF-8')),
        '<!--CMS:NAV_PRODUCTS-->' => render_nav_products($c, false),
        '<!--CMS:MOBILE_PRODUCTS-->' => render_nav_products($c, true),
        '<!--CMS:CATEGORIES-->' => render_category_strip($c),
        '<!--CMS:PRODUCTS-->' => render_products_section($c),
        '<!--CMS:QUOTE_OPTIONS-->' => render_quote_options($c, 'Not sure yet – please advise'),
        '<!--CMS:FOOTER_CATEGORIES-->' => render_footer_categories($c),
        '<!--CMS:FOOTER_LINKS-->' => render_footer_links($c),
    ];
    check_slots($tpl, $slots);
    return fix_links(strtr($tpl, $slots), $c, true);
}

/** Marks product pages written by the build, so pages of removed products can be cleaned up safely. */
const PRODUCT_PAGE_MARK = '<meta name="generator" content="Sensaair site builder">';

/**
 * A product's own page: the site header and menu, the product's full details, related products,
 * the quote form (with this product chosen) and the footer. Built from the same template as the home page.
 */
function render_product_page(array $c, array $p): string
{
    $tpl = (string) file_get_contents(TEMPLATE_FILE);
    $mainAt = strpos($tpl, "<main>");
    $contactAt = strpos($tpl, "<!-- CONTACT -->");
    $mainEnd = strpos($tpl, "</main>");
    if ($mainAt === false || $contactAt === false || $mainEnd === false || !($mainAt < $contactAt && $contactAt < $mainEnd)) {
        throw new RuntimeException('The template needs <main>, <!-- CONTACT --> and </main> (in that order) to build product pages.');
    }
    $top = substr($tpl, 0, $mainAt + strlen('<main>'));
    $contact = substr($tpl, $contactAt, $mainEnd - $contactAt);
    $bottom = substr($tpl, $mainEnd);

    // Page title, description and address.
    $name = product_name($p);
    $groups = product_groups($c);
    $cat = null;
    foreach ($groups as $g) {
        if ($g['cat'] !== null && $g['cat']['id'] === $p['category']) {
            $cat = $g['cat'];
        }
    }
    // Browser-tab title from the quote name ("Sensaair SA-FM100 - Formaldehyde Monitor"), which is written in normal case.
    $title = str_replace(' - ', ' – ', $p['quoteName'] !== '' ? $p['quoteName'] : $name);
    if (stripos($title, 'sensaair') === false) {
        $title .= ' | Sensaair';
    }
    $desc = trim((string) preg_replace('/\s+/', ' ', $p['subtitle'] !== '' ? $p['subtitle'] : $p['description']));
    if (mb_strlen($desc) > 200) {
        $desc = rtrim(mb_substr($desc, 0, 197)) . '…';
    }
    $top = (string) preg_replace('~<title>.*?</title>~s', '<title>' . e($title) . '</title>' . "\n" . PRODUCT_PAGE_MARK, $top, 1);
    $top = (string) preg_replace('~<meta name="description" content="[^"]*">~', '<meta name="description" content="' . e($desc) . '">', $top, 1);

    // Related products: the rest of its category first, then others, up to three.
    $related = [];
    $others = [];
    foreach ($groups as $g) {
        foreach ($g['products'] as $q) {
            if ($q['slug'] === $p['slug']) {
                continue;
            }
            if ($p['category'] !== '' && $q['category'] === $p['category']) {
                $related[] = $q;
            } else {
                $others[] = $q;
            }
        }
    }
    $sameCount = count($related);
    $related = array_slice(array_merge($related, $others), 0, max(3, $sameCount));

    $m = [];
    $m[] = '';
    $m[] = '<!-- PRODUCT -->';
    $m[] = '<section class="band pp" aria-label="' . e($name) . '">';
    $m[] = '  <div class="wrap">';
    $crumbs = '<a href="/">Home</a><span aria-hidden="true">/</span><a href="/#products">Products</a>';
    if ($cat !== null) {
        $crumbs .= '<span aria-hidden="true">/</span><a href="/#' . e($cat['id']) . '">' . e($cat['title']) . '</a>';
    }
    $crumbs .= '<span aria-hidden="true">/</span><span aria-current="page">' . e($name) . '</span>';
    $m[] = '    <nav class="crumbs" aria-label="Breadcrumb">' . $crumbs . '</nav>';
    $m[] = '';
    $m[] = render_product($p, false, true);
    $m[] = '  </div>';
    $m[] = '</section>';
    $extras = product_extras($tpl);
    if (isset($extras[$p['slug']])) {
        $m[] = '';
        $m[] = '<section class="band band--white pp-extra">';
        $m[] = '  <div class="wrap">' . rtrim($extras[$p['slug']]);
        $m[] = '  </div>';
        $m[] = '</section>';
    }
    if ($related) {
        $m[] = '';
        $m[] = '<!-- RELATED PRODUCTS -->';
        $m[] = '<section class="band band--tint pp-more">';
        $m[] = '  <div class="wrap">';
        $m[] = '    <div class="section-head">';
        $m[] = '      <p class="eyebrow">' . ($sameCount > 0 && $cat !== null ? e($cat['title']) : 'More from Sensaair') . '</p>';
        $m[] = '      <h2 class="h2">' . ($sameCount > 0 ? 'More in this range' : 'Other Sensaair products') . '</h2>';
        $m[] = '    </div>';
        $m[] = render_product_cards($related);
        $m[] = '    <p class="pp-all"><a href="/#products" class="btn btn--ghost">See all products <svg><use href="#i-arrow"/></svg></a></p>';
        $m[] = '  </div>';
        $m[] = '</section>';
    }
    $m[] = '';

    $html = $top . implode("\n", $m) . $contact . $bottom;
    $slots = [
        '<!--CMS:HEAD-->' => render_head($c, $p, $title, $desc),
        '<!--CMS:NAV_PRODUCTS-->' => render_nav_products($c, false, $p['slug']),
        '<!--CMS:MOBILE_PRODUCTS-->' => render_nav_products($c, true, $p['slug']),
        '<!--CMS:QUOTE_OPTIONS-->' => render_quote_options($c, $p['quoteName']),
        '<!--CMS:FOOTER_CATEGORIES-->' => render_footer_categories($c),
        '<!--CMS:FOOTER_LINKS-->' => render_footer_links($c),
    ];
    check_slots($html, $slots);
    return fix_links(strtr($html, $slots), $c, false);
}

/**
 * Writes index.html, products/<slug>/index.html for every visible product, sitemap.xml and robots.txt, and removes the pages of
 * products that were deleted or hidden. Returns the total size in bytes.
 */
function build_site(bool $strict = false): int
{
    $c = load_content($strict);
    $pages = [
        OUTPUT_FILE => render_page($c),
        ROOT_DIR . '/sitemap.xml' => render_sitemap($c),
        ROOT_DIR . '/robots.txt' => "User-agent: *\nDisallow: /admin/\n\nSitemap: " . SITE_URL . "/sitemap.xml\n",
    ];
    $keep = [];
    foreach (visible_products($c) as $p) {
        $pages[PRODUCT_PAGES_DIR . '/' . $p['slug'] . '/index.html'] = render_product_page($c, $p);
        $keep[$p['slug']] = true;
    }
    $bytes = 0;
    foreach ($pages as $path => $html) {
        write_file_atomic($path, $html);
        $bytes += strlen($html);
    }
    foreach (glob(PRODUCT_PAGES_DIR . '/*/index.html') ?: [] as $old) {
        $slug = basename(dirname($old));
        if (!isset($keep[$slug]) && strpos((string) file_get_contents($old, false, null, 0, 4096), PRODUCT_PAGE_MARK) !== false) {
            unlink($old);
            @rmdir(dirname($old));
        }
    }
    return $bytes;
}
