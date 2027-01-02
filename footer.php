    </main>

    <!-- BAG DRAWER -->
    <div class="drawer-backdrop" id="drawer-backdrop" onclick="closeBagDrawer()"></div>
    <aside class="bag-drawer" id="bag-drawer" aria-label="Shopping bag">
        <div class="drawer-header">
            <h3>Your bag</h3>
            <button type="button" class="close-drawer-btn" onclick="closeBagDrawer()">✕</button>
        </div>
        <div class="drawer-body">
            <!-- Mode Switcher: Pickup vs Delivery -->
            <div class="drawer-mode-tabs">
                <button type="button" class="drawer-mode-tab active" id="drawer-tab-pickup" onclick="setOrderMode('pickup')">
                    Self Pickup (Free)
                </button>
                <button type="button" class="drawer-mode-tab" id="drawer-tab-delivery" onclick="setOrderMode('delivery')">
                    Delivery (+RM 2.00)
                </button>
            </div>

            <!-- Pickup Details Box -->
            <div class="pickup-box" id="bag-pickup-panel">
                <strong>Pickup at <span id="drawer-campus-label">Main Campus · Central food court</span></strong>
                <span>Ready in ~10–12 mins after checkout, or schedule a pickup time below.</span>
            </div>

            <!-- Delivery Details Box -->
            <div class="pickup-box" id="bag-delivery-panel" style="display:none;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px;">
                    <strong style="margin:0;">Campus delivery (<span id="drawer-delivery-campus">Main Campus</span>)</strong>
                    <button type="button" id="btn-detect-customer-gps" onclick="detectCustomerCurrentLocation()" style="display:inline-flex; align-items:center; gap:5px; padding:5px 9px; border-radius:999px; border:1px solid #1e462c; background:#edf3ea; color:#1e462c; font-size:11px; font-weight:700; cursor:pointer; white-space:nowrap;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="M12 2v3m0 14v3M2 12h3m14 0h3"></path><circle cx="12" cy="12" r="7"></circle></svg>
                        Use my GPS
                    </button>
                </div>
                <div id="customer-gps-pill" style="display:none; margin-bottom:8px; padding:7px 10px; border-radius:8px; background:#edf5ea; border:1px solid #b9d6b3; color:#1e462c; font-size:11.5px; font-weight:600; align-items:center; justify-content:space-between; gap:8px;">
                    <span id="customer-gps-label">Live GPS pin active</span>
                    <button type="button" onclick="clearCustomerGpsLocation()" style="background:none; border:none; color:#b42318; font-size:11px; font-weight:700; cursor:pointer; padding:0;">Clear</button>
                </div>
                <span>Select drop-off location (or use GPS above):</span>
                <select class="pickup-select" id="delivery-spot-select" onchange="saveDeliverySpot(true)">
                    <option value="FTMK">FTMK (Near Central)</option>
                    <option value="STEP">STEP (Central)</option>
                    <option value="Kolej Kediaman Al-Jazari">Kolej Kediaman Al-Jazari</option>
                    <option value="FTKEK">FTKEK</option>
                    <option value="FTKE">FTKE</option>
                    <option value="FTKM">FTKM</option>
                    <option value="FTKIP">FTKIP</option>
                    <option value="Kolej Kediaman Satria">Kolej Kediaman Satria</option>
                    <option value="Kolej Kediaman Lestari">Kolej Kediaman Lestari (East Hostel)</option>
                </select>
                <div id="delivery-distance-quote" style="margin-top:8px; background:#fffdf9; border:1px solid #e4dccb; border-radius:8px; padding:7px 10px; font-size:11.5px; color:#5b554a;">
                    Distance-based delivery fee calculated automatically.
                </div>

                <!-- 3 Delivery Speed Options (Slower / Normal / Fast) -->
                <div style="margin-top:10px;">
                    <span style="display:block; font-size:11.5px; font-weight:700; color:#1e462c; margin-bottom:6px;">Delivery speed option:</span>
                    <div id="delivery-speed-picker" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:6px;">
                        <button type="button" id="speed-opt-slower" onclick="setDeliverySpeed('slower')" style="padding:8px 6px; border-radius:9px; border:1.5px solid #dcd9d0; background:#ffffff; color:#1a1e1b; cursor:pointer; text-align:center; display:flex; flex-direction:column; align-items:center; gap:2px; transition:all 0.14s;">
                            <span style="font-size:12px; font-weight:700;">Slower</span>
                            <span style="font-size:10px; color:#616962;">30–45 mins</span>
                            <span id="speed-fee-slower" style="font-size:11.5px; font-weight:800; color:#1e462c; margin-top:2px;">RM 1.00</span>
                        </button>
                        <button type="button" id="speed-opt-normal" onclick="setDeliverySpeed('normal')" style="padding:8px 6px; border-radius:9px; border:1.5px solid #1e462c; background:#edf3ea; color:#1e462c; cursor:pointer; text-align:center; display:flex; flex-direction:column; align-items:center; gap:2px; transition:all 0.14s;">
                            <span style="font-size:12px; font-weight:700;">Normal</span>
                            <span style="font-size:10px; color:#4f5f53;">18–25 mins</span>
                            <span id="speed-fee-normal" style="font-size:11.5px; font-weight:800; color:#1e462c; margin-top:2px;">RM 2.00</span>
                        </button>
                        <button type="button" id="speed-opt-fast" onclick="setDeliverySpeed('fast')" style="padding:8px 6px; border-radius:9px; border:1.5px solid #dcd9d0; background:#ffffff; color:#1a1e1b; cursor:pointer; text-align:center; display:flex; flex-direction:column; align-items:center; gap:2px; transition:all 0.14s;">
                            <span style="font-size:12px; font-weight:700;">Fast</span>
                            <span style="font-size:10px; color:#8c6a27; font-weight:600;">10–15 mins</span>
                            <span id="speed-fee-fast" style="font-size:11.5px; font-weight:800; color:#8c6a27; margin-top:2px;">RM 4.50</span>
                        </button>
                    </div>
                </div>

                <input type="text" class="delivery-input" id="delivery-note-input" placeholder="Room, floor, or landmark note..." oninput="saveDeliverySpot()">
            </div>

            <!-- Schedule Order Box (Applies to both Pickup & Delivery) -->
            <div class="pickup-box" id="bag-schedule-box" style="margin-top:8px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:7px;">
                    <strong style="margin:0;">Order timing</strong>
                    <span id="schedule-badge-preview" style="font-size:10.5px; font-weight:700; color:#1e462c; background:#edf3ea; padding:2px 8px; border-radius:999px;">Now (ASAP)</span>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; background:#ebe8df; padding:3px; border-radius:8px; margin-bottom:8px;">
                    <button type="button" id="sched-tab-now" onclick="setOrderScheduleMode('now')" style="padding:6px 8px; border:none; border-radius:6px; background:#ffffff; color:#1e462c; font-size:11.5px; font-weight:700; cursor:pointer; box-shadow:0 1px 2px rgba(0,0,0,0.06);">Order Now</button>
                    <button type="button" id="sched-tab-later" onclick="setOrderScheduleMode('schedule')" style="padding:6px 8px; border:none; border-radius:6px; background:transparent; color:#616962; font-size:11.5px; font-weight:600; cursor:pointer;">Schedule Order</button>
                </div>
                <div id="schedule-picker-fields" style="display:none;">
                    <div style="display:grid; grid-template-columns:1.15fr 1fr; gap:6px; margin-bottom:7px;">
                        <div>
                            <label for="schedule-date-input" style="display:block; font-size:10.5px; font-weight:600; color:#5b625c; margin-bottom:3px;">Date</label>
                            <input type="date" id="schedule-date-input" onchange="updateSchedulePreview()" style="width:100%; height:34px; border:1px solid #d7d5ce; border-radius:7px; padding:0 8px; font-size:12px; background:#ffffff; color:#181b18;">
                        </div>
                        <div>
                            <label for="schedule-time-input" style="display:block; font-size:10.5px; font-weight:600; color:#5b625c; margin-bottom:3px;">Time</label>
                            <input type="time" id="schedule-time-input" onchange="updateSchedulePreview()" style="width:100%; height:34px; border:1px solid #d7d5ce; border-radius:7px; padding:0 8px; font-size:12px; background:#ffffff; color:#181b18;">
                        </div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:5px; margin-bottom:6px;">
                        <button type="button" onclick="pickQuickScheduleTime('12:30')" style="font-size:10.5px; font-weight:600; padding:4px 8px; border-radius:999px; border:1px solid #d7d5ce; background:#ffffff; color:#1e462c; cursor:pointer;">12:30 PM</button>
                        <button type="button" onclick="pickQuickScheduleTime('13:00')" style="font-size:10.5px; font-weight:600; padding:4px 8px; border-radius:999px; border:1px solid #d7d5ce; background:#ffffff; color:#1e462c; cursor:pointer;">1:00 PM</button>
                        <button type="button" onclick="pickQuickScheduleTime('17:30')" style="font-size:10.5px; font-weight:600; padding:4px 8px; border-radius:999px; border:1px solid #d7d5ce; background:#ffffff; color:#1e462c; cursor:pointer;">5:30 PM</button>
                        <button type="button" onclick="pickQuickScheduleTime('19:30')" style="font-size:10.5px; font-weight:600; padding:4px 8px; border-radius:999px; border:1px solid #d7d5ce; background:#ffffff; color:#1e462c; cursor:pointer;">7:30 PM</button>
                    </div>
                    <div id="schedule-validation-msg" style="font-size:11px; color:#546056;">Pick a date &amp; time at least 20 mins ahead (up to 7 days).</div>
                </div>
            </div>

            <div id="bag-items-container"></div>

            <label class="eco-check-row" id="bag-eco-row">
                <span><strong>Bring my own container</strong> (-RM 0.50 · Pickup only)</span>
                <input type="checkbox" id="bag-eco-checkbox" onchange="toggleEcoFromBag(this.checked)">
            </label>

            <!-- Promo / Voucher Code Box -->
            <div style="background:#ffffff; border:1px solid #dfddd6; border-radius:10px; padding:10px 12px; margin-top:8px;">
                <div style="font-size:12px; font-weight:600; color:#1a1e1b; margin-bottom:6px;">Promo code</div>
                <div style="display:flex; gap:6px;">
                    <input type="text" id="bag-promo-input" placeholder="Enter code (e.g. MIRUL2)" style="flex:1; height:34px; border:1px solid #d7d5ce; border-radius:7px; padding:0 10px; font-size:12px; font-weight:600; text-transform:uppercase;">
                    <button type="button" onclick="applyPromoCode()" style="background:#1e462c; color:#ffffff; border:none; padding:0 12px; border-radius:7px; font-size:12px; font-weight:600; cursor:pointer;">Apply</button>
                </div>
                <div id="bag-promo-applied" style="display:none; margin-top:7px; background:#edf5ea; border:1px solid #c4dcc0; color:#1e462c; padding:6px 9px; border-radius:7px; font-size:11.5px; font-weight:600; justify-content:space-between; align-items:center;">
                    <span id="bag-promo-applied-text"></span>
                    <button type="button" onclick="removePromoCode()" style="background:none; border:none; color:#b42318; font-weight:600; cursor:pointer; font-size:11px;">Remove</button>
                </div>
                <div id="bag-available-promos" style="display:flex; flex-wrap:wrap; gap:5px; margin-top:7px;"></div>
            </div>
        </div>
        <div class="drawer-footer">
            <div class="summary-line">
                <span>Subtotal</span>
                <span id="summary-subtotal">RM 0.00</span>
            </div>
            <div class="summary-line" id="summary-eco-row" style="display:none; color:#2b6a3e; font-weight:600;">
                <span>Own container discount</span>
                <span>-RM 0.50</span>
            </div>
            <div class="summary-line" id="summary-promo-row" style="display:none; color:#1e462c; font-weight:600;">
                <span id="summary-promo-label">Promo discount</span>
                <span id="summary-promo-value">-RM 0.00</span>
            </div>
            <div class="summary-line">
                <span id="summary-fee-label">Self-pickup fee</span>
                <span id="summary-fee-value" style="color:#1e462c; font-weight:600;">Free</span>
            </div>
            <div class="summary-line total">
                <span>Total</span>
                <span id="summary-total">RM 0.00</span>
            </div>
            <!-- UniFood E-Wallet Payment Box -->
            <div style="background:#f5f4ef; border:1px solid #e2e0d9; border-radius:10px; padding:10px 12px; margin-bottom:10px; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <div style="font-size:12px; font-weight:600; color:#1a1e1b;">UniFood E-Wallet</div>
                    <div style="font-size:11.5px; color:#5a635b; margin-top:1px;">
                        Balance: <strong id="bag-wallet-balance" style="color:#1e462c;">RM 50.00</strong>
                    </div>
                </div>
                <button type="button" onclick="openEWalletModal()" style="background:#ffffff; border:1px solid #d5d3cb; color:#1a1e1b; font-size:11.5px; font-weight:600; padding:5px 10px; border-radius:7px; cursor:pointer;">
                    Top up
                </button>
            </div>
            <button type="button" class="checkout-btn" id="checkout-btn" onclick="placeOrder()">
                <span id="checkout-btn-text">Pay with E-Wallet</span>
                <span>→</span>
            </button>
        </div>
    </aside>

    <!-- UNIFOOD E-WALLET MODAL -->
    <div class="modal-backdrop" id="ewallet-modal" onclick="if(event.target===this) closeEWalletModal()">
        <div class="modal-card" style="max-width:460px; width:100%;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <div>
                    <h3 style="margin:0; font-size:17px; font-weight:700; color:#1a1e1b;">UniFood E-Wallet</h3>
                    <span id="ewallet-owner-subtitle" style="font-size:12px; color:#616962; font-weight:500;">Account balance & transactions</span>
                </div>
                <button type="button" class="close-drawer-btn" onclick="closeEWalletModal()">✕</button>
            </div>

            <!-- Balance Card -->
            <div style="background:radial-gradient(circle at 50% 42%, #2d6641 0%, #1e462c 52%, #112a1a 100%); color:#fbf8f0; border:1px solid rgba(198,160,82,0.42); border-radius:14px; padding:20px 22px; margin-bottom:16px; box-shadow:0 12px 28px rgba(17,42,26,0.22);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <span style="font-size:10.5px; font-weight:600; letter-spacing:0.14em; text-transform:uppercase; color:#dfc07a;" id="ewallet-role-pill">Available balance</span>
                </div>
                <div style="font-family:var(--font-sans); font-size:30px; font-weight:700; letter-spacing:-0.6px; margin:2px 0 6px; color:#fbf8f0;" id="ewallet-modal-balance">RM 0.00</div>
                <div style="font-size:12px; color:rgba(243,237,224,0.75);" id="ewallet-auto-note">
                    Used for campus orders and automatic stall &amp; runner payouts.
                </div>
            </div>

            <!-- Quick Top Up Section (Real Stripe FPX / Card / GrabPay + Demo Mode) -->
            <div style="background:#f7f6f2; border:1px solid #e5e3dc; border-radius:12px; padding:14px; margin-bottom:16px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                    <span style="font-size:12.5px; font-weight:700; color:#1a1e1b;">Add funds</span>
                    <span id="stripe-mode-pill" style="font-size:10.5px; font-weight:700; padding:3px 9px; border-radius:999px; background:#edf3ea; color:#1e462c; border:1px solid #cfe0cb;">Stripe FPX · Checking...</span>
                </div>

                <!-- Payment Method Selector -->
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; background:#eceae2; padding:3px; border-radius:9px; margin-bottom:10px;">
                    <button type="button" id="topup-tab-stripe" onclick="setWalletTopUpMethod('stripe')" style="padding:7px 8px; border:none; border-radius:7px; background:#ffffff; color:#1e462c; font-size:11.5px; font-weight:700; cursor:pointer; box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                        FPX Bank / Card / GrabPay
                    </button>
                    <button type="button" id="topup-tab-demo" onclick="setWalletTopUpMethod('demo')" style="padding:7px 8px; border:none; border-radius:7px; background:transparent; color:#616962; font-size:11.5px; font-weight:600; cursor:pointer;">
                        Instant Demo Credit
                    </button>
                </div>

                <div id="stripe-bank-hint" style="font-size:11px; color:#546056; margin-bottom:9px; line-height:1.45;">
                    Supports Maybank2u, CIMB Clicks, Bank Islam, RHB, Public Bank, Visa/Mastercard &amp; GrabPay (min RM 2.00).
                </div>

                <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:8px; margin-bottom:10px;">
                    <button type="button" onclick="handleWalletQuickTopUp(10)" style="background:#ffffff; border:1px solid #d7d5ce; color:#1a1e1b; font-weight:600; font-size:12.5px; padding:8px 4px; border-radius:8px; cursor:pointer;">+RM 10</button>
                    <button type="button" onclick="handleWalletQuickTopUp(20)" style="background:#ffffff; border:1px solid #d7d5ce; color:#1a1e1b; font-weight:600; font-size:12.5px; padding:8px 4px; border-radius:8px; cursor:pointer;">+RM 20</button>
                    <button type="button" onclick="handleWalletQuickTopUp(50)" style="background:#ffffff; border:1px solid #d7d5ce; color:#1a1e1b; font-weight:600; font-size:12.5px; padding:8px 4px; border-radius:8px; cursor:pointer;">+RM 50</button>
                    <button type="button" onclick="handleWalletQuickTopUp(100)" style="background:#ffffff; border:1px solid #d7d5ce; color:#1a1e1b; font-weight:600; font-size:12.5px; padding:8px 4px; border-radius:8px; cursor:pointer;">+RM 100</button>
                </div>
                <div style="display:flex; gap:8px;">
                    <input type="number" id="ewallet-custom-amount" min="2" max="5000" step="0.50" placeholder="Custom amount (RM)" style="flex:1; padding:8px 12px; border:1px solid #d7d5ce; border-radius:8px; font-size:13px; background:#ffffff; outline:none;">
                    <button type="button" id="ewallet-topup-submit" onclick="topUpCustomWallet()" style="background:#1e462c; color:#ffffff; border:none; padding:8px 14px; border-radius:8px; font-size:12.5px; font-weight:600; cursor:pointer; white-space:nowrap;">Pay via FPX</button>
                </div>
                <div id="stripe-topup-feedback" style="display:none; margin-top:8px; font-size:11.5px; padding:8px 10px; border-radius:8px;"></div>
            </div>

            <!-- Recent Wallet Transactions -->
            <div>
                <div style="font-size:12.5px; font-weight:600; color:#1a1e1b; margin-bottom:8px; display:flex; justify-content:space-between; align-items:center;">
                    <span>Recent transactions</span>
                    <button type="button" onclick="refreshWalletBalance()" style="background:none; border:none; color:#1e462c; font-size:12px; font-weight:600; cursor:pointer;">Refresh</button>
                </div>
                <div id="ewallet-tx-list" style="max-height:190px; overflow-y:auto; display:flex; flex-direction:column; gap:8px; padding-right:2px;">
                    <div style="font-size:12px; color:#616962; text-align:center; padding:18px 0;">Loading transactions...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- UNIVERSAL EDIT PROFILE & PHOTO MODAL (For Student, Stall Owner/Vendor, and Rider) -->
    <div class="modal-backdrop" id="profile-edit-modal" onclick="if(event.target===this) closeProfileModal()">
        <div class="modal-card" style="max-width:460px; width:100%;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <div>
                    <h3 style="margin:0; font-size:17px; font-weight:700; color:#1a1e1b;" id="profile-modal-title">Edit profile</h3>
                    <span id="profile-modal-role-label" style="font-size:12px; color:#616962; font-weight:500;">Update your account details and photo</span>
                </div>
                <button type="button" class="close-drawer-btn" onclick="closeProfileModal()">✕</button>
            </div>

            <!-- Live Profile Photo Preview & Upload -->
            <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; background:#f7f6f2; border:1px solid #e5e3dc; border-radius:12px; padding:16px; margin-bottom:16px;">
                <div style="position:relative; width:82px; height:82px; border-radius:50%; border:2px solid #d2d0c7; overflow:hidden; background:#e8ece6; display:flex; align-items:center; justify-content:center; margin-bottom:10px;">
                    <img id="profile-modal-avatar-img" src="" alt="Profile Preview" style="width:100%; height:100%; object-fit:cover; display:none;">
                    <span id="profile-modal-avatar-initials" style="font-size:24px; font-weight:700; color:#1e462c;">UF</span>
                </div>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; justify-content:center;">
                    <label style="display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:600; color:#1a1e1b; cursor:pointer; background:#ffffff; border:1px solid #d7d5ce; padding:7px 13px; border-radius:8px;">
                        Upload photo
                        <input type="file" id="profile-avatar-file-input" accept="image/png, image/jpeg, image/jpg, image/webp, image/gif" style="display:none;" onchange="handleProfileFileSelect(this)">
                    </label>
                    <button type="button" onclick="markProfileAvatarRemoved()" style="background:#ffffff; border:1px solid #edd0cc; color:#b42318; font-size:12px; font-weight:600; padding:7px 11px; border-radius:8px; cursor:pointer;">
                        Remove
                    </button>
                </div>
                <div id="profile-file-chosen-name" style="font-size:11.5px; color:#1e462c; font-weight:600; margin-top:6px; display:none;"></div>
            </div>

            <!-- Form Fields -->
            <div style="display:flex; flex-direction:column; gap:12px; margin-bottom:18px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; color:#2b312c; margin-bottom:4px;" id="profile-name-label">Full name</label>
                    <input type="text" id="profile-input-name" placeholder="Enter your name" style="width:100%; padding:9px 12px; border:1px solid #d7d5ce; border-radius:8px; font-size:13px; outline:none;">
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#2b312c; margin-bottom:4px;">Email</label>
                        <input type="text" id="profile-input-email" placeholder="you@utem.edu.my" style="width:100%; padding:9px 12px; border:1px solid #d7d5ce; border-radius:8px; font-size:12.5px; outline:none;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#2b312c; margin-bottom:4px;">Phone number</label>
                        <input type="text" id="profile-input-phone" placeholder="012-3456789" style="width:100%; padding:9px 12px; border:1px solid #d7d5ce; border-radius:8px; font-size:12.5px; outline:none;">
                    </div>
                </div>

                <!-- Vendor-Only Field: Stall Name -->
                <div id="profile-field-stall-wrap" style="display:none;">
                    <label style="display:block; font-size:12px; font-weight:600; color:#2b312c; margin-bottom:4px;">Stall / Cafe name</label>
                    <input type="text" id="profile-input-stall" placeholder="e.g. Cafe Abang Mirul" style="width:100%; padding:9px 12px; border:1px solid #d7d5ce; border-radius:8px; font-size:13px; outline:none;">
                </div>

                <!-- Rider-Only Field: Vehicle Info -->
                <div id="profile-field-vehicle-wrap" style="display:none;">
                    <label style="display:block; font-size:12px; font-weight:600; color:#2b312c; margin-bottom:4px;">Vehicle & plate number</label>
                    <input type="text" id="profile-input-vehicle" placeholder="e.g. Motorcycle (Honda EX5) · MCL 4821" style="width:100%; padding:9px 12px; border:1px solid #d7d5ce; border-radius:8px; font-size:13px; outline:none;">
                </div>

                <!-- Campus Location / Zone -->
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; color:#2b312c; margin-bottom:4px;" id="profile-location-label">Campus location</label>
                    <input type="text" id="profile-input-location" placeholder="e.g. Main Campus · UTeM" style="width:100%; padding:9px 12px; border:1px solid #d7d5ce; border-radius:8px; font-size:12.5px; outline:none;">
                </div>
            </div>

            <div style="display:flex; gap:10px;">
                <button type="button" onclick="closeProfileModal()" style="flex:1; padding:10px; border-radius:9px; border:1px solid #d7d5ce; background:#ffffff; color:#3b423c; font-size:13px; font-weight:600; cursor:pointer;">
                    Cancel
                </button>
                <button type="button" id="btn-save-user-profile" onclick="saveUserProfile()" style="flex:2; padding:10px; border-radius:9px; border:none; background:#1e462c; color:#ffffff; font-size:13px; font-weight:600; cursor:pointer;">
                    Save changes
                </button>
            </div>
        </div>
    </div>

    <!-- LIVE RIDER <-> CUSTOMER ORDER CHAT MODAL -->
    <div class="modal-backdrop" id="order-chat-modal" onclick="if(event.target===this) closeOrderChatModal()">
        <div class="modal-card" style="max-width:460px; width:100%; display:flex; flex-direction:column; padding:20px 22px;">
            <!-- Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:12px; border-bottom:1px solid #e5e3dc; margin-bottom:12px;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <h3 style="margin:0; font-size:16px; font-weight:700; color:#1a1e1b;" id="chat-modal-title">Order chat</h3>
                        <span id="chat-modal-order-badge" style="font-size:11px; font-weight:600; background:#edf3ea; color:#1e462c; padding:2px 8px; border-radius:6px;">#UF-000</span>
                    </div>
                    <div style="font-size:12px; color:#616962; margin-top:2px;" id="chat-modal-partner-subtitle">Delivery conversation</div>
                </div>
                <button type="button" class="close-drawer-btn" onclick="closeOrderChatModal()">✕</button>
            </div>

            <!-- Messages Scroll Area -->
            <div id="order-chat-messages" style="height:260px; overflow-y:auto; background:#f7f6f2; border:1px solid #e5e3dc; border-radius:10px; padding:12px; display:flex; flex-direction:column; gap:10px; margin-bottom:10px;">
                <div style="text-align:center; color:#616962; font-size:12px; margin:auto;">Loading messages...</div>
            </div>

            <!-- Quick Reply Chips -->
            <div id="order-chat-quick-chips" style="display:flex; gap:6px; overflow-x:auto; padding-bottom:6px; margin-bottom:8px;"></div>

            <!-- Input Row -->
            <form onsubmit="sendOrderChatMessage(event)" style="display:flex; gap:8px; margin:0;">
                <input type="text" id="order-chat-input" placeholder="Write a message..." autocomplete="off" style="flex:1; padding:9px 12px; border:1px solid #d7d5ce; border-radius:9px; font-size:13px; outline:none;">
                <button type="submit" id="btn-send-chat" style="background:#1e462c; color:#ffffff; border:none; padding:9px 16px; border-radius:9px; font-size:13px; font-weight:600; cursor:pointer; flex-shrink:0;">
                    Send
                </button>
            </form>
        </div>
    </div>

    <!-- HELP / PROFILE MODAL -->
    <div class="modal-backdrop" id="info-modal" onclick="if(event.target===this) closeInfoModal()">
        <div class="modal-card" id="info-modal-content"></div>
    </div>

    <!-- LIVE RIDER GPS TRACKING MODAL -->
    <div class="modal-backdrop" id="live-track-modal" onclick="if(event.target===this) closeLiveTrackModal()">
        <div class="modal-card" style="max-width:560px; width:100%; padding:20px 22px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; gap:10px;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <h3 id="track-modal-title" style="margin:0; font-size:17px; font-weight:700; color:#1e462c;">Live Delivery Tracking</h3>
                        <span id="track-live-pill" style="font-size:10.5px; font-weight:700; padding:3px 9px; border-radius:999px; background:#edf3ea; color:#1e462c; border:1px solid #b9d6b3;">LIVE GPS</span>
                    </div>
                    <div id="track-modal-sub" style="font-size:12px; color:#5e6860; margin-top:2px;">Connecting to rider location...</div>
                </div>
                <button type="button" class="close-drawer-btn" onclick="closeLiveTrackModal()">✕</button>
            </div>

            <div id="live-track-map" style="width:100%; height:310px; border-radius:14px; border:1px solid #dfd9cb; background:#eef2ec; overflow:hidden; margin-bottom:12px;"></div>

            <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; margin-bottom:12px;">
                <div style="background:#f8f6f0; border:1px solid #e6dfd0; border-radius:10px; padding:9px 11px;">
                    <div style="font-size:10px; font-weight:700; color:#746e62; text-transform:uppercase; letter-spacing:0.05em;">Rider</div>
                    <div id="track-rider-name" style="font-size:12.5px; font-weight:700; color:#1e462c; margin-top:2px;">-</div>
                    <div id="track-rider-plate" style="font-size:11px; color:#667067;">-</div>
                </div>
                <div style="background:#f8f6f0; border:1px solid #e6dfd0; border-radius:10px; padding:9px 11px;">
                    <div style="font-size:10px; font-weight:700; color:#746e62; text-transform:uppercase; letter-spacing:0.05em;">Distance Left</div>
                    <div id="track-rem-km" style="font-size:16px; font-weight:800; color:#1e462c; margin-top:2px;">-</div>
                </div>
                <div style="background:#f8f6f0; border:1px solid #e6dfd0; border-radius:10px; padding:9px 11px;">
                    <div style="font-size:10px; font-weight:700; color:#746e62; text-transform:uppercase; letter-spacing:0.05em;">Est. Arrival</div>
                    <div id="track-eta-mins" style="font-size:16px; font-weight:800; color:#8c6a27; margin-top:2px;">-</div>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; font-size:11.5px; color:#616962;">
                <span id="track-updated-at">Updating every 4 seconds...</span>
                <button type="button" onclick="refreshLiveTrackNow()" style="background:#1e462c; color:#ffffff; border:none; border-radius:8px; padding:6px 12px; font-size:11.5px; font-weight:600; cursor:pointer;">Refresh GPS</button>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    <!-- TOAST -->
    <div class="toast" id="toast">
        <span id="toast-text">Added to bag</span>
        <button type="button" class="toast-action" id="toast-btn" onclick="openBagDrawer()">View Bag</button>
    </div>

    <?php
    $appJsVersion = @filemtime(__DIR__ . '/app.js') ?: '1';
    ?>
    <script src="app.js?v=<?php echo $appJsVersion; ?>"></script>
    <script src="i18n.js"></script>
    <script>
        window.UNIFOOD_WALLET_BALANCE = 0.00;

        async function refreshWalletBalance() {
            const u = window.CURRENT_USER || {};
            const params = new URLSearchParams({
                action: 'balance',
                portal: u.portal || 'explore',
                role: u.role || 'Student',
                user_id: u.id || '1',
                full_name: u.fullName || 'Campus Student',
                seller_id: u.sellerId || 1,
                rider_id: u.riderId || 1
            });

            try {
                const res = await fetch('api_wallet.php?' + params.toString());
                const data = await res.json();
                if (data && data.success) {
                    const bal = parseFloat(data.balance) || 0;
                    window.UNIFOOD_WALLET_BALANCE = bal;
                    const fmt = 'RM ' + bal.toFixed(2);

                    const topEl = document.getElementById('top-wallet-balance');
                    const sideEl = document.getElementById('sidebar-wallet-badge');
                    const bagEl = document.getElementById('bag-wallet-balance');
                    const modalEl = document.getElementById('ewallet-modal-balance');
                    const vendorStatEl = document.getElementById('vendor-stat-sales');
                    const riderStatEl = document.getElementById('stat-earnings');

                    if (topEl) topEl.textContent = fmt;
                    if (sideEl) sideEl.textContent = fmt;
                    if (bagEl) bagEl.textContent = fmt;
                    if (modalEl) modalEl.textContent = fmt;
                    if (vendorStatEl && data.role_type === 'seller') vendorStatEl.textContent = fmt;
                    if (riderStatEl && data.role_type === 'rider') riderStatEl.textContent = fmt;

                    const ownerSub = document.getElementById('ewallet-owner-subtitle');
                    if (ownerSub && data.owner_name) ownerSub.textContent = data.owner_name;

                    const rolePill = document.getElementById('ewallet-role-pill');
                    const autoNote = document.getElementById('ewallet-auto-note');
                    if (rolePill) {
                        if (data.role_type === 'seller') {
                            rolePill.textContent = 'VENDOR E-WALLET · AUTO CUSTOMER PAYOUTS';
                            if (autoNote) autoNote.textContent = 'Customer E-Wallet order payments are automatically credited here.';
                        } else if (data.role_type === 'rider') {
                            rolePill.textContent = 'RIDER E-WALLET · AUTO DELIVERY FEE PAYOUTS';
                            if (autoNote) autoNote.textContent = 'Delivery fees (+RM 2.00/drop) are automatically transferred here upon delivery.';
                        } else {
                            rolePill.textContent = 'STUDENT / CUSTOMER E-WALLET';
                            if (autoNote) autoNote.textContent = 'Use your UniFood E-Wallet to pay for campus self-pickup and runner deliveries.';
                        }
                    }

                    const txContainer = document.getElementById('ewallet-tx-list');
                    if (txContainer) {
                        const txs = Array.isArray(data.transactions) ? data.transactions : [];
                        if (txs.length === 0) {
                            txContainer.innerHTML = '<div style="font-size:12px; color:#78867a; text-align:center; padding:18px; background:#f9fbf8; border-radius:10px;">No E-Wallet transactions yet.</div>';
                        } else {
                            txContainer.innerHTML = txs.map(t => {
                                const amt = parseFloat(t.amount) || 0;
                                const isPos = amt >= 0;
                                const sign = isPos ? '+' : '-';
                                const color = isPos ? '#1b6830' : '#b83b2b';
                                const bg = isPos ? '#eaf6e7' : '#fdf0ee';
                                return `
                                    <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 12px; background:#ffffff; border:1px solid #e6ede3; border-radius:10px;">
                                        <div style="min-width:0; padding-right:10px;">
                                            <div style="font-size:12px; font-weight:700; color:#1e462c; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${t.description}</div>
                                            <div style="font-size:10.5px; color:#78867a; margin-top:2px;">${t.formatted_time || 'Just now'}</div>
                                        </div>
                                        <span style="font-size:12px; font-weight:800; color:${color}; background:${bg}; padding:3px 8px; border-radius:999px; flex-shrink:0;">
                                            ${sign}RM ${Math.abs(amt).toFixed(2)}
                                        </span>
                                    </div>
                                `;
                            }).join('');
                        }
                    }
                }
            } catch (e) { }
        }

        let walletTopUpMethod = 'stripe';
        let stripeGatewayStatus = { configured: false, mode: 'unconfigured' };

        async function refreshStripeStatus() {
            const pill = document.getElementById('stripe-mode-pill');
            try {
                const res = await fetch('api_stripe.php?action=status');
                const data = await res.json();
                if (data && data.success) {
                    stripeGatewayStatus = data;
                    if (pill) {
                        if (data.mode === 'live') {
                            pill.textContent = 'Stripe Live · FPX Ready';
                            pill.style.background = '#edf3ea';
                            pill.style.color = '#1e462c';
                            pill.style.borderColor = '#b9d6b3';
                        } else if (data.mode === 'test') {
                            pill.textContent = 'Stripe Test Mode · FPX';
                            pill.style.background = '#fdf6e7';
                            pill.style.color = '#8c6a27';
                            pill.style.borderColor = '#e6d3a7';
                        } else {
                            pill.textContent = 'Stripe Keys Needed';
                            pill.style.background = '#f5f1e8';
                            pill.style.color = '#686256';
                            pill.style.borderColor = '#dfd7c5';
                        }
                    }
                }
            } catch (e) { }
        }

        function setWalletTopUpMethod(method) {
            walletTopUpMethod = method === 'demo' ? 'demo' : 'stripe';
            const tabStripe = document.getElementById('topup-tab-stripe');
            const tabDemo = document.getElementById('topup-tab-demo');
            const hint = document.getElementById('stripe-bank-hint');
            const submitBtn = document.getElementById('ewallet-topup-submit');
            const fb = document.getElementById('stripe-topup-feedback');
            if (fb) fb.style.display = 'none';

            if (walletTopUpMethod === 'stripe') {
                if (tabStripe) { tabStripe.style.background = '#ffffff'; tabStripe.style.color = '#1e462c'; tabStripe.style.fontWeight = '700'; tabStripe.style.boxShadow = '0 1px 3px rgba(0,0,0,0.08)'; }
                if (tabDemo) { tabDemo.style.background = 'transparent'; tabDemo.style.color = '#616962'; tabDemo.style.fontWeight = '600'; tabDemo.style.boxShadow = 'none'; }
                if (hint) hint.textContent = 'Supports Maybank2u, CIMB Clicks, Bank Islam, RHB, Public Bank, Visa/Mastercard & GrabPay (min RM 2.00).';
                if (submitBtn) submitBtn.textContent = 'Pay via FPX';
            } else {
                if (tabDemo) { tabDemo.style.background = '#ffffff'; tabDemo.style.color = '#1e462c'; tabDemo.style.fontWeight = '700'; tabDemo.style.boxShadow = '0 1px 3px rgba(0,0,0,0.08)'; }
                if (tabStripe) { tabStripe.style.background = 'transparent'; tabStripe.style.color = '#616962'; tabStripe.style.fontWeight = '600'; tabStripe.style.boxShadow = 'none'; }
                if (hint) hint.textContent = 'Demo credit adds simulated campus funds instantly without redirecting to a bank.';
                if (submitBtn) submitBtn.textContent = 'Top up';
            }
        }

        function showStripeFeedback(msg, isError) {
            const fb = document.getElementById('stripe-topup-feedback');
            if (!fb) return;
            fb.style.display = 'block';
            fb.style.background = isError ? '#fef3f2' : '#edf3ea';
            fb.style.border = isError ? '1px solid #f5c2c0' : '1px solid #c5ddc0';
            fb.style.color = isError ? '#b42318' : '#1e462c';
            fb.textContent = msg;
        }

        async function startStripeTopUp(amount) {
            const amt = parseFloat(amount) || 0;
            if (amt < 2 || amt > 5000) {
                showStripeFeedback('Malaysian FPX online banking requires an amount between RM 2.00 and RM 5,000.00.', true);
                return;
            }
            const submitBtn = document.getElementById('ewallet-topup-submit');
            const prevLabel = submitBtn ? submitBtn.textContent : 'Pay via FPX';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Connecting...';
            }
            showStripeFeedback('Connecting securely to Stripe Malaysia FPX / Card checkout...', false);

            try {
                const fd = new FormData();
                fd.append('action', 'create_topup_session');
                fd.append('amount', amt.toFixed(2));
                const res = await fetch('api_stripe.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data && data.success && data.checkout_url) {
                    window.location.href = data.checkout_url;
                    return;
                }
                showStripeFeedback((data && data.error) ? data.error : 'Unable to start Stripe checkout.', true);
            } catch (e) {
                showStripeFeedback('Network error connecting to Stripe payment server.', true);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = prevLabel;
                }
            }
        }

        function handleWalletQuickTopUp(amount) {
            if (walletTopUpMethod === 'stripe') {
                startStripeTopUp(amount);
            } else {
                topUpWallet(amount);
            }
        }

        function openEWalletModal() {
            const modal = document.getElementById('ewallet-modal');
            if (modal) {
                modal.classList.add('open');
                refreshWalletBalance();
                refreshStripeStatus();
            }
        }

        function closeEWalletModal() {
            const modal = document.getElementById('ewallet-modal');
            if (modal) modal.classList.remove('open');
        }

        async function topUpWallet(amount) {
            const u = window.CURRENT_USER || {};
            const fd = new FormData();
            fd.append('action', 'topup');
            fd.append('amount', amount);
            fd.append('portal', u.portal || 'explore');
            fd.append('role', u.role || 'Student');
            fd.append('user_id', u.id || '1');
            fd.append('full_name', u.fullName || 'Campus Student');
            fd.append('seller_id', u.sellerId || 1);
            fd.append('rider_id', u.riderId || 1);

            try {
                const res = await fetch('api_wallet.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data && data.success) {
                    if (typeof showToast === 'function') {
                        showToast(data.message, null);
                    }
                    await refreshWalletBalance();
                } else if (typeof showToast === 'function') {
                    showToast(data.error || 'Top-up failed', null);
                }
            } catch (e) { }
        }

        function topUpCustomWallet() {
            const inp = document.getElementById('ewallet-custom-amount');
            const val = inp ? parseFloat(inp.value) : 0;
            if (!val || val <= 0) {
                if (typeof showToast === 'function') showToast('Enter a valid top-up amount in RM.', null);
                return;
            }
            if (walletTopUpMethod === 'stripe') {
                startStripeTopUp(val);
            } else {
                inp.value = '';
                topUpWallet(val);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            refreshWalletBalance();
        });

        // ==========================================================
        // UNIVERSAL USER PROFILE & AVATAR EDITOR (Student, Vendor, Rider)
        // ==========================================================
        let pendingProfileAvatarFile = null;
        let profileRemoveAvatarFlag = false;

        async function openProfileModal() {
            const modal = document.getElementById('profile-edit-modal');
            if (!modal) return;

            pendingProfileAvatarFile = null;
            profileRemoveAvatarFlag = false;
            const fileInp = document.getElementById('profile-avatar-file-input');
            if (fileInp) fileInp.value = '';
            const chosenLbl = document.getElementById('profile-file-chosen-name');
            if (chosenLbl) chosenLbl.style.display = 'none';

            modal.classList.add('open');

            try {
                const res = await fetch('api_profile.php?action=get');
                const data = await res.json();
                if (data && data.success && data.profile) {
                    const p = data.profile;
                    document.getElementById('profile-input-name').value = p.full_name || '';
                    document.getElementById('profile-input-email').value = p.email || '';
                    document.getElementById('profile-input-phone').value = p.phone || '';
                    document.getElementById('profile-input-stall').value = p.stall_name || '';
                    document.getElementById('profile-input-location').value = p.campus_location || 'Main Campus';
                    document.getElementById('profile-input-vehicle').value = p.vehicle_info || '';

                    const stallWrap = document.getElementById('profile-field-stall-wrap');
                    const vehicleWrap = document.getElementById('profile-field-vehicle-wrap');
                    const roleLbl = document.getElementById('profile-modal-role-label');
                    const nameLbl = document.getElementById('profile-name-label');

                    if (p.role_type === 'seller') {
                        if (stallWrap) stallWrap.style.display = 'block';
                        if (vehicleWrap) vehicleWrap.style.display = 'none';
                        if (roleLbl) roleLbl.textContent = 'Stall Owner / Vendor Profile & Picture';
                        if (nameLbl) nameLbl.textContent = 'Stall Owner Display Name';
                    } else if (p.role_type === 'rider') {
                        if (stallWrap) stallWrap.style.display = 'none';
                        if (vehicleWrap) vehicleWrap.style.display = 'block';
                        if (roleLbl) roleLbl.textContent = 'Campus Runner / Rider Profile & Picture';
                        if (nameLbl) nameLbl.textContent = 'Rider Full Name';
                    } else {
                        if (stallWrap) stallWrap.style.display = 'none';
                        if (vehicleWrap) vehicleWrap.style.display = 'none';
                        if (roleLbl) roleLbl.textContent = 'Student / Customer Profile & Picture';
                        if (nameLbl) nameLbl.textContent = 'Student Full Name';
                    }

                    updateProfileModalAvatarPreview(p.avatar_url, p.full_name);
                }
            } catch (e) { }
        }

        function closeProfileModal() {
            const modal = document.getElementById('profile-edit-modal');
            if (modal) modal.classList.remove('open');
        }

        function updateProfileModalAvatarPreview(src, nameText) {
            const img = document.getElementById('profile-modal-avatar-img');
            const initEl = document.getElementById('profile-modal-avatar-initials');
            if (src) {
                if (img) {
                    img.src = src;
                    img.style.display = 'block';
                }
                if (initEl) initEl.style.display = 'none';
            } else {
                if (img) img.style.display = 'none';
                if (initEl) {
                    const words = String(nameText || 'UF').trim().split(/\s+/);
                    initEl.textContent = words.length >= 2
                        ? (words[0][0] + words[1][0]).toUpperCase()
                        : String(nameText || 'UF').substring(0, 2).toUpperCase();
                    initEl.style.display = 'block';
                }
            }
        }

        function handleProfileFileSelect(input) {
            if (input.files && input.files[0]) {
                pendingProfileAvatarFile = input.files[0];
                profileRemoveAvatarFlag = false;
                const chosenLbl = document.getElementById('profile-file-chosen-name');
                if (chosenLbl) {
                    chosenLbl.textContent = 'Selected: ' + pendingProfileAvatarFile.name;
                    chosenLbl.style.display = 'block';
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    updateProfileModalAvatarPreview(e.target.result, document.getElementById('profile-input-name').value);
                };
                reader.readAsDataURL(pendingProfileAvatarFile);
            }
        }

        function markProfileAvatarRemoved() {
            pendingProfileAvatarFile = null;
            profileRemoveAvatarFlag = true;
            const fileInp = document.getElementById('profile-avatar-file-input');
            if (fileInp) fileInp.value = '';
            const chosenLbl = document.getElementById('profile-file-chosen-name');
            if (chosenLbl) {
                chosenLbl.textContent = 'Photo will be removed on Save';
                chosenLbl.style.display = 'block';
            }
            updateProfileModalAvatarPreview(null, document.getElementById('profile-input-name').value);
        }

        async function saveUserProfile() {
            const btn = document.getElementById('btn-save-user-profile');
            const origText = btn ? btn.textContent : 'Save Profile Changes ✓';
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Saving...';
            }

            const fd = new FormData();
            fd.append('action', 'save');
            fd.append('full_name', document.getElementById('profile-input-name').value.trim());
            fd.append('email', document.getElementById('profile-input-email').value.trim());
            fd.append('phone', document.getElementById('profile-input-phone').value.trim());
            fd.append('stall_name', document.getElementById('profile-input-stall').value.trim());
            fd.append('campus_location', document.getElementById('profile-input-location').value.trim());
            fd.append('vehicle_info', document.getElementById('profile-input-vehicle').value.trim());

            if (pendingProfileAvatarFile) {
                fd.append('avatar', pendingProfileAvatarFile);
            } else if (profileRemoveAvatarFlag) {
                fd.append('remove_avatar', '1');
            }

            try {
                const res = await fetch('api_profile.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data && data.success && data.profile) {
                    const p = data.profile;
                    if (window.CURRENT_USER) {
                        window.CURRENT_USER.fullName = p.full_name;
                    }

                    // 1. Update Sidebar & Top Bar Name & Avatar live
                    const sideName = document.getElementById('sidebar-user-name');
                    if (sideName) sideName.textContent = p.full_name;
                    const topName = document.getElementById('top-user-name');
                    if (topName) topName.textContent = p.full_name;

                    const sideAvatar = document.getElementById('sidebar-user-avatar') || document.querySelector('.sidebar-user .user-avatar');
                    if (sideAvatar) {
                        if (p.avatar_url) {
                            sideAvatar.style.overflow = 'hidden';
                            sideAvatar.style.padding = '0';
                            sideAvatar.innerHTML = '<img src="' + p.avatar_url + '" alt="Avatar" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">';
                        } else {
                            sideAvatar.style.overflow = '';
                            sideAvatar.style.padding = '';
                            sideAvatar.textContent = p.initials || 'UF';
                        }
                    }
                    const topAvatar = document.getElementById('top-user-avatar');
                    if (topAvatar) {
                        if (p.avatar_url) {
                            topAvatar.innerHTML = '<img src="' + p.avatar_url + '" alt="Avatar" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">';
                        } else {
                            topAvatar.textContent = p.initials || 'UF';
                        }
                    }

                    // 2. Update Vendor Portal Header if on vendor.php
                    const vImg = document.getElementById('vendor-hero-avatar-img');
                    const vPl = document.getElementById('vendor-hero-avatar-placeholder');
                    if (vImg || vPl) {
                        if (p.avatar_url) {
                            if (vImg) { vImg.src = p.avatar_url; vImg.style.display = 'block'; }
                            if (vPl) vPl.style.display = 'none';
                        } else {
                            if (vImg) vImg.style.display = 'none';
                            if (vPl) vPl.style.display = 'block';
                        }
                    }
                    if (p.stall_name) {
                        const vTitle = document.getElementById('vendor-header-title');
                        if (vTitle) vTitle.textContent = p.stall_name + ' · Order Manager';
                        const vPill = document.getElementById('vendor-verified-pill');
                        if (vPill) vPill.textContent = '✓ VERIFIED STALL: ' + p.stall_name.toUpperCase();
                        const vStrong = document.getElementById('vendor-header-stall-strong');
                        if (vStrong) vStrong.textContent = p.stall_name;
                    }
                    if (p.campus_location) {
                        const vCamp = document.getElementById('vendor-campus-pill');
                        if (vCamp) vCamp.textContent = p.campus_location;
                    }

                    // 3. Update Rider Portal Hero if on rider.php
                    const rName = document.getElementById('rider-hero-name');
                    if (rName) rName.textContent = p.full_name;
                    const rVeh = document.getElementById('rider-hero-vehicle');
                    if (rVeh && p.vehicle_info) rVeh.textContent = '🛵 ' + p.vehicle_info;
                    const rZone = document.getElementById('rider-hero-zone');
                    if (rZone && p.campus_location) rZone.textContent = '📍 ' + p.campus_location;
                    if (typeof updatePageAvatars === 'function') {
                        updatePageAvatars(p.avatar_url);
                    }

                    closeProfileModal();
                    if (typeof showToast === 'function') {
                        showToast('Profile updated.', null);
                    }
                } else if (typeof showToast === 'function') {
                    showToast(data.error || 'Could not update profile', null);
                }
            } catch (e) {
                if (typeof showToast === 'function') {
                    showToast('Error updating profile: ' + e.message, null);
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = origText;
                }
            }
        }

        // ==========================================================
        // LIVE RIDER <-> CUSTOMER ORDER CHAT SYSTEM
        // ==========================================================
        let activeChatOrderCode = '';
        let activeChatViewerRole = 'student';
        let chatPollTimer = null;

        function openOrderChatModal(orderCode, partnerName, viewerRole) {
            const modal = document.getElementById('order-chat-modal');
            if (!modal) return;

            activeChatOrderCode = orderCode;
            const u = window.CURRENT_USER || {};
            const rawRole = String(viewerRole || u.role || 'student').toLowerCase();
            activeChatViewerRole = (rawRole.includes('rider') || rawRole.includes('runner')) ? 'rider' : 'student';

            const badgeEl = document.getElementById('chat-modal-order-badge');
            if (badgeEl) badgeEl.textContent = '#' + orderCode;

            const titleEl = document.getElementById('chat-modal-title');
            const subEl = document.getElementById('chat-modal-partner-subtitle');
            if (activeChatViewerRole === 'rider') {
                if (titleEl) titleEl.textContent = 'Chat with Customer';
                if (subEl) subEl.textContent = 'Customer: ' + (partnerName || 'Campus Student') + ' · Live Delivery Chat';
            } else {
                if (titleEl) titleEl.textContent = 'Chat with Campus Runner';
                if (subEl) subEl.textContent = 'Runner: ' + (partnerName || 'Muhammad Alif 🛵') + ' · Live Delivery Chat';
            }

            renderChatQuickChips();
            modal.classList.add('open');
            loadOrderChatMessages(true);

            if (chatPollTimer) clearInterval(chatPollTimer);
            chatPollTimer = setInterval(() => {
                loadOrderChatMessages(false);
            }, 2500);

            setTimeout(() => {
                const inp = document.getElementById('order-chat-input');
                if (inp) inp.focus();
            }, 100);
        }

        function closeOrderChatModal() {
            const modal = document.getElementById('order-chat-modal');
            if (modal) modal.classList.remove('open');
            if (chatPollTimer) {
                clearInterval(chatPollTimer);
                chatPollTimer = null;
            }
            activeChatOrderCode = '';
        }

        function renderChatQuickChips() {
            const chipWrap = document.getElementById('order-chat-quick-chips');
            if (!chipWrap) return;

            const chips = activeChatViewerRole === 'rider'
                ? [
                    'On my way to the stall.',
                    'Picked up your food, heading over now.',
                    'I have arrived at the drop-off point.',
                    'Waiting at the stall counter.'
                ]
                : [
                    'Okay, thank you!',
                    'I am waiting at the lobby entrance.',
                    'Please message when you arrive.',
                    'Ride safe, thanks!'
                ];

            chipWrap.innerHTML = chips.map(text => `
                <button type="button" onclick="sendQuickChatChip(${JSON.stringify(text).replace(/"/g, '&quot;')})" style="background:#f2f1ec; border:1px solid #dfddd6; color:#1a1e1b; font-size:11.5px; font-weight:500; padding:5px 10px; border-radius:7px; cursor:pointer; white-space:nowrap; flex-shrink:0;">
                    ${text}
                </button>
            `).join('');
        }

        async function loadOrderChatMessages(scrollToBottom = false) {
            if (!activeChatOrderCode) return;
            const box = document.getElementById('order-chat-messages');
            if (!box) return;

            try {
                const res = await fetch('api_chat.php?action=list&order_code=' + encodeURIComponent(activeChatOrderCode));
                const data = await res.json();
                if (!data || !data.success) return;

                const msgs = Array.isArray(data.messages) ? data.messages : [];
                if (msgs.length === 0) {
                    box.innerHTML = `
                        <div style="text-align:center; color:#78867a; font-size:12px; margin:auto; padding:20px;">
                            <div style="font-size:26px; margin-bottom:6px;">💬</div>
                            <strong>No messages yet for Order #${activeChatOrderCode}</strong>
                            <div style="font-size:11px; margin-top:4px;">Send a message or tap a quick reply below to start chatting!</div>
                        </div>
                    `;
                    return;
                }

                const wasNearBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 60;

                box.innerHTML = msgs.map(m => {
                    const isMine = m.sender_role === activeChatViewerRole;
                    const align = isMine ? 'flex-end' : 'flex-start';
                    const bubbleBg = isMine ? '#1e462c' : '#ffffff';
                    const bubbleColor = isMine ? '#ffffff' : '#1b261e';
                    const borderStyle = isMine ? 'none' : '1px solid #dce6d8';
                    const roleTag = m.sender_role === 'rider' ? 'Runner' : 'Customer';

                    return `
                        <div style="display:flex; flex-direction:column; align-items:${align};">
                            <div style="font-size:10px; font-weight:700; color:#6c7d6f; margin-bottom:2px; padding:0 4px;">
                                ${roleTag} · ${m.sender_name} · ${m.formatted_time || 'Just now'}
                            </div>
                            <div style="max-width:82%; background:${bubbleBg}; color:${bubbleColor}; border:${borderStyle}; padding:9px 13px; border-radius:14px; font-size:12.5px; line-height:1.45; box-shadow:0 2px 6px rgba(0,0,0,0.04); word-break:break-word;">
                                ${m.message.replace(/</g, '&lt;').replace(/>/g, '&gt;')}
                            </div>
                        </div>
                    `;
                }).join('');

                if (scrollToBottom || wasNearBottom) {
                    box.scrollTop = box.scrollHeight;
                }
            } catch (e) { }
        }

        async function sendOrderChatMessage(e) {
            if (e) e.preventDefault();
            const inp = document.getElementById('order-chat-input');
            if (!inp || !activeChatOrderCode) return;

            const text = inp.value.trim();
            if (!text) return;
            inp.value = '';

            await postChatMessage(text);
        }

        async function sendQuickChatChip(text) {
            if (!activeChatOrderCode || !text) return;
            await postChatMessage(text);
        }

        async function postChatMessage(text) {
            const u = window.CURRENT_USER || {};
            const fd = new FormData();
            fd.append('action', 'send');
            fd.append('order_code', activeChatOrderCode);
            fd.append('sender_role', activeChatViewerRole);
            fd.append('sender_name', u.fullName || (activeChatViewerRole === 'rider' ? 'Muhammad Alif (Runner)' : 'Campus Customer'));
            fd.append('message', text);

            try {
                const res = await fetch('api_chat.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data && data.success) {
                    await loadOrderChatMessages(true);
                }
            } catch (e) { }
        }
    </script>

    <!-- UNIVERSAL REVIEW MODAL (RATE SELLER OR RIDER) -->
    <div class="modal-backdrop" id="review-modal" onclick="if(event.target===this) closeReviewModal()">
        <div class="modal-card" style="max-width:460px; width:100%;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <div>
                    <h3 id="review-modal-title" style="margin:0; font-size:17px; font-weight:700; color:#1a1e1b;">Leave a review</h3>
                    <span id="review-modal-subtitle" style="font-size:12px; color:#616962;">Rate a stall or campus runner</span>
                </div>
                <button type="button" class="close-drawer-btn" onclick="closeReviewModal()">✕</button>
            </div>

            <form id="review-submit-form" onsubmit="submitUserReview(event)">
                <input type="hidden" id="rev-order-code" value="">
                <input type="hidden" id="rev-rating-val" value="5">

                <!-- Target Type Switcher -->
                <div id="rev-picker-wrap" style="margin-bottom:12px;">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; background:#f2ece0; padding:4px; border-radius:9px; margin-bottom:10px;">
                        <button type="button" id="rev-type-menu" onclick="setReviewTargetType('menu')" style="padding:7px 4px; border-radius:7px; border:none; font-size:12.5px; font-weight:600; cursor:pointer; background:#1e462c; color:#f4dfab;">Dish / Menu</button>
                        <button type="button" id="rev-type-rider" onclick="setReviewTargetType('rider')" style="padding:7px 4px; border-radius:7px; border:none; font-size:12.5px; font-weight:600; cursor:pointer; background:transparent; color:#5b554a;">Campus Runner</button>
                    </div>
                    <label style="display:block; font-size:12px; font-weight:600; color:#181b18; margin-bottom:4px;" id="rev-target-label">Select delivered dish</label>
                    <select id="rev-target-select" required style="width:100%; height:38px; border:1px solid #dfd6c3; border-radius:8px; padding:0 10px; font-size:13px; font-weight:500; background:#ffffff;"></select>
                    <div id="rev-locked-notice" style="display:none; margin-top:8px; background:#f8f4eb; border:1px solid #e4dccb; color:#686256; border-radius:8px; padding:10px 12px; font-size:12px; line-height:1.45;">
                        Reviews are only available after your order has been delivered. Once your order is marked delivered, eligible dishes and runners will appear here.
                    </div>
                </div>

                <!-- Interactive 5-Star Picker -->
                <div style="background:#f7f6f2; border:1px solid #e5e3dc; border-radius:10px; padding:14px; text-align:center; margin-bottom:12px;">
                    <div style="font-size:12px; font-weight:600; color:#4b534c; margin-bottom:4px;">Rating</div>
                    <div id="rev-stars-row" style="display:inline-flex; gap:8px; font-size:30px; cursor:pointer; user-select:none;">
                        <span onclick="pickReviewStar(1)" data-star="1" style="color:#d98a1c;">★</span>
                        <span onclick="pickReviewStar(2)" data-star="2" style="color:#d98a1c;">★</span>
                        <span onclick="pickReviewStar(3)" data-star="3" style="color:#d98a1c;">★</span>
                        <span onclick="pickReviewStar(4)" data-star="4" style="color:#d98a1c;">★</span>
                        <span onclick="pickReviewStar(5)" data-star="5" style="color:#d98a1c;">★</span>
                    </div>
                    <div id="rev-star-caption" style="font-size:12px; font-weight:600; color:#1a1e1b; margin-top:4px;">5 / 5 · Great</div>
                </div>

                <!-- Comment -->
                <div style="margin-bottom:14px;">
                    <label for="rev-comment" style="display:block; font-size:12px; font-weight:600; color:#1a1e1b; margin-bottom:5px;">Comment (optional)</label>
                    <textarea id="rev-comment" rows="3" placeholder="Share notes on food quality, portion, or delivery speed..." style="width:100%; border:1px solid #d7d5ce; border-radius:8px; padding:10px 12px; font-size:13px; outline:none; resize:vertical;"></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" class="btn-outline" onclick="closeReviewModal()">Cancel</button>
                    <button type="submit" id="rev-submit-btn" class="checkout-btn" style="width:auto; padding:10px 18px; margin:0;">Submit review</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let REVIEW_TARGETS_CACHE = { sellers: [], riders: [], menus: [] };
        let currentReviewType = 'menu';

        async function loadReviewTargets(forceRefresh = false) {
            if (!forceRefresh && (REVIEW_TARGETS_CACHE.sellers.length > 0 || REVIEW_TARGETS_CACHE.menus.length > 0)) return;
            try {
                const res = await fetch('api_review.php?action=targets&_=' + Date.now());
                const data = await res.json();
                if (data && data.success) {
                    REVIEW_TARGETS_CACHE.sellers = data.sellers || [];
                    REVIEW_TARGETS_CACHE.riders = data.riders || [];
                    REVIEW_TARGETS_CACHE.menus = data.menus || [];
                }
            } catch (e) {}
        }

        function setReviewTargetType(type, presetId, presetName) {
            currentReviewType = (type === 'rider') ? 'rider' : 'menu';
            const btnM = document.getElementById('rev-type-menu');
            const btnR = document.getElementById('rev-type-rider');
            const lbl = document.getElementById('rev-target-label');
            const sel = document.getElementById('rev-target-select');
            const notice = document.getElementById('rev-locked-notice');
            const submitBtn = document.getElementById('rev-submit-btn');

            [btnM, btnR].forEach(b => {
                if (!b) return;
                b.style.background = 'transparent';
                b.style.color = '#5b554a';
            });

            let list = [];
            if (currentReviewType === 'menu') {
                if (btnM) { btnM.style.background = '#1e462c'; btnM.style.color = '#f4dfab'; }
                lbl.textContent = 'Select delivered dish';
                list = REVIEW_TARGETS_CACHE.menus || [];
                sel.innerHTML = list.map(m => `<option value="${m.id}">${m.name}${m.stall_name ? ' · ' + m.stall_name : ''}</option>`).join('');
            } else {
                if (btnR) { btnR.style.background = '#1e462c'; btnR.style.color = '#f4dfab'; }
                lbl.textContent = 'Select delivered campus runner';
                list = REVIEW_TARGETS_CACHE.riders || [];
                sel.innerHTML = list.map(r => `<option value="${r.id}">${r.rider_name}${r.vehicle_plate ? ' (' + r.vehicle_plate + ')' : ''}</option>`).join('');
            }

            const hasItems = list.length > 0;
            if (sel) sel.style.display = hasItems ? 'block' : 'none';
            if (notice) notice.style.display = hasItems ? 'none' : 'block';
            if (submitBtn) submitBtn.disabled = !hasItems;

            if (hasItems && presetId && Number(presetId) > 0) {
                sel.value = String(presetId);
            } else if (hasItems && presetName) {
                const matchOpt = Array.from(sel.options).find(opt => opt.text.toLowerCase().includes(String(presetName).toLowerCase()));
                if (matchOpt) sel.value = matchOpt.value;
            }
        }

        function pickReviewStar(val) {
            document.getElementById('rev-rating-val').value = val;
            const captions = { 1: '1 / 5 · Poor', 2: '2 / 5 · Fair', 3: '3 / 5 · Good', 4: '4 / 5 · Great!', 5: '5 / 5 · Amazing!' };
            document.getElementById('rev-star-caption').textContent = captions[val] || (val + ' / 5');
            document.querySelectorAll('#rev-stars-row span').forEach(sp => {
                const s = Number(sp.getAttribute('data-star'));
                sp.style.color = s <= val ? '#d98a1c' : '#d8d0c0';
            });
        }

        async function openReviewModal(targetType, targetId, targetName, orderCode) {
            await loadReviewTargets(true);
            document.getElementById('rev-order-code').value = orderCode || '';
            document.getElementById('rev-comment').value = '';
            pickReviewStar(5);
            const t = (targetType === 'rider') ? 'rider' : 'menu';
            setReviewTargetType(t, targetId, targetName);
            document.getElementById('review-modal-title').textContent = t === 'rider'
                ? 'Rate your runner'
                : ('Rate ' + (targetName || 'dish'));
            document.getElementById('review-modal-subtitle').textContent = orderCode
                ? 'Order #' + orderCode + (targetName ? ' · ' + targetName : '')
                : (targetName ? ('Share your rating for ' + targetName) : 'Share your rating and feedback');
            document.getElementById('review-modal').classList.add('open');
        }

        function closeReviewModal() {
            const m = document.getElementById('review-modal');
            if (m) m.classList.remove('open');
        }

        async function submitUserReview(e) {
            e.preventDefault();
            const sel = document.getElementById('rev-target-select');
            const targetId = sel ? sel.value : '1';
            const rawOptionText = (sel && sel.options[sel.selectedIndex]) ? sel.options[sel.selectedIndex].text : '';
            const targetName = currentReviewType === 'menu' ? rawOptionText.split('·')[0].trim() : rawOptionText;

            const fd = new FormData();
            fd.append('action', 'submit');
            fd.append('target_type', currentReviewType);
            fd.append('target_id', targetId);
            fd.append('target_name', targetName);
            fd.append('order_code', document.getElementById('rev-order-code').value);
            fd.append('rating', document.getElementById('rev-rating-val').value);
            fd.append('comment', document.getElementById('rev-comment').value.trim());

            try {
                const res = await fetch('api_review.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data && data.success) {
                    closeReviewModal();
                    if (data.target_type === 'menu' && typeof MEALS !== 'undefined') {
                        const mObj = MEALS.find(m => String(m.dbId) === String(data.target_id) || m.id === ('db_' + data.target_id));
                        if (mObj) {
                            if (data.new_avg !== null && data.new_avg !== undefined) mObj.rating = Number(data.new_avg);
                            if (data.review_count !== null && data.review_count !== undefined) mObj.reviewCount = Number(data.review_count);
                        }
                        if (typeof renderProducts === 'function') renderProducts();
                        if (typeof renderFavorites === 'function') renderFavorites();
                        if (typeof loadMealModalReviews === 'function' && window.ACTIVE_MEAL_MODAL_DB_ID && String(window.ACTIVE_MEAL_MODAL_DB_ID) === String(data.target_id)) {
                            loadMealModalReviews(data.target_id);
                        }
                    }
                    if (typeof loadAdminReviews === 'function') loadAdminReviews();
                    if (typeof loadVendorReviews === 'function') loadVendorReviews();
                    if (typeof showToast === 'function') showToast(data.message, null);
                    else alert(data.message);
                } else {
                    if (typeof showToast === 'function') showToast(data.error || 'Failed to submit review', null);
                    else alert(data.error || 'Failed to submit review');
                }
            } catch (err) {
                if (typeof showToast === 'function') showToast('Network error saving review', null);
            }
        }
    </script>
</body>
</html>
