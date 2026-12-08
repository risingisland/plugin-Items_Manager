// Read PHP-generated values from data attributes (avoids GS script-tag stripping)
var _appData	   = document.getElementById('gsi-app-data');
var GSI_AJAX	   = _appData ? _appData.dataset.ajax : '?id=gs_items&gsi_action=';
var GSI_GROUP_ID   = _appData && _appData.dataset.groupId !== '' ? parseInt(_appData.dataset.groupId) : null;
var GSI_GROUP_LAYOUT = _appData ? _appData.dataset.groupLayout : 'half';
var GSI_GROUP_ENABLE_PRICE = _appData ? parseInt(_appData.dataset.groupEnablePrice || '0') : 0;
var GSI_UPLOAD_URL = _appData ? _appData.dataset.uploadUrl : '';
var GSI_DEFAULT_DESC		= _appData ? (_appData.dataset.defaultDesc || '') : '';
var GSI_DEFAULT_MODAL_DESC = _appData ? (_appData.dataset.defaultModalDesc || '') : '';
var GSI_DEFAULT_SPECIAL_TEXT = (typeof LANG !== 'undefined' && LANG.lang_js_Special) ? LANG.lang_js_Special : 'Special';

// ── Toast ──────────────────────────────────────────────────────────────────────
function gsiToast(msg, type) {
	var t = document.getElementById('gsi-toast');
	if (!t) return;
	t.textContent = msg;
	t.className   = 'gsi-toast gsi-toast-' + (type||'ok') + ' gsi-toast-show';
	clearTimeout(t._timer);
	t._timer = setTimeout(function(){ t.classList.remove('gsi-toast-show'); }, 3200);
}

// ── Confirm modal ──────────────────────────────────────────────────────────────
var _confirmCb = null;
function gsiConfirm(title, msg, cb) {
	document.getElementById('gsi-confirm-title').textContent = title;
	document.getElementById('gsi-confirm-msg').textContent   = msg;
	document.getElementById('gsi-confirm-bg').style.display  = 'flex';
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

// ── Slug auto-gen ──────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
	var nameEl = document.getElementById('gsi-group-name');
	if (nameEl && GSI_GROUP_ID === null) {
		nameEl.addEventListener('input', function() {
			document.getElementById('gsi-group-slug').value =
				this.value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
		});
	}

	// ── Layout picker ──────────────────────────────────────────────────────────
	document.querySelectorAll('.gsi-layout-opt input[name="gsi_layout"]').forEach(function(r) {
		r.addEventListener('change', function() {
			document.querySelectorAll('.gsi-layout-opt').forEach(function(el){ el.classList.remove('active'); });
			this.closest('.gsi-layout-opt').classList.add('active');
			var wrap = document.getElementById('gsi-image-side-wrap');
			if (wrap) wrap.style.display = this.value === 'full' ? '' : 'none';
		});
	});

	// Image side radio styling
	document.querySelectorAll('.gsi-radio-opt input[name="gsi_image_side"]').forEach(function(r) {
		r.addEventListener('change', function() {
			document.querySelectorAll('.gsi-radio-opt').forEach(function(el){ el.classList.remove('active'); });
			this.closest('.gsi-radio-opt').classList.add('active');
		});
	});

	// ── Item drag reorder ──────────────────────────────────────────────────────
	var itemSortEl = document.getElementById('gsi-items-sortable');
	if (itemSortEl && typeof Sortable !== 'undefined') {
		Sortable.create(itemSortEl, {
			handle: '.gsi-item-drag', animation: 150, ghostClass: 'gsi-drag-ghost',
			onEnd: function() {
				var order = Array.from(itemSortEl.querySelectorAll('.gsi-item-row')).map(function(el){ return el.dataset.id; });
				fetch(GSI_AJAX + 'reorder_items', {method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'order='+encodeURIComponent(JSON.stringify(order))})
				.then(function(r){ return r.json(); }).then(function(d){ if(d.ok) gsiToast(LANG.lang_js_Order_Saved,'ok'); });
			}
		});
	}

	// ── Backdrop click to close modals ─────────────────────────────────────────
	['gsi-item-modal-bg','gsi-confirm-bg','gsi-filebrowser-bg'].forEach(function(id){
		var el = document.getElementById(id);
		if (el) el.addEventListener('click', function(e){ if(e.target===this) this.style.display='none'; });
	});
});

