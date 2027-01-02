<?php
require_once __DIR__ . '/auth_guard.php';
unifood_send_security_headers(false);
unifood_start_session();

if (unifood_is_authenticated() && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . unifood_default_portal_for_role((string)($_SESSION['role'] ?? 'student')));
    exit;
}

$error = '';
$successNotice = '';
if (($_GET['auth'] ?? '') === 'required') {
    $error = 'Please sign in to access UniFood.';
}
$oldEmail = '';
$authTab = ($_POST['action'] ?? ($_GET['tab'] ?? 'login')) === 'register' ? 'register' : 'login';
if (!empty($_SESSION['pending_registration']) && !in_array(($_POST['action'] ?? ''), ['login', 'guest'], true)) {
    $authTab = 'verify';
}
$regRole = $_POST['reg_role'] ?? ($_SESSION['pending_registration']['role'] ?? 'student');
$regName = trim($_POST['reg_name'] ?? ($_SESSION['pending_registration']['name'] ?? ''));
$regEmail = trim($_POST['reg_email'] ?? ($_SESSION['pending_registration']['email'] ?? ''));
$regPhone = trim($_POST['reg_phone'] ?? ($_SESSION['pending_registration']['phone'] ?? ''));
$regStallName = trim($_POST['reg_stall_name'] ?? ($_SESSION['pending_registration']['stall_name'] ?? ''));
$regCampusLocation = trim($_POST['reg_campus_location'] ?? ($_SESSION['pending_registration']['campus_location'] ?? 'Main Campus'));
$regVehicleType = trim($_POST['reg_vehicle_type'] ?? ($_SESSION['pending_registration']['vehicle_type'] ?? 'Motorcycle'));
$regVehiclePlate = trim($_POST['reg_vehicle_plate'] ?? ($_SESSION['pending_registration']['vehicle_plate'] ?? ''));

