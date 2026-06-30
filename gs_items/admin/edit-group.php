<?php if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/**
 * GS Items — Admin: Edit Group + Items
 */

$group_id   = (int)($_GET['group_id'] ?? 0);
$group	  = $group_id ? gsi_get_group($group_id) : null;
$items	  = $group_id ? gsi_get_items($group_id) : [];
$is_new	 = !$group;
$layout	 = $group['layout']	 ?? 'half';
$image_side = $group['image_side'] ?? 'left';
?>
<div id="gsi-app">

<link rel="stylesheet" href="<?= GSI_PLUGIN_URL ?>assets/css/admin.css">
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tiny-editor@0.5.0/dist/bundle.js"></script>

<div class="gsi-toast" id="gsi-toast"></div>

<!-- Confirm modal -->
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

<!-- Item edit modal -->
<div class="gsi-modal-bg" id="gsi-item-modal-bg" style="display:none">
	<div class="gsi-modal gsi-modal-lg">
		<div class="gsi-modal-head">
			<span id="gsi-item-modal-title">Add Item</span>
			<button class="btn-icon" onclick="gsiItemModalClose()">✕</button>
		</div>
		<div class="gsi-modal-body" id="gsi-item-modal-body">
			<div class="gsi-loading">Loading…</div>
		</div>
	</div>
</div>

<!-- File browser modal -->
<div class="gsi-modal-bg" id="gsi-filebrowser-bg" style="display:none">
	<div class="gsi-modal gsi-modal-lg">
		<div class="gsi-modal-head">
			<span>Select or Upload Image</span>
			<button class="btn-icon" onclick="gsiFbClose()">✕</button>
		</div>
		<div class="gsi-modal-body">
			<!-- Tabs -->
			<div class="gsi-fb-tabs">
				<button class="gsi-fb-tab active" onclick="gsiFbTab('browse', this)">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
					Browse Uploads
				</button>
				<button class="gsi-fb-tab" onclick="gsiFbTab('upload', this)">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
					Upload New
				</button>
			</div>

			<!-- Browse tab -->
			<div id="gsi-fb-browse">
				<div class="gsi-fb-crumb" id="gsi-fb-crumb"></div>
				<div class="gsi-fb-search-row">
					<input type="text" id="gsi-fb-search" placeholder="Filter images…" oninput="gsiFbFilter(this.value)">
				</div>
				<div class="gsi-fb-grid" id="gsi-fb-grid">
					<div class="gsi-loading">Loading images…</div>
				</div>
			</div>

			<!-- Upload tab -->
			<div id="gsi-fb-upload" style="display:none">
				<div class="gsi-fb-upload-area" id="gsi-fb-dropzone">
					<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
					<p>Drag &amp; drop images here, or</p>
					<label class="btn btn-ghost btn-sm" for="gsi-fb-file-input">Choose Files</label>
					<input type="file" id="gsi-fb-file-input" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none" onchange="gsiFbUpload(this.files)">
					<p class="gsi-hint-sm">JPG, PNG, GIF, WebP · max 5MB each</p>
				</div>
				<div id="gsi-fb-upload-progress" style="display:none;margin-top:.75rem"></div>
			</div>
		</div>
	</div>
</div>

<!-- Page header -->
<div class="gsi-page-header">
	<div class="gsi-page-header-left">
		<a href="?id=gs_items" class="gsi-back-btn" title="Back to groups">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
		</a>
		<div>
			<h3 class="gsi-page-title">Items Manager: <span style="color:grey"><?= $is_new ? 'New Group' : htmlspecialchars($group['name']) ?></span></h3>
			<p class="gsi-page-subtitle"><?= $is_new ? 'Create a new item group' : 'Edit group settings &amp; items' ?></p>
		</div>
	</div>
	<?php if (!$is_new): ?>
	<button class="btn btn-primary" onclick="gsiItemModalOpen(0, <?= $group_id ?>, '<?= $layout ?>')">
		<svg width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
		Add Item
	</button>
	<?php endif ?>
