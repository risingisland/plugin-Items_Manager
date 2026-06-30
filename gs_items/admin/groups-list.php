<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/**
 * GS Items — Admin: Groups List
 */

$groups = gsi_get_groups();
?>
<div id="gsi-app">

<link rel="stylesheet" href="<?= GSI_PLUGIN_URL ?>assets/css/admin.css">
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

<div class="gsi-toast" id="gsi-toast"></div>

<!-- Confirm modal — hidden by default via inline style AND CSS -->
<div class="gsi-modal-bg" id="gsi-confirm-bg" style="display:none">
	<div class="gsi-modal gsi-modal-sm">
		<div class="gsi-modal-head">
			<span id="gsi-confirm-title">Confirm</span>
			<button class="btn-icon" onclick="gsiConfirmCancel()">✕</button>
		</div>
		<div class="gsi-modal-body">
			<p id="gsi-confirm-msg" style="margin:0 0 1.25rem"></p>
			<div class="gsi-modal-actions">
				<button class="btn btn-ghost" onclick="gsiConfirmCancel()">Cancel</button>
				<button class="btn btn-danger" id="gsi-confirm-ok">Delete</button>
			</div>
		</div>
	</div>
</div>

<!-- Page header -->
<div class="gsi-page-header">
	<div class="gsi-page-header-left">
		<div>
			<h3 class="gsi-page-title"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.3em" height="1.3em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="#0094f0" d="M8 3a3 3 0 0 1 3 3v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3zm0 9a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3v-3a3 3 0 0 1 3-3zm10-9a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3h-2a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3zm0 11a3 3 0 0 1 3 3v1a3 3 0 0 1-3 3h-2a3 3 0 0 1-3-3v-1a3 3 0 0 1 3-3z" /></svg> Items Manager</h3>
			<p class="gsi-page-subtitle">Manage product &amp; service groups.</p>
		</div>
	</div>
	<a class="btn btn-primary" href="?id=gs_items&gsi_view=edit_group">
		<svg width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
		New Group
	</a>
</div>

<?php if (empty($groups)): ?>
<div class="gsi-empty-state">
	<div class="gsi-empty-icon">
		<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
	</div>
	<h3>No groups yet</h3>
	<p>Create your first group to start adding items.</p>
	<a class="btn btn-primary" href="?id=gs_items&gsi_view=edit_group">
		<svg width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
		Create First Group
	</a>
</div>
<?php else: ?>

<div class="gsi-section-hint">
	<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
	Drag the <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" style="vertical-align:middle;opacity:.5"><path d="M8 6a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8-16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg> handle to reorder groups. Click any shortcode to copy it.
</div>

