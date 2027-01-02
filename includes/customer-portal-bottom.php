        </div>
    </div>
</div>
<script>
(function () {
    // CSRF: inject the per-session customer-portal token into every POST
    // form on the page — mirrors includes/partner-layout-bottom.php's
    // matching copy of this for the B2B portal.
    var csrfMeta = document.querySelector('meta[name="customer-csrf-token"]');
    if (csrfMeta) {
        var csrfToken = csrfMeta.content;
        document.querySelectorAll('form').forEach(function (f) {
            if ((f.method || '').toLowerCase() !== 'post') { return; }
            if (f.querySelector('input[name="customer_csrf"]')) { return; }
            var inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'customer_csrf'; inp.value = csrfToken;
            f.appendChild(inp);
        });
    }

    var toggle = document.getElementById('cpSidebarToggle');
    var sidebar = document.getElementById('cpSidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () { sidebar.classList.toggle('is-open'); });
    }
})();
</script>
</body>
</html>
