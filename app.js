function getDishSvg(cat) {
    if (cat === 'healthy') {
        return `<svg width="78" height="78" viewBox="0 0 64 64" fill="none"><ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/><path d="M14 30h36c0 12-8 19-18 19S14 42 14 30Z" fill="#4f7756"/><circle cx="25" cy="27" r="7" fill="#68bf54"/><circle cx="36" cy="26" r="7.5" fill="#c97b3b"/><circle cx="32" cy="30" r="4" fill="#ffd84d"/></svg>`;
    }
    if (cat === 'western') {
        return `<svg width="78" height="78" viewBox="0 0 64 64" fill="none"><ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/><path d="M18 28c0-7 6-12 14-12s14 5 14 12H18Z" fill="#e5a95c"/><rect x="16" y="28" width="32" height="4" rx="2" fill="#5dbb47"/><rect x="17" y="32" width="30" height="6" rx="3" fill="#b5592a"/><rect x="18" y="38" width="28" height="6" rx="3" fill="#e5a95c"/></svg>`;
    }
    if (cat === 'drinks') {
        return `<svg width="78" height="78" viewBox="0 0 64 64" fill="none"><ellipse cx="32" cy="53" rx="14" ry="3.5" fill="rgba(0,0,0,0.1)"/><rect x="21" y="18" width="22" height="32" rx="5" fill="#ffffff"/><rect x="21" y="26" width="22" height="12" fill="#7bc462"/><rect x="21" y="18" width="22" height="8" rx="4" fill="#8c5838"/><path d="M35 11l-4 15" stroke="#234b35" stroke-width="2.5" stroke-linecap="round"/></svg>`;
    }
    if (cat === 'snacks') {
        return `<svg width="78" height="78" viewBox="0 0 64 64" fill="none"><ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/><rect x="18" y="21" width="22" height="22" rx="4" fill="#c98c50"/><rect x="24" y="25" width="22" height="22" rx="4" fill="#ddb078"/><rect x="30" y="31" width="10" height="7" rx="1.5" fill="#ffe169"/></svg>`;
    }
    return `<svg width="78" height="78" viewBox="0 0 64 64" fill="none"><ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/><circle cx="32" cy="31" r="18" fill="#ffffff"/><circle cx="29" cy="30" r="10" fill="#f7f4eb"/><path d="M31 23c5-2 11 1 12 6 1 5-4 10-9 10-5 0-8-4-7-9 0-3 2-6 4-7Z" fill="#c85a28"/><circle cx="25" cy="36" r="4.5" fill="#ffd84d"/></svg>`;
}

const DEFAULT_MEALS = [
    {
        id: 'nasi-lemak',
        sellerId: 1,
        title: 'Nasi Lemak Ayam Berempah',
        stall: 'Cafe Abang Mirul · Main Campus',
        category: 'local',
        badge: 'CAMPUS FAVORITE',
        theme: 'warm-peach',
        price: 8.50,
        prepMins: 8,
        rating: 4.9,
        popularRank: 1,
        desc: 'Fragrant coconut rice, house sambal, crispy spiced chicken & anchovies.',
        svg: `<svg width="78" height="78" viewBox="0 0 64 64" fill="none">
                <ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/>
                <circle cx="32" cy="31" r="18" fill="#ffffff"/>
                <circle cx="29" cy="30" r="10" fill="#f7f4eb"/>
                <path d="M31 23c5-2 11 1 12 6 1 5-4 10-9 10-5 0-8-4-7-9 0-3 2-6 4-7Z" fill="#c85a28"/>
                <circle cx="25" cy="36" r="4.5" fill="#ffd84d"/>
                <path d="M18 27c2-3 6-3 8 0" stroke="#4ca64c" stroke-width="3" stroke-linecap="round"/>
              </svg>`
    },
    {
        id: 'teriyaki-bowl',
        sellerId: 2,
        title: 'Teriyaki Chicken Harvest Bowl',
        stall: 'AL Baek Cafe · Engineering Campus',
        category: 'healthy',
        badge: 'FEEL-GOOD FOOD',
        theme: 'sage-green',
        price: 11.90,
        prepMins: 10,
        rating: 4.8,
        popularRank: 2,
        desc: 'Warm brown rice, charred broccoli, edamame, soft egg & sesame glaze.',
        svg: `<svg width="78" height="78" viewBox="0 0 64 64" fill="none">
                <ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/>
                <path d="M14 30h36c0 12-8 19-18 19S14 42 14 30Z" fill="#4f7756"/>
                <circle cx="25" cy="27" r="7" fill="#68bf54"/>
                <circle cx="36" cy="26" r="7.5" fill="#c97b3b"/>
                <circle cx="32" cy="30" r="4" fill="#ffd84d"/>
              </svg>`
    },
    {
        id: 'crispy-burger',
        sellerId: 2,
        title: 'Crispy Chicken Melt Burger',
        stall: 'AL Baek Cafe · Engineering Campus',
        category: 'western',
        badge: 'BESTSELLER',
        theme: 'warm-sand',
        price: 9.80,
        prepMins: 9,
        rating: 4.9,
        popularRank: 3,
        desc: 'Toasted brioche bun, cheddar melt, crispy thigh cutlet, spicy mayo & fries.',
        svg: `<svg width="78" height="78" viewBox="0 0 64 64" fill="none">
                <ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/>
                <path d="M18 28c0-7 6-12 14-12s14 5 14 12H18Z" fill="#e5a95c"/>
                <rect x="16" y="28" width="32" height="4" rx="2" fill="#5dbb47"/>
                <rect x="17" y="32" width="30" height="6" rx="3" fill="#b5592a"/>
                <rect x="18" y="38" width="28" height="6" rx="3" fill="#e5a95c"/>
              </svg>`
    },
    {
        id: 'iced-matcha',
        sellerId: 2,
        title: 'Oat Milk Dirty Matcha Latte',
        stall: 'AL Baek Cafe · Engineering Campus',
        category: 'drinks',
        badge: 'STUDY FUEL',
        theme: 'soft-mint',
        price: 6.90,
        prepMins: 4,
        rating: 4.9,
        popularRank: 4,
        desc: 'Whisked Uji matcha layered over creamy oat milk and a double espresso shot.',
        svg: `<svg width="78" height="78" viewBox="0 0 64 64" fill="none">
                <ellipse cx="32" cy="53" rx="14" ry="3.5" fill="rgba(0,0,0,0.1)"/>
                <rect x="21" y="18" width="22" height="32" rx="5" fill="#ffffff"/>
                <rect x="21" y="26" width="22" height="12" fill="#7bc462"/>
                <rect x="21" y="18" width="22" height="8" rx="4" fill="#8c5838"/>
                <path d="M35 11l-4 15" stroke="#234b35" stroke-width="2.5" stroke-linecap="round"/>
              </svg>`
    },
    {
        id: 'char-kuey-teow',
        sellerId: 1,
        title: 'Wok-Hei Penang Char Kuey Teow',
        stall: 'Cafe Abang Mirul · Main Campus',
        category: 'local',
        badge: 'HOT FROM WOK',
        theme: 'cream-gold',
        price: 7.90,
        prepMins: 7,
        rating: 4.7,
        popularRank: 5,
        desc: 'Smoky flat rice noodles stir-fried with prawns, chives, bean sprouts & egg.',
        svg: `<svg width="78" height="78" viewBox="0 0 64 64" fill="none">
                <ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/>
                <circle cx="32" cy="31" r="17" fill="#8c4a27"/>
                <path d="M22 28c4-4 16-4 20 2-4 5-16 5-20-2Z" fill="#d98c4a"/>
                <circle cx="28" cy="27" r="3.5" fill="#ff735c"/>
                <circle cx="37" cy="32" r="3.5" fill="#ff735c"/>
              </svg>`
    },
    {
        id: 'kaya-toast-set',
        sellerId: 1,
        title: 'Crispy Kaya Butter Toast & Eggs',
        stall: 'Cafe Abang Mirul · Main Campus',
        category: 'snacks',
        badge: 'QUICK BITE',
        theme: 'berry-cream',
        price: 5.20,
        prepMins: 5,
        rating: 4.8,
        popularRank: 6,
        desc: 'Charcoal-toasted bread with pandan kaya, cold butter slab & two soft-boiled eggs.',
        svg: `<svg width="78" height="78" viewBox="0 0 64 64" fill="none">
                <ellipse cx="32" cy="52" rx="18" ry="4" fill="rgba(0,0,0,0.1)"/>
                <rect x="18" y="21" width="22" height="22" rx="4" fill="#c98c50"/>
                <rect x="24" y="25" width="22" height="22" rx="4" fill="#ddb078"/>
                <rect x="30" y="31" width="10" height="7" rx="1.5" fill="#ffe169"/>
              </svg>`
    }
];

let MEALS = [...DEFAULT_MEALS];
let currentStallFilter = 'all';

function selectStallFilter(stallName, btn) {
    currentStallFilter = stallName || 'all';
    document.querySelectorAll('.vendor-filter-pill').forEach(p => p.classList.remove('active'));
    if (btn) {
        btn.classList.add('active');
    } else {
        const matchingBtn = Array.from(document.querySelectorAll('.vendor-filter-pill'))
            .find(p => (p.dataset.stall || '') === currentStallFilter);
        if (matchingBtn) matchingBtn.classList.add('active');
    }
    if (typeof renderProducts === 'function') renderProducts();
}

function isSellerClosed(sellerId, stallLabel) {
    const closedList = Array.isArray(window.CLOSED_SELLERS) ? window.CLOSED_SELLERS : [];
    if (!closedList.length) return false;
    const sid = sellerId ? parseInt(sellerId, 10) : 0;
    const sLow = String(stallLabel || '').toLowerCase();
    return closedList.some(c => {
        if (sid > 0 && parseInt(c.id, 10) === sid) return true;
        const cName = String(c.stall_name || '').trim().toLowerCase();
        return cName !== '' && sLow.includes(cName);
    });
}

// Sync meals from PostgreSQL Server (only open stalls) and localStorage
function syncMealsData() {
    const serverItems = window.SERVER_MENU_ITEMS || [];
    const hasLiveServer = Boolean(window.HAS_LIVE_SERVER_MENU);

    const formattedServer = serverItems
        .filter(item => item.shop_open !== false && !isSellerClosed(item.seller_id || item.sellerId, item.stall))
        .map(item => ({
            id: 'db_' + item.id,
            dbId: parseInt(item.id, 10) || 0,
            sellerId: item.seller_id ? parseInt(item.seller_id, 10) : (item.sellerId ? parseInt(item.sellerId, 10) : null),
            title: item.title,
            stall: item.stall ? `${item.stall} · ${item.campus_location || 'Campus'}` : 'Campus Food Stall',
            category: item.category || 'local',
            badge: item.badge || 'CAMPUS PICK',
            theme: item.category === 'healthy' ? 'sage-green' : (item.category === 'western' ? 'warm-sand' : (item.category === 'drinks' ? 'soft-mint' : (item.category === 'snacks' ? 'berry-cream' : 'warm-peach'))),
            price: parseFloat(item.price),
            prepMins: (parseInt(item.prepMins, 10) || 8) + (parseInt(item.prepOffset, 10) || 0),
            prepOffset: parseInt(item.prepOffset, 10) || 0,
            addons: (() => { try { const a = JSON.parse(item.addonsJson || '[]'); return Array.isArray(a) ? a : []; } catch (e) { return []; } })(),
            quantity: item.quantity !== undefined ? parseInt(item.quantity, 10) : 50,
            imageUrl: item.imageUrl || '',
            rating: item.rating ? parseFloat(item.rating) : 5.0,
            reviewCount: item.reviewCount !== undefined ? parseInt(item.reviewCount, 10) : 0,
            popularRank: 1,
            desc: item.desc || 'Freshly made at campus stall.',
            available: item.available !== false && (item.quantity === undefined || parseInt(item.quantity, 10) > 0),
            svg: getDishSvg(item.category)
        }));

    const customLocal = JSON.parse(localStorage.getItem('unifood_custom_meals') || '[]');
    const combined = [];
    const seenTitles = new Set();

    // 1. Add PostgreSQL server items from open stalls first
    formattedServer.forEach(m => {
        const key = m.title.trim().toLowerCase();
        if (!seenTitles.has(key)) {
            seenTitles.add(key);
            combined.push(m);
        }
    });

    // 2. Add localStorage custom items ONLY if their stall is not closed
    customLocal.forEach(m => {
        if (isSellerClosed(m.sellerId, m.stall)) return;
        const key = m.title.trim().toLowerCase();
        if (!seenTitles.has(key)) {
            seenTitles.add(key);
            if (!m.svg) m.svg = getDishSvg(m.category);
            if (m.quantity === undefined) m.quantity = 50;
            if (m.imageUrl === undefined) m.imageUrl = '';
            combined.push(m);
        }
    });

    // 3. Fallback default campus meals ONLY when offline (no live DB menu) and not closed
    if (!hasLiveServer) {
        DEFAULT_MEALS.forEach(m => {
            if (isSellerClosed(m.sellerId, m.stall)) return;
            const key = m.title.trim().toLowerCase();
            if (!seenTitles.has(key)) {
                seenTitles.add(key);
                if (m.quantity === undefined) m.quantity = 50;
                if (m.imageUrl === undefined) m.imageUrl = '';
                combined.push(m);
            }
        });
    }

    MEALS = combined;
}

// Initialize synchronized meals
syncMealsData();

function pruneClosedBagItems(notify = false) {
    if (!window.HAS_LIVE_SERVER_MENU || !bag || typeof bag !== 'object') return false;
    let removed = false;
    Object.keys(bag).forEach(id => {
        const meal = MEALS.find(m => m.id === id);
        if (!meal || isSellerClosed(meal.sellerId, meal.stall)) {
            delete bag[id];
            removed = true;
        }
    });
    if (removed) {
        saveState();
        if (notify && typeof showToast === 'function') {
            showToast('Removed item(s) from your bag because the stall is currently closed.', null);
        }
    }
    return removed;
}

const BANNER_SLIDES = [
    {
        eyebrow: 'Self-pickup & campus delivery',
        heading: 'Skip the cafeteria queue<br><em>between classes.</em>',
        desc: 'Order ahead from verified UTeM stalls and collect at the counter, or have a student runner bring it to your block.',
        cta: 'Browse menu',
        action: 'scroll'
    },
    {
        eyebrow: 'Campus runner delivery',
        heading: 'Studying at the library<br><em>or hostel block?</em>',
        desc: 'Delivery fees scale fairly by distance from the stall to your building (starting from RM 2.00).',
        cta: 'Switch to delivery',
        action: 'delivery'
    },
    {
        eyebrow: 'Bring your own container',
        heading: 'Bring a reusable box.<br><em>Save RM 0.50 on pickup.</em>',
        desc: 'Cut down on single-use packaging on self-pickup orders and get an instant RM 0.50 discount in your bag.',
        cta: 'Turn on discount',
        action: 'eco'
    }
];

let currentCategory = 'all';
let currentSlide = 0;
let currentCampus = localStorage.getItem('unifood_campus') || 'Main Campus';
let currentCourt = localStorage.getItem('unifood_court') || 'Central food court';
let orderMode = localStorage.getItem('unifood_mode') || 'pickup'; // 'pickup' or 'delivery'
let deliverySpot = localStorage.getItem('unifood_delivery_spot') || 'Kolej Kediaman Satria';
let deliveryNote = localStorage.getItem('unifood_delivery_note') || '';
const CURRENT_USER_ID = (window.CURRENT_USER && window.CURRENT_USER.id) ? String(window.CURRENT_USER.id) : 'guest';
const CURRENT_USER_NAME = (window.CURRENT_USER && window.CURRENT_USER.fullName) ? String(window.CURRENT_USER.fullName) : 'Campus Student';
const USER_FAVS_KEY = 'unifood_favs_' + CURRENT_USER_ID;
const USER_BAG_KEY = 'unifood_bag_' + CURRENT_USER_ID;

