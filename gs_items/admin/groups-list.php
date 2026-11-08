<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/**
 * GS Items — Admin: Groups List
 */

$groups = gsi_get_groups();
?>
<div id="gsi-app">

<link rel="stylesheet" href="<?= GSI_PLUGIN_URL ?>assets/css/admin.css">
<script src="<?= GSI_PLUGIN_URL ?>assets/js/Sortable.min.js"></script>

<div class="gsi-toast" id="gsi-toast"></div>

<!-- Confirm modal — hidden by default via inline style AND CSS -->
<div class="gsi-modal-bg" id="gsi-confirm-bg" style="display:none">
	<div class="gsi-modal gsi-modal-sm">
		<div class="gsi-modal-head">
			<span id="gsi-confirm-title"><?= i18n_r('gs_items/lang_Confirm') ?></span>
			<button class="btn-icon" onclick="gsiConfirmCancel()">✕</button>
		</div>
		<div class="gsi-modal-body">
			<p id="gsi-confirm-msg" style="margin:0 0 1.25rem"></p>
			<div class="gsi-modal-actions">
				<button class="btn btn-ghost" onclick="gsiConfirmCancel()"><?= i18n_r('gs_items/lang_Cancel') ?></button>
				<button class="btn btn-danger" id="gsi-confirm-ok"><?= i18n_r('gs_items/lang_js_Delete') ?></button>
			</div>
		</div>
	</div>
</div>

<!-- Page header -->
<div class="gsi-page-header">
	<div class="gsi-page-header-left">
		<div>
			<h3 class="gsi-page-title"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.3em" height="1.3em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="#0094f0" d="M8 3a3 3 0 0 1 3 3v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3zm0 9a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3v-3a3 3 0 0 1 3-3zm10-9a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3h-2a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3zm0 11a3 3 0 0 1 3 3v1a3 3 0 0 1-3 3h-2a3 3 0 0 1-3-3v-1a3 3 0 0 1 3-3z" /></svg> <?= i18n_r('gs_items/lang_GS_Items') ?></h3>
			<p class="gsi-page-subtitle"><?= i18n_r('gs_items/lang_Manage_Groups') ?></p>
		</div>
	</div>
	<a class="btn btn-primary" href="?id=gs_items&gsi_view=edit_group">
		<svg width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
		<?= i18n_r('gs_items/lang_New_Group') ?>
	</a>
</div>

<?php if (empty($groups)): ?>
<div class="gsi-empty-state">
	<div class="gsi-empty-icon">
		<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
	</div>
	<h3><?= i18n_r('gs_items/lang_No_Groups_State') ?></h3>
	<p><?= i18n_r('gs_items/lang_Create_Group_State') ?></p>
	<a class="btn btn-primary" href="?id=gs_items&gsi_view=edit_group">
		<svg width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
		<?= i18n_r('gs_items/lang_Create_First') ?>
	</a>
</div>
<?php else: ?>

<div class="gsi-section-hint">
	<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
	<?= i18n_r('gs_items/lang_Drag_Groups') ?>
</div>