</div>

<!-- ── Group settings ──────────────────────────────────────────────────────── -->
<div class="gsi-accordion <?= $is_new ? 'open' : '' ?>" id="gsi-settings-accordion">
	<div class="gsi-accordion-head" onclick="gsiToggleAccordion('gsi-settings-accordion')">
		<span class="gsi-accordion-head-left">
			<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><path fill="currentColor" d="M5.25 6.5A2.25 2.25 0 0 0 3 8.75v4.5a2.25 2.25 0 0 0 2.25 2.25H8v-9zm7.238 8.365a3.7 3.7 0 0 0-.508.635H9.5v-9h5v6.353zM20.715 8q.08 0 .158.004A2.25 2.25 0 0 0 18.75 6.5H16v4.853l2.39-2.39A3.28 3.28 0 0 1 20.714 8zm0 1h-.002c-.585 0-1.17.223-1.615.67l-5.902 5.902a2.7 2.7 0 0 0-.707 1.247l-.458 1.831a1.087 1.087 0 0 0 1.319 1.318l1.83-.457a2.7 2.7 0 0 0 1.248-.707l5.902-5.902A2.286 2.286 0 0 0 20.715 9" /></svg>
			Group Settings
		</span>
		<div style="display:flex;align-items:center;gap:.6rem">
			<?php if (!$is_new): ?>
			<span class="gsi-slug-chip"><?= htmlspecialchars($group['slug']) ?></span>
			<?php endif ?>
			<svg class="gsi-accordion-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
		</div>
	</div>
	<div class="gsi-accordion-body">

	<div class="gsi-form-row-2">
		<div class="gsi-field">
			<label for="gsi-group-name">Group Name <span class="gsi-req">*</span></label>
			<input type="text" id="gsi-group-name" value="<?= htmlspecialchars($group['name'] ?? '') ?>" placeholder="e.g. Our Services" autocomplete="off">
		</div>
		<div class="gsi-field" style="opacity:50%">
			<label for="gsi-group-slug">Slug <?php if ($is_new): ?><span class="gsi-field-hint">auto-generated</span><?php endif ?></label>
			<input type="text" id="gsi-group-slug" value="<?= htmlspecialchars($group['slug'] ?? '') ?>" placeholder="our-services">
		</div>
	</div>

	<div class="gsi-field">
		<label for="gsi-group-desc">Description <span class="gsi-field-hint">optional, internal notes</span></label>
		<textarea id="gsi-group-desc" rows="2" placeholder="Internal notes about this group…"><?= htmlspecialchars($group['description'] ?? '') ?></textarea>
	</div>

	<div class="gsi-field">
		<label>Card Layout</label>
		<div class="gsi-layout-picker">
			<label class="gsi-layout-opt <?= $layout==='full'  ? 'active':'' ?>">
				<input type="radio" name="gsi_layout" value="full"  <?= $layout==='full'  ? 'checked':'' ?>>
				<span class="gsi-layout-name"><svg viewBox="0 0 110 60" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="108" height="58" rx="4" fill="#f8faff" stroke="#c7d7fb" stroke-width="1.5"/><rect x="6" y="6" width="42" height="48" rx="3" fill="#c7d7fb"/><rect x="54" y="10" width="50" height="10" rx="2" fill="#2764e7" opacity=".7"/><rect x="54" y="25" width="50" height="5" rx="2" fill="#9ca3af" opacity=".5"/><rect x="54" y="33" width="42" height="5" rx="2" fill="#9ca3af" opacity=".5"/><rect x="54" y="41" width="34" height="5" rx="2" fill="#9ca3af" opacity=".5"/></svg> Full width</span>
				<span class="gsi-layout-desc">Image &amp; text side by side</span>
			</label>
			<label class="gsi-layout-opt <?= $layout==='half'  ? 'active':'' ?>">
				<input type="radio" name="gsi_layout" value="half"  <?= $layout==='half'  ? 'checked':'' ?>>
				<span class="gsi-layout-name"><svg viewBox="0 0 110 60" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="51" height="58" rx="4" fill="#f8faff" stroke="#c7d7fb" stroke-width="1.5"/><rect x="58" y="1" width="51" height="58" rx="4" fill="#f8faff" stroke="#c7d7fb" stroke-width="1.5"/><rect x="4" y="4" width="45" height="28" rx="2" fill="#c7d7fb"/><rect x="4" y="35" width="30" height="7" rx="2" fill="#2764e7" opacity=".7"/><rect x="4" y="45" width="42" height="4" rx="2" fill="#9ca3af" opacity=".5"/><rect x="4" y="51" width="36" height="4" rx="2" fill="#9ca3af" opacity=".5"/><rect x="61" y="4" width="45" height="28" rx="2" fill="#c7d7fb"/><rect x="61" y="35" width="30" height="7" rx="2" fill="#2764e7" opacity=".7"/><rect x="61" y="45" width="42" height="4" rx="2" fill="#9ca3af" opacity=".5"/><rect x="61" y="51" width="36" height="4" rx="2" fill="#9ca3af" opacity=".5"/></svg> Half width</span>
				<span class="gsi-layout-desc">2 cards per row</span>
			</label>
			<label class="gsi-layout-opt <?= $layout==='third' ? 'active':'' ?>">
				<input type="radio" name="gsi_layout" value="third" <?= $layout==='third' ? 'checked':'' ?>>
				<span class="gsi-layout-name"><svg viewBox="0 0 110 60" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="33" height="58" rx="4" fill="#f8faff" stroke="#c7d7fb" stroke-width="1.5"/><rect x="38" y="1" width="33" height="58" rx="4" fill="#f8faff" stroke="#c7d7fb" stroke-width="1.5"/><rect x="75" y="1" width="33" height="58" rx="4" fill="#f8faff" stroke="#c7d7fb" stroke-width="1.5"/><rect x="4" y="4" width="27" height="20" rx="2" fill="#c7d7fb"/><rect x="4" y="27" width="18" height="6" rx="2" fill="#2764e7" opacity=".7"/><rect x="4" y="36" width="25" height="3" rx="2" fill="#9ca3af" opacity=".5"/><rect x="4" y="41" width="21" height="3" rx="2" fill="#9ca3af" opacity=".5"/><rect x="41" y="4" width="27" height="20" rx="2" fill="#c7d7fb"/><rect x="41" y="27" width="18" height="6" rx="2" fill="#2764e7" opacity=".7"/><rect x="41" y="36" width="25" height="3" rx="2" fill="#9ca3af" opacity=".5"/><rect x="41" y="41" width="21" height="3" rx="2" fill="#9ca3af" opacity=".5"/><rect x="78" y="4" width="27" height="20" rx="2" fill="#c7d7fb"/><rect x="78" y="27" width="18" height="6" rx="2" fill="#2764e7" opacity=".7"/><rect x="78" y="36" width="25" height="3" rx="2" fill="#9ca3af" opacity=".5"/><rect x="78" y="41" width="21" height="3" rx="2" fill="#9ca3af" opacity=".5"/></svg> One third</span>
				<span class="gsi-layout-desc">3 cards per row</span>
			</label>
		</div>
	</div>

	<div class="gsi-field" id="gsi-image-side-wrap" <?= $layout!=='full' ? 'style="display:none"':'' ?>>
		<label>Default Image Position <span class="gsi-field-hint">can be overridden per item</span></label>
		<div class="gsi-radio-row">
			<label class="gsi-radio-opt <?= $image_side==='left'  ? 'active':'' ?>">
				<input type="radio" name="gsi_image_side" value="left"  <?= $image_side==='left'  ? 'checked':'' ?>>
				<svg width="40" height="22" viewBox="0 0 40 22"><rect x=".5" y=".5" width="39" height="21" rx="2.5" fill="#f8faff" stroke="#c7d7fb" stroke-width="1"/><rect x="2" y="2" width="14" height="18" rx="1.5" fill="#c7d7fb"/><rect x="18" y="4" width="19" height="4" rx="1" fill="#2764e7" opacity=".6"/><rect x="18" y="10" width="19" height="3" rx="1" fill="#9ca3af" opacity=".4"/><rect x="18" y="15" width="13" height="3" rx="1" fill="#9ca3af" opacity=".4"/></svg>
				Image left
			</label>
			<label class="gsi-radio-opt <?= $image_side==='right' ? 'active':'' ?>">
				<input type="radio" name="gsi_image_side" value="right" <?= $image_side==='right' ? 'checked':'' ?>>
				<svg width="40" height="22" viewBox="0 0 40 22"><rect x=".5" y=".5" width="39" height="21" rx="2.5" fill="#f8faff" stroke="#c7d7fb" stroke-width="1"/><rect x="24" y="2" width="14" height="18" rx="1.5" fill="#c7d7fb"/><rect x="3" y="4" width="19" height="4" rx="1" fill="#2764e7" opacity=".6"/><rect x="3" y="10" width="19" height="3" rx="1" fill="#9ca3af" opacity=".4"/><rect x="3" y="15" width="13" height="3" rx="1" fill="#9ca3af" opacity=".4"/></svg>
				Image right
			</label>
		</div>
	</div>

	<div class="gsi-card-footer">
		<button class="btn btn-save" id="gsi-save-group-btn" onclick="gsiSaveGroup()">
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
			<?= $is_new ? 'Create Group' : 'Save Changes' ?>
		</button>
		<a href="?id=gs_items" class="btn btn-ghost">Cancel</a>
	</div>

	</div><!-- .gsi-accordion-body -->
