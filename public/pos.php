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
      <div class="tot g" id="bcTotalRow" role="button" tabindex="0" title="Click to put the total in the keypad"><span>Total bill</span><span id="bcTotal"></span></div>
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
  <div class="methods" id="methods" role="group" aria-label="Payment type"><?php foreach (pay_methods() as $mk => $ml): ?><button type="button" data-m="<?= e($mk) ?>"><?= e($ml) ?></button><?php endforeach; ?></div>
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
      <button type="button" class="ab" id="abDisc"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 5L5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg><span>DISCOUNT</span></span></button>
      <button type="button" class="ab" id="abPay"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg><span>PAYMENT</span></span></button>
      <button type="button" class="ab" id="abMulti"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="9" width="15" height="11" rx="2"/><path d="M2 13h15M7 9V6a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-3"/></svg><span>MULTI PAYMENT</span></span></button>
      <button type="button" class="ab" id="itemDiscBtn"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.2"/></svg><span>ITEM DISC.</span></span></button>
      <button type="button" class="ab" id="abHold" data-proxy="hold" data-need="Add items to the order first"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg><span>HOLD ORDER</span></span></button>
      <button type="button" class="ab" id="abPrint" data-proxy="printBill" data-need="Add items to the order first"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/></svg><span>PRINT RECEIPT</span></span></button>
      <button type="button" class="ab" data-soon="CHANGE TABLE"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3L4 7l4 4M4 7h16M16 21l4-4-4-4M20 17H4"/></svg><span>CHANGE TABLE</span></span></button>
      <button type="button" class="ab" id="abSplit" aria-haspopup="true" aria-expanded="false" aria-controls="splitPop"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21v-6M12 15L6 8M12 15l6-7M6 8V3M18 8V3"/></svg><span>SPLIT</span></span></button>
      <button type="button" class="ab" id="abVoidRc" data-k="danger"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-2.5-1.8L14 21l-2-1.8L10 21l-2.5-1.8L5 21z"/><path d="M9.5 8.5l5 5M14.5 8.5l-5 5"/></svg><span>VOID RECEIPT</span></span></button>
      <button type="button" class="ab" id="abVoidTx" data-k="danger"><span class="ab-face"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg><span>VOID TRANSACTION</span></span></button>
    </div>
    <div class="act-nav" id="actNav">
      <button type="button" class="act-nav-btn" id="actNext" aria-label="Next actions">Next</button>
      <button type="button" class="act-nav-btn" id="actPrev" aria-label="Previous actions">Previous</button>
    </div>
  </aside>
  <div class="split-pop" id="splitPop" role="menu" aria-label="Split options" hidden>
    <div class="split-opts">
      <button type="button" class="split-opt" role="menuitem" data-soon="SPLIT PAYMENT"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M12 5v14"/></svg><span>SPLIT PAYMENT</span></button>
      <button type="button" class="split-opt" role="menuitem" data-soon="SPLIT BILL"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21v-6M12 15L6 8M12 15l6-7M6 8V3M18 8V3"/></svg><span>SPLIT BILL</span></button>
      <button type="button" class="split-opt" role="menuitem" data-soon="SPLIT RECEIPT"><svg class="ab-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v18l-2.5-1.8L14 21l-2-1.8L10 21l-2.5-1.8L5 21z"/><path d="M12 7v8"/></svg><span>SPLIT RECEIPT</span></button>
    </div>
  </div>
  <section class="catalog">
    <div class="tools">
      <div class="search"><?= icon('search') ?><input id="q" class="in" placeholder="Search item, SKU or scan barcode (F2)" autocomplete="off" inputmode="search"></div>
      <button class="btn" id="newOrderBtn" type="button" title="Put this order on hold and start a new order for the next customer"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>New Order</span></button>
      <button class="btn" id="heldBtn"><?= icon('pause') ?><span>Held</span> <span class="pill" id="heldCount" hidden>0</span></button>
    </div>
    <div class="chipbar" id="chipBar">
      <button type="button" class="cb-arrow" id="chipL" aria-label="Scroll categories left" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
      <div class="chips" id="chips"></div>
      <button type="button" class="cb-arrow" id="chipR" aria-label="Scroll categories right" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
      <div class="cb-track" id="chipTrack" hidden><span class="cb-thumb" id="chipThumb"></span></div>
    </div>
    <div class="grid" id="grid"></div>
    <div class="mp-panel" id="multiPanel" hidden>
      <div class="mp-card">
        <div class="sheet-h"><h2>Multiple payment</h2><button type="button" class="icon-btn" id="mpClose" aria-label="Close"><?= icon('x') ?></button></div>
        <div class="mp-head"><span>#</span><span>Payment type</span><span>Amount</span><span></span></div>
        <div class="mp-list" id="mpList"></div>
        <div class="mp-sum">
          <div><span>Total paid</span><b class="num" id="mpPaid"></b></div>
          <div class="mp-rem"><span id="mpRemL">Balance</span><b class="num" id="mpRem"></b></div>
        </div>
        <div class="sheet-f" hidden style="display:none"><!-- hidden: Proceed Payment (validated, with Yes/No confirm) completes Multiple payment --><button type="button" class="btn pri" id="mpConfirm" tabindex="-1" aria-hidden="true" disabled>Confirm payment</button></div>
      </div>
    </div>
    <div class="statusbar" id="statusBar" role="status" aria-live="polite"><span class="sb-ico" id="statusIcon" aria-hidden="true"></span><span class="sb-text" id="statusText"></span></div>
  </section>

  <aside class="cart" id="cart" aria-label="Current order">
    <div class="cart-h">
      <div class="row"><div class="seg" id="types"></div><button class="icon-btn only-m" id="closeCart" aria-label="Close cart"><?= icon('x') ?></button></div>
      <select id="table" class="in" hidden></select>
    </div>
    <div class="cart-note"><input id="note" class="in" placeholder="Remarks (appears on the receipt)" maxlength="250" aria-label="Remarks"><button type="button" class="btn md-btn" id="modBtn" title="Add modifiers to an item (Less sugar, No ice…)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h10"/><path d="M18 7h2"/><circle cx="16" cy="7" r="2"/><path d="M4 17h2"/><path d="M10 17h10"/><circle cx="8" cy="17" r="2"/></svg><span>Modifier</span></button></div>
    <div class="bill-no idle" id="bcOrderNo"><span class="bn-l">Order No.</span><b class="bn-v">—</b><span class="st st-idle">No order</span></div>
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

