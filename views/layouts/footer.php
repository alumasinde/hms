</main> <!-- end main-content -->
</div> <!-- end wrapper -->

<!-- JavaScript -->
<script src="<?php echo JS_URL; ?>main.js"></script>
<script src="<?php echo JS_URL; ?>api.js"></script>

<?php foreach (['success', 'error'] as $flashType): ?>
    <?php if (Session::hasFlash($flashType)): ?>
        <div class="flash-toast flash-<?php echo $flashType; ?>" role="alert">
            <i class="fas fa-<?php echo $flashType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <span><?php echo htmlspecialchars(Session::flash($flashType)); ?></span>
            <button type="button" class="flash-close" aria-label="Dismiss"
                    onclick="this.parentElement.classList.add('flash-hide')">&times;</button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<script>
(function () {
    document.querySelectorAll('.flash-toast').forEach(function (t, i) {
        t.style.top = (18 + i * 60) + 'px';
        setTimeout(function () { t.classList.add('flash-show'); }, 60 + i * 120);
        setTimeout(function () { t.classList.add('flash-hide'); }, 6000 + i * 120);
    });
})();
</script>

</body>

</html>