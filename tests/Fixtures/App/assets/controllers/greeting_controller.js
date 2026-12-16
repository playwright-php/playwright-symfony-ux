import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = { name: String };

    connect() {
        this.element.textContent = `Hello, ${this.nameValue}!`;
    }
}