// ── Save group ─────────────────────────────────────────────────────────────────
function gsiSaveGroup() {
	var name	   = document.getElementById('gsi-group-name').value.trim();
	var desc	   = document.getElementById('gsi-group-desc').value.trim();
	var layoutEl   = document.querySelector('input[name="gsi_layout"]:checked');
	var sideEl	 = document.querySelector('input[name="gsi_image_side"]:checked');
	var layout	 = layoutEl ? layoutEl.value : 'half';
	var image_side = sideEl   ? sideEl.value   : 'left';
	var enablePriceEl = document.getElementById('gsi-group-enable-price');
	var enable_price = enablePriceEl && enablePriceEl.checked ? 1 : 0;
	var customCssEl = document.getElementById('gsi-group-custom-css');
	var custom_css  = customCssEl ? customCssEl.value : '';
	var customJsEl = document.getElementById('gsi-group-custom-js');
	var custom_js  = customJsEl ? customJsEl.value : '';
	var defaultDescEl = document.getElementById('gsi-group-default-desc');
	var default_description = defaultDescEl ? defaultDescEl.value : '';
	var defaultModalDescEl = document.getElementById('gsi-group-default-modal-desc');
	var default_modal_description = defaultModalDescEl ? defaultModalDescEl.value : '';
	if (!name) { gsiToast(LANG.lang_js_Group_Name_Req, 'err'); return; }
	var btn = document.getElementById('gsi-save-group-btn');
	btn.disabled = true; btn.textContent = LANG.lang_js_Saving;
	fetch(GSI_AJAX + 'save_group', {method:'POST', body: new URLSearchParams({id: GSI_GROUP_ID||0, name: name, description: desc, layout: layout, image_side: image_side, enable_price: enable_price, custom_css: custom_css, custom_js: custom_js, default_description: default_description, default_modal_description: default_modal_description})})
	.then(function(r){ return r.json(); }).then(function(d) {
		btn.disabled = false;
		btn.textContent = LANG.lang_js_Save_Changes;
		if (d.ok) {
			gsiToast(LANG.lang_js_Group_Saved, 'ok');
			GSI_GROUP_ENABLE_PRICE = enable_price;
			GSI_DEFAULT_DESC = default_description;
			GSI_DEFAULT_MODAL_DESC = default_modal_description;
			if (!GSI_GROUP_ID) {
				window.location = '?id=gs_items&gsi_view=edit_group&group_id=' + d.id;
			} else {
				document.getElementById('gsi-group-slug').value = d.slug;
			}
		} else {
			gsiToast(d.msg || LANG.lang_js_Save_Failed, 'err');
		}
	});
}

// ── Delete item ────────────────────────────────────────────────────────────────
function gsiDeleteItem(id, name) {
	gsiConfirm(LANG.lang_js_Delete_Item, name + ': ' + LANG.lang_js_Delete_Item_Msg, function() {
		fetch(GSI_AJAX+'delete_item', {method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'id='+id})
		.then(function(r){ return r.json(); }).then(function(d) {
			if (d.ok) {
				var row = document.querySelector('.gsi-item-row[data-id="'+id+'"]');
				if (row) { row.style.opacity='0'; row.style.transition='opacity .3s'; setTimeout(function(){ row.remove(); },300); }
				gsiToast(LANG.lang_js_Item_Deleted,'ok');
			} else gsiToast(LANG.lang_js_Delete_Failed,'err');
		});
	});
}

// ─────────────────────────────────────────────────────────────────────────────
// ITEM MODAL
// ─────────────────────────────────────────────────────────────────────────────
var _gsiPages   = null;
var _uploadSort = null;

function gsiItemModalOpen(itemId, groupId, groupLayout, enablePrice) {
	var body = document.getElementById('gsi-item-modal-body');
	document.getElementById('gsi-item-modal-title').textContent = itemId ? LANG.lang_js_Edit_Item : LANG.lang_js_Add_Item;
	body.innerHTML = '<div class="gsi-loading">'+LANG.lang_js_Loading+'</div>';
	document.getElementById('gsi-item-modal-bg').style.display = 'flex';

	var loadPages = _gsiPages
		? Promise.resolve(_gsiPages)
		: fetch(GSI_AJAX+'get_pages').then(function(r){ return r.json(); }).then(function(d){ _gsiPages=d.pages||{}; return _gsiPages; });

	var loadItem = itemId
		? fetch(GSI_AJAX+'get_item&gsi_id='+itemId).then(function(r){ return r.json(); })
		: Promise.resolve({ok:true,item:null});

	Promise.all([loadPages, loadItem]).then(function(results) {
		var pages	= results[0];
		var itemData = results[1];
		body.innerHTML = gsiItemForm(itemData.item, groupId, groupLayout, pages, !!enablePrice);
		gsiInitItemForm(itemData.item);
	});
}

function gsiItemModalClose() {
	document.getElementById('gsi-item-modal-bg').style.display = 'none';
}

