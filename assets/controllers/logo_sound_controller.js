import { Controller } from '@hotwired/stimulus';

/**
 * Clicking the logo makes it complain ("Aïe !", "Touche pas à mon chapeau !"…).
 * Plays one of the sounds uploaded in the admin, at random; without any, the browser
 * speaks the phrases in turn with its own voice.
 */
export default class extends Controller {
    static values = {
        phrases: Array,
        sounds: Array,
    };

    connect() {
        this.index = 0;
    }

    play() {
        this.element.classList.remove('is-hit');
        // Restart the wobble animation, even on quick repeated clicks.
        void this.element.offsetWidth;
        this.element.classList.add('is-hit');

        if (this.soundsValue.length > 0) {
            this.audio?.pause();
            this.audio = new Audio(this.soundsValue[Math.floor(Math.random() * this.soundsValue.length)]);
            this.audio.play();
        } else if ('speechSynthesis' in window && this.phrasesValue.length > 0) {
            const utterance = new SpeechSynthesisUtterance(this.phrasesValue[this.index % this.phrasesValue.length]);
            utterance.lang = 'fr-FR';
            utterance.pitch = 1.4;
            speechSynthesis.cancel();
            speechSynthesis.speak(utterance);
        }

        this.index++;
    }
}
