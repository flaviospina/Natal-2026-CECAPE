<?php
// app/views/_rodape.php
declare(strict_types=1);
?>
<footer class="footer">
    <p class="footer__wish">Com gratidão, <strong>Equipe CECAPE</strong> · Feliz Natal e um 2027 de muitas conquistas!</p>
    <p class="footer__small">Este link é pessoal. Seus dados (nome e e-mail) são usados apenas para entregar esta mensagem.</p>
</footer>
<canvas id="snow" aria-hidden="true"></canvas>
<script src="assets/js/natal.js?v=<?= e((string) @filemtime(dirname(__DIR__, 2) . '/assets/js/natal.js')) ?>" defer></script>
</body>
</html>