function gsiEsc(str) {
	return String(str==null?'':str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function gsiItemForm(item, groupId, groupLayout, pages, enablePrice) {
	var v		 = item || {};
	var linkType  = v.link_type  || 'none';
	var linkPage  = v.link_page  || '';
	var linkUrl   = v.link_url   || '';
	var linkLabel = v.link_label || '';
	var isSpecial = v.is_special ? 'checked' : '';
	var specialText = v.special_text || '';
	var itemSide  = v.image_side || '';

	var priceHtml = '';
	if (enablePrice) {
		priceHtml = '<div class="gsi-form-row-2">'
			+'<div class="gsi-field"><label>'+LANG.lang_js_Price+' <span class="gsi-field-hint">'+LANG.lang_js_Price_Hint+'</span></label>'
			+'<input type="text" id="gsi-item-price" value="'+gsiEsc(v.price||'')+'" placeholder="'+LANG.lang_js_Price_Ph+'"></div>'
			+'<div class="gsi-field"><label>'+LANG.lang_js_New_Price+' <span class="gsi-field-hint">'+LANG.lang_js_New_Price_Hint+'</span></label>'
			+'<input type="text" id="gsi-item-new-price" value="'+gsiEsc(v.new_price||'')+'" placeholder="'+LANG.lang_js_New_Price_Ph+'"></div>'
			+'</div>';
	}

	var pageOptions = '<option value="">— Select a page —</option>';
	Object.entries(pages).forEach(function(entry) {
		var slug  = entry[0];
		var title = entry[1];
		var depth  = (slug.match(/\//g)||[]).length;
		var prefix = '\u00a0\u00a0'.repeat(depth);
		pageOptions += '<option value="'+gsiEsc(slug)+'"'+(linkPage===slug?' selected':'')+'>'+prefix+gsiEsc(title)+'</option>';
	});

	var imageCards = (v.images||[]).map(function(img) {
		return '<div class="gsi-img-card" data-img-id="'+img.id+'">' +
			'<img src="'+gsiEsc(img.thumb||img.url)+'" alt="">' +
			'<input type="text" class="gsi-img-title-input" value="'+gsiEsc(img.title||'')+'" placeholder="'+LANG.lang_js_Image_Title+'" data-img-id="'+img.id+'" onchange="gsiUpdateImageTitle('+img.id+', this.value)">' +
			'<button class="gsi-img-del" onclick="gsiDeleteImage('+img.id+',this)" title="'+LANG.lang_js_Remove+'">\u2715</button>' +
			'</div>';
	}).join('');

	var imgSideHtml = '';
	if (groupLayout === 'full') {
		imgSideHtml = '<div class="gsi-field"><label>'+LANG.lang_js_Image_Pos+' <span class="gsi-field-hint">'+LANG.lang_js_Image_Pos_Hint+'</span></label>'
			+'<div class="gsi-radio-row">'
			+'<label class="gsi-radio-opt'+(itemSide===''?' active':'')+'"><input type="radio" name="gsi_item_side" value="" '+(itemSide===''?'checked':'')+'>'+LANG.lang_js_Use_Group_Default+'</label>'
			+'<label class="gsi-radio-opt'+(itemSide==='left'?' active':'')+'"><input type="radio" name="gsi_item_side" value="left" '+(itemSide==='left'?'checked':'')+'><svg width="40" height="22" viewBox="0 0 40 22"><rect x=".5" y=".5" width="39" height="21" rx="2.5" fill="#f8faff" stroke="#c7d7fb" stroke-width="1"/><rect x="2" y="2" width="14" height="18" rx="1.5" fill="#c7d7fb"/><rect x="18" y="4" width="19" height="4" rx="1" fill="#2764e7" opacity=".6"/></svg>'+LANG.lang_js_Image_Left+'</label>'
			+'<label class="gsi-radio-opt'+(itemSide==='right'?' active':'')+'"><input type="radio" name="gsi_item_side" value="right" '+(itemSide==='right'?'checked':'')+'><svg width="40" height="22" viewBox="0 0 40 22"><rect x=".5" y=".5" width="39" height="21" rx="2.5" fill="#f8faff" stroke="#c7d7fb" stroke-width="1"/><rect x="24" y="2" width="14" height="18" rx="1.5" fill="#c7d7fb"/><rect x="3" y="4" width="19" height="4" rx="1" fill="#2764e7" opacity=".6"/></svg>'+LANG.lang_js_Image_Right+'</label>'
			+'</div></div>';
	}

	// Small "insert default content" icon
	function gsiDefaultBtn(which) {
		var title = LANG.lang_js_Insert_Default || 'Insert default content';
		return ' <button type="button" class="gsi-insert-default-btn" onclick="gsiInsertDefaultContent(\''+which+'\')" title="'+title+'">'
			+'<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>'
			+'</button>';
	}
	var descDefaultBtn	   = GSI_DEFAULT_DESC	   ? gsiDefaultBtn('desc')  : '';
	var modalDescDefaultBtn = GSI_DEFAULT_MODAL_DESC ? gsiDefaultBtn('modal') : '';

	return '<div class="gsi-item-form" data-item-id="'+(v.id||0)+'" data-group-id="'+groupId+'" data-group-layout="'+groupLayout+'">'
		+'<div class="gsi-modal-form-grid">'
		+'<div class="gsi-field"><label>Title <span class="gsi-req">*</span></label><input type="text" id="gsi-item-title" value="'+gsiEsc(v.title||'')+'" placeholder="'+LANG.lang_js_Item_Title_Ph+'" autofocus></div>'
		+'<div class="gsi-field gsi-field-check" style="padding-top:1.6rem">'
		+'<label class="gsi-check-label"><input type="checkbox" id="gsi-item-special" '+isSpecial+'> '+LANG.lang_js_Mark_Special+' <span class="gsi-field-hint">'+LANG.lang_js_Special_Hint+'</span></label>'
		+'<div id="gsi-item-special-text-wrap" style="margin-top:.4rem;'+(v.is_special?'':'display:none;')+'">'
		+'<input type="text" id="gsi-item-special-text" value="'+gsiEsc(specialText)+'" placeholder="'+gsiEsc(GSI_DEFAULT_SPECIAL_TEXT)+'" style="font-size:0.85rem;padding:0.35rem 0.5rem;width:100%;box-sizing:border-box;">'
		+'</div>'
		+'</div>'
		+'</div>'
		+'<div class="gsi-field gsi-desc-wrap">'
		+'<label>'+LANG.lang_js_Description+descDefaultBtn+'</label>'
		+'<textarea id="gsi-item-desc" class="gsi-autumnnote-editor">'+gsiEsc(v.description||'')+'</textarea>'
		+'</div>'
		+priceHtml
		+'<div class="gsi-field"><label>Link</label>'
		+'<div class="gsi-link-type-tabs">'
		+'<button type="button" class="gsi-link-tab '+(linkType==='none'?'active':'')+'" data-type="none" onclick="gsiLinkTab(\'none\')">'+LANG.lang_js_No_Link+'</button>'
		+'<button type="button" class="gsi-link-tab '+(linkType==='internal'?'active':'')+'" data-type="internal" onclick="gsiLinkTab(\'internal\')">'+LANG.lang_js_Internal_Page+'</button>'
		+'<button type="button" class="gsi-link-tab '+(linkType==='external'?'active':'')+'" data-type="external" onclick="gsiLinkTab(\'external\')">'+LANG.lang_js_External_URL+'</button>'
		+'<button type="button" class="gsi-link-tab '+(linkType==='modal'?'active':'')+'" data-type="modal" onclick="gsiLinkTab(\'modal\')">'+LANG.lang_js_Modal+'</button>'
		+'</div>'
		+'<input type="hidden" id="gsi-link-type-val" value="'+linkType+'">'
		+'<div id="gsi-link-internal" style="display:'+(linkType==='internal'?'':'none')+'" class="gsi-link-panel"><select id="gsi-link-page">'+pageOptions+'</select></div>'
		+'<div id="gsi-link-external" style="display:'+(linkType==='external'?'':'none')+'" class="gsi-link-panel"><input type="url" id="gsi-link-url" value="'+gsiEsc(linkUrl)+'" placeholder="https://example.com"></div>'
		+'<div id="gsi-link-label-wrap" style="display:'+(linkType!=='none'?'':'none')+'" class="gsi-link-panel">'
		+'<label style="display:block;font-size:.8rem;font-weight:600;color:#6b7280;margin:.75rem 0 .3rem">'+LANG.lang_js_Link_Label+'</label>'
		+'<input type="text" id="gsi-link-label" value="'+gsiEsc(linkLabel)+'" placeholder="'+LANG.lang_js_Link_Placeholder+'"></div>'
		+'<div id="gsi-link-modal" style="display:'+(linkType==='modal'?'':'none')+'" class="gsi-link-panel">'
		+'<div class="gsi-field gsi-modal-desc-wrap">'
		+'<label>'+LANG.lang_js_Modal_Description+modalDescDefaultBtn+' <span class="gsi-field-hint">'+LANG.lang_js_Modal_Description_Hint+'</span></label>'
		+'<textarea id="gsi-item-modal-desc" class="gsi-autumnnote-editor">'+gsiEsc(v.modal_description||'')+'</textarea>'
		+'</div>'
		+'</div>'
		+'</div>'
		+imgSideHtml
		+'<div class="gsi-field"><label>'+LANG.lang_js_Images+' <span class="gsi-field-hint">'+LANG.lang_js_Images_Hint+'</span></label>'
		+'<div class="gsi-images-grid" id="gsi-images-grid">'+imageCards+'</div>'
		+'<button type="button" class="gsi-add-image-btn" onclick="gsiFbOpen()">'
		+'<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>'
		+LANG.lang_js_Add_Images+'</button>'
		+'<div class="gsi-upload-progress" id="gsi-upload-progress" style="display:none"></div>'
		+'</div>'
		+'<div class="gsi-modal-footer">'
		+'<button class="btn btn-ghost" onclick="gsiItemModalClose()">'+LANG.lang_js_Cancel+'</button>'
		+'<button class="btn btn-save" id="gsi-save-item-btn" onclick="gsiSaveItem()">'+LANG.lang_js_Save_Item+'</button>'
		+'</div>'
		+'</div>';
}

// ── Custom toolbar buttons ───────────────────────────────────────────────────────
var _gsiCustomButtonsRegistered = false;
function gsiRegisterCustomButtons(lib) {
	if (_gsiCustomButtonsRegistered || !lib || typeof lib.registerButton !== 'function') return;
	lib.registerButton({
		name: 'removeFormatBtn',
		icon: 'eraser',          // FA icon name; falls back to built-in SVG
		tooltip: 'Remove Format',
		action: function(ctx) {
			ctx.focus();
			document.execCommand('removeFormat', false, null);
		},
	});
	_gsiCustomButtonsRegistered = true;
}

// Custom-registered buttons SVG fallback
function gsiApplyCustomButtonIcon(wrapperEl) {
	if (!wrapperEl) return;
	var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M21 12.41c.78-.78.78-2.05 0-2.83l-5.59-5.59c-.78-.78-2.05-.78-2.83 0L3 13.59c-.78.78-.78 2.05 0 2.83l4.29 4.29c.19.19.44.29.71.29h14v-2h-7.59zm-7-7L19.59 11L17 13.59L11.41 8zM8.41 19l-4-4L10 9.41L15.59 15l-4 4H8.42Z"/></svg>';
	var btn = wrapperEl.querySelector('[aria-label="Remove Format"], [title="Remove Format"]');
	if (btn) btn.innerHTML = svg;
}

// ── Auto-grow the code-view textarea as the user types ──────────────────────────
function gsiAutoGrowCodeview(wrapperEl) {
	if (!wrapperEl || typeof MutationObserver === 'undefined') return;

	function grow(el) {
		el.style.height = 'auto';           // let it shrink back down first
		el.style.height = el.scrollHeight + 'px';
	}

	var observer = new MutationObserver(function(mutations) {
		mutations.forEach(function(m) {
			Array.prototype.forEach.call(m.addedNodes || [], function(node) {
				if (node.nodeType === 1 && node.matches && node.matches('.an-codeview')) {
					grow(node);
					node.addEventListener('input', function() { grow(node); });
				}
			});
		});
	});
	observer.observe(wrapperEl, { childList: true, subtree: true });
}

function gsiInitItemForm(item) {
	var lib = window.AutumnNote || window.autumnnote || {};
	var Ctor = lib.default || lib;
	// AutumnNote.buttons 
	var B = lib.buttons || {};
	gsiRegisterCustomButtons(lib);

	// Strip any button name that didn't resolve
	function cleanToolbar(groups) {
		return groups
			.map(function(group) { return group.filter(Boolean); })
			.filter(function(group) { return group.length; });
	}

	// Description toolbar
	var descToolbar = cleanToolbar([
		[B.undoBtn, B.redoBtn],
		[B.boldBtn, B.italicBtn, B.underlineBtn, B.strikeBtn],
		[B.superscriptBtn, B.subscriptBtn],
		[B.foreColorBtn, B.backColorBtn],
		['removeFormatBtn'],
		[B.alignLeftBtn, B.alignCenterBtn, B.alignRightBtn, B.alignJustifyBtn],
		[B.ulBtn, B.olBtn, B.checklistBtn, B.indentBtn, B.outdentBtn],
		[B.linkBtn, B.videoBtn],
		[B.hrBtn, B.emojiBtn],
		[B.codeviewBtn],
	]);

	// Modal description toolbar
	var modalDescToolbar = cleanToolbar([
		[B.paragraphStyleBtn],
		[B.undoBtn, B.redoBtn],
		[B.boldBtn, B.italicBtn, B.underlineBtn, B.strikeBtn],
		[B.superscriptBtn, B.subscriptBtn],
		[B.foreColorBtn, B.backColorBtn],
		['removeFormatBtn'],
		[B.alignLeftBtn, B.alignCenterBtn, B.alignRightBtn, B.alignJustifyBtn],
		[B.ulBtn, B.olBtn, B.checklistBtn, B.indentBtn, B.outdentBtn],
		[B.linkBtn, B.videoBtn],
		[B.hrBtn, B.emojiBtn],
		[B.codeviewBtn],
	]);

	function mountAutumnNote(targetEl, toolbar) {
		if (!targetEl || !Ctor) return null;
		var opts = toolbar && toolbar.length ? { toolbar: toolbar } : {};
		var inst = null;
		try {
			if (typeof Ctor.create === 'function') {
				inst = Ctor.create(targetEl, opts);
			} else if (typeof lib.create === 'function') {
				inst = lib.create(targetEl, opts);
			} else if (typeof Ctor === 'function') {
				try { inst = new Ctor(targetEl, opts); } catch(e) { inst = Ctor(targetEl, opts); }
			}
		} catch(err) {
			console.error('AutumnNote failed to mount:', err);
		}

		if (inst) {
			targetEl.style.setProperty('display', 'none', 'important');
		}
		return inst;
	}

	// Mount each field with its own toolbar
	var descEl = document.getElementById('gsi-item-desc');
	if (descEl) {
		descEl._autumnNoteInstance = mountAutumnNote(descEl, descToolbar);
		gsiAutoGrowCodeview(descEl.closest('.gsi-desc-wrap'));
		gsiApplyCustomButtonIcon(descEl.closest('.gsi-desc-wrap'));
	}

	var modalDescEl = document.getElementById('gsi-item-modal-desc');
	if (modalDescEl) {
		modalDescEl._autumnNoteInstance = mountAutumnNote(modalDescEl, modalDescToolbar);
		gsiAutoGrowCodeview(modalDescEl.closest('.gsi-modal-desc-wrap'));
		gsiApplyCustomButtonIcon(modalDescEl.closest('.gsi-modal-desc-wrap'));
	}

	// Toggle special text field visibility
	var specialCheckbox = document.getElementById('gsi-item-special');
	var specialTextWrap = document.getElementById('gsi-item-special-text-wrap');
	if (specialCheckbox && specialTextWrap) {
		specialCheckbox.addEventListener('change', function() {
			specialTextWrap.style.display = this.checked ? '' : 'none';
			if (this.checked) {
				var txtInput = document.getElementById('gsi-item-special-text');
				if (txtInput) txtInput.focus();
			}
		});
	}

	var grid = document.getElementById('gsi-images-grid');
	if (grid) gsiInitImageSort(grid);

	document.querySelectorAll('.gsi-item-form .gsi-radio-opt input[name="gsi_item_side"]').forEach(function(r) {
		r.addEventListener('change', function() {
			document.querySelectorAll('.gsi-item-form .gsi-radio-opt').forEach(function(el){ el.classList.remove('active'); });
			this.closest('.gsi-radio-opt').classList.add('active');
		});
	});
}

function gsiInitImageSort(grid) {
	if (_uploadSort) { try { _uploadSort.destroy(); } catch(e){} }
	if (typeof Sortable === 'undefined') return;
	_uploadSort = Sortable.create(grid, {
		animation: 150, ghostClass: 'gsi-drag-ghost',
		onEnd: function() {
			var order = Array.from(grid.querySelectorAll('.gsi-img-card')).map(function(el){ return el.dataset.imgId; });
			fetch(GSI_AJAX+'reorder_images',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'order='+encodeURIComponent(JSON.stringify(order))});
		}
	});
}

function gsiLinkTab(type) {
	document.querySelectorAll('.gsi-link-tab').forEach(function(b){ b.classList.toggle('active', b.dataset.type===type); });
	document.getElementById('gsi-link-type-val').value		   = type;
	document.getElementById('gsi-link-internal').style.display   = type==='internal' ? '' : 'none';
	document.getElementById('gsi-link-external').style.display   = type==='external' ? '' : 'none';
	document.getElementById('gsi-link-modal').style.display	   = type==='modal'	? '' : 'none';
	document.getElementById('gsi-link-label-wrap').style.display = type!=='none' ? '' : 'none';
}

function gsiDeleteImage(id, btn) {
	btn.disabled = true;
	fetch(GSI_AJAX+'delete_image',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'id='+id})
	.then(function(r){ return r.json(); }).then(function(d) {
		if (d.ok) {
			var c = btn.closest('.gsi-img-card');
			c.style.opacity='0'; c.style.transition='opacity .2s';
			setTimeout(function(){ c.remove(); },200);
		} else {
			btn.disabled=false;
			gsiToast(LANG.lang_js_Delete_Failed,'err');
		}
	});
}

// ── Update image title ─────────────────────────────────────────────────────────
function gsiUpdateImageTitle(id, title) {
	fetch(GSI_AJAX + 'update_image_title', {
		method: 'POST',
		headers: {'Content-Type': 'application/x-www-form-urlencoded'},
		body: 'id=' + id + '&title=' + encodeURIComponent(title)
	})
	.then(function(r){ return r.json(); })
	.then(function(d) {
		if (d.ok) {
			// Success - no need to notify user
		} else {
			gsiToast(LANG.lang_js_Update_Failed || 'Failed to update title', 'err');
		}
	});
}

function gsiGetEditorContent(el) {
    if (!el) return '';
    var inst = el._autumnNoteInstance;
    var parent = el.closest('.gsi-field') || el.parentElement;

    if (parent) {
        // 1. Check if the editor is currently toggled into Code/Source view
        var isCodeView = parent.querySelector('.codeview, .source, [class*="codeview"], [class*="source"]') !== null
            || (inst && (inst.isCodeView || inst.isSourceView));

        if (isCodeView) {
            // In code view, extract directly from the source textarea or pre tag
            var codeEl = parent.querySelector('textarea:not(#gsi-item-desc):not(#gsi-item-modal-desc), pre, .an-source');
            if (codeEl) {
                return codeEl.value || codeEl.textContent || '';
            }
        }
    }

    // 2. Standard WYSIWYG extraction
    if (inst) {
        if (typeof inst.getContent === 'function') return inst.getContent();
        if (typeof inst.getHTML === 'function') return inst.getHTML();
        if (typeof inst.value !== 'undefined') return inst.value;
    }

    if (parent) {
        var editable = parent.querySelector('[contenteditable="true"]');
        if (editable) return editable.innerHTML;
    }

    return el.value || el.innerHTML || '';
}

// ── Insert a group's default content into an item's Description / Modal ────────
function gsiInsertDefaultContent(which) {
	var el   = document.getElementById(which === 'modal' ? 'gsi-item-modal-desc' : 'gsi-item-desc');
	var html = which === 'modal' ? GSI_DEFAULT_MODAL_DESC : GSI_DEFAULT_DESC;
	if (!el || !html) return;
	var inst = el._autumnNoteInstance;
	if (inst && typeof inst.insertHTML === 'function') {
		if (typeof inst.focus === 'function') inst.focus();
		inst.insertHTML(html);
	} else {
		// Fallback for a plain textarea, e.g. if AutumnNote failed to mount
		el.value = (el.value ? el.value + '\n' : '') + html;
	}
}

function gsiSaveItem() {
	var form	  = document.querySelector('.gsi-item-form');
	var itemId	= parseInt(form.dataset.itemId)  || 0;
	var groupId   = parseInt(form.dataset.groupId) || 0;
	var title	 = document.getElementById('gsi-item-title').value.trim();
	var desc	  = gsiGetEditorContent(document.getElementById('gsi-item-desc')).trim();
	var modalDesc = gsiGetEditorContent(document.getElementById('gsi-item-modal-desc')).trim();

	var linkType  = document.getElementById('gsi-link-type-val').value || 'none';
	var linkPageEl = document.getElementById('gsi-link-page');
	var linkUrlEl  = document.getElementById('gsi-link-url');
	var linkLblEl  = document.getElementById('gsi-link-label');
	var linkPage  = linkPageEl ? linkPageEl.value : '';
	var linkUrl   = linkUrlEl  ? linkUrlEl.value  : '';
	var linkLabel = linkLblEl  ? linkLblEl.value  : '';
	var specialEl = document.getElementById('gsi-item-special');
	var isSpecial = specialEl && specialEl.checked ? 1 : 0;
	var specialTextEl = document.getElementById('gsi-item-special-text');
	var specialText = specialTextEl ? specialTextEl.value.trim() : '';
	var sideEl	= document.querySelector('.gsi-item-form input[name="gsi_item_side"]:checked');
	var imageSide = sideEl ? sideEl.value : '';
	if (!title) { gsiToast(LANG.lang_js_Title_Req, 'err'); return; }
	var btn = document.getElementById('gsi-save-item-btn');
	btn.disabled = true; btn.textContent = LANG.lang_js_Saving;
	var params = {
		id:itemId, group_id:groupId, title:title, description:desc,
		link_type:linkType, link_page:linkPage, link_url:linkUrl,
		link_label:linkLabel, modal_description:modalDesc, is_special:isSpecial, 
		special_text:specialText, image_side:imageSide
	};
	var priceEl	= document.getElementById('gsi-item-price');
	var newPriceEl = document.getElementById('gsi-item-new-price');
	if (priceEl)	params.price	 = priceEl.value.trim();
	if (newPriceEl) params.new_price = newPriceEl.value.trim();
	fetch(GSI_AJAX+'save_item', {method:'POST', body: new URLSearchParams(params)})
	.then(function(r){ return r.json(); }).then(function(d) {
		btn.disabled = false;
		if (d.ok) {
			if (!itemId) {
				form.dataset.itemId = d.id;
				btn.textContent = LANG.lang_js_Save_Item;
				gsiToast(LANG.lang_js_Item_Saved_Images, 'ok');
				document.getElementById('gsi-item-modal-title').textContent = LANG.lang_js_Edit_Item;
				var footer = form.querySelector('.gsi-modal-footer');
				var doneBtn = footer.querySelector('.gsi-done-btn');
				if (!doneBtn) {
					doneBtn = document.createElement('button');
					doneBtn.className = 'btn btn-ghost gsi-done-btn';
					doneBtn.textContent = LANG.lang_js_Done;
					doneBtn.onclick = function() { gsiItemModalClose(); setTimeout(function(){ location.reload(); }, 300); };
					footer.insertBefore(doneBtn, footer.querySelector('.btn-primary'));
				}
			} else {
				gsiToast(LANG.lang_js_Item_Saved,'ok');
				gsiItemModalClose();
				setTimeout(function(){ location.reload(); },450);
			}
		} else {
			btn.textContent = LANG.lang_js_Save_Item;
			gsiToast(d.msg||LANG.lang_js_Save_Failed,'err');
		}
	});
}

// ─────────────────────────────────────────────────────────────────────────────
// FILE BROWSER
// ─────────────────────────────────────────────────────────────────────────────
var _fbImages = [];
var _fbFolder = '';

function gsiFbOpen() {
	var form   = document.querySelector('.gsi-item-form');
	var itemId = parseInt(form ? form.dataset.itemId : '0');
	if (!itemId) { gsiToast(LANG.lang_js_Save_First, 'err'); return; }
	_fbFolder = '';
	document.getElementById('gsi-filebrowser-bg').style.display = 'flex';
	document.querySelectorAll('.gsi-fb-tab').forEach(function(b,i){ b.classList.toggle('active',i===0); });
	document.getElementById('gsi-fb-browse').style.display = '';
	document.getElementById('gsi-fb-upload').style.display = 'none';
	var s = document.getElementById('gsi-fb-search');
	if (s) s.value = '';
	gsiFbLoadImages();
}

function gsiFbClose() {
	document.getElementById('gsi-filebrowser-bg').style.display = 'none';
}

function gsiFbTab(tab, btn) {
	document.querySelectorAll('.gsi-fb-tab').forEach(function(b){ b.classList.remove('active'); });
	btn.classList.add('active');
	document.getElementById('gsi-fb-browse').style.display = tab==='browse' ? '' : 'none';
	document.getElementById('gsi-fb-upload').style.display = tab==='upload' ? '' : 'none';
}

function gsiFbLoadImages(force) {
	var grid = document.getElementById('gsi-fb-grid');
	if (_fbImages.length && !force) { gsiFbRenderGrid(); return; }
	grid.innerHTML = '<div class="gsi-loading">'+LANG.lang_js_Loading_Images+'</div>';
	fetch(GSI_AJAX+'get_upload_images').then(function(r){ return r.json(); }).then(function(d){
		_fbImages = d.images || [];
		gsiFbRenderGrid();
	});
}

function gsiFbRenderGrid() {
	var grid   = document.getElementById('gsi-fb-grid');
	var crumb  = document.getElementById('gsi-fb-crumb');
	var filter = (document.getElementById('gsi-fb-search') ? document.getElementById('gsi-fb-search').value : '').toLowerCase().trim();

	var images, folders;
	if (filter) {
		images  = _fbImages.filter(function(img){ return img.filename.toLowerCase().includes(filter); });
		folders = [];
	} else {
		var seenFolders = {};
		folders = [];
		images  = [];
		_fbImages.forEach(function(img) {
			if (_fbFolder && !img.filename.startsWith(_fbFolder + '/')) return;
			var rel   = _fbFolder ? img.filename.slice(_fbFolder.length + 1) : img.filename;
			var parts = rel.split('/');
			if (parts.length > 1) {
				var sub = (_fbFolder ? _fbFolder + '/' : '') + parts[0];
				if (!seenFolders[sub]) { seenFolders[sub] = true; folders.push(parts[0]); }
			} else {
				images.push(img);
			}
		});
	}

	if (crumb) {
		var html = '<svg style="vertical-align:middle;" width="16" height="16" viewBox="0 0 24 24" fill="#f59e0b"><path d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"></path></svg> <span class="gsi-fb-crumb-item'+ (_fbFolder===''?' active':'')+'" onclick="gsiFbNav(\'\')">uploads</span>';
		if (_fbFolder) {
			var parts = _fbFolder.split('/');
			var built = '';
			parts.forEach(function(p, i) {
				built = built ? built+'/'+p : p;
				var snap = built;
				html += ' / <span class="gsi-fb-crumb-item'+(i===parts.length-1?' active':'')+'" onclick="gsiFbNav(\''+snap+'\')">'+gsiEsc(p)+'</span>';
			});
		}
		crumb.innerHTML = html;
	}

	if (!folders.length && !images.length) {
		grid.innerHTML = '<p class="gsi-fb-empty">'+LANG.lang_js_No_Images+'</p>'; return;
	}

	var html = '';
	folders.sort().forEach(function(f) {
		var fullPath = (_fbFolder ? _fbFolder+'/' : '') + f;
		var count = _fbImages.filter(function(img){ return img.filename.startsWith(fullPath+'/'); }).length;
		html += '<div class="gsi-fb-folder" onclick="gsiFbNav(\''+gsiEsc(fullPath)+'\')">'
			+'<svg width="32" height="32" viewBox="0 0 24 24" fill="#f59e0b"><path d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/></svg>'
			+'<span class="gsi-fb-name">'+gsiEsc(f)+'</span>'
			+'<span class="gsi-fb-folder-count">'+count+'</span>'
			+'</div>';
	});
	images.forEach(function(img) {
		html += '<div class="gsi-fb-img" onclick="gsiFbSelect(\''+gsiEsc(img.filename)+'\',\''+gsiEsc(img.url)+'\')" title="'+gsiEsc(img.filename)+'">'
			+'<img src="'+gsiEsc(img.thumb||img.url)+'" alt="'+gsiEsc(img.basename)+'" loading="lazy">'
			+'<span class="gsi-fb-name">'+gsiEsc(img.basename)+'</span>'
			+'</div>';
	});
	grid.innerHTML = html;
}

function gsiFbNav(folder) {
	_fbFolder = folder;
	var s = document.getElementById('gsi-fb-search');
	if (s) s.value = '';
	gsiFbRenderGrid();
}

function gsiFbFilter() {
	gsiFbRenderGrid();
}

function gsiFbSelect(filename, url) {
	var form   = document.querySelector('.gsi-item-form');
	var itemId = parseInt(form ? form.dataset.itemId : '0');
	if (!itemId) { gsiToast(LANG.lang_js_No_Item_ID, 'err'); return; }
	fetch(GSI_AJAX+'add_image',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'item_id='+itemId+'&filename='+encodeURIComponent(filename)})
	.then(function(r){ return r.json(); }).then(function(d) {
		if (d.ok) {
			var grid = document.getElementById('gsi-images-grid');
			grid.insertAdjacentHTML('beforeend',
				'<div class="gsi-img-card" data-img-id="'+d.id+'">' +
				'<img src="'+gsiEsc(d.thumb||d.url)+'" alt="">' +
				'<input type="text" class="gsi-img-title-input" value="" placeholder="'+LANG.lang_js_Image_Title+'" data-img-id="'+d.id+'" onchange="gsiUpdateImageTitle('+d.id+', this.value)">' +
				'<button class="gsi-img-del" onclick="gsiDeleteImage('+d.id+',this)" title="'+LANG.lang_js_Remove+'">\u2715</button>' +
				'</div>'
			);
			gsiInitImageSort(grid);
			gsiToast(LANG.lang_js_Image_Added,'ok');
			gsiFbClose();
		} else gsiToast(d.msg||LANG.lang_js_Add_Failed,'err');
	});
}

function gsiFbUpload(files) {
	var form   = document.querySelector('.gsi-item-form');
	var itemId = parseInt(form ? form.dataset.itemId : '0');
	if (!itemId) { gsiToast(LANG.lang_js_Save_Upload_First, 'err'); return; }
	var prog = document.getElementById('gsi-fb-upload-progress');
	var arr  = Array.from(files);
	var done = 0;
	prog.style.display=''; prog.textContent=LANG.lang_js_Uploading+' 0 / '+arr.length+'\u2026';
	arr.forEach(function(file) {
		var fd = new FormData(); fd.append('item_id',itemId); fd.append('folder',_fbFolder); fd.append('image',file);
		fetch(GSI_AJAX+'upload_image',{method:'POST',body:fd}).then(function(r){ return r.json(); }).then(function(d) {
			done++;
			prog.textContent=LANG.lang_js_Uploading+' '+done+' / '+arr.length+'\u2026';
			if (d.ok) {
				_fbImages = [];
				var grid = document.getElementById('gsi-images-grid');
				if (grid) {
					grid.insertAdjacentHTML('beforeend',
						'<div class="gsi-img-card" data-img-id="'+d.id+'">' +
						'<img src="'+gsiEsc(d.thumb||d.url)+'" alt="">' +
						'<input type="text" class="gsi-img-title-input" value="" placeholder="'+LANG.lang_js_Image_Title+'" data-img-id="'+d.id+'" onchange="gsiUpdateImageTitle('+d.id+', this.value)">' +
						'<button class="gsi-img-del" onclick="gsiDeleteImage('+d.id+',this)" title="'+LANG.lang_js_Remove+'">\u2715</button>' +
						'</div>'
					);
					gsiInitImageSort(grid);
				}
				gsiToast(file.name,'ok');
			} else gsiToast(d.msg||file.name,'err');
			if (done===arr.length) {
				prog.style.display='none';
				var inp = document.getElementById('gsi-fb-file-input');
				if (inp) inp.value='';
			}
		});
	});
}

function gsiToggleAccordion(id) {
	document.getElementById(id).classList.toggle('open');
}