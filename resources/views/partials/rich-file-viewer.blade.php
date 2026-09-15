@once
<style>
.fv-modal {
    position:fixed; inset:0; z-index:10050; display:none; align-items:center; justify-content:center;
    padding:18px; background:rgba(8,16,14,.78); backdrop-filter:blur(10px);
}
.fv-modal.is-open { display:flex; }
.fv-box {
    width:min(1080px,100%); max-height:92vh; display:flex; flex-direction:column;
    background:#fff; color:#12332c; border:0; border-radius:24px; overflow:hidden;
    box-shadow:0 30px 80px rgba(0,0,0,.28);
}
.fv-hd, .fv-ft { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:14px 18px; }
.fv-hd { background:#0b1714; color:#f4fbf8; }
.fv-ft { border-top:1px solid #e6efec; background:#f7fbfa; }
.fv-hd h3 { margin:0; font-size:14px; font-weight:800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.fv-body { padding:18px; overflow:auto; min-height:240px; background:#f3f8f6; }
.fv-body img { max-width:100%; max-height:72vh; display:block; margin:0 auto; border-radius:16px; box-shadow:0 16px 40px rgba(0,0,0,.12); }
.fv-body iframe, .fv-body video { width:100%; height:70vh; border:0; border-radius:16px; background:#0b1714; }
.fv-empty { text-align:center; padding:56px 18px; color:#6b7f79; }
.fv-btn {
    display:inline-flex; align-items:center; gap:7px; border-radius:999px; padding:8px 13px;
    font-size:13px; font-weight:800; text-decoration:none; border:0;
    background:#eaf6f2; color:#12332c; cursor:pointer; font-family:inherit;
}
.fv-hd .fv-btn { background:rgba(255,255,255,.1); color:#fff; }
.fv-btn.primary { background:#0e7c6b; color:#fff; border-color:transparent; }
.fv-doc { background:#fff; color:#1e293b; padding:28px 32px; border-radius:12px; line-height:1.7; font-size:15px; }
.fv-doc img { max-width:100%; height:auto; }
.fv-doc table { width:100%; border-collapse:collapse; margin:12px 0; }
.fv-doc td, .fv-doc th { border:1px solid #e2e8f0; padding:6px 8px; }
.fv-sheet { overflow:auto; background:#fff; border-radius:12px; }
.fv-sheet table { width:100%; border-collapse:collapse; font-size:13px; color:#1e293b; }
.fv-sheet th, .fv-sheet td { border:1px solid #e2e8f0; padding:6px 8px; white-space:nowrap; }
.fv-sheet th { background:#f1f5f9; font-weight:800; }
.fv-sheet h4 { margin:0; padding:10px 12px; font-size:13px; color:#0f172a; border-bottom:1px solid #e2e8f0; }
.fv-slide { background:#fff; color:#1e293b; border:1px solid #e2e8f0; border-radius:12px; padding:16px 18px; margin-bottom:10px; }
.fv-slide h4 { margin:0 0 8px; font-size:12px; letter-spacing:.06em; text-transform:uppercase; color:#64748b; }
.fv-slide p { margin:0; white-space:pre-wrap; line-height:1.6; }
.fv-zip { list-style:none; margin:0; padding:0; }
.fv-zip li { padding:8px 0; border-bottom:1px solid var(--line, var(--border, #e2e8f0)); font-size:13px; }
</style>

<div class="fv-modal" id="fvModal">
    <div class="fv-box" role="dialog" aria-modal="true" aria-labelledby="fvTitle">
        <div class="fv-hd">
            <h3 id="fvTitle">File viewer</h3>
            <button type="button" class="fv-btn" id="fvClose" aria-label="Close"><i class="fas fa-times"></i></button>
        </div>
        <div class="fv-body" id="fvBody"></div>
        <div class="fv-ft">
            <div style="display:flex;gap:6px;">
                <button type="button" class="fv-btn" id="fvPrev" aria-label="Previous"><i class="fas fa-arrow-left"></i></button>
                <button type="button" class="fv-btn" id="fvNext" aria-label="Next"><i class="fas fa-arrow-right"></i></button>
            </div>
            <a class="fv-btn" id="fvDownload" href="#"><i class="fas fa-download"></i> Download</a>
            <button type="button" class="fv-btn primary" id="fvDone">Close</button>
        </div>
    </div>
</div>

@verbatim
<script>
(function () {
    if (window.__richFileViewerBound) return;
    window.__richFileViewerBound = true;

    var modal = document.getElementById('fvModal');
    var title = document.getElementById('fvTitle');
    var body = document.getElementById('fvBody');
    var download = document.getElementById('fvDownload');
    var groupButtons = [];
    var current = 0;
    if (!modal) return;
    document.body.appendChild(modal);

    function loading() { return '<div class="fv-empty">Loading preview…</div>'; }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (ch) {
            return ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' })[ch];
        });
    }

    function unsupported(name, dl, extra) {
        return '<div class="fv-empty"><div style="font-weight:800;color:var(--ink);margin:8px 0 4px;">Preview not available</div>'
            + '<p>' + (extra || 'This file type cannot be opened in the browser.') + '</p>'
            + '<a class="fv-btn primary" href="' + escapeHtml(dl) + '">Download ' + escapeHtml(name) + '</a></div>';
    }

    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            if (document.querySelector('script[data-fv-lib="'+src+'"]')) return resolve();
            var s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.setAttribute('data-fv-lib', src);
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    function fetchBuffer(url) {
        return fetch(url, { credentials: 'same-origin' }).then(function (res) {
            if (!res.ok) throw new Error('fail');
            return res.arrayBuffer();
        });
    }

    function extOf(name) {
        var parts = String(name || '').split('.');
        return parts.length > 1 ? parts.pop().toLowerCase() : '';
    }

    function fileKind(name, mime) {
        var ext = extOf(name);
        mime = String(mime || '').toLowerCase();
        if (mime.indexOf('image/') === 0 || ['jpg','jpeg','png','gif','webp','svg','bmp','heic','heif'].indexOf(ext) !== -1) return 'image';
        if (mime === 'application/pdf' || ext === 'pdf') return 'pdf';
        if (mime.indexOf('video/') === 0 || ['mp4','webm','ogv','mov','m4v'].indexOf(ext) !== -1) return 'video';
        if (mime.indexOf('audio/') === 0 || ['mp3','wav','ogg','aac','m4a','flac'].indexOf(ext) !== -1) return 'audio';
        if (['doc','docx'].indexOf(ext) !== -1 || mime.indexOf('word') !== -1 || mime.indexOf('msword') !== -1) return 'word';
        if (['xls','xlsx','csv'].indexOf(ext) !== -1 || mime.indexOf('excel') !== -1 || mime.indexOf('spreadsheet') !== -1 || mime === 'text/csv') return 'sheet';
        if (['ppt','pptx'].indexOf(ext) !== -1 || mime.indexOf('powerpoint') !== -1 || mime.indexOf('presentation') !== -1) return 'slides';
        if (ext === 'zip' || mime === 'application/zip') return 'archive';
        if (mime.indexOf('text/') === 0 || ['txt','json','xml','md','log','html','css','js'].indexOf(ext) !== -1) return 'text';
        return 'other';
    }

    function fileFromBtn(btn) {
        return {
            name: btn.getAttribute('data-name') || btn.getAttribute('data-file-name') || 'File',
            type: btn.getAttribute('data-type') || btn.getAttribute('data-file-type') || '',
            kind: btn.getAttribute('data-kind') || '',
            view: btn.getAttribute('data-view') || btn.getAttribute('data-view-url') || '',
            download: btn.getAttribute('data-dl') || btn.getAttribute('data-dl-url') || btn.getAttribute('data-view') || ''
        };
    }

    function closeViewer() {
        modal.classList.remove('is-open');
        body.innerHTML = '';
        document.body.style.overflow = '';
    }

    function openAt(index) {
        if (!groupButtons.length) return;
        current = (index + groupButtons.length) % groupButtons.length;
        renderFile(fileFromBtn(groupButtons[current]));
    }

    function openFromButton(btn) {
        var group = btn.closest('[data-fv-group]');
        groupButtons = group ? Array.prototype.slice.call(group.querySelectorAll('[data-fv-open], .view-file-btn')) : [btn];
        current = Math.max(0, groupButtons.indexOf(btn));
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        renderFile(fileFromBtn(btn));
    }

    function renderFile(file) {
        var name = file.name || 'File';
        var view = file.view || '';
        var dl = file.download || view;
        var kind = file.kind || fileKind(name, file.type);
        var ext = extOf(name);
        title.textContent = name;
        download.href = dl;

        if (kind === 'image') { body.innerHTML = '<img src="' + view + '" alt="' + escapeHtml(name) + '">'; return; }
        if (kind === 'pdf') { body.innerHTML = '<iframe src="' + view + '" title="' + escapeHtml(name) + '"></iframe>'; return; }
        if (kind === 'video') { body.innerHTML = '<video controls autoplay src="' + view + '"></video>'; return; }
        if (kind === 'audio') {
            body.innerHTML = '<div class="fv-empty"><div style="font-weight:800;color:var(--ink);margin:10px 0;">' + escapeHtml(name) + '</div>'
                + '<audio controls autoplay src="' + view + '" style="width:min(420px,100%);"></audio></div>';
            return;
        }
        if (kind === 'text') {
            body.innerHTML = loading();
            fetch(view, { credentials: 'same-origin' })
                .then(function (res) { if (!res.ok) throw new Error('fail'); return res.text(); })
                .then(function (text) {
                    body.innerHTML = '<pre style="margin:0;white-space:pre-wrap;word-break:break-word;font-size:13px;line-height:1.6;">' + escapeHtml(text) + '</pre>';
                })
                .catch(function () { body.innerHTML = unsupported(name, dl); });
            return;
        }
        if (kind === 'word') {
            if (ext === 'doc') {
                body.innerHTML = unsupported(name, dl, 'Legacy .doc files cannot be previewed. Save as .docx or download.');
                return;
            }
            body.innerHTML = loading();
            Promise.all([
                loadScript('https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.8.0/mammoth.browser.min.js'),
                fetchBuffer(view)
            ]).then(function (parts) {
                return mammoth.convertToHtml({ arrayBuffer: parts[1] }, {
                    convertImage: mammoth.images.imgElement(function (image) {
                        return image.read('base64').then(function (data) {
                            return { src: 'data:' + image.contentType + ';base64,' + data };
                        });
                    })
                });
            }).then(function (result) {
                body.innerHTML = '<div class="fv-doc">' + (result.value || '<p>This document is empty.</p>') + '</div>';
            }).catch(function () {
                body.innerHTML = unsupported(name, dl, 'Could not open this Word file in the browser.');
            });
            return;
        }
        if (kind === 'sheet') {
            body.innerHTML = loading();
            Promise.all([
                loadScript('https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js'),
                fetchBuffer(view)
            ]).then(function (parts) {
                var wb = XLSX.read(new Uint8Array(parts[1]), { type: 'array' });
                var html = '';
                wb.SheetNames.forEach(function (sheetName) {
                    html += '<div class="fv-sheet"><h4>' + escapeHtml(sheetName) + '</h4>' + XLSX.utils.sheet_to_html(wb.Sheets[sheetName]) + '</div>';
                });
                body.innerHTML = html || unsupported(name, dl);
            }).catch(function () {
                body.innerHTML = unsupported(name, dl, 'Could not open this spreadsheet in the browser.');
            });
            return;
        }
        if (kind === 'slides') {
            if (ext === 'ppt') {
                body.innerHTML = unsupported(name, dl, 'Legacy .ppt files cannot be previewed. Save as .pptx or download.');
                return;
            }
            body.innerHTML = loading();
            Promise.all([
                loadScript('https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js'),
                fetchBuffer(view)
            ]).then(function (parts) { return JSZip.loadAsync(parts[1]); })
            .then(function (zip) {
                var slideNames = Object.keys(zip.files)
                    .filter(function (n) { return /^ppt\/slides\/slide\d+\.xml$/i.test(n); })
                    .sort(function (a, b) {
                        return parseInt(a.match(/slide(\d+)/i)[1], 10) - parseInt(b.match(/slide(\d+)/i)[1], 10);
                    });
                return Promise.all(slideNames.map(function (path, i) {
                    return zip.files[path].async('string').then(function (xml) {
                        var texts = [];
                        xml.replace(/<a:t[^>]*>([^<]*)<\/a:t>/g, function (_, text) { texts.push(text); });
                        return '<div class="fv-slide"><h4>Slide ' + (i + 1) + '</h4><p>' + escapeHtml(texts.join('\n')) + '</p></div>';
                    });
                }));
            }).then(function (slides) {
                body.innerHTML = slides && slides.length ? slides.join('') : unsupported(name, dl, 'No readable slide text was found.');
            }).catch(function () {
                body.innerHTML = unsupported(name, dl, 'Could not open this PowerPoint file in the browser.');
            });
            return;
        }
        if (kind === 'archive') {
            body.innerHTML = loading();
            Promise.all([
                loadScript('https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js'),
                fetchBuffer(view)
            ]).then(function (parts) { return JSZip.loadAsync(parts[1]); })
            .then(function (zip) {
                var items = Object.keys(zip.files).filter(function (n) { return !zip.files[n].dir; });
                body.innerHTML = '<ul class="fv-zip">' + items.map(function (n) {
                    return '<li>' + escapeHtml(n) + '</li>';
                }).join('') + '</ul>';
            }).catch(function () {
                body.innerHTML = unsupported(name, dl, 'Could not list this archive.');
            });
            return;
        }
        body.innerHTML = unsupported(name, dl);
    }

    document.addEventListener('click', function (e) {
        var openBtn = e.target.closest('[data-fv-open], .view-file-btn');
        if (openBtn) {
            e.preventDefault();
            openFromButton(openBtn);
            return;
        }
        if (e.target.closest('#fvPrev')) { openAt(current - 1); return; }
        if (e.target.closest('#fvNext')) { openAt(current + 1); return; }
        if (e.target.closest('#fvClose') || e.target.closest('#fvDone')) { closeViewer(); return; }
        if (e.target === modal) closeViewer();
    });

    document.addEventListener('keydown', function (e) {
        if (!modal.classList.contains('is-open')) return;
        if (e.key === 'Escape') closeViewer();
        if (e.key === 'ArrowLeft') openAt(current - 1);
        if (e.key === 'ArrowRight') openAt(current + 1);
    });
})();
</script>
@endverbatim
@endonce
