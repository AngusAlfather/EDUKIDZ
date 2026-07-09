<?php
// includes/footer.php - Reusable Footer for EduKids
?>
    </main>
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>📚 EduKids</h3>
                <p>Interactive Learning Platform for Primary Pupils</p>
                <p>Making learning fun and accessible for every child.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <a href="<?php echo $base ?? '/Edukids'; ?>/home.php">Home</a>
                <a href="<?php echo $base ?? '/Edukids'; ?>/pages/courses.php">Courses</a>
                <a href="<?php echo $base ?? '/Edukids'; ?>/pages/view_materials.php">Materials</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo $base ?? '/Edukids'; ?>/pages/dashboard.php">Dashboard</a>
                    <a href="<?php echo $base ?? '/Edukids'; ?>/pages/pupil_assignments.php">Assignments</a>
                <?php else: ?>
                    <a href="<?php echo $base ?? '/Edukids'; ?>/pages/login.php">Login</a>
                    <a href="<?php echo $base ?? '/Edukids'; ?>/pages/register.php">Register</a>
                <?php endif; ?>
            </div>
            <div class="footer-section">
                <h4>Contact</h4>
                <p>📧 info@edukids.com</p>
                <p>📞 +255 123 456 789</p>
                <p>📍 Dar es Salaam, Tanzania</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> EduKids. All rights reserved. | Built with ❤️ for primary education</p>
        </div>
    </footer>

    <!-- ========================================== -->
    <!-- MOBILE MENU JAVASCRIPT                     -->
    <!-- ========================================== -->
    <script>
        /**
         * Toggle the mobile navigation menu
         */
        function toggleMenu() {
            var navLinks = document.getElementById('navLinks');
            if (navLinks) {
                navLinks.classList.toggle('open');
            }
        }

        /**
         * Close menu when clicking outside
         */
        document.addEventListener('click', function(event) {
            var navLinks = document.getElementById('navLinks');
            var toggle = document.querySelector('.menu-toggle');
            if (navLinks && toggle) {
                if (!navLinks.contains(event.target) && !toggle.contains(event.target)) {
                    navLinks.classList.remove('open');
                }
            }
        });

        /**
         * Close menu when a link is clicked (better UX)
         */
        document.querySelectorAll('.nav-links a').forEach(function(link) {
            link.addEventListener('click', function() {
                var navLinks = document.getElementById('navLinks');
                if (navLinks) {
                    navLinks.classList.remove('open');
                }
            });
        });

        /**
         * Close menu when Escape key is pressed
         */
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                var navLinks = document.getElementById('navLinks');
                if (navLinks) {
                    navLinks.classList.remove('open');
                }
            }
        });
    </script>
</body>
</html>