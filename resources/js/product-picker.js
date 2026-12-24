/**
 * Pilihan produk yang bisa diketik (combobox) untuk form restok.
 *
 * <select> aslinya tetap menjadi sumber data dan yang dikirim ke server; tanpa JavaScript select itu dipakai langsung.
 */
const select = document.querySelector('[data-product-picker]');
const control = select.closest('.field__control');
const label = document.querySelector(`label[for="${select.id}"]`);

const picker = document.createElement('div');
picker.className = 'picker';
control.replaceWith(picker);
picker.append(control);

const input = document.createElement('input');
input.id = `${select.id}-search`;
input.type = 'text';
input.className = 'field__input';
input.autocomplete = 'off';
input.placeholder = 'Ketik nama kopi';
input.setAttribute('role', 'combobox');
input.setAttribute('aria-autocomplete', 'list');
input.setAttribute('aria-expanded', 'false');
input.setAttribute('aria-controls', `${select.id}-list`);
['aria-describedby', 'aria-invalid', 'required'].forEach((name) => {
    if (select.hasAttribute(name)) {
        input.setAttribute(name, select.getAttribute(name));
    }
});
select.hidden = true;
control.prepend(input);
label.htmlFor = input.id;

const popup = document.createElement('div');
popup.className = 'picker__popup';
popup.hidden = true;

const list = document.createElement('div');
list.id = `${select.id}-list`;
list.setAttribute('role', 'listbox');
list.setAttribute('aria-label', label.textContent);

const empty = document.createElement('p');
empty.className = 'picker__empty';
empty.setAttribute('role', 'status');

popup.append(list, empty);
picker.append(popup);

const groups = [...select.querySelectorAll('optgroup')].map((optgroup, groupIndex) => {
    const element = document.createElement('div');
    element.setAttribute('role', 'group');
    element.setAttribute('aria-labelledby', `${list.id}-group-${groupIndex}`);

    const heading = document.createElement('div');
    heading.id = `${list.id}-group-${groupIndex}`;
    heading.className = 'picker__group';
    heading.textContent = optgroup.label;
    element.append(heading);
    list.append(element);

    const options = [...optgroup.querySelectorAll('option')].map((source) => {
        const option = document.createElement('div');
        option.id = `${list.id}-${source.value}`;
        option.className = 'picker__option';
        option.setAttribute('role', 'option');
        option.dataset.value = source.value;

        const name = document.createElement('span');
        name.textContent = source.textContent;
        const stock = document.createElement('span');
        stock.className = 'picker__stock figure';
        stock.textContent = source.dataset.stock;
        option.append(name, stock);
        element.append(option);

        return { element: option, name: source.textContent, searchText: `${source.textContent} ${source.dataset.origin}`.toLowerCase() };
    });

    return { element, options };
});

const allOptions = groups.flatMap((group) => group.options);
let activeOption = null;

const visibleOptions = () => allOptions.filter((option) => !option.element.hidden);
const selectedName = () => (select.value ? select.selectedOptions[0].textContent : '');

const setActive = (option) => {
    activeOption?.element.classList.remove('is-active');
    activeOption = option;

    if (option) {
        option.element.classList.add('is-active');
        option.element.scrollIntoView({ block: 'nearest' });
        input.setAttribute('aria-activedescendant', option.element.id);
    } else {
        input.removeAttribute('aria-activedescendant');
    }
};

const filter = (query) => {
    const words = query.toLowerCase().split(/\s+/).filter(Boolean);

    groups.forEach((group) => {
        group.options.forEach((option) => {
            option.element.hidden = !words.every((word) => option.searchText.includes(word));
        });
        group.element.hidden = group.options.every((option) => option.element.hidden);
    });
    empty.textContent = visibleOptions().length === 0 ? 'Tidak ada produk yang cocok.' : '';
};

const open = (query) => {
    filter(query);
    allOptions.forEach((option) => option.element.setAttribute('aria-selected', String(option.element.dataset.value === select.value)));
    popup.hidden = false;
    input.setAttribute('aria-expanded', 'true');
};

const close = () => {
    popup.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    setActive(null);
};

const choose = (value) => {
    if (select.value !== value) {
        select.value = value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }
    input.value = selectedName();
    close();
};

const move = (step) => {
    const options = visibleOptions();

    if (options.length > 0) {
        const index = options.indexOf(activeOption);
        setActive(options[index === -1 ? (step > 0 ? 0 : options.length - 1) : (index + step + options.length) % options.length]);
    }
};

input.addEventListener('click', () => {
    if (popup.hidden) {
        input.select();
        open('');
    }
});

input.addEventListener('input', () => {
    open(input.value);
    setActive(input.value.trim() === '' ? null : (visibleOptions()[0] ?? null));
});

input.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (popup.hidden) {
            open('');
        }
        move(event.key === 'ArrowDown' ? 1 : -1);
    } else if (event.key === 'Enter' && !popup.hidden) {
        event.preventDefault();
        if (activeOption) {
            choose(activeOption.element.dataset.value);
        }
    } else if (event.key === 'Escape' && !popup.hidden) {
        event.preventDefault();
        input.value = selectedName();
        close();
    }
});

// Teks yang ditinggalkan tanpa memilih tidak boleh terlihat seperti pilihan.
input.addEventListener('blur', () => {
    const typed = input.value.trim().toLowerCase();
    const exactMatch = allOptions.find((option) => option.name.toLowerCase() === typed);

    choose(typed === '' ? '' : (exactMatch?.element.dataset.value ?? select.value));
});

popup.addEventListener('mousedown', (event) => event.preventDefault());
list.addEventListener('click', (event) => {
    const option = event.target.closest('[role="option"]');

    if (option) {
        choose(option.dataset.value);
    }
});

const showSelected = () => {
    input.value = selectedName();
};
showSelected();
window.addEventListener('pageshow', showSelected);