function sendSmtpEmailDirect(string $host, int $port, string $user, string $pass, string $fromEmail, string $fromName, string $toEmail, string $subject, string $htmlBody): bool {
    $errno = 0;
    $errstr = '';
    $transport = ($port === 465) ? "ssl://$host" : "tcp://$host";
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ]
    ]);
    $fp = @stream_socket_client("$transport:$port", $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
    if (!$fp) {
        return false;
    }
    stream_set_timeout($fp, 10);

    $readResp = function() use ($fp): string {
        $data = '';
        while ($line = fgets($fp, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $sendCmd = function(string $cmd) use ($fp, $readResp): string {
        fwrite($fp, $cmd . "\r\n");
        return $readResp();
    };

    $readResp(); // greeting
    $sendCmd("EHLO localhost");

    if ($port === 587) {
        $tlsResp = $sendCmd("STARTTLS");
        if (strpos($tlsResp, '220') !== 0) {
            fclose($fp);
            return false;
        }
        $tlsMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
            $tlsMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        }
        if (!@stream_socket_enable_crypto($fp, true, $tlsMethod)) {
            fclose($fp);
            return false;
        }
        $sendCmd("EHLO localhost");
    }

    if ($user !== '' && $pass !== '') {
        $sendCmd("AUTH LOGIN");
        $sendCmd(base64_encode($user));
        $authResp = $sendCmd(base64_encode(str_replace(' ', '', $pass)));
        if (strpos($authResp, '235') !== 0) {
            fclose($fp);
            return false;
        }
    }

    $actualFrom = ($user !== '' && strpos($user, '@') !== false) ? $user : $fromEmail;
    $sendCmd("MAIL FROM:<$actualFrom>");
    $rcptResp = $sendCmd("RCPT TO:<$toEmail>");
    if (strpos($rcptResp, '250') !== 0 && strpos($rcptResp, '251') !== 0) {
        fclose($fp);
        return false;
    }

    $sendCmd("DATA");
    $headers  = "Date: " . date('r') . "\r\n";
    $headers .= "To: <$toEmail>\r\n";
    $headers .= "From: $fromName <$actualFrom>\r\n";
    $headers .= "Subject: $subject\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";

    $dataResp = $sendCmd($headers . $htmlBody . "\r\n.");
    $sendCmd("QUIT");
    fclose($fp);

    return strpos($dataResp, '250') === 0;
}

function ensureLaragonMailpitRunning(): void {
    $fp = @fsockopen('127.0.0.1', 1025, $errno, $errstr, 0.3);
    if ($fp) {
        fclose($fp);
        return;
    }
    $mailpitExe = 'C:/laragon/bin/mailpit/1.22.3/mailpit.exe';
    if (is_file($mailpitExe)) {
        @pclose(@popen('start /B "" "' . $mailpitExe . '"', 'r'));
        usleep(250000);
    }
}

function sendUniFoodVerificationEmail(string $toEmail, string $toName, string $otpCode, string $roleNorm): bool {
    $roleLabel = $roleNorm === 'seller' ? 'Stall Vendor / Seller' : ($roleNorm === 'rider' ? 'Campus Runner / Rider' : 'Customer / Student');
    $subject = "UniFood Verification Code: $otpCode";
    $htmlBody = "
    <!doctype html>
    <html>
    <head><meta charset='utf-8'><title>$subject</title></head>
    <body style='font-family: DM Sans, -apple-system, Arial, sans-serif; background:#f5f1e8; padding:24px; color:#181b18;'>
        <div style='max-width:480px; margin:0 auto; background:#ffffff; border-radius:18px; border:1px solid #dce5d8; overflow:hidden; box-shadow:0 8px 24px rgba(0,0,0,0.06);'>
            <div style='background:#1e462c; color:#ffffff; padding:20px 24px;'>
                <div style='font-size:11px; font-weight:800; color:#cbe896; letter-spacing:1px; text-transform:uppercase;'>UNIFOOD CAMPUS DINING</div>
                <h2 style='margin:6px 0 0; font-size:20px;'>Verify Your Email Address</h2>
            </div>
            <div style='padding:24px;'>
                <p style='margin:0 0 12px; font-size:14px;'>Hi <strong>" . htmlspecialchars($toName, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p style='margin:0 0 18px; font-size:13.5px; color:#4a5a4d; line-height:1.5;'>
                    Thank you for registering as a <strong>$roleLabel</strong> on UniFood. Please key in the 6-digit verification code below to verify and activate your account:
                </p>
                <div style='background:#eef5e8; border:2px dashed #2b6a3e; border-radius:14px; padding:18px; text-align:center; margin-bottom:18px;'>
                    <div style='font-size:11px; font-weight:800; color:#2b6a3e; letter-spacing:1px; text-transform:uppercase; margin-bottom:6px;'>YOUR VERIFICATION CODE</div>
                    <div style='font-size:32px; font-weight:800; letter-spacing:8px; color:#1e462c;'>$otpCode</div>
                </div>
                <p style='margin:0; font-size:12px; color:#78867a;'>This code is valid for 10 minutes. If you did not request this code, you can safely ignore this email.</p>
            </div>
        </div>
    </body>
    </html>";

    // Save local copy so Laragon / local testing can also view the exact email delivered
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }
    @file_put_contents($uploadDir . '/last_verification_email.html', $htmlBody);

    // 1. Check if real external SMTP (e.g. Gmail App Password) is configured in mail_config.php
    $cfgFile = __DIR__ . '/mail_config.php';
    $cfg = is_file($cfgFile) ? (include $cfgFile) : [];
    $smtpUser = trim($cfg['smtp_user'] ?? '');
    $smtpPass = trim($cfg['smtp_pass'] ?? '');
    $fromEmail = $cfg['from_email'] ?? 'rayyan.anuar@gmail.com';
    $fromName  = $cfg['from_name'] ?? 'UniFood Campus Verification';

    $sentExternal = false;
    if ($smtpUser !== '' && $smtpPass !== '') {
        $smtpHost = $cfg['smtp_host'] ?? 'smtp.gmail.com';
        $smtpPort = (int)($cfg['smtp_port'] ?? 587);
        $sentExternal = sendSmtpEmailDirect($smtpHost, $smtpPort, $smtpUser, $smtpPass, $fromEmail, $fromName, $toEmail, $subject, $htmlBody);
    }

    // 2. Also deliver to Laragon's local Mailpit Webmail server (http://localhost:8025)
    ensureLaragonMailpitRunning();
    sendSmtpEmailDirect('127.0.0.1', 1025, '', '', $fromEmail, $fromName, $toEmail, $subject, $htmlBody);

    return $sentExternal;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'save_smtp_pass') {
        $appPass = trim($_POST['gmail_app_password'] ?? '');
        $cfgPath = __DIR__ . '/mail_config.php';
        $newCfg = "<?php\nreturn [\n"
            . "    'smtp_host'  => 'smtp.gmail.com',\n"
            . "    'smtp_port'  => 587,\n"
            . "    'smtp_user'  => 'rayyan.anuar@gmail.com',\n"
            . "    'smtp_pass'  => " . var_export($appPass, true) . ",\n"
            . "    'from_email' => 'rayyan.anuar@gmail.com',\n"
            . "    'from_name'  => 'UniFood Campus Verification',\n"
            . "];\n";
        @file_put_contents($cfgPath, $newCfg);
        if (!empty($_SESSION['pending_registration'])) {
            $pend = $_SESSION['pending_registration'];
            $sentOk = sendUniFoodVerificationEmail($pend['email'], $pend['name'], $pend['otp_code'], $pend['role']);
            if ($sentOk) {
                $successNotice = 'Real Gmail SMTP connected! Verification email sent from rayyan.anuar@gmail.com to ' . $pend['email'] . '.';
            } else {
                $error = 'Could not authenticate with Gmail SMTP. Please make sure you entered a valid 16-character Google App Password for rayyan.anuar@gmail.com.';
            }
            $authTab = 'verify';
        }
    } elseif ($action === 'cancel_otp') {
        unset($_SESSION['pending_registration']);
        $authTab = 'register';
    } elseif ($action === 'resend_otp') {
        if (!empty($_SESSION['pending_registration'])) {
            $newOtp = (string)random_int(100000, 999999);
            $_SESSION['pending_registration']['otp_code'] = $newOtp;
            $_SESSION['pending_registration']['expires_at'] = time() + 600;
            $pend = $_SESSION['pending_registration'];
            sendUniFoodVerificationEmail($pend['email'], $pend['name'], $newOtp, $pend['role']);
            $successNotice = 'A new 6-digit verification code has been sent to ' . $pend['email'] . '.';
            $authTab = 'verify';
        } else {
            $authTab = 'register';
        }
    } elseif ($action === 'verify_otp') {
        $authTab = 'verify';
        $enteredOtp = preg_replace('/\D/', '', trim($_POST['otp_code'] ?? ''));
        $pend = $_SESSION['pending_registration'] ?? null;

        if (!$pend) {
            $error = 'Your verification session expired. Please submit the registration form again.';
            $authTab = 'register';
        } elseif ($enteredOtp === '' || strlen($enteredOtp) !== 6) {
            $error = 'Please key in the 6-digit verification code sent to your email.';
        } elseif (time() > ($pend['expires_at'] ?? 0)) {
            $error = 'Verification code has expired. Click "Resend Code" to receive a new code.';
        } elseif ($enteredOtp !== (string)$pend['otp_code']) {
            $error = 'Invalid verification code. Please check the 6-digit code sent to ' . $pend['email'] . ' and try again.';
        } else {
            // OTP Verified! Proceed to create the account in PostgreSQL
            try {
                $dsn = sprintf(
                    'pgsql:host=%s;port=%s;dbname=%s',
                    getenv('DB_HOST') ?: '127.0.0.1',
                    getenv('DB_PORT') ?: '5432',
                    getenv('DB_DATABASE') ?: 'unifood'
                );
                $pdo = new PDO(
                    $dsn,
                    getenv('DB_USERNAME') ?: 'postgres',
                    getenv('DB_PASSWORD') ?: '123',
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 2,
                    ]
                );

                $roleNorm = $pend['role'];
                $regName = $pend['name'];
                $regEmail = $pend['email'];
                $regPhone = $pend['phone'];
                $regStallName = $pend['stall_name'];
                $regCampusLocation = $pend['campus_location'];
                $regVehicleType = $pend['vehicle_type'];
                $regVehiclePlate = $pend['vehicle_plate'];
                $hash = $pend['password_hash'];
                $shortUser = explode('@', $regEmail)[0] . '_' . rand(100, 999);

                $pdo->exec('CREATE TABLE IF NOT EXISTS email_verifications (id SERIAL PRIMARY KEY, email VARCHAR(150), otp_code VARCHAR(10), verified BOOLEAN DEFAULT FALSE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
                $pdo->prepare('UPDATE email_verifications SET verified = TRUE WHERE lower(email) = lower(:em)')
                    ->execute(['em' => $regEmail]);

                session_unset();
                session_regenerate_id(true);

                if ($roleNorm === 'seller') {
                    $stmtInsS = $pdo->prepare('
                        INSERT INTO sellers (stall_name, owner_name, email, password_hash, phone, campus_location)
                        VALUES (:sn, :on, :em, :pw, :ph, :cl)
                        RETURNING id
                    ');
                    $stmtInsS->execute([
                        'sn' => $regStallName,
                        'on' => $regName,
                        'em' => $regEmail,
                        'pw' => $hash,
                        'ph' => $regPhone,
                        'cl' => $regCampusLocation ?: 'Main Campus'
                    ]);
                    $newSellerId = (int)$stmtInsS->fetchColumn();

                    $pKey = 'seller_' . $newSellerId;
                    $pdo->prepare('INSERT INTO user_profiles (profile_key, full_name, email, phone, stall_name, campus_location) VALUES (:k, :fn, :em, :ph, :sn, :cl) ON CONFLICT (profile_key) DO NOTHING')
                        ->execute(['k' => $pKey, 'fn' => $regName . ' (' . $regStallName . ')', 'em' => $regEmail, 'ph' => $regPhone, 'sn' => $regStallName, 'cl' => $regCampusLocation]);
                    $pdo->prepare('INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, \'seller\', 0.00) ON CONFLICT (wallet_key) DO NOTHING')
                        ->execute(['k' => $pKey, 'n' => $regStallName . ' (Vendor E-Wallet)']);

                    if (is_file(__DIR__ . '/db_sync.php')) { require_once __DIR__ . '/db_sync.php'; @syncDeliveryFoodNode($pdo); }

                    $_SESSION['user_id'] = 'seller_' . $newSellerId;
                    $_SESSION['seller_id'] = $newSellerId;
                    $_SESSION['username'] = $regEmail;
                    $_SESSION['full_name'] = $regName . ' (' . $regStallName . ')';
                    $_SESSION['stall_name'] = $regStallName;
                    $_SESSION['campus_location'] = $regCampusLocation ?: 'Main Campus';
                    $_SESSION['phone'] = $regPhone;
                    $_SESSION['role'] = 'seller';
                    $_SESSION['profile_customized'] = true;

                } elseif ($roleNorm === 'rider') {
                    $stmtInsR = $pdo->prepare('
                        INSERT INTO riders (user_id, rider_name, email, password_hash, phone, vehicle_type, vehicle_plate, is_online, current_zone, total_delivered, earnings_today, rating)
                        VALUES (NULL, :rn, :em, :pw, :ph, :vt, :vp, true, \'Main Campus · UTeM\', 0, 0.00, 5.00)
                        RETURNING id
                    ');
                    $stmtInsR->execute([
                        'rn' => $regName,
                        'em' => $regEmail,
                        'pw' => $hash,
                        'ph' => $regPhone,
                        'vt' => $regVehicleType,
                        'vp' => strtoupper($regVehiclePlate)
                    ]);
                    $newRiderId = (int)$stmtInsR->fetchColumn();

                    $vehLabel = $regVehicleType . ' · ' . strtoupper($regVehiclePlate);
                    $pKey = 'rider_' . $newRiderId;
                    $pdo->prepare('INSERT INTO user_profiles (profile_key, full_name, email, phone, campus_location, vehicle_info) VALUES (:k, :fn, :em, :ph, \'Main Campus · UTeM\', :vi) ON CONFLICT (profile_key) DO NOTHING')
                        ->execute(['k' => $pKey, 'fn' => $regName, 'em' => $regEmail, 'ph' => $regPhone, 'vi' => $vehLabel]);
                    $pdo->prepare('INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, \'rider\', 0.00) ON CONFLICT (wallet_key) DO NOTHING')
                        ->execute(['k' => $pKey, 'n' => $regName . ' (Rider E-Wallet)']);

                    if (is_file(__DIR__ . '/db_sync.php')) { require_once __DIR__ . '/db_sync.php'; @syncDeliveryFoodNode($pdo); }

                    $_SESSION['user_id'] = 'rider_' . $newRiderId;
                    $_SESSION['rider_id'] = $newRiderId;
                    $_SESSION['username'] = $regEmail;
                    $_SESSION['full_name'] = $regName . ' (Campus Runner)';
                    $_SESSION['vehicle'] = $vehLabel;
                    $_SESSION['phone'] = $regPhone;
                    $_SESSION['role'] = 'rider';
                    $_SESSION['profile_customized'] = true;

                } else {
                    $stmtInsU = $pdo->prepare('
                        INSERT INTO users (username, email, password_hash, full_name, role, phone)
                        VALUES (:un, :em, :pw, :fn, \'Student\', :ph)
                        RETURNING id
                    ');
                    $stmtInsU->execute([
                        'un' => $shortUser,
                        'em' => $regEmail,
                        'pw' => $hash,
                        'fn' => $regName,
                        'ph' => $regPhone
                    ]);
                    $newUid = (int)$stmtInsU->fetchColumn();

                    $pKey = 'student_' . $newUid;
                    $pdo->prepare('INSERT INTO user_profiles (profile_key, full_name, email, phone, campus_location) VALUES (:k, :fn, :em, :ph, \'Main Campus\') ON CONFLICT (profile_key) DO NOTHING')
                        ->execute(['k' => $pKey, 'fn' => $regName, 'em' => $regEmail, 'ph' => $regPhone]);
                    $pdo->prepare('INSERT INTO wallets (wallet_key, owner_name, role_type, balance) VALUES (:k, :n, \'student\', 50.00) ON CONFLICT (wallet_key) DO NOTHING')
                        ->execute(['k' => $pKey, 'n' => $regName]);
                    $pdo->prepare('INSERT INTO wallet_transactions (wallet_key, tx_type, amount, description) VALUES (:k, \'topup\', 50.00, \'UniFood E-Wallet Welcome Starter Credit\')')
                        ->execute(['k' => $pKey]);

                    if (is_file(__DIR__ . '/db_sync.php')) { require_once __DIR__ . '/db_sync.php'; @syncFoodDeliveryNode($pdo); }

                    $_SESSION['user_id'] = $newUid;
                    $_SESSION['username'] = $regEmail;
                    $_SESSION['full_name'] = $regName;
                    $_SESSION['phone'] = $regPhone;
                    $_SESSION['role'] = 'Student';
                    $_SESSION['profile_customized'] = true;
                }

                unifood_mark_authenticated();
                header('Location: welcome.php');
                exit;
            } catch (Throwable $verEx) {
                $error = 'Verification error: ' . $verEx->getMessage();
            }
        }
    } elseif ($action === 'register') {
        $authTab = 'register';
        $regPassword = $_POST['reg_password'] ?? '';
        $roleNorm = strtolower(trim($regRole));
        if (!in_array($roleNorm, ['student', 'seller', 'rider'], true)) {
            $roleNorm = 'student';
        }

        if ($regName === '' || $regEmail === '' || $regPassword === '') {
            $error = 'Please fill in your full name, email address, and password.';
        } elseif (!filter_var($regEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($regPassword) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($roleNorm === 'seller' && $regStallName === '') {
            $error = 'Please enter your Stall / Cafe Name for your Vendor account.';
        } elseif ($roleNorm === 'rider' && ($regVehicleType === '' || $regVehiclePlate === '')) {
            $error = 'Please enter your Vehicle Type and Plate Number for your Rider account.';
        } else {
            try {
                $dsn = sprintf(
                    'pgsql:host=%s;port=%s;dbname=%s',
                    getenv('DB_HOST') ?: '127.0.0.1',
                    getenv('DB_PORT') ?: '5432',
                    getenv('DB_DATABASE') ?: 'unifood'
                );
                $pdo = new PDO(
                    $dsn,
                    getenv('DB_USERNAME') ?: 'postgres',
                    getenv('DB_PASSWORD') ?: '123',
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 2,
                    ]
                );

                // Ensure auxiliary tables & columns exist
                $pdo->exec("
                    ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(50);
                    ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar_url TEXT;
                    ALTER TABLE sellers ADD COLUMN IF NOT EXISTS phone VARCHAR(50);
                    ALTER TABLE sellers ADD COLUMN IF NOT EXISTS avatar_url TEXT;
                    ALTER TABLE riders ADD COLUMN IF NOT EXISTS avatar_url TEXT;
                    CREATE TABLE IF NOT EXISTS user_profiles (
                        profile_key VARCHAR(120) PRIMARY KEY,
                        full_name VARCHAR(150) NOT NULL,
                        email VARCHAR(150),
                        phone VARCHAR(50),
                        stall_name VARCHAR(150),
                        campus_location VARCHAR(150),
                        vehicle_info VARCHAR(150),
                        avatar_url TEXT,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    );
                    CREATE TABLE IF NOT EXISTS wallets (
                        wallet_key VARCHAR(120) PRIMARY KEY,
                        owner_name VARCHAR(150) NOT NULL,
                        role_type VARCHAR(40) NOT NULL,
                        balance NUMERIC(10, 2) NOT NULL DEFAULT 0.00,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    );
                    CREATE TABLE IF NOT EXISTS wallet_transactions (
                        id SERIAL PRIMARY KEY,
                        wallet_key VARCHAR(120) NOT NULL,
                        tx_type VARCHAR(40) NOT NULL,
                        amount NUMERIC(10, 2) NOT NULL,
                        description TEXT NOT NULL,
                        order_code VARCHAR(50),
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    );
                    CREATE TABLE IF NOT EXISTS email_verifications (
                        id SERIAL PRIMARY KEY,
                        email VARCHAR(150),
                        otp_code VARCHAR(10),
                        verified BOOLEAN DEFAULT FALSE,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    );
                ");

                // Check if email already registered across users, sellers, riders, admins
                $stmtDup = $pdo->prepare('
                    SELECT email FROM users WHERE lower(email) = lower(:e) OR lower(username) = lower(:e)
                    UNION
                    SELECT email FROM sellers WHERE lower(email) = lower(:e)
                    UNION
                    SELECT email FROM riders WHERE lower(email) = lower(:e)
                    UNION
                    SELECT email FROM admins WHERE lower(email) = lower(:e)
                    LIMIT 1
                ');
                $stmtDup->execute(['e' => $regEmail]);
                if ($stmtDup->fetch()) {
                    $error = 'An account with this email already exists. Please sign in instead.';
                } else {
                    // Generate 6-digit verification code and send email
                    $otpCode = (string)random_int(100000, 999999);
                    $hash = password_hash($regPassword, PASSWORD_DEFAULT);

                    $pdo->prepare('INSERT INTO email_verifications (email, otp_code, verified) VALUES (:em, :otp, FALSE)')
                        ->execute(['em' => $regEmail, 'otp' => $otpCode]);

                    $_SESSION['pending_registration'] = [
                        'role' => $roleNorm,
                        'name' => $regName,
                        'email' => $regEmail,
                        'phone' => $regPhone,
                        'stall_name' => $regStallName,
                        'campus_location' => $regCampusLocation ?: 'Main Campus',
                        'vehicle_type' => $regVehicleType,
                        'vehicle_plate' => strtoupper($regVehiclePlate),
                        'password_hash' => $hash,
                        'otp_code' => $otpCode,
                        'expires_at' => time() + 600
                    ];

                    sendUniFoodVerificationEmail($regEmail, $regName, $otpCode, $roleNorm);
                    $successNotice = 'Verification code sent to ' . $regEmail . '! Please check your email and key in the 6-digit code below.';
                    $authTab = 'verify';
                }
            } catch (Throwable $regEx) {
                $error = 'Registration failed: ' . $regEx->getMessage();
            }
        }
    } else {
        $oldEmail = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

    if ($oldEmail === '' || $password === '') {
        $error = 'Please enter student email and password.';
    } elseif (!filter_var($oldEmail, FILTER_VALIDATE_EMAIL) && strpos($oldEmail, '@') !== false) {
        $error = 'Please enter a valid student email format.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $loggedIn = false;

        // Try checking PostgreSQL database if available
        try {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                getenv('DB_HOST') ?: '127.0.0.1',
                getenv('DB_PORT') ?: '5432',
                getenv('DB_DATABASE') ?: 'unifood'
            );

            $pdo = new PDO(
                $dsn,
                getenv('DB_USERNAME') ?: 'postgres',
                getenv('DB_PASSWORD') ?: '123',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_TIMEOUT => 2,
                ]
            );

            // 0. Check dedicated 'admins' table first
            try {
                $stmtAdmin = $pdo->prepare(
                    'SELECT id, username, email, password_hash, full_name, phone
                     FROM admins
                     WHERE lower(email) = lower(:username) OR lower(username) = lower(:username)
                     LIMIT 1'
                );
                $stmtAdmin->execute(['username' => $oldEmail]);
                $adminUser = $stmtAdmin->fetch();

                if ($adminUser && password_verify($password, $adminUser['password_hash'])) {
                    session_unset();
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$adminUser['id'];
                    $_SESSION['username'] = $adminUser['email'];
                    $_SESSION['full_name'] = $adminUser['full_name'] ?? 'Super Admin (UniFood)';
                    $_SESSION['phone'] = $adminUser['phone'] ?? '';
                    $_SESSION['role'] = 'admin';
                    $_SESSION['is_admin'] = true;
                    $_SESSION['seller_id'] = 1;
                    $_SESSION['stall_name'] = 'Cafe Abang Mirul';
                    $_SESSION['campus_location'] = 'UniFood HQ · Main Campus';
                    $_SESSION['rider_id'] = 1;
                    $_SESSION['vehicle'] = 'Admin Fleet · ADMIN 01';
                    $_SESSION['profile_customized'] = true;
                    $loggedIn = true;
                }
            } catch (Throwable $e) {
                // Table admins may not exist yet, continue
            }

            // 1. Check in dedicated 'sellers' table
            if (!$loggedIn) try {
                $stmtSeller = $pdo->prepare(
                    'SELECT id, stall_name, owner_name, email, password_hash, campus_location
                     FROM sellers
                     WHERE lower(email) = lower(:username)
                        OR lower(split_part(email, \'@\', 1)) = lower(:username)
                        OR lower(stall_name) LIKE lower(:stall)
                     LIMIT 1'
                );
                $stmtSeller->execute([
                    'username' => $oldEmail,
                    'stall' => '%' . $oldEmail . '%'
                ]);
                $sellerUser = $stmtSeller->fetch();

                if ($sellerUser && password_verify($password, $sellerUser['password_hash'])) {
                    session_unset();
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = 'seller_' . $sellerUser['id'];
                    $_SESSION['seller_id'] = (int)$sellerUser['id'];
                    $_SESSION['username'] = $sellerUser['email'];
                    $_SESSION['full_name'] = $sellerUser['owner_name'] . ' (' . $sellerUser['stall_name'] . ')';
                    $_SESSION['stall_name'] = $sellerUser['stall_name'];
                    $_SESSION['campus_location'] = $sellerUser['campus_location'] ?? 'Main Campus';
                    $_SESSION['role'] = 'seller';
                    $_SESSION['profile_customized'] = true;
                    $loggedIn = true;
                }
            } catch (Throwable $e) {
                // Table sellers may not exist yet, continue
            }

            // 1B. Check in dedicated 'riders' table
            if (!$loggedIn) {
                try {
                    $stmtRider = $pdo->prepare(
                        'SELECT id, rider_name, email, password_hash, phone, vehicle_type, vehicle_plate
                         FROM riders
                         WHERE lower(email) = lower(:username)
                            OR lower(split_part(email, \'@\', 1)) = lower(:username)
                         LIMIT 1'
                    );
                    $stmtRider->execute(['username' => $oldEmail]);
                    $riderUser = $stmtRider->fetch();

                    if ($riderUser && password_verify($password, $riderUser['password_hash'])) {
                        session_unset();
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = 'rider_' . $riderUser['id'];
                        $_SESSION['rider_id'] = (int)$riderUser['id'];
                        $_SESSION['username'] = $riderUser['email'];
                        $_SESSION['full_name'] = $riderUser['rider_name'] . ' (Campus Runner)';
                        $_SESSION['vehicle'] = ($riderUser['vehicle_type'] ?? 'Motorcycle') . ' · ' . ($riderUser['vehicle_plate'] ?? 'MCL 4821');
                        $_SESSION['phone'] = $riderUser['phone'] ?? '';
                        $_SESSION['role'] = 'rider';
                        $_SESSION['profile_customized'] = true;
                        $loggedIn = true;
                    }
                } catch (Throwable $e) {
                    // Continue
                }
            }

            // 2. Check in 'users' table
            if (!$loggedIn) {
                $stmt = $pdo->prepare(
                    'SELECT id, username, email, password_hash, full_name, role
                     FROM users
                     WHERE lower(username) = lower(:username) OR lower(email) = lower(:username)
                     LIMIT 1'
                );
                $stmt->execute(['username' => $oldEmail]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    session_unset();
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'] ?? $user['username'];
                    $userRole = strtolower($user['role'] ?? '');
                    if ($userRole === 'admin' || $userRole === 'superadmin') {
                        $_SESSION['role'] = 'admin';
                        $_SESSION['is_admin'] = true;
                        $_SESSION['seller_id'] = 1;
                        $_SESSION['stall_name'] = 'Cafe Abang Mirul';
                        $_SESSION['campus_location'] = 'UniFood HQ · Main Campus';
                        $_SESSION['rider_id'] = 1;
                        $_SESSION['vehicle'] = 'Admin Fleet · ADMIN 01';
                        $_SESSION['profile_customized'] = true;
                    } elseif ($userRole === 'seller' || $userRole === 'vendor') {
                        $_SESSION['role'] = 'seller';
                        // Look up seller id
                        $stmtS = $pdo->prepare('SELECT id, stall_name, campus_location FROM sellers WHERE lower(email) = lower(:e) OR lower(stall_name) LIKE lower(:s) LIMIT 1');
                        $stmtS->execute(['e' => $user['email'] ?? '', 's' => '%' . ($user['username'] ?? '') . '%']);
                        $sRow = $stmtS->fetch();
                        if ($sRow) {
                            $_SESSION['seller_id'] = (int)$sRow['id'];
                            $_SESSION['stall_name'] = $sRow['stall_name'];
                            $_SESSION['campus_location'] = $sRow['campus_location'];
                        } else {
                            $_SESSION['seller_id'] = 1;
                            $_SESSION['stall_name'] = 'Cafe Abang Mirul';
                            $_SESSION['campus_location'] = 'Main Campus';
                        }
                    } elseif ($userRole === 'rider' || $userRole === 'runner') {
                        $_SESSION['role'] = 'rider';
                        $stmtR = $pdo->prepare('SELECT id, rider_name, phone, vehicle_type, vehicle_plate FROM riders WHERE user_id = :uid OR lower(email) = lower(:e) LIMIT 1');
                        $stmtR->execute(['uid' => $user['id'], 'e' => $user['email'] ?? '']);
                        $rRow = $stmtR->fetch();
                        if ($rRow) {
                            $_SESSION['rider_id'] = (int)$rRow['id'];
                            $_SESSION['full_name'] = $rRow['rider_name'] . ' (Campus Runner)';
                            $_SESSION['vehicle'] = $rRow['vehicle_type'] . ' · ' . $rRow['vehicle_plate'];
                            $_SESSION['phone'] = $rRow['phone'];
                        } else {
                            $_SESSION['rider_id'] = (int)$user['id'];
                            $_SESSION['full_name'] = $user['full_name'] ?? 'Muhammad Alif (UTeM Runner)';
                            $_SESSION['vehicle'] = 'Motorcycle (Honda EX5) · MCL 4821';
                        }
                    } else {
                        $_SESSION['role'] = 'Student';
                    }
                    $loggedIn = true;
                }
            }
        } catch (Throwable $exception) {
            $error = 'Unable to connect to the authentication server. Please try again.';
        }

        if ($loggedIn) {
            unifood_mark_authenticated();
            header('Location: welcome.php');
            exit;
        } elseif ($error === '') {
            $error = 'Invalid email or password. Please check your credentials and try again.';
        }
    }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | UniFood</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Noto+Sans+SC:wght@400;500;600;700&family=Noto+Sans+Tamil:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --forest: #1e462c;
            --forest-dark: #112a1a;
            --gold: #c6a052;
            --gold-soft: #f5eedc;
            --gold-text: #8c6a27;
            --ink: #181b18;
            --muted: #686256;
            --bg: #f5f1e8;
            --card: #fffdf9;
            --line: #e4dccb;
            --font-sans: "DM Sans", "Noto Sans Tamil", "Noto Sans SC", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            --font-serif: "DM Sans", "Noto Sans Tamil", "Noto Sans SC", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: var(--font-sans);
            color: var(--ink);
            background-color: var(--bg);
            background-image: radial-gradient(rgba(184, 145, 70, 0.065) 1px, transparent 0);
            background-size: 28px 28px;
            -webkit-font-smoothing: antialiased;
        }
        button, input, select { font: inherit; }

        .page-wrap {
            min-height: 100vh;
            padding: 18px;
            display: grid;
            grid-template-columns: minmax(430px, 45%) 1fr;
            gap: 24px;
        }

        /* Left Luxury Emerald Panel */
        .story-panel {
            position: relative;
            overflow: hidden;
            border-radius: 18px;
            padding: 46px 50px;
            color: #fbf8f0;
            background: radial-gradient(circle at 50% 42%, #2d6641 0%, #1e462c 52%, #112a1a 100%);
            border: 1px solid rgba(198, 160, 82, 0.34);
            box-shadow: 0 22px 50px rgba(17, 42, 26, 0.24);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: calc(100vh - 36px);
        }
        .story-panel::before {
            content: "";
            position: absolute;
            inset: 14px;
            border: 1px solid rgba(198, 160, 82, 0.28);
            border-radius: 12px;
            pointer-events: none;
            z-index: 2;
        }

        /* Shuffled UTeM Live Photos Background */
        .story-live-bg {
            position: absolute;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }
        .story-live-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            transition: opacity 1.3s ease;
            will-change: opacity, transform;
        }
        .story-live-slide.is-visible {
            opacity: 1;
        }
        .story-live-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
            transform: scale(1.04);
            filter: saturate(1.05) contrast(1.04);
            will-change: transform;
        }
        .story-live-slide.motion-a img { animation: utemLiveA 7.5s ease-in-out forwards; }
        .story-live-slide.motion-b img { animation: utemLiveB 7.5s ease-in-out forwards; }
        .story-live-slide.motion-c img { animation: utemLiveC 7.5s ease-in-out forwards; }
        .story-live-slide.motion-d img { animation: utemLiveD 7.5s ease-in-out forwards; }

        @keyframes utemLiveA {
            0%   { transform: scale(1.03) translate3d(0%, 0%, 0); }
            100% { transform: scale(1.13) translate3d(-2.2%, -1.4%, 0); }
        }
        @keyframes utemLiveB {
            0%   { transform: scale(1.12) translate3d(-1.8%, 0.8%, 0); }
            100% { transform: scale(1.04) translate3d(1.8%, -1.2%, 0); }
        }
        @keyframes utemLiveC {
            0%   { transform: scale(1.04) translate3d(1.6%, -0.8%, 0); }
            100% { transform: scale(1.14) translate3d(-1.4%, 1.2%, 0); }
        }
        @keyframes utemLiveD {
            0%   { transform: scale(1.11) translate3d(0%, 1.4%, 0); }
            100% { transform: scale(1.03) translate3d(-1.6%, -1.0%, 0); }
        }

        .story-live-scrim {
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background:
                radial-gradient(circle at 22% 20%, rgba(17, 42, 26, 0.34) 0%, rgba(17, 42, 26, 0.62) 60%, rgba(11, 29, 18, 0.86) 100%),
                linear-gradient(180deg, rgba(17, 42, 26, 0.64) 0%, rgba(24, 58, 36, 0.44) 44%, rgba(15, 38, 24, 0.86) 100%);
        }

        .story-photo-bar {
            position: relative;
            z-index: 3;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }
        .story-photo-caption {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(17, 42, 26, 0.52);
            border: 1px solid rgba(198, 160, 82, 0.34);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            font-size: 11.5px;
            font-weight: 500;
            color: rgba(251, 248, 240, 0.92);
            letter-spacing: 0.01em;
            transition: opacity 0.3s ease;
        }
        .story-photo-controls {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .story-photo-dots {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .story-photo-dot {
            width: 6px;
            height: 6px;
            padding: 0;
            border: none;
            border-radius: 999px;
            background: rgba(251, 248, 240, 0.36);
            cursor: pointer;
            transition: width 0.28s ease, background 0.28s ease;
        }
        .story-photo-dot.active {
            width: 20px;
            background: #e7cb88;
        }
        .story-shuffle-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid rgba(198, 160, 82, 0.38);
            background: rgba(17, 42, 26, 0.52);
            color: #f4dfab;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            transition: background 0.18s ease, transform 0.18s ease, border-color 0.18s ease;
        }
        .story-shuffle-btn:hover {
            background: rgba(45, 102, 65, 0.78);
            border-color: rgba(231, 203, 136, 0.7);
            transform: scale(1.06);
        }

        .brand {
            position: relative;
            z-index: 3;
            display: inline-flex;
            align-items: center;
            gap: 11px;
            font-family: var(--font-sans);
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: #fbf8f0;
            text-decoration: none;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: rgba(198, 160, 82, 0.14);
            border: 1px solid rgba(198, 160, 82, 0.42);
            color: #dfc07a;
        }

        .story-copy {
            position: relative;
            z-index: 3;
            margin: auto 0;
            padding: 36px 0 28px;
            max-width: 470px;
        }
        .story-eyebrow {
            margin: 0 0 14px;
            color: #e7cb88;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            text-shadow: 0 1px 10px rgba(8, 22, 13, 0.5);
        }
        .story-copy h1 {
            margin: 0 0 20px;
            font-family: var(--font-sans);
            font-size: clamp(32px, 3.5vw, 44px);
            font-weight: 700;
            line-height: 1.14;
            letter-spacing: -1px;
            color: #fbf8f0;
            text-shadow: 0 2px 18px rgba(8, 22, 13, 0.45);
        }
        .story-copy h1 .highlight {
            display: block;
            font-style: normal;
            color: #e7cb88;
        }
        .story-copy p {
            margin: 0;
            font-size: 14.5px;
            line-height: 1.7;
            color: rgba(251, 248, 240, 0.88);
            text-shadow: 0 1px 10px rgba(8, 22, 13, 0.45);
            max-width: 410px;
        }

        .feature-box {
            position: relative;
            z-index: 3;
            border-top: 1px solid rgba(198, 160, 82, 0.25);
            padding-top: 22px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }
        .feature-stat strong {
            display: block;
            font-family: var(--font-sans);
            font-size: 14.5px;
            font-weight: 700;
            color: #f4dfab;
            margin-bottom: 3px;
        }
        .feature-stat span {
            display: block;
            font-size: 11.5px;
            color: rgba(246, 241, 230, 0.68);
        }

        /* Right Form Panel */
        .form-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 28px 24px 20px;
        }

        .login-card {
            width: min(448px, 100%);
            margin: auto 0;
            background: var(--card);
            border: 1px solid var(--line);
            border-top: 2px solid var(--gold);
            border-radius: 16px;
            padding: 32px 34px 26px;
            box-shadow: 0 18px 44px rgba(18, 43, 32, 0.06);
        }
        .welcome-pill {
            display: inline-block;
            margin-bottom: 8px;
            color: var(--gold-text);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }
        .login-card h2 {
            margin: 0 0 6px;
            font-family: var(--font-sans);
            font-size: 27px;
            font-weight: 700;
            letter-spacing: -0.6px;
            color: var(--forest);
            line-height: 1.15;
        }
        .subtitle {
            margin: 0 0 20px;
            font-size: 13.5px;
            color: var(--muted);
            line-height: 1.55;
        }

        .error {
            margin-bottom: 16px;
            border: 1px solid #e9c2ba;
            border-radius: 9px;
            padding: 11px 14px;
            color: #9e2f1d;
            background: #fdf3f0;
            font-size: 13px;
            font-weight: 500;
        }

        .field {
            margin-bottom: 15px;
        }
        .field label {
            display: block;
            margin-bottom: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: #2b302c;
        }
        .field input {
            width: 100%;
            height: 44px;
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 0 13px;
            outline: none;
            font-size: 14px;
            color: var(--ink);
            background: #ffffff;
            transition: border-color .15s, box-shadow .15s;
        }
        .field input::placeholder {
            color: #a39d92;
        }
        .field input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(198, 160, 82, 0.16);
        }

        .password-row {
            position: relative;
        }
        .password-row input {
            padding-right: 68px;
        }
        .toggle-password {
            position: absolute;
            right: 6px;
            top: 5px;
            height: 34px;
            padding: 0 10px;
            border: 0;
            border-radius: 7px;
            color: var(--muted);
            background: transparent;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .toggle-password:hover {
            color: var(--forest);
            background: #f2ece0;
        }

        .login-button {
            width: 100%;
            height: 46px;
            border: 1px solid rgba(198, 160, 82, 0.35);
            border-radius: 9px;
            padding: 0 18px;
            color: #f6e7c1;
            background: linear-gradient(135deg, #2d6641 0%, #1e462c 60%, #183a24 100%);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: background .15s, box-shadow .15s;
            box-shadow: 0 8px 20px rgba(18, 43, 32, 0.16);
        }
        .login-button:hover {
            background: #112a1a;
            box-shadow: 0 10px 24px rgba(18, 43, 32, 0.22);
        }
        .login-button .arrow {
            font-size: 15px;
            color: var(--gold);
            line-height: 1;
        }

        .footer-note {
            margin-top: 22px;
            padding-top: 14px;
            border-top: 1px solid #ede6d8;
            text-align: center;
            font-size: 11.5px;
            letter-spacing: 0.06em;
            color: #8f8778;
        }

        @media (max-width: 960px) {
            .page-wrap {
                grid-template-columns: 1fr;
                padding: 14px;
            }
            .story-panel {
                min-height: auto;
                padding: 32px 26px;
            }
            .story-copy {
                padding: 24px 0;
            }
            .form-panel {
                padding: 16px 6px;
            }
            .login-card {
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>
    <main class="page-wrap">
        <!-- Left Panel -->
        <section class="story-panel">
            <!-- Shuffled UTeM Live Photos Background -->
            <div class="story-live-bg" id="utem-live-bg" aria-hidden="true"></div>
            <div class="story-live-scrim" aria-hidden="true"></div>

            <a class="brand" href="#">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 14h18" />
                        <path d="M5 14a7 7 0 0 0 14 0" />
                        <path d="M8 10V7" />
                        <path d="M12 10V5" />
                        <path d="M16 10V7" />
                    </svg>
                </span>
                unifood.
            </a>

            <div class="story-copy">
                <div class="story-eyebrow">UTeM Campus Dining</div>
                <h1>
                    Order ahead from campus stalls,
                    <span class="highlight">skip the lunch rush.</span>
                </h1>
                <p>Browse verified cafes across Kampus Induk, pay with your campus E-Wallet, and choose self-pickup or student runner delivery.</p>
            </div>

            <div>
                <div class="story-photo-bar">
                    <div class="story-photo-caption">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#e7cb88" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span id="utem-photo-label">Canselori · Kampus Induk UTeM</span>
                    </div>
                    <div class="story-photo-controls">
                        <div class="story-photo-dots" id="utem-photo-dots"></div>
                        <button type="button" class="story-shuffle-btn" id="utem-shuffle-btn" title="Shuffle UTeM photo" aria-label="Shuffle UTeM photo">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="16 3 21 3 21 8"></polyline>
                                <line x1="4" y1="20" x2="21" y2="3"></line>
                                <polyline points="21 16 21 21 16 21"></polyline>
                                <line x1="15" y1="15" x2="21" y2="21"></line>
                                <line x1="4" y1="4" x2="9" y2="9"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="feature-box">
                <div class="feature-stat">
                    <strong>7 Campus Cafes</strong>
                    <span>KDK, Satria, Lestari &amp; more</span>
                </div>
                <div class="feature-stat">
                    <strong>Self-Pickup Free</strong>
                    <span>Ready between classes</span>
                </div>
                <div class="feature-stat">
                    <strong>From RM 2.00</strong>
                    <span>Distance-based UTeM delivery</span>
                </div>
                </div>
            </div>
        </section>

        <!-- Right Form Panel -->
        <section class="form-panel">
            <div class="login-card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; gap:8px;">
                    <div class="welcome-pill" style="margin-bottom:0;">UniFood Account</div>
                    <div data-no-i18n="true" style="display:inline-flex; align-items:center; gap:5px; background:#f5f1e8; border:1px solid #e4dccb; border-radius:8px; padding:4px 8px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#b89146" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                        </svg>
                        <select class="unifood-lang-select" aria-label="Language" onchange="setUniFoodLanguage(this.value)" style="border:none; background:transparent; color:#181b18; font-size:12px; font-weight:600; cursor:pointer; outline:none;">
                            <option value="en">English</option>
                            <option value="ms">Bahasa Melayu</option>
                            <option value="ta">தமிழ்</option>
                            <option value="zh">中文</option>
                        </select>
                    </div>
                </div>

                <!-- Mode Switcher: Sign In vs Create Account -->
                <?php
                $btnLoginBg    = ($authTab === 'login') ? '#ffffff' : 'transparent';
                $btnLoginColor = ($authTab === 'login') ? '#1a1e1b' : '#616962';
                $btnRegBg      = ($authTab === 'register') ? '#ffffff' : 'transparent';
                $btnRegColor   = ($authTab === 'register') ? '#1a1e1b' : '#616962';
                $showLogin     = ($authTab === 'login') ? 'block' : 'none';
                $showRegister  = ($authTab === 'register') ? 'block' : 'none';
                ?>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:4px; background:#ecebe5; padding:4px; border-radius:10px; margin:8px 0 18px;">
                    <button type="button" id="tab-btn-signin" onclick="switchAuthTab('login')" style="padding:8px 12px; border-radius:7px; border:none; font-size:13px; font-weight:600; cursor:pointer; transition:all 0.14s; background:<?= $btnLoginBg ?>; color:<?= $btnLoginColor ?>;">
                        Sign in
                    </button>
                    <button type="button" id="tab-btn-register" onclick="switchAuthTab('register')" style="padding:8px 12px; border-radius:7px; border:none; font-size:13px; font-weight:600; cursor:pointer; transition:all 0.14s; background:<?= $btnRegBg ?>; color:<?= $btnRegColor ?>;">
                        Create account
                    </button>
                </div>

                <?php if ($error): ?>
                    <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if ($successNotice): ?>
                    <div style="background:#edf5ea; border:1px solid #c3dcc0; color:#1e462c; padding:11px 14px; border-radius:10px; font-size:13px; font-weight:500; margin-bottom:14px;">
                        <?= htmlspecialchars($successNotice, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <!-- 3. EMAIL VERIFICATION CODE (OTP) PANEL -->
                <?php
                $showVerify  = ($authTab === 'verify' && !empty($_SESSION['pending_registration'])) ? 'block' : 'none';
                $mailCfgNow  = is_file(__DIR__ . '/mail_config.php') ? (include __DIR__ . '/mail_config.php') : [];
                $hasRealSmtp = !empty(trim($mailCfgNow['smtp_pass'] ?? ''));
                $showSmtpBox = $hasRealSmtp ? 'none' : 'block';
                $pendReg     = $_SESSION['pending_registration'] ?? [
                    'email'    => '',
                    'name'     => '',
                    'otp_code' => ''
                ];
                ?>
                <div id="auth-panel-verify" style="display:<?= $showVerify ?>;">
                    <h2>Verify your email</h2>
                    <p class="subtitle">
                        We sent a 6-digit code from <strong>rayyan.anuar@gmail.com</strong> to <strong><?= htmlspecialchars($pendReg['email'], ENT_QUOTES, 'UTF-8') ?></strong>.
                    </p>

                    <!-- One-Time Gmail App Password Setup Box (only shown if smtp_pass in mail_config.php is empty) -->
                    <div style="display:<?= $showSmtpBox ?>; background:#fdf8eb; border:1px solid #ead39c; border-radius:10px; padding:12px 14px; margin-bottom:14px;">
                        <div style="font-size:12.5px; font-weight:600; color:#7a5200; margin-bottom:4px;">
                            Gmail SMTP configuration needed
                        </div>
                        <div style="font-size:12px; color:#5e4308; line-height:1.45; margin-bottom:8px;">
                            Paste your 16-character <a href="https://myaccount.google.com/apppasswords" target="_blank" style="color:#1e462c; font-weight:600;">Google App Password</a> below (or in <code>mail_config.php</code>):
                        </div>
                        <form method="post" style="display:flex; gap:6px; margin:0;">
                            <input type="hidden" name="action" value="save_smtp_pass">
                            <input type="password" name="gmail_app_password" placeholder="16-char Gmail App Password" style="flex:1; padding:8px 10px; font-size:12px; border:1px solid #dec078; border-radius:7px; background:#ffffff;" required>
                            <button type="submit" style="background:#1e462c; color:#ffffff; border:none; padding:8px 12px; border-radius:7px; font-size:12px; font-weight:600; cursor:pointer; white-space:nowrap;">
                                Save &amp; Send
                            </button>
                        </form>
                    </div>

                    <!-- Email Sent Confirmation Banner -->
                    <div style="background:#f2f5f0; border:1px solid #d5e0d1; border-radius:10px; padding:12px 14px; margin-bottom:16px;">
                        <div style="font-size:12.5px; color:#2b3a2e; line-height:1.5;">
                            A verification email was sent to <strong><?= htmlspecialchars($pendReg['email'], ENT_QUOTES, 'UTF-8') ?></strong>. Check your inbox or spam folder and enter the 6-digit code below.
                        </div>
                    </div>

                    <form method="post">
                        <input type="hidden" name="action" value="verify_otp">
                        <div class="field">
                            <label for="otp-code-input">6-digit verification code</label>
                            <input id="otp-code-input" name="otp_code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}"
                                   placeholder="000000"
                                   autocomplete="one-time-code"
                                   style="width:100%; height:54px; padding:12px; font-size:22px; font-weight:700; letter-spacing:10px; text-align:center; border:1.5px solid #1e462c; border-radius:10px; background:#ffffff; color:#1a1e1b; outline:none;"
                                   required>
                        </div>

                        <button class="login-button" style="margin-top:14px;" type="submit">
                            <span>Verify &amp; activate account</span>
                            <span class="arrow" aria-hidden="true">→</span>
                        </button>
                    </form>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; gap:10px; flex-wrap:wrap;">
                        <form method="post" style="margin:0;">
                            <input type="hidden" name="action" value="resend_otp">
                            <button type="submit" style="background:none; border:none; color:#1e462c; font-size:12.5px; font-weight:600; cursor:pointer; text-decoration:underline; padding:0;">
                                Resend code
                            </button>
                        </form>
                        <form method="post" style="margin:0;">
                            <input type="hidden" name="action" value="cancel_otp">
                            <button type="submit" style="background:none; border:none; color:#616962; font-size:12.5px; font-weight:500; cursor:pointer; text-decoration:underline; padding:0;">
                                ← Change email
                            </button>
                        </form>
                    </div>
                </div>

                <!-- 1. SIGN IN PANEL -->
                <div id="auth-panel-login" style="display:<?= $showLogin ?>;">
                    <h2>Sign in</h2>
                    <p class="subtitle">Order food, manage your stall, or deliver across campus.</p>

                    <!-- Quick Role Selector Chips -->
                    <div style="margin-bottom:16px;">
                        <span style="display:block; font-size:12px; font-weight:600; color:#616962; margin-bottom:7px;">Demo accounts</span>
                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                            <button type="button" onclick="fillDemo('student')" style="padding:5px 10px; font-size:12px; font-weight:500; border-radius:7px; border:1px solid #dfddd6; background:#ffffff; color:#1a1e1b; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                Student
                            </button>
                            <button type="button" onclick="fillDemo('mirul')" style="padding:5px 10px; font-size:12px; font-weight:500; border-radius:7px; border:1px solid #dfddd6; background:#ffffff; color:#1a1e1b; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1-5h16l1 5"></path><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"></path><path d="M5 12v8h14v-8"></path></svg>
                                Vendor (Abang Mirul)
                            </button>
                            <button type="button" onclick="fillDemo('vendor')" style="padding:5px 10px; font-size:12px; font-weight:500; border-radius:7px; border:1px solid #dfddd6; background:#ffffff; color:#1a1e1b; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1-5h16l1 5"></path><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"></path><path d="M5 12v8h14v-8"></path></svg>
                                Vendor (AL Baek)
                            </button>
                            <button type="button" onclick="fillDemo('zus')" style="padding:5px 10px; font-size:12px; font-weight:500; border-radius:7px; border:1px solid #dfddd6; background:#ffffff; color:#1a1e1b; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1-5h16l1 5"></path><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"></path><path d="M5 12v8h14v-8"></path></svg>
                                Vendor (ZUS Coffee)
                            </button>
                            <button type="button" onclick="fillDemo('rider')" style="padding:5px 10px; font-size:12px; font-weight:500; border-radius:7px; border:1px solid #dfddd6; background:#ffffff; color:#1a1e1b; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5.5" cy="17.5" r="3.5"></circle><circle cx="18.5" cy="17.5" r="3.5"></circle><path d="M15 6a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"></path><path d="M12 17.5V14l-3-3 4-3 2 3h2"></path></svg>
                                Rider
                            </button>
                            <button type="button" onclick="fillDemo('admin')" style="padding:5px 10px; font-size:12px; font-weight:600; border-radius:7px; border:1px solid #1e462c; background:#edf3ea; color:#1e462c; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                Admin
                            </button>
                        </div>
                    </div>

                    <form method="post">
                        <input type="hidden" name="action" value="login">
                        <div class="field">
                            <label for="username">Email address</label>
                            <input id="username" name="username" type="email" autocomplete="username"
                                   placeholder="you@utem.edu.my"
                                   value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="field">
                            <label for="password">Password</label>
                            <div class="password-row">
                                <input id="password" name="password" type="password" autocomplete="current-password"
                                       placeholder="Enter your password"
                                       required>
                                <button class="toggle-password" id="toggle-btn" type="button" onclick="togglePassword(this)">Show</button>
                            </div>
                        </div>

                        <button class="login-button" style="margin-top:18px;" type="submit">
                            <span>Sign in</span>
                            <span class="arrow" aria-hidden="true">→</span>
                        </button>
                    </form>

                    <div style="text-align:center; margin-top:14px; font-size:13px; color:#616962;">
                        New to UniFood?
                        <button type="button" onclick="switchAuthTab('register')" style="background:none; border:none; color:#1e462c; font-weight:600; cursor:pointer; text-decoration:underline; padding:0;">Create an account</button>
                    </div>
                </div>

                <!-- 2. CREATE ACCOUNT (REGISTER) PANEL -->
                <div id="auth-panel-register" style="display:<?= $showRegister ?>;">
                    <h2>Create an account</h2>
                    <p class="subtitle">Register as a customer, stall vendor, or campus rider.</p>

                    <form method="post">
                        <input type="hidden" name="action" value="register">
                        <input type="hidden" name="reg_role" id="reg-role-input" value="<?= htmlspecialchars($regRole, ENT_QUOTES, 'UTF-8') ?>">

                        <!-- Role Selection Cards -->
                        <div style="margin-bottom:14px;">
                            <label style="display:block; font-size:12.5px; font-weight:600; color:#272e28; margin-bottom:6px;">Account type</label>
                            <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px;">
                                <button type="button" class="role-pick-card" id="role-card-student" onclick="selectRegisterRole('student')" style="padding:12px 8px; border-radius:10px; border:1.5px solid #1e462c; background:#edf3ea; color:#1e462c; cursor:pointer; display:flex; flex-direction:column; align-items:center; gap:4px; transition:all 0.14s;">
                                    <span class="role-icon-badge" id="role-icon-student" style="width:32px; height:32px; border-radius:50%; background:#1e462c; color:#ffffff; display:inline-flex; align-items:center; justify-content:center; margin-bottom:2px; transition:all 0.14s;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                    </span>
                                    <span style="font-size:13px; font-weight:600;">Customer</span>
                                    <span style="font-size:11px; color:#5b675e;">Order meals</span>
                                </button>
                                <button type="button" class="role-pick-card" id="role-card-seller" onclick="selectRegisterRole('seller')" style="padding:12px 8px; border-radius:10px; border:1.5px solid #dfddd6; background:#ffffff; color:#1a1e1b; cursor:pointer; display:flex; flex-direction:column; align-items:center; gap:4px; transition:all 0.14s;">
                                    <span class="role-icon-badge" id="role-icon-seller" style="width:32px; height:32px; border-radius:50%; background:#f3f1eb; color:#4b554d; display:inline-flex; align-items:center; justify-content:center; margin-bottom:2px; transition:all 0.14s;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1-5h16l1 5"></path><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"></path><path d="M5 12v8h14v-8"></path><path d="M10 20v-5h4v5"></path></svg>
                                    </span>
                                    <span style="font-size:13px; font-weight:600;">Vendor</span>
                                    <span style="font-size:11px; color:#616962;">Run a stall</span>
                                </button>
                                <button type="button" class="role-pick-card" id="role-card-rider" onclick="selectRegisterRole('rider')" style="padding:12px 8px; border-radius:10px; border:1.5px solid #dfddd6; background:#ffffff; color:#1a1e1b; cursor:pointer; display:flex; flex-direction:column; align-items:center; gap:4px; transition:all 0.14s;">
                                    <span class="role-icon-badge" id="role-icon-rider" style="width:32px; height:32px; border-radius:50%; background:#f3f1eb; color:#4b554d; display:inline-flex; align-items:center; justify-content:center; margin-bottom:2px; transition:all 0.14s;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5.5" cy="17.5" r="3.5"></circle><circle cx="18.5" cy="17.5" r="3.5"></circle><path d="M15 6a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"></path><path d="M12 17.5V14l-3-3 4-3 2 3h2"></path></svg>
                                    </span>
                                    <span style="font-size:13px; font-weight:600;">Rider</span>
                                    <span style="font-size:11px; color:#616962;">Deliver orders</span>
                                </button>
                            </div>
                        </div>

                        <div class="field">
                            <label for="reg-name" id="reg-name-label">Full name</label>
                            <input id="reg-name" name="reg_name" type="text" placeholder="e.g. Ahmad Faiz" value="<?= htmlspecialchars($regName, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                            <div class="field">
                                <label for="reg-email">Email address</label>
                                <input id="reg-email" name="reg_email" type="email" placeholder="you@utem.edu.my" value="<?= htmlspecialchars($regEmail, ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="field">
                                <label for="reg-phone">Phone number</label>
                                <input id="reg-phone" name="reg_phone" type="text" placeholder="012-3456789" value="<?= htmlspecialchars($regPhone, ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                        </div>

                        <!-- Vendor-Specific Registration Fields -->
                        <div id="reg-vendor-fields" style="display:none; background:#f2f1ec; border:1px solid #e2e0d9; border-radius:10px; padding:12px; margin-bottom:12px;">
                            <div class="field" style="margin-bottom:10px;">
                                <label for="reg-stall-name">Stall / Cafe name</label>
                                <input id="reg-stall-name" name="reg_stall_name" type="text" placeholder="e.g. Warung Bonda" value="<?= htmlspecialchars($regStallName, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="field" style="margin-bottom:0;">
                                <label for="reg-campus-location">Campus location</label>
                                <select id="reg-campus-location" name="reg_campus_location" style="width:100%; height:42px; padding:0 12px; border:1px solid var(--line); border-radius:9px; font-size:13.5px; background:#ffffff; outline:none;">
                                    <option value="Main Campus">Main Campus (Kampus Induk)</option>
                                    <option value="Engineering Campus">Engineering Campus</option>
                                    <option value="Kolej Kediaman Satria">Kolej Kediaman Satria</option>
                                    <option value="Kolej Kediaman Lestari">Kolej Kediaman Lestari</option>
                                    <option value="FTMK / Academic Zone">FTMK / Academic Zone</option>
                                </select>
                            </div>
                        </div>

                        <!-- Rider-Specific Registration Fields -->
                        <div id="reg-rider-fields" style="display:none; background:#f2f1ec; border:1px solid #e2e0d9; border-radius:10px; padding:12px; margin-bottom:12px;">
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                                <div class="field" style="margin-bottom:0;">
                                    <label for="reg-vehicle-type">Vehicle type</label>
                                    <input id="reg-vehicle-type" name="reg_vehicle_type" type="text" placeholder="Motorcycle (Honda EX5)" value="<?= htmlspecialchars($regVehicleType, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="field" style="margin-bottom:0;">
                                    <label for="reg-vehicle-plate">Plate number</label>
                                    <input id="reg-vehicle-plate" name="reg_vehicle_plate" type="text" placeholder="e.g. MCL 4821" value="<?= htmlspecialchars($regVehiclePlate, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="field">
                            <label for="reg-password">Password (min. 6 characters)</label>
                            <div class="password-row">
                                <input id="reg-password" name="reg_password" type="password" placeholder="At least 6 characters" required>
                                <button class="toggle-password" type="button" onclick="toggleRegPassword(this)">Show</button>
                            </div>
                        </div>

                        <button class="login-button" style="margin-top:14px;" type="submit">
                            <span id="reg-submit-label">Send verification code</span>
                            <span class="arrow" aria-hidden="true">→</span>
                        </button>
                    </form>

                    <div style="text-align:center; margin-top:14px; font-size:13px; color:#616962;">
                        Already have an account?
                        <button type="button" onclick="switchAuthTab('login')" style="background:none; border:none; color:#1e462c; font-weight:600; cursor:pointer; text-decoration:underline; padding:0;">Sign in</button>
                    </div>
                </div>

                <div class="footer-note">UniFood · UTeM Campus Food Ordering</div>
            </div>
        </section>
    </main>

    <script>
        function togglePassword(button) {
            const input = document.getElementById('password');
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            button.textContent = isPassword ? 'Hide' : 'Show';
        }

        function toggleRegPassword(button) {
            const input = document.getElementById('reg-password');
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            button.textContent = isPassword ? 'Hide' : 'Show';
        }

        function switchAuthTab(tab) {
            const loginPanel = document.getElementById('auth-panel-login');
            const regPanel = document.getElementById('auth-panel-register');
            const verifyPanel = document.getElementById('auth-panel-verify');
            const btnLogin = document.getElementById('tab-btn-signin');
            const btnReg = document.getElementById('tab-btn-register');

            if (verifyPanel) {
                verifyPanel.style.display = 'none';
            }

            if (tab === 'register') {
                loginPanel.style.display = 'none';
                regPanel.style.display = 'block';
                btnReg.style.background = '#ffffff';
                btnReg.style.color = '#1a1e1b';
                btnLogin.style.background = 'transparent';
                btnLogin.style.color = '#616962';
            } else {
                loginPanel.style.display = 'block';
                regPanel.style.display = 'none';
                btnLogin.style.background = '#ffffff';
                btnLogin.style.color = '#1a1e1b';
                btnReg.style.background = 'transparent';
                btnReg.style.color = '#616962';
            }
        }

        function selectRegisterRole(role) {
            document.getElementById('reg-role-input').value = role;

            const roles = ['student', 'seller', 'rider'];
            roles.forEach(r => {
                const card = document.getElementById('role-card-' + r);
                const icon = document.getElementById('role-icon-' + r);
                if (!card) return;
                if (r === role) {
                    card.style.borderColor = '#1e462c';
                    card.style.background = '#edf3ea';
                    card.style.color = '#1e462c';
                    if (icon) {
                        icon.style.background = '#1e462c';
                        icon.style.color = '#ffffff';
                    }
                } else {
                    card.style.borderColor = '#dfddd6';
                    card.style.background = '#ffffff';
                    card.style.color = '#1a1e1b';
                    if (icon) {
                        icon.style.background = '#f3f1eb';
                        icon.style.color = '#4b554d';
                    }
                }
            });

            const vendorFields = document.getElementById('reg-vendor-fields');
            const riderFields = document.getElementById('reg-rider-fields');
            const stallInput = document.getElementById('reg-stall-name');
            const plateInput = document.getElementById('reg-vehicle-plate');
            const nameLabel = document.getElementById('reg-name-label');
            const submitLabel = document.getElementById('reg-submit-label');

            if (role === 'seller') {
                vendorFields.style.display = 'block';
                riderFields.style.display = 'none';
                if (stallInput) stallInput.required = true;
                if (plateInput) plateInput.required = false;
                nameLabel.textContent = 'Stall owner full name';
                submitLabel.textContent = 'Send verification code';
            } else if (role === 'rider') {
                vendorFields.style.display = 'none';
                riderFields.style.display = 'block';
                if (stallInput) stallInput.required = false;
                if (plateInput) plateInput.required = true;
                nameLabel.textContent = 'Rider full name';
                submitLabel.textContent = 'Send verification code';
            } else {
                vendorFields.style.display = 'none';
                riderFields.style.display = 'none';
                if (stallInput) stallInput.required = false;
                if (plateInput) plateInput.required = false;
                nameLabel.textContent = 'Full name';
                submitLabel.textContent = 'Send verification code';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            selectRegisterRole(document.getElementById('reg-role-input').value || 'student');
            initUtemLivePhotos();
        });

        function initUtemLivePhotos() {
            const bg = document.getElementById('utem-live-bg');
            const labelEl = document.getElementById('utem-photo-label');
            const dotsEl = document.getElementById('utem-photo-dots');
            const shuffleBtn = document.getElementById('utem-shuffle-btn');
            if (!bg) return;

            const basePhotos = [
                { src: 'uploads/utem_campus_main.jpg',   label: 'Canselori · Kampus Induk UTeM' },
                { src: 'uploads/utem_campus_mosque.jpg', label: 'Masjid Sayyidina Abu Bakar · UTeM' },
                { src: 'uploads/utem_campus_city.jpg',   label: 'Kampus Bandar UTeM · Melaka' },
                { src: 'uploads/utem_campus_tech.jpg',   label: 'Kampus Teknologi UTeM · Ayer Keroh' },
                { src: 'uploads/utem_campus_bus.jpg',    label: 'UTeM Campus Shuttle · Durian Tunggal' }
            ];
            const motionClasses = ['motion-a', 'motion-b', 'motion-c', 'motion-d'];

            function shuffleArray(list, avoidFirstSrc) {
                const arr = list.slice();
                for (let i = arr.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    const tmp = arr[i];
                    arr[i] = arr[j];
                    arr[j] = tmp;
                }
                if (avoidFirstSrc && arr.length > 1 && arr[0].src === avoidFirstSrc) {
                    const swapIdx = 1 + Math.floor(Math.random() * (arr.length - 1));
                    const tmp = arr[0];
                    arr[0] = arr[swapIdx];
                    arr[swapIdx] = tmp;
                }
                return arr;
            }

            let playlist = shuffleArray(basePhotos, null);
            let currentIdx = 0;
            let timerId = null;

            // Render slide layers once in DOM
            const slideMap = new Map();
            basePhotos.forEach((p) => {
                const div = document.createElement('div');
                div.className = 'story-live-slide';
                const img = document.createElement('img');
                img.src = p.src;
                img.alt = p.label;
                div.appendChild(img);
                bg.appendChild(div);
                slideMap.set(p.src, div);
            });

            function renderDots() {
                if (!dotsEl) return;
                dotsEl.innerHTML = '';
                playlist.forEach((item, idx) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'story-photo-dot' + (idx === currentIdx ? ' active' : '');
                    b.setAttribute('aria-label', item.label);
                    b.onclick = () => {
                        currentIdx = idx;
                        showSlide(playlist[currentIdx]);
                        restartTimer();
                    };
                    dotsEl.appendChild(b);
                });
            }

            function showSlide(photo) {
                const motion = motionClasses[Math.floor(Math.random() * motionClasses.length)];
                slideMap.forEach((el, src) => {
                    if (src === photo.src) {
                        el.classList.remove('motion-a', 'motion-b', 'motion-c', 'motion-d');
                        void el.offsetWidth; // restart smooth Ken Burns live animation cleanly
                        el.classList.add('is-visible', motion);
                    } else {
                        el.classList.remove('is-visible');
                    }
                });
                if (labelEl) {
                    labelEl.textContent = photo.label;
                }
                renderDots();
            }

            function nextSlide() {
                currentIdx += 1;
                if (currentIdx >= playlist.length) {
                    const lastSrc = playlist[playlist.length - 1].src;
                    playlist = shuffleArray(basePhotos, lastSrc);
                    currentIdx = 0;
                }
                showSlide(playlist[currentIdx]);
            }

            function restartTimer() {
                if (timerId) clearInterval(timerId);
                timerId = setInterval(nextSlide, 5500);
            }

            if (shuffleBtn) {
                shuffleBtn.addEventListener('click', () => {
                    const currentSrc = playlist[currentIdx] ? playlist[currentIdx].src : null;
                    playlist = shuffleArray(basePhotos, currentSrc);
                    currentIdx = 0;
                    showSlide(playlist[currentIdx]);
                    restartTimer();
                });
            }

            showSlide(playlist[0]);
            restartTimer();
        }

        function toggleEmailPreview() {
            const box = document.getElementById('local-email-preview');
            if (!box) return;
            box.style.display = (box.style.display === 'none') ? 'block' : 'none';
        }

        function fillOtpCodeFromPreview() {
            const otpInput = document.getElementById('otp-code-input');
            const previewVal = document.getElementById('preview-otp-value');
            if (otpInput && previewVal) {
                otpInput.value = previewVal.textContent.trim();
            }
        }

        function fillDemo(type) {
            const userField = document.getElementById('username');
            const passField = document.getElementById('password');
            if (type === 'admin') {
                userField.value = 'admin@unifood.edu';
                passField.value = 'admin123';
            } else if (type === 'rider') {
                userField.value = 'rider@unifood.edu';
                passField.value = 'rider123';
            } else if (type === 'mirul') {
                userField.value = 'seller@unifood.edu';
                passField.value = 'seller123';
            } else if (type === 'vendor') {
                userField.value = 'albaek@unifood.edu';
                passField.value = 'albaek123';
            } else if (type === 'zus') {
                userField.value = 'zus@unifood.edu';
                passField.value = 'zus123';
            } else {
                userField.value = 'student@university.edu';
                passField.value = 'student123';
            }
        }
    </script>
    <script src="i18n.js"></script>
</body>
</html>