<div class="gsi-groups-list" id="gsi-groups-sortable">
<?php foreach ($groups as $g):
	$items	  = gsi_get_items($g['id']);
	$item_count = count($items);
	$specials   = array_filter($items, fn($i) => $i['is_special']);
	$layout_labels = ['full' => i18n_r('gs_items/lang_Layout_Full'), 'half' => i18n_r('gs_items/lang_Layout_Half'), 'third' => i18n_r('gs_items/lang_Layout_Third')];
	$layout_label  = $layout_labels[$g['layout']] ?? $g['layout'];
	$layout_icons  = [
		'full'  => '<svg viewBox="0 0 24 10" width="28" height="12"><rect x=".5" y=".5" width="23" height="9" rx="1.5" fill="none" stroke="currentColor" stroke-width="1"/><rect x="2" y="2" width="7" height="6" rx="1" fill="currentColor" opacity=".3"/><rect x="11" y="2" width="11" height="2.5" rx=".5" fill="currentColor" opacity=".5"/><rect x="11" y="5.5" width="8" height="2" rx=".5" fill="currentColor" opacity=".3"/></svg>',
		'half'  => '<svg viewBox="0 0 24 10" width="28" height="12"><rect x=".5" y=".5" width="10.5" height="9" rx="1.5" fill="none" stroke="currentColor" stroke-width="1"/><rect x="13" y=".5" width="10.5" height="9" rx="1.5" fill="none" stroke="currentColor" stroke-width="1"/><rect x="2" y="2" width="7.5" height="4" rx=".5" fill="currentColor" opacity=".3"/><rect x="14.5" y="2" width="7.5" height="4" rx=".5" fill="currentColor" opacity=".3"/></svg>',
		'third' => '<svg viewBox="0 0 24 10" width="28" height="12"><rect x=".5" y=".5" width="6.5" height="9" rx="1.5" fill="none" stroke="currentColor" stroke-width="1"/><rect x="8.75" y=".5" width="6.5" height="9" rx="1.5" fill="none" stroke="currentColor" stroke-width="1"/><rect x="17" y=".5" width="6.5" height="9" rx="1.5" fill="none" stroke="currentColor" stroke-width="1"/><rect x="2" y="2" width="3.5" height="4" rx=".5" fill="currentColor" opacity=".3"/><rect x="10.25" y="2" width="3.5" height="4" rx=".5" fill="currentColor" opacity=".3"/><rect x="18.5" y="2" width="3.5" height="4" rx=".5" fill="currentColor" opacity=".3"/></svg>',
	];
?>
<div class="gsi-group-row" data-id="<?= $g['id'] ?>">

	<div class="gsi-group-drag" title="Drag to reorder">
		<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 6a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8-16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg>
	</div>

	<div class="gsi-group-main">
		<div class="gsi-group-title-row">
			<strong class="gsi-group-name"><?= htmlspecialchars($g['name']) ?></strong>
			<span class="gsi-layout-pill">
				<?= $layout_icons[$g['layout']] ?? '' ?>
				<?= $layout_label ?>
			</span>
			<?php if (count($specials)): ?>
			<span class="gsi-pill gsi-pill-special"><?= count($specials) ?> <?= i18n_r('gs_items/lang_Special_Count') ?></span>
			<?php endif ?>
		</div>
		<div class="gsi-group-meta-row">
			<span class="gsi-meta-slug"><?= htmlspecialchars($g['slug']) ?></span>
			<span class="gsi-meta-sep">·</span>
			<span class="gsi-meta-count"><?= $item_count ?> <?= $item_count !== 1 ? i18n_r('gs_items/lang_Items_Count') : i18n_r('gs_items/lang_Item_Count') ?></span>
		</div>
		<div class="gsi-group-codes-row">
			<span class="gsi-code-label"><?= i18n_r('gs_items/lang_Shortcode_Label') ?></span>
			<code class="gsi-code" title="Click to copy" onclick="gsiCopy(this, event)">{gs_items group="<?= htmlspecialchars($g['slug']) ?>"}</code>
			<span class="gsi-code-label"><?= i18n_r('gs_items/lang_PHP_Label') ?></span>
			<code class="gsi-code gsi-code-php" title="Click to copy" onclick="gsiCopy(this, event)">&lt;?php gs_items_group('<?= htmlspecialchars($g['slug']) ?>'); ?&gt;</code>
		</div>
	</div>

	<div class="gsi-group-actions">
		<a class="btn btn-edit btn-sm" href="?id=gs_items&gsi_view=edit_group&group_id=<?= $g['id'] ?>">
			<svg width="13" height="13" viewBox="0 0 24 24"><path fill="currentColor" d="m14.06 9 .94.94L5.92 19H5v-.92zm3.6-6c-.25 0-.51.1-.7.29l-1.83 1.83 3.75 3.75 1.83-1.83c.39-.39.39-1.04 0-1.41l-2.34-2.34c-.2-.2-.45-.29-.71-.29m-3.6 3.19L3 17.25V21h3.75L17.81 9.94z"/></svg>
			<?= i18n_r('gs_items/lang_Edit') ?>
		</a>
		<button class="btn btn-danger btn-sm" onclick="gsiDeleteGroup(<?= $g['id'] ?>, <?= htmlspecialchars(json_encode($g['name'])) ?>)">
			<svg width="13" height="13" viewBox="0 0 24 24"><path fill="currentColor" d="M19 4h-3.5l-1-1h-5l-1 1H5v2h14M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6z"/></svg>
			<?= i18n_r('gs_items/lang_js_Delete') ?>
		</button>
	</div>

