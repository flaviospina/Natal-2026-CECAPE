<?php
// app/views/_rodape.php
declare(strict_types=1);
?>
<footer class="footer">
    <svg class="footer__trees" viewBox="0 0 1176 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 90V62l40-34 40 34 30-46 34 46 46-58 46 58 30-40 34 40 50-52 50 52 36-44 36 44 44-60 44 60 30-38 34 38 48-54 48 54 34-42 34 42 46-58 46 58 30-36 30 36 50-50 50 50 36-46 36 46 40-32 24 24V90z"/>
    </svg>
    <div class="footer__inner">
        <p class="footer__wish">Boas festas e um 2027 cheio de conquistas!</p>
        <p>CECAPE · SEEDUC · Prefeitura de São Caetano do Sul</p>
        <p class="footer__small">Este link é pessoal. Seus dados (nome e e-mail) são usados apenas para entregar esta mensagem.</p>
    </div>
</footer>
<canvas id="snow" aria-hidden="true"></canvas>
<script src="assets/js/natal.js?v=<?= e((string) @filemtime(dirname(__DIR__, 2) . '/assets/js/natal.js')) ?>" defer></script>
</body>
</html>
