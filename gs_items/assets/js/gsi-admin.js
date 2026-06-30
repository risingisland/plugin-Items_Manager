// Read PHP-generated values from data attributes (avoids GS script-tag stripping)
var _appData	   = document.getElementById('gsi-app-data');
var GSI_AJAX	   = _appData ? _appData.dataset.ajax : '?id=gs_items&gsi_action=';
var GSI_GROUP_ID   = _appData && _appData.dataset.groupId !== '' ? parseInt(_appData.dataset.groupId) : null;
var GSI_GROUP_LAYOUT = _appData ? _appData.dataset.groupLayout : 'half';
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
		gsiConfirmCancel();
		if (_confirmCb) _confirmCb();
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
				.then(function(r){ return r.json(); }).then(function(d){ if(d.ok) gsiToast('Order saved','ok'); });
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
	if (!name) { gsiToast('Group name is required', 'err'); return; }
	var btn = document.getElementById('gsi-save-group-btn');
	btn.disabled = true; btn.textContent = 'Saving\u2026';
	fetch(GSI_AJAX + 'save_group', {method:'POST', body: new URLSearchParams({id: GSI_GROUP_ID||0, name: name, description: desc, layout: layout, image_side: image_side})})
	.then(function(r){ return r.json(); }).then(function(d) {
		btn.disabled = false;
		btn.textContent = 'Save Changes';
		if (d.ok) {
			gsiToast('Group saved', 'ok');
			if (!GSI_GROUP_ID) {
				window.location = '?id=gs_items&gsi_view=edit_group&group_id=' + d.id;
			} else {
				document.getElementById('gsi-group-slug').value = d.slug;
			}
		} else {
			gsiToast(d.msg || 'Save failed', 'err');
		}
	});
}

// ── Delete item ────────────────────────────────────────────────────────────────
function gsiDeleteItem(id, name) {
	gsiConfirm('Delete Item', 'Delete "'+name+'"? This cannot be undone.', function() {
		fetch(GSI_AJAX+'delete_item', {method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'id='+id})
		.then(function(r){ return r.json(); }).then(function(d) {
			if (d.ok) {
				var row = document.querySelector('.gsi-item-row[data-id="'+id+'"]');
				if (row) { row.style.opacity='0'; row.style.transition='opacity .3s'; setTimeout(function(){ row.remove(); },300); }
				gsiToast('Item deleted','ok');
			} else gsiToast('Delete failed','err');
		});
	});
}

// ─────────────────────────────────────────────────────────────────────────────
// ITEM MODAL
// ─────────────────────────────────────────────────────────────────────────────
var _gsiPages   = null;
var _uploadSort = null;

function gsiItemModalOpen(itemId, groupId, groupLayout) {
	var body = document.getElementById('gsi-item-modal-body');
	document.getElementById('gsi-item-modal-title').textContent = itemId ? 'Edit Item' : 'Add Item';
	body.innerHTML = '<div class="gsi-loading">Loading\u2026</div>';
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
		body.innerHTML = gsiItemForm(itemData.item, groupId, groupLayout, pages);
		gsiInitItemForm(itemData.item);
	});
}

function gsiItemModalClose() {
	document.getElementById('gsi-item-modal-bg').style.display = 'none';
}

