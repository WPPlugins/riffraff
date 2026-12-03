document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-riffraff-confirm');

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
