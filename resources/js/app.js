import './bootstrap';
import './csrf';
import $ from 'jquery';
import DataTable from 'datatables.net-dt';
import 'datatables.net-responsive-dt';

window.$ = window.jQuery = $;
window.DataTable = DataTable;


// Konfirmasi sebelum submit untuk form dengan atribut data-confirm.
// (Pengganti handler inline `onsubmit` agar kompatibel dengan CSP.)
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
        return;
    }

    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);
