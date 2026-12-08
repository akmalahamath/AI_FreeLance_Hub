<?php
/**
 * Shared Document Footer
 */
$extraJs = $extraJs ?? [];
if (!empty($isDashboard)): ?>
        </main>
    </div>
<?php endif; ?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="<?= e(url('index.php')) ?>" class="brand-logo">
                <img src="<?= e(url('assets/images/logo.png')) ?>" alt="<?= e(APP_NAME) ?> logo" class="brand-logo-img">
                <span class="brand-text">Talent<span>AI</span></span>
            </a>
            <p class="footer-desc">
                Specialized marketplace connecting forward-thinking organizations with vetted Machine Learning, NLP, Computer Vision, and Generative AI engineers.
            </p>
        </div>

        <div>
            <h4>Platform</h4>
            <ul class="footer-links">
                <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
                <li><a href="<?= e(url('services.php')) ?>">AI Services</a></li>
                <li><a href="<?= e(url('projects.php')) ?>">Browse Projects</a></li>
                <li><a href="<?= e(url('about.php')) ?>">About TalentAI</a></li>
            </ul>
        </div>

        <div>
            <h4>Workspaces</h4>
            <ul class="footer-links">
                <li><a href="<?= e(url('register.php?role=freelancer')) ?>">Join as AI Freelancer</a></li>
                <li><a href="<?= e(url('register.php?role=client')) ?>">Hire AI Talent</a></li>
                <li><a href="<?= e(url('login.php')) ?>">Account Sign In</a></li>
                <li><a href="<?= e(url('contact.php')) ?>">Contact Support</a></li>
            </ul>
        </div>

        <div>
            <h4>AI Domains</h4>
            <ul class="footer-links">
                <li><a href="<?= e(url('services.php?category=Machine+Learning')) ?>">Machine Learning</a></li>
                <li><a href="<?= e(url('services.php?category=Generative+AI')) ?>">Generative AI</a></li>
                <li><a href="<?= e(url('services.php?category=Computer+Vision')) ?>">Computer Vision</a></li>
                <li><a href="<?= e(url('services.php?category=Natural+Language+Processing')) ?>">NLP &amp; LLMs</a></li>
            </ul>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &ndash; AI Projects and Services Freelancing Platform.</p>
    </div>
</footer>

<script src="<?= e(url('assets/js/main.js')) ?>"></script>
<script src="<?= e(url('assets/js/validation.js')) ?>"></script>
<?php foreach ((array)$extraJs as $jsFile): ?>
    <script src="<?= e(url('assets/js/' . ltrim($jsFile, '/'))) ?>"></script>
<?php endforeach; ?>
</body>
</html>
