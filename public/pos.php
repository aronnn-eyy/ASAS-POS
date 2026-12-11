<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
$title = 'Register'; $page = 'pos'; $bodyClass = 'pos-page';
require APP_PATH . '/views/header.php';
?>
<div class="pos">
  <aside class="bill" id="bill" aria-label="Bill computation">
    <div class="bill-h"><h2>Bill computation</h2><span class="pill" id="bcItems">0 items</span></div>
    <div class="bill-lines" id="bcLines" hidden></div>
    <div class="bill-foot">
    <div class="bill-sum">
      <div class="tot"><span>Subtotal</span><span id="bcSub"></span></div>
      <div class="tot"><span id="bcTaxL"></span><span id="bcTax"></span></div>
      <div class="tot" id="bcDiscRow"><span id="bcDiscL">Discount</span><span id="bcDisc"></span></div>
      <div class="tot" id="bcSvcRow"><span id="bcSvcL">Service Charge</span><span id="bcSvc"></span></div>
      <div class="tot g"><span>Total bill</span><span id="bcTotal"></span></div>
      <div class="pay-row"><span>Payment type</span><b id="bcPay">Cash</b></div>
      <div class="change" id="bcChange"><span id="bcChL">Change</span><span class="num" id="bcChg"></span></div>
    </div>
    <div class="bill-cash">
      <input id="bcCash" class="in" aria-label="Cash received" type="text" inputmode="decimal" autocomplete="off" placeholder="0.00">
      <div class="keypad" id="bcPad" role="group" aria-label="Cash keypad">
        <button type="button" class="amt" data-amt="100">100</button><button type="button" class="amt" data-amt="200">200</button><button type="button" class="amt" data-amt="300">300</button><button type="button" class="amt" data-amt="400">400</button>
        <button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" class="op" data-k="bk" aria-label="Backspace">&#9003;</button>
        <button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" class="op" data-k="c">C</button>
        <button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="00">00</button>
        <button type="button" class="w2" data-k="0">0</button><button type="button" class="w2" data-k=".">.</button>
      </div>
    </div>
      <div class="bill-disc">
        <div class="actbox" id="actOpts">
        <div class="act-panel" id="panelDisc" hidden>
  <div class="disc-kinds" id="discKinds" role="group" aria-label="Discount type">
    <button type="button" class="dk on" data-d="reg" aria-pressed="true">Regular</button>
    <?php foreach (disc_presets() as $k => $p): ?><button type="button" class="dk" data-d="<?= e($k) ?>" aria-pressed="false"><?= e($p[0]) ?></button><?php endforeach; ?>
  </div>
        <div class="disc" hidden><select id="discT" class="in"><option value="amt"><?= e(setting('currency', '₱')) ?> off</option><option value="pct">% off</option></select><input id="discV" class="in" type="number" min="0" step="0.01" inputmode="decimal" placeholder="Discount"></div>
        </div>
        <div class="act-panel" id="panelPay" hidden>
  <div class="methods" id="methods" role="group" aria-label="Payment type"><button type="button" data-m="cash" class="on">Cash</button><button type="button" data-m="card">Card</button><button type="button" data-m="ewallet">E-wallet</button></div>
        </div>
        </div>
        <div class="disc-det" id="discDet">
          <div class="dd-h" id="discModalT">Discount details</div>
          <button type="button" class="btn dd-btn" id="discEnter" disabled><svg class="dd-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg><span>Enter Information</span></button>
        </div>
      </div>
    </div>
  </aside>
  <aside class="actrail" id="actRail" aria-label="Register actions">
    <div class="actpad" id="actPad" role="group" aria-label="Register actions">
      <button type="button" class="ab" id="abDisc"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 5L5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg><span>DISCOUNT</span></button>
      <button type="button" class="ab" id="abPay"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg><span>PAYMENT</span></button>
      <button type="button" class="ab" id="itemDiscBtn"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.2"/></svg><span>ITEM DISC.</span></button>
      <button type="button" class="ab" data-soon="VOID RECEIPT" data-k="danger"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-2.5-1.8L14 21l-2-1.8L10 21l-2.5-1.8L5 21z"/><path d="M9.5 8.5l5 5M14.5 8.5l-5 5"/></svg><span>VOID RECEIPT</span></button>
      <button type="button" class="ab" data-soon="VOID TRANSACTION" data-k="danger"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg><span>VOID TRANSACTION</span></button>
      <button type="button" class="ab" data-soon="CHANGE TABLE"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3L4 7l4 4M4 7h16M16 21l4-4-4-4M20 17H4"/></svg><span>CHANGE TABLE</span></button>
      <button type="button" class="ab" data-soon="SPLIT BILL"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21v-6M12 15L6 8M12 15l6-7M6 8V3M18 8V3"/></svg><span>SPLIT BILL</span></button>
      <button type="button" class="ab" data-soon="SPLIT PAYMENT"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M12 5v14"/></svg><span>SPLIT PAYMENT</span></button>
      <button type="button" class="ab" data-soon="SPLIT ORDER"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5"/></svg><span>SPLIT ORDER</span></button>
      <button type="button" class="ab" data-soon="OTHERS"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/></svg><span>OTHERS</span></button>
    </div>
    <div class="act-nav" id="actNav" hidden>
      <button type="button" class="act-nav-btn" id="actPrev" aria-label="Previous actions">Previous</button>
      <button type="button" class="act-nav-btn" id="actNext" aria-label="Next actions">Next</button>
    </div>
  </aside>
  <section class="catalog">
    <div class="tools">
      <div class="search"><?= icon('search') ?><input id="q" class="in" placeholder="Search item, SKU or scan barcode (F2)" autocomplete="off" inputmode="search"></div>
      <button class="btn" id="heldBtn"><?= icon('pause') ?><span>Held</span> <span class="pill" id="heldCount" hidden>0</span></button>
    </div>
    <div class="chipbar" id="chipBar">
      <button type="button" class="cb-arrow" id="chipL" aria-label="Scroll categories left" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
      <div class="chips" id="chips"></div>
      <button type="button" class="cb-arrow" id="chipR" aria-label="Scroll categories right" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
      <div class="cb-track" id="chipTrack" hidden><span class="cb-thumb" id="chipThumb"></span></div>
    </div>
    <div class="grid" id="grid"></div>
  </section>

  <aside class="cart" id="cart" aria-label="Current order">
    <div class="cart-h">
      <div class="row"><div class="seg" id="types"></div><button class="icon-btn only-m" id="closeCart" aria-label="Close cart"><?= icon('x') ?></button></div>
      <select id="table" class="in" hidden></select>
    </div>
    <div class="cart-note"><input id="note" class="in" placeholder="Remarks (appears on the receipt)" maxlength="250" aria-label="Remarks"></div>
    <div class="lines" id="lines"></div>
    <div class="cart-f">
      <div class="tot"><span>Subtotal</span><span id="sub"></span></div>
      <div class="tot" id="vexRow" hidden><span id="vexL">VAT exemption</span><span id="vex"></span></div>
      <div class="tot" id="discRow"><span id="discL">Discount</span><span id="disc"></span></div>
      <div class="tot"><span id="taxL"></span><span id="tax"></span></div>
      <div class="tot g"><span>Total</span><span id="total"></span></div>
      <div class="cart-act">
        <div class="act-top"><button class="btn" id="printBill"><?= icon('print') ?> Print Receipt</button><button class="btn" id="sendKit"><?= icon('file') ?> Send Kitchen</button></div>
        <button class="btn danger" id="clear" title="Clear cart"><?= icon('trash') ?></button>
        <button class="btn" id="hold"><?= icon('pause') ?> Hold</button>
        <button class="btn pri" id="pay">Proceed Payment (F9)</button>
      </div>
    </div>
  </aside>
  <button class="cartbar" id="cartbar"><span id="cbn">Cart · 0 items</span><span id="cbt"></span></button>
