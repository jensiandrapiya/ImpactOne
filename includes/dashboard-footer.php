        </main>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-srQvJw6Q5w2aKhrbDaH5M3k9oyM5fN7GkGKc79ryH2643Jc4J8i0JjsODaLPU5xs" crossorigin="anonymous"></script>
<script src="<?php echo $rootUrl; ?>/assets/js/animations.js"></script>

<!-- Mobile Sidebar Toggler Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const dashboardSidebar = document.getElementById('dashboardSidebar');
    
    if (sidebarToggle && dashboardSidebar) {
        sidebarToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            dashboardSidebar.classList.toggle('show');
        });

        // Close sidebar if clicked outside on mobile viewports
        document.addEventListener('click', function (event) {
            const isClickInside = dashboardSidebar.contains(event.target) || sidebarToggle.contains(event.target);
            if (!isClickInside && dashboardSidebar.classList.contains('show')) {
                dashboardSidebar.classList.remove('show');
            }
        });
    }
});
</script>

<?php echo $pageScripts ?? ''; ?>
</body>
</html>
