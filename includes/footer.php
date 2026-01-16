        </div>
    </main>

    <?php if (isLoggedIn()): ?>
    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> BG Technologies. All rights reserved.</p>
            <p class="footer-version">Version <?= APP_VERSION ?></p>
        </div>
    </footer>
    <?php endif; ?>

    <script src="/assets/js/main.js"></script>
</body>
</html>
