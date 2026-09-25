<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/*
Plugin Name: Items Manager
Description: Products & services listing with groups, image carousels, lightbox and flexible layouts. (SQLite3 required)
Version: 1.7
Author: risingisland
Author URI: https://ko-fi.com/ericmontgomery
*/

i18n_merge('gs_items') || i18n_merge('gs_items', 'en_US');

// ─── Constants ───────────────────────────────────────────────────────────────
define('GSI_DB_PATH',	GSDATAOTHERPATH . 'gs_items.db');
define('GSI_SLUG',	   basename(__FILE__, '.php'));
define('GSI_PLUGIN_DIR', GSPLUGINPATH	. GSI_SLUG . '/');
define('GSI_PLUGIN_URL', $SITEURL . 'plugins/' . GSI_SLUG . '/');
// Images live in standard GS uploads folder
define('GSI_UPLOAD_DIR', GSDATAUPLOADPATH);
define('GSI_UPLOAD_URL', $SITEURL . 'data/uploads/');
define('GSI_THUMB_DIR',  GSTHUMBNAILPATH);
define('GSI_THUMB_URL',  $SITEURL . 'data/thumbs/');

// ─── Bootstrap ───────────────────────────────────────────────────────────────

register_plugin(
	GSI_SLUG,
	'Items Manager',
	'1.7',
	'risingisland',
	'https://ko-fi.com/ericmontgomery',
	'Products & services listing with groups, image carousels, lightbox and flexible layouts. (SQLite3 required)',
	'pages',
	'gsi_admin_page'
);

add_action('pages-sidebar', 'createSideMenu', array(
	GSI_SLUG,
	i18n_r('gs_items/lang_GS_Items') . ' <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="22" height="22" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="#0094f0" d="M8 3a3 3 0 0 1 3 3v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3zm0 9a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3v-3a3 3 0 0 1 3-3zm10-9a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3h-2a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3zm0 11a3 3 0 0 1 3 3v1a3 3 0 0 1-3 3h-2a3 3 0 0 1-3-3v-1a3 3 0 0 1 3-3z" /></svg>'
));

gsi_init_db();

$GLOBALS['gsi_assets_needed'] = false;
$GLOBALS['gsi_custom_css']	= [];
$GLOBALS['gsi_custom_js']	= [];
$GLOBALS['gsi_modal_needed']  = false;

add_action('index-pretemplate', 'gsi_start_asset_buffer');
function gsi_start_asset_buffer() {
	ob_start('gsi_inject_assets');
}

function gsi_styles_markup() {
	$u = GSI_PLUGIN_URL;
	return <<<HTML
<link rel="stylesheet" href="{$u}assets/css/splide.min.css">
<link rel="stylesheet" href="{$u}assets/css/glightbox.min.css">
<link rel="stylesheet" href="{$u}assets/css/frontend.css">
HTML;
}

// Per-group Custom CSS
function gsi_custom_css_markup() {
	if (empty($GLOBALS['gsi_custom_css'])) return '';
	$css = implode("\n", $GLOBALS['gsi_custom_css']);
	return "\n\n<style id=\"gsi-custom-css\">\n{$css}\n</style>\n\n";
}

// Per-group Custom JS
function gsi_custom_js_markup() {
	if (empty($GLOBALS['gsi_custom_js'])) return '';
	$csj = implode("\n", $GLOBALS['gsi_custom_js']);
	return "\n\n<script id=\"gsi-custom-js\">\n{$csj}\n</script>\n\n";
}

// Shared modal dialog chrome
function gsi_modal_overlay_markup() {
	if (empty($GLOBALS['gsi_modal_needed'])) return '';
	$close = i18n_r('gs_items/lang_Close');
	return <<<HTML

<div class="gsi-modal-overlay" id="gsi-modal-overlay" style="display:none">
	<div class="gsi-modal-box" role="dialog" aria-modal="true">
		<button type="button" class="gsi-modal-close" id="gsi-modal-close" aria-label="{$close}">&times;</button>
		<div class="gsi-modal-body-content" id="gsi-modal-body-content"></div>
	</div>
</div>

HTML;
}

function gsi_scripts_markup() {
	$u = GSI_PLUGIN_URL;
	return <<<HTML
<script src="{$u}assets/js/splide.min.js" defer></script>
<script src="{$u}assets/js/glightbox.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
	document.querySelectorAll('.gsi-item .splide').forEach(function(el) {
		new Splide(el, {
			type:       'loop',
			perPage:    1,
			arrows:     el.querySelectorAll('.splide__slide').length > 1,
			pagination: el.querySelectorAll('.splide__slide').length > 1,
			autoplay:   false,
			lazyLoad:   'nearby',
		}).mount();
	});
	GLightbox({ selector: '.gsi-lightbox-link' });

	// ── Item "modal" link type: open item info + gallery in a dialog ──────────
	var overlay = document.getElementById('gsi-modal-overlay');
	if (overlay) {
		var body    = document.getElementById('gsi-modal-body-content');
		var closeEl = document.getElementById('gsi-modal-close');
		var modalGlightbox = null;

		function gsiOpenModal(itemId) {
			var tpl = document.querySelector('.gsi-modal-template[data-modal-item="' + itemId + '"]');
			if (!tpl) return;
			body.innerHTML = '';
			body.appendChild(tpl.content.cloneNode(true));
			overlay.style.display = 'flex';
			document.body.classList.add('gsi-modal-open');
			if (modalGlightbox) { try { modalGlightbox.destroy(); } catch(e) {} }
			if (window.GLightbox && body.querySelector('.gsi-lightbox-link')) {
				modalGlightbox = GLightbox({ selector: '#gsi-modal-body-content .gsi-lightbox-link' });
			}
			closeEl.focus();
		}
		function gsiCloseModal() {
			overlay.style.display = 'none';
			document.body.classList.remove('gsi-modal-open');
			body.innerHTML = '';
		}
		document.querySelectorAll('.gsi-item-modal-trigger').forEach(function(btn) {
			btn.addEventListener('click', function() { gsiOpenModal(this.dataset.modalItem); });
		});
		closeEl.addEventListener('click', gsiCloseModal);
		overlay.addEventListener('click', function(e) { if (e.target === overlay) gsiCloseModal(); });
		document.addEventListener('keydown', function(e) {
			if (e.key === 'Escape' && overlay.style.display !== 'none') gsiCloseModal();
		});
	}
});
</script>
HTML;
}

// ob_start() callback: receives the full, final page HTML
function gsi_inject_assets($html) {
	if (empty($GLOBALS['gsi_assets_needed'])) return $html;

	$head_assets = gsi_styles_markup() . gsi_custom_css_markup();
	$body_assets = gsi_modal_overlay_markup() . gsi_scripts_markup() . gsi_custom_js_markup();

	if (stripos($html, '</head>') !== false) {
		$html = preg_replace('/<\/head>/i', $head_assets . '</head>', $html, 1);
	} else {
		$html = $head_assets . $html;
	}

	if (stripos($html, '</body>') !== false) {
		$html = preg_replace('/<\/body>/i', $body_assets . '</body>', $html, 1);
	} else {
		$html .= $body_assets;
	}

	return $html;
}

