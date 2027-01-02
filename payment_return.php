<?php
require_once __DIR__ . '/auth_guard.php';
unifood_require_auth();

$sessionId = trim((string)($_GET['session_id'] ?? ''));
$cancelled = !empty($_GET['cancelled']);
$role = strtolower(trim((string)($_SESSION['role'] ?? 'student')));
$returnTarget = 'index.php';
if (strpos($role, 'admin') !== false) {
    $returnTarget = 'admin.php';
} elseif (strpos($role, 'seller') !== false || strpos($role, 'vendor') !== false) {
    $returnTarget = 'vendor.php';
} elseif (strpos($role, 'rider') !== false || strpos($role, 'runner') !== false) {
    $returnTarget = 'rider.php';
}

$bootPayload = json_encode([
    'sessionId'    => $sessionId,
    'cancelled'    => $cancelled,
    'returnTarget' => $returnTarget,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Status | UniFood UTeM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "DM Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: radial-gradient(circle at 50% 35%, #2d6641 0%, #1e462c 52%, #112a1a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: #181b18;
        }
        .pay-card {
            width: 100%;
            max-width: 470px;
            background: #fffdf9;
            border: 1px solid rgba(198, 160, 82, 0.35);
            border-radius: 20px;
            padding: 32px 28px;
            box-shadow: 0 28px 70px rgba(8, 22, 13, 0.38);
            text-align: center;
        }
        .pay-icon {
            width: 62px;
            height: 62px;
            border-radius: 50%;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #edf3ea;
            color: #1e462c;
        }
        .pay-icon.err {
            background: #fef3f2;
            color: #b42318;
        }
        .pay-icon.warn {
            background: #fdf6e7;
            color: #8c6a27;
        }
        .pay-title {
            margin: 0 0 8px;
            font-size: 22px;
            font-weight: 700;
            color: #1e462c;
            letter-spacing: -0.3px;
        }
        .pay-sub {
            margin: 0 0 22px;
            font-size: 13.5px;
            color: #5f6961;
            line-height: 1.55;
        }
        .pay-summary {
            background: #f8f6f0;
            border: 1px solid #e6dfd0;
            border-radius: 14px;
            padding: 16px 18px;
            text-align: left;
            margin-bottom: 22px;
            display: none;
        }
        .pay-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 7px 0;
            font-size: 13px;
            border-bottom: 1px solid #ebe6da;
        }
        .pay-row:last-child { border-bottom: none; }
        .pay-row span:first-child { color: #677068; }
        .pay-row span:last-child { font-weight: 700; color: #181b18; text-align: right; word-break: break-all; }
        .pay-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 13px 18px;
            border-radius: 11px;
            border: none;
            background: #1e462c;
            color: #fbf8f0;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.16s ease;
        }
        .pay-btn:hover { background: #163622; }
        .spinner {
            width: 26px;
            height: 26px;
            border: 3px solid rgba(30, 70, 44, 0.2);
            border-top-color: #1e462c;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="pay-card">
        <div class="pay-icon" id="pay-icon">
            <div class="spinner"></div>
        </div>
        <h1 class="pay-title" id="pay-title">Verifying bank payment...</h1>
        <p class="pay-sub" id="pay-sub">Please wait a moment while UniFood confirms your transaction securely with Stripe Malaysia.</p>

        <div class="pay-summary" id="pay-summary">
            <div class="pay-row"><span>Amount Credited</span><span id="sum-amount">RM 0.00</span></div>
            <div class="pay-row"><span>Payment Method</span><span id="sum-method">-</span></div>
            <div class="pay-row"><span>New E-Wallet Balance</span><span id="sum-balance" style="color:#1e462c;">RM 0.00</span></div>
            <div class="pay-row"><span>Reference ID</span><span id="sum-ref" style="font-size:11.5px; font-weight:600;">-</span></div>
        </div>

        <a class="pay-btn" id="pay-return-btn" href="<?= htmlspecialchars($returnTarget, ENT_QUOTES, 'UTF-8') ?>">
            Return to UniFood
        </a>
    </div>

    <script type="application/json" id="pay-boot-data"><?= $bootPayload ?></script>
    <script>
        (async function () {
            const bootEl = document.getElementById('pay-boot-data');
            const boot = bootEl ? JSON.parse(bootEl.textContent) : {};
            const iconEl = document.getElementById('pay-icon');
            const titleEl = document.getElementById('pay-title');
            const subEl = document.getElementById('pay-sub');
            const sumEl = document.getElementById('pay-summary');

            const okSvg = '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
            const warnSvg = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';

            if (boot.cancelled || !boot.sessionId) {
                iconEl.className = 'pay-icon warn';
                iconEl.innerHTML = warnSvg;
                titleEl.textContent = 'Payment Cancelled';
                subEl.textContent = 'No amount was charged to your bank or card. You can retry top-up anytime from your UniFood E-Wallet.';
                return;
            }

            try {
                const res = await fetch('api_stripe.php?action=verify_session&session_id=' + encodeURIComponent(boot.sessionId));
                const data = await res.json();
                if (data && data.success) {
                    iconEl.className = 'pay-icon';
                    iconEl.innerHTML = okSvg;
                    const modeNote = data.mode === 'test' ? ' (Stripe Test Mode)' : '';
                    titleEl.textContent = 'E-Wallet Top-Up Successful';
                    subEl.textContent = (data.already_credited
                        ? 'This payment was already verified and credited to your UniFood E-Wallet.'
                        : 'Your online banking payment has been verified and credited to your UniFood E-Wallet.') + modeNote;

                    document.getElementById('sum-amount').textContent = '+RM ' + Number(data.amount_rm || 0).toFixed(2);
                    document.getElementById('sum-method').textContent = data.payment_method_label || 'Stripe FPX / Card';
                    document.getElementById('sum-balance').textContent = 'RM ' + Number(data.balance || 0).toFixed(2);
                    document.getElementById('sum-ref').textContent = data.payment_intent_id || data.session_id || '-';
                    sumEl.style.display = 'block';
                } else {
                    iconEl.className = 'pay-icon err';
                    iconEl.innerHTML = warnSvg;
                    titleEl.textContent = data && data.pending ? 'Payment Processing' : 'Verification Failed';
                    subEl.textContent = (data && data.error) ? data.error : 'Unable to confirm payment status. Please check your E-Wallet in a moment.';
                }
            } catch (e) {
                iconEl.className = 'pay-icon err';
                iconEl.innerHTML = warnSvg;
                titleEl.textContent = 'Connection Error';
                subEl.textContent = 'Could not reach the verification server. If your bank was charged, Stripe webhook will credit your wallet automatically.';
            }
        })();
    </script>
</body>
</html>
