// Read PHP-generated values from data attributes (avoids GS script-tag stripping)
var _appData	   = document.getElementById('gsi-app-data');
var GSI_AJAX	   = _appData ? _appData.dataset.ajax : '?id=gs_items&gsi_action=';
var GSI_GROUP_ID   = _appData && _appData.dataset.groupId !== '' ? parseInt(_appData.dataset.groupId) : null;
var GSI_GROUP_LAYOUT = _appData ? _appData.dataset.groupLayout : 'half';
var GSI_GROUP_ENABLE_PRICE = _appData ? parseInt(_appData.dataset.groupEnablePrice || '0') : 0;
var GSI_UPLOAD_URL = _appData ? _appData.dataset.uploadUrl : '';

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
	if (!name) { gsiToast(LANG.lang_js_Group_Name_Req, 'err'); return; }
	var btn = document.getElementById('gsi-save-group-btn');
	btn.disabled = true; btn.textContent = LANG.lang_js_Saving;
	fetch(GSI_AJAX + 'save_group', {method:'POST', body: new URLSearchParams({id: GSI_GROUP_ID||0, name: name, description: desc, layout: layout, image_side: image_side, enable_price: enable_price, custom_css: custom_css})})
	.then(function(r){ return r.json(); }).then(function(d) {
		btn.disabled = false;
		btn.textContent = LANG.lang_js_Save_Changes;
		if (d.ok) {
			gsiToast(LANG.lang_js_Group_Saved, 'ok');
			GSI_GROUP_ENABLE_PRICE = enable_price;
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
			'<img src="'+gsiEsc(img.url)+'" alt="">' +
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

	return '<div class="gsi-item-form" data-item-id="'+(v.id||0)+'" data-group-id="'+groupId+'" data-group-layout="'+groupLayout+'">'
		+'<div class="gsi-modal-form-grid">'
		+'<div class="gsi-field"><label>Title <span class="gsi-req">*</span></label><input type="text" id="gsi-item-title" value="'+gsiEsc(v.title||'')+'" placeholder="'+LANG.lang_js_Item_Title_Ph+'" autofocus></div>'
		+'<div class="gsi-field gsi-field-check" style="padding-top:1.6rem"><label class="gsi-check-label"><input type="checkbox" id="gsi-item-special" '+isSpecial+'> '+LANG.lang_js_Mark_Special+'</label>'
		+'<p class="gsi-field-hint" style="margin:.3rem 0 0 1.5rem">'+LANG.lang_js_Special_Hint+'</p></div>'
		+'</div>'
		+'<div class="gsi-field">'
		+'<div class="gsi-source-toggle-wrap">'
		+'<label style="margin:0">'+LANG.lang_js_Description+'</label>'
		+'<button type="button" class="gsi-source-toggle" onclick="gsiToggleSource(this, \'gsi-item-desc\', \'gsi-item-desc-source\')" title="Toggle HTML source editing">'
		+'&lt;/&gt;'
		+'</button>'
		+'</div>'
		+'<div id="gsi-item-desc" class="gsi-tiny-editor" data-tiny-editor data-formatblock="no" data-fontname="no">'+( v.description||'')+'</div>'
		+'<textarea id="gsi-item-desc-source" class="gsi-editor-source" style="display:none;width:100%;min-height:150px;font-family:monospace;font-size:0.85rem;padding:0.75rem;border:1px solid #d1d5db;border-radius:4px;background:#fafafa;color:#1f2937;resize:vertical;box-sizing:border-box;">'+( v.description||'')+'</textarea>'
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
		+'<div class="gsi-source-toggle-wrap">'
		+'<label style="margin:0">'+LANG.lang_js_Modal_Description+' <span class="gsi-field-hint">'+LANG.lang_js_Modal_Description_Hint+'</span></label>'
		+'<button type="button" class="gsi-source-toggle" onclick="gsiToggleSource(this, \'gsi-item-modal-desc\', \'gsi-item-modal-desc-source\')" title="Toggle HTML source editing">'
		+'&lt;/&gt;'
		+'</button>'
		+'</div>'
		+'<div id="gsi-item-modal-desc" class="gsi-tiny-editor" data-tiny-editor data-formatblock="no" data-fontname="no">'+( v.modal_description||'')+'</div>'
		+'<textarea id="gsi-item-modal-desc-source" class="gsi-editor-source" style="display:none;width:100%;min-height:150px;font-family:monospace;font-size:0.85rem;padding:0.75rem;border:1px solid #d1d5db;border-radius:4px;background:#fafafa;color:#1f2937;resize:vertical;box-sizing:border-box;">'+( v.modal_description||'')+'</textarea>'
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

function gsiInitItemForm(item) {
	// Initialize Tiny-Editor
	if (window.__tinyEditor) {
		var descEl = document.getElementById('gsi-item-desc');
		if (descEl) {
			window.__tinyEditor.transformToEditor(descEl);
			if (window.__tinyEditor._instances) {
				var instance = window.__tinyEditor._instances.find(function(inst) {
					return inst.element === descEl;
				});
				if (instance) descEl._tinyEditorInstance = instance;
			}
		}

		var modalDescEl = document.getElementById('gsi-item-modal-desc');
		if (modalDescEl) {
			window.__tinyEditor.transformToEditor(modalDescEl);
			if (window.__tinyEditor._instances) {
				var modalInstance = window.__tinyEditor._instances.find(function(inst) {
					return inst.element === modalDescEl;
				});
				if (modalInstance) modalDescEl._tinyEditorInstance = modalInstance;
			}
		}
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

// ── Source toggle for Tiny-Editor ─────────────────────────────────────────────
function gsiToggleSource(btn, editorId, sourceId) {
	if (!btn) return;

	var editor = document.getElementById(editorId);
	var source = document.getElementById(sourceId);

	if (!editor) {
		console.warn('gsiToggleSource: could not find editor #' + editorId);
		return;
	}
	if (!source) {
		console.warn('gsiToggleSource: could not find source textarea #' + sourceId);
		return;
	}
	
	// Find the Tiny-Editor instance
	if (!editor._tinyEditorInstance && window.__tinyEditor && window.__tinyEditor._instances) {
		var instance = window.__tinyEditor._instances.find(function(inst) {
			return inst.element === editor;
		});
		if (instance) {
			editor._tinyEditorInstance = instance;
		}
	}
	
	if (btn.classList.contains('active')) {
		// ── Switch to WYSIWYG ──────────────────────────────────────────────────
		btn.classList.remove('active');
		btn.innerHTML = '&lt;/&gt;';
		var html = source.value || '';
		
		if (editor._tinyEditorInstance) {
			try {
				editor._tinyEditorInstance.setContent(html);
			} catch(e) {
				editor.innerHTML = html;
			}
		} else {
			editor.innerHTML = html;
		}
		
		// Show editor, hide source
		editor.style.display = '';
		source.style.display = 'none';
		
	} else {
		// ── Switch to Source ──────────────────────────────────────────────────
		btn.classList.add('active');
		btn.innerHTML = '&lt;/&gt;';
		var html = '';
		
		if (editor._tinyEditorInstance) {
			try {
				html = editor._tinyEditorInstance.getContent();
			} catch(e) {
				html = editor.innerHTML;
			}
		} else {
			html = editor.innerHTML;
		}
		
		// Set the source textarea content
		source.value = html || '';
		
		// Hide editor, show source with block display
		editor.style.display = 'none';
		source.style.display = 'block';
		source.style.width = '100%';
		source.style.minHeight = '150px';
		source.style.fontFamily = 'monospace';
		source.style.fontSize = '0.85rem';
		source.style.padding = '0.75rem';
		source.style.border = '1px solid #d1d5db';
		source.style.borderRadius = '4px';
		source.style.background = '#fafafa';
		source.style.color = '#1f2937';
		source.style.resize = 'vertical';
		source.style.boxSizing = 'border-box';
		
		source.focus();
		
		// Auto-resize the textarea to fit content
		gsiAutoResizeSource(source);
	}
}

// Helper: Auto-resize source textarea
function gsiAutoResizeSource(el) {
	if (!el) return;
	el.style.height = 'auto';
	el.style.height = Math.min(el.scrollHeight, 400) + 'px';
}

// Add auto-resize when typing in source mode
document.addEventListener('input', function(e) {
	if (e.target && e.target.classList && e.target.classList.contains('gsi-editor-source')) {
		gsiAutoResizeSource(e.target);
	}
});

function gsiSaveItem() {
	var form	  = document.querySelector('.gsi-item-form');
	var itemId	= parseInt(form.dataset.itemId)  || 0;
	var groupId   = parseInt(form.dataset.groupId) || 0;
	var title	 = document.getElementById('gsi-item-title').value.trim();
	var descEl	= document.getElementById('gsi-item-desc');
	var sourceEl  = document.getElementById('gsi-item-desc-source');
	var desc;
	
	// Check if we're in source mode
	if (sourceEl && sourceEl.style.display !== 'none') {
		desc = sourceEl.value.trim();
	} else if (descEl) {
		desc = descEl.innerHTML.trim();
	} else {
		desc = '';
	}

	var modalDescEl   = document.getElementById('gsi-item-modal-desc');
	var modalSourceEl = document.getElementById('gsi-item-modal-desc-source');
	var modalDesc;
	if (modalSourceEl && modalSourceEl.style.display !== 'none') {
		modalDesc = modalSourceEl.value.trim();
	} else if (modalDescEl) {
		modalDesc = modalDescEl.innerHTML.trim();
	} else {
		modalDesc = '';
	}
	
	var linkType  = document.getElementById('gsi-link-type-val').value || 'none';
	var linkPageEl = document.getElementById('gsi-link-page');
	var linkUrlEl  = document.getElementById('gsi-link-url');
	var linkLblEl  = document.getElementById('gsi-link-label');
	var linkPage  = linkPageEl ? linkPageEl.value : '';
	var linkUrl   = linkUrlEl  ? linkUrlEl.value  : '';
	var linkLabel = linkLblEl  ? linkLblEl.value  : '';
	var specialEl = document.getElementById('gsi-item-special');
	var isSpecial = specialEl && specialEl.checked ? 1 : 0;
	var sideEl	= document.querySelector('.gsi-item-form input[name="gsi_item_side"]:checked');
	var imageSide = sideEl ? sideEl.value : '';
	if (!title) { gsiToast(LANG.lang_js_Title_Req, 'err'); return; }
	var btn = document.getElementById('gsi-save-item-btn');
	btn.disabled = true; btn.textContent = LANG.lang_js_Saving;
	var params = {
		id:itemId, group_id:groupId, title:title, description:desc,
		link_type:linkType, link_page:linkPage, link_url:linkUrl,
		link_label:linkLabel, modal_description:modalDesc, is_special:isSpecial, image_side:imageSide
	};
	// Price fields only exist in the DOM when the group has price fields enabled -
	// omit them entirely otherwise so the backend leaves any stored values untouched.
	var priceEl	= document.getElementById('gsi-item-price');
	var newPriceEl = document.getElementById('gsi-item-new-price');
	if (priceEl)	params.price	 = priceEl.value.trim();
	if (newPriceEl) params.new_price = newPriceEl.value.trim();
	fetch(GSI_AJAX+'save_item', {method:'POST', body: new URLSearchParams(params)})
	.then(function(r){ return r.json(); }).then(function(d) {
		btn.disabled = false;
		if (d.ok) {
			if (!itemId) {
				// New item — update the form's item ID so images can be added immediately
				form.dataset.itemId = d.id;
				btn.textContent = LANG.lang_js_Save_Item;
				gsiToast(LANG.lang_js_Item_Saved_Images, 'ok');
				// Update modal title and show a close+reload button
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
			+'<img src="'+gsiEsc(img.url)+'" alt="'+gsiEsc(img.basename)+'" loading="lazy">'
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
				'<img src="'+gsiEsc(d.url)+'" alt="">' +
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
		var fd = new FormData(); fd.append('item_id',itemId); fd.append('image',file);
		fetch(GSI_AJAX+'upload_image',{method:'POST',body:fd}).then(function(r){ return r.json(); }).then(function(d) {
			done++;
			prog.textContent=LANG.lang_js_Uploading+' '+done+' / '+arr.length+'\u2026';
			if (d.ok) {
				_fbImages = [];
				var grid = document.getElementById('gsi-images-grid');
				if (grid) {
					grid.insertAdjacentHTML('beforeend',
						'<div class="gsi-img-card" data-img-id="'+d.id+'">' +
						'<img src="'+gsiEsc(d.url)+'" alt="">' +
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
