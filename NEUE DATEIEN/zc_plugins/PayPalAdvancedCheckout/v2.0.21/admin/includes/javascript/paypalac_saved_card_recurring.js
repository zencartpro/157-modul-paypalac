/**
 * Change items per page
 */
function changePerPage(newPerPage) {
    const params = new URLSearchParams(window.location.search);
    params.delete('cmd');
    params.set('page', '1'); // Reset to first page when changing per page
    params.set('per_page', newPerPage);
    window.location.href = baseUrl + (baseUrl.indexOf('?') >= 0 ? '&' : '?') + params.toString();
}

function paypalacPostAdminAction(action, params) {
    var form = document.createElement('form');
    form.method = 'post';
    var actionUrl = baseUrl;
    if (queryString) {
        actionUrl += (actionUrl.indexOf('?') >= 0 ? '&' : '?') + queryString.replace(/^&+/, '');
    }
    form.action = actionUrl;
    form.style.display = 'none';

    function addField(name, value) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value == null ? '' : String(value);
        form.appendChild(input);
    }

    addField('securityToken', window.paypalacAdminSecurityToken || '');
    addField('action', action);
    Object.keys(params || {}).forEach(function (key) {
        addField(key, params[key]);
    });
    document.body.appendChild(form);
    form.submit();
    return false;
}

function toggleEdit(el) {
    var parent = el.parentNode;
    var editContent = parent.querySelector('.edit-content');
    if (editContent) {
        editContent.classList.toggle('active');
    }
}

function updateProduct(id, originalOrdersProductsId) {
    var select = document.querySelector('select[name="set_products_id_' + id + '"]');
    var productsId = select ? select.value : '';
    return paypalacPostAdminAction('update_product_id', {
        saved_card_recurring_id: id,
        set_products_id: productsId,
        original_orders_products_id: originalOrdersProductsId
    });
}

function updateAmount(id) {
    var input = document.getElementById('set_amount_' + id);
    var amount = input ? input.value : '';
    return paypalacPostAdminAction('update_amount_subscription', {
        saved_card_recurring_id: id,
        set_amount: amount
    });
}

function updateDate(id) {
    var input = document.getElementById('set_date_' + id);
    var date = input ? input.value : '';
    return paypalacPostAdminAction('update_payment_date', {
        saved_card_recurring_id: id,
        set_date: date
    });
}

function updateCard(id) {
    var select = document.querySelector('select[name="set_card_' + id + '"]');
    var cardId = select ? select.value : '';
    return paypalacPostAdminAction('update_credit_card', {
        saved_card_recurring_id: id,
        set_card: cardId
    });
}

function toggleDetails(id) {
    var row = document.getElementById('details-' + id);
    if (row) {
        row.style.display = (row.style.display === 'none') ? 'table-row' : 'none';
    }
}

function toggleAddressEdit(id) {
    var display = document.getElementById('address-display-' + id);
    var edit = document.getElementById('address-edit-' + id);
    if (display && edit) {
        if (display.style.display === 'none') {
            display.style.display = 'block';
            edit.style.display = 'none';
        } else {
            display.style.display = 'none';
            edit.style.display = 'block';
        }
    }
}
