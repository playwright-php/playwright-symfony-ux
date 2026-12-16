import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static outlets = ['shortcut'];
    static targets = ['method', 'price'];
    static values = { options: Object, updates: { type: Number, default: 0 } };

    refresh(event) {
        this.methodTarget.textContent = event.detail.method === 'express' ? 'Express delivery' : 'Standard delivery';
        this.priceTarget.textContent = `${event.detail.price} EUR`;
        this.updatesValue++;
    }
}
