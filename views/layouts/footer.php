        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<script>
    if (window.lucide) {
        lucide.createIcons();
    }

    function toggleSidebar() {
        document.getElementById('appSidebar')?.classList.toggle('open');
        document.getElementById('sidebarBackdrop')?.classList.toggle('open');
    }
</script>
</body>
</html>
