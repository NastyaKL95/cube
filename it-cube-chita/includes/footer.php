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
                    <?php if (!empty($config['vk_url'])): ?>
                        <div class="socials">
                            <a class="social-link" href="<?= e($config['vk_url']) ?>" target="_blank" rel="noopener" aria-label="Мы ВКонтакте"><?= icon('vk') ?></a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="footer-col">
                    <h3>Центр</h3>
                    <ul class="footer-links">
                        <li><a href="<?= e($config['base']) ?>/about.php">О центре</a></li>
                        <li><a href="<?= e($config['base']) ?>/teachers.php">Педагоги</a></li>
                        <li><a href="<?= e($config['base']) ?>/gallery.php">Фотогалерея</a></li>
                        <li><a href="<?= e($config['base']) ?>/news.php">Новости</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Обучение</h3>
                    <ul class="footer-links">
                        <li><a href="<?= e($config['base']) ?>/programs.php">Направления</a></li>
                        <li><a href="<?= e($config['base']) ?>/schedule.php">Расписание</a></li>
                        <li><a href="<?= e($config['base']) ?>/index.php#faq">Частые вопросы</a></li>
                        <li><a href="<?= e($config['base']) ?>/contacts.php#apply">Записаться</a></li>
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
                <div class="footer-bottom-links">
                    <a href="<?= e($config['base']) ?>/privacy.php">Политика конфиденциальности</a>
                    <a class="to-top" href="#top">Наверх ↑</a>
                </div>
            </div>
        </div>
    </footer>
    <script src="<?= e($config['base']) ?>/assets/js/main.js" defer></script>
</body>
</html>