// Reset previous preview demo orders for all users to 0
if (!localStorage.getItem('unifood_orders_cleared_zero')) {
    localStorage.removeItem('unifood_orders');
    localStorage.removeItem('unifood_vendor_orders');
    localStorage.setItem('unifood_orders_cleared_zero', 'true');
}

let favorites = JSON.parse(localStorage.getItem(USER_FAVS_KEY) || '[]');
let bag = JSON.parse(localStorage.getItem(USER_BAG_KEY) || '{}');
let orders = JSON.parse(localStorage.getItem('unifood_orders') || '[]');
if (Array.isArray(orders) && orders.length > 0) {
    // Only keep genuine orders that have an explicit userId owner and are not demo codes
    orders = orders.filter(o => o && o.userId && !['UF-842', 'UF-819', 'UF-790', 'UF-880', 'UF-765'].includes(o.code));
    localStorage.setItem('unifood_orders', JSON.stringify(orders));
}
let ecoPledge = JSON.parse(localStorage.getItem('unifood_eco') || 'false');
let toastTimer = null;

window.REVIEW_ELIGIBILITY = {
    loaded: false,
    isAdmin: false,
    hasDelivered: false,
    menuIds: new Set(),
    sellerIds: new Set(),
    riderIds: new Set()
};

function canReviewMenu(menuDbId) {
    const e = window.REVIEW_ELIGIBILITY;
    if (!e) return false;
    if (e.isAdmin) return true;
    return e.menuIds.has(Number(menuDbId));
}

async function loadReviewEligibility() {
    try {
        const res = await fetch('api_review.php?action=eligibility&_=' + Date.now());
        const data = await res.json();
        if (data && data.success) {
            window.REVIEW_ELIGIBILITY = {
                loaded: true,
                isAdmin: Boolean(data.is_admin),
                hasDelivered: Boolean(data.has_delivered_orders),
                menuIds: new Set((data.menu_ids || []).map(Number)),
                sellerIds: new Set((data.seller_ids || []).map(Number)),
                riderIds: new Set((data.rider_ids || []).map(Number))
            };
            if (typeof renderProducts === 'function') renderProducts();
            if (typeof renderFavorites === 'function') renderFavorites();
        }
    } catch (e) {}
}

function getMyOrders() {
    return orders.filter(o => o && String(o.userId) === CURRENT_USER_ID);
}

function saveState() {
    localStorage.setItem(USER_FAVS_KEY, JSON.stringify(favorites));
    localStorage.setItem(USER_BAG_KEY, JSON.stringify(bag));
    localStorage.setItem('unifood_orders', JSON.stringify(orders));
    localStorage.setItem('unifood_eco', JSON.stringify(ecoPledge));
    localStorage.setItem('unifood_campus', currentCampus);
    localStorage.setItem('unifood_court', currentCourt);
    localStorage.setItem('unifood_mode', orderMode);
    localStorage.setItem('unifood_delivery_spot', deliverySpot);
    localStorage.setItem('unifood_delivery_note', deliveryNote);
}

function showToast(message, actionText = 'View Bag', actionFn = openBagDrawer) {
    const toast = document.getElementById('toast');
    const textEl = document.getElementById('toast-text');
    const btnEl = document.getElementById('toast-btn');

    if (!toast || !textEl || !btnEl) return;

    textEl.textContent = message;
    if (actionText) {
        btnEl.style.display = 'inline-block';
        btnEl.textContent = actionText;
        btnEl.onclick = actionFn;
    } else {
        btnEl.style.display = 'none';
    }

    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, 3200);
}

/* PICKUP VS DELIVERY MODE */
function setOrderMode(mode, silent = false) {
    orderMode = mode;
    saveState();

    // Update top navbar buttons
    const topPickup = document.getElementById('top-mode-pickup');
    const topDelivery = document.getElementById('top-mode-delivery');
    if (topPickup) topPickup.classList.toggle('active', mode === 'pickup');
    if (topDelivery) topDelivery.classList.toggle('active', mode === 'delivery');

    // Update drawer tabs
    const tabPickup = document.getElementById('drawer-tab-pickup');
    const tabDelivery = document.getElementById('drawer-tab-delivery');
    if (tabPickup) tabPickup.classList.toggle('active', mode === 'pickup');
    if (tabDelivery) tabDelivery.classList.toggle('active', mode === 'delivery');

    // Toggle panels in bag drawer
    const pickupPanel = document.getElementById('bag-pickup-panel');
    const deliveryPanel = document.getElementById('bag-delivery-panel');
    if (pickupPanel) pickupPanel.style.display = mode === 'pickup' ? 'block' : 'none';
    if (deliveryPanel) deliveryPanel.style.display = mode === 'delivery' ? 'block' : 'none';

    // Update sub-location text in top bar & refresh pickup-only eco container UI
    updateLocationHeader();
    updateEcoUI();

    if (!silent) {
        if (mode === 'delivery') {
            showToast(`Switched to delivery (${deliverySpot})`, 'Change spot', openBagDrawer);
        } else {
            showToast(`Switched to self-pickup at ${currentCourt}`, null);
        }
    }
}

let customerGps = null;
try {
    const savedGps = JSON.parse(localStorage.getItem('unifood_customer_gps') || 'null');
    if (savedGps && typeof savedGps.lat === 'number' && typeof savedGps.lng === 'number') {
        customerGps = savedGps;
    }
} catch (e) {}

function updateCustomerGpsUI() {
    const pill = document.getElementById('customer-gps-pill');
    const lbl = document.getElementById('customer-gps-label');
    if (!pill || !lbl) return;
    if (customerGps && customerGps.lat && customerGps.lng) {
        pill.style.display = 'flex';
        lbl.textContent = `GPS Active: ${customerGps.label || (customerGps.lat.toFixed(4) + ', ' + customerGps.lng.toFixed(4))}`;
    } else {
        pill.style.display = 'none';
    }
}

function clearCustomerGpsLocation() {
    customerGps = null;
    localStorage.removeItem('unifood_customer_gps');
    updateCustomerGpsUI();
    updateBagUI();
    if (typeof showToast === 'function') showToast('Switched back to campus landmark drop-off.', null);
}

function findNearestUtemSpot(lat, lng) {
    let bestName = null;
    let bestKm = Infinity;
    const toRad = d => d * Math.PI / 180;
    Object.entries(UTEM_COORDS).forEach(([name, c]) => {
        const dLat = toRad(c.lat - lat);
        const dLng = toRad(c.lng - lng);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat)) * Math.cos(toRad(c.lat)) * Math.sin(dLng / 2) ** 2;
        const km = 2 * 6371 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        if (km < bestKm) { bestKm = km; bestName = name; }
    });
    return { name: bestName, km: bestKm };
}

