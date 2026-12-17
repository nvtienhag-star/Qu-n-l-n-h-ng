        </main>
        <footer class="site-footer"><span>Orderly · Quản lý đơn hàng</span><span>Được xây dựng bằng PHP và SQLite</span></footer>
    </div>
</div>
<script>
(() => {
    const shell = document.getElementById('appShell');
    const toggle = document.getElementById('menuToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    const closeMenu = () => { shell.classList.remove('nav-open'); toggle.setAttribute('aria-expanded', 'false'); };
    toggle.addEventListener('click', () => {
        const opened = shell.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', String(opened));
    });
    backdrop.addEventListener('click', closeMenu);
    document.querySelectorAll('.alert-close').forEach(button => button.addEventListener('click', () => button.closest('.alert').remove()));
})();
</script>
</body>
</html>
