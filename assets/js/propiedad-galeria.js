/**
 * Galería de propiedad — carrusel, lightbox, swipe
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
    if (viewport) {
        viewport.addEventListener('click', function (e) {
            if (e.target.closest('.prop-gallery__nav')) {
                return;
            }
            if (didSwipe) {
                didSwipe = false;
                return;
            }
            openLightbox();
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

    function bindSwipe(el) {
        if (!el || total <= 1) {
            return;
        }
        var startX = 0;
        var dragging = false;
        var threshold = 50;

        el.addEventListener('touchstart', function (e) {
            startX = e.touches[0].clientX;
            dragging = true;
        }, { passive: true });

        el.addEventListener('touchend', function (e) {
            if (!dragging) {
                return;
            }
            var endX = e.changedTouches[0].clientX;
            var diff = endX - startX;
            dragging = false;
            if (Math.abs(diff) < threshold) {
                return;
            }
            didSwipe = true;
            if (diff < 0) {
                goNext();
            } else {
                goPrev();
            }
        }, { passive: true });

        el.addEventListener('mousedown', function (e) {
            if (e.button !== 0) {
                return;
            }
            startX = e.clientX;
            dragging = true;
            el.classList.add('is-dragging');
            e.preventDefault();
        });

        window.addEventListener('mousemove', function (e) {
            if (!dragging) {
                return;
            }
            e.preventDefault();
        });

        window.addEventListener('mouseup', function (e) {
            if (!dragging) {
                return;
            }
            dragging = false;
            el.classList.remove('is-dragging');
            var diff = e.clientX - startX;
            if (Math.abs(diff) < threshold) {
                return;
            }
            didSwipe = true;
            if (diff < 0) {
                goNext();
            } else {
                goPrev();
            }
        });
    }

    bindSwipe(viewport);
    bindSwipe(lbViewport);

    updateUI();
})();
