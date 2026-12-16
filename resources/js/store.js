const config = window.storeConfig;
const storageKey = 'sakib-store-inquiry';

function getItems() {
    try {
        const parsed = JSON.parse(localStorage.getItem(storageKey) || '[]');
        if (!Array.isArray(parsed) || !parsed.every((item) =>
            item && Number.isInteger(item.id) && typeof item.name === 'string'
            && typeof item.pack === 'string' && Number.isInteger(item.quantity) && item.quantity > 0
        )) {
            throw new Error('Invalid order list');
        }
        return parsed;
    } catch (error) {
        console.error('Unable to read order list', error);
        throw error;
    }
}

function saveItems(items) {
    try {
        localStorage.setItem(storageKey, JSON.stringify(items));
    } catch (error) {
        console.error('Unable to save order list', error);
        throw error;
    }
}

function updateCount(items) {
    document.querySelectorAll('[data-order-count]').forEach((element) => {
        element.textContent = String(items.reduce((sum, item) => sum + item.quantity, 0));
    });
}

let items;
try {
    items = getItems();
    updateCount(items);
} catch (error) {
    document.querySelectorAll('[data-order-count]').forEach((element) => {
        element.textContent = '!';
        element.title = config.storageError;
    });
}

const menuButton = document.querySelector('[data-menu-button]');
const menu = document.getElementById('mobile-menu');
menuButton?.addEventListener('click', () => {
    const expanded = menuButton.getAttribute('aria-expanded') === 'true';
    menuButton.setAttribute('aria-expanded', String(!expanded));
    menu.hidden = expanded;
});
menu?.addEventListener('click', (event) => {
    if (event.target.closest('a')) {
        menu.hidden = true;
        menuButton.setAttribute('aria-expanded', 'false');
    }
});

if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.remove('is-waiting');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach((element) => {
        element.classList.add('is-waiting');
        observer.observe(element);
    });
}

const addForm = document.querySelector('[data-add-order]');
if (addForm) {
    const directLink = addForm.querySelector('[data-direct-order]');
    const directMessage = () => [
        addForm.dataset.name,
        `${config.pack}: ${addForm.elements.pack.value.trim() || '-'}`,
        `${config.quantity}: ${addForm.elements.quantity.value}`,
    ].join('\n');
    const updateDirectLink = () => {
        directLink.href = `https://wa.me/${config.whatsapp}?text=${encodeURIComponent(directMessage())}`;
    };
    addForm.addEventListener('input', updateDirectLink);
    updateDirectLink();
    addForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const status = addForm.querySelector('[data-added-message]');
        if (!items) {
            status.textContent = config.storageError;
            return;
        }
        const item = {
            id: Number(addForm.dataset.id),
            name: addForm.dataset.name,
            pack: addForm.elements.pack.value.trim(),
            quantity: Number(addForm.elements.quantity.value),
        };
        const updated = [...items];
        const existing = updated.findIndex((entry) => entry.id === item.id && entry.pack === item.pack);
        if (existing >= 0) {
            updated[existing] = { ...updated[existing], quantity: updated[existing].quantity + item.quantity };
        } else {
            updated.push(item);
        }
        try {
            saveItems(updated);
            items = updated;
            updateCount(items);
            status.textContent = config.added;
        } catch (error) {
            status.textContent = config.storageError;
        }
    });
}

const list = document.querySelector('[data-order-list]');
function renderList() {
    if (!list) return;
    list.replaceChildren();
    if (!items) {
        list.textContent = config.storageError;
        return;
    }
    if (!items.length) {
        list.textContent = config.empty;
        return;
    }
    items.forEach((item, index) => {
        const row = document.createElement('div');
        row.className = 'order-item';
        const details = document.createElement('div');
        const name = document.createElement('strong');
        name.textContent = item.name;
        const description = document.createElement('p');
        description.className = 'mt-1 text-sm text-muted';
        description.textContent = `${config.quantity}: ${item.quantity}${item.pack ? ` · ${config.pack}: ${item.pack}` : ''}`;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.textContent = config.remove;
        remove.addEventListener('click', () => {
            const updated = items.filter((_, itemIndex) => itemIndex !== index);
            try {
                saveItems(updated);
                items = updated;
                updateCount(items);
                renderList();
            } catch (error) {
                const message = document.querySelector('[data-inquiry-error]');
                message.textContent = config.storageError;
            }
        });
        details.append(name, description);
        row.append(details, remove);
        list.append(row);
    });
}
renderList();

document.querySelector('[data-inquiry-form]')?.addEventListener('submit', (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const error = form.querySelector('[data-inquiry-error]');
    if (!items) {
        error.textContent = config.storageError;
        return;
    }
    if (!items.length && !form.elements.notes.value.trim()) {
        error.textContent = config.inquiryError;
        return;
    }
    error.textContent = '';
    const lines = [
        `${config.name}: ${form.elements.name.value.trim()}`,
        `${config.shop}: ${form.elements.shop.value.trim() || '-'}`,
        `${config.phone}: ${form.elements.phone.value.trim()}`,
        `${config.address}: ${form.elements.address.value.trim()}`,
        '',
        `${config.order}:`,
        ...items.map((item) => `- ${item.name} | ${config.pack}: ${item.pack || '-'} | ${config.quantity}: ${item.quantity}`),
        '',
        `${config.notes}: ${form.elements.notes.value.trim() || '-'}`,
    ];
    window.open(`https://wa.me/${config.whatsapp}?text=${encodeURIComponent(lines.join('\n'))}`, '_blank', 'noopener,noreferrer');
});

document.querySelector('[data-calculator-form]')?.addEventListener('submit', (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const rate = Number(form.elements.rate.value);
    const water = Number(form.elements.water.value);
    const result = rate * water;
    form.querySelector('[data-calculator-result]').textContent =
        rate > 0 && water > 0 && Number.isFinite(result) && result > 0
            ? config.calculationResult.replace(':amount', new Intl.NumberFormat(config.locale, { maximumFractionDigits: 12 }).format(result))
            : config.calculatorError;
});
