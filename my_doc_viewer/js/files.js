(function (OCA) {
    'use strict';

    var App = {
        openOfficeOverlay: function (fileId, fileName) {
            var pdfUrl = OC.generateUrl('/apps/my_doc_viewer/convert/{fileId}', {fileId: fileId});
            var viewerUrl = OC.generateUrl('/apps/files_pdfviewer/?file={file}', {file: pdfUrl});
            var overlay = document.createElement('div');
            overlay.id = 'my-doc-viewer-overlay';
            overlay.innerHTML =
                '<div class="my-doc-viewer-backdrop"></div>' +
                '<section class="my-doc-viewer-panel my-doc-viewer-pdf-panel" role="dialog" aria-modal="true" aria-label="' +
                escapeHtml(fileName) + '">' +
                '<header class="my-doc-viewer-header">' +
                '<span class="my-doc-viewer-title">' + escapeHtml(fileName) + '</span>' +
                '<button type="button" class="my-doc-viewer-close" aria-label="Sluiten">×</button>' +
                '</header>' +
                '<iframe class="my-doc-viewer-pdf" title="Documentweergave" ' +
                'sandbox="allow-downloads allow-scripts allow-same-origin allow-popups allow-modals" ' +
                'src="' + viewerUrl + '"></iframe>' +
                '</section>';
            document.body.appendChild(overlay);
            var close = function () { overlay.remove(); };
            overlay.querySelector('.my-doc-viewer-close').addEventListener('click', close);
            overlay.querySelector('.my-doc-viewer-backdrop').addEventListener('click', close);
            document.addEventListener('keydown', function onKey(event) {
                if (event.key === 'Escape') {
                    close();
                    document.removeEventListener('keydown', onKey);
                }
            });
        },

        openTextOverlay: function (fileId, fileName) {
            var url = OC.generateUrl('/apps/my_doc_viewer/text/{fileId}', {fileId: fileId});
            fetch(url, {credentials: 'same-origin'}).then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.text();
            }).then(function (text) {
                var old = document.getElementById('my-doc-viewer-overlay');
                if (old) old.remove();

                var overlay = document.createElement('div');
                overlay.id = 'my-doc-viewer-overlay';
                overlay.innerHTML =
                    '<div class="my-doc-viewer-backdrop"></div>' +
                    '<section class="my-doc-viewer-panel" role="dialog" aria-modal="true" aria-label="' +
                    escapeHtml(fileName) + '">' +
                    '<header class="my-doc-viewer-header">' +
                    '<span class="my-doc-viewer-title">' + escapeHtml(fileName) + '</span>' +
                    '<button type="button" class="my-doc-viewer-close" aria-label="Sluiten">×</button>' +
                    '</header>' +
                    '<pre class="my-doc-viewer-text"></pre>' +
                    '</section>';
                document.body.appendChild(overlay);
                overlay.querySelector('.my-doc-viewer-text').textContent = text;
                var close = function () { overlay.remove(); };
                overlay.querySelector('.my-doc-viewer-close').addEventListener('click', close);
                overlay.querySelector('.my-doc-viewer-backdrop').addEventListener('click', close);
                document.addEventListener('keydown', function onKey(event) {
                    if (event.key === 'Escape') {
                        close();
                        document.removeEventListener('keydown', onKey);
                    }
                });
            }).catch(function () {
                OC.Notification.showTemporary(t('my_doc_viewer', 'Tekstbestand kan niet worden geopend.'));
            });
        },

        openCbrOverlay: function (fileId, fileName) {
            var base = OC.generateUrl('/apps/my_doc_viewer/cbr/{fileId}', {fileId: fileId});
            fetch(base, {credentials: 'same-origin'}).then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok || data.error) throw new Error(data.error || ('HTTP ' + response.status));
                    return data;
                });
            }).then(function (info) {
                var overlay = document.createElement('div');
                overlay.id = 'my-doc-viewer-overlay';
                overlay.innerHTML = '<div class="my-doc-viewer-backdrop"></div>' +
                    '<section class="my-doc-viewer-panel my-doc-viewer-cbr-panel" role="dialog" aria-modal="true">' +
                    '<header class="my-doc-viewer-header"><span class="my-doc-viewer-title">' + escapeHtml(fileName) + '</span>' +
                    '<span class="my-doc-viewer-page-count"></span><button type="button" class="my-doc-viewer-close" aria-label="Sluiten">×</button></header>' +
                    '<div class="my-doc-viewer-cbr-toolbar"><button type="button" class="cbr-prev">‹</button><button type="button" class="cbr-next">›</button></div>' +
                    '<div class="my-doc-viewer-cbr-page"><img alt="" /></div></section>';
                document.body.appendChild(overlay);
                var index = 0;
                var image = overlay.querySelector('img');
                var count = overlay.querySelector('.my-doc-viewer-page-count');
                var show = function () {
                    count.textContent = (index + 1) + ' / ' + info.pages;
                    image.src = OC.generateUrl('/apps/my_doc_viewer/cbr/{fileId}/{page}', {fileId: fileId, page: index});
                };
                overlay.querySelector('.cbr-prev').onclick = function () { if (index > 0) { index--; show(); } };
                overlay.querySelector('.cbr-next').onclick = function () { if (index + 1 < info.pages) { index++; show(); } };
                var close = function () { overlay.remove(); };
                overlay.querySelector('.my-doc-viewer-close').onclick = close;
                overlay.querySelector('.my-doc-viewer-backdrop').onclick = close;
                show();
            }).catch(function (error) {
                console.error('My Doc Viewer CBR:', error);
                OC.Notification.showTemporary(t('my_doc_viewer', 'CBR kan niet worden geopend: ') + error.message);
            });
        },

        openEpubOverlay: function (fileId, fileName) {
            var overlay = document.createElement('div'); overlay.id = 'my-doc-viewer-overlay';
            overlay.innerHTML = '<div class="my-doc-viewer-backdrop"></div><section class="my-doc-viewer-panel my-doc-viewer-epub-panel" role="dialog" aria-modal="true"><header class="my-doc-viewer-header"><span class="my-doc-viewer-title">' + escapeHtml(fileName) + '</span><span class="my-doc-viewer-page-count">Laden...</span><button type="button" class="my-doc-viewer-close">×</button></header><div class="my-doc-viewer-epub-toolbar"><button class="epub-prev" disabled>‹</button><button class="epub-next" disabled>›</button></div><div class="my-doc-viewer-epub-content"></div></section>';
            document.body.appendChild(overlay);
            var close = function () { overlay.remove(); };
            overlay.querySelector('.my-doc-viewer-close').onclick = close; overlay.querySelector('.my-doc-viewer-backdrop').onclick = close;
            var content = overlay.querySelector('.my-doc-viewer-epub-content');
            var counter = overlay.querySelector('.my-doc-viewer-page-count');
            var previous = overlay.querySelector('.epub-prev');
            var next = overlay.querySelector('.epub-next');
            var page = 0;
            var pages = 0;
            var infoUrl = OC.generateUrl('/apps/my_doc_viewer/epub/{fileId}', {fileId: fileId});
            var pageUrl = function (number) {
                return OC.generateUrl('/apps/my_doc_viewer/epub/{fileId}/{page}', {fileId: fileId, page: number});
            };
            var showPage = function () {
                content.textContent = 'Laden...';
                fetch(pageUrl(page), {credentials: 'same-origin'}).then(function (response) {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    return response.text();
                }).then(function (html) {
                    content.innerHTML = html;
                    counter.textContent = (page + 1) + ' / ' + pages;
                    previous.disabled = page === 0;
                    next.disabled = page + 1 >= pages;
                }).catch(function (error) {
                    content.textContent = 'Deze pagina kan niet worden geladen.';
                    console.error('My Doc Viewer EPUB:', error);
                });
            };
            fetch(infoUrl, {credentials: 'same-origin'}).then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            }).then(function (info) {
                if (info.error || !info.pages) throw new Error(info.error || 'EPUB bevat geen pagina\'s');
                pages = info.pages;
                showPage();
            }).catch(function (error) {
                counter.textContent = '';
                content.textContent = 'EPUB kan niet worden geopend: ' + error.message;
                console.error('My Doc Viewer EPUB:', error);
            });
            previous.onclick = function () { if (page > 0) { page--; showPage(); } };
            next.onclick = function () { if (page + 1 < pages) { page++; showPage(); } };
        },

        attach: function (fileList) {
            if (!fileList || fileList.id === 'trashbin') {
                return;
            }

            var mimes = [
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.oasis.opendocument.text'
            ];

            mimes.forEach(function (mime) {
                fileList.fileActions.registerAction({
                    name: 'my-doc-viewer-open',
                    displayName: t('my_doc_viewer', 'Open in My Doc Viewer'),
                    mime: mime,
                    permissions: OC.PERMISSION_READ,
                    iconClass: 'icon-view',
                    actionHandler: function (fileName, context) {
                        var path = OC.joinPaths(fileList.getCurrentDirectory(), fileName);
                        OC.Files.getClient().getFileInfo(path)
                            .then(function (status, fileInfo) {
                                App.openOfficeOverlay(fileInfo.id, fileName);
                            })
                            .fail(function () {
                                OC.Notification.showTemporary(t('my_doc_viewer', 'Bestand kan niet worden geopend.'));
                            });
                    }
                });
                fileList.fileActions.setDefault(mime, 'my-doc-viewer-open');
            });

            ['text/plain', 'text/markdown', 'application/octet-stream'].forEach(function (mime) {
                fileList.fileActions.registerAction({
                    name: 'my-doc-viewer-text',
                    displayName: t('my_doc_viewer', 'Open as plain text'),
                    mime: mime,
                    permissions: OC.PERMISSION_READ,
                    iconClass: 'icon-view',
                    actionHandler: function (fileName, context) {
                        var dir = fileList.getCurrentDirectory();
                        var ext = fileName.split('.').pop().toLowerCase();
                        var path = OC.joinPaths(dir, fileName);
                        OC.Files.getClient().getFileInfo(path)
                            .then(function (status, fileInfo) {
                                if (ext === 'cbr' || ext === 'cbz') {
                                    App.openCbrOverlay(fileInfo.id, fileName);
                                } else if (ext === 'epub') {
                                    App.openEpubOverlay(fileInfo.id, fileName);
                                } else if (mime === 'text/plain' || mime === 'text/markdown' || ext === 'txt' || ext === 'md' || ext === 'markdown' || ext === 'info' || ext === 'nfo' || ext === 'diz') {
                                    App.openTextOverlay(fileInfo.id, fileName);
                                } else {
                                    window.location.href = Files.getDownloadUrl(fileName, dir);
                                }
                            });
                    }
                });
                if (mime === 'text/plain' || mime === 'text/markdown' || mime === 'application/octet-stream') {
                    fileList.fileActions.setDefault(mime, 'my-doc-viewer-text');
                }
            });

            ['application/x-cbr', 'application/x-rar-compressed', 'application/zip', 'application/x-cbz', 'application/epub+zip'].forEach(function (mime) {
                fileList.fileActions.registerAction({
                    name: 'my-doc-viewer-archive', displayName: t('my_doc_viewer', 'Open in My Doc Viewer'), mime: mime,
                    permissions: OC.PERMISSION_READ, iconClass: 'icon-view',
                    actionHandler: function (fileName) {
                        var path = OC.joinPaths(fileList.getCurrentDirectory(), fileName);
                        OC.Files.getClient().getFileInfo(path).then(function (status, fileInfo) {
                            var ext = fileName.split('.').pop().toLowerCase();
                            if (ext === 'epub') {
                                App.openEpubOverlay(fileInfo.id, fileName);
                            } else if (ext === 'cbr' || ext === 'cbz') {
                                App.openCbrOverlay(fileInfo.id, fileName);
                            } else {
                                window.location.href = Files.getDownloadUrl(fileName, fileList.getCurrentDirectory());
                            }
                        });
                    }
                });
                fileList.fileActions.setDefault(mime, 'my-doc-viewer-archive');
            });
        }
    };

    function escapeHtml(value) {
        return String(value).replace(/[&<>'"]/g, function (character) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'}[character];
        });
    }

    OC.Plugins.register('OCA.Files.FileList', App);
})(OCA);
