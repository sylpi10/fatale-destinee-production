// Admin only (DashboardController::configureAssets).

// A native colour picker next to each hex field marked data-color-picker, kept in sync both ways.
// The text field stays the real value, so it can be left empty (a picker alone always sends #000000).
const HEX = /^#[0-9a-f]{6}$/i;

function attachPicker(input) {
    if (input.dataset.colorPickerReady) {
        return;
    }
    input.dataset.colorPickerReady = '1';

    const picker = document.createElement('input');
    picker.type = 'color';
    picker.className = 'form-control form-control-color';
    picker.title = 'Choisir une couleur';
    picker.setAttribute('aria-label', 'Choisir une couleur');
    picker.value = HEX.test(input.value) ? input.value : '#141414';

    picker.addEventListener('input', () => {
        input.value = picker.value;
    });
    input.addEventListener('input', () => {
        if (HEX.test(input.value)) {
            picker.value = input.value;
        }
    });

    const group = document.createElement('div');
    group.className = 'input-group';
    input.replaceWith(group);
    group.append(input, picker);
}

function attachAll(root = document) {
    root.querySelectorAll('input[data-color-picker]').forEach(attachPicker);
}

document.addEventListener('DOMContentLoaded', () => attachAll());
// Partners added with "Ajouter un élément" arrive after the page has loaded.
document.addEventListener('ea.collection.item-added', (event) => attachAll(event.detail.newElement));