// ── Early AJAX intercept ──────────────────────────────────────────────────────
if (
	!empty($_REQUEST['gsi_action']) &&
	isset($_GET['id']) && $_GET['id'] === GSI_SLUG
) {
	// Verify that the user has an active, valid admin session
	if (!function_exists('cookie_check') || !cookie_check()) {
		header('Content-Type: application/json; charset=UTF-8');
		http_response_code(403);
		echo json_encode(['ok' => false, 'msg' => 'Unauthorized access.']);
		exit;
	}

	gsi_handle_ajax($_REQUEST['gsi_action']);
	exit;
}

// ─────────────────────────────────────────────────────────────────────────────
// DATABASE
// ─────────────────────────────────────────────────────────────────────────────

function gsi_db() {
	static $db = null;
	if ($db === null) {
		$db = new SQLite3(GSI_DB_PATH);
		$db->busyTimeout(5000);
		$db->exec('PRAGMA journal_mode=WAL;');
		$db->exec('PRAGMA foreign_keys=ON;');
	}
	return $db;
}

function gsi_init_db() {
	$db = gsi_db();
	$db->exec("
		CREATE TABLE IF NOT EXISTS gsi_groups (
			id		  INTEGER PRIMARY KEY AUTOINCREMENT,
			name		TEXT	NOT NULL,
			slug		TEXT	NOT NULL UNIQUE,
			description TEXT	NOT NULL DEFAULT '',
			layout	  TEXT	NOT NULL DEFAULT 'half',
			image_side  TEXT	NOT NULL DEFAULT 'left',
			enable_price INTEGER NOT NULL DEFAULT 0,
			custom_css  TEXT	NOT NULL DEFAULT '',
			custom_js  TEXT	NOT NULL DEFAULT '',
			default_description TEXT NOT NULL DEFAULT '',
			default_modal_description TEXT NOT NULL DEFAULT '',
			sort_order  INTEGER NOT NULL DEFAULT 0,
			created	 INTEGER NOT NULL DEFAULT (strftime('%s','now')),
			updated	 INTEGER NOT NULL DEFAULT (strftime('%s','now'))
		);
		CREATE TABLE IF NOT EXISTS gsi_items (
			id		  INTEGER PRIMARY KEY AUTOINCREMENT,
			group_id	INTEGER NOT NULL REFERENCES gsi_groups(id) ON DELETE CASCADE,
			title	   TEXT	NOT NULL,
			description TEXT	NOT NULL DEFAULT '',
			link_type   TEXT	NOT NULL DEFAULT 'none',
			link_page   TEXT	NOT NULL DEFAULT '',
			link_url	TEXT	NOT NULL DEFAULT '',
			link_label  TEXT	NOT NULL DEFAULT '',
			modal_description TEXT NOT NULL DEFAULT '',
			is_special  INTEGER NOT NULL DEFAULT 0,
			special_text TEXT   NOT NULL DEFAULT '',
			image_side  TEXT	NOT NULL DEFAULT '',
			price	   TEXT	NOT NULL DEFAULT '',
			new_price   TEXT	NOT NULL DEFAULT '',
			sort_order  INTEGER NOT NULL DEFAULT 0,
			created	 INTEGER NOT NULL DEFAULT (strftime('%s','now')),
			updated	 INTEGER NOT NULL DEFAULT (strftime('%s','now'))
		);
		CREATE TABLE IF NOT EXISTS gsi_images (
			id		  INTEGER PRIMARY KEY AUTOINCREMENT,
			item_id	 INTEGER NOT NULL REFERENCES gsi_items(id) ON DELETE CASCADE,
			filename	TEXT	NOT NULL,
			alt_text	TEXT	NOT NULL DEFAULT '',
			title		TEXT	NOT NULL DEFAULT '',
			sort_order  INTEGER NOT NULL DEFAULT 0
		);
	");
	// Migration: add image_side to existing installs that predate v1.1
	$cols = [];
	$res  = $db->query("PRAGMA table_info(gsi_items)");
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $cols[] = $row['name']; }
	if (!in_array('image_side', $cols)) {
		$db->exec("ALTER TABLE gsi_items ADD COLUMN image_side TEXT NOT NULL DEFAULT ''");
	}
	if (!in_array('price', $cols)) {
		$db->exec("ALTER TABLE gsi_items ADD COLUMN price TEXT NOT NULL DEFAULT ''");
	}
	if (!in_array('new_price', $cols)) {
		$db->exec("ALTER TABLE gsi_items ADD COLUMN new_price TEXT NOT NULL DEFAULT ''");
	}
	if (!in_array('modal_description', $cols)) {
		$db->exec("ALTER TABLE gsi_items ADD COLUMN modal_description TEXT NOT NULL DEFAULT ''");
	}
	if (!in_array('special_text', $cols)) {
		$db->exec("ALTER TABLE gsi_items ADD COLUMN special_text TEXT NOT NULL DEFAULT ''");
	}

	// Migration: add enable_price to existing installs that predate this feature
	$gcols = [];
	$gres  = $db->query("PRAGMA table_info(gsi_groups)");
	while ($row = $gres->fetchArray(SQLITE3_ASSOC)) { $gcols[] = $row['name']; }
	if (!in_array('enable_price', $gcols)) {
		$db->exec("ALTER TABLE gsi_groups ADD COLUMN enable_price INTEGER NOT NULL DEFAULT 0");
	}
	if (!in_array('custom_css', $gcols)) {
		$db->exec("ALTER TABLE gsi_groups ADD COLUMN custom_css TEXT NOT NULL DEFAULT ''");
	}
	if (!in_array('custom_js', $gcols)) {
		$db->exec("ALTER TABLE gsi_groups ADD COLUMN custom_js TEXT NOT NULL DEFAULT ''");
	}
	if (!in_array('default_description', $gcols)) {
		$db->exec("ALTER TABLE gsi_groups ADD COLUMN default_description TEXT NOT NULL DEFAULT ''");
	}
	if (!in_array('default_modal_description', $gcols)) {
		$db->exec("ALTER TABLE gsi_groups ADD COLUMN default_modal_description TEXT NOT NULL DEFAULT ''");
	}

	// Migration: add title to gsi_images
	$imgCols = [];
	$imgRes  = $db->query("PRAGMA table_info(gsi_images)");
	while ($row = $imgRes->fetchArray(SQLITE3_ASSOC)) { $imgCols[] = $row['name']; }
	if (!in_array('title', $imgCols)) {
		$db->exec("ALTER TABLE gsi_images ADD COLUMN title TEXT NOT NULL DEFAULT ''");
	}
}

