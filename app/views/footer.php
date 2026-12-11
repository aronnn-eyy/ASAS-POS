</main>
</div></div>
<div id="toasts" aria-live="polite"></div>
<script nonce="<?= csp_nonce() ?>">window.CSRF=<?= json_encode(csrf()) ?>;</script>
<script src="assets/js/app.js"></script>
<?= $extraJs ?? '' ?>
</body></html>
