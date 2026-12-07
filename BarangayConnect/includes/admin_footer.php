<?php
$flash = pull_flash();
?>
<div class="notification-center" id="notificationCenter" aria-live="polite" aria-atomic="true" <?= $flash ? '' : 'hidden' ?>>
    <div id="notificationList">
        <?php if ($flash): ?>
            <div class="notice <?= e($flash['type'] ?? 'info') ?>">
                <span class="notice-icon"><?= ($flash['type'] ?? '') === 'success' ? '✓' : (($flash['type'] ?? '') === 'error' ? '!' : 'i') ?></span>
                <span><?= e($flash['message'] ?? '') ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
(() => {
    const btn = document.getElementById('mobileMenu');
    const sidebar = document.getElementById('sidebar');
    if (btn && sidebar) btn.addEventListener('click', () => sidebar.classList.toggle('open'));

    window.showToast = function(message, type = 'info') {
        const center = document.getElementById('notificationCenter');
        const list = document.getElementById('notificationList');
        if (!center || !list) return;
        center.hidden = false;
        const t = document.createElement('div');
        t.className = 'notice ' + type;
        t.innerHTML = `<span class="notice-icon">${type === 'success' ? '✓' : (type === 'error' ? '!' : 'i')}</span><span></span>`;
        t.querySelector('span:last-child').textContent = message;
        list.appendChild(t);
        setTimeout(() => t.remove(), 3600);
        setTimeout(() => { if (!list.children.length) center.hidden = true; }, 3700);
    };

    const firstNotice = document.querySelector('#notificationList .notice');
    if (firstNotice) {
        setTimeout(() => {
            firstNotice.remove();
            const center = document.getElementById('notificationCenter');
            if (center && !document.querySelector('#notificationList .notice')) center.hidden = true;
        }, 3600);
    }
})();
</script>
</body>
</html>