// ─────────────────────────────────────────────────────────────────────────────
// HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function gsi_slugify($str) {
	$str = mb_strtolower(trim($str), 'UTF-8');
	$str = preg_replace('/[^a-z0-9]+/', '-', $str);
	return trim($str, '-');
}

function gsi_unique_slug($name, $exclude_id = 0) {
	$db   = gsi_db();
	$base = gsi_slugify($name);
	$slug = $base; $i = 1;
	while (true) {
		$stmt = $db->prepare("SELECT id FROM gsi_groups WHERE slug=:s AND id!=:ex");
		$stmt->bindValue(':s',  $slug, SQLITE3_TEXT);
		$stmt->bindValue(':ex', (int)$exclude_id, SQLITE3_INTEGER);
		if (!$stmt->execute()->fetchArray()) break;
		$slug = $base . '-' . $i++;
	}
	return $slug;
}

function gsi_get_groups() {
	$db  = gsi_db();
	$res = $db->query("SELECT * FROM gsi_groups ORDER BY sort_order ASC, id ASC");
	$out = [];
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $out[] = $row; }
	return $out;
}

function gsi_get_group($id) {
	$db   = gsi_db();
	$stmt = $db->prepare("SELECT * FROM gsi_groups WHERE id=:id LIMIT 1");
	$stmt->bindValue(':id', (int)$id, SQLITE3_INTEGER);
	$res  = $stmt->execute();
	return $res ? $res->fetchArray(SQLITE3_ASSOC) : null;
}

function gsi_get_group_by_slug($slug) {
	$db   = gsi_db();
	$stmt = $db->prepare("SELECT * FROM gsi_groups WHERE slug=:s LIMIT 1");
	$stmt->bindValue(':s', $slug, SQLITE3_TEXT);
	$res  = $stmt->execute();
	return $res ? $res->fetchArray(SQLITE3_ASSOC) : null;
}

function gsi_get_items($group_id) {
	$db   = gsi_db();
	$stmt = $db->prepare("SELECT * FROM gsi_items WHERE group_id=:gid ORDER BY sort_order ASC, id ASC");
	$stmt->bindValue(':gid', (int)$group_id, SQLITE3_INTEGER);
	$res  = $stmt->execute();
	$out  = [];
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $out[] = $row; }
	return $out;
}

function gsi_get_item($id) {
	$db   = gsi_db();
	$stmt = $db->prepare("SELECT * FROM gsi_items WHERE id=:id LIMIT 1");
	$stmt->bindValue(':id', (int)$id, SQLITE3_INTEGER);
	$res  = $stmt->execute();
	return $res ? $res->fetchArray(SQLITE3_ASSOC) : null;
}

function gsi_get_images($item_id) {
	$db   = gsi_db();
	$stmt = $db->prepare("SELECT * FROM gsi_images WHERE item_id=:iid ORDER BY sort_order ASC, id ASC");
	$stmt->bindValue(':iid', (int)$item_id, SQLITE3_INTEGER);
	$res  = $stmt->execute();
	$out  = [];
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $out[] = $row; }
	return $out;
}

function gsi_get_specials() {
	$db  = gsi_db();
	$res = $db->query("SELECT * FROM gsi_items WHERE is_special=1 ORDER BY sort_order ASC, id ASC");
	$out = [];
	while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $out[] = $row; }
	return $out;
}

function gsi_get_gs_pages() {
	$pages = [];
	if (!defined('GSDATAPAGESPATH')) return $pages;
	global $SITEURL;
	foreach (glob(GSDATAPAGESPATH . '*.xml') as $file) {
		$slug = pathinfo($file, PATHINFO_FILENAME);
		$xml  = @simplexml_load_file($file);
		if (!$xml) continue;
		$title  = (string)($xml->title  ?? $slug);
		$parent = (string)($xml->parent ?? '');
		// Build the full URL the same way GS does: find_url(slug, parent)
		$url = function_exists('find_url')
			? find_url($slug, $parent)
			: $SITEURL . ($parent ? $parent . '/' : '') . $slug;
		// Display label shows hierarchy
		$label = $parent ? $parent . ' / ' . $title : $title;
		$pages[$url] = $label;
	}
	asort($pages);
	return $pages;
}

function gsi_item_link_url($item) {
	if ($item['link_type'] === 'internal' && $item['link_page'] !== '') {
		// link_page now stores the full URL built at admin save time
		return $item['link_page'];
	}
	if ($item['link_type'] === 'external' && $item['link_url'] !== '') {
		return $item['link_url'];
	}
	return '';
}

// Pull a numeric value out of a free-typed price string, e.g. "$1,299.99" -> 1299.99
// Returns null if nothing numeric could be found.
function gsi_extract_price_number($str) {
	if (!preg_match('/\d[\d.,]*/', (string)$str, $m)) return null;
	$num = $m[0];
	// Keep only the last "." or "," as the decimal point; strip the rest (thousands separators)
	$num = preg_replace('/[.,](?=.*[.,])/', '', $num);
	$num = str_replace(',', '.', $num);
	return is_numeric($num) ? (float)$num : null;
}

// Returns integer percent discount, or null if it can't be computed (non-numeric
// input, or the "new" price isn't actually lower than the original).
function gsi_price_discount_percent($price_str, $new_price_str) {
	$price = gsi_extract_price_number($price_str);
	$new   = gsi_extract_price_number($new_price_str);
	if ($price === null || $new === null || $price <= 0 || $new >= $price) return null;
	return (int)round((($price - $new) / $price) * 100);
}

function gsi_encode_path($path) {
	return implode('/', array_map('rawurlencode', explode('/', (string)$path)));
}
function gsi_image_url($filename) {
	return GSI_UPLOAD_URL . gsi_encode_path($filename);
}

// Return list of image files
function gsi_resolve_folder($folder) {
	$folder = trim(str_replace('\\', '/', (string)$folder), '/');
	if ($folder === '') return '';
	if (strpos($folder, "\0") !== false) return false;
	foreach (explode('/', $folder) as $seg) {
		if ($seg === '' || $seg === '.' || $seg === '..') return false;
	}
	$root = realpath(GSI_UPLOAD_DIR);
	$dir  = realpath(GSI_UPLOAD_DIR . $folder);
	if (!$root || !$dir || !is_dir($dir)) return false;
	if (strpos($dir, $root . DIRECTORY_SEPARATOR) !== 0) return false;
	return $folder;
}