</div>
<?php endforeach ?>
</div>

<?php endif ?>

<!-- Shortcode reference accordion -->
<div class="gsi-accordion" id="gsi-ref-accordion">
	<div class="gsi-accordion-head" onclick="gsiToggleAccordion('gsi-ref-accordion')">
		<span class="gsi-accordion-head-left">
			<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
			<?= i18n_r('gs_items/lang_Ref_Title') ?>
		</span>
		<svg class="gsi-accordion-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
	</div>
	<div class="gsi-accordion-body">

		<div class="gsi-info-box" style="margin-bottom:1rem">
			<div class="gsi-info-box-title">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
				<?= i18n_r('gs_items/lang_Ref_Single') ?>
			</div>
			<p><?= i18n_r('gs_items/lang_Ref_Single_Desc') ?></p>
			<div class="gsi-info-codes">
				<code class="gsi-code" title="Click to copy" onclick="gsiCopy(this, event)">{gs_items group="your-slug"}</code>
				<code class="gsi-code gsi-code-php" title="Click to copy" onclick="gsiCopy(this, event)">&lt;?php gs_items_group('your-slug'); ?&gt;</code>
			</div>
		</div>

		<div class="gsi-info-box" style="margin-bottom:1rem">
			<div class="gsi-info-box-title">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
				<?= i18n_r('gs_items/lang_Ref_Specials') ?>
			</div>
			<p><?= i18n_r('gs_items/lang_Ref_Specials_Desc') ?></p>
			<div class="gsi-info-codes">
				<code class="gsi-code" title="Click to copy" onclick="gsiCopy(this, event)">{gs_items_specials}</code>
				<code class="gsi-code gsi-code-php" title="Click to copy" onclick="gsiCopy(this, event)">&lt;?php gs_items_specials(); ?&gt;</code>
			</div>
			<p class="gsi-info-note">
				Optional parameters:<br>
				<code class="gsi-code-inline">layout="half|third|full"</code> — card layout (default: half)<br>
				<code class="gsi-code-inline">image_side="left|right"</code> — for full layout (default: left)<br>
				<code class="gsi-code-inline">show_group="true"</code> — <?= i18n_r('gs_items/lang_Ref_Specials_Note') ?><br>
				Example: <code class="gsi-code-inline">{gs_items_specials layout="third" show_group="true"}</code><br>
				PHP: <code class="gsi-code-inline">&lt;?php gs_items_specials('third', 'left', true); ?&gt;</code>
			</p>
		</div>

		<div class="gsi-info-box">
			<div class="gsi-info-box-title">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
				<?= i18n_r('gs_items/lang_Ref_All') ?>
			</div>
			<p><?= i18n_r('gs_items/lang_Ref_All_Desc') ?></p>
			<div class="gsi-info-codes">
				<code class="gsi-code" title="Click to copy" onclick="gsiCopy(this, event)">{gs_all_item_groups}</code>
				<code class="gsi-code gsi-code-php" title="Click to copy" onclick="gsiCopy(this, event)">&lt;?php all_item_groups(); ?&gt;</code>
			</div>
			<p class="gsi-info-note">
				Optional — show group title and/or description above each group:<br>
				<code class="gsi-code-inline">{gs_all_item_groups display="title"}</code>
				<code class="gsi-code-inline">{gs_all_item_groups display="description"}</code>
				<code class="gsi-code-inline">{gs_all_item_groups display="title description"}</code><br>
				PHP: <code class="gsi-code-inline">&lt;?php all_item_groups('title description'); ?&gt;</code>
			</p>
		</div>

	</div>
</div>

</div><!-- #gsi-app -->

