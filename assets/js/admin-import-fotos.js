/**
 * Subida de fotos por lote — drag & drop
 */
(function () {
    'use strict';

    var csrfEl = document.getElementById('admin-import-csrf');
    if (!csrfEl) {
        return;
    }

    var csrf = csrfEl.value;
    var zones = document.querySelectorAll('.admin-dropzone');

    zones.forEach(function (zone) {
        var input = zone.querySelector('.admin-dropzone__input');
        var propiedadId = zone.getAttribute('data-propiedad-id');
        var card = zone.closest('.admin-import-foto-card');
        var msgEl = card ? card.querySelector('.admin-dropzone__msg') : null;
        var countEl = card ? card.querySelector('.admin-import-foto-count') : null;
        var thumbsEl = card ? card.querySelector('.admin-dropzone__thumbs') : null;
        var progress = zone.querySelector('.admin-dropzone__progress');
        var bar = zone.querySelector('.admin-dropzone__bar');

        function getCount() {
            return parseInt(zone.getAttribute('data-count') || '0', 10);
        }

        function getMax() {
            return parseInt(zone.getAttribute('data-max') || '20', 10);
        }

        function setCount(n) {
            zone.setAttribute('data-count', String(n));
            if (countEl) {
                countEl.textContent = String(n);
            }
            if (n >= getMax()) {
                zone.classList.add('is-full');
            } else {
                zone.classList.remove('is-full');
            }
        }

        function showMsg(text, isErr) {
            if (!msgEl) {
                return;
            }
            msgEl.textContent = text;
            msgEl.classList.toggle('is-error', !!isErr);
        }

        function uploadFiles(fileList) {
            var max = getMax();
            var current = getCount();
            var allowed = max - current;
            if (allowed <= 0) {
                showMsg('Máximo ' + max + ' fotos por propiedad.', true);
                return;
            }

            var files = Array.prototype.slice.call(fileList).filter(function (f) {
                return f.type.match(/^image\/(jpeg|png|webp)$/);
            });

            if (files.length === 0) {
                showMsg('Selecciona imágenes JPG, PNG o WebP.', true);
                return;
            }

            if (files.length > allowed) {
                files = files.slice(0, allowed);
                showMsg('Solo se subirán ' + allowed + ' foto(s) (límite ' + max + ').', false);
            }

            var fd = new FormData();
            fd.append('csrf', csrf);
            fd.append('propiedad_id', propiedadId);
            files.forEach(function (file) {
                fd.append('fotos[]', file);
            });

            zone.classList.add('is-uploading');
            if (progress) {
                progress.hidden = false;
            }
            if (bar) {
                bar.style.width = '30%';
            }

            fetch('api/subir-fotos-import.php', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            })
                .then(function (r) {
                    return r.json().then(function (data) {
                        return { ok: r.ok, data: data };
                    });
                })
                .then(function (res) {
                    zone.classList.remove('is-uploading');
                    if (bar) {
                        bar.style.width = '100%';
                    }
                    setTimeout(function () {
                        if (progress) {
                            progress.hidden = true;
                        }
                        if (bar) {
                            bar.style.width = '0%';
                        }
                    }, 400);

                    var data = res.data;
                    if (data.total !== undefined) {
                        setCount(data.total);
                    }

                    if (data.thumbs && thumbsEl) {
                        thumbsEl.innerHTML = '';
                        data.thumbs.forEach(function (src) {
                            var img = document.createElement('img');
                            img.src = src;
                            img.alt = '';
                            img.className = 'admin-dropzone__thumb';
                            img.loading = 'lazy';
                            thumbsEl.appendChild(img);
                        });
                    }

                    if (data.errores && data.errores.length) {
                        showMsg(data.errores.join(' '), true);
                    } else if (data.subidas > 0) {
                        showMsg(data.subidas + ' foto(s) subida(s) correctamente.', false);
                    } else if (data.error) {
                        showMsg(data.error, true);
                    }
                })
                .catch(function () {
                    zone.classList.remove('is-uploading');
                    if (progress) {
                        progress.hidden = true;
                    }
                    showMsg('Error de conexión al subir.', true);
                });
        }

        zone.addEventListener('click', function () {
            if (zone.classList.contains('is-full')) {
                return;
            }
            input.click();
        });

        zone.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                input.click();
            }
        });

        input.addEventListener('change', function () {
            if (input.files && input.files.length) {
                uploadFiles(input.files);
                input.value = '';
            }
        });

        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                zone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                zone.classList.remove('is-dragover');
            });
        });

        zone.addEventListener('drop', function (e) {
            if (zone.classList.contains('is-full')) {
                return;
            }
            if (e.dataTransfer && e.dataTransfer.files.length) {
                uploadFiles(e.dataTransfer.files);
            }
        });

        if (getCount() >= getMax()) {
            zone.classList.add('is-full');
        }
    });
})();
