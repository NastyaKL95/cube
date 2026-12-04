<?php declare(strict_types=1); ?>
    </main>
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a class="logo" href="<?= e($config['base']) ?>/index.php">
                    <span class="logo-mark" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span class="logo-text">
                        <strong>ИТ-КУБ</strong>
                        <small>ЧИТА</small>
                    </span>
                </a>
                <p><?= e($config['network']) ?></p>
                <p class="footer-slogan">Создаём будущее вместе!</p>
            </div>
            <div>
                <h3>Навигация</h3>
                <ul class="footer-links">
                    <li><a href="<?= e($config['base']) ?>/about.php">О проекте</a></li>
                    <li><a href="<?= e($config['base']) ?>/programs.php">Направления</a></li>
                    <li><a href="<?= e($config['base']) ?>/schedule.php">Расписание</a></li>
                    <li><a href="<?= e($config['base']) ?>/contacts.php">Контакты</a></li>
                </ul>
            </div>
            <div>
                <h3>Контакты</h3>
                <ul class="footer-links">
                    <li><?= e($config['address']) ?></li>
                    <li><a href="<?= e($config['phone_href']) ?>"><?= e($config['phone']) ?></a></li>
                    <li><a href="mailto:<?= e($config['email']) ?>"><?= e($config['email']) ?></a></li>
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <p>© <?= date('Y') ?> <?= e($config['site_name']) ?>. Национальный проект «Образование».</p>
            <a class="to-top" href="#top">Наверх</a>
        </div>
    </footer>
    <script src="<?= e($config['base']) ?>/assets/js/main.js" defer></script>
</body>
</html>
