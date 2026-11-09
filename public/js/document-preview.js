/**
 * Aperçu global des documents.
 *
 * 1. Tout lien pointant vers un fichier stocké (/storage/...) et prévisualisable
 *    (PDF, image, texte, vidéo, audio) s'ouvre dans une fenêtre d'aperçu au lieu
 *    d'être téléchargé. Ctrl/Cmd/Shift + clic, clic molette, l'attribut `download`
 *    ou `data-no-preview` conservent le comportement natif.
 * 2. Tout <input type="file"> affiche un aperçu des fichiers sélectionnés dès
 *    leur choix, avant même l'enregistrement (désactivable via `data-no-preview`).
 *
 * API publique : window.DocPreview.open(url, name, mimeType)
 */
(function () {
    'use strict';

    var IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'avif'];
    var PDF_EXT = ['pdf'];
    var TEXT_EXT = ['txt', 'csv', 'log', 'json', 'xml', 'md'];
    var VIDEO_EXT = ['mp4', 'webm', 'ogv', 'mov'];
    var AUDIO_EXT = ['mp3', 'wav', 'ogg', 'm4a'];

    function extOf(name) {
        var clean = String(name || '').split(/[?#]/)[0];
        var m = clean.match(/\.([a-z0-9]+)$/i);
        return m ? m[1].toLowerCase() : '';
    }

    function kindOf(name, mime) {
        mime = mime || '';
        var ext = extOf(name);
        if (mime.indexOf('image/') === 0 || IMAGE_EXT.indexOf(ext) !== -1) return 'image';
        if (mime === 'application/pdf' || PDF_EXT.indexOf(ext) !== -1) return 'pdf';
        if (mime.indexOf('video/') === 0 || VIDEO_EXT.indexOf(ext) !== -1) return 'video';
        if (mime.indexOf('audio/') === 0 || AUDIO_EXT.indexOf(ext) !== -1) return 'audio';
        if (mime.indexOf('text/') === 0 || TEXT_EXT.indexOf(ext) !== -1) return 'text';
        return 'other';
    }

    function iconOf(kind, name) {
        var ext = extOf(name);
        if (kind === 'image') return 'bi-file-earmark-image text-primary';
        if (kind === 'pdf') return 'bi-file-earmark-pdf text-danger';
        if (kind === 'video') return 'bi-file-earmark-play text-info';
        if (kind === 'audio') return 'bi-file-earmark-music text-info';
        if (['doc', 'docx', 'odt', 'rtf'].indexOf(ext) !== -1) return 'bi-file-earmark-word text-primary';
        if (['xls', 'xlsx', 'ods', 'csv'].indexOf(ext) !== -1) return 'bi-file-earmark-excel text-success';
        return 'bi-file-earmark text-secondary';
    }

    function formatSize(bytes) {
        if (!bytes && bytes !== 0) return '';
        var units = ['o', 'Ko', 'Mo', 'Go'];
        var i = 0;
        while (bytes >= 1024 && i < units.length - 1) { bytes /= 1024; i++; }
        return (i === 0 ? bytes : bytes.toFixed(1)) + ' ' + units[i];
    }

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) {
            if (k === 'class') node.className = attrs[k];
            else if (k === 'text') node.textContent = attrs[k];
            else if (k === 'style') node.style.cssText = attrs[k];
            else node.setAttribute(k, attrs[k]);
        });
        (children || []).forEach(function (c) { if (c) node.appendChild(c); });
        return node;
    }

    /* ------------------------------------------------------------------ */
    /* Fenêtre d'aperçu                                                    */
    /* ------------------------------------------------------------------ */

    var overlay, bodyBox, titleBox, openBtn, downloadBtn, lastFocus;

    function buildOverlay() {
        if (overlay) return;

        titleBox = el('div', { class: 'doc-preview-title text-truncate' });
        openBtn = el('a', { class: 'btn btn-sm btn-outline-light', target: '_blank', rel: 'noopener', 'data-no-preview': '', title: 'Ouvrir dans un nouvel onglet' },
            [el('i', { class: 'bi bi-box-arrow-up-right' }), el('span', { class: 'd-none d-sm-inline ms-1', text: 'Nouvel onglet' })]);
        downloadBtn = el('a', { class: 'btn btn-sm btn-light', 'data-no-preview': '', title: 'Télécharger' },
            [el('i', { class: 'bi bi-download' }), el('span', { class: 'd-none d-sm-inline ms-1', text: 'Télécharger' })]);
        var closeBtn = el('button', { type: 'button', class: 'btn btn-sm btn-outline-light', title: 'Fermer (Échap)', 'aria-label': 'Fermer' },
            [el('i', { class: 'bi bi-x-lg' })]);
        closeBtn.addEventListener('click', close);

        var header = el('div', { class: 'doc-preview-header' }, [
            el('i', { class: 'bi bi-eye me-2' }), titleBox,
            el('div', { class: 'doc-preview-actions' }, [openBtn, downloadBtn, closeBtn])
        ]);
        bodyBox = el('div', { class: 'doc-preview-body' });

        overlay = el('div', { class: 'doc-preview-overlay', role: 'dialog', 'aria-modal': 'true', 'aria-label': 'Aperçu du document', hidden: '' }, [
            el('div', { class: 'doc-preview-dialog' }, [header, bodyBox])
        ]);
        overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && overlay && !overlay.hidden) { e.stopPropagation(); close(); }
        }, true);

        document.body.appendChild(overlay);
    }

    function open(url, name, mime) {
        buildOverlay();
        name = name || decodeURIComponent(String(url).split(/[?#]/)[0].split('/').pop() || 'Document');
        var kind = kindOf(name, mime) !== 'other' ? kindOf(name, mime) : kindOf(url, mime);

        titleBox.textContent = name;
        titleBox.title = name;
        openBtn.href = url;
        downloadBtn.href = url;
        downloadBtn.setAttribute('download', name);
        bodyBox.innerHTML = '';

        var content;
        if (kind === 'image') {
            content = el('img', { src: url, alt: name, class: 'doc-preview-image' });
        } else if (kind === 'pdf' || kind === 'text') {
            content = el('iframe', { src: url, title: name, class: 'doc-preview-frame' });
        } else if (kind === 'video') {
            content = el('video', { src: url, controls: '', class: 'doc-preview-image' });
        } else if (kind === 'audio') {
            content = el('audio', { src: url, controls: '' });
        } else {
            content = el('div', { class: 'text-center text-white-50 p-5' }, [
                el('i', { class: 'bi ' + iconOf(kind, name).split(' ')[0] + ' d-block mb-3', style: 'font-size:4rem' }),
                el('p', { class: 'mb-3', text: "L'aperçu n'est pas disponible pour ce type de fichier." }),
                el('a', { href: url, download: name, class: 'btn btn-light', 'data-no-preview': '' },
                    [el('i', { class: 'bi bi-download me-1' }), document.createTextNode('Télécharger le fichier')])
            ]);
        }
        bodyBox.appendChild(content);

        lastFocus = document.activeElement;
        overlay.hidden = false;
        document.body.classList.add('doc-preview-open');
        overlay.querySelector('.doc-preview-actions button').focus();
    }

    function close() {
        if (!overlay || overlay.hidden) return;
        overlay.hidden = true;
        bodyBox.innerHTML = '';
        document.body.classList.remove('doc-preview-open');
        if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
    }

    /* ------------------------------------------------------------------ */
    /* 1. Interception des liens vers les fichiers stockés                 */
    /* ------------------------------------------------------------------ */

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        var link = e.target.closest && e.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || link.closest('[data-no-preview]')) return;

        var href = link.getAttribute('href');
        if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;

        var url;
        try { url = new URL(link.href, window.location.href); } catch (err) { return; }
        var isStored = url.origin === window.location.origin && url.pathname.indexOf('/storage/') !== -1;
        var isBlob = url.protocol === 'blob:';
        if (!isStored && !isBlob && !link.hasAttribute('data-preview')) return;

        var name = link.getAttribute('data-preview-name') || decodeURIComponent(url.pathname.split('/').pop());
        if (kindOf(name, link.getAttribute('data-preview-type')) === 'other') return; // docx, xlsx… : comportement natif

        e.preventDefault();
        open(url.href, name, link.getAttribute('data-preview-type'));
    });

    /* ------------------------------------------------------------------ */
    /* 2. Aperçu des fichiers sélectionnés dans les formulaires            */
    /* ------------------------------------------------------------------ */

    var selections = new WeakMap(); // input -> [{ file, url }]

    function revoke(input) {
        (selections.get(input) || []).forEach(function (s) { URL.revokeObjectURL(s.url); });
        selections.delete(input);
    }

    function anchorOf(input) {
        // Place l'aperçu après le groupe de saisie s'il existe, sinon après l'input.
        return input.closest('.input-group') || input;
    }

    function existingPreview(input) {
        var next = anchorOf(input).nextElementSibling;
        return next && next.classList.contains('doc-upload-preview') && next.__input === input ? next : null;
    }

    function renderPreview(input) {
        var items = selections.get(input);
        var current = existingPreview(input);
        if (!items || !items.length) { if (current) current.remove(); return; }
        if (current) return;

        var box = el('div', { class: 'doc-upload-preview', 'wire:ignore': '' });
        box.__input = input;

        items.forEach(function (s) {
            var kind = kindOf(s.file.name, s.file.type);
            var thumb;
            if (kind === 'image') {
                thumb = el('img', { src: s.url, alt: '', class: 'doc-upload-thumb' });
            } else if (kind === 'pdf') {
                thumb = el('div', { class: 'doc-upload-thumb doc-upload-thumb-pdf' }, [
                    el('iframe', { src: s.url + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH', tabindex: '-1', 'aria-hidden': 'true' })
                ]);
            } else {
                thumb = el('div', { class: 'doc-upload-thumb doc-upload-thumb-icon' }, [el('i', { class: 'bi ' + iconOf(kind, s.file.name) })]);
            }

            var canPreview = kind !== 'other';
            var item = el(canPreview ? 'button' : 'div', canPreview
                ? { type: 'button', class: 'doc-upload-item', title: 'Cliquer pour agrandir l\'aperçu' }
                : { class: 'doc-upload-item', title: 'Aperçu non disponible pour ce type de fichier' }, [
                thumb,
                el('div', { class: 'doc-upload-meta' }, [
                    el('div', { class: 'doc-upload-name text-truncate', text: s.file.name }),
                    el('div', { class: 'doc-upload-size', text: formatSize(s.file.size) + (canPreview ? ' · Aperçu' : '') })
                ])
            ]);
            if (canPreview) {
                item.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    open(s.url, s.file.name, s.file.type);
                });
            }
            box.appendChild(item);
        });

        anchorOf(input).insertAdjacentElement('afterend', box);
    }

    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input || input.tagName !== 'INPUT' || input.type !== 'file' || input.hasAttribute('data-no-preview')) return;

        revoke(input);
        var current = existingPreview(input);
        if (current) current.remove();

        var files = Array.prototype.slice.call(input.files || []);
        if (!files.length) return;
        selections.set(input, files.map(function (f) { return { file: f, url: URL.createObjectURL(f) }; }));
        renderPreview(input);
    }, true);

    // Livewire peut supprimer l'aperçu injecté lors d'un re-rendu : on le restaure
    // tant que l'input conserve sa sélection, et on libère la mémoire sinon.
    var refreshQueued = false;
    function refreshAll() {
        refreshQueued = false;
        document.querySelectorAll('input[type="file"]').forEach(function (input) {
            if (!selections.has(input)) return;
            if (!input.files || !input.files.length) {
                revoke(input);
                var stale = existingPreview(input);
                if (stale) stale.remove();
                return;
            }
            renderPreview(input);
        });
        // Aperçus orphelins (input retiré du DOM ou déplacé)
        document.querySelectorAll('.doc-upload-preview').forEach(function (box) {
            if (!box.__input || !box.__input.isConnected || existingPreview(box.__input) !== box) box.remove();
        });
    }
    function queueRefresh() {
        if (refreshQueued) return;
        refreshQueued = true;
        requestAnimationFrame(refreshAll);
    }

    document.addEventListener('livewire:init', function () {
        if (!window.Livewire || typeof window.Livewire.hook !== 'function') return;
        window.Livewire.hook('commit', function (payload) {
            if (payload && typeof payload.succeed === 'function') payload.succeed(function () { setTimeout(queueRefresh, 0); });
        });
    });
    document.addEventListener('livewire:navigated', queueRefresh);

    window.DocPreview = { open: open, close: close };
})();
