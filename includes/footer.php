<?php
/**
 * NexAI Reusable Footer Component
 */
?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand-col">
            <a href="<?= e(base_url('index.php')) ?>" class="brand brand-light">
                <span class="brand-mark"><?= icon('cpu', 20) ?></span>
                <span class="brand-text">Nex<span>AI</span></span>
            </a>
            <p class="footer-desc">
                The specialized marketplace connecting forward-thinking organizations with vetted Machine Learning engineers, Generative AI architects, and Computer Vision specialists.
            </p>
        </div>

        <div class="footer-col">
            <h4>Marketplace</h4>
            <ul>
                <li><a href="<?= e(base_url('projects.php')) ?>">Explore AI Projects</a></li>
                <li><a href="<?= e(base_url('talent.php')) ?>">Find AI Talent</a></li>
                <li><a href="<?= e(base_url('about.php')) ?>">How NexAI Works</a></li>
                <li><a href="<?= e(base_url('register.php')) ?>">Create Account</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>AI Specializations</h4>
            <ul>
                <li><a href="<?= e(base_url('projects.php?category=Generative+AI')) ?>">Generative AI &amp; RAG</a></li>
                <li><a href="<?= e(base_url('projects.php?category=Machine+Learning')) ?>">Predictive Machine Learning</a></li>
                <li><a href="<?= e(base_url('projects.php?category=Computer+Vision')) ?>">Computer Vision &amp; Edge AI</a></li>
                <li><a href="<?= e(base_url('projects.php?category=Natural+Language+Processing')) ?>">NLP &amp; Document AI</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Contact &amp; Support</h4>
            <ul>
                <li>Email: support@nexai.io</li>
                <li>Enterprise Desk: enterprise@nexai.io</li>
                <li>Colombo &amp; Global Remote Hub</li>
                <li>Mon–Fri · 09:00–18:00 UTC</li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> NexAI Platform. Built with native HTML5, CSS3, Vanilla JS, PHP &amp; MySQL.</p>
        <div class="footer-bottom-links">
            <a href="<?= e(base_url('about.php')) ?>">Platform Standards</a>
            <a href="<?= e(base_url('login.php')) ?>">Member Portal</a>
        </div>
    </div>
</footer>
<script src="<?= e(asset_url('js/script.js')) ?>"></script>
</body>
</html>
