(function(settings) {
    'use strict';

    var panel = document.querySelector('.hithto-media-bulk-categories');
    var form = document.getElementById('posts-filter');
    if (!settings || !panel || !form) {
        return;
    }

    var selects = form.querySelectorAll('select[name="action"], select[name="action2"]');
    var tablenav = form.querySelector('.tablenav.top');
    if (tablenav) {
        tablenav.parentNode.insertBefore(panel, tablenav.nextSibling);
    }

    function isCategoryAction(value) {
        return value.indexOf(settings.prefix) === 0;
    }

    function update(select) {
        selects.forEach(function(other) {
            if (other !== select) {
                other.value = select.value;
            }
        });
        panel.hidden = !isCategoryAction(select.value);
    }

    selects.forEach(function(select) {
        select.addEventListener('change', function() {
            update(select);
        });
    });

    form.addEventListener('submit', function(event) {
        var submitter = event.submitter;
        if (!submitter || (submitter.id !== 'doaction' && submitter.id !== 'doaction2')) {
            return;
        }

        var select = form.querySelector('select[name="' + (submitter.id === 'doaction2' ? 'action2' : 'action') + '"]');
        if (!select || !isCategoryAction(select.value)) {
            return;
        }

        if (!panel.querySelector('input[type="checkbox"]:checked')) {
            event.preventDefault();
            panel.hidden = false;
            window.alert(settings.noCategory);
        }
    });
})(window.hithtoMediaBulkCategories);
