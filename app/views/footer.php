</main>
</div></div>
<div id="toasts" aria-live="polite"></div>
<script nonce="<?= csp_nonce() ?>">window.CSRF=<?= json_encode(csrf()) ?>;</script>
<script src="assets/js/app.js?v=20261213a"></script>
<script src="assets/js/lockdown.js?v=20261212b"></script>
<?= $extraJs ?? '' ?>
</body></html>
