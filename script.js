
// ======================================
// STUDENT HUB - COMMON JAVASCRIPT
// ======================================

// Send request to PHP backend
async function api(method, url, data) {

    var options = {
        method: method,
        credentials: 'same-origin',
        headers: {}
    };

    if (data !== undefined && data !== null) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
    }

    try {
        var response = await fetch(url, options);

        var result;

        try {
            result = await response.json();
        } catch (err) {
            result = { error: 'Invalid server response' };
        }

        return {
            ok: response.ok,
            data: result
        };

    } catch (err) {
        return {
            ok: false,
            data: {
                error: 'Cannot reach server. Start Apache and MySQL in XAMPP.'
            }
        };
    }
}


// Make text safe before displaying in HTML
function esc(text) {

    var d = document.createElement('div');

    d.textContent = (text == null) ? '' : String(text);

    return d.innerHTML;
}


// Current logged-in user
var user = null;


// Check login
async function checkLogin(adminOnly) {

    var r = await api('GET', 'auth.php?action=me');

    if (!r.ok) {
        location.href = 'index.html';
        return false;
    }

    user = r.data;

    var username = document.getElementById('username');
    var adminlink = document.getElementById('adminlink');

    if (username) {
        username.textContent =
            user.name + ' (' + user.role + ')';
    }

    if (adminlink && user.role === 'admin') {
        adminlink.style.display = 'inline';
    }

    if (adminOnly && user.role !== 'admin') {

        alert('Only admin can open this page');

        location.href = 'dashboard.html';

        return false;
    }

    return true;
}


// Logout
async function logout() {

    await api('POST', 'auth.php?action=logout');

    location.href = 'index.html';
}


// Show records from PHP backend
async function showList(file, divId, makeHtml) {

    var div = document.getElementById(divId);

    if (!div) return;

    div.innerHTML = 'Loading...';

    var r = await api('GET', file);

    if (!r.ok) {

        div.innerHTML =
            '<p class="msg">' +
            esc(r.data.error || 'Unable to load data') +
            '</p>';

        return;
    }

    if (!Array.isArray(r.data)) {

        div.innerHTML = '<p>Invalid data received.</p>';

        return;
    }

    if (r.data.length === 0) {

        div.innerHTML = '<p>Nothing here yet.</p>';

        return;
    }

    var html = '';

    for (var i = 0; i < r.data.length; i++) {

        var item = r.data[i];

        html += '<div class="box">';

        html += makeHtml(item);

        // Only admin can see delete button
        if (user && user.role === 'admin') {

            html +=
                '<br><button class="delete" onclick="deleteItem(\'' +
                file + '\',' + Number(item.id) +
                ')">Delete</button>';
        }

        html += '</div>';
    }

    div.innerHTML = html;
}


// Delete record
async function deleteItem(file, id) {

    if (!confirm('Are you sure you want to delete this?')) {
        return;
    }

    var r = await api('DELETE', file + '?id=' + encodeURIComponent(id));

    if (r.ok) {

        alert('Deleted successfully!');

        location.reload();

    } else {

        alert(r.data.error || 'Delete failed!');
    }
}
