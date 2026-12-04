<?php declare(strict_types=1); ?>
    </main>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-top">
                <div class="footer-brand">
                    <a class="logo" href="<?= e($config['base']) ?>/index.php">
                        <?= logo_mark() ?>
                        <span class="logo-text">
                            <strong>ИТ-КУБ</strong>
                            <small>Чита</small>
                        </span>
                    </a>
                    <p><?= e($config['network']) ?></p>
                </div>
                <div class="footer-col">
                    <h3>Навигация</h3>
                    <ul class="footer-links">
                        <li><a href="<?= e($config['base']) ?>/about.php">О проекте</a></li>
                        <li><a href="<?= e($config['base']) ?>/programs.php">Направления</a></li>
                        <li><a href="<?= e($config['base']) ?>/schedule.php">Расписание</a></li>
                        <li><a href="<?= e($config['base']) ?>/contacts.php">Контакты</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Контакты</h3>
                    <ul class="footer-links">
                        <li><?= e($config['address']) ?></li>
                        <li><a href="<?= e($config['phone_href']) ?>"><?= e($config['phone']) ?></a></li>
                        <li><a href="mailto:<?= e($config['email']) ?>"><?= e($config['email']) ?></a></li>
                    </ul>
                </div>
            </div>
            <p class="footer-slogan" aria-hidden="true">Создаём будущее вместе</p>
            <div class="footer-bottom">
                <p>© <?= date('Y') ?> <?= e($config['site_name']) ?> · Национальный проект «Образование»</p>
                <a class="to-top" href="#top">Наверх ↑</a>
            </div>
        </div>
    </footer>
    <script src="<?= e($config['base']) ?>/assets/js/main.js" defer></script>
</body>
</html>