</div>

<div class="modal" id="payModal"><div class="sheet">
  <div class="sheet-h"><h2>Take payment</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="due"><span class="mut">Amount due</span><b class="num" id="dueAmt"></b></div>
  <div class="due"><span class="mut">Payment method</span><b id="payMethodNow">Cash</b></div>
  <div id="cashBox">
    <label>Cash received<input id="cashIn" class="in" type="number" min="0" step="0.01" inputmode="decimal"></label>
    <div class="quick" id="quick"></div>
    <div class="change"><span>Change</span><span class="num" id="chg">0.00</span></div>
  </div>
  <div class="sheet-f"><button class="btn" data-close>Back</button><button class="btn pri" id="confirmPay" style="min-width:160px">Confirm payment</button></div>
</div></div>

<div class="modal" id="discModal"><div class="sheet" style="width:min(440px,100%)">
  <div class="sheet-h"><h2 id="discModalH">Discount details</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="dm-form">
    <label>ID number<input id="discId" class="in" placeholder="ID number" maxlength="60" autocomplete="off"></label>
    <label>Full name<input id="discName" class="in" placeholder="Full name" maxlength="80" autocomplete="off"></label>
  </div>
  <div class="sheet-f"><button class="btn danger" id="discClear" type="button">Clear</button><button class="btn pri" id="discSave" type="button" style="min-width:120px">Save</button></div>
