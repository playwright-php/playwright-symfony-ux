import { Application } from '@hotwired/stimulus';
import ShortcutController from './controllers/shortcut_controller.js';

const application = Application.start();
application.register('shortcut', ShortcutController);
window.Stimulus = application;