<div class="gsi-groups-list" id="gsi-groups-sortable">
<?php foreach ($groups as $g):
	$items	  = gsi_get_items($g['id']);
	$item_count = count($items);
	$specials   = array_filter($items, fn($i) => $i['is_special']);
	$layout_labels = ['full' => 'Full width', 'half' => 'Half width', 'third' => 'One third'];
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
			<span class="gsi-pill gsi-pill-special"><?= count($specials) ?> special</span>
			<?php endif ?>
		</div>
		<div class="gsi-group-meta-row">
			<span class="gsi-meta-slug"><?= htmlspecialchars($g['slug']) ?></span>
			<span class="gsi-meta-sep">·</span>
			<span class="gsi-meta-count"><?= $item_count ?> item<?= $item_count !== 1 ? 's' : '' ?></span>
		</div>
		<div class="gsi-group-codes-row">
			<span class="gsi-code-label">Shortcode:</span>
			<code class="gsi-code" title="Click to copy" onclick="gsiCopy(this, event)">{gs_items group="<?= htmlspecialchars($g['slug']) ?>"}</code>
			<span class="gsi-code-label">PHP:</span>
			<code class="gsi-code gsi-code-php" title="Click to copy" onclick="gsiCopy(this, event)">&lt;?php gs_items_group('<?= htmlspecialchars($g['slug']) ?>'); ?&gt;</code>
		</div>
	</div>

	<div class="gsi-group-actions">
		<a class="btn btn-edit btn-sm" href="?id=gs_items&gsi_view=edit_group&group_id=<?= $g['id'] ?>">
			<svg width="13" height="13" viewBox="0 0 24 24"><path fill="currentColor" d="m14.06 9 .94.94L5.92 19H5v-.92zm3.6-6c-.25 0-.51.1-.7.29l-1.83 1.83 3.75 3.75 1.83-1.83c.39-.39.39-1.04 0-1.41l-2.34-2.34c-.2-.2-.45-.29-.71-.29m-3.6 3.19L3 17.25V21h3.75L17.81 9.94z"/></svg>
			Edit
		</a>
		<button class="btn btn-danger btn-sm" onclick="gsiDeleteGroup(<?= $g['id'] ?>, <?= htmlspecialchars(json_encode($g['name'])) ?>)">
			<svg width="13" height="13" viewBox="0 0 24 24"><path fill="currentColor" d="M19 4h-3.5l-1-1h-5l-1 1H5v2h14M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6z"/></svg>
			Delete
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
			Shortcode &amp; Template Tag Reference
		</span>
		<svg class="gsi-accordion-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
	</div>
	<div class="gsi-accordion-body">

		<div class="gsi-info-box" style="margin-bottom:1rem">
			<div class="gsi-info-box-title">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
				Single Group
			</div>
			<p>Display a specific group by its slug:</p>
			<div class="gsi-info-codes">
				<code class="gsi-code" title="Click to copy" onclick="gsiCopy(this, event)">{gs_items group="your-slug"}</code>
				<code class="gsi-code gsi-code-php" title="Click to copy" onclick="gsiCopy(this, event)">&lt;?php gs_items_group('your-slug'); ?&gt;</code>
			</div>
		</div>

		<div class="gsi-info-box" style="margin-bottom:1rem">
			<div class="gsi-info-box-title">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
				Special Items
			</div>
			<p>Display all items marked as <strong>Special</strong> across all groups:</p>
			<div class="gsi-info-codes">
				<code class="gsi-code" title="Click to copy" onclick="gsiCopy(this, event)">{gs_items_specials}</code>
				<code class="gsi-code gsi-code-php" title="Click to copy" onclick="gsiCopy(this, event)">&lt;?php gs_items_specials(); ?&gt;</code>
			</div>
			<p class="gsi-info-note">
				Optional parameters:<br>
				<code class="gsi-code-inline">layout="half|third|full"</code> — card layout (default: half)<br>
				<code class="gsi-code-inline">image_side="left|right"</code> — for full layout (default: left)<br>
				<code class="gsi-code-inline">show_group="true"</code> — show source group name above each item<br>
				Example: <code class="gsi-code-inline">{gs_items_specials layout="third" show_group="true"}</code><br>
				PHP: <code class="gsi-code-inline">&lt;?php gs_items_specials('third', 'left', true); ?&gt;</code>
			</p>
		</div>

		<div class="gsi-info-box">
			<div class="gsi-info-box-title">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
				All Groups
			</div>
			<p>Display all groups at once:</p>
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


<script>
const GSI_AJAX = '?id=gs_items&gsi_action=';

// ── Toast ─────────────────────────────────────────────────────────────────────
function gsiToast(msg, type) {
	const t = document.getElementById('gsi-toast');
	t.textContent = msg;
	t.className   = 'gsi-toast gsi-toast-' + (type || 'ok') + ' gsi-toast-show';
	clearTimeout(t._timer);
	t._timer = setTimeout(() => t.classList.remove('gsi-toast-show'), 3200);
}

// ── Confirm modal ─────────────────────────────────────────────────────────────
let _confirmCb = null;
function gsiConfirm(title, msg, cb) {
	document.getElementById('gsi-confirm-title').textContent = title;
	document.getElementById('gsi-confirm-msg').textContent   = msg;
	const bg = document.getElementById('gsi-confirm-bg');
	bg.style.display = 'flex';
	_confirmCb = cb;
	document.getElementById('gsi-confirm-ok').onclick = function() {
		gsiConfirmCancel();
		if (_confirmCb) _confirmCb();
	};
}
function gsiConfirmCancel() {
	document.getElementById('gsi-confirm-bg').style.display = 'none';
	_confirmCb = null;
}

// ── Copy shortcode ────────────────────────────────────────────────────────────
function gsiCopy(el, e) {
	if (e) e.stopPropagation();
	navigator.clipboard.writeText(el.textContent.trim()).then(() => {
		const orig = el.style.background;
		el.style.background = '#d1fae5';
		setTimeout(() => el.style.background = orig, 800);
		gsiToast('Copied to clipboard', 'ok');
	}).catch(() => gsiToast('Copy failed — select manually', 'err'));
}

// ── Delete group ──────────────────────────────────────────────────────────────
function gsiDeleteGroup(id, name) {
	gsiConfirm(
		'Delete Group',
		'Delete "' + name + '" and all its items and images? This cannot be undone.',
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
					gsiToast('Group deleted', 'ok');
				} else {
					gsiToast('Delete failed', 'err');
				}
			});
		}
	);
}

// ── Drag-to-reorder groups ────────────────────────────────────────────────────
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
			.then(d => { if (d.ok) gsiToast('Order saved', 'ok'); });
		}
	});
}

function gsiToggleAccordion(id) {
	document.getElementById(id).classList.toggle('open');
}
</script>