// Generate the standard thumbnail
function gsi_generate_thumb($dir, $name) {
	static $loaded = false;
	if (!$loaded) {
		$imgmanip = GSADMININCPATH . 'imagemanipulation.php';
		if (!file_exists($imgmanip)) return false;
		require_once($imgmanip);
		$loaded = true;
	}
	if (!function_exists('genStdThumb')) return false;
	try {
		@genStdThumb($dir, $name);
	} catch (\Throwable $e) {
		return false;
	}
	return true;
}
// Build thumbnail URL for a filename.
function gsi_thumb_url($filename, $generate = false) {
	$parts     = explode('/', $filename);
	$basename  = array_pop($parts);
	$subdir    = count($parts) ? implode('/', $parts) . '/' : '';
	$thumb_rel = $subdir . 'thumbnail.' . $basename;

	if ($generate && !file_exists(GSI_THUMB_DIR . $thumb_rel) && file_exists(GSI_UPLOAD_DIR . $filename)) {
		gsi_generate_thumb($subdir, $basename);
	}
	if (file_exists(GSI_THUMB_DIR . $thumb_rel)) {
		return GSI_THUMB_URL . gsi_encode_path($thumb_rel);
	}
	return gsi_image_url($filename);
}

// Return list of image files
function gsi_get_upload_images() {
	$images  = [];
	$allowed = ['jpg','jpeg','png','gif','webp'];
	$base	= GSI_UPLOAD_DIR;

	$scan = function($dir, $rel) use (&$scan, &$images, $allowed, $base) {
		if (!is_dir($dir)) return;
		foreach (scandir($dir) as $file) {
			if ($file[0] === '.') continue;
			$full = $dir . $file;
			$path = $rel ? $rel . '/' . $file : $file;
			if (is_dir($full)) {
				$scan($full . '/', $path);
			} else {
				$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
				if (!in_array($ext, $allowed)) continue;
				$images[] = [
					'filename' => $path,
					'url'	  => gsi_image_url($path),
					'thumb'	=> gsi_thumb_url($path),
					'folder'   => $rel ?: '',
					'basename' => $file,
				];
			}
		}
	};

	$scan($base, '');
	usort($images, fn($a,$b) => strcmp($a['filename'], $b['filename']));
	return $images;
}

// ─────────────────────────────────────────────────────────────────────────────
// SHORTCODES
// ─────────────────────────────────────────────────────────────────────────────

add_filter('content', 'gsi_shortcode_filter');

function gsi_shortcode_filter($content) {
	$content = preg_replace_callback(
		'/\{gs_items\s+group=["\']?([^"\'}\s]+)["\']?\s*\}/i',
		fn($m) => gsi_render_group_by_slug(trim($m[1])),
		$content
	);
	$content = preg_replace_callback(
		'/\{gs_items_specials([^}]*)\}/i',
		function($m) {
			$attrs	  = $m[1];
			$layout	 = gsi_attr($attrs, 'layout',	 'half');
			$image_side = gsi_attr($attrs, 'image_side', 'left');
			$show_group = gsi_attr($attrs, 'show_group', 'false');
			return gsi_render_specials($layout, $image_side, $show_group === 'true');
		},
		$content
	);
	$content = preg_replace_callback(
		'/\{gs_all_item_groups(?:\s+display=["\']([^"\']+)["\'])?\s*\}/i',
		fn($m) => gsi_render_all_groups(!empty($m[1]) ? $m[1] : ''),
		$content
	);
	return $content;
}

// ─────────────────────────────────────────────────────────────────────────────
// TEMPLATE TAGS
// ─────────────────────────────────────────────────────────────────────────────

// Helper: extract a named attribute from a shortcode attribute string
function gsi_attr($str, $name, $default = '') {
	if (preg_match('/' . preg_quote($name, '/') . '=["\']([^"\']*)["\']/', $str, $m)) return $m[1];
	if (preg_match('/' . preg_quote($name, '/') . '=(\S+)/',			   $str, $m)) return $m[1];
	return $default;
}

function gs_items_group($slug) { echo gsi_render_group_by_slug($slug); }
function gs_items_specials($layout = 'half', $image_side = 'left', $show_group = false) {
	echo gsi_render_specials($layout, $image_side, $show_group);
}
function all_item_groups($display = '') { echo gsi_render_all_groups($display); }

// ─────────────────────────────────────────────────────────────────────────────
// FRONT-END RENDERER
// ─────────────────────────────────────────────────────────────────────────────

function gsi_render_group_by_slug($slug) {
	$group = gsi_get_group_by_slug($slug);
	if (!$group) return '<!-- gs_items: group "' . htmlspecialchars($slug) . '" not found -->';
	return gsi_render_group($group);
}

function gsi_render_all_groups($display = '') {
	$groups  = gsi_get_groups();
	if (empty($groups)) return '<!-- gs_all_item_groups: no groups found -->';
	$show	= array_map('trim', explode(' ', strtolower($display)));
	$show_title = in_array('title', $show);
	$show_desc  = in_array('description', $show);
	ob_start();
	gsi_enqueue_assets();
	foreach ($groups as $group) {
		$items = gsi_get_items($group['id']);
		if (empty($items)) continue;
		if ($show_title || $show_desc) {
			echo '<div class="gsi-group-header">';
			if ($show_title && $group['name'] !== '') {
				echo '<h2 class="gsi-group-title">' . htmlspecialchars($group['name']) . '</h2>';
			}
			if ($show_desc && $group['description'] !== '') {
				echo '<p class="gsi-group-desc">' . htmlspecialchars($group['description']) . '</p>';
			}
			echo '</div>';
		}
		echo gsi_render_group($group);
	}
	return ob_get_clean();
}

function gsi_render_specials($layout = 'half', $image_side = 'left', $show_group = false) {
	$items = gsi_get_specials();
	if (empty($items)) return '<!-- gs_items_specials: no special items found -->';

	// Fetch group names (for labelling) and price-enabled flags, keyed by group id
	$group_names		 = [];
	$group_price_enabled = [];
	foreach (gsi_get_groups() as $g) {
		$group_names[$g['id']]		  = $g['name'];
		$group_price_enabled[$g['id']] = !empty($g['enable_price']);
	}

	ob_start();
	gsi_enqueue_assets();
	echo '<div class="gsi-group gsi-specials gsi-layout-' . htmlspecialchars($layout) . '">';
	$alternate = ($image_side === 'alternate');
	$i = 0;
	foreach ($items as $item) {
		// Per-item image_side override still applies; fall back to shortcode param (which may itself be "alternate")
		$default_side = $alternate ? ($i % 2 === 0 ? 'left' : 'right') : $image_side;
		$item_side = ($layout === 'full' && $item['image_side'] !== '') ? $item['image_side'] : $default_side;
		// Inject group label into item for rendering
		$item['_group_label'] = ($show_group && isset($group_names[$item['group_id']]))
			? $group_names[$item['group_id']] : '';
		$item_enable_price = $group_price_enabled[$item['group_id']] ?? false;
		gsi_render_item($item, gsi_get_images($item['id']), $layout, $item_side, $item_enable_price);
		$i++;
	}
	echo '</div>';
	return ob_get_clean();
}

