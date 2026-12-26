/* La croix retire définitivement une notification de paiement. */
document.addEventListener('click', function (e) {
    var x = e.target.closest('.nf-x');
    if (!x) return;
    var bloc = x.closest('.nf-pay');
    x.disabled = true;
    fetch(bloc.dataset.url, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' }, body: 'id=' + encodeURIComponent(x.dataset.id) })
        .then(function (r) {
            if (!r.ok) throw new Error();
            x.closest('.nf-item').remove();
            if (!bloc.querySelector('.nf-item')) bloc.remove();
        })
        .catch(function () { x.disabled = false; if (window.showToast) window.showToast('Impossible de retirer la notification.', 'error'); });
});
