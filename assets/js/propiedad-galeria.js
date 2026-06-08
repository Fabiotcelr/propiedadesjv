/**
 * Galería de propiedad — carrusel, lightbox, swipe táctil
 */
(function () {
    'use strict';

    var gallery = document.getElementById('prop-gallery');
    if (!gallery) {
        return;
    }

    var stage = gallery.querySelector('.prop-gallery__stage');
    var track = document.getElementById('prop-gallery-track');
    var viewport = document.getElementById('prop-gallery-viewport');
    var counterEl = document.getElementById('prop-gallery-counter');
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
    var didSwipe = false;

    function clampIndex(i) {
        if (total <= 0) {
            return 0;
        }
        if (i < 0) {
            return 0;
        }
        if (i >= total) {
            return total - 1;
        }
        return i;
    }

    function setTransform(el, idx) {
        if (!el) {
            return;
        }
        el.style.transform = 'translate3d(' + (-idx * 100) + '%, 0, 0)';
    }

    function updateUI() {
        index = clampIndex(index);
        if (track) {
            track.style.transition = '';
        }
        if (lbTrack) {
            lbTrack.style.transition = '';
        }
        setTransform(track, index);
        setTransform(lbTrack, index);

        var label = (index + 1) + ' / ' + total;
        if (counterEl) {
            counterEl.textContent = label;
        }
        if (lbCounter) {
            lbCounter.textContent = label;
        }

        if (btnPrev) {
            btnPrev.disabled = index <= 0;
            btnPrev.setAttribute('aria-disabled', index <= 0 ? 'true' : 'false');
        }
        if (btnNext) {
            btnNext.disabled = index >= total - 1;
            btnNext.setAttribute('aria-disabled', index >= total - 1 ? 'true' : 'false');
        }
        if (lbPrev) {
            lbPrev.disabled = index <= 0;
            lbPrev.setAttribute('aria-disabled', index <= 0 ? 'true' : 'false');
        }
        if (lbNext) {
            lbNext.disabled = index >= total - 1;
            lbNext.setAttribute('aria-disabled', index >= total - 1 ? 'true' : 'false');
        }
    }

    function goTo(i) {
        index = clampIndex(i);
        updateUI();
    }

    function goNext() {
        goTo(index + 1);
    }

    function goPrev() {
        goTo(index - 1);
    }

    if (btnPrev) {
        btnPrev.addEventListener('click', function (e) {
            e.stopPropagation();
            goPrev();
        });
    }
    if (btnNext) {
        btnNext.addEventListener('click', function (e) {
            e.stopPropagation();
            goNext();
        });
    }
    if (lbPrev) {
        lbPrev.addEventListener('click', function (e) {
            e.stopPropagation();
            goPrev();
        });
    }
    if (lbNext) {
        lbNext.addEventListener('click', function (e) {
            e.stopPropagation();
            goNext();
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
        btnOpen.addEventListener('click', openLightbox);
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
        var moved = false;
        var threshold = 36;

        function baseOffset() {
            return -index * 100;
        }

        function setDragOffset(percent) {
            trackEl.style.transition = 'none';
            trackEl.style.transform = 'translate3d(' + percent + '%, 0, 0)';
        }

        function finishDrag(diff) {
            trackEl.style.transition = '';
            if (Math.abs(diff) >= threshold) {
                didSwipe = true;
                if (diff < 0) {
                    goNext();
                } else {
                    goPrev();
                }
            } else {
                updateUI();
            }
        }

        function pointerDown(clientX, clientY) {
            startX = clientX;
            startY = clientY;
            active = true;
            isHorizontal = null;
            moved = false;
            didSwipe = false;
        }

        function pointerMove(clientX, clientY, preventDefaultFn) {
            if (!active) {
                return;
            }

            var diffX = clientX - startX;
            var diffY = clientY - startY;

            if (isHorizontal === null) {
                if (Math.abs(diffX) > 6 || Math.abs(diffY) > 6) {
                    isHorizontal = Math.abs(diffX) > Math.abs(diffY);
                }
            }

            if (!isHorizontal) {
                return;
            }

            moved = true;
            didSwipe = true;
            if (preventDefaultFn) {
                preventDefaultFn();
            }

            var width = surface.clientWidth || viewport.clientWidth || 1;
            var dragPercent = (diffX / width) * 100;
            var next = baseOffset() + dragPercent;
            var min = -(total - 1) * 100;
            var max = 0;

            if (next > max) {
                next = max + (next - max) * 0.35;
            } else if (next < min) {
                next = min + (next - min) * 0.35;
            }

            setDragOffset(next);
            surface.classList.add('is-dragging');
        }

        function pointerUp(clientX, clientY) {
            if (!active) {
                return;
            }

            var diffX = clientX - startX;
            var diffY = clientY - startY;
            active = false;
            surface.classList.remove('is-dragging');

            if (isHorizontal) {
                finishDrag(diffX);
            } else if (!moved && Math.abs(diffX) < 10 && Math.abs(diffY) < 10 && onTap) {
                onTap();
            } else {
                updateUI();
            }

            isHorizontal = null;
        }

        surface.addEventListener('touchstart', function (e) {
            if (e.touches.length !== 1 || e.target.closest('.prop-gallery__nav')) {
                return;
            }
            pointerDown(e.touches[0].clientX, e.touches[0].clientY);
        }, { passive: true });

        surface.addEventListener('touchmove', function (e) {
            if (!active || e.touches.length !== 1) {
                return;
            }
            pointerMove(e.touches[0].clientX, e.touches[0].clientY, function () {
                if (e.cancelable) {
                    e.preventDefault();
                }
            });
        }, { passive: false });

        surface.addEventListener('touchend', function (e) {
            if (e.target.closest('.prop-gallery__nav')) {
                return;
            }
            pointerUp(e.changedTouches[0].clientX, e.changedTouches[0].clientY);
        }, { passive: true });

        surface.addEventListener('touchcancel', function () {
            active = false;
            isHorizontal = null;
            surface.classList.remove('is-dragging');
            updateUI();
        }, { passive: true });

        surface.addEventListener('mousedown', function (e) {
            if (e.button !== 0 || e.target.closest('.prop-gallery__nav')) {
                return;
            }
            pointerDown(e.clientX, e.clientY);
            surface.classList.add('is-dragging');
            e.preventDefault();
        });

        window.addEventListener('mousemove', function (e) {
            if (!active) {
                return;
            }
            pointerMove(e.clientX, e.clientY, function () {
                e.preventDefault();
            });
        });

        window.addEventListener('mouseup', function (e) {
            if (!active) {
                return;
            }
            pointerUp(e.clientX, e.clientY);
        });
    }

    bindSwipe(stage || gallery, track, openLightbox);
    bindSwipe(lbViewport, lbTrack, null);

    updateUI();
})();