</div><!-- .gsi-accordion -->

<?php if (!$is_new): ?>
<!-- ── Items ───────────────────────────────────────────────────────────────── -->
<div class="gsi-card">
	<div class="gsi-card-title-row">
		<h3 class="gsi-card-title">Items <span class="gsi-count-chip"><?= count($items) ?></span></h3>
		<button class="btn btn-primary btn-sm" onclick="gsiItemModalOpen(0, <?= $group_id ?>, '<?= $layout ?>')">
			<svg width="12" height="12" viewBox="0 0 14 14" fill="none"><path d="M7 1v12M1 7h12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
			Add Item
		</button>
	</div>

	<?php if (empty($items)): ?>
	<div class="gsi-empty-items">
		<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#d0d5dd" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
		<p>No items yet — click <strong>Add Item</strong> to get started.</p>
	</div>
	<?php else: ?>
	<p class="gsi-section-hint"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg> Drag to reorder items.</p>
	<div class="gsi-items-list" id="gsi-items-sortable">
	<?php foreach ($items as $it):
		$images	= gsi_get_images($it['id']);
		$img_count = count($images);
		$thumb	 = $img_count > 0 ? GSI_UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $images[0]['filename']))) : '';
	?>
	<div class="gsi-item-row" data-id="<?= $it['id'] ?>">
		<div class="gsi-item-drag" title="Drag to reorder">
			<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 6a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8-16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg>
		</div>
		<div class="gsi-item-thumb <?= $thumb ? '' : 'gsi-item-thumb-empty' ?>">
			<?php if ($thumb): ?><img src="<?= htmlspecialchars($thumb) ?>" alt="">
			<?php else: ?><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d0d5dd" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg><?php endif ?>
		</div>
		<div class="gsi-item-info">
			<span class="gsi-item-title-text"><?= htmlspecialchars($it['title']) ?></span>
			<span class="gsi-item-pills">
				<?php if ($it['is_special']): ?><span class="gsi-pill gsi-pill-special"><svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg> Special</span><?php endif ?>
				<?php if ($img_count): ?><span class="gsi-pill"><svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg> <?= $img_count ?></span><?php endif ?>
				<?php if ($it['link_type'] !== 'none'): ?><span class="gsi-pill gsi-pill-link"><svg xmlns="http://www.w3.org/2000/svg" width=".8em" height=".8em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none" /><g fill="none"><path d="m12.593 23.258l-.011.002l-.071.035l-.02.004l-.014-.004l-.071-.035q-.016-.005-.024.005l-.004.01l-.017.428l.005.02l.01.013l.104.074l.015.004l.012-.004l.104-.074l.012-.016l.004-.017l-.017-.427q-.004-.016-.017-.018m.265-.113l-.013.002l-.185.093l-.01.01l-.003.011l.018.43l.005.012l.008.007l.201.093q.019.005.029-.008l.004-.014l-.034-.614q-.005-.018-.02-.022m-.715.002a.02.02 0 0 0-.027.006l-.006.014l-.034.614q.001.018.017.024l.015-.002l.201-.093l.01-.008l.004-.011l.017-.43l-.003-.012l-.01-.01z" /><path fill="currentColor" d="m17.303 9.524l3.182 3.182a5.5 5.5 0 1 1-7.778 7.778l-1.06-1.06a1.5 1.5 0 1 1 2.12-2.122l1.062 1.061a2.5 2.5 0 0 0 3.535-3.536l-3.182-3.182a2.5 2.5 0 0 0-2.681-.56q-.242.096-.454.196l-.464.217c-.62.28-1.097.4-1.704-.206c-.872-.872-.646-1.677.417-2.41a5.5 5.5 0 0 1 7.007.642m-6.01-6.01l1.06 1.06a1.5 1.5 0 0 1-2.12 2.122l-1.061-1.06A2.5 2.5 0 1 0 5.636 9.17l3.182 3.182a2.5 2.5 0 0 0 2.681.56q.242-.096.454-.196l.464-.217c.62-.28 1.098-.4 1.704.206c.872.872.646 1.677-.417 2.41a5.5 5.5 0 0 1-7.007-.642l-3.182-3.182a5.5 5.5 0 1 1 7.778-7.778Z" /></g></svg> <?= $it['link_type']==='internal' ? 'Page':'URL' ?></span><?php endif ?>
				<?php if ($layout === 'full' && $it['image_side'] !== ''): ?><span class="gsi-pill">Img <?= $it['image_side'] ?></span><?php endif ?>
			</span>
		</div>
		<div class="gsi-item-actions">
			<button class="btn btn-edit btn-sm" onclick="gsiItemModalOpen(<?= $it['id'] ?>, <?= $group_id ?>, '<?= $layout ?>')">
				<svg width="12" height="12" viewBox="0 0 24 24"><path fill="currentColor" d="m14.06 9 .94.94L5.92 19H5v-.92zm3.6-6c-.25 0-.51.1-.7.29l-1.83 1.83 3.75 3.75 1.83-1.83c.39-.39.39-1.04 0-1.41l-2.34-2.34c-.2-.2-.45-.29-.71-.29m-3.6 3.19L3 17.25V21h3.75L17.81 9.94z"/></svg>
				Edit
			</button>
			<button class="btn btn-danger btn-sm" onclick="gsiDeleteItem(<?= $it['id'] ?>, <?= htmlspecialchars(json_encode($it['title'])) ?>)">
				<svg width="12" height="12" viewBox="0 0 24 24"><path fill="currentColor" d="M19 4h-3.5l-1-1h-5l-1 1H5v2h14M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6z"/></svg>
				Delete
			</button>
		</div>
	</div>
	<?php endforeach ?>
	</div>
	<?php endif ?>
</div>
<?php endif ?>

</div><!-- #gsi-app -->

<div id="gsi-app-data"
	data-ajax="?id=gs_items&gsi_action="
	data-group-id="<?= $is_new ? '' : $group_id ?>"
	data-group-layout="<?= htmlspecialchars($layout) ?>"
	data-upload-url="<?= htmlspecialchars(GSI_UPLOAD_URL) ?>"
	style="display:none"></div>
<script src="<?= GSI_PLUGIN_URL ?>assets/js/gsi-admin.js"></script>