function gsiEsc(str) {
	return String(str==null?'':str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function gsiItemForm(item, groupId, groupLayout, pages) {
	var v		 = item || {};
	var linkType  = v.link_type  || 'none';
	var linkPage  = v.link_page  || '';
	var linkUrl   = v.link_url   || '';
	var linkLabel = v.link_label || '';
	var isSpecial = v.is_special ? 'checked' : '';
	var itemSide  = v.image_side || '';

	var pageOptions = '<option value="">— Select a page —</option>';
	Object.entries(pages).forEach(function(entry) {
		var slug  = entry[0];
		var title = entry[1];
		var depth  = (slug.match(/\//g)||[]).length;
		var prefix = '\u00a0\u00a0'.repeat(depth);
		pageOptions += '<option value="'+gsiEsc(slug)+'"'+(linkPage===slug?' selected':'')+'>'+prefix+gsiEsc(title)+'</option>';
	});

	var imageCards = (v.images||[]).map(function(img) {
		return '<div class="gsi-img-card" data-img-id="'+img.id+'"><img src="'+gsiEsc(img.url)+'" alt=""><button class="gsi-img-del" onclick="gsiDeleteImage('+img.id+',this)" title="Remove">\u2715</button></div>';
	}).join('');

	var imgSideHtml = '';
	if (groupLayout === 'full') {
		imgSideHtml = '<div class="gsi-field"><label>Image Position <span class="gsi-field-hint">overrides group default for this item</span></label>'
			+'<div class="gsi-radio-row">'
			+'<label class="gsi-radio-opt'+(itemSide===''?' active':'')+'"><input type="radio" name="gsi_item_side" value="" '+(itemSide===''?'checked':'')+'>Use group default</label>'
			+'<label class="gsi-radio-opt'+(itemSide==='left'?' active':'')+'"><input type="radio" name="gsi_item_side" value="left" '+(itemSide==='left'?'checked':'')+'><svg width="40" height="22" viewBox="0 0 40 22"><rect x=".5" y=".5" width="39" height="21" rx="2.5" fill="#f8faff" stroke="#c7d7fb" stroke-width="1"/><rect x="2" y="2" width="14" height="18" rx="1.5" fill="#c7d7fb"/><rect x="18" y="4" width="19" height="4" rx="1" fill="#2764e7" opacity=".6"/></svg>Image left</label>'
			+'<label class="gsi-radio-opt'+(itemSide==='right'?' active':'')+'"><input type="radio" name="gsi_item_side" value="right" '+(itemSide==='right'?'checked':'')+'><svg width="40" height="22" viewBox="0 0 40 22"><rect x=".5" y=".5" width="39" height="21" rx="2.5" fill="#f8faff" stroke="#c7d7fb" stroke-width="1"/><rect x="24" y="2" width="14" height="18" rx="1.5" fill="#c7d7fb"/><rect x="3" y="4" width="19" height="4" rx="1" fill="#2764e7" opacity=".6"/></svg>Image right</label>'
			+'</div></div>';
	}

	return '<div class="gsi-item-form" data-item-id="'+(v.id||0)+'" data-group-id="'+groupId+'" data-group-layout="'+groupLayout+'">'
		+'<div class="gsi-modal-form-grid">'
		+'<div class="gsi-field"><label>Title <span class="gsi-req">*</span></label><input type="text" id="gsi-item-title" value="'+gsiEsc(v.title||'')+'" placeholder="Item title" autofocus></div>'
		+'<div class="gsi-field gsi-field-check" style="padding-top:1.6rem"><label class="gsi-check-label"><input type="checkbox" id="gsi-item-special" '+isSpecial+'> Mark as <strong><svg style="vertical-align:middle;" width="1em" height="1em" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg> Special</strong></label>'
		+'<p class="gsi-field-hint" style="margin:.3rem 0 0 1.5rem">Shown in {gs_items_specials}</p></div>'
		+'</div>'
		+'<div class="gsi-field"><label>Description</label>'
		+'<div id="gsi-item-desc" data-tiny-editor data-formatblock="no" data-fontname="no" class="gsi-tiny-editor">'+( v.description||'')+'</div>'
		+'</div>'
		+'<div class="gsi-field"><label>Link</label>'
		+'<div class="gsi-link-type-tabs">'
		+'<button type="button" class="gsi-link-tab '+(linkType==='none'?'active':'')+'" data-type="none" onclick="gsiLinkTab(\'none\')">No link</button>'
		+'<button type="button" class="gsi-link-tab '+(linkType==='internal'?'active':'')+'" data-type="internal" onclick="gsiLinkTab(\'internal\')">Internal page</button>'
		+'<button type="button" class="gsi-link-tab '+(linkType==='external'?'active':'')+'" data-type="external" onclick="gsiLinkTab(\'external\')">External URL</button>'
		+'</div>'
		+'<input type="hidden" id="gsi-link-type-val" value="'+linkType+'">'
		+'<div id="gsi-link-internal" style="display:'+(linkType==='internal'?'':'none')+'" class="gsi-link-panel"><select id="gsi-link-page">'+pageOptions+'</select></div>'
		+'<div id="gsi-link-external" style="display:'+(linkType==='external'?'':'none')+'" class="gsi-link-panel"><input type="url" id="gsi-link-url" value="'+gsiEsc(linkUrl)+'" placeholder="https://example.com"></div>'
		+'<div id="gsi-link-label-wrap" style="display:'+(linkType!=='none'?'':'none')+'" class="gsi-link-panel">'
		+'<label style="display:block;font-size:.8rem;font-weight:600;color:#6b7280;margin:.75rem 0 .3rem">Link label</label>'
		+'<input type="text" id="gsi-link-label" value="'+gsiEsc(linkLabel)+'" placeholder="More info"></div>'
		+'</div>'
		+imgSideHtml
		+'<div class="gsi-field"><label>Images <span class="gsi-field-hint">drag to reorder</span></label>'
		+'<div class="gsi-images-grid" id="gsi-images-grid">'+imageCards+'</div>'
		+'<button type="button" class="gsi-add-image-btn" onclick="gsiFbOpen()">'
		+'<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>'
		+'Add Images</button>'
		+'<div class="gsi-upload-progress" id="gsi-upload-progress" style="display:none"></div>'
		+'</div>'
		+'<div class="gsi-modal-footer">'
		+'<button class="btn btn-ghost" onclick="gsiItemModalClose()">Cancel</button>'
		+'<button class="btn btn-save" id="gsi-save-item-btn" onclick="gsiSaveItem()">Save Item</button>'
		+'</div>'
		+'</div>';
}

function gsiInitItemForm(item) {
	if (window.__tinyEditor) {
		var descEl = document.getElementById('gsi-item-desc');
		if (descEl) window.__tinyEditor.transformToEditor(descEl);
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
			gsiToast('Delete failed','err');
		}
	});
}

function gsiSaveItem() {
	var form	  = document.querySelector('.gsi-item-form');
	var itemId	= parseInt(form.dataset.itemId)  || 0;
	var groupId   = parseInt(form.dataset.groupId) || 0;
	var title	 = document.getElementById('gsi-item-title').value.trim();
	var descEl	= document.getElementById('gsi-item-desc');
	var desc	  = descEl ? descEl.innerHTML.trim() : '';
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
	if (!title) { gsiToast('Title is required', 'err'); return; }
	var btn = document.getElementById('gsi-save-item-btn');
	btn.disabled = true; btn.textContent = 'Saving\u2026';
	fetch(GSI_AJAX+'save_item', {method:'POST', body: new URLSearchParams({
		id:itemId, group_id:groupId, title:title, description:desc,
		link_type:linkType, link_page:linkPage, link_url:linkUrl,
		link_label:linkLabel, is_special:isSpecial, image_side:imageSide
	})})
	.then(function(r){ return r.json(); }).then(function(d) {
		btn.disabled = false;
		if (d.ok) {
			if (!itemId) {
				// New item — update the form's item ID so images can be added immediately
				form.dataset.itemId = d.id;
				btn.textContent = 'Save Item';
				gsiToast('Item saved — you can now add images', 'ok');
				// Update modal title and show a close+reload button
				document.getElementById('gsi-item-modal-title').textContent = 'Edit Item';
				var footer = form.querySelector('.gsi-modal-footer');
				var doneBtn = footer.querySelector('.gsi-done-btn');
				if (!doneBtn) {
					doneBtn = document.createElement('button');
					doneBtn.className = 'btn btn-ghost gsi-done-btn';
					doneBtn.textContent = 'Done';
					doneBtn.onclick = function() { gsiItemModalClose(); setTimeout(function(){ location.reload(); }, 300); };
					footer.insertBefore(doneBtn, footer.querySelector('.btn-primary'));
				}
			} else {
				gsiToast('Item saved','ok');
				gsiItemModalClose();
				setTimeout(function(){ location.reload(); },450);
			}
		} else {
			btn.textContent = 'Save Item';
			gsiToast(d.msg||'Save failed','err');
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
	if (!itemId) { gsiToast('Save the item first before adding images', 'err'); return; }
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
	grid.innerHTML = '<div class="gsi-loading">Loading images\u2026</div>';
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
		var html = '<span class="gsi-fb-crumb-item'+ (_fbFolder===''?' active':'')+'" onclick="gsiFbNav(\'\')">uploads</span>';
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
		grid.innerHTML = '<p class="gsi-fb-empty">No images found.</p>'; return;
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
	if (!itemId) { gsiToast('No item ID', 'err'); return; }
	fetch(GSI_AJAX+'add_image',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'item_id='+itemId+'&filename='+encodeURIComponent(filename)})
	.then(function(r){ return r.json(); }).then(function(d) {
		if (d.ok) {
			var grid = document.getElementById('gsi-images-grid');
			grid.insertAdjacentHTML('beforeend','<div class="gsi-img-card" data-img-id="'+d.id+'"><img src="'+gsiEsc(d.url)+'" alt=""><button class="gsi-img-del" onclick="gsiDeleteImage('+d.id+',this)" title="Remove">\u2715</button></div>');
			gsiInitImageSort(grid);
			gsiToast('Image added','ok');
			gsiFbClose();
		} else gsiToast(d.msg||'Failed to add image','err');
	});
}

function gsiFbUpload(files) {
	var form   = document.querySelector('.gsi-item-form');
	var itemId = parseInt(form ? form.dataset.itemId : '0');
	if (!itemId) { gsiToast('Save the item first before uploading', 'err'); return; }
	var prog = document.getElementById('gsi-fb-upload-progress');
	var arr  = Array.from(files);
	var done = 0;
	prog.style.display=''; prog.textContent='Uploading 0 / '+arr.length+'\u2026';
	arr.forEach(function(file) {
		var fd = new FormData(); fd.append('item_id',itemId); fd.append('image',file);
		fetch(GSI_AJAX+'upload_image',{method:'POST',body:fd}).then(function(r){ return r.json(); }).then(function(d) {
			done++;
			prog.textContent='Uploading '+done+' / '+arr.length+'\u2026';
			if (d.ok) {
				_fbImages = [];
				var grid = document.getElementById('gsi-images-grid');
				if (grid) {
					grid.insertAdjacentHTML('beforeend','<div class="gsi-img-card" data-img-id="'+d.id+'"><img src="'+gsiEsc(d.url)+'" alt=""><button class="gsi-img-del" onclick="gsiDeleteImage('+d.id+',this)" title="Remove">\u2715</button></div>');
					gsiInitImageSort(grid);
				}
				gsiToast('Uploaded: '+file.name,'ok');
			} else gsiToast('Failed: '+(d.msg||file.name),'err');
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