</div></div>

<div class="modal" id="itemModal"><div class="sheet" style="width:min(460px,100%)">
  <div class="sheet-h"><h2>Configure item</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="dm-form">
    <label>Item in the cart<select id="idItem" class="in"></select></label>
    <label>Quantity<input id="idQ" class="in" type="number" min="1" step="1" inputmode="numeric"></label>
    <div class="dm-row">
      <label>Type<select id="idT" class="in"><option value="amt"><?= e(setting('currency', '₱')) ?> off</option><option value="pct">% off</option></select></label>
      <label>Discount<input id="idV" class="in" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00"></label>
    </div>
    <div class="dm-prev" id="idPrev"></div>
  </div>
  <div class="sheet-f"><button class="btn danger" id="idRemove" hidden>Remove discount</button><button class="btn" data-close>Cancel</button><button class="btn pri" id="idApply" style="min-width:120px">Apply</button></div>
</div></div>

<div class="modal" id="heldModal"><div class="sheet">
  <div class="sheet-h"><h2>Held orders</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div id="heldList"></div>
</div></div>

<div class="modal" id="rcptModal"><div class="sheet">
  <div class="sheet-h"><h2>Payment complete</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <iframe class="rframe" id="rframe" title="Receipt"></iframe>
  <div class="sheet-f"><button class="btn" id="printR"><?= icon('print') ?> Print</button><button class="btn pri" data-close>New order</button></div>
</div></div>

<?php
$cfg = [
    'csrf' => csrf(), 'currency' => setting('currency', '₱'), 'tax' => (float)setting('tax_rate', 0),
    'taxLabel' => setting('tax_label', 'Tax'), 'svcRate' => (float)setting('service_rate', 0), 'inclusive' => setting('tax_inclusive', '1') === '1',
    'store' => setting('store_name', ''), 'address' => setting('address', ''), 'phone' => setting('phone', ''), 'cashier' => (user()['name'] ?? ''),
    'mode' => setting('mode', 'both'), 'low' => (int)setting('low_stock', 5),
    'disc' => array_map(fn($p) => ['label' => $p[0], 'rate' => (float)$p[1], 'vx' => (bool)$p[2]], disc_presets()),
];
$extraJs = '<script nonce="' . csp_nonce() . '">window.POS=' . json_encode($cfg) . ';</script><script src="assets/js/pos.js"></script><script src="assets/js/billdock.js"></script>';
require APP_PATH . '/views/footer.php';