<footer>
	<span class="donate">Support my plugin development: <a href="https://ko-fi.com/ericmontgomery" target="_blank" class="donate"><svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 36 36"><path d="M0 0h36v36H0z" fill="none"/><ellipse cx="18" cy="30.54" fill="#3b88c3" rx="18" ry="5.36"/><path fill="#88c9f9" d="M33.812 28.538c0 1.616-2.5 2.587-14.482 2.587c-10.925 0-13.612-.971-13.612-2.587s5.683-2.926 13.612-2.926s14.482 1.31 14.482 2.926"/><path fill="#f4900c" d="M7 28.25c0-1 1-5 11-5c12 0 15 4 15 5s0 2-14 2c-12 0-12-1-12-2"/><circle cx="7" cy="6.25" r="5" fill="#ffcc4d"/><circle cx="7" cy="6.25" r="4" fill="#ffac33"/><path fill="#c1694f" d="M26.949 14.467a21 21 0 0 0-.524-3.459a22 22 0 0 0-1.001-3.158c-.377-.929-.674-1.46-.674-1.46l-2.583.333s.298.622.621 1.841c.131.495.265 1.09.386 1.784a26 26 0 0 1 .343 2.948q.036.555.053 1.158c.004.146.011.287.013.437c.007.469-.026.946-.084 1.422q-.081.644-.223 1.279a19 19 0 0 1-.479 1.77c-.149.46-.308.901-.468 1.316a35 35 0 0 1-.707 1.687c-.358.798-.622 1.33-.622 1.441c0 .351.25 1.007 2 1.444c2.736.684 3-.444 3-.444s.174-.528.376-1.567c.1-.513.206-1.147.303-1.915q.088-.689.158-1.513a44 44 0 0 0 .157-3.478c.002-.176.006-.346.006-.527c0-.459-.021-.903-.051-1.339"/><path fill="#d99e82" d="M24.324 21.362c-1.003-.175-1.643-.467-1.994-.686a35 35 0 0 1-.707 1.687c.655.356 1.487.64 2.389.796a9 9 0 0 0 1.523.136c.296 0 .574-.023.841-.057c.1-.513.206-1.147.303-1.915c-.318.113-1.107.257-2.355.039m.758-3.342c-.782-.077-1.383-.249-1.805-.43a19 19 0 0 1-.479 1.77a8.4 8.4 0 0 0 2.106.476q.462.045.908.045c.359 0 .7-.028 1.026-.071q.074-.857.118-1.863c-.45.098-1.08.152-1.874.073m.221-1.524c.588 0 1.165-.059 1.692-.163c.001-.176.005-.346.005-.527c0-.458-.021-.902-.051-1.339c-.378.099-.919.194-1.682.205c-.775-.003-1.32-.111-1.698-.219c.004.146.011.287.013.437c.007.469-.026.946-.084 1.422a9 9 0 0 0 1.76.184zm-.178-3.273a8.7 8.7 0 0 0 1.648-.418a22 22 0 0 0-.347-1.797a6.4 6.4 0 0 1-1.56.409a6.5 6.5 0 0 1-1.522.055q.109.838.173 1.823c.109.004.207.021.319.021c.42 0 .857-.031 1.289-.093m.909-3.658a22 22 0 0 0-.61-1.715a6.7 6.7 0 0 1-1.242.471a6.6 6.6 0 0 1-1.395.243c.131.495.265 1.09.386 1.784a9 9 0 0 0 1.497-.269a9 9 0 0 0 1.364-.514"/><path fill="#3e721d" d="M34.549 2.943c-.032-.042-3.202-4.283-7.313-2.423c-1.847.835-3.038 2.2-3.469 3.963c-.804-1.125-2.026-1.839-3.644-2.127c-4.421-.788-7.092 4.123-7.118 4.172a.174.174 0 0 0 .256.224c.02-.015 2.037-1.427 5.396-.828a97 97 0 0 1 5.864 1.217a.18.18 0 0 0 .172-.051c.022-.024 2.303-2.475 4.4-3.423c3.104-1.404 5.221-.472 5.24-.462a.176.176 0 0 0 .216-.262"/><path fill="#5c913b" d="M31.129 5.401c-3.134-1.655-5.57-.831-7.083.174c-1.813-.351-5.201-.357-8.072 3.324c-3.525 4.518-.433 10.152-.402 10.209c.031.056.09.089.153.089l.021-.001a.18.18 0 0 0 .147-.128c.011-.039 1.097-3.967 3.843-7.27c1.501-1.805 3.293-3.474 4.554-4.573c1.27.211 3.136.678 4.969 1.702c3.573 1.998 5.212 5.379 5.228 5.413c.032.066.101.112.177.099a.17.17 0 0 0 .151-.134c.014-.063 1.392-6.222-3.686-8.904"/></svg> RisingIsland</a></span>
