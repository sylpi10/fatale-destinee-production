import { Controller } from '@hotwired/stimulus';

/**
 * Photos of a show that scroll one at a time with the arrows (sketch 5'').
 * The track is a CSS scroll-snap list: swiping and the keyboard arrows (once the list
 * has the focus) also work without JavaScript. Screen readers hear "Photo 2 sur 5"
 * after each move.
 *
 * The "plein écran" button uses the Fullscreen API; where it is missing (iPhone Safari),
 * the carousel is pinned over the page with a CSS class instead. Escape closes both.
 */
export default class extends Controller {
    static targets = ['track', 'status', 'fullscreenButton'];

    previous() {
        this.scrollBy(-1);
    }

    next() {
        this.scrollBy(1);
    }

    // Past the last photo, goes back to the first one (and the other way round).
    scrollBy(direction) {
        const track = this.trackTarget;
        const last = track.scrollWidth - track.clientWidth;
        let left = track.scrollLeft + direction * track.clientWidth;

        if (left > last + 1) {
            left = 0;
        } else if (left < -1) {
            left = last;
        }

        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        track.scrollTo({ left, behavior: reduceMotion ? 'auto' : 'smooth' });
    }

    // Called on every scroll event: announces the photo once the scrolling stops.
    update() {
        clearTimeout(this.timeout);
        this.timeout = setTimeout(() => {
            // Remembered so the same photo stays shown when the fullscreen changes the width.
            this.index = this.currentIndex();
            if (!this.hasStatusTarget) {
                return;
            }
            const track = this.trackTarget;
            const count = track.children.length;
            const index = this.currentIndex() + 1;
            this.statusTarget.textContent = `Photo ${Math.min(index, count)} sur ${count}`;
        }, 150);
    }

    toggleFullscreen() {
        if (this.isFullscreen) {
            this.exitFullscreen();
        } else {
            this.enterFullscreen();
        }
    }

    enterFullscreen() {
        this.index = this.currentIndex();
        // The photos were picked for a small slot: let the browser load a larger copy.
        this.trackTarget.querySelectorAll('img').forEach((img) => {
            img.sizes = '100vw';
        });

        if (this.element.requestFullscreen) {
            this.element.requestFullscreen().catch(() => this.setFallback(true));
        } else {
            this.setFallback(true);
        }
    }

    exitFullscreen() {
        if (!this.isFullscreen) {
            return;
        }
        this.index = this.currentIndex();
        if (document.fullscreenElement === this.element) {
            document.exitFullscreen();
        } else {
            this.setFallback(false);
        }
    }

    // Called on "fullscreenchange" (also when the browser closes it with Escape).
    fullscreenChanged() {
        this.syncState();
    }

    setFallback(on) {
        this.element.classList.toggle('is-fullscreen', on);
        document.documentElement.classList.toggle('carousel-locked', on);
        this.syncState();
    }

    get isFullscreen() {
        return document.fullscreenElement === this.element || this.element.classList.contains('is-fullscreen');
    }

    // The track changed width: stay on the same photo, and update the button.
    syncState() {
        const on = this.isFullscreen;
        if (this.hasFullscreenButtonTarget) {
            this.fullscreenButtonTarget.setAttribute('aria-pressed', String(on));
            this.fullscreenButtonTarget.querySelector('.sr-only').textContent = on ? 'Quitter le plein écran' : 'Voir en plein écran';
        }
        const index = this.index ?? 0;
        requestAnimationFrame(() => {
            this.trackTarget.scrollTo({ left: index * this.trackTarget.clientWidth, behavior: 'auto' });
        });
        if (on) {
            this.trackTarget.focus({ preventScroll: true });
        }
    }

    currentIndex() {
        const track = this.trackTarget;
        return Math.round(track.scrollLeft / track.clientWidth);
    }

    disconnect() {
        clearTimeout(this.timeout);
        if (this.element.classList.contains('is-fullscreen')) {
            this.setFallback(false);
        }
    }
}