function detectCustomerCurrentLocation() {
    const btn = document.getElementById('btn-detect-customer-gps');
    if (!navigator.geolocation) {
        if (typeof showToast === 'function') showToast('Browser GPS is not supported on this device.', null);
        return;
    }
    const prevHtml = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.textContent = 'Locating...'; }

    navigator.geolocation.getCurrentPosition(async (pos) => {
        const lat = Number(pos.coords.latitude.toFixed(6));
        const lng = Number(pos.coords.longitude.toFixed(6));
        const nearest = findNearestUtemSpot(lat, lng);
        let label = `My GPS (${lat.toFixed(4)}, ${lng.toFixed(4)})`;

        if (nearest.name && nearest.km <= 0.65) {
            label = `${nearest.name} (My GPS)`;
            const sel = document.getElementById('delivery-spot-select');
            if (sel) {
                sel.value = nearest.name;
                deliverySpot = nearest.name;
            }
        } else {
            // Try friendly OpenStreetMap reverse geocoding
            try {
                const r = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`);
                const j = await r.json();
                if (j && j.address) {
                    const part = j.address.building || j.address.amenity || j.address.road || j.address.suburb || j.address.town || '';
                    if (part) label = `${part} (My GPS)`;
                }
            } catch (e) {}
            deliverySpot = label;
        }

        customerGps = { lat, lng, label };
        localStorage.setItem('unifood_customer_gps', JSON.stringify(customerGps));
        saveState();
        updateCustomerGpsUI();
        updateBagUI();
        if (typeof showToast === 'function') showToast('Location detected: ' + label, null);
        if (btn) { btn.disabled = false; btn.innerHTML = prevHtml; }
    }, (err) => {
        const msg = err.code === 1
            ? 'Please allow browser location permission to detect your GPS spot.'
            : 'Unable to detect GPS location right now. You can pick a campus landmark below.';
        if (typeof showToast === 'function') showToast(msg, null);
        if (btn) { btn.disabled = false; btn.innerHTML = prevHtml; }
    }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 });
}

function saveDeliverySpot(fromDropdown) {
    const spotSelect = document.getElementById('delivery-spot-select');
    const noteInput = document.getElementById('delivery-note-input');
    if (fromDropdown && customerGps) {
        customerGps = null;
        localStorage.removeItem('unifood_customer_gps');
        updateCustomerGpsUI();
    }
    if (spotSelect && !customerGps) deliverySpot = spotSelect.value;
    if (noteInput) deliveryNote = noteInput.value.trim();
    saveState();
    updateLocationHeader();
    updateBagUI();
}

// UTeM Durian Tunggal GPS coordinates for distance-based delivery fee calculation
const UTEM_COORDS = {
    // Drop-off destinations
    'FTMK':                        { lat: 2.3145, lng: 102.3218 },
    'STEP':                        { lat: 2.3132, lng: 102.3195 },
    'Kolej Kediaman Al-Jazari':    { lat: 2.3168, lng: 102.3215 },
    'FTKEK':                       { lat: 2.3118, lng: 102.3252 },
    'FTKE':                        { lat: 2.3112, lng: 102.3270 },
    'FTKM':                        { lat: 2.3105, lng: 102.3292 },
    'FTKIP':                       { lat: 2.3095, lng: 102.3315 },
    'Kolej Kediaman Satria':       { lat: 2.3090, lng: 102.3135 },
    'Kolej Kediaman Lestari':      { lat: 2.3155, lng: 102.3350 },
    // Stall / Cafe origins
    'Cafe Abang Mirul':            { lat: 2.3138, lng: 102.3210 },
    'LAPAU LAB':                   { lat: 2.3138, lng: 102.3210 },
    'AL Baek Cafe':                { lat: 2.3112, lng: 102.3270 },
    'ZUS Coffee Durian Tunggal':   { lat: 2.3125, lng: 102.2830 },
    "McDonald's Taman Buaya DT":   { lat: 2.2755, lng: 102.2975 }
};

function resolveStallCoords(stallLabel) {
    const s = String(stallLabel || '').toLowerCase();
    if (s.includes('mcdonald') || s.includes('mcd')) return { name: "McDonald's Taman Buaya DT", ...UTEM_COORDS["McDonald's Taman Buaya DT"] };
    if (s.includes('zus')) return { name: 'ZUS Coffee Durian Tunggal', ...UTEM_COORDS['ZUS Coffee Durian Tunggal'] };
    if (s.includes('baek') || s.includes('engineering')) return { name: 'AL Baek Cafe', ...UTEM_COORDS['AL Baek Cafe'] };
    if (s.includes('lapau')) return { name: 'LAPAU LAB', ...UTEM_COORDS['LAPAU LAB'] };
    return { name: 'Cafe Abang Mirul (Main Campus)', ...UTEM_COORDS['Cafe Abang Mirul'] };
}

let deliverySpeed = localStorage.getItem('unifood_delivery_speed') || 'normal';
if (!['slower', 'normal', 'fast'].includes(deliverySpeed)) deliverySpeed = 'normal';
let orderScheduleMode = 'now';

function getDeliverySpeedMeta(speed) {
    if (speed === 'slower') return { key: 'slower', label: 'Slower Delivery', shortLabel: 'Slower', eta: '30–45 mins' };
    if (speed === 'fast')   return { key: 'fast',   label: 'Fast Delivery',   shortLabel: 'Fast',   eta: '10–15 mins' };
    return { key: 'normal', label: 'Normal Delivery', shortLabel: 'Normal', eta: '18–25 mins' };
}

function setDeliverySpeed(speed) {
    if (!['slower', 'normal', 'fast'].includes(speed)) speed = 'normal';
    deliverySpeed = speed;
    localStorage.setItem('unifood_delivery_speed', deliverySpeed);
    updateDeliverySpeedCards();
    updateBagUI();
}

function updateDeliverySpeedCards() {
    ['slower', 'normal', 'fast'].forEach(sp => {
        const btn = document.getElementById('speed-opt-' + sp);
        if (!btn) return;
        if (sp === deliverySpeed) {
            btn.style.borderColor = sp === 'fast' ? '#8c6a27' : '#1e462c';
            btn.style.background = sp === 'fast' ? '#fdf6e7' : '#edf3ea';
            btn.style.color = sp === 'fast' ? '#8c6a27' : '#1e462c';
        } else {
            btn.style.borderColor = '#dcd9d0';
            btn.style.background = '#ffffff';
            btn.style.color = '#1a1e1b';
        }
    });
}

function initScheduleDefaults() {
    const dateInp = document.getElementById('schedule-date-input');
    const timeInp = document.getElementById('schedule-time-input');
    if (!dateInp || !timeInp) return;

    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    const todayStr = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    const maxDate = new Date(now.getTime() + 7 * 86400000);
    const maxStr = `${maxDate.getFullYear()}-${pad(maxDate.getMonth() + 1)}-${pad(maxDate.getDate())}`;

    dateInp.min = todayStr;
    dateInp.max = maxStr;
    if (!dateInp.value || dateInp.value < todayStr) dateInp.value = todayStr;

    if (!timeInp.value) {
        const future = new Date(now.getTime() + 45 * 60000);
        const mins = Math.ceil(future.getMinutes() / 15) * 15;
        future.setMinutes(mins, 0, 0);
        timeInp.value = `${pad(future.getHours())}:${pad(future.getMinutes())}`;
    }
    updateSchedulePreview();
}

function setOrderScheduleMode(mode) {
    orderScheduleMode = (mode === 'schedule') ? 'schedule' : 'now';
    const tabNow = document.getElementById('sched-tab-now');
    const tabLater = document.getElementById('sched-tab-later');
    const fields = document.getElementById('schedule-picker-fields');
    if (orderScheduleMode === 'schedule') {
        if (tabLater) { tabLater.style.background = '#ffffff'; tabLater.style.color = '#1e462c'; tabLater.style.fontWeight = '700'; tabLater.style.boxShadow = '0 1px 2px rgba(0,0,0,0.06)'; }
        if (tabNow)   { tabNow.style.background = 'transparent'; tabNow.style.color = '#616962'; tabNow.style.fontWeight = '600'; tabNow.style.boxShadow = 'none'; }
        if (fields) fields.style.display = 'block';
        initScheduleDefaults();
    } else {
        if (tabNow)   { tabNow.style.background = '#ffffff'; tabNow.style.color = '#1e462c'; tabNow.style.fontWeight = '700'; tabNow.style.boxShadow = '0 1px 2px rgba(0,0,0,0.06)'; }
        if (tabLater) { tabLater.style.background = 'transparent'; tabLater.style.color = '#616962'; tabLater.style.fontWeight = '600'; tabLater.style.boxShadow = 'none'; }
        if (fields) fields.style.display = 'none';
    }
    updateSchedulePreview();
}

function pickQuickScheduleTime(hhmm) {
    const dateInp = document.getElementById('schedule-date-input');
    const timeInp = document.getElementById('schedule-time-input');
    if (!dateInp || !timeInp) return;
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    const todayStr = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    const [hh, mm] = hhmm.split(':').map(Number);
    const candidate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), hh, mm, 0);
    // If today's slot is already within 20 mins or past, automatically select tomorrow
    if (candidate.getTime() < now.getTime() + 20 * 60000) {
        const tom = new Date(now.getTime() + 86400000);
        dateInp.value = `${tom.getFullYear()}-${pad(tom.getMonth() + 1)}-${pad(tom.getDate())}`;
    } else {
        dateInp.value = todayStr;
    }
    timeInp.value = hhmm;
    updateSchedulePreview();
}

function getValidatedSchedule() {
    if (orderScheduleMode !== 'schedule') {
        return { isScheduled: false, valid: true, formatted: '', error: '' };
    }
    const dateVal = (document.getElementById('schedule-date-input')?.value || '').trim();
    const timeVal = (document.getElementById('schedule-time-input')?.value || '').trim();
    if (!dateVal || !timeVal) {
        return { isScheduled: true, valid: false, formatted: '', error: 'Please select both date and time for your scheduled order.' };
    }
    const dt = new Date(`${dateVal}T${timeVal}:00`);
    if (isNaN(dt.getTime())) {
        return { isScheduled: true, valid: false, formatted: '', error: 'Invalid date or time selected.' };
    }
    const now = new Date();
    if (dt.getTime() < now.getTime() + 15 * 60000) {
        return { isScheduled: true, valid: false, formatted: '', error: 'Please schedule at least 20 minutes from now.' };
    }
    const dateLabel = dt.toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short' });
    const timeLabel = dt.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
    return { isScheduled: true, valid: true, formatted: `${dateLabel} · ${timeLabel}`, error: '' };
}

function updateSchedulePreview() {
    const badge = document.getElementById('schedule-badge-preview');
    const msg = document.getElementById('schedule-validation-msg');
    const res = getValidatedSchedule();
    if (!res.isScheduled) {
        if (badge) {
            const sp = getDeliverySpeedMeta(deliverySpeed);
            badge.textContent = orderMode === 'delivery' ? `Now (${sp.eta})` : 'Now (ASAP)';
            badge.style.background = '#edf3ea';
            badge.style.color = '#1e462c';
        }
        return;
    }
    if (res.valid) {
        if (badge) {
            badge.textContent = res.formatted;
            badge.style.background = '#fdf6e7';
            badge.style.color = '#8c6a27';
        }
        if (msg) {
            msg.textContent = `Scheduled for ${res.formatted}. Kitchen & runner will prepare right on time.`;
            msg.style.color = '#1e462c';
        }
    } else {
        if (badge) {
            badge.textContent = 'Select valid time';
            badge.style.background = '#fef3f2';
            badge.style.color = '#b42318';
        }
        if (msg) {
            msg.textContent = res.error;
            msg.style.color = '#b42318';
        }
    }
}

function calculateDeliveryQuote(stallLabel, destination, speedOverride) {
    const origin = resolveStallCoords(stallLabel);
    const usingGps = Boolean(customerGps && typeof customerGps.lat === 'number' && typeof customerGps.lng === 'number');
    const dest = usingGps
        ? { lat: customerGps.lat, lng: customerGps.lng }
        : (UTEM_COORDS[destination] || UTEM_COORDS['Kolej Kediaman Satria']);
    const destLabel = usingGps ? (customerGps.label || 'My GPS Location') : destination;

    const toRad = d => d * Math.PI / 180;
    const R = 6371;
    const dLat = toRad(dest.lat - origin.lat);
    const dLng = toRad(dest.lng - origin.lng);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(origin.lat)) * Math.cos(toRad(dest.lat)) * Math.sin(dLng / 2) ** 2;
    const straightKm = 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    const roadKm = Math.max(0.4, Math.round(straightKm * 1.35 * 10) / 10);

    let baseFee = 2.00;
    if (roadKm <= 0.5) baseFee = 2.00;
    else if (roadKm <= 0.9) baseFee = 2.50;
    else if (roadKm <= 1.4) baseFee = 3.00;
    else if (roadKm <= 2.0) baseFee = 3.50;
    else if (roadKm <= 3.0) baseFee = 4.00;
    else if (roadKm <= 5.0) baseFee = 5.50;
    else if (roadKm <= 6.0) baseFee = 6.50;
    else if (roadKm <= 7.0) baseFee = 7.50;
    else baseFee = 8.50;

    const slowerFee = Math.max(1.00, Number((baseFee - 1.00).toFixed(2)));
    const normalFee = baseFee;
    const fastFee   = Number((baseFee + 2.50).toFixed(2));

    const sp = speedOverride || deliverySpeed || 'normal';
    const meta = getDeliverySpeedMeta(sp);
    const fee = sp === 'slower' ? slowerFee : (sp === 'fast' ? fastFee : normalFee);

    return {
        originName: origin.name,
        destination: destLabel,
        distanceKm: roadKm,
        baseFee,
        slowerFee,
        normalFee,
        fastFee,
        speed: meta.key,
        speedLabel: meta.label,
        eta: meta.eta,
        fee
    };
}

function getPrimaryBagStall() {
    const entries = Object.entries(bag || {});
    if (entries.length > 0) {
        const meal = MEALS.find(m => m.id === entries[0][0]);
        if (meal && meal.stall) return meal.stall;
    }
    return currentCourt || 'Cafe Abang Mirul';
}

function updateLocationHeader() {
    const nameEl = document.getElementById('current-campus-name');
    const courtEl = document.getElementById('current-court-name');
    const drawerLabel = document.getElementById('drawer-campus-label');
    const drawerDelivCampus = document.getElementById('drawer-delivery-campus');

    if (nameEl) nameEl.textContent = currentCampus;
    if (drawerLabel) drawerLabel.textContent = `${currentCampus} · ${currentCourt}`;
    if (drawerDelivCampus) drawerDelivCampus.textContent = currentCampus;

    if (courtEl) {
        if (orderMode === 'delivery') {
            courtEl.textContent = `Deliver to: ${deliverySpot}`;
        } else {
            courtEl.textContent = currentCourt;
        }
    }
}

/* CAMPUS SELECTOR */
function toggleCampusMenu(e) {
    if (e) e.stopPropagation();
    const menu = document.getElementById('campus-menu');
    if (menu) menu.classList.toggle('open');
}

function selectCampus(campus, court, btn) {
    currentCampus = campus;
    currentCourt = court;
    saveState();
    updateLocationHeader();

    document.querySelectorAll('.campus-option').forEach(opt => {
        opt.classList.remove('selected');
        const strong = opt.querySelector('strong');
        if (strong) strong.innerHTML = strong.textContent.replace('✓', '').trim();
    });

    if (btn) {
        btn.classList.add('selected');
        const strong = btn.querySelector('strong');
        if (strong) strong.innerHTML = `${campus} <span>✓</span>`;
    }

    const menu = document.getElementById('campus-menu');
    if (menu) menu.classList.remove('open');

    if (typeof renderProducts === 'function') renderProducts();
    showToast(`Switched campus to ${campus}`, null);
}

document.addEventListener('click', () => {
    const menu = document.getElementById('campus-menu');
    if (menu) menu.classList.remove('open');
});

/* HERO BANNER CAROUSEL */
function setBannerSlide(idx) {
    currentSlide = idx;
    const slide = BANNER_SLIDES[idx];
    const eyebrow = document.getElementById('banner-eyebrow');
    const heading = document.getElementById('banner-heading');
    const desc = document.getElementById('banner-desc');
    const cta = document.getElementById('banner-cta-text');

    if (eyebrow) eyebrow.textContent = slide.eyebrow;
    if (heading) heading.innerHTML = slide.heading;
    if (desc) desc.textContent = slide.desc;
    if (cta) cta.textContent = slide.cta;

    document.querySelectorAll('.banner-dot').forEach((d, i) => {
        d.classList.toggle('active', i === idx);
    });
}

function nextBannerSlide() {
    setBannerSlide((currentSlide + 1) % BANNER_SLIDES.length);
}

function prevBannerSlide() {
    setBannerSlide((currentSlide - 1 + BANNER_SLIDES.length) % BANNER_SLIDES.length);
}

function handleBannerAction() {
    const action = BANNER_SLIDES[currentSlide].action;
    if (action === 'scroll') {
        const controls = document.getElementById('menu-controls');
        const search = document.getElementById('search-input');
        if (controls) controls.scrollIntoView({ behavior: 'smooth' });
        if (search) search.focus();
    } else if (action === 'delivery') {
        setOrderMode('delivery');
        openBagDrawer();
    } else if (action === 'eco') {
        if (orderMode !== 'pickup') {
            setOrderMode('pickup', true);
        }
        if (!ecoPledge) {
            ecoPledge = true;
            saveState();
        }
        updateEcoUI();
        showToast('Switched to self-pickup with own container discount (-RM 0.50).', null);
        openBagDrawer();
    }
}

/* ECO CONTAINER PLEDGE (SELF-PICKUP ONLY) */
function updateEcoUI() {
    const isPickup = orderMode === 'pickup';
    const activeNow = ecoPledge && isPickup;
    const card = document.getElementById('sidebar-eco-card');
    const label = document.getElementById('eco-pill-label');
    const ecoRow = document.getElementById('bag-eco-row');
    const checkbox = document.getElementById('bag-eco-checkbox');

    if (card) card.classList.toggle('active', activeNow);
    if (label) label.textContent = !isPickup ? 'Pickup only' : (ecoPledge ? 'Active (-RM 0.50)' : 'Off');
    if (ecoRow) ecoRow.style.display = isPickup ? 'flex' : 'none';
    if (checkbox) {
        checkbox.checked = activeNow;
        checkbox.disabled = !isPickup;
    }
    updateBagUI();
}

function toggleEcoPledge() {
    if (orderMode !== 'pickup') {
        showToast(
            'Own container discount is only available for self-pickup.',
            'Switch to Pickup',
            () => {
                setOrderMode('pickup', true);
                ecoPledge = true;
                saveState();
                updateEcoUI();
                openBagDrawer();
            }
        );
        return;
    }
    ecoPledge = !ecoPledge;
    saveState();
    updateEcoUI();
    showToast(
        ecoPledge
            ? 'Own container discount active (-RM 0.50 on self-pickup).'
            : 'Own container discount turned off.',
        'View Bag'
    );
}

function toggleEcoFromBag(checked) {
    if (orderMode !== 'pickup') {
        ecoPledge = false;
        saveState();
        updateEcoUI();
        showToast('Own container discount is only available for self-pickup.', null);
        return;
    }
    ecoPledge = checked;
    saveState();
    updateEcoUI();
}

/* SEARCH, SORT & FILTER */
function selectCategory(cat, btn) {
    currentCategory = cat;
    document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    if (typeof renderProducts === 'function') renderProducts();
}

function handleSearchInput() {
    const searchInput = document.getElementById('search-input');
    const clearBtn = document.getElementById('clear-search-btn');
    if (!searchInput || !clearBtn) return;
    const val = searchInput.value.trim();
    clearBtn.classList.toggle('visible', val.length > 0);
    if (typeof renderProducts === 'function') renderProducts();
}

function clearSearch() {
    const searchInput = document.getElementById('search-input');
    const clearBtn = document.getElementById('clear-search-btn');
    if (searchInput) searchInput.value = '';
    if (clearBtn) clearBtn.classList.remove('visible');
    if (typeof renderProducts === 'function') renderProducts();
}

function quickSearchTerm(term) {
    const searchInput = document.getElementById('search-input');
    if (!searchInput) return;
    searchInput.value = term;
    handleSearchInput();
    const target = document.getElementById('catalog-heading') || document.getElementById('products-grid');
    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function handleSearchKeydown(e) {
    if (e && e.key === 'Enter') {
        e.preventDefault();
        handleSearchInput();
        const target = document.getElementById('catalog-heading') || document.getElementById('products-grid');
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Press '/' anywhere outside inputs to jump directly to the spotlight search bar
document.addEventListener('keydown', (e) => {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    const tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        e.preventDefault();
        searchInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        searchInput.focus();
        searchInput.select();
    }
});

function resetFilters() {
    currentCategory = 'all';
    currentStallFilter = 'all';
    const searchInput = document.getElementById('search-input');
    const clearBtn = document.getElementById('clear-search-btn');
    const sortSelect = document.getElementById('sort-select');

    if (searchInput) searchInput.value = '';
    if (clearBtn) clearBtn.classList.remove('visible');
    if (sortSelect) sortSelect.value = 'popular';

    document.querySelectorAll('.cat-pill').forEach(p => {
        p.classList.toggle('active', p.getAttribute('data-category') === 'all');
    });

    document.querySelectorAll('.vendor-filter-pill').forEach(p => {
        p.classList.toggle('active', (p.getAttribute('data-stall') || 'all') === 'all');
    });

    if (typeof renderProducts === 'function') renderProducts();
    showToast('Filters reset.', null);
}

/* FAVORITES */
function toggleFavorite(mealId, e) {
    if (e) e.stopPropagation();
    const idx = favorites.indexOf(mealId);
    const meal = MEALS.find(m => m.id === mealId);
    if (idx > -1) {
        favorites.splice(idx, 1);
        showToast(`Removed ${meal ? meal.title : 'item'} from saved`, null);
    } else {
        favorites.push(mealId);
        showToast(`Saved ${meal ? meal.title : 'item'}`, 'View saved', () => window.location.href = 'favorites.php');
    }
    saveState();
    updateBadges();
    if (typeof renderProducts === 'function') renderProducts();
    if (typeof renderFavorites === 'function') renderFavorites();
}

/* RENDER PRODUCT CARD HTML */
function createCardHTML(meal) {
    const isLiked = favorites.includes(meal.id);
    const qtyInBag = bag[meal.id] || 0;
    const isAvailable = meal.available !== false && (meal.quantity === undefined || parseInt(meal.quantity, 10) > 0);
    const busySuffix = (meal.prepOffset && meal.prepOffset > 0) ? ` · Busy +${meal.prepOffset}m` : '';
    const timeLabel = (orderMode === 'delivery' ? `${meal.prepMins + 10} mins deliv` : `${meal.prepMins} mins pickup`) + busySuffix;

    // Photo or SVG Thumbnail
    const visualContent = meal.imageUrl
        ? `<img src="${meal.imageUrl}" alt="${meal.title}" style="width:100%; height:100%; object-fit:cover; border-radius:14px; position:absolute; top:0; left:0;">`
        : meal.svg;

    // Stock Quantity & Availability Badges
    let stockBadge = '';
    if (!isAvailable) {
        stockBadge = `<span style="font-size:10px; font-weight:800; background:#fde8e8; color:#c81e1e; padding:2px 7px; border-radius:999px;">SOLD OUT</span>`;
    } else if (meal.quantity !== undefined && parseInt(meal.quantity, 10) <= 10) {
        stockBadge = `<span style="font-size:10px; font-weight:800; background:#fff2e8; color:#d9531e; padding:2px 7px; border-radius:999px;">Only ${meal.quantity} left</span>`;
    }

    const safeMenuTitle = String(meal.title || '').replace(/'/g, "\\'");
    const menuDbId = meal.dbId || parseInt(String(meal.id).replace(/^db_/, ''), 10) || 0;
    const revCnt = meal.reviewCount || 0;
    const ratingBadgeText = revCnt > 0 ? `★ ${meal.rating.toFixed(1)} (${revCnt})` : `★ ${meal.rating ? meal.rating.toFixed(1) : '5.0'}`;
    const allowMenuReview = canReviewMenu(menuDbId);

    return `
        <article class="product-card ${!isAvailable ? 'sold-out' : ''}" onclick="openMealModal('${meal.id}')" style="${!isAvailable ? 'opacity:0.8;' : ''}">
            <div class="product-thumb ${meal.theme}" style="position:relative; overflow:hidden;">
                <span class="thumb-tag">${meal.badge}</span>
                <button class="like-btn ${isLiked ? 'liked' : ''}" type="button" onclick="toggleFavorite('${meal.id}', event)" title="Save to favorites">
                    ${isLiked ? '♥' : '♡'}
                </button>
                ${visualContent}
            </div>
            <div class="product-body">
                <div class="product-stall-row">
                    <span class="product-stall">${meal.stall}</span>
                    <span class="product-rating" title="Click dish to view reviews">${ratingBadgeText}</span>
                </div>
                <div class="product-title" style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                    <span>${meal.title}</span>
                    ${stockBadge}
                </div>
                <div class="product-meta">${meal.desc}</div>
                <div class="product-footer">
                    <div>
                        <span class="product-price">RM ${meal.price.toFixed(2)}</span>
                        <span class="product-prep">· ${timeLabel}</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:6px;">
                        ${!isAvailable
                            ? `<button class="add-cart-btn disabled" type="button" disabled style="opacity:0.6; cursor:not-allowed; background:#8a968c;">Sold out</button>`
                            : `<button class="add-cart-btn ${qtyInBag > 0 ? 'added' : ''}" type="button" onclick="addToBag('${meal.id}', event)">
                                ${qtyInBag > 0 ? `✓ In bag (${qtyInBag})` : '+ Add'}
                               </button>`
                        }
                    </div>
                </div>
            </div>
        </article>
    `;
}

function renderProducts() {
    const grid = document.getElementById('products-grid');
    if (!grid) return;

    const searchInput = document.getElementById('search-input');
    const sortSelect = document.getElementById('sort-select');
    const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
    const sortBy = sortSelect ? sortSelect.value : 'popular';

    let filtered = MEALS.filter(m => {
        const matchCat = currentCategory === 'all' || m.category === currentCategory;
        const matchStall = currentStallFilter === 'all' || (m.stall && m.stall.toLowerCase().includes(currentStallFilter.toLowerCase()));
        const matchQuery = !query ||
            m.title.toLowerCase().includes(query) ||
            m.stall.toLowerCase().includes(query) ||
            m.desc.toLowerCase().includes(query) ||
            m.badge.toLowerCase().includes(query);
        return matchCat && matchStall && matchQuery;
    });

    filtered.sort((a, b) => {
        if (sortBy === 'price-asc') return a.price - b.price;
        if (sortBy === 'price-desc') return b.price - a.price;
        if (sortBy === 'fast') return a.prepMins - b.prepMins;
        if (sortBy === 'rating') return b.rating - a.rating;
        return a.popularRank - b.popularRank;
    });

    const countEl = document.getElementById('catalog-count');
    if (countEl) {
        const modeText = orderMode === 'delivery' ? 'available for delivery' : `at ${currentCampus}`;
        countEl.textContent = `${filtered.length} item${filtered.length === 1 ? '' : 's'} ${modeText}.`;
    }

    if (filtered.length === 0) {
        grid.innerHTML = `
            <div class="empty-state">
                <h4>No meals match your filter</h4>
                <p>Try clearing your search or switching back to all stalls and categories.</p>
                <button type="button" onclick="resetFilters()">Reset filters</button>
            </div>
        `;
        return;
    }

    grid.innerHTML = filtered.map(createCardHTML).join('');
}

function renderFavorites() {
    const favGrid = document.getElementById('favorites-grid');
    if (!favGrid) return;

    const favMeals = MEALS.filter(m => favorites.includes(m.id));
    if (favMeals.length === 0) {
        favGrid.innerHTML = `
            <div class="empty-state">
                <h4>No saved meals yet</h4>
                <p>Tap the heart icon on any dish to bookmark it here for quick reordering.</p>
                <a href="index.php">Browse menu</a>
            </div>
        `;
        return;
    }
    favGrid.innerHTML = favMeals.map(createCardHTML).join('');
}

/* BAG & CHECKOUT */
let bagAddons = JSON.parse(localStorage.getItem('unifood_bag_addons_' + CURRENT_USER_ID) || '{}');

function getBagItemUnitPrice(meal) {
    if (!meal) return 0;
    const sel = bagAddons[meal.id];
    const extra = Array.isArray(sel) ? sel.reduce((s, a) => s + (Number(a.price) || 0), 0) : 0;
    return Number(meal.price || 0) + extra;
}

function getBagItemAddonsLabel(mealId) {
    const sel = bagAddons[mealId];
    if (!Array.isArray(sel) || !sel.length) return '';
    return sel.map(a => a.name + (Number(a.price) > 0 ? ` (+RM ${Number(a.price).toFixed(2)})` : '')).join(', ');
}

function addToBag(mealId, e, selectedAddons = null) {
    if (e) e.stopPropagation();
    bag[mealId] = (bag[mealId] || 0) + 1;
    if (Array.isArray(selectedAddons)) {
        if (selectedAddons.length) bagAddons[mealId] = selectedAddons;
        else delete bagAddons[mealId];
        localStorage.setItem('unifood_bag_addons_' + CURRENT_USER_ID, JSON.stringify(bagAddons));
    }
    saveState();
    updateBagUI();
    if (typeof renderProducts === 'function') renderProducts();
    if (typeof renderFavorites === 'function') renderFavorites();

    const bagBtn = document.getElementById('bag-button');
    if (bagBtn) {
        bagBtn.classList.add('bump');
        setTimeout(() => bagBtn.classList.remove('bump'), 220);
    }

    const meal = MEALS.find(m => m.id === mealId);
    showToast(`Added ${meal ? meal.title : 'item'} to your bag`, 'View Bag', openBagDrawer);
}

function changeBagQty(mealId, delta) {
    if (!bag[mealId]) return;
    bag[mealId] += delta;
    if (bag[mealId] <= 0) {
        delete bag[mealId];
        delete bagAddons[mealId];
        localStorage.setItem('unifood_bag_addons_' + CURRENT_USER_ID, JSON.stringify(bagAddons));
    }
    saveState();
    updateBagUI();
    if (typeof renderProducts === 'function') renderProducts();
    if (typeof renderFavorites === 'function') renderFavorites();
}

function updateBagUI() {
    pruneClosedBagItems(false);
    const entries = Object.entries(bag);
    const totalItems = entries.reduce((acc, [, q]) => acc + q, 0);
    const label = document.getElementById('bag-btn-label');
    if (label) label.textContent = `Bag ${totalItems}`;

    const container = document.getElementById('bag-items-container');
    if (!container) return;

    let subtotal = 0;

    if (entries.length === 0) {
        container.innerHTML = `
            <div style="text-align:center; padding: 32px 12px; color:#616962;">
                <strong style="display:block; color:#1a1e1b; margin-bottom:4px;">Your bag is empty</strong>
                <span style="font-size:12.5px;">Add dishes from the menu for self-pickup or campus delivery.</span>
            </div>
        `;
    } else {
        container.innerHTML = entries.map(([id, qty]) => {
            const meal = MEALS.find(m => m.id === id);
            if (!meal) return '';
            const unitPrice = getBagItemUnitPrice(meal);
            const lineTotal = unitPrice * qty;
            const addonsTxt = getBagItemAddonsLabel(id);
            subtotal += lineTotal;
            return `
                <div class="bag-item">
                    <div class="bag-item-info">
                        <h5>${meal.title}</h5>
                        <p>${meal.stall}</p>
                        ${addonsTxt ? `<div style="font-size:11px; color:#8c6a27; font-weight:600; margin-top:2px;">+ ${addonsTxt}</div>` : ''}
                        <div class="item-price">RM ${lineTotal.toFixed(2)}</div>
                    </div>
                    <div class="qty-controls">
                        <button type="button" class="qty-btn" onclick="changeBagQty('${id}', -1)">−</button>
                        <span class="qty-val">${qty}</span>
                        <button type="button" class="qty-btn" onclick="changeBagQty('${id}', 1)">+</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    const discount = (orderMode === 'pickup' && ecoPledge && subtotal > 0) ? 0.50 : 0;
    const promoDiscount = (window.appliedPromo && subtotal > 0) ? Math.min(Math.max(0, subtotal - discount), Number(window.appliedPromo.discount_value || 0)) : 0;
    const deliveryQuote = calculateDeliveryQuote(getPrimaryBagStall(), deliverySpot || 'Kolej Kediaman Satria');
    const deliveryFee = (orderMode === 'delivery' && subtotal > 0) ? deliveryQuote.fee : 0;

    const total = Math.max(0, subtotal - discount - promoDiscount + deliveryFee);

    // Update dynamic delivery quote info in bag drawer, 3 speed cards, & tab
    const tabDeliv = document.getElementById('drawer-tab-delivery');
    if (tabDeliv) {
        tabDeliv.textContent = `Delivery (+RM ${deliveryQuote.fee.toFixed(2)})`;
    }
    const quoteBox = document.getElementById('delivery-distance-quote');
    if (quoteBox) {
        quoteBox.innerHTML = `Distance: <strong>${deliveryQuote.distanceKm.toFixed(1)} km</strong> (${deliveryQuote.originName} → ${deliveryQuote.destination}) · <strong>${deliveryQuote.speedLabel}</strong>: <strong style="color:#1e462c;">RM ${deliveryQuote.fee.toFixed(2)}</strong>`;
    }
    const elSlower = document.getElementById('speed-fee-slower');
    const elNormal = document.getElementById('speed-fee-normal');
    const elFast   = document.getElementById('speed-fee-fast');
    if (elSlower) elSlower.textContent = `RM ${deliveryQuote.slowerFee.toFixed(2)}`;
    if (elNormal) elNormal.textContent = `RM ${deliveryQuote.normalFee.toFixed(2)}`;
    if (elFast)   elFast.textContent   = `RM ${deliveryQuote.fastFee.toFixed(2)}`;
    updateDeliverySpeedCards();
    updateSchedulePreview();

    const subtotalEl = document.getElementById('summary-subtotal');
    const ecoRowEl = document.getElementById('summary-eco-row');
    const promoRowEl = document.getElementById('summary-promo-row');
    const promoLabelEl = document.getElementById('summary-promo-label');
    const promoValEl = document.getElementById('summary-promo-value');
    const feeLabelEl = document.getElementById('summary-fee-label');
    const feeValEl = document.getElementById('summary-fee-value');
    const totalEl = document.getElementById('summary-total');
    const checkoutBtn = document.getElementById('checkout-btn');
    const checkoutBtnText = document.getElementById('checkout-btn-text');

    if (subtotalEl) subtotalEl.textContent = `RM ${subtotal.toFixed(2)}`;
    if (ecoRowEl) ecoRowEl.style.display = discount > 0 ? 'flex' : 'none';
    if (promoRowEl) {
        promoRowEl.style.display = promoDiscount > 0 ? 'flex' : 'none';
        if (promoLabelEl && window.appliedPromo) promoLabelEl.textContent = `Promo (${window.appliedPromo.promo_id})`;
        if (promoValEl) promoValEl.textContent = `-RM ${promoDiscount.toFixed(2)}`;
    }

    if (feeLabelEl && feeValEl) {
        if (orderMode === 'delivery') {
            feeLabelEl.textContent = `${deliveryQuote.speedLabel} (${deliveryQuote.distanceKm.toFixed(1)} km)`;
            feeValEl.textContent = `RM ${deliveryQuote.fee.toFixed(2)}`;
            feeValEl.style.color = '#181b18';
        } else {
            feeLabelEl.textContent = 'Self-pickup fee';
            feeValEl.textContent = 'Free';
            feeValEl.style.color = '#1e462c';
        }
    }

    if (totalEl) totalEl.textContent = `RM ${total.toFixed(2)}`;
    if (checkoutBtn) checkoutBtn.disabled = entries.length === 0;
    if (checkoutBtnText) {
        checkoutBtnText.textContent = orderMode === 'delivery' ? 'Place delivery order' : 'Place pickup order';
    }

    if (typeof renderProducts === 'function') renderProducts();
}

window.appliedPromo = null;

async function loadAvailablePromos() {
    const chipBox = document.getElementById('bag-available-promos');
    if (!chipBox) return;
    try {
        const res = await fetch('api_promo.php?action=list&active_only=1&_=' + Date.now());
        const data = await res.json();
        const promos = (data && data.promos) ? data.promos : [];
        if (!promos.length) {
            chipBox.innerHTML = '';
            return;
        }
        chipBox.innerHTML = promos.slice(0, 4).map(p => {
            const itemHint = (p.items && p.items.length)
                ? ' — For: ' + p.items.map(i => i.title).join(', ')
                : ' — All stall dishes';
            return `<button type="button" onclick="applyPromoCode('${p.promo_id}')" title="${p.promo_name}${itemHint}" style="background:#f2f1ec; border:1px solid #dfddd6; color:#1e462c; font-size:11px; font-weight:600; padding:3px 8px; border-radius:6px; cursor:pointer;">${p.promo_id} (-RM ${Number(p.discount_value).toFixed(2)})</button>`;
        }).join('');
    } catch (e) {}
}

async function applyPromoCode(codeOverride) {
    const input = document.getElementById('bag-promo-input');
    const code = (codeOverride || (input ? input.value : '')).trim().toUpperCase();
    if (!code) {
        showToast('Enter a promo code first', null);
        return;
    }
    if (input) input.value = code;
    try {
        const cartIds = Object.keys(bag || {});
        const url = 'api_promo.php?action=validate&promo_id=' + encodeURIComponent(code)
            + '&cart_item_ids=' + encodeURIComponent(JSON.stringify(cartIds));
        const res = await fetch(url);
        const data = await res.json();
        if (!data.success || !data.promo) {
            showToast(data.error || 'Invalid promo code', null);
            return;
        }
        window.appliedPromo = data.promo;
        const appliedBox = document.getElementById('bag-promo-applied');
        const appliedText = document.getElementById('bag-promo-applied-text');
        if (appliedBox && appliedText) {
            appliedBox.style.display = 'flex';
            appliedText.textContent = `${data.promo.promo_id} applied (-RM ${Number(data.promo.discount_value).toFixed(2)})`;
        }
        updateBagUI();
        showToast(`Promo ${data.promo.promo_id} applied (-RM ${Number(data.promo.discount_value).toFixed(2)})`, null);
    } catch (e) {
        showToast('Could not validate promo code', null);
    }
}

function removePromoCode() {
    window.appliedPromo = null;
    const appliedBox = document.getElementById('bag-promo-applied');
    const input = document.getElementById('bag-promo-input');
    if (appliedBox) appliedBox.style.display = 'none';
    if (input) input.value = '';
    updateBagUI();
}

function openBagDrawer() {
    updateBagUI();
    loadAvailablePromos();
    const backdrop = document.getElementById('drawer-backdrop');
    const drawer = document.getElementById('bag-drawer');
    if (backdrop) backdrop.classList.add('open');
    if (drawer) drawer.classList.add('open');
}

function closeBagDrawer() {
    const backdrop = document.getElementById('drawer-backdrop');
    const drawer = document.getElementById('bag-drawer');
    if (backdrop) backdrop.classList.remove('open');
    if (drawer) drawer.classList.remove('open');
}

async function placeOrder() {
    if (pruneClosedBagItems(true)) {
        updateBagUI();
    }
    const entries = Object.entries(bag);
    if (entries.length === 0) return;

    saveDeliverySpot();

    let subtotal = 0;
    const items = [];
    for (const [id, qty] of entries) {
        const meal = MEALS.find(m => m.id === id);
        if (!meal || isSellerClosed(meal.sellerId, meal.stall)) {
            delete bag[id];
            saveState();
            updateBagUI();
            showToast('This stall is currently closed and cannot accept orders.', null);
            return;
        }
        const unitP = getBagItemUnitPrice(meal);
        const addonsTxt = getBagItemAddonsLabel(id);
        subtotal += unitP * qty;
        items.push({
            id,
            title: meal.title,
            stall: meal.stall,
            sellerId: meal.sellerId || null,
            qty,
            price: unitP,
            addonsNote: addonsTxt
        });
    }

    const primaryStall = (items[0] && items[0].stall) ? items[0].stall : currentCourt;
    const ecoApplied = (orderMode === 'pickup' && ecoPledge);
    const ecoDiscount = ecoApplied ? 0.50 : 0;
    const promoDiscount = window.appliedPromo ? Math.min(Math.max(0, subtotal - ecoDiscount), Number(window.appliedPromo.discount_value || 0)) : 0;
    const discount = ecoDiscount + promoDiscount;
    const schedCheck = getValidatedSchedule();
    if (schedCheck.isScheduled && !schedCheck.valid) {
        showToast(schedCheck.error || 'Please pick a valid future date & time.', null);
        return;
    }

    const deliveryQuote = calculateDeliveryQuote(primaryStall, deliverySpot || 'Kolej Kediaman Satria', deliverySpeed);
    const deliveryFee = (orderMode === 'delivery') ? deliveryQuote.fee : 0;
    const total = Math.max(0, subtotal - discount + deliveryFee);

    const timeSlot = schedCheck.isScheduled
        ? `Scheduled: ${schedCheck.formatted}`
        : (orderMode === 'delivery' ? `${deliveryQuote.speedLabel} (${deliveryQuote.eta})` : 'ASAP (10–12 mins)');

    const code = 'UF-' + Math.floor(100 + Math.random() * 900);
    const itemsSummary = items.map(i => `${i.qty}x ${i.title}`).join(', ');

    // Calculate per-vendor food payouts for automatic transfer to each vendor's UniFood E-Wallet
    const vendorMap = {};
    items.forEach((it, index) => {
        const sId = it.sellerId || (it.stall && it.stall.toLowerCase().includes('baek') ? 2 : 1);
        const parsedStall = String(it.stall || '').split('·')[0].trim();
        const sName = parsedStall || (sId === 2 ? 'AL Baek Cafe' : 'Cafe Abang Mirul');
        if (!vendorMap[sId]) {
            vendorMap[sId] = { seller_id: sId, stall_name: sName, amount: 0 };
        }
        let lineTotal = it.price * it.qty;
        if (index === 0 && discount > 0) {
            lineTotal = Math.max(0, lineTotal - discount);
        }
        vendorMap[sId].amount += lineTotal;
    });
    const vendorPayouts = Object.values(vendorMap);

    // 1. Pay via UniFood E-Wallet & persist order in PostgreSQL (automatically transfers food money to Vendor E-Wallet)
    try {
        const fd = new FormData();
        fd.append('action', 'create_order');
        fd.append('order_code', code);
        fd.append('order_type', orderMode);
        fd.append('delivery_spot', (customerGps && customerGps.label) ? customerGps.label : (deliverySpot || 'Kolej Kediaman Satria'));
        fd.append('delivery_note', deliveryNote || '');
        if (customerGps && customerGps.lat && customerGps.lng) {
            fd.append('customer_lat', String(customerGps.lat));
            fd.append('customer_lng', String(customerGps.lng));
        }
        fd.append('total_amount', total.toFixed(2));
        fd.append('delivery_fee', (orderMode === 'delivery' ? deliveryFee : 0).toFixed(2));
        fd.append('delivery_speed', orderMode === 'delivery' ? deliverySpeed : 'pickup');
        fd.append('scheduled_for', schedCheck.isScheduled ? schedCheck.formatted : '');
        fd.append('customer_name', CURRENT_USER_NAME);
        fd.append('student_user_id', CURRENT_USER_ID);
        fd.append('items_summary', itemsSummary);
        fd.append('stall_name', primaryStall);
        fd.append('vendor_payouts', JSON.stringify(vendorPayouts));
        fd.append('order_items', JSON.stringify(items.map(it => ({
            menu_item_id: String(it.id).replace(/^db_/, ''),
            item_name: it.title,
            quantity: it.qty,
            unit_price: it.price,
            special_notes: [it.addonsNote || '', deliveryNote || ''].filter(Boolean).join(' · ')
        }))));

        const res = await fetch('api_rider.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data && data.out_of_stock) {
            showToast(data.error || 'One of your items is out of stock.', null);
            alert(data.error || 'Sorry, one of the items in your bag does not have enough stock left.');
            return;
        }
        if (data && data.shop_closed) {
            showToast(data.error || 'This shop is currently closed and not accepting orders.', null);
            alert(data.error || 'Sorry, this shop just closed and is not accepting orders right now.');
            window.location.reload();
            return;
        }
        if (data && data.insufficient_wallet) {
            showToast('⚠️ ' + (data.error || 'Insufficient UniFood E-Wallet balance!'), 'Top Up', openEWalletModal);
            if (typeof openEWalletModal === 'function') openEWalletModal();
            return;
        }
        if (data && data.success === false) {
            showToast(data.error || 'Could not place order. Please try again.', null);
            return;
        }
    } catch (e) {
        // Fallback if offline
    }

    const newOrder = {
        code,
        userId: CURRENT_USER_ID,
        customerName: CURRENT_USER_NAME,
        mode: orderMode,
        campus: currentCampus,
        court: primaryStall,
        deliverySpot: orderMode === 'delivery' ? deliverySpot : null,
        deliveryNote: orderMode === 'delivery' ? deliveryNote : '',
        deliverySpeed: orderMode === 'delivery' ? deliverySpeed : 'pickup',
        scheduledFor: schedCheck.isScheduled ? schedCheck.formatted : '',
        deliveryFee,
        pickupTime: timeSlot,
        eco: ecoApplied,
        items,
        itemsSummary,
        total,
        paymentMethod: 'UniFood E-Wallet',
        dbSynced: true,
        riderState: orderMode === 'delivery' ? 'available' : null,
        status: orderMode === 'delivery' ? 'Paid · Waiting for runner' : 'Paid · Preparing at stall',
        createdAt: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        createdTimestamp: Date.now()
    };

    orders.unshift(newOrder);
    bag = {};
    bagAddons = {};
    localStorage.removeItem('unifood_bag_addons_' + CURRENT_USER_ID);
    removePromoCode();
    saveState();
    updateBagUI();
    updateBadges();
    closeBagDrawer();
    if (typeof refreshWalletBalance === 'function') {
        await refreshWalletBalance();
    }

    window.location.href = 'orders.php';
}

async function syncMyOrdersFromServer() {
    try {
        const res = await fetch('api_rider.php?action=my_orders&_=' + Date.now());
        const data = await res.json();
        if (!data || !data.success || !Array.isArray(data.orders)) return;

        const statusLabelMap = (st, mode) => {
            const s = String(st || '').toLowerCase();
            if (s === 'completed' || s === 'delivered') return mode === 'delivery' ? 'Delivered ✓' : 'Picked up ✓';
            if (s === 'delivering') return 'Out for delivery';
            if (s === 'ready') return mode === 'delivery' ? 'Ready · Waiting for runner' : 'Ready for pickup';
            return 'Preparing at stall';
        };

        data.orders.forEach(dbOrd => {
            const mode = (dbOrd.order_type === 'delivery') ? 'delivery' : 'pickup';
            const mappedStatus = statusLabelMap(dbOrd.status, mode);
            const existing = orders.find(o => o && o.code === dbOrd.order_code);
            const parsedItems = (Array.isArray(dbOrd.items) && dbOrd.items.length > 0)
                ? dbOrd.items.map(it => ({
                    id: it.menu_item_id ? ('db_' + it.menu_item_id) : 'item',
                    dbId: it.menu_item_id ? parseInt(it.menu_item_id, 10) : 0,
                    title: it.item_name,
                    stall: dbOrd.stall_name || 'Campus Stall',
                    sellerId: dbOrd.seller_id ? parseInt(dbOrd.seller_id, 10) : 1,
                    qty: parseInt(it.quantity, 10) || 1,
                    price: parseFloat(it.unit_price) || 0
                }))
                : (existing ? existing.items : [{
                    id: 'item',
                    dbId: 0,
                    title: dbOrd.items_summary || 'Campus Order',
                    stall: dbOrd.stall_name || 'Campus Stall',
                    sellerId: dbOrd.seller_id ? parseInt(dbOrd.seller_id, 10) : 1,
                    qty: 1,
                    price: parseFloat(dbOrd.total_amount) || 0
                }]);

            if (existing) {
                existing.status = mappedStatus;
                existing.dbStatus = dbOrd.status;
                existing.rejectReason = dbOrd.reject_reason || existing.rejectReason || '';
                existing.deliverySpeed = dbOrd.delivery_speed || existing.deliverySpeed || 'normal';
                existing.scheduledFor = dbOrd.scheduled_for || existing.scheduledFor || '';
                if (existing.scheduledFor) existing.pickupTime = 'Scheduled: ' + existing.scheduledFor;
                existing.sellerId = dbOrd.seller_id ? parseInt(dbOrd.seller_id, 10) : existing.sellerId;
                existing.riderId = dbOrd.rider_id ? parseInt(dbOrd.rider_id, 10) : existing.riderId;
                existing.riderName = dbOrd.rider_name || existing.riderName || 'Campus Runner';
                if (parsedItems.length) existing.items = parsedItems;
            } else {
                const spMeta = getDeliverySpeedMeta(dbOrd.delivery_speed || 'normal');
                const schedTxt = dbOrd.scheduled_for || '';
                orders.push({
                    code: dbOrd.order_code,
                    userId: CURRENT_USER_ID,
                    customerName: dbOrd.customer_name || CURRENT_USER_NAME,
                    mode,
                    campus: currentCampus,
                    court: dbOrd.stall_name || 'Campus Stall',
                    sellerId: dbOrd.seller_id ? parseInt(dbOrd.seller_id, 10) : 1,
                    riderId: dbOrd.rider_id ? parseInt(dbOrd.rider_id, 10) : 1,
                    riderName: dbOrd.rider_name || 'Campus Runner',
                    deliverySpot: dbOrd.delivery_spot || '',
                    deliveryNote: dbOrd.delivery_note || '',
                    deliverySpeed: dbOrd.delivery_speed || 'normal',
                    scheduledFor: schedTxt,
                    deliveryFee: parseFloat(dbOrd.delivery_fee) || 0,
                    pickupTime: schedTxt ? ('Scheduled: ' + schedTxt) : (mode === 'delivery' ? `${spMeta.label} (${spMeta.eta})` : 'Self Pickup'),
                    eco: false,
                    items: parsedItems,
                    itemsSummary: dbOrd.items_summary || '',
                    total: parseFloat(dbOrd.total_amount) || 0,
                    status: mappedStatus,
                    dbStatus: dbOrd.status,
                    rejectReason: dbOrd.reject_reason || '',
                    createdAt: dbOrd.created_time || ''
                });
            }
        });
        saveState();
        updateBadges();
        if (document.getElementById('orders-container')) renderOrders();
    } catch (e) {}
}

function buildOrderProgressStepper(o, isDelivery, isCompleted, isCancelled) {
    if (isCancelled) {
        const reason = o.rejectReason ? (' — Reason: ' + String(o.rejectReason).replace(/</g, '&lt;')) : '';
        return `<div style="background:#fef3f2; border:1px solid #f5c2c0; color:#b42318; border-radius:12px; padding:11px 14px; font-size:12.5px; font-weight:600; margin:4px 0;">Order rejected by vendor &amp; 100% refunded to your UniFood E-Wallet${reason}</div>`;
    }

    const dbSt = String(o.dbStatus || '').toLowerCase();
    const statusTxt = String(o.status || '').toLowerCase();

    // 5 real stages for Delivery (matching minimalist 5-step bar), 4 stages for Self-Pickup
    const labels = isDelivery
        ? ['Paid', 'Preparing', 'Ready', 'On the Way', 'Delivered']
        : ['Paid', 'Preparing', 'Ready', 'Picked Up'];
    const totalSteps = labels.length;

    let activeStep = 2; // Paid is done, Preparing is currently in progress
    if (isCompleted || dbSt === 'completed' || dbSt === 'delivered') {
        activeStep = totalSteps + 1; // Every step completed; moving light turns OFF
    } else if (isDelivery && (dbSt === 'delivering' || statusTxt.includes('on the way') || statusTxt.includes('delivering'))) {
        activeStep = 4; // Paid, Preparing, Ready done; On the Way is active
    } else if (dbSt === 'ready' || statusTxt.includes('ready')) {
        activeStep = 3; // Paid, Preparing done; Ready is active
    }

    const isDeliveredState = activeStep > totalSteps;
    const checkSvg = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>`;

    let html = `<div class="uf-stepper-card${isDeliveredState ? ' is-delivered' : ''}"><div class="uf-stepper">`;

    labels.forEach((lbl, idx) => {
        const num = idx + 1;
        const isDone = isDeliveredState || num < activeStep;
        const isActive = !isDeliveredState && num === activeStep;
        const nodeClass = isDone ? 'is-done' : (isActive ? 'is-active' : 'is-pending');

        const circleInner = isDone
            ? checkSvg
            : (isActive ? '<span class="uf-step-dot"></span>' : '');

        html += `
            <div class="uf-step-node ${nodeClass}">
                <div class="uf-step-circle">${circleInner}</div>
                <div class="uf-step-label">${lbl}</div>
            </div>
        `;

        if (idx < totalSteps - 1) {
            let lineClass = 'is-pending';
            if (isDeliveredState || num < activeStep) {
                lineClass = 'is-done';
            } else if (!isDeliveredState && num === activeStep) {
                lineClass = 'is-leading';
            }
            html += `<div class="uf-step-line ${lineClass}"></div>`;
        }
    });

    html += `</div></div>`;
    return html;
}

function renderOrders() {
    const container = document.getElementById('orders-container');
    if (!container) return;

    const myOrders = getMyOrders();

    if (myOrders.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <h4>No orders yet</h4>
                <p>No orders have been placed by <strong>${CURRENT_USER_NAME}</strong> yet. Once you place a pickup or delivery order, it will show up here.</p>
                <a href="index.php">Browse menu</a>
            </div>
        `;
        return;
    }

    container.innerHTML = myOrders.map((o) => {
        const isDelivery = o.mode === 'delivery';
        const isCancelled = String(o.dbStatus || '').toLowerCase() === 'cancelled';
        const isCompleted = !isCancelled && (o.dbStatus === 'completed' || o.dbStatus === 'delivered' || o.status.includes('✓') || o.status.includes('Delivered') || o.status.includes('Picked up'));
        const badgeLabel = isDelivery ? `Delivery #${o.code}` : `Pickup #${o.code}`;
        const locationInfo = isDelivery
            ? `Deliver to: <strong>${o.deliverySpot}</strong>${o.deliveryNote ? ` (${o.deliveryNote})` : ''} · ${o.campus}`
            : `Self-pickup at: <strong>${o.court}</strong> (${o.campus})`;

        const primaryItem = (o.items && o.items[0]) ? o.items[0] : {};
        const orderSellerId = o.sellerId || primaryItem.sellerId || ((o.court && o.court.toLowerCase().includes('baek')) ? 2 : 1);
        const orderRiderId = o.riderId || 1;
        const safeRiderName = (o.riderName || 'Campus Runner').replace(/'/g, "\\'");
        const safeStallName = (o.court || 'Campus Stall').replace(/'/g, "\\'");
        const firstMenuId = primaryItem.dbId || parseInt(String(primaryItem.id || '').replace(/^db_/, ''), 10) || 0;
        const safeFirstDish = String(primaryItem.title || 'Menu Item').replace(/'/g, "\\'");
        const stepperHtml = buildOrderProgressStepper(o, isDelivery, isCompleted, isCancelled);

        const spMeta = getDeliverySpeedMeta(o.deliverySpeed || 'normal');
        const speedPill = isDelivery
            ? `<span style="display:inline-block; margin-left:6px; font-size:11px; font-weight:700; padding:3px 9px; border-radius:999px; background:${spMeta.key === 'fast' ? '#fdf6e7' : (spMeta.key === 'slower' ? '#eef3ef' : '#f3f1eb')}; color:${spMeta.key === 'fast' ? '#8c6a27' : '#1e462c'}; border:1px solid ${spMeta.key === 'fast' ? '#e6d3a7' : '#d6dfd4'};">${spMeta.label}</span>`
            : '';
        const schedPill = o.scheduledFor
            ? `<span style="display:inline-block; margin-left:6px; font-size:11px; font-weight:700; padding:3px 9px; border-radius:999px; background:#f5eedc; color:#8c6a27; border:1px solid #dfd3b8;">Scheduled: ${String(o.scheduledFor).replace(/</g, '&lt;')}</span>`
            : '';

        return `
            <div class="order-card">
                <div class="order-card-head">
                    <div>
                        <span class="order-code-badge">${badgeLabel}</span>${speedPill}${schedPill}
                        <span style="font-size:12px; color:#616962; margin-left:10px;">Ordered at ${o.createdAt} · ${o.customerName || CURRENT_USER_NAME}</span>
                        <div style="font-size:12.5px; color:#3b443d; margin-top:8px;">${locationInfo}</div>
                    </div>
                    <div class="order-status-steps">
                        <span><span class="order-live-dot${(!isCompleted && !isCancelled) ? ' is-moving' : ''}"></span>${isCancelled ? 'Rejected & Refunded' : o.status}</span>
                    </div>
                </div>
                ${stepperHtml}
                <div class="order-items-summary">
                    ${o.items.map(item => {
                        let itemMenuId = item.dbId || parseInt(String(item.id || '').replace(/^db_/, ''), 10) || 0;
                        if (!itemMenuId && typeof MEALS !== 'undefined') {
                            const mMatch = MEALS.find(m => m.title && item.title && m.title.toLowerCase() === item.title.toLowerCase());
                            if (mMatch && mMatch.dbId) itemMenuId = mMatch.dbId;
                        }
                        const safeDishTitle = String(item.title || 'Dish').replace(/'/g, "\\'");
                        return `
                        <div class="order-item-line" style="align-items:center; gap:8px;">
                            <span><strong>${item.qty}x</strong> ${item.title} <small style="color:#616962;">(${item.stall})</small></span>
                            <span style="display:inline-flex; align-items:center; gap:8px;">
                                ${isCompleted ? `<button type="button" onclick="openReviewModal('menu', ${itemMenuId}, '${safeDishTitle}', '${o.code}')" style="background:#f5eedc; border:1px solid #dfd3b8; color:#8c6a27; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:600; cursor:pointer;">Rate dish</button>` : ''}
                                <span>RM ${(item.price * item.qty).toFixed(2)}</span>
                            </span>
                        </div>
                        `;
                    }).join('')}
                    ${isDelivery ? `<div class="order-item-line" style="color:#556057; font-size:12px;"><span>${spMeta.label} fee</span><span>${o.deliveryFee > 0 ? 'RM ' + o.deliveryFee.toFixed(2) : 'Free'}</span></div>` : ''}
                    ${o.eco ? `<div class="order-item-line" style="color:#1e462c; font-size:12px;"><span>Own container discount</span><span>-RM 0.50</span></div>` : ''}
                </div>
                <div class="order-card-foot">
                    <div>
                        <span style="font-size:12px; color:#616962;">${o.scheduledFor ? 'Scheduled time' : (isDelivery ? 'Estimated arrival' : 'Pickup window')}: <strong>${o.scheduledFor || o.pickupTime}</strong></span>
                        <div style="font-size:15px; font-weight:700; color:var(--forest); margin-top:2px;">Total Paid: RM ${o.total.toFixed(2)}</div>
                    </div>
                    <div class="order-actions" style="flex-wrap:wrap; align-items:center;">
                        ${(isDelivery && !isCompleted && !isCancelled) ? `
                            <button type="button" onclick="openLiveTrackModal('${o.code}')" style="display:inline-flex; align-items:center; gap:6px; padding:7px 12px; border-radius:8px; border:none; background:${String(o.dbStatus || '').toLowerCase() === 'delivering' ? '#1e462c' : '#edf3ea'}; color:${String(o.dbStatus || '').toLowerCase() === 'delivering' ? '#ffffff' : '#1e462c'}; font-size:12px; font-weight:700; cursor:pointer;">
                                <span style="width:7px; height:7px; border-radius:50%; background:${String(o.dbStatus || '').toLowerCase() === 'delivering' ? '#86efac' : '#1e462c'}; display:inline-block;"></span>
                                ${String(o.dbStatus || '').toLowerCase() === 'delivering' ? 'Track Rider Live' : 'Live Map'}
                            </button>
                        ` : ''}
                        <button type="button" class="btn-outline" onclick="openOrderReceipt('${o.code}')">Print receipt</button>
                        ${isDelivery ? `<button type="button" class="btn-outline" onclick="openOrderChatModal('${o.code}', '${safeRiderName}', 'student')">Chat with rider</button>` : ''}
                        ${isCompleted ? `
                            <button type="button" class="btn-outline" onclick="openReviewModal('menu', ${firstMenuId}, '${safeFirstDish}', '${o.code}')">Rate dish</button>
                            <button type="button" class="btn-outline" onclick="openReviewModal('rider', ${orderRiderId}, '${safeRiderName}', '${o.code}')">Rate rider</button>
                        ` : `
                            <span style="font-size:11.5px; color:#7a7365; padding:0 6px;">Reviews unlock after delivery</span>
                            <button type="button" class="btn-outline" onclick="markOrderCompleted('${o.code}')">${isDelivery ? 'Confirm delivered' : 'Confirm picked up'}</button>
                        `}
                        <button type="button" class="btn-primary-sm" onclick="reorderItems('${o.code}')">Reorder</button>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function openOrderReceipt(orderCode) {
    if (!orderCode) return;
    window.open('receipt.php?code=' + encodeURIComponent(orderCode), '_blank', 'noopener');
}

async function markOrderCompleted(orderCode) {
    const ord = orders.find(o => o && o.code === orderCode && String(o.userId) === CURRENT_USER_ID);
    if (!ord) return;
    const isDelivery = ord.mode === 'delivery';
    ord.status = isDelivery ? 'Delivered ✓' : 'Picked up ✓';
    ord.dbStatus = 'completed';
    saveState();

    try {
        const fd = new FormData();
        fd.append('action', 'customer_confirm');
        fd.append('order_code', orderCode);
        await fetch('api_rider.php', { method: 'POST', body: fd });
    } catch (e) {}

    await loadReviewEligibility();
    renderOrders();
    showToast(`Order #${ord.code} delivered. You can now leave a review.`, null);
}

function reorderItems(orderCode) {
    const ord = orders.find(o => o && o.code === orderCode && String(o.userId) === CURRENT_USER_ID);
    if (!ord) return;
    if (ord.mode) setOrderMode(ord.mode, true);
    ord.items.forEach(item => {
        bag[item.id] = (bag[item.id] || 0) + item.qty;
    });
    saveState();
    updateBagUI();
    openBagDrawer();
}

function updateBadges() {
    const favBadge = document.getElementById('favorites-badge');
    const ordBadge = document.getElementById('orders-badge');
    const myOrdersCount = getMyOrders().length;

    if (favBadge) {
        favBadge.textContent = favorites.length;
        favBadge.classList.toggle('visible', favorites.length > 0);
    }

    if (ordBadge) {
        ordBadge.textContent = myOrdersCount;
        ordBadge.classList.toggle('visible', myOrdersCount > 0);
    }
}

/* LIVE PHOTO CONTROLLER FOR DISH MODAL */
let livePhotoTimeout = null;
let livePhotoLoopOn = false;

function triggerLivePhotoPlay(forceReplay = true) {
    const stage = document.getElementById('live-photo-stage');
    if (!stage) return;
    clearTimeout(livePhotoTimeout);

    if (forceReplay) {
        stage.classList.remove('playing');
        // Force reflow to restart CSS keyframes cleanly
        void stage.offsetWidth;
    }
    stage.classList.add('playing');

    const statusEl = document.getElementById('live-photo-status');
    if (statusEl) statusEl.textContent = livePhotoLoopOn ? 'LIVE · LOOPING' : 'LIVE';

    if (!livePhotoLoopOn) {
        livePhotoTimeout = setTimeout(() => {
            if (!livePhotoLoopOn && stage) {
                stage.classList.remove('playing');
                const st = document.getElementById('live-photo-status');
                if (st) st.textContent = 'LIVE · TAP TO PLAY';
            }
        }, 3250);
    }
}

function toggleLivePhotoLoop(e) {
    if (e) e.stopPropagation();
    const stage = document.getElementById('live-photo-stage');
    const btn = document.getElementById('live-loop-btn');
    if (!stage) return;
    livePhotoLoopOn = !livePhotoLoopOn;
    stage.classList.toggle('looping', livePhotoLoopOn);
    if (btn) {
        btn.classList.toggle('active', livePhotoLoopOn);
        btn.textContent = livePhotoLoopOn ? 'Loop: On' : 'Loop: Off';
    }
    triggerLivePhotoPlay(true);
}

function toggleLivePhotoExpand(e) {
    if (e) e.stopPropagation();
    const stage = document.getElementById('live-photo-stage');
    const btn = document.getElementById('live-expand-btn');
    if (!stage) return;
    const isExp = stage.classList.toggle('expanded');
    if (btn) btn.textContent = isExp ? '✕ Close full' : '⤢ Fullscreen';
    triggerLivePhotoPlay(true);
}

function bindLivePhotoTilt() {
    const stage = document.getElementById('live-photo-stage');
    const tilt = document.getElementById('live-photo-tilt');
    if (!stage || !tilt) return;

    const handleMove = (clientX, clientY) => {
        const rect = stage.getBoundingClientRect();
        const x = (clientX - rect.left) / rect.width;
        const y = (clientY - rect.top) / rect.height;
        const rotY = (x - 0.5) * 9;
        const rotX = (0.5 - y) * 8;
        tilt.style.transform = `rotateX(${rotX.toFixed(2)}deg) rotateY(${rotY.toFixed(2)}deg) scale(1.02)`;
        stage.style.setProperty('--mx', `${(x * 100).toFixed(1)}%`);
        stage.style.setProperty('--my', `${(y * 100).toFixed(1)}%`);
    };

    stage.addEventListener('mousemove', (e) => handleMove(e.clientX, e.clientY));
    stage.addEventListener('mouseleave', () => {
        tilt.style.transform = 'rotateX(0deg) rotateY(0deg) scale(1)';
    });
    stage.addEventListener('mousedown', () => triggerLivePhotoPlay(true));
    stage.addEventListener('touchstart', (e) => {
        triggerLivePhotoPlay(true);
        if (e.touches && e.touches[0]) handleMove(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });
    stage.addEventListener('touchmove', (e) => {
        if (e.touches && e.touches[0]) handleMove(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });
    stage.addEventListener('touchend', () => {
        tilt.style.transform = 'rotateX(0deg) rotateY(0deg) scale(1)';
    });
}

/* MODALS */
function openMealModal(mealId) {
    const meal = MEALS.find(m => m.id === mealId);
    if (!meal) return;
    const modal = document.getElementById('info-modal');
    const content = document.getElementById('info-modal-content');
    if (!modal || !content) return;

    livePhotoLoopOn = false;
    clearTimeout(livePhotoTimeout);

    const isHotDish = ['local', 'western', 'healthy'].includes(String(meal.category || '').toLowerCase());
    const liveFxHtml = isHotDish
        ? `<div class="live-fx-layer"><span class="steam-wisp s1"></span><span class="steam-wisp s2"></span><span class="steam-wisp s3"></span></div>`
        : `<div class="live-fx-layer"><span class="sparkle-dot k1"></span><span class="sparkle-dot k2"></span><span class="sparkle-dot k3"></span><span class="sparkle-dot k4"></span></div>`;

    const modalStageHtml = meal.imageUrl
        ? `
            <div class="live-photo-stage" id="live-photo-stage" title="Tap to replay live photo">
                <div class="live-photo-tilt" id="live-photo-tilt">
                    <img src="${meal.imageUrl}" alt="${meal.title}" class="live-photo-img" draggable="false">
                </div>
                <div class="live-photo-sheen"></div>
                <div class="live-photo-sweep"></div>
                ${liveFxHtml}
            </div>
        `
        : `
            <div style="background:#f5f4ef; border-radius:12px; height:190px; display:flex; align-items:center; justify-content:center; margin-bottom:16px; overflow:hidden;">
                ${meal.svg}
            </div>
        `;
    const menuDbId = meal.dbId || parseInt(String(meal.id).replace(/^db_/, ''), 10) || 0;
    const safeMenuTitle = String(meal.title || '').replace(/'/g, "\\'");
    window.ACTIVE_MEAL_MODAL_DB_ID = menuDbId;

    const addonsList = Array.isArray(meal.addons) ? meal.addons : [];
    const addonsSectionHtml = addonsList.length
        ? `
            <div style="background:#f8f5ee; border:1px solid #e4dccb; border-radius:10px; padding:12px; margin:12px 0;">
                <div style="font-size:12px; font-weight:700; color:var(--forest); margin-bottom:8px;">Customize / Add-Ons (Optional)</div>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    ${addonsList.map((ad, idx) => `
                        <label style="display:flex; align-items:center; justify-content:space-between; font-size:12.5px; color:#2b312d; cursor:pointer;">
                            <span style="display:inline-flex; align-items:center; gap:7px;">
                                <input type="checkbox" class="meal-addon-cb" data-name="${String(ad.name).replace(/"/g, '&quot;')}" data-price="${Number(ad.price || 0)}" onchange="updateMealModalAddonPrice(${Number(meal.price || 0)})" style="width:15px; height:15px; accent-color:#1e462c;">
                                ${String(ad.name).replace(/</g, '&lt;')}
                            </span>
                            <strong style="font-size:12px; color:#8c6a27;">${Number(ad.price) > 0 ? ('+RM ' + Number(ad.price).toFixed(2)) : 'Free'}</strong>
                        </label>
                    `).join('')}
                </div>
            </div>
        `
        : '';

    const busyBannerHtml = (meal.prepOffset && meal.prepOffset > 0)
        ? `<span style="display:inline-block; background:#fff3cd; color:#92400e; font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; margin-left:6px;">Kitchen Busy +${meal.prepOffset}m</span>`
        : '';

    content.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:14px;">
            <span class="order-code-badge">${meal.badge}</span>
            <button type="button" class="close-drawer-btn" onclick="closeInfoModal()">✕</button>
        </div>
        ${modalStageHtml}
        <h3>${meal.title}</h3>
        <p style="margin-bottom:8px;"><strong>${meal.stall}</strong> · ★ <span id="meal-modal-avg">${meal.rating.toFixed(1)}</span> · ${meal.prepMins}m pickup / ${meal.prepMins + 10}m delivery${busyBannerHtml}</p>
        <p>${meal.desc}</p>
        ${addonsSectionHtml}
        <div style="display:flex; align-items:center; justify-content:space-between; padding:14px 0; border-top:1px solid #e4dccb; border-bottom:1px solid #e4dccb; margin-bottom:14px;">
            <div id="meal-modal-live-price" style="font-size:19px; font-weight:700; color:var(--forest);">RM ${meal.price.toFixed(2)}</div>
            <div style="display:flex; gap:8px; align-items:center;">
                <button type="button" class="banner-cta" onclick="addMealFromModal('${meal.id}')">Add to bag</button>
            </div>
        </div>
        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <strong style="font-size:13px; color:var(--forest);">Menu reviews <span id="meal-modal-rev-count" style="color:#686256; font-weight:500;"></span></strong>
                <span style="font-size:11px; color:#7a7365;">Verified buyers · Rate from completed orders</span>
            </div>
            <div id="meal-modal-reviews-list" style="max-height:170px; overflow-y:auto; display:flex; flex-direction:column; gap:8px;">
                <div style="font-size:12px; color:#686256;">Loading reviews...</div>
            </div>
        </div>
    `;
    modal.classList.add('open');
    if (meal.imageUrl) {
        bindLivePhotoTilt();
        setTimeout(() => triggerLivePhotoPlay(true), 60);
    }
    if (menuDbId > 0) loadMealModalReviews(menuDbId);
}

function updateMealModalAddonPrice(basePrice) {
    let extra = 0;
    document.querySelectorAll('.meal-addon-cb:checked').forEach(cb => {
        extra += parseFloat(cb.dataset.price || '0') || 0;
    });
    const el = document.getElementById('meal-modal-live-price');
    if (el) el.textContent = 'RM ' + (basePrice + extra).toFixed(2);
}

function addMealFromModal(mealId) {
    const selected = [];
    document.querySelectorAll('.meal-addon-cb:checked').forEach(cb => {
        selected.push({ name: cb.dataset.name || '', price: parseFloat(cb.dataset.price || '0') || 0 });
    });
    addToBag(mealId, null, selected);
    closeInfoModal();
}

async function loadMealModalReviews(menuDbId) {
    const box = document.getElementById('meal-modal-reviews-list');
    const cntEl = document.getElementById('meal-modal-rev-count');
    const avgEl = document.getElementById('meal-modal-avg');
    if (!box) return;
    try {
        const res = await fetch('api_review.php?action=list&target_type=menu&target_id=' + encodeURIComponent(menuDbId) + '&_=' + Date.now());
        const data = await res.json();
        const list = (data && data.reviews) ? data.reviews : [];
        if (cntEl) cntEl.textContent = '(' + list.length + ')';
        if (avgEl && list.length > 0 && data.average_rating) avgEl.textContent = Number(data.average_rating).toFixed(1);
        if (!list.length) {
            box.innerHTML = '<div style="font-size:12px; color:#686256; padding:10px; background:#f5f1e8; border-radius:8px;">No reviews for this dish yet. Reviews can be submitted from My Orders after your order is completed.</div>';
            return;
        }
        box.innerHTML = list.map(r => {
            const stars = '★'.repeat(Number(r.rating)) + '☆'.repeat(Math.max(0, 5 - Number(r.rating)));
            const safeComment = String(r.comment || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const safeName = String(r.reviewer_name || 'Customer').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const safeReply = String(r.vendor_reply || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const replyHtml = safeReply
                ? `<div style="margin-top:6px; background:#edf5ef; border-left:3px solid #1e462c; border-radius:6px; padding:6px 9px; font-size:11.5px; color:#1e462c;"><strong>Stall Reply:</strong> ${safeReply}</div>`
                : '';
            return `
                <div style="background:#f8f5ee; border:1px solid #e4dccb; border-radius:9px; padding:10px 12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <strong style="font-size:12.5px; color:#181b18;">${safeName}</strong>
                        <span style="color:#c68a1a; font-size:12px; letter-spacing:1px;">${stars}</span>
                    </div>
                    ${safeComment ? `<div style="font-size:12px; color:#4b483f; line-height:1.45;">${safeComment}</div>` : ''}
                    ${replyHtml}
                    <div style="font-size:10.5px; color:#847d70; margin-top:4px;">${r.created_fmt || ''}</div>
                </div>
            `;
        }).join('');
    } catch (e) {
        box.innerHTML = '<div style="font-size:12px; color:#686256;">Could not load reviews.</div>';
    }
}

function openHelpModal() {
    const modal = document.getElementById('info-modal');
    const content = document.getElementById('info-modal-content');
    if (!modal || !content) return;

    content.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3>How UniFood works</h3>
            <button type="button" class="close-drawer-btn" onclick="closeInfoModal()">✕</button>
        </div>
        <p>Order meals from UTeM campus cafeterias for self-pickup or student runner delivery.</p>
        <div class="faq-step">
            <strong>1. Self-pickup (Free)</strong>
            Order ahead between classes and collect directly at the stall counter using your #UF order code.
        </div>
        <div class="faq-step">
            <strong>2. Campus runner delivery (From RM 2.00)</strong>
            A student runner picks up your order and delivers it to your residential college or faculty. Fees scale by distance from the stall.
        </div>
        <div class="faq-step">
            <strong>3. Bring your own container (-RM 0.50 · Pickup only)</strong>
            Turn on the container option in the sidebar or bag drawer during self-pickup to get RM 0.50 off your order.
        </div>
        <div style="display:flex; justify-content:flex-end; margin-top:16px;">
            <button type="button" class="banner-cta" onclick="closeInfoModal()">Close</button>
        </div>
    `;
    modal.classList.add('open');
}

function openProfileModal() {
    const modal = document.getElementById('info-modal');
    const content = document.getElementById('info-modal-content');
    if (!modal || !content) return;

    content.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3>Student Account</h3>
            <button type="button" class="close-drawer-btn" onclick="closeInfoModal()">✕</button>
        </div>
        <p>Manage your student demo session, fulfillment mode, and eco preferences.</p>
        <div class="faq-step">
            <strong>🛵 Current Mode</strong>
            Fulfillment: <strong>${orderMode === 'delivery' ? 'Campus Delivery (' + deliverySpot + ')' : 'Self Pickup (' + currentCourt + ')'}</strong>
        </div>
        <div class="faq-step">
            <strong>🌱 Eco Impact</strong>
            Eco Container Pledge: <strong>${ecoPledge ? 'Active (-RM 0.50 per order)' : 'Not active yet'}</strong>
        </div>
        <div class="faq-step">
            <strong>🧾 Total Campus Orders</strong>
            You have placed <strong>${getMyOrders().length}</strong> order(s) and saved <strong>${favorites.length}</strong> favorite meal(s).
        </div>
        <div style="display:flex; justify-content:space-between; margin-top:16px;">
            <button type="button" class="btn-outline" onclick="localStorage.clear(); location.reload();">Reset demo data</button>
            <button type="button" class="banner-cta" onclick="closeInfoModal()">Done</button>
        </div>
    `;
    modal.classList.add('open');
}

function closeInfoModal() {
    const modal = document.getElementById('info-modal');
    if (modal) modal.classList.remove('open');
}

/* ==========================================================
   UTEM MAIN CAMPUS INTERACTIVE CAFE MAP LOGIC
   ========================================================== */
const UTEM_CAFES = {
    'kdk': {
        id: 'kdk',
        name: 'Cafe Abang Mirul Gemok',
        courtName: 'Cafe Abang Mirul Gemok',
        location: 'Kompleks Dewan Kuliah (KDK), Level G',
        hours: '7:30 AM – 6:30 PM',
        walk: '1–3 mins from KDK lecture halls',
        stallsCount: '2 Verified Vendors',
        delivery: 'From RM 1.00 (Slower · Normal · Fast)',
        status: 'OPEN NOW · CENTRAL ACADEMIC HUB',
        category: 'academic',
        satQuery: 'Kompleks Dewan Kuliah UTeM Melaka',
        stalls: ['Cafe Abang Mirul Gemok', 'LAPAU LAB', 'Local Wok & Rice', 'Western & Pasta', 'Campus Drinks'],
        signature: 'Nasi Ayam Gepuk Sambal Gesek, Char Kuey Teow & Pasta'
    },
    'satria': {
        id: 'satria',
        name: 'Kafeteria Kolej Kediaman Satria',
        courtName: 'Kafeteria Kolej Satria',
        location: 'Kolej Satria (Near Blok Tuah & Lekir)',
        hours: '7:00 AM – 11:30 PM',
        walk: '5–8 mins walk (Hostel Zone)',
        stallsCount: '8 Stalls & Supper Kiosks',
        delivery: 'Direct Delivery to Satria Blocks',
        status: 'OPEN NOW · RESIDENTIAL & SUPPER',
        category: 'hostel',
        satQuery: 'Kolej Kediaman Satria UTeM Melaka',
        stalls: ['Satria Corner', 'Roti Canai Terbang', 'Mee Celup Pantai Timur', 'Nasi Lemak Kukus Daun Pisang', 'Western Delight', 'Aiskrim & Waffle House'],
        signature: 'Roti Canai Garing Telur Goyang & Nasi Lemak Sambal Sotong'
    },
    'lestari': {
        id: 'lestari',
        name: 'Kafeteria Kolej Kediaman Lestari',
        courtName: 'Kafeteria Kolej Lestari',
        location: 'Kolej Lestari (Near Blok Kasturi)',
        hours: '7:30 AM – 11:00 PM',
        walk: '6–9 mins walk (East Campus)',
        stallsCount: '7 Stalls Available',
        delivery: 'Direct Delivery to Lestari Blocks',
        status: 'OPEN NOW · RESIDENTIAL CAFE',
        category: 'hostel',
        satQuery: 'Kolej Kediaman Lestari UTeM Melaka',
        stalls: ['Lestari Grill & Burgers', 'Nasi Kandar Pelita UTeM', 'Soto & Bakso Melaka', 'Ayam Penyet Mas', 'Fresh Fruit Juice Hub'],
        signature: 'Double Crispy Cheese Melt Burger & Jus Mangga Susu'
    },
    'aljazari': {
        id: 'aljazari',
        name: 'Kafeteria Kolej Al-Jazari (FTMK)',
        courtName: 'Kafeteria Al-Jazari (FTMK)',
        location: 'Al-Jazari Complex, Opposite FTMK Faculty',
        hours: '8:00 AM – 10:30 PM',
        walk: '2 mins from FTMK Labs',
        stallsCount: '5 Stalls Open',
        delivery: 'Direct Delivery to FTMK / Al-Jazari',
        status: 'OPEN NOW · TECH & COMPUTING HUB',
        category: 'hostel',
        satQuery: 'Kolej Kediaman Al-Jazari UTeM Melaka',
        stalls: ['FTMK Code & Coffee', 'Dapur Kampung Al-Jazari', 'Noodle Station', 'Dim Sum & Pau Kukus', 'Teh Tarik Madu'],
        signature: 'Nasi Goreng Kampung Cili Padi & Kopi Ais Kaw'
    },
    'library': {
        id: 'library',
        name: 'Cafe Perpustakaan Laman Hikmah',
        courtName: 'Cafe Laman Hikmah',
        location: 'Ground Foyer, Perpustakaan Laman Hikmah',
        hours: '8:30 AM – 7:00 PM',
        walk: '2 mins from Main Lake & Library',
        stallsCount: 'Boutique Coffee & Bakery',
        delivery: 'Supported (Pickup recommended)',
        status: 'OPEN NOW · QUIET STUDY ZONE',
        category: 'study',
        satQuery: 'Perpustakaan Laman Hikmah UTeM Melaka',
        stalls: ['Laman Brew Coffee', 'Hikmah Pastries & Sandwiches', 'Uji Matcha Bar', 'Salad & Wrap Express'],
        signature: 'Oat Milk Dirty Matcha Latte & Fresh Croissant Sandwiches'
    },
    'hepa': {
        id: 'hepa',
        name: 'Kafeteria Kompleks Mahasiswa (HEPA)',
        courtName: 'Kafeteria Mahasiswa HEPA',
        location: 'Bangunan Hal Ehwal Pelajar / Canselori Lakefront',
        hours: '8:00 AM – 5:30 PM',
        walk: '4 mins from Dewan Canselor',
        stallsCount: '6 Stalls Open',
        delivery: 'Supported to Canselori & Lake Zone',
        status: 'OPEN NOW · STUDENT CENTER',
        category: 'academic',
        satQuery: 'Kompleks Mahasiswa UTeM Melaka',
        stalls: ['Nasi Bajet Siswa', 'Ayam Berempah Madu', 'Warung Laksa & Mee Kari', 'Air Buah Potong'],
        signature: 'Nasi Berlauk Bajet Pelajar (RM 5.00 Value Meal)'
    },
    'fke': {
        id: 'fke',
        name: 'Kafeteria Kompleks Kejuruteraan',
        courtName: 'Cafe Fakulti Kejuruteraan',
        location: 'Engineering Quadrangle (FKE / FKM / FKEKK)',
        hours: '8:00 AM – 5:30 PM',
        walk: '2 mins from Engineering Labs & Workshops',
        stallsCount: '5 Stalls Open',
        delivery: 'Supported to Engineering Complex',
        status: 'OPEN NOW · ENGINEERING HUB',
        category: 'academic',
        satQuery: 'Fakulti Kejuruteraan Elektrik UTeM Melaka',
        stalls: ['Engineer Bite Station', 'Selera Pantai Timur', 'Nasi Kerabu Daging Bakar', 'Waffle & Smoothies'],
        signature: 'Nasi Kerabu Golok Daging Bakar & Ais Lemon Tea'
    },
    'zus': {
        id: 'zus',
        name: 'ZUS Coffee Durian Tunggal',
        courtName: 'ZUS Coffee Durian Tunggal',
        location: 'Pekan Durian Tunggal · Near UTeM Main Gate',
        hours: '8:00 AM – 10:00 PM',
        walk: '5 mins ride from UTeM Main Gate',
        stallsCount: 'Specialty Coffee & Pastries',
        delivery: 'Distance-based Runner Delivery',
        status: 'OPEN NOW · DURIAN TUNGGAL',
        category: 'study',
        satQuery: 'ZUS Coffee Durian Tunggal Melaka',
        stalls: ['ZUS Espresso Bar', 'Non-Coffee & Matcha', 'Fresh Pastries & Bakes'],
        signature: 'Iced Spanish Latté, CEO Latté & Butter Croissant'
    },
    'mcd': {
        id: 'mcd',
        name: "McDonald's Taman Buaya DT",
        courtName: "McDonald's Taman Buaya DT",
        location: 'Taman Buaya, Ayer Keroh · Drive-Thru',
        hours: '24 Hours (Drive-Thru & Delivery)',
        walk: '10 mins ride from UTeM Kampus Induk',
        stallsCount: 'Burgers, Ayam Goreng & Desserts',
        delivery: 'Distance-based Runner Delivery',
        status: 'OPEN 24 HOURS · AYER KEROH DT',
        category: 'academic',
        satQuery: "McDonald's Taman Buaya DT Ayer Keroh Melaka",
        stalls: ['Burgers & Classics', 'Ayam Goreng McD', 'Local Favs (Nasi Lemak & Bubur)', 'McCafe & Desserts'],
        signature: 'Spicy Chicken McDeluxe, Ayam Goreng McD & Oreo McFlurry'
    }
};

let activeSelectedMapCafe = 'kdk';

function selectMapCafe(cafeKey) {
    const cafe = UTEM_CAFES[cafeKey];
    if (!cafe) return;
    activeSelectedMapCafe = cafeKey;

    // 1. Highlight map pin in SVG
    document.querySelectorAll('.map-pin').forEach(pin => pin.classList.remove('active'));
    const activePin = document.getElementById(`pin-${cafeKey}`);
    if (activePin) activePin.classList.add('active');

    // 2. Highlight quick selector pill
    document.querySelectorAll('.cafe-quick-pill').forEach(pill => pill.classList.remove('active'));
    const allPills = document.querySelectorAll('.cafe-quick-pill');
    const keyIndexMap = { 'kdk': 0, 'satria': 1, 'lestari': 2, 'aljazari': 3, 'library': 4, 'hepa': 5, 'fke': 6, 'zus': 7, 'mcd': 8 };
    if (allPills[keyIndexMap[cafeKey]]) {
        allPills[keyIndexMap[cafeKey]].classList.add('active');
    }

    // 3. Update Google Satellite Map iframe to zoom into this cafe
    const satFrame = document.getElementById('gmaps-satellite-frame');
    if (satFrame && cafe.satQuery) {
        satFrame.src = `https://maps.google.com/maps?q=${encodeURIComponent(cafe.satQuery)}&t=k&z=18&ie=UTF8&iwloc=&output=embed`;
    }
    const satLabel = document.getElementById('satellite-status-label');
    if (satLabel) {
        satLabel.textContent = `Google Satellite · ${cafe.name} (${cafe.location})`;
    }

    // 4. Update right-side detail card
    const titleEl = document.getElementById('map-cafe-title');
    const locEl = document.getElementById('map-cafe-loc');
    const hoursEl = document.getElementById('map-cafe-hours');
    const walkEl = document.getElementById('map-cafe-walk');
    const stallsCountEl = document.getElementById('map-cafe-stalls-count');
    const deliveryEl = document.getElementById('map-cafe-delivery');
    const statusTextEl = document.getElementById('map-status-text');
    const stallsListEl = document.getElementById('map-cafe-stalls-list');
    const dishEl = document.getElementById('map-cafe-dish-name');

    if (titleEl) titleEl.textContent = cafe.name;
    if (locEl) locEl.textContent = cafe.location;
    if (hoursEl) hoursEl.textContent = cafe.hours;
    if (walkEl) walkEl.textContent = cafe.walk;
    if (stallsCountEl) stallsCountEl.textContent = cafe.stallsCount;
    if (deliveryEl) {
        const q = calculateDeliveryQuote(cafe.courtName || cafe.name, deliverySpot || 'FTMK', 'normal');
        deliveryEl.textContent = `Slower RM ${q.slowerFee.toFixed(2)} · Normal RM ${q.normalFee.toFixed(2)} · Fast RM ${q.fastFee.toFixed(2)}`;
    }
    if (statusTextEl) statusTextEl.textContent = cafe.status;
    if (dishEl) dishEl.textContent = cafe.signature;

    if (stallsListEl) {
        stallsListEl.innerHTML = cafe.stalls.map(st => `<span class="stall-chip">${st}</span>`).join('');
    }
}

function switchMapMode(mode) {
    const satCont = document.getElementById('map-satellite-container');
    const schCont = document.getElementById('map-schematic-container');
    const btnSat = document.getElementById('btn-mode-satellite');
    const btnSch = document.getElementById('btn-mode-schematic');

    if (mode === 'satellite') {
        if (satCont) satCont.style.display = 'block';
        if (schCont) schCont.style.display = 'none';
        if (btnSat) btnSat.classList.add('active');
        if (btnSch) btnSch.classList.remove('active');
    } else {
        if (satCont) satCont.style.display = 'none';
        if (schCont) schCont.style.display = 'block';
        if (btnSat) btnSat.classList.remove('active');
        if (btnSch) btnSch.classList.add('active');
    }
}

function filterMapCategory(cat, btn) {
    document.querySelectorAll('.map-filter-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    const pins = document.querySelectorAll('.map-pin');
    pins.forEach(pin => {
        const pinCat = pin.getAttribute('data-category');
        if (cat === 'all' || pinCat === cat) {
            pin.style.display = '';
            pin.style.opacity = '1';
            pin.style.pointerEvents = 'auto';
        } else {
            pin.style.opacity = '0.2';
            pin.style.pointerEvents = 'none';
        }
    });

    // Auto-select first matching pin
    for (const key of Object.keys(UTEM_CAFES)) {
        if (cat === 'all' || UTEM_CAFES[key].category === cat) {
            selectMapCafe(key);
            break;
        }
    }
}

function confirmMapCafeCourt() {
    const cafe = UTEM_CAFES[activeSelectedMapCafe];
    if (!cafe) return;

    currentCourt = cafe.courtName;
    saveState();
    updateLocationHeader();

    if (activeSelectedMapCafe === 'zus') {
        selectStallFilter('ZUS Coffee Durian Tunggal');
    }

    showToast(`Active cafe set to ${cafe.courtName}`, null);
    scrollToMenu();
}

function scrollToMenu() {
    const menuEl = document.getElementById('menu-controls') || document.getElementById('category-pills');
    if (menuEl) {
        menuEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function renderTrendingPicks() {
    const strip = document.getElementById('trending-picks-grid');
    if (!strip || !Array.isArray(MEALS) || !MEALS.length) return;
    const picks = [...MEALS]
        .filter(m => m.available !== false && m.imageUrl)
        .sort((a, b) => (b.rating - a.rating) || ((b.reviewCount || 0) - (a.reviewCount || 0)))
        .slice(0, 4);
    if (!picks.length) {
        const sec = document.getElementById('trending-picks-section');
        if (sec) sec.style.display = 'none';
        return;
    }
    strip.innerHTML = picks.map(m => `
        <div onclick="openMealModal('${m.id}')" style="background:#fffdf9; border:1px solid #e4dccb; border-radius:12px; padding:10px; display:flex; align-items:center; gap:11px; cursor:pointer; transition:border-color 0.15s, transform 0.15s;" onmouseover="this.style.borderColor='#c6a052'; this.style.transform='translateY(-2px)'" onmouseout="this.style.borderColor='#e4dccb'; this.style.transform='none'">
            <img src="${m.imageUrl}" alt="${m.title}" style="width:54px; height:54px; border-radius:10px; object-fit:cover; flex-shrink:0; border:1px solid #ece4d3;">
            <div style="min-width:0; flex:1;">
                <div style="font-size:12.5px; font-weight:700; color:#181b18; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${m.title}</div>
                <div style="font-size:11px; color:#7a7365; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${String(m.stall || '').split('·')[0].trim()} · ★ ${m.rating.toFixed(1)}</div>
                <div style="display:flex; align-items:center; justify-content:space-between; margin-top:4px;">
                    <strong style="font-size:13px; color:#1e462c;">RM ${m.price.toFixed(2)}</strong>
                    <button type="button" onclick="addToBag('${m.id}', event)" style="background:#1e462c; color:#f4dfab; border:none; border-radius:6px; padding:3px 9px; font-size:11px; font-weight:600; cursor:pointer;">+ Add</button>
                </div>
            </div>
        </div>
    `).join('');
}

// Initial Run on load
document.addEventListener('DOMContentLoaded', () => {
    const spotSelect = document.getElementById('delivery-spot-select');
    const noteInput = document.getElementById('delivery-note-input');
    if (spotSelect) {
        spotSelect.value = deliverySpot;
        if (!spotSelect.value && spotSelect.options.length > 0) {
            spotSelect.selectedIndex = 0;
            deliverySpot = spotSelect.value;
        }
    }
    if (noteInput) noteInput.value = deliveryNote;

    setOrderMode(orderMode, true);
    updateEcoUI();
    updateBadges();

    if (document.getElementById('products-grid')) {
        renderTrendingPicks();
        renderProducts();
    }
    if (document.getElementById('orders-container')) {
        renderOrders();
        syncMyOrdersFromServer();
        // Live 10-second status polling so students watch progress update without refreshing
        setInterval(() => {
            syncMyOrdersFromServer();
            loadReviewEligibility();
        }, 10000);
    }
    if (document.getElementById('favorites-grid')) {
        renderFavorites();
    }
    updateCustomerGpsUI();
    initCampusMapNavHighlight();
    loadReviewEligibility();
});

// ==========================================================
// LIVE RIDER GPS TRACKING MODAL (Leaflet + OpenStreetMap)
// ==========================================================
let liveTrackMap = null;
let liveTrackOrderCode = '';
let liveTrackTimer = null;
let liveTrackMarkers = { origin: null, dest: null, rider: null, route: null };

function openLiveTrackModal(orderCode) {
    const modal = document.getElementById('live-track-modal');
    if (!modal) return;
    liveTrackOrderCode = orderCode;
    document.getElementById('track-modal-title').textContent = 'Live Tracking · #' + orderCode;
    document.getElementById('track-modal-sub').textContent = 'Loading live GPS coordinates...';
    modal.classList.add('open');

    setTimeout(() => {
        if (typeof L !== 'undefined' && !liveTrackMap) {
            liveTrackMap = L.map('live-track-map', { zoomControl: true }).setView([2.3138, 102.3210], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(liveTrackMap);
        } else if (liveTrackMap) {
            liveTrackMap.invalidateSize();
        }
        refreshLiveTrackNow();
    }, 80);

    if (liveTrackTimer) clearInterval(liveTrackTimer);
    liveTrackTimer = setInterval(refreshLiveTrackNow, 4000);
}

function closeLiveTrackModal() {
    const modal = document.getElementById('live-track-modal');
    if (modal) modal.classList.remove('open');
    if (liveTrackTimer) {
        clearInterval(liveTrackTimer);
        liveTrackTimer = null;
    }
}

async function refreshLiveTrackNow() {
    if (!liveTrackOrderCode) return;
    try {
        const res = await fetch('api_rider.php?action=track_order&order_code=' + encodeURIComponent(liveTrackOrderCode) + '&_=' + Date.now());
        const data = await res.json();
        if (!data || !data.success) return;

        const pill = document.getElementById('track-live-pill');
        const sub = document.getElementById('track-modal-sub');
        const rName = document.getElementById('track-rider-name');
        const rPlate = document.getElementById('track-rider-plate');
        const remEl = document.getElementById('track-rem-km');
        const etaEl = document.getElementById('track-eta-mins');
        const updEl = document.getElementById('track-updated-at');

        if (rName) rName.textContent = data.rider_name || 'Campus Runner';
        if (rPlate) rPlate.textContent = data.vehicle_plate || 'UTeM Runner';
        if (remEl) remEl.textContent = data.status === 'completed' ? 'Arrived' : (Number(data.remaining_km || 0).toFixed(2) + ' km');
        if (etaEl) etaEl.textContent = data.status === 'completed' ? 'Delivered' : (`~${data.eta_mins || 4} mins`);

        if (pill) {
            if (data.status === 'delivering') {
                pill.textContent = data.gps_source === 'live_gps' ? 'LIVE RIDER GPS' : 'OUT FOR DELIVERY';
                pill.style.background = '#edf3ea';
                pill.style.color = '#1e462c';
            } else if (data.status === 'completed') {
                pill.textContent = 'DELIVERED';
                pill.style.background = '#e8f4e6';
                pill.style.color = '#1e462c';
            } else {
                pill.textContent = 'AT STALL · PREPARING';
                pill.style.background = '#fdf6e7';
                pill.style.color = '#8c6a27';
            }
        }
        if (sub) {
            sub.textContent = `${data.stall_name} → ${data.delivery_spot}${data.customer_has_gps ? ' (Customer GPS Pin)' : ''}`;
        }
        if (updEl) {
            updEl.textContent = `Last updated: ${data.updated_at || 'Just now'} · Auto-refreshing every 4s`;
        }

        if (liveTrackMap && typeof L !== 'undefined') {
            const origLL = [data.origin.lat, data.origin.lng];
            const destLL = [data.destination.lat, data.destination.lng];
            const riderLL = [data.rider.lat, data.rider.lng];

            const makePin = (bg, label) => L.divIcon({
                className: 'uf-map-pin-wrap',
                html: `<div style="background:${bg}; color:#fff; font-family:'DM Sans',sans-serif; font-size:11px; font-weight:700; padding:4px 9px; border-radius:999px; border:2px solid #fff; box-shadow:0 4px 12px rgba(0,0,0,0.28); white-space:nowrap;">${label}</div>`,
                iconSize: [80, 26],
                iconAnchor: [40, 13]
            });

            if (!liveTrackMarkers.origin) {
                liveTrackMarkers.origin = L.marker(origLL, { icon: makePin('#8c6a27', 'Stall') }).addTo(liveTrackMap);
            } else {
                liveTrackMarkers.origin.setLatLng(origLL);
            }
            if (!liveTrackMarkers.dest) {
                liveTrackMarkers.dest = L.marker(destLL, { icon: makePin('#112a1a', 'You') }).addTo(liveTrackMap);
            } else {
                liveTrackMarkers.dest.setLatLng(destLL);
            }
            if (!liveTrackMarkers.rider) {
                liveTrackMarkers.rider = L.marker(riderLL, { icon: makePin('#1e462c', '🛵 Rider') }).addTo(liveTrackMap);
            } else {
                liveTrackMarkers.rider.setLatLng(riderLL);
            }

            if (liveTrackMarkers.route) {
                liveTrackMarkers.route.setLatLngs([origLL, riderLL, destLL]);
            } else {
                liveTrackMarkers.route = L.polyline([origLL, riderLL, destLL], {
                    color: '#1e462c',
                    weight: 3.5,
                    opacity: 0.8,
                    dashArray: '7, 7'
                }).addTo(liveTrackMap);
                liveTrackMap.fitBounds(L.latLngBounds([origLL, destLL, riderLL]).pad(0.28));
            }
        }
    } catch (e) {}
}

function initCampusMapNavHighlight() {
    const browseNav = document.getElementById('nav-browse-food');
    const mapNav = document.getElementById('nav-campus-map');
    const mapSection = document.getElementById('campus-map-section');
    if (!browseNav || !mapNav || !mapSection) return;

    const setMapActive = (isMap) => {
        if (isMap) {
            browseNav.classList.remove('active');
            mapNav.classList.add('active');
        } else {
            mapNav.classList.remove('active');
            browseNav.classList.add('active');
        }
    };

    const syncFromHash = () => {
        setMapActive(window.location.hash === '#campus-map-section');
    };

    // Initial highlight if user arrived via index.php#campus-map-section
    syncFromHash();
    window.addEventListener('hashchange', syncFromHash);

    mapNav.addEventListener('click', (e) => {
        e.preventDefault();
        setMapActive(true);
        if (window.location.hash !== '#campus-map-section') {
            history.pushState(null, '', '#campus-map-section');
        }
        mapSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    browseNav.addEventListener('click', (e) => {
        e.preventDefault();
        setMapActive(false);
        if (window.location.hash) {
            history.pushState(null, '', 'index.php');
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Also keep sidebar highlight synced when scrolling to/from Campus Map
    if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && entry.intersectionRatio >= 0.35) {
                    setMapActive(true);
                } else if (!entry.isIntersecting && window.scrollY < mapSection.offsetTop - 120) {
                    setMapActive(false);
                }
            });
        }, { threshold: [0, 0.35] });
        obs.observe(mapSection);
    }
}
