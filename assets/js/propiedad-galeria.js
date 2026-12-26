/**
 * Galería de propiedad — carrusel, lightbox, swipe táctil
 */
(function () {
    'use strict';

    var gallery = document.getElementById('prop-gallery');
    if (!gallery) {
        return;
    }

    var track = document.getElementById('prop-gallery-track');
    var viewport = document.getElementById('prop-gallery-viewport');
    var counterEl = document.getElementById('prop-gallery-counter');
    var dotsWrap = document.getElementById('prop-gallery-dots');
    var thumbsWrap = document.getElementById('prop-gallery-thumbs');
    var btnPrev = document.getElementById('prop-gallery-prev');
    var btnNext = document.getElementById('prop-gallery-next');
    var btnOpen = document.getElementById('prop-gallery-open');

    var lightbox = document.getElementById('prop-lightbox');
    var lbTrack = document.getElementById('prop-lightbox-track');
    var lbViewport = document.getElementById('prop-lightbox-viewport');
    var lbCounter = document.getElementById('prop-lightbox-counter');
    var lbPrev = document.getElementById('prop-lightbox-prev');
    var lbNext = document.getElementById('prop-lightbox-next');
    var lbClose = document.getElementById('prop-lightbox-close');

    var slides = track ? track.querySelectorAll('.prop-gallery__slide') : [];
    var total = slides.length;
    var index = 0;
    var looping = total > 1;

    function clampIndex(i) {
        if (total <= 0) {
            return 0;
        }
        if (looping) {
            return (i % total + total) % total;
        }
        if (i < 0) {
            return 0;
        }
        if (i >= total) {
            return total - 1;
        }
        return i;
    }

    function slideWidth(trackEl) {
        var vp = trackEl === lbTrack ? lbViewport : viewport;
        if (vp && vp.clientWidth) {
            return vp.clientWidth;
        }
        return gallery.clientWidth || 1;
    }

    function setTransform(el, idx, extraPx) {
        if (!el) {
            return;
        }
        var x = (-idx * slideWidth(el)) + (extraPx || 0);
        el.style.transform = 'translate3d(' + x + 'px, 0, 0)';
    }

    function setDots() {
        if (!dotsWrap) {
            return;
        }
        var dots = dotsWrap.querySelectorAll('.prop-gallery__dot');
        dots.forEach(function (dot, i) {
            dot.classList.toggle('is-active', i === index);
            dot.setAttribute('aria-current', i === index ? 'true' : 'false');
        });
    }

    function setThumbs() {
        if (!thumbsWrap) {
            return;
        }
        var thumbs = thumbsWrap.querySelectorAll('.prop-gallery__thumb');
        thumbs.forEach(function (thumb, i) {
            var active = i === index;
            thumb.classList.toggle('is-active', active);
            thumb.setAttribute('aria-current', active ? 'true' : 'false');
            if (active) {
                var left = thumb.offsetLeft - (thumbsWrap.clientWidth / 2) + (thumb.clientWidth / 2);
                thumbsWrap.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
            }
        });
    }

    function updateUI(extraPx) {
        index = clampIndex(index);
        if (track) {
            track.style.transition = extraPx ? 'none' : '';
        }
        if (lbTrack) {
            lbTrack.style.transition = extraPx ? 'none' : '';
        }
        setTransform(track, index, extraPx);
        setTransform(lbTrack, index, extraPx);

        var label = (index + 1) + ' / ' + total;
        if (counterEl) {
            counterEl.textContent = label;
        }
        if (lbCounter) {
            lbCounter.textContent = label;
        }

        var atStart = !looping && index <= 0;
        var atEnd = !looping && index >= total - 1;

        [btnPrev, lbPrev].forEach(function (btn) {
            if (!btn) {
                return;
            }
            btn.disabled = atStart;
            btn.setAttribute('aria-disabled', atStart ? 'true' : 'false');
        });
        [btnNext, lbNext].forEach(function (btn) {
            if (!btn) {
                return;
            }
            btn.disabled = atEnd;
            btn.setAttribute('aria-disabled', atEnd ? 'true' : 'false');
        });

        setDots();
        setThumbs();
        cargarAmpliadas();
    }

    // Las fotos grandes solo se descargan al ampliar: la actual y sus vecinas.
    function cargarAmpliadas() {
        if (!lightbox || lightbox.hidden || !lbTrack) {
            return;
        }
        var fotos = lbTrack.querySelectorAll('img');
        [index, clampIndex(index + 1), clampIndex(index - 1)].forEach(function (n) {
            var foto = fotos[n];
            if (foto && foto.getAttribute('data-src')) {
                foto.src = foto.getAttribute('data-src');
                foto.removeAttribute('data-src');
            }
        });
    }

    function goTo(i) {
        index = clampIndex(i);
        updateUI();
    }

    function goNext(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        goTo(index + 1);
    }

    function goPrev(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        goTo(index - 1);
    }

    function bindNav(btn, handler) {
        if (!btn) {
            return;
        }
        btn.addEventListener('click', handler);
        btn.addEventListener('pointerdown', function (e) {
            e.stopPropagation();
        });
    }

    bindNav(btnPrev, goPrev);
    bindNav(btnNext, goNext);
    bindNav(lbPrev, goPrev);
    bindNav(lbNext, goNext);

    if (dotsWrap && total > 1) {
        dotsWrap.innerHTML = '';
        for (var d = 0; d < total; d++) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'prop-gallery__dot' + (d === 0 ? ' is-active' : '');
            dot.setAttribute('aria-label', 'Ir a la foto ' + (d + 1));
            dot.addEventListener('click', (function (n) {
                return function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    goTo(n);
                };
            })(d));
            dotsWrap.appendChild(dot);
        }
    }

    if (thumbsWrap && total > 1) {
        thumbsWrap.querySelectorAll('.prop-gallery__thumb').forEach(function (thumb) {
            thumb.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                goTo(parseInt(thumb.getAttribute('data-index'), 10) || 0);
            });
            thumb.addEventListener('pointerdown', function (e) {
                e.stopPropagation();
            });
        });
    }

    function openLightbox() {
        if (!lightbox) {
            return;
        }
        lightbox.hidden = false;
        document.body.style.overflow = 'hidden';
        updateUI();
        if (lbClose) {
            lbClose.focus();
        }
    }

    function closeLightbox() {
        if (!lightbox) {
            return;
        }
        lightbox.hidden = true;
        document.body.style.overflow = '';
        gallery.focus();
    }

    if (btnOpen) {
        btnOpen.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openLightbox();
        });
        btnOpen.addEventListener('pointerdown', function (e) {
            e.stopPropagation();
        });
    }
    if (lbClose) {
        lbClose.addEventListener('click', closeLightbox);
    }
    if (lightbox) {
        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) {
                closeLightbox();
            }
        });
    }

    gallery.addEventListener('keydown', function (e) {
        if (lightbox && !lightbox.hidden) {
            return;
        }
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            goPrev();
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            goNext();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (!lightbox || lightbox.hidden) {
            return;
        }
        if (e.key === 'Escape') {
            closeLightbox();
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            goPrev();
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            goNext();
        }
    });

    function bindSwipe(surface, trackEl, onTap) {
        if (!surface || !trackEl || total <= 1) {
            return;
        }

        var startX = 0;
        var startY = 0;
        var active = false;
        var isHorizontal = null;
        var pointerId = null;

        function finishDrag(diff) {
            trackEl.style.transition = '';
            var threshold = Math.max(36, slideWidth(trackEl) * 0.15);
            if (Math.abs(diff) >= threshold) {
                if (diff < 0) {
                    goNext();
                } else {
                    goPrev();
                }
            } else {
                updateUI();
            }
        }

        function onDown(e) {
            if (e.pointerType === 'mouse' && e.button !== 0) {
                return;
            }
            if (e.target.closest('.prop-gallery__nav, .prop-gallery__zoom, .prop-gallery__dot, .prop-gallery__thumb, .prop-lightbox__close')) {
                return;
            }
            startX = e.clientX;
            startY = e.clientY;
            active = true;
            isHorizontal = null;
            pointerId = e.pointerId;
            try {
                surface.setPointerCapture(e.pointerId);
            } catch (err) {
                // ignore
            }
        }

        function onMove(e) {
            if (!active || e.pointerId !== pointerId) {
                return;
            }

            var diffX = e.clientX - startX;
            var diffY = e.clientY - startY;

            if (isHorizontal === null) {
                if (Math.abs(diffX) > 8 || Math.abs(diffY) > 8) {
                    isHorizontal = Math.abs(diffX) > Math.abs(diffY);
                } else {
                    return;
                }
            }

            if (!isHorizontal) {
                return;
            }

            if (e.cancelable) {
                e.preventDefault();
            }

            var next = (-index * slideWidth(trackEl)) + diffX;
            var min = -(total - 1) * slideWidth(trackEl);
            var max = 0;

            if (!looping) {
                if (next > max) {
                    next = max + (next - max) * 0.35;
                } else if (next < min) {
                    next = min + (next - min) * 0.35;
                }
            }

            trackEl.style.transition = 'none';
            trackEl.style.transform = 'translate3d(' + next + 'px, 0, 0)';
            surface.classList.add('is-dragging');
        }

        function onUp(e) {
            if (!active || (pointerId !== null && e.pointerId !== pointerId)) {
                return;
            }

            var diffX = e.clientX - startX;
            var diffY = e.clientY - startY;
            active = false;
            pointerId = null;
            surface.classList.remove('is-dragging');

            if (isHorizontal) {
                finishDrag(diffX);
            } else if (Math.abs(diffX) < 10 && Math.abs(diffY) < 10 && onTap) {
                onTap();
            } else {
                updateUI();
            }

            isHorizontal = null;
        }

        surface.addEventListener('pointerdown', onDown);
        surface.addEventListener('pointermove', onMove, { passive: false });
        surface.addEventListener('pointerup', onUp);
        surface.addEventListener('pointercancel', function () {
            active = false;
            pointerId = null;
            isHorizontal = null;
            surface.classList.remove('is-dragging');
            updateUI();
        });
    }

    bindSwipe(viewport, track, openLightbox);
    bindSwipe(lbViewport, lbTrack, null);

    window.addEventListener('resize', function () {
        updateUI();
    });

    updateUI();
})();
