(function(wp, settings) {
    'use strict';

    if (typeof wp === 'undefined' || !wp.apiFetch || !settings) {
        return;
    }

    function box(el) {
        return el.closest('.hithto-media-categorydiv');
    }

    function syncTerm(container, termId, checked) {
        container.querySelectorAll('input[data-hithto-term="' + termId + '"]').forEach(function(input) {
            input.checked = checked;
        });
    }

    function save(input) {
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function showTab(container, tab) {
        container.querySelectorAll('[data-hithto-tab]').forEach(function(link) {
            link.parentNode.classList.toggle('tabs', link.getAttribute('data-hithto-tab') === tab);
        });
        container.querySelectorAll('[data-hithto-panel]').forEach(function(panel) {
            var active = panel.getAttribute('data-hithto-panel') === tab;
            panel.classList.toggle('tabs-panel-active', active);
            panel.classList.toggle('tabs-panel-inactive', !active);
        });
    }

    function addTerm(container) {
        var nameInput = container.querySelector('[data-hithto-new-name]');
        var parentSelect = container.querySelector('.hithto-media-category-parent');
        var submit = container.querySelector('[data-hithto-add-submit]');
        var name = nameInput.value.trim();
        var parent = parentSelect ? parseInt(parentSelect.value, 10) || 0 : 0;

        if (!name) {
            nameInput.focus();
            return;
        }

        submit.disabled = true;

        wp.apiFetch({
            path: settings.restBase,
            method: 'POST',
            data: { name: name, parent: parent }
        }).then(function(term) {
            var hidden = container.querySelector('input[type="hidden"][name$="_submitted]"]');
            var input = document.createElement('input');
            input.type = 'checkbox';
            input.name = hidden.name.replace(/_submitted\]$/, '_ids][' + term.id + ']');
            input.value = '1';
            input.checked = true;
            input.setAttribute('data-hithto-term', term.id);

            var label = document.createElement('label');
            label.className = 'selectit';
            label.appendChild(input);
            label.appendChild(document.createTextNode(' ' + term.name));

            var item = document.createElement('li');
            item.appendChild(label);

            var list = container.querySelector('[data-hithto-panel="all"] > .categorychecklist');
            var parentInput = parent ? list.querySelector('input[data-hithto-term="' + parent + '"]') : null;
            if (parentInput) {
                var parentItem = parentInput.closest('li');
                var children = parentItem.querySelector(':scope > ul.children');
                if (!children) {
                    children = document.createElement('ul');
                    children.className = 'children';
                    parentItem.appendChild(children);
                }
                children.appendChild(item);
            } else {
                list.appendChild(item);
            }

            if (parentSelect) {
                var option = document.createElement('option');
                option.value = term.id;
                option.textContent = term.name;
                parentSelect.appendChild(option);
                parentSelect.value = '0';
            }

            nameInput.value = '';
            showTab(container, 'all');
            save(input);
        }).catch(function(error) {
            window.alert(error && error.message ? error.message : 'Error');
        }).finally(function() {
            submit.disabled = false;
        });
    }

    document.addEventListener('change', function(event) {
        var target = event.target;
        var container = box(target);
        if (!container) {
            return;
        }

        if (target.closest('.category-add')) {
            event.stopPropagation();
            return;
        }

        var termId = target.getAttribute('data-hithto-term');
        if (termId) {
            syncTerm(container, termId, target.checked);
        }
    }, true);

    document.addEventListener('click', function(event) {
        var target = event.target;
        var container = box(target);
        if (!container) {
            return;
        }

        var tab = target.closest('[data-hithto-tab]');
        if (tab) {
            event.preventDefault();
            showTab(container, tab.getAttribute('data-hithto-tab'));
            return;
        }

        if (target.closest('[data-hithto-add-toggle]')) {
            event.preventDefault();
            var wrapper = target.closest('.wp-hidden-children, .hithto-add-open');
            wrapper.classList.toggle('wp-hidden-children');
            wrapper.classList.toggle('hithto-add-open');
            if (wrapper.classList.contains('hithto-add-open')) {
                container.querySelector('[data-hithto-new-name]').focus();
            }
            return;
        }

        if (target.closest('[data-hithto-add-submit]')) {
            event.preventDefault();
            addTerm(container);
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Enter' && event.target.matches('[data-hithto-new-name]')) {
            event.preventDefault();
            addTerm(box(event.target));
        }
    });
})(window.wp, window.hithtoMediaCategories);