<div class="modal" id="reprintModal"><div class="sheet" style="width:min(420px,100%)">
  <div class="sheet-h"><h2>Receipt already printed</h2></div>
  <p class="pc-q" id="rpQ"></p>
  <div class="pc-rows" id="rpRows"></div>
  <p class="mut" style="margin:10px 2px 0;font-size:13px" id="rpNote"></p>
  <div class="sheet-f"><button type="button" class="btn" id="rpNo">Cancel</button><button type="button" class="btn pri" id="rpYes" style="min-width:150px"><span id="rpYesT">Print RE-PRINT</span></button></div>
</div></div>
<div class="modal" id="voidModal"><div class="sheet" style="width:min(420px,100%)">
  <div class="sheet-h"><h2 id="voidTitle">Void transaction</h2></div>
  <p class="pc-q" id="voidQ"></p>
  <div class="pc-rows" id="voidRows"></div>
  <div class="void-reason">
    <label class="vr-l" for="voidReason">Reason for void</label>
    <div class="vr-chips" id="voidChips"><button type="button" class="vr-chip" data-r="Wrong order">Wrong order</button><button type="button" class="vr-chip" data-r="Customer cancelled">Customer cancelled</button><button type="button" class="vr-chip" data-r="Wrong price">Wrong price</button><button type="button" class="vr-chip" data-r="Duplicate order">Duplicate order</button><button type="button" class="vr-chip" data-r="Cashier error">Cashier error</button><button type="button" class="vr-chip" data-r="Item unavailable">Item unavailable</button></div>
    <input type="text" class="in" id="voidReason" maxlength="200" autocomplete="off" placeholder="Choose above or type your own reason">
    <div class="vr-err" id="voidErr" hidden>Choose or type a reason first.</div>
  </div>
  <p class="mut" id="voidNote" style="margin:10px 2px 0;font-size:13px">The sale is marked VOID and the items go back to stock. This cannot be undone.</p>
  <div class="sheet-f"><button type="button" class="btn" id="voidNo">Cancel</button><button type="button" class="btn danger" id="voidYes" style="min-width:140px;font-weight:800"><span id="voidYesT">Void transaction</span></button></div>
</div></div>
<div class="modal" id="payConfirmModal"><div class="sheet" style="width:min(420px,100%)">
  <div class="sheet-h"><h2>Confirm payment</h2></div>
  <p class="pc-q" id="pcQ"></p>
  <div class="pc-rows" id="pcRows"></div>
  <div class="sheet-f"><button type="button" class="btn" id="pcNo">No</button><button type="button" class="btn pri" id="pcYes" style="min-width:110px">Yes</button></div>
