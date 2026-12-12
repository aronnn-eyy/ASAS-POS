</main>
</div></div>
<div id="toasts" aria-live="polite"></div>
<script nonce="<?= csp_nonce() ?>">window.CSRF=<?= json_encode(csrf()) ?>;</script>
<script src="assets/js/app.js?v=20261213a"></script>
<script src="assets/js/lockdown.js?v=nozoom1"></script>
<script src="assets/js/pwa.js?v=pwa1"></script>
<?= $extraJs ?? '' ?>
</body></html>
