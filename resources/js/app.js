import './bootstrap';

import Alpine from 'alpinejs';
import flatpickr from 'flatpickr';
import Sortable from 'sortablejs';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

window.Alpine = Alpine;
window.Sortable = Sortable;
window.Chart = Chart;

Alpine.start();

/**
 * Modern calendar + time picker for any input marked data-flatpickr, in
 * place of the browser's inconsistent native datetime-local widget.
 * altInput shows a friendly formatted date while the real input (submitted
 * with the form) stays in a format Carbon/Laravel's `date` rule parses
 * cleanly.
 */
function initFlatpickrInputs() {
    document.querySelectorAll('[data-flatpickr]').forEach((el) => {
        if (el._flatpickr) return;

        flatpickr(el, {
            enableTime: true,
            dateFormat: 'Y-m-d H:i',
            altInput: true,
            altFormat: 'F j, Y h:i K',
            minuteIncrement: 5,
            time_24hr: false,
        });
    });
}

document.addEventListener('DOMContentLoaded', initFlatpickrInputs);
document.addEventListener('alpine:initialized', initFlatpickrInputs);

console.log(
    '%cStop!',
    'color: #dc2626; font-size: 60px; font-weight: bold; text-shadow: 1px 1px black;'
);
console.log(
    '%cThis is a browser feature intended for developers. If someone told you to copy and paste something here to "unlock a feature" or access your CLMS account, it\'s a scam and will give them access to your account.',
    'font-size: 16px;'
);
console.log(
    '%cNever paste code you don\'t understand into this console.',
    'font-size: 16px; font-weight: bold;'
);