</div></div>
<div class="modal" id="discModal"><div class="sheet" style="width:min(440px,100%)">
  <div class="sheet-h"><h2 id="discModalH">Discount details</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="dm-form disc-multi-form">
    <label class="disc-count-label">Number of Senior / PWD persons
      <input id="discPersonCount" class="in" type="number" min="1" max="20" step="1" value="1" inputmode="numeric">
    </label>
    <div id="discPeopleList" class="disc-people-list" aria-live="polite"></div>
    <p class="disc-form-hint">Enter the details for each qualified Senior Citizen or PWD customer.</p>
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

<div class="modal" id="modModal"><div class="sheet" style="width:min(500px,100%)">
  <div class="sheet-h"><h2>Item modifiers</h2><button class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="dm-form">
    <label>Item in the cart<select id="mdItem" class="in"></select></label>
    <div class="md-chips" id="mdChips"></div>
    <label>Custom note
      <div class="md-add"><input id="mdCustom" class="in" maxlength="40" placeholder="e.g. Less ice, no straw" autocomplete="off"><button type="button" class="btn" id="mdAddC">Add</button></div>
    </label>
    <div class="md-sel" id="mdSel" aria-live="polite"></div>
  </div>
  <div class="sheet-f"><button class="btn danger" id="mdClear">Clear item</button><button class="btn" data-close>Cancel</button><button class="btn pri" id="mdApply" style="min-width:120px">Apply</button></div>
</div></div>

<div class="modal" id="exitModal"><div class="sheet" style="width:min(440px,100%)">
  <div class="exit-opts" id="exitOpts">
    <button type="button" class="exit-opt" data-ex="eod"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg><?php if (can_manage()): ?><span><b>Exit to EOD page</b><small>Open the End of Day report</small></span><?php else: ?><span><b>End my shift</b><small>Review your sales, then sign out</small></span><?php endif; ?></button>
    <button type="button" class="exit-opt" data-ex="pin"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><span><b>Exit to PIN</b><small>Sign out and go to the PIN screen</small></span></button>
    <button type="button" class="exit-opt" data-ex="restart"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg><span><b>Restart POS</b><small>Reload the register</small></span></button>
    <button type="button" class="exit-opt exit-cancel" data-close><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg><span><b>Cancel</b><small>Close this menu and stay in the register</small></span></button>
  </div>
</div></div>

<div class="modal" id="eodPinModal"><div class="sheet eodpin" style="width:min(340px,100%)">
  <div class="ep-h"><b id="epTitle"><?= can_manage() ? 'End of Day' : 'End my shift' ?></b><small id="epSub"><?= can_manage() ? 'Enter your 6-digit PIN so we know who is closing the day' : 'Enter your own 6-digit PIN to end your shift' ?></small></div>
  <div class="ep-boxes" id="epBoxes" aria-live="polite"><i></i><i></i><i></i><i></i><i></i><i></i></div>
  <p class="ep-err" id="epErr" role="alert" hidden></p>
  <?php if (!can_manage()): ?><button type="button" class="ep-mgr" id="epMgr">Manager or owner? Run End of Day</button><?php endif; ?>
  <div class="ep-pad" id="epPad">
    <button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button>
    <button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button>
    <button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button>
    <button type="button" class="op" data-k="show" aria-label="Show or hide digits">&#128065;</button><button type="button" data-k="0">0</button><button type="button" class="op" data-k="del" aria-label="Backspace">&#9003;</button>
  </div>
  <button type="button" class="exit-opt exit-cancel ep-cancel" data-close><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg><span><b>Cancel</b><small>Go back to the register</small></span></button>
</div></div>

<div class="exit-pop" id="exitPop" role="alert" hidden></div>

<div class="pos-loader" id="posLoader" role="status" aria-live="polite" hidden>
  <div class="pl-wrap"><span class="pl-ring" aria-hidden="true"></span><img class="pl-logo" src="assets/img/mark-clear.png" alt="ASAS POS"></div>
  <div class="pl-text">Restarting POS&hellip;</div>
</div>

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
    'methods' => pay_methods(),
    'canExport' => can_manage(), 'canEod' => can_manage(),
    'mode' => setting('mode', 'both'), 'low' => (int)setting('low_stock', 5),
    'disc' => array_map(fn($p) => ['label' => $p[0], 'rate' => (float)$p[1], 'vx' => (bool)$p[2], 'need' => (bool)$p[3]], disc_presets()),
];
$extraJs = '<script nonce="' . csp_nonce() . '">window.POS=' . json_encode($cfg) . ';</script><script src="assets/js/pos.js?v=20261213h"></script><script src="assets/js/billdock.js"></script><script src="assets/js/pos-nocopy.js?v=20261211"></script>';
require APP_PATH . '/views/footer.php';