function gsi_render_group($group) {
	$items = gsi_get_items($group['id']);
	if (empty($items)) return '';
	ob_start();
	gsi_enqueue_assets();
	$layout	 = $group['layout']	 ?: 'half';
	$image_side = $group['image_side'] ?: 'left';
	$alternate  = ($image_side === 'alternate');
	$enable_price = !empty($group['enable_price']);
	if (!empty($group['custom_css'])) {
		$GLOBALS['gsi_custom_css'][$group['id']] = $group['custom_css'];
	}
	if (!empty($group['custom_js'])) {
		$GLOBALS['gsi_custom_js'][$group['id']] = $group['custom_js'];
	}
	echo '<div id="' . htmlspecialchars($group['slug']) . '" class="gsi-group gsi-layout-' . htmlspecialchars($layout) . '" data-group="' . (int)$group['id'] . '">';
	$i = 0;
	foreach ($items as $item) {
		$default_side = $alternate ? ($i % 2 === 0 ? 'left' : 'right') : $image_side;
		gsi_render_item($item, gsi_get_images($item['id']), $layout, $default_side, $enable_price);
		$i++;
	}
	echo '</div>';
	return ob_get_clean();
}

function gsi_render_item($item, $images, $layout, $group_image_side, $enable_price = false) {
	$item_id	= (int)$item['id'];
	$has_images = !empty($images);
	$link_url   = gsi_item_link_url($item);
	$link_label = $item['link_label'] !== '' ? htmlspecialchars($item['link_label']) : i18n_r('gs_items/lang_More_Info');
	$is_special = (int)$item['is_special'];
	$badge_text = !empty($item['special_text']) ? $item['special_text'] : i18n_r('gs_items/lang_Special');
	$is_modal   = ($item['link_type'] === 'modal');
	$splide_id  = 'gsi-splide-' . $item_id;

	// Per-item image_side overrides group default (only meaningful for full layout)
	$image_side = ($layout === 'full' && $item['image_side'] !== '') ? $item['image_side'] : $group_image_side;

	$card_cls = 'gsi-item';
	if ($layout === 'full') $card_cls .= ' gsi-item-full gsi-img-' . htmlspecialchars($image_side);
	if ($is_special)		$card_cls .= ' gsi-item-special';
	if (!$has_images)	   $card_cls .= ' gsi-item-no-image';
	?>
	<div class="<?= $card_cls ?>" data-item="<?= $item_id ?>">
		<?php if ($has_images): ?>
		<div class="gsi-item-media">
			<div class="splide" id="<?= $splide_id ?>" aria-label="<?= htmlspecialchars($item['title']) ?>">
				<div class="splide__track">
					<ul class="splide__list">
						<?php foreach ($images as $img):
							$img_url   = GSI_UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $img['filename'])));
							$thumb_url = gsi_thumb_url($img['filename']);
							$alt       = $img['alt_text'] !== '' ? $img['alt_text'] : $item['title'];
							$img_title = !empty($img['title']) ? $img['title'] : $item['title'];
						?>
						<li class="splide__slide">
							<a href="<?= $img_url ?>" data-glightbox="description: <?= htmlspecialchars($img_title) ?>" class="gsi-lightbox-link">
								<img src="<?= $thumb_url ?>" alt="<?= htmlspecialchars($alt) ?>" loading="lazy">
							</a>
						</li>
						<?php endforeach ?>
					</ul>
				</div>
			</div>
		</div>
		<?php endif ?>
		<div class="gsi-item-body">
			<?php if (!empty($item['_group_label'])): ?>
			<span class="gsi-special-group-label"><?= htmlspecialchars($item['_group_label']) ?></span>
			<?php endif ?>
			<?php if ($is_special): ?>
			<div class="gsi-special-block">
				<span class="gsi-special-badge"><?= htmlspecialchars($badge_text) ?></span>
			</div>
			<?php endif ?>
			<h3 class="gsi-item-title"><?= htmlspecialchars($item['title']) ?></h3>
			<?php if ($item['description'] !== ''): ?>
			<div class="gsi-item-desc">
				<?php 
				// Process shortcodes in description
				$desc = $item['description'];
				if (function_exists('exec_filter')) {
					$desc = exec_filter('content', $desc);
				}
				echo $desc; 
				?>
			</div>
			<?php endif ?>
			<?php if ($is_modal): ?>
			<button type="button" class="gsi-item-link gsi-item-modal-trigger" data-modal-item="<?= $item_id ?>"><?= $link_label ?></button>
			<?php elseif ($link_url !== ''): ?>
			<a class="gsi-item-link" href="<?= htmlspecialchars($link_url) ?>"<?= $item['link_type'] === 'external' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $link_label ?></a>
			<?php endif ?>
			<?php if ($enable_price && ($item['price'] !== '' || $item['new_price'] !== '')): ?>
			<div class="gsi-item-price-row">
				<?php if ($item['new_price'] !== '' && $item['price'] !== ''):
					$discount = gsi_price_discount_percent($item['price'], $item['new_price']);
				?>
				<span class="gsi-price-new"><?= htmlspecialchars($item['new_price']) ?></span>
				<span class="gsi-price-old"><?= htmlspecialchars($item['price']) ?></span>
				<?php if ($discount !== null): ?><span class="gsi-price-discount">-<?= $discount ?>%</span><?php endif ?>
				<?php elseif ($item['price'] !== ''): ?>
				<span class="gsi-price-current"><?= htmlspecialchars($item['price']) ?></span>
				<?php endif ?>
			</div>
			<?php endif ?>
		</div>
	</div>
	<?php if ($is_modal):
		$GLOBALS['gsi_modal_needed'] = true;
		$modal_desc = $item['modal_description'] ?? '';
		if (function_exists('exec_filter')) $modal_desc = exec_filter('content', $modal_desc);
	?>
	<template class="gsi-modal-template" data-modal-item="<?= $item_id ?>">
		<h3 class="gsi-modal-item-title"><?= htmlspecialchars($item['title']) ?></h3>
		<?php if ($modal_desc !== ''): ?>
		<div class="gsi-modal-item-desc"><?= $modal_desc ?></div>
		<?php endif ?>
		<?php if ($enable_price && ($item['price'] !== '' || $item['new_price'] !== '')): ?>
		<div class="gsi-item-price-row gsi-modal-item-price">
			<?php if ($item['new_price'] !== '' && $item['price'] !== ''):
				$modal_discount = gsi_price_discount_percent($item['price'], $item['new_price']);
			?>
			<span class="gsi-price-new"><?= htmlspecialchars($item['new_price']) ?></span>
			<span class="gsi-price-old"><?= htmlspecialchars($item['price']) ?></span>
			<?php if ($modal_discount !== null): ?><span class="gsi-price-discount">-<?= $modal_discount ?>%</span><?php endif ?>
			<?php elseif ($item['price'] !== ''): ?>
			<span class="gsi-price-current"><?= htmlspecialchars($item['price']) ?></span>
			<?php endif ?>
		</div>
		<?php endif ?>
		<?php if ($has_images): ?>
		<div class="gsi-modal-item-gallery">
			<?php foreach ($images as $img):
				$img_url   = GSI_UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $img['filename'])));
				$thumb_url = gsi_thumb_url($img['filename']);
				$alt       = $img['alt_text'] !== '' ? $img['alt_text'] : $item['title'];
				$img_title = !empty($img['title']) ? $img['title'] : $item['title'];
			?>
			<a href="<?= $img_url ?>" data-gallery="gsi-modal-<?= $item_id ?>" data-glightbox="description: <?= htmlspecialchars($img_title) ?>" class="gsi-lightbox-link gsi-modal-thumb">
				<img src="<?= $thumb_url ?>" alt="<?= htmlspecialchars($alt) ?>" loading="lazy">
			</a>
			<?php endforeach ?>
		</div>
		<?php endif ?>
	</template>
	<?php endif ?>
	<?php
}

