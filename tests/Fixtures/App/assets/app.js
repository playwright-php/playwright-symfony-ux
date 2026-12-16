import '@hotwired/turbo';
import { startStimulusApp } from '@symfony/stimulus-bundle';
import './styles.css';

window.Stimulus = startStimulusApp();

document.documentElement.dataset.appReady = 'true';
