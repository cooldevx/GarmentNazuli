/**
 * Block Editor — Garment Nazuli
 * Custom block-based content editor for learning modules.
 * 
 * Usage:
 *   new BlockEditor('#block-editor-container', '#content-hidden', existingHtml?)
 */

(function() {
    'use strict';

    // ── Block type definitions ──
    const BLOCK_TYPES = [
        { type: 'paragraph', label: 'Paragraf', desc: 'Teks biasa', icon: 'bx-paragraph' },
        { type: 'heading',   label: 'Heading 2', desc: 'Judul besar', icon: 'bx-heading', level: 2 },
        { type: 'heading',   label: 'Heading 3', desc: 'Sub judul', icon: 'bx-heading', level: 3 },
        { type: 'heading',   label: 'Heading 4', desc: 'Judul kecil', icon: 'bx-heading', level: 4 },
        { type: 'image',     label: 'Gambar', desc: 'Upload gambar', icon: 'bx-image-add' },
        { type: 'list',      label: 'Bullet List', desc: 'Daftar tidak berurutan', icon: 'bx-list-ul', listType: 'ul' },
        { type: 'list',      label: 'Numbered List', desc: 'Daftar berurutan', icon: 'bx-list-ol', listType: 'ol' },
        { type: 'quote',     label: 'Kutipan', desc: 'Teks kutipan', icon: 'bx-quote-left' },
        { type: 'divider',   label: 'Pemisah', desc: 'Garis horizontal', icon: 'bx-minus' },
    ];

    // ── Utility helpers ──
    function uid() {
        return 'blk_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
    }

    function el(tag, attrs, children) {
        const node = document.createElement(tag);
        if (attrs) {
            Object.keys(attrs).forEach(k => {
                if (k === 'className') node.className = attrs[k];
                else if (k === 'innerHTML') node.innerHTML = attrs[k];
                else if (k === 'textContent') node.textContent = attrs[k];
                else if (k.startsWith('on')) node.addEventListener(k.slice(2).toLowerCase(), attrs[k]);
                else node.setAttribute(k, attrs[k]);
            });
        }
        if (children) {
            (Array.isArray(children) ? children : [children]).forEach(c => {
                if (typeof c === 'string') node.appendChild(document.createTextNode(c));
                else if (c) node.appendChild(c);
            });
        }
        return node;
    }

    // ── BlockEditor Class ──
    class BlockEditor {
        constructor(containerSelector, hiddenInputSelector, initialHtml) {
            this.container = document.querySelector(containerSelector);
            this.hiddenInput = document.querySelector(hiddenInputSelector);
            if (!this.container) {
                console.error('BlockEditor: container not found', containerSelector);
                return;
            }

            this.blocks = [];
            this.dragState = null;
            this.slashMenu = null;
            this.toolbar = null;
            this.uploadUrl = (typeof APP_URL !== 'undefined' ? APP_URL : '') + '/public/api/upload_content_image.php';

            this._build();
            this._buildSlashMenu();
            this._buildToolbar();
            this._attachGlobalEvents();

            if (initialHtml && initialHtml.trim()) {
                this._deserialize(initialHtml);
            }

            if (this.blocks.length === 0) {
                this._addBlock('paragraph', {}, true);
            }

            this._syncHidden();
        }

        // ── Build editor skeleton ──
        _build() {
            this.container.innerHTML = '';
            this.container.classList.add('block-editor');

            // Header
            const header = el('div', { className: 'block-editor-header' }, [
                el('div', { className: 'block-editor-header-left' }, [
                    el('i', { className: 'bx bx-edit-alt' }),
                    document.createTextNode(' Editor Materi')
                ]),
                el('div', { className: 'block-editor-stats', id: 'be-stats' }, [
                    el('span', { id: 'be-word-count', textContent: '0 kata' }),
                    el('span', { id: 'be-block-count', textContent: '0 blok' }),
                ]),
            ]);
            this.container.appendChild(header);

            // Body
            this.body = el('div', { className: 'block-editor-body', id: 'be-body' });
            this.container.appendChild(this.body);

            // Add block button
            this.addBtn = el('button', {
                className: 'be-add-block',
                type: 'button',
                onClick: () => this._showSlashMenuAtEnd(),
            }, [
                el('i', { className: 'bx bx-plus' }),
                document.createTextNode('Tambah blok atau ketik / untuk menu')
            ]);
            this.container.appendChild(this.addBtn);
        }

        // ── Add a new block ──
        _addBlock(type, opts = {}, focus = false, afterBlockId = null) {
            const id = uid();
            const blockData = { id, type, ...opts };
            
            let insertIndex = this.blocks.length;
            if (afterBlockId) {
                const idx = this.blocks.findIndex(b => b.id === afterBlockId);
                if (idx !== -1) insertIndex = idx + 1;
            }
            this.blocks.splice(insertIndex, 0, blockData);

            const domNode = this._renderBlock(blockData);
            const existingBlocks = this.body.querySelectorAll('.be-block');
            if (insertIndex < existingBlocks.length) {
                this.body.insertBefore(domNode, existingBlocks[insertIndex]);
            } else {
                this.body.appendChild(domNode);
            }

            if (focus) {
                setTimeout(() => {
                    const editable = domNode.querySelector('[contenteditable]');
                    if (editable) {
                        editable.focus();
                        // Place cursor at end
                        const range = document.createRange();
                        const sel = window.getSelection();
                        range.selectNodeContents(editable);
                        range.collapse(false);
                        sel.removeAllRanges();
                        sel.addRange(range);
                    }
                }, 20);
            }

            this._updateStats();
            this._syncHidden();
            return id;
        }

        // ── Render a single block DOM ──
        _renderBlock(blockData) {
            const wrapper = el('div', {
                className: 'be-block' + (blockData.type === 'image' ? ' be-image-block' : ''),
                'data-block-id': blockData.id,
                'data-type': blockData.type,
                draggable: 'true',
            });

            if (blockData.type === 'heading') {
                wrapper.setAttribute('data-level', blockData.level || 2);
            }
            if (blockData.type === 'list') {
                wrapper.setAttribute('data-list-type', blockData.listType || 'ul');
            }

            // Drag handle
            const handle = el('div', { className: 'be-block-handle', title: 'Seret untuk memindahkan' }, [
                el('i', { className: 'bx bx-grid-vertical' })
            ]);
            wrapper.appendChild(handle);

            // Block actions (right side)
            const actions = el('div', { className: 'be-block-actions' }, [
                el('button', {
                    className: 'be-block-action-btn',
                    type: 'button',
                    title: 'Pindah ke atas',
                    onClick: () => this._moveBlock(blockData.id, -1),
                }, [el('i', { className: 'bx bx-chevron-up' })]),
                el('button', {
                    className: 'be-block-action-btn',
                    type: 'button',
                    title: 'Pindah ke bawah',
                    onClick: () => this._moveBlock(blockData.id, 1),
                }, [el('i', { className: 'bx bx-chevron-down' })]),
                el('button', {
                    className: 'be-block-action-btn delete',
                    type: 'button',
                    title: 'Hapus blok',
                    onClick: () => this._removeBlock(blockData.id),
                }, [el('i', { className: 'bx bx-trash' })]),
            ]);
            wrapper.appendChild(actions);

            // Block content
            if (blockData.type === 'image') {
                this._renderImageBlock(wrapper, blockData);
            } else if (blockData.type === 'divider') {
                wrapper.appendChild(el('div', { className: 'be-divider-line' }));
            } else {
                const content = el('div', {
                    className: 'be-block-content',
                    contenteditable: 'true',
                    'data-placeholder': this._getPlaceholder(blockData),
                });

                // Set initial content
                if (blockData.content) {
                    content.innerHTML = blockData.content;
                }

                // Handle list initialization
                if (blockData.type === 'list' && !blockData.content) {
                    const listTag = blockData.listType === 'ol' ? 'ol' : 'ul';
                    content.innerHTML = '<' + listTag + '><li></li></' + listTag + '>';
                }

                // Events
                content.addEventListener('input', () => this._onBlockInput(blockData.id, content));
                content.addEventListener('keydown', (e) => this._onBlockKeydown(e, blockData.id, content));
                content.addEventListener('focus', () => {
                    wrapper.classList.add('is-focused');
                });
                content.addEventListener('blur', () => {
                    wrapper.classList.remove('is-focused');
                });
                content.addEventListener('paste', (e) => this._onPaste(e, blockData.id, content));

                wrapper.appendChild(content);
            }

            // Drag events
            wrapper.addEventListener('dragstart', (e) => this._onDragStart(e, blockData.id));
            wrapper.addEventListener('dragover', (e) => this._onDragOver(e, blockData.id));
            wrapper.addEventListener('dragend', () => this._onDragEnd());
            wrapper.addEventListener('drop', (e) => this._onDrop(e, blockData.id));

            return wrapper;
        }

        // ── Image block rendering ──
        _renderImageBlock(wrapper, blockData) {
            const contentArea = el('div', { className: 'be-image-content' });

            if (blockData.imageUrl) {
                this._renderImagePreview(contentArea, blockData);
            } else {
                this._renderImageUploader(contentArea, blockData);
            }

            wrapper.appendChild(contentArea);
        }

        _renderImageUploader(container, blockData) {
            container.innerHTML = '';
            const uploadArea = el('div', { className: 'be-image-upload-area' });

            const fileInput = el('input', { type: 'file', accept: 'image/*', style: 'display:none' });
            fileInput.addEventListener('change', (e) => {
                if (e.target.files && e.target.files[0]) {
                    this._uploadImage(blockData.id, e.target.files[0]);
                }
            });

            uploadArea.innerHTML = `
                <div class="be-image-upload-icon"><i class='bx bx-image-add'></i></div>
                <div class="be-image-upload-text">Seret gambar ke sini atau klik untuk memilih</div>
                <div class="be-image-upload-hint">JPG, PNG, GIF, WEBP — Maks 10MB</div>
            `;
            const btn = el('button', {
                className: 'be-image-upload-btn',
                type: 'button',
            }, [
                el('i', { className: 'bx bx-upload' }),
                document.createTextNode(' Pilih Gambar')
            ]);
            btn.addEventListener('click', (e) => { e.stopPropagation(); fileInput.click(); });
            uploadArea.appendChild(btn);
            uploadArea.appendChild(fileInput);

            uploadArea.addEventListener('click', () => fileInput.click());
            uploadArea.addEventListener('dragover', (e) => { e.preventDefault(); e.stopPropagation(); uploadArea.classList.add('dragging'); });
            uploadArea.addEventListener('dragleave', (e) => { e.preventDefault(); e.stopPropagation(); uploadArea.classList.remove('dragging'); });
            uploadArea.addEventListener('drop', (e) => {
                e.preventDefault();
                e.stopPropagation();
                uploadArea.classList.remove('dragging');
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    this._uploadImage(blockData.id, e.dataTransfer.files[0]);
                }
            });

            container.appendChild(uploadArea);
        }

        _renderImagePreview(container, blockData) {
            container.innerHTML = '';
            const preview = el('div', { className: 'be-image-preview' });

            const img = el('img', { src: blockData.imageUrl, alt: blockData.caption || 'Gambar modul' });
            preview.appendChild(img);

            const overlay = el('div', { className: 'be-image-overlay' }, [
                el('button', {
                    type: 'button',
                    title: 'Ganti gambar',
                    onClick: () => {
                        const block = this.blocks.find(b => b.id === blockData.id);
                        if (block) {
                            block.imageUrl = null;
                            block.caption = '';
                            const wrapperDom = this.body.querySelector(`[data-block-id="${blockData.id}"] .be-image-content`);
                            if (wrapperDom) this._renderImageUploader(wrapperDom, block);
                            this._syncHidden();
                        }
                    }
                }, [el('i', { className: 'bx bx-refresh' })]),
                el('button', {
                    type: 'button',
                    className: 'delete-img',
                    title: 'Hapus gambar',
                    onClick: () => this._removeBlock(blockData.id),
                }, [el('i', { className: 'bx bx-trash' })]),
            ]);
            preview.appendChild(overlay);

            container.appendChild(preview);

            // Caption
            const caption = el('div', {
                className: 'be-image-caption',
                contenteditable: 'true',
                'data-placeholder': 'Tambahkan keterangan gambar (opsional)',
            });
            if (blockData.caption) caption.textContent = blockData.caption;
            caption.addEventListener('input', () => {
                const block = this.blocks.find(b => b.id === blockData.id);
                if (block) {
                    block.caption = caption.textContent.trim();
                    this._syncHidden();
                }
            });
            container.appendChild(caption);
        }

        // ── Upload image ──
        async _uploadImage(blockId, file) {
            // Validate client-side
            const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                alert('Tipe file tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP.');
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                alert('Ukuran file terlalu besar. Maksimal 10MB.');
                return;
            }

            const block = this.blocks.find(b => b.id === blockId);
            if (!block) return;

            // Show uploading state
            const wrapperDom = this.body.querySelector(`[data-block-id="${blockId}"] .be-image-content`);
            if (wrapperDom) {
                wrapperDom.innerHTML = `
                    <div class="be-image-uploading">
                        <div class="spinner"></div>
                        <div class="upload-text">Mengupload gambar...</div>
                    </div>
                `;
            }

            try {
                const formData = new FormData();
                formData.append('image', file);

                const resp = await fetch(this.uploadUrl, {
                    method: 'POST',
                    body: formData,
                });

                const data = await resp.json();

                if (data.success && data.url) {
                    block.imageUrl = data.url;
                    block.caption = '';
                    if (wrapperDom) this._renderImagePreview(wrapperDom, block);
                    this._syncHidden();
                } else {
                    alert('Gagal upload: ' + (data.error || 'Unknown error'));
                    if (wrapperDom) this._renderImageUploader(wrapperDom, block);
                }
            } catch (err) {
                console.error('Upload error:', err);
                alert('Gagal upload gambar. Silakan coba lagi.');
                if (wrapperDom) this._renderImageUploader(wrapperDom, block);
            }
        }

        // ── Block input handler ──
        _onBlockInput(blockId, contentEl) {
            const block = this.blocks.find(b => b.id === blockId);
            if (block) {
                block.content = contentEl.innerHTML;
            }
            this._updateStats();
            this._syncHidden();
        }

        // ── Block keydown handler ──
        _onBlockKeydown(e, blockId, contentEl) {
            const block = this.blocks.find(b => b.id === blockId);
            if (!block) return;

            // Slash command: show menu when "/" is typed at start of empty block
            if (e.key === '/' && this._isContentEmpty(contentEl)) {
                e.preventDefault();
                this._showSlashMenu(blockId, contentEl);
                return;
            }

            // Enter: create new block (except in lists)
            if (e.key === 'Enter' && !e.shiftKey) {
                if (block.type === 'list') {
                    // Allow default list behavior
                    // But if the current li is empty, exit the list
                    const sel = window.getSelection();
                    if (sel.rangeCount > 0) {
                        const li = sel.anchorNode.closest ? sel.anchorNode.closest('li') : 
                                   (sel.anchorNode.parentElement ? sel.anchorNode.parentElement.closest('li') : null);
                        if (li && li.textContent.trim() === '' && this._getListItemCount(contentEl) > 1) {
                            e.preventDefault();
                            li.remove();
                            block.content = contentEl.innerHTML;
                            this._addBlock('paragraph', {}, true, blockId);
                            this._syncHidden();
                            return;
                        }
                    }
                    return; // let default Enter in list
                }

                e.preventDefault();

                // Get content after cursor
                const sel = window.getSelection();
                if (sel.rangeCount > 0) {
                    const range = sel.getRangeAt(0);
                    const afterRange = range.cloneRange();
                    afterRange.selectNodeContents(contentEl);
                    afterRange.setStart(range.endContainer, range.endOffset);

                    const afterFragment = afterRange.extractContents();
                    const tempDiv = document.createElement('div');
                    tempDiv.appendChild(afterFragment);
                    const afterHtml = tempDiv.innerHTML;

                    block.content = contentEl.innerHTML;
                    
                    this._addBlock('paragraph', { content: afterHtml }, true, blockId);
                } else {
                    block.content = contentEl.innerHTML;
                    this._addBlock('paragraph', {}, true, blockId);
                }
                this._syncHidden();
                return;
            }

            // Backspace at beginning: merge with previous block or convert type
            if (e.key === 'Backspace') {
                const sel = window.getSelection();
                if (sel.rangeCount > 0) {
                    const range = sel.getRangeAt(0);
                    if (range.collapsed && this._isCursorAtStart(contentEl)) {
                        // If not paragraph, convert to paragraph first
                        if (block.type !== 'paragraph') {
                            e.preventDefault();
                            this._convertBlock(blockId, 'paragraph');
                            return;
                        }
                        // If paragraph and there's a previous block, merge
                        const idx = this.blocks.findIndex(b => b.id === blockId);
                        if (idx > 0) {
                            e.preventDefault();
                            const prevBlock = this.blocks[idx - 1];
                            if (prevBlock.type !== 'image' && prevBlock.type !== 'divider') {
                                const prevDom = this.body.querySelector(`[data-block-id="${prevBlock.id}"] .be-block-content`);
                                if (prevDom) {
                                    // Place cursor at end of prev block content
                                    const prevLen = prevDom.textContent.length;
                                    prevBlock.content = (prevDom.innerHTML || '') + (contentEl.innerHTML || '');
                                    prevDom.innerHTML = prevBlock.content;
                                    this._removeBlock(blockId);

                                    // Restore cursor
                                    prevDom.focus();
                                    this._setCursorAtPosition(prevDom, prevLen);
                                    this._syncHidden();
                                }
                            }
                        }
                    }
                }
            }

            // Arrow up at beginning: focus prev block
            if (e.key === 'ArrowUp') {
                if (this._isCursorAtStart(contentEl)) {
                    e.preventDefault();
                    this._focusPrevBlock(blockId);
                }
            }

            // Arrow down at end: focus next block
            if (e.key === 'ArrowDown') {
                if (this._isCursorAtEnd(contentEl)) {
                    e.preventDefault();
                    this._focusNextBlock(blockId);
                }
            }
        }

        // ── Paste handler ──
        _onPaste(e, blockId, contentEl) {
            e.preventDefault();
            const block = this.blocks.find(b => b.id === blockId);
            if (!block) return;

            // Check for pasted images
            const items = e.clipboardData && e.clipboardData.items;
            if (items) {
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type.indexOf('image') !== -1) {
                        const file = items[i].getAsFile();
                        if (file) {
                            const imgBlockId = this._addBlock('image', {}, false, blockId);
                            this._uploadImage(imgBlockId, file);
                            return;
                        }
                    }
                }
            }

            // Get HTML or plain text
            let pastedHtml = e.clipboardData.getData('text/html');
            const pastedText = e.clipboardData.getData('text/plain');

            if (pastedHtml) {
                // Clean pasted HTML
                pastedHtml = this._cleanPastedHtml(pastedHtml);
                // Parse into blocks
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = pastedHtml;
                
                const newBlocks = this._parseHtmlToBlocks(tempDiv);
                
                if (newBlocks.length <= 1) {
                    // Single block content: insert inline
                    const cleanContent = newBlocks.length === 1 ? newBlocks[0].content : pastedText;
                    document.execCommand('insertHTML', false, cleanContent || pastedText);
                    block.content = contentEl.innerHTML;
                    this._syncHidden();
                } else {
                    // Multiple blocks: insert first into current, rest as new blocks
                    if (newBlocks[0] && newBlocks[0].content) {
                        document.execCommand('insertHTML', false, newBlocks[0].content);
                        block.content = contentEl.innerHTML;
                    }
                    let lastId = blockId;
                    for (let i = 1; i < newBlocks.length; i++) {
                        lastId = this._addBlock(newBlocks[i].type, newBlocks[i], false, lastId);
                    }
                    this._syncHidden();
                }
            } else if (pastedText) {
                // Plain text: split by newlines into paragraphs
                const lines = pastedText.split(/\n\n+/);
                if (lines.length <= 1) {
                    document.execCommand('insertText', false, pastedText);
                    block.content = contentEl.innerHTML;
                    this._syncHidden();
                } else {
                    document.execCommand('insertText', false, lines[0]);
                    block.content = contentEl.innerHTML;
                    let lastId = blockId;
                    for (let i = 1; i < lines.length; i++) {
                        if (lines[i].trim()) {
                            lastId = this._addBlock('paragraph', { content: lines[i].trim() }, false, lastId);
                        }
                    }
                    this._syncHidden();
                }
            }
            this._updateStats();
        }

        // ── Clean pasted HTML ──
        _cleanPastedHtml(html) {
            // Remove Word/Google Docs junk
            html = html.replace(/<!--[\s\S]*?-->/g, '');
            html = html.replace(/<style[^>]*>[\s\S]*?<\/style>/gi, '');
            html = html.replace(/<script[^>]*>[\s\S]*?<\/script>/gi, '');
            html = html.replace(/<meta[^>]*>/gi, '');
            html = html.replace(/<link[^>]*>/gi, '');
            html = html.replace(/\s*(class|style|id|data-[\w-]+|lang|dir)="[^"]*"/gi, '');
            html = html.replace(/<span[^>]*>([\s\S]*?)<\/span>/gi, '$1');
            html = html.replace(/<\/?o:[^>]*>/gi, '');
            html = html.replace(/<\/?v:[^>]*>/gi, '');
            html = html.replace(/<\/?w:[^>]*>/gi, '');
            return html;
        }

        // ── Parse HTML to block data ──
        _parseHtmlToBlocks(container) {
            const blocks = [];
            const children = container.childNodes;

            for (let i = 0; i < children.length; i++) {
                const node = children[i];
                if (node.nodeType === Node.TEXT_NODE) {
                    const text = node.textContent.trim();
                    if (text) {
                        blocks.push({ type: 'paragraph', content: text });
                    }
                } else if (node.nodeType === Node.ELEMENT_NODE) {
                    const tag = node.tagName.toLowerCase();
                    if (tag === 'h2') {
                        blocks.push({ type: 'heading', level: 2, content: node.innerHTML });
                    } else if (tag === 'h3') {
                        blocks.push({ type: 'heading', level: 3, content: node.innerHTML });
                    } else if (tag === 'h4' || tag === 'h5' || tag === 'h6') {
                        blocks.push({ type: 'heading', level: 4, content: node.innerHTML });
                    } else if (tag === 'h1') {
                        blocks.push({ type: 'heading', level: 2, content: node.innerHTML });
                    } else if (tag === 'ul') {
                        blocks.push({ type: 'list', listType: 'ul', content: node.outerHTML });
                    } else if (tag === 'ol') {
                        blocks.push({ type: 'list', listType: 'ol', content: node.outerHTML });
                    } else if (tag === 'blockquote') {
                        blocks.push({ type: 'quote', content: node.innerHTML });
                    } else if (tag === 'hr') {
                        blocks.push({ type: 'divider' });
                    } else if (tag === 'figure') {
                        const img = node.querySelector('img');
                        const figcaption = node.querySelector('figcaption');
                        if (img) {
                            blocks.push({
                                type: 'image',
                                imageUrl: img.getAttribute('src'),
                                caption: figcaption ? figcaption.textContent : '',
                            });
                        }
                    } else if (tag === 'img') {
                        blocks.push({
                            type: 'image',
                            imageUrl: node.getAttribute('src'),
                            caption: node.getAttribute('alt') || '',
                        });
                    } else if (tag === 'p' || tag === 'div') {
                        // Check if it contains only an image
                        const img = node.querySelector('img');
                        if (img && node.children.length === 1) {
                            blocks.push({
                                type: 'image',
                                imageUrl: img.getAttribute('src'),
                                caption: img.getAttribute('alt') || '',
                            });
                        } else {
                            const content = node.innerHTML.trim();
                            if (content && content !== '<br>' && content !== '<br/>') {
                                blocks.push({ type: 'paragraph', content });
                            }
                        }
                    } else {
                        const content = node.innerHTML || node.textContent;
                        if (content && content.trim()) {
                            blocks.push({ type: 'paragraph', content: content.trim() });
                        }
                    }
                }
            }
            return blocks;
        }

        // ── Slash Command Menu ──
        _buildSlashMenu() {
            this.slashMenu = el('div', { className: 'be-slash-menu', id: 'be-slash-menu' });
            
            const header = el('div', { className: 'be-slash-menu-header', textContent: 'BLOK DASAR' });
            this.slashMenu.appendChild(header);

            BLOCK_TYPES.forEach((bt, idx) => {
                const item = el('button', {
                    className: 'be-slash-item',
                    type: 'button',
                    'data-index': idx,
                }, [
                    el('div', { className: 'be-slash-item-icon' }, [
                        el('i', { className: 'bx ' + bt.icon })
                    ]),
                    el('div', { className: 'be-slash-item-info' }, [
                        el('div', { className: 'be-slash-item-name', textContent: bt.label }),
                        el('div', { className: 'be-slash-item-desc', textContent: bt.desc }),
                    ]),
                ]);

                item.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this._selectSlashItem(idx);
                });

                this.slashMenu.appendChild(item);
            });

            document.body.appendChild(this.slashMenu);
            this._slashMenuActive = false;
            this._slashBlockId = null;
            this._slashSelectedIndex = 0;
            this._filteredItems = [...BLOCK_TYPES];
        }

        _showSlashMenu(blockId, contentEl) {
            this._slashBlockId = blockId;
            this._slashSelectedIndex = 0;
            this._slashMenuActive = true;

            // Position menu below the block
            const rect = contentEl.getBoundingClientRect();
            this.slashMenu.style.top = (rect.bottom + window.scrollY + 4) + 'px';
            this.slashMenu.style.left = (rect.left + window.scrollX) + 'px';
            this.slashMenu.classList.add('active');

            // Reset active states
            this.slashMenu.querySelectorAll('.be-slash-item').forEach((item, i) => {
                item.style.display = '';
                item.classList.toggle('active', i === 0);
            });

            // Add temporary keydown listener for navigation
            this._slashKeyHandler = (e) => this._onSlashKeydown(e);
            document.addEventListener('keydown', this._slashKeyHandler, true);

            // Close on outside click
            this._slashClickHandler = (e) => {
                if (!this.slashMenu.contains(e.target)) {
                    this._hideSlashMenu();
                }
            };
            setTimeout(() => {
                document.addEventListener('click', this._slashClickHandler);
            }, 10);
        }

        _showSlashMenuAtEnd() {
            // Add a paragraph and show slash menu in it
            const lastBlock = this.blocks[this.blocks.length - 1];
            const newId = this._addBlock('paragraph', {}, true);
            setTimeout(() => {
                const newDom = this.body.querySelector(`[data-block-id="${newId}"] .be-block-content`);
                if (newDom) {
                    this._showSlashMenu(newId, newDom);
                }
            }, 30);
        }

        _hideSlashMenu() {
            this.slashMenu.classList.remove('active');
            this._slashMenuActive = false;
            this._slashBlockId = null;
            if (this._slashKeyHandler) {
                document.removeEventListener('keydown', this._slashKeyHandler, true);
                this._slashKeyHandler = null;
            }
            if (this._slashClickHandler) {
                document.removeEventListener('click', this._slashClickHandler);
                this._slashClickHandler = null;
            }
        }

        _onSlashKeydown(e) {
            if (!this._slashMenuActive) return;

            const visibleItems = this.slashMenu.querySelectorAll('.be-slash-item:not([style*="display: none"])');
            const count = visibleItems.length;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                e.stopPropagation();
                this._slashSelectedIndex = (this._slashSelectedIndex + 1) % count;
                this._updateSlashSelection(visibleItems);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                e.stopPropagation();
                this._slashSelectedIndex = (this._slashSelectedIndex - 1 + count) % count;
                this._updateSlashSelection(visibleItems);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                const activeItem = visibleItems[this._slashSelectedIndex];
                if (activeItem) {
                    const idx = parseInt(activeItem.getAttribute('data-index'));
                    this._selectSlashItem(idx);
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                this._hideSlashMenu();
            }
        }

        _updateSlashSelection(items) {
            items.forEach((item, i) => {
                item.classList.toggle('active', i === this._slashSelectedIndex);
            });
        }

        _selectSlashItem(idx) {
            const bt = BLOCK_TYPES[idx];
            if (!bt) return;

            const blockId = this._slashBlockId;
            this._hideSlashMenu();

            if (blockId) {
                // Convert the current empty block to selected type
                const block = this.blocks.find(b => b.id === blockId);
                if (block && this._isBlockEmpty(block)) {
                    this._convertBlock(blockId, bt.type, { level: bt.level, listType: bt.listType });
                } else {
                    // Add new block after current
                    const newOpts = { level: bt.level, listType: bt.listType };
                    this._addBlock(bt.type, newOpts, true, blockId);
                }
            } else {
                this._addBlock(bt.type, { level: bt.level, listType: bt.listType }, true);
            }
        }

        // ── Floating Toolbar ──
        _buildToolbar() {
            this.toolbar = el('div', { className: 'be-toolbar', id: 'be-toolbar' });

            const buttons = [
                { cmd: 'bold', icon: 'bx-bold', title: 'Bold (Ctrl+B)' },
                { cmd: 'italic', icon: 'bx-italic', title: 'Italic (Ctrl+I)' },
                { cmd: 'underline', icon: 'bx-underline', title: 'Underline (Ctrl+U)' },
                { cmd: 'strikeThrough', icon: 'bx-strikethrough', title: 'Coret' },
                { cmd: 'divider' },
                { cmd: 'link', icon: 'bx-link', title: 'Sisipkan Link' },
                { cmd: 'divider' },
                { cmd: 'h2', icon: 'bx-heading', title: 'Heading 2', text: 'H2' },
                { cmd: 'h3', icon: 'bx-heading', title: 'Heading 3', text: 'H3' },
            ];

            this._toolbarBtnMap = {};

            buttons.forEach(b => {
                if (b.cmd === 'divider') {
                    this.toolbar.appendChild(el('div', { className: 'be-toolbar-divider' }));
                    return;
                }

                const btn = el('button', {
                    className: 'be-toolbar-btn',
                    type: 'button',
                    title: b.title,
                    'data-cmd': b.cmd,
                });

                if (b.text) {
                    btn.textContent = b.text;
                    btn.style.fontSize = '12px';
                    btn.style.fontWeight = '700';
                } else {
                    btn.appendChild(el('i', { className: 'bx ' + b.icon }));
                }

                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    this._execToolbarCmd(b.cmd);
                });

                this._toolbarBtnMap[b.cmd] = btn;
                this.toolbar.appendChild(btn);
            });

            // Link input area (hidden by default)
            this._linkInput = el('div', { className: 'be-toolbar-link-input', id: 'be-link-input' });
            const linkField = el('input', {
                type: 'text',
                placeholder: 'Masukkan URL...',
                id: 'be-link-url',
            });
            linkField.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this._applyLink(linkField.value);
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    this._linkInput.classList.remove('active');
                }
            });
            const linkOk = el('button', {
                className: 'be-toolbar-btn',
                type: 'button',
                title: 'Terapkan',
                onClick: () => this._applyLink(linkField.value),
            }, [el('i', { className: 'bx bx-check' })]);
            const linkCancel = el('button', {
                className: 'be-toolbar-btn',
                type: 'button',
                title: 'Batal',
                onClick: () => { this._linkInput.classList.remove('active'); },
            }, [el('i', { className: 'bx bx-x' })]);

            this._linkInput.appendChild(linkField);
            this._linkInput.appendChild(linkOk);
            this._linkInput.appendChild(linkCancel);
            this.toolbar.appendChild(this._linkInput);

            document.body.appendChild(this.toolbar);
        }

        _showToolbar() {
            const sel = window.getSelection();
            if (!sel || sel.rangeCount === 0 || sel.isCollapsed) {
                this._hideToolbar();
                return;
            }

            // Check if selection is inside our editor
            const anchorBlock = sel.anchorNode && (sel.anchorNode.closest ? sel.anchorNode.closest('.be-block-content') :
                (sel.anchorNode.parentElement ? sel.anchorNode.parentElement.closest('.be-block-content') : null));
            if (!anchorBlock || !this.body.contains(anchorBlock)) {
                this._hideToolbar();
                return;
            }

            const range = sel.getRangeAt(0);
            const rect = range.getBoundingClientRect();
            
            this.toolbar.style.top = (rect.top + window.scrollY - 48) + 'px';
            this.toolbar.style.left = (rect.left + window.scrollX + rect.width / 2 - 120) + 'px';
            this.toolbar.classList.add('active');

            // Update active states
            this._updateToolbarStates();
        }

        _hideToolbar() {
            if (this.toolbar) {
                this.toolbar.classList.remove('active');
                this._linkInput.classList.remove('active');
            }
        }

        _updateToolbarStates() {
            ['bold', 'italic', 'underline', 'strikeThrough'].forEach(cmd => {
                const btn = this._toolbarBtnMap[cmd];
                if (btn) {
                    btn.classList.toggle('is-active', document.queryCommandState(cmd));
                }
            });
        }

        _execToolbarCmd(cmd) {
            if (cmd === 'link') {
                this._linkInput.classList.add('active');
                const linkField = document.getElementById('be-link-url');
                linkField.value = '';
                // Check if already linked
                const sel = window.getSelection();
                if (sel && sel.rangeCount > 0) {
                    const anchor = sel.anchorNode.parentElement.closest('a');
                    if (anchor) {
                        linkField.value = anchor.href;
                    }
                }
                setTimeout(() => linkField.focus(), 50);
                return;
            }

            if (cmd === 'h2' || cmd === 'h3') {
                // Convert current block to heading
                const sel = window.getSelection();
                if (sel && sel.anchorNode) {
                    const blockEl = sel.anchorNode.closest ? sel.anchorNode.closest('.be-block') :
                        (sel.anchorNode.parentElement ? sel.anchorNode.parentElement.closest('.be-block') : null);
                    if (blockEl) {
                        const blockId = blockEl.getAttribute('data-block-id');
                        const level = cmd === 'h2' ? 2 : 3;
                        this._convertBlock(blockId, 'heading', { level });
                        this._hideToolbar();
                    }
                }
                return;
            }

            document.execCommand(cmd, false, null);
            this._updateToolbarStates();
            
            // Update block data
            const sel = window.getSelection();
            if (sel && sel.anchorNode) {
                const contentEl = sel.anchorNode.closest ? sel.anchorNode.closest('.be-block-content') :
                    (sel.anchorNode.parentElement ? sel.anchorNode.parentElement.closest('.be-block-content') : null);
                if (contentEl) {
                    const blockEl = contentEl.closest('.be-block');
                    if (blockEl) {
                        const blockId = blockEl.getAttribute('data-block-id');
                        const block = this.blocks.find(b => b.id === blockId);
                        if (block) {
                            block.content = contentEl.innerHTML;
                            this._syncHidden();
                        }
                    }
                }
            }
        }

        _applyLink(url) {
            if (!url) {
                document.execCommand('unlink');
            } else {
                if (!url.startsWith('http') && !url.startsWith('/')) {
                    url = 'https://' + url;
                }
                this._restoreSelection();
                document.execCommand('createLink', false, url);
                // Make links open in new tab
                const sel = window.getSelection();
                if (sel && sel.anchorNode) {
                    const anchor = sel.anchorNode.parentElement.closest('a') || 
                                   (sel.anchorNode.nodeType === Node.ELEMENT_NODE ? sel.anchorNode.querySelector('a') : null);
                    if (anchor) {
                        anchor.setAttribute('target', '_blank');
                        anchor.setAttribute('rel', 'noopener noreferrer');
                    }
                }
            }
            this._linkInput.classList.remove('active');

            // Update block data
            const sel2 = window.getSelection();
            if (sel2 && sel2.anchorNode) {
                const contentEl = sel2.anchorNode.closest ? sel2.anchorNode.closest('.be-block-content') :
                    (sel2.anchorNode.parentElement ? sel2.anchorNode.parentElement.closest('.be-block-content') : null);
                if (contentEl) {
                    const blockEl = contentEl.closest('.be-block');
                    if (blockEl) {
                        const blockId = blockEl.getAttribute('data-block-id');
                        const block = this.blocks.find(b => b.id === blockId);
                        if (block) {
                            block.content = contentEl.innerHTML;
                            this._syncHidden();
                        }
                    }
                }
            }
        }

        _saveSelection() {
            const sel = window.getSelection();
            if (sel.rangeCount > 0) {
                this._savedRange = sel.getRangeAt(0).cloneRange();
            }
        }

        _restoreSelection() {
            if (this._savedRange) {
                const sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(this._savedRange);
            }
        }

        // ── Block operations ──
        _removeBlock(blockId) {
            const idx = this.blocks.findIndex(b => b.id === blockId);
            if (idx === -1) return;

            // Don't remove last block
            if (this.blocks.length <= 1) {
                const block = this.blocks[0];
                block.type = 'paragraph';
                block.content = '';
                delete block.imageUrl;
                delete block.caption;
                delete block.level;
                delete block.listType;
                const dom = this.body.querySelector(`[data-block-id="${blockId}"]`);
                if (dom) {
                    const newDom = this._renderBlock(block);
                    dom.replaceWith(newDom);
                    const editable = newDom.querySelector('[contenteditable]');
                    if (editable) editable.focus();
                }
                this._updateStats();
                this._syncHidden();
                return;
            }

            this.blocks.splice(idx, 1);
            const dom = this.body.querySelector(`[data-block-id="${blockId}"]`);
            if (dom) dom.remove();

            // Focus adjacent block
            if (idx > 0) {
                this._focusBlock(this.blocks[idx - 1].id, 'end');
            } else if (this.blocks.length > 0) {
                this._focusBlock(this.blocks[0].id, 'start');
            }

            this._updateStats();
            this._syncHidden();
        }

        _moveBlock(blockId, direction) {
            const idx = this.blocks.findIndex(b => b.id === blockId);
            if (idx === -1) return;
            const newIdx = idx + direction;
            if (newIdx < 0 || newIdx >= this.blocks.length) return;

            // Swap in data
            [this.blocks[idx], this.blocks[newIdx]] = [this.blocks[newIdx], this.blocks[idx]];

            // Swap in DOM
            const dom = this.body.querySelector(`[data-block-id="${blockId}"]`);
            const otherDom = this.body.querySelectorAll('.be-block')[newIdx];
            if (dom && otherDom) {
                if (direction < 0) {
                    this.body.insertBefore(dom, otherDom);
                } else {
                    this.body.insertBefore(otherDom, dom);
                }
            }

            this._syncHidden();
        }

        _convertBlock(blockId, newType, opts = {}) {
            const block = this.blocks.find(b => b.id === blockId);
            if (!block) return;

            const oldContent = block.content || '';
            
            block.type = newType;
            block.level = opts.level || undefined;
            block.listType = opts.listType || undefined;
            
            // Keep content (for heading/paragraph conversion)
            if (newType === 'list') {
                const tag = opts.listType === 'ol' ? 'ol' : 'ul';
                // Wrap content in list if it isn't already
                if (!oldContent.startsWith('<' + tag)) {
                    block.content = '<' + tag + '><li>' + (oldContent || '') + '</li></' + tag + '>';
                }
            } else if (newType === 'image') {
                block.content = '';
                block.imageUrl = null;
                block.caption = '';
            } else if (newType === 'divider') {
                block.content = '';
            } else {
                // Strip list tags if converting from list
                if (oldContent.match(/^<[ou]l>/)) {
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = oldContent;
                    const items = tempDiv.querySelectorAll('li');
                    block.content = Array.from(items).map(li => li.innerHTML).join('<br>');
                }
            }

            // Re-render the block DOM
            const dom = this.body.querySelector(`[data-block-id="${blockId}"]`);
            if (dom) {
                const newDom = this._renderBlock(block);
                dom.replaceWith(newDom);
                const editable = newDom.querySelector('[contenteditable]');
                if (editable) {
                    editable.focus();
                    // Place cursor at end
                    const range = document.createRange();
                    const sel = window.getSelection();
                    range.selectNodeContents(editable);
                    range.collapse(false);
                    sel.removeAllRanges();
                    sel.addRange(range);
                }
            }

            this._syncHidden();
        }

        // ── Drag & Drop ──
        _onDragStart(e, blockId) {
            this.dragState = blockId;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', blockId);
            const dom = this.body.querySelector(`[data-block-id="${blockId}"]`);
            if (dom) {
                setTimeout(() => dom.classList.add('is-dragging'), 0);
            }
        }

        _onDragOver(e, blockId) {
            if (!this.dragState || this.dragState === blockId) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
        }

        _onDrop(e, targetBlockId) {
            e.preventDefault();
            if (!this.dragState || this.dragState === targetBlockId) return;

            const sourceIdx = this.blocks.findIndex(b => b.id === this.dragState);
            const targetIdx = this.blocks.findIndex(b => b.id === targetBlockId);
            if (sourceIdx === -1 || targetIdx === -1) return;

            // Remove source and insert at target
            const [movedBlock] = this.blocks.splice(sourceIdx, 1);
            const adjustedTarget = sourceIdx < targetIdx ? targetIdx - 1 : targetIdx;
            this.blocks.splice(adjustedTarget, 0, movedBlock);

            // Rebuild DOM order
            this._rebuildBlockDom();
            this._syncHidden();
        }

        _onDragEnd() {
            if (this.dragState) {
                const dom = this.body.querySelector(`[data-block-id="${this.dragState}"]`);
                if (dom) dom.classList.remove('is-dragging');
                this.dragState = null;
            }
        }

        _rebuildBlockDom() {
            // Re-render all blocks in correct order
            const fragment = document.createDocumentFragment();
            this.blocks.forEach(b => {
                const existing = this.body.querySelector(`[data-block-id="${b.id}"]`);
                if (existing) {
                    fragment.appendChild(existing);
                } else {
                    fragment.appendChild(this._renderBlock(b));
                }
            });
            this.body.innerHTML = '';
            this.body.appendChild(fragment);
        }

        // ── Focus helpers ──
        _focusBlock(blockId, pos = 'end') {
            const dom = this.body.querySelector(`[data-block-id="${blockId}"] [contenteditable]`);
            if (!dom) return;
            dom.focus();
            if (pos === 'end') {
                const range = document.createRange();
                const sel = window.getSelection();
                range.selectNodeContents(dom);
                range.collapse(false);
                sel.removeAllRanges();
                sel.addRange(range);
            } else {
                const range = document.createRange();
                const sel = window.getSelection();
                range.selectNodeContents(dom);
                range.collapse(true);
                sel.removeAllRanges();
                sel.addRange(range);
            }
        }

        _focusPrevBlock(blockId) {
            const idx = this.blocks.findIndex(b => b.id === blockId);
            if (idx > 0) {
                this._focusBlock(this.blocks[idx - 1].id, 'end');
            }
        }

        _focusNextBlock(blockId) {
            const idx = this.blocks.findIndex(b => b.id === blockId);
            if (idx < this.blocks.length - 1) {
                this._focusBlock(this.blocks[idx + 1].id, 'start');
            }
        }

        // ── Cursor helpers ──
        _isCursorAtStart(el) {
            const sel = window.getSelection();
            if (!sel || !sel.rangeCount) return false;
            const range = sel.getRangeAt(0);
            if (!range.collapsed) return false;

            const preRange = document.createRange();
            preRange.selectNodeContents(el);
            preRange.setEnd(range.startContainer, range.startOffset);
            return preRange.toString().length === 0;
        }

        _isCursorAtEnd(el) {
            const sel = window.getSelection();
            if (!sel || !sel.rangeCount) return false;
            const range = sel.getRangeAt(0);
            if (!range.collapsed) return false;

            const postRange = document.createRange();
            postRange.selectNodeContents(el);
            postRange.setStart(range.endContainer, range.endOffset);
            return postRange.toString().length === 0;
        }

        _setCursorAtPosition(el, charOffset) {
            const range = document.createRange();
            const sel = window.getSelection();
            
            const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null, false);
            let currentOffset = 0;
            let node;
            
            while (node = walker.nextNode()) {
                if (currentOffset + node.length >= charOffset) {
                    range.setStart(node, charOffset - currentOffset);
                    range.collapse(true);
                    sel.removeAllRanges();
                    sel.addRange(range);
                    return;
                }
                currentOffset += node.length;
            }
            
            // Fallback: place at end
            range.selectNodeContents(el);
            range.collapse(false);
            sel.removeAllRanges();
            sel.addRange(range);
        }

        // ── Content checks ──
        _isContentEmpty(el) {
            const text = el.textContent.trim();
            return text === '' || text === '\n';
        }

        _isBlockEmpty(block) {
            if (block.type === 'image') return !block.imageUrl;
            if (block.type === 'divider') return false;
            if (!block.content) return true;
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = block.content;
            return tempDiv.textContent.trim() === '';
        }

        _getListItemCount(el) {
            return el.querySelectorAll('li').length;
        }

        _getPlaceholder(block) {
            switch (block.type) {
                case 'heading':
                    return `Heading ${block.level || 2}`;
                case 'paragraph':
                    return 'Ketik teks di sini, atau tekan / untuk menu blok...';
                case 'quote':
                    return 'Tulis kutipan...';
                case 'list':
                    return '';
                default:
                    return 'Ketik di sini...';
            }
        }

        // ── Serialize blocks → HTML ──
        _serialize() {
            let html = '';
            this.blocks.forEach(block => {
                switch (block.type) {
                    case 'paragraph':
                        if (block.content && block.content.trim() && block.content.trim() !== '<br>') {
                            html += '<p>' + block.content + '</p>\n';
                        }
                        break;

                    case 'heading': {
                        const tag = 'h' + (block.level || 2);
                        if (block.content && block.content.trim()) {
                            html += '<' + tag + '>' + block.content + '</' + tag + '>\n';
                        }
                        break;
                    }

                    case 'image':
                        if (block.imageUrl) {
                            html += '<figure>';
                            html += '<img src="' + block.imageUrl + '" alt="' + (block.caption || '').replace(/"/g, '&quot;') + '">';
                            if (block.caption) {
                                html += '<figcaption>' + block.caption + '</figcaption>';
                            }
                            html += '</figure>\n';
                        }
                        break;

                    case 'list':
                        if (block.content && block.content.trim()) {
                            html += block.content + '\n';
                        }
                        break;

                    case 'quote':
                        if (block.content && block.content.trim()) {
                            html += '<blockquote>' + block.content + '</blockquote>\n';
                        }
                        break;

                    case 'divider':
                        html += '<hr>\n';
                        break;
                }
            });
            return html;
        }

        // ── Deserialize HTML → blocks ──
        _deserialize(html) {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = html;

            const parsedBlocks = this._parseHtmlToBlocks(tempDiv);

            parsedBlocks.forEach(pb => {
                const id = uid();
                const blockData = { id, ...pb };
                this.blocks.push(blockData);
                this.body.appendChild(this._renderBlock(blockData));
            });

            this._updateStats();
        }

        // ── Sync to hidden input ──
        _syncHidden() {
            if (this.hiddenInput) {
                this.hiddenInput.value = this._serialize();
            }
        }

        // ── Update stats ──
        _updateStats() {
            const wordCount = document.getElementById('be-word-count');
            const blockCount = document.getElementById('be-block-count');
            if (!wordCount || !blockCount) return;

            let totalWords = 0;
            this.blocks.forEach(b => {
                if (b.content) {
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = b.content;
                    const text = tempDiv.textContent.trim();
                    if (text) {
                        totalWords += text.split(/\s+/).filter(w => w.length > 0).length;
                    }
                }
                if (b.caption) {
                    totalWords += b.caption.split(/\s+/).filter(w => w.length > 0).length;
                }
            });

            wordCount.textContent = totalWords + ' kata';
            blockCount.textContent = this.blocks.length + ' blok';
        }

        // ── Global events ──
        _attachGlobalEvents() {
            // Selection change → show/hide toolbar
            document.addEventListener('selectionchange', () => {
                if (this._slashMenuActive) return;
                
                const sel = window.getSelection();
                if (sel && !sel.isCollapsed) {
                    this._saveSelection();
                    clearTimeout(this._toolbarTimer);
                    this._toolbarTimer = setTimeout(() => this._showToolbar(), 150);
                } else {
                    clearTimeout(this._toolbarTimer);
                    this._toolbarTimer = setTimeout(() => this._hideToolbar(), 200);
                }
            });

            // Handle form submission - ensure content is synced
            const form = this.container.closest('form');
            if (form) {
                form.addEventListener('submit', () => {
                    this._syncHidden();
                });
            }
        }
    }

    // Export to global scope
    window.BlockEditor = BlockEditor;
})();