function gsi_enqueue_assets() {
	$GLOBALS['gsi_assets_needed'] = true;
}

// ─────────────────────────────────────────────────────────────────────────────
// ADMIN PAGE
// ─────────────────────────────────────────────────────────────────────────────

function gsi_admin_page() {
	$view = $_GET['gsi_view'] ?? 'groups';
	if ($view === 'edit_group') {
		require GSI_PLUGIN_DIR . 'admin/edit-group.php';
	} else {
		require GSI_PLUGIN_DIR . 'admin/groups-list.php';
	}
}

// ─────────────────────────────────────────────────────────────────────────────
// AJAX ENDPOINTS
// ─────────────────────────────────────────────────────────────────────────────

function gsi_handle_ajax($action) {
	header('Content-Type: application/json; charset=UTF-8');

	switch ($action) {

		case 'save_group': {
			$id		  = (int)($_POST['id'] ?? 0);
			$name		= trim(strip_tags($_POST['name']		?? ''));
			$description = trim($_POST['description']			?? '');
			$layout	  = in_array($_POST['layout'] ?? '', ['full','half','third','fourth','fifth']) ? $_POST['layout'] : 'half';
			$image_side  = in_array($_POST['image_side'] ?? '', ['left','right','alternate']) ? $_POST['image_side'] : 'left';
			$enable_price = empty($_POST['enable_price']) ? 0 : 1;
			$custom_css = trim($_POST['custom_css'] ?? '');
			$custom_css = preg_replace('/<\/style\s*>/i', '', $custom_css);
			$custom_js = trim($_POST['custom_js'] ?? '');
			$custom_js = preg_replace('/<\/script\s*>/i', '', $custom_js);
			$default_description	   = trim($_POST['default_description']	   ?? '');
			$default_modal_description = trim($_POST['default_modal_description'] ?? '');
			if (!$name) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Name_Req')]); exit; }
			$db   = gsi_db();
			$slug = gsi_unique_slug($name, $id);
			if ($id) {
				$stmt = $db->prepare("UPDATE gsi_groups SET name=:n,slug=:s,description=:d,layout=:l,image_side=:is,enable_price=:ep,custom_css=:cc,custom_js=:cjs,default_description=:dd,default_modal_description=:dmd,updated=strftime('%s','now') WHERE id=:id");
				$stmt->bindValue(':n',  $name,		SQLITE3_TEXT);
				$stmt->bindValue(':s',  $slug,		SQLITE3_TEXT);
				$stmt->bindValue(':d',  $description, SQLITE3_TEXT);
				$stmt->bindValue(':l',  $layout,	  SQLITE3_TEXT);
				$stmt->bindValue(':is', $image_side,  SQLITE3_TEXT);
				$stmt->bindValue(':ep', $enable_price, SQLITE3_INTEGER);
				$stmt->bindValue(':cc', $custom_css,  SQLITE3_TEXT);
				$stmt->bindValue(':cjs', $custom_js,  SQLITE3_TEXT);
				$stmt->bindValue(':dd', $default_description,	   SQLITE3_TEXT);
				$stmt->bindValue(':dmd', $default_modal_description, SQLITE3_TEXT);
				$stmt->bindValue(':id', $id,		  SQLITE3_INTEGER);
				$stmt->execute();
			} else {
				$max  = $db->querySingle("SELECT COALESCE(MAX(sort_order),0) FROM gsi_groups") + 1;
				$stmt = $db->prepare("INSERT INTO gsi_groups (name,slug,description,layout,image_side,enable_price,custom_css,custom_js,default_description,default_modal_description,sort_order) VALUES (:n,:s,:d,:l,:is,:ep,:cc,:cjs,:dd,:dmd,:so)");
				$stmt->bindValue(':n',  $name,		SQLITE3_TEXT);
				$stmt->bindValue(':s',  $slug,		SQLITE3_TEXT);
				$stmt->bindValue(':d',  $description, SQLITE3_TEXT);
				$stmt->bindValue(':l',  $layout,	  SQLITE3_TEXT);
				$stmt->bindValue(':is', $image_side,  SQLITE3_TEXT);
				$stmt->bindValue(':ep', $enable_price, SQLITE3_INTEGER);
				$stmt->bindValue(':cc', $custom_css,  SQLITE3_TEXT);
				$stmt->bindValue(':cjs', $custom_js,  SQLITE3_TEXT);
				$stmt->bindValue(':dd', $default_description,	   SQLITE3_TEXT);
				$stmt->bindValue(':dmd', $default_modal_description, SQLITE3_TEXT);
				$stmt->bindValue(':so', $max,		 SQLITE3_INTEGER);
				$stmt->execute();
				$id = $db->lastInsertRowID();
			}
			echo json_encode(['ok'=>true,'id'=>$id,'slug'=>$slug]);
			exit;
		}

		case 'delete_group': {
			$id	= (int)($_POST['id'] ?? 0);
			$db	= gsi_db();
			$items = [];
			$r	 = $db->prepare("SELECT id FROM gsi_items WHERE group_id=:gid");
			$r->bindValue(':gid', $id, SQLITE3_INTEGER);
			$res   = $r->execute();
			while ($row = $res->fetchArray(SQLITE3_ASSOC)) { $items[] = $row['id']; }
			foreach ($items as $iid) { gsi_delete_item_images($iid); }
			$stmt  = $db->prepare("DELETE FROM gsi_groups WHERE id=:id");
			$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
			$stmt->execute();
			echo json_encode(['ok'=>true]);
			exit;
		}

		case 'reorder_groups': {
			$order = json_decode($_POST['order'] ?? '[]', true);
			if (!is_array($order)) { echo json_encode(['ok'=>false]); exit; }
			$db = gsi_db();
			foreach ($order as $i => $gid) {
				$stmt = $db->prepare("UPDATE gsi_groups SET sort_order=:so WHERE id=:id");
				$stmt->bindValue(':so', (int)$i,   SQLITE3_INTEGER);
				$stmt->bindValue(':id', (int)$gid, SQLITE3_INTEGER);
				$stmt->execute();
			}
			echo json_encode(['ok'=>true]);
			exit;
		}

		case 'save_item': {
			$id		  = (int)($_POST['id']	   ?? 0);
			$group_id	= (int)($_POST['group_id'] ?? 0);
			$title	   = trim(strip_tags($_POST['title']	  ?? ''));
			$description = trim($_POST['description']		   ?? '');
			$link_type   = in_array($_POST['link_type'] ?? '', ['none','internal','external','modal']) ? $_POST['link_type'] : 'none';
			$link_page   = trim($_POST['link_page']  ?? '');
			$link_url	= trim($_POST['link_url']   ?? '');
			$link_label  = trim(strip_tags($_POST['link_label'] ?? ''));
			$modal_description = trim($_POST['modal_description'] ?? '');
			$is_special  = empty($_POST['is_special']) ? 0 : 1;
			$special_text = trim(strip_tags($_POST['special_text'] ?? ''));
			$image_side  = in_array($_POST['image_side'] ?? '', ['left','right']) ? $_POST['image_side'] : '';
			if (!$title)	{ echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Title_Req')]); exit; }
			if (!$group_id) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Group_Req')]); exit; }
			if ($link_type === 'external' && $link_url !== '' && !filter_var($link_url, FILTER_VALIDATE_URL)) {
				echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Invalid_URL')]); exit;
			}
			// Price fields are only present in the POST when the group has price fields
			// enabled (the modal doesn't render them otherwise). If they're absent, keep
			// whatever is already stored rather than wiping it out.
			$existing_item = $id ? gsi_get_item($id) : null;
			$price	 = array_key_exists('price', $_POST)	 ? trim(strip_tags($_POST['price']))	 : ($existing_item['price']	 ?? '');
			$new_price = array_key_exists('new_price', $_POST) ? trim(strip_tags($_POST['new_price'])) : ($existing_item['new_price'] ?? '');
			$db = gsi_db();
			if ($id) {
				$stmt = $db->prepare("UPDATE gsi_items SET title=:t,description=:d,link_type=:lt,link_page=:lp,link_url=:lu,link_label=:ll,modal_description=:md,is_special=:sp,special_text=:st,image_side=:is,price=:pr,new_price=:np,updated=strftime('%s','now') WHERE id=:id");
				$stmt->bindValue(':t',  $title,	   SQLITE3_TEXT);
				$stmt->bindValue(':d',  $description, SQLITE3_TEXT);
				$stmt->bindValue(':lt', $link_type,   SQLITE3_TEXT);
				$stmt->bindValue(':lp', $link_page,   SQLITE3_TEXT);
				$stmt->bindValue(':lu', $link_url,	SQLITE3_TEXT);
				$stmt->bindValue(':ll', $link_label,  SQLITE3_TEXT);
				$stmt->bindValue(':md', $modal_description, SQLITE3_TEXT);
				$stmt->bindValue(':sp', $is_special,  SQLITE3_INTEGER);
				$stmt->bindValue(':st', $special_text, SQLITE3_TEXT);
				$stmt->bindValue(':is', $image_side,  SQLITE3_TEXT);
				$stmt->bindValue(':pr', $price,	   SQLITE3_TEXT);
				$stmt->bindValue(':np', $new_price,   SQLITE3_TEXT);
				$stmt->bindValue(':id', $id,		  SQLITE3_INTEGER);
				$stmt->execute();
			} else {
				$max  = $db->querySingle("SELECT COALESCE(MAX(sort_order),0) FROM gsi_items WHERE group_id=" . (int)$group_id) + 1;
				$stmt = $db->prepare("INSERT INTO gsi_items (group_id,title,description,link_type,link_page,link_url,link_label,modal_description,is_special,special_text,image_side,price,new_price,sort_order) VALUES (:gid,:t,:d,:lt,:lp,:lu,:ll,:md,:sp,:st,:is,:pr,:np,:so)");
				$stmt->bindValue(':gid', $group_id,   SQLITE3_INTEGER);
				$stmt->bindValue(':t',   $title,	  SQLITE3_TEXT);
				$stmt->bindValue(':d',   $description,SQLITE3_TEXT);
				$stmt->bindValue(':lt',  $link_type,  SQLITE3_TEXT);
				$stmt->bindValue(':lp',  $link_page,  SQLITE3_TEXT);
				$stmt->bindValue(':lu',  $link_url,   SQLITE3_TEXT);
				$stmt->bindValue(':ll',  $link_label, SQLITE3_TEXT);
				$stmt->bindValue(':md',  $modal_description, SQLITE3_TEXT);
				$stmt->bindValue(':sp',  $is_special, SQLITE3_INTEGER);
				$stmt->bindValue(':st',  $special_text, SQLITE3_TEXT);
				$stmt->bindValue(':is',  $image_side, SQLITE3_TEXT);
				$stmt->bindValue(':pr',  $price,	  SQLITE3_TEXT);
				$stmt->bindValue(':np',  $new_price,  SQLITE3_TEXT);
				$stmt->bindValue(':so',  $max,		SQLITE3_INTEGER);
				$stmt->execute();
				$id = $db->lastInsertRowID();
			}
			echo json_encode(['ok'=>true,'id'=>$id]);
			exit;
		}

		case 'delete_item': {
			$id = (int)($_POST['id'] ?? 0);
			gsi_delete_item_images($id);
			$stmt = gsi_db()->prepare("DELETE FROM gsi_items WHERE id=:id");
			$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
			$stmt->execute();
			echo json_encode(['ok'=>true]);
			exit;
		}

		case 'reorder_items': {
			$order = json_decode($_POST['order'] ?? '[]', true);
			if (!is_array($order)) { echo json_encode(['ok'=>false]); exit; }
			$db = gsi_db();
			foreach ($order as $i => $iid) {
				$stmt = $db->prepare("UPDATE gsi_items SET sort_order=:so WHERE id=:id");
				$stmt->bindValue(':so', (int)$i,   SQLITE3_INTEGER);
				$stmt->bindValue(':id', (int)$iid, SQLITE3_INTEGER);
				$stmt->execute();
			}
			echo json_encode(['ok'=>true]);
			exit;
		}

		case 'add_image': {
			// Add an existing GS upload image to an item (supports subfolders)
			$item_id  = (int)($_POST['item_id']  ?? 0);
			// Sanitise: normalise slashes, prevent directory traversal
			$filename = str_replace('\\', '/', $_POST['filename'] ?? '');
			$filename = preg_replace('/\.\.+/', '', $filename);
			$filename = trim($filename, '/');
			if (!$item_id || !$filename) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Missing_Data')]); exit; }
			$allowed = ['jpg','jpeg','png','gif','webp'];
			$ext	 = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
			if (!in_array($ext, $allowed)) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Invalid_File')]); exit; }
			if (!file_exists(GSI_UPLOAD_DIR . $filename)) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_File_Not_Found')]); exit; }
			$url  = gsi_image_url($filename);
			$db   = gsi_db();
			$max  = $db->querySingle("SELECT COALESCE(MAX(sort_order),0) FROM gsi_images WHERE item_id=" . $item_id) + 1;
			$stmt = $db->prepare("INSERT INTO gsi_images (item_id,filename,sort_order) VALUES (:iid,:fn,:so)");
			$stmt->bindValue(':iid', $item_id,  SQLITE3_INTEGER);
			$stmt->bindValue(':fn',  $filename, SQLITE3_TEXT);
			$stmt->bindValue(':so',  $max,	  SQLITE3_INTEGER);
			$stmt->execute();
			echo json_encode(['ok'=>true,'id'=>$db->lastInsertRowID(),'filename'=>$filename,'url'=>$url,'thumb'=>gsi_thumb_url($filename, true)]);
			exit;
		}

		case 'upload_image': {
			// Upload a new image
			$item_id = (int)($_POST['item_id'] ?? 0);
			if (!$item_id) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_No_Item_ID')]); exit; }
			if (empty($_FILES['image'])) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_No_File')]); exit; }
			$file	= $_FILES['image'];
			$allowed_mime = ['image/jpeg','image/png','image/gif','image/webp'];
			$mime		 = mime_content_type($file['tmp_name']);
			if (!in_array($mime, $allowed_mime)) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_File_Type')]); exit; }
			if ($file['size'] > 5 * 1024 * 1024) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_File_Size')]); exit; }
			$subfolder = gsi_resolve_folder($_POST['folder'] ?? '');
			if ($subfolder === false) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Upload')]); exit; }
			$dir_rel	 = $subfolder !== '' ? $subfolder . '/' : '';   // '' or 'sub/dir/'
			$target_dir = GSI_UPLOAD_DIR . $dir_rel;
			$ext	  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
			$safe_ext = in_array($ext, ['jpg','jpeg','png','gif','webp']) ? $ext : 'jpg';
			// Sanitise original filename: lowercase, replace spaces/special chars with hyphens
			$base     = strtolower(pathinfo($file['name'], PATHINFO_FILENAME));
			$base     = preg_replace('/[^a-z0-9._-]/', '-', $base);
			$base     = preg_replace('/-+/', '-', trim($base, '-'));
			$base     = $base ?: 'image';
			$filename = $base . '.' . $safe_ext;
			// Handle filename collisions — append -1, -2 etc. if file already exists
			if (file_exists($target_dir . $filename)) {
				$i = 1;
				while (file_exists($target_dir . $base . '-' . $i . '.' . $safe_ext)) { $i++; }
				$filename = $base . '-' . $i . '.' . $safe_ext;
			}
			$dest	 = $target_dir . $filename;
			if (!move_uploaded_file($file['tmp_name'], $dest)) { echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Upload')]); exit; }
			// Generate the thumbnail
			gsi_generate_thumb($dir_rel, $filename);
			$rel_filename = $dir_rel . $filename;
			$db  = gsi_db();
			$max = $db->querySingle("SELECT COALESCE(MAX(sort_order),0) FROM gsi_images WHERE item_id=" . $item_id) + 1;
			$stmt = $db->prepare("INSERT INTO gsi_images (item_id,filename,sort_order) VALUES (:iid,:fn,:so)");
			$stmt->bindValue(':iid', $item_id,  SQLITE3_INTEGER);
			$stmt->bindValue(':fn',  $rel_filename, SQLITE3_TEXT);
			$stmt->bindValue(':so',  $max,	  SQLITE3_INTEGER);
			$stmt->execute();
			echo json_encode(['ok'=>true,'id'=>$db->lastInsertRowID(),'filename'=>$rel_filename,'url'=>gsi_image_url($rel_filename),'thumb'=>gsi_thumb_url($rel_filename)]);
			exit;
		}

		case 'delete_image': {
			$id   = (int)($_POST['id'] ?? 0);
			$db   = gsi_db();
			$del  = $db->prepare("DELETE FROM gsi_images WHERE id=:id");
			$del->bindValue(':id', $id, SQLITE3_INTEGER);
			$del->execute();
			echo json_encode(['ok'=>true]);
			exit;
		}

		case 'reorder_images': {
			$order = json_decode($_POST['order'] ?? '[]', true);
			if (!is_array($order)) { echo json_encode(['ok'=>false]); exit; }
			$db = gsi_db();
			foreach ($order as $i => $img_id) {
				$stmt = $db->prepare("UPDATE gsi_images SET sort_order=:so WHERE id=:id");
				$stmt->bindValue(':so', (int)$i,	  SQLITE3_INTEGER);
				$stmt->bindValue(':id', (int)$img_id, SQLITE3_INTEGER);
				$stmt->execute();
			}
			echo json_encode(['ok'=>true]);
			exit;
		}

		case 'update_image_title': {
			$id = (int)($_POST['id'] ?? 0);
			$title = trim(strip_tags($_POST['title'] ?? ''));
			if (!$id) {
				echo json_encode(['ok'=>false, 'msg'=>i18n_r('gs_items/lang_err_Missing_Data')]);
				exit;
			}
			$db = gsi_db();
			$stmt = $db->prepare("UPDATE gsi_images SET title=:title WHERE id=:id");
			$stmt->bindValue(':title', $title, SQLITE3_TEXT);
			$stmt->bindValue(':id', $id, SQLITE3_INTEGER);
			$stmt->execute();
			echo json_encode(['ok'=>true]);
			exit;
		}

		case 'get_item': {
			$id   = (int)($_GET['gsi_id'] ?? 0);
			$item = gsi_get_item($id);
			if (!$item) { echo json_encode(['ok'=>false]); exit; }
			$images = gsi_get_images($id);
			foreach ($images as &$img) { 
				$img['url'] = gsi_image_url($img['filename']);
				$img['thumb'] = gsi_thumb_url($img['filename'], true);
				$img['title'] = $img['title'] ?? '';
			}
			unset($img);
			$item['images'] = $images;
			echo json_encode(['ok'=>true,'item'=>$item]);
			exit;
		}

		case 'get_pages': {
			echo json_encode(['ok'=>true,'pages'=>gsi_get_gs_pages()]);
			exit;
		}

		case 'get_upload_images': {
			echo json_encode(['ok'=>true,'images'=>gsi_get_upload_images()]);
			exit;
		}

		default:
			echo json_encode(['ok'=>false,'msg'=>i18n_r('gs_items/lang_err_Unknown')]);
			exit;
	}
}

function gsi_delete_item_images($item_id) {
	$db   = gsi_db();
	$del  = $db->prepare("DELETE FROM gsi_images WHERE item_id=:iid");
	$del->bindValue(':iid', (int)$item_id, SQLITE3_INTEGER);
	$del->execute();
}