</footer>

<script>
const GSI_AJAX = '?id=gs_items&gsi_action=';
const LANG = <?php echo json_encode(array_combine(
	$gsi_gl_js_keys = ['lang_js_Copied','lang_js_Copy_Failed','lang_js_Delete_Group','lang_js_Delete_Group_Msg','lang_js_Group_Deleted','lang_js_Delete_Failed','lang_js_Order_Saved'],
	array_map(function($k){ return i18n_r('gs_items/'.$k); }, $gsi_gl_js_keys)
)); ?>;

/* Toast */
function gsiToast(msg, type) {
	const t = document.getElementById('gsi-toast');
	t.textContent = msg;
	t.className   = 'gsi-toast gsi-toast-' + (type || 'ok') + ' gsi-toast-show';
	clearTimeout(t._timer);
	t._timer = setTimeout(() => t.classList.remove('gsi-toast-show'), 3200);
}

/* Confirm modal */
let _confirmCb = null;
function gsiConfirm(title, msg, cb) {
	document.getElementById('gsi-confirm-title').textContent = title;
	document.getElementById('gsi-confirm-msg').textContent   = msg;
	const bg = document.getElementById('gsi-confirm-bg');
	bg.style.display = 'flex';
	_confirmCb = cb;
	document.getElementById('gsi-confirm-ok').onclick = function() {
		const cb = _confirmCb;
		gsiConfirmCancel();
		if (cb) cb();
	};
}
function gsiConfirmCancel() {
	document.getElementById('gsi-confirm-bg').style.display = 'none';
	_confirmCb = null;
}

/* Copy shortcode */
function gsiCopy(el, e) {
	if (e) e.stopPropagation();
	navigator.clipboard.writeText(el.textContent.trim()).then(() => {
		const orig = el.style.background;
		el.style.background = '#d1fae5';
		setTimeout(() => el.style.background = orig, 800);
		gsiToast(LANG.lang_js_Copied, 'ok');
	}).catch(() => gsiToast(LANG.lang_js_Copy_Failed, 'err'));
}

/* Delete group */
function gsiDeleteGroup(id, name) {
	gsiConfirm(
		LANG.lang_js_Delete_Group,
		name + ': ' + LANG.lang_js_Delete_Group_Msg,
		function() {
			fetch(GSI_AJAX + 'delete_group', {
				method:  'POST',
				headers: {'Content-Type': 'application/x-www-form-urlencoded'},
				body:	'id=' + id
			})
			.then(r => r.json())
			.then(d => {
				if (d.ok) {
					const row = document.querySelector('.gsi-group-row[data-id="' + id + '"]');
					if (row) { row.style.opacity = '0'; row.style.transition = 'opacity .3s'; setTimeout(() => row.remove(), 300); }
					gsiToast(LANG.lang_js_Group_Deleted, 'ok');
				} else {
					gsiToast(LANG.lang_js_Delete_Failed, 'err');
				}
			});
		}
	);
}

/* Drag-to-reorder groups */
const sortEl = document.getElementById('gsi-groups-sortable');
if (sortEl) {
	Sortable.create(sortEl, {
		handle:	'.gsi-group-drag',
		animation: 150,
		ghostClass: 'gsi-drag-ghost',
		onEnd: function() {
			const order = [...sortEl.querySelectorAll('.gsi-group-row')].map(el => el.dataset.id);
			fetch(GSI_AJAX + 'reorder_groups', {
				method:  'POST',
				headers: {'Content-Type': 'application/x-www-form-urlencoded'},
				body:	'order=' + encodeURIComponent(JSON.stringify(order))
			})
			.then(r => r.json())
			.then(d => { if (d.ok) gsiToast(LANG.lang_js_Order_Saved, 'ok'); });
		}
	});
}

function gsiToggleAccordion(id) {
	document.getElementById(id).classList.toggle('open');
}
</script>
