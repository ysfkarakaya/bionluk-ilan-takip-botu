<?php
$configFile = __DIR__ . '/config.json';

if (!file_exists($configFile)) {
    die("config.json dosyası bulunamadı.");
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    // Generate new config array based on POST data safely
    $newConfig = [
        "bionluk" => [
            "username" => $_POST['bio_username'] ?? '',
            "password" => $_POST['bio_password'] ?? ''
        ],
        "notifications" => [
            "telegram" => [
                "enabled" => isset($_POST['tg_enabled']) && $_POST['tg_enabled'] === '1',
                "botToken" => $_POST['tg_token'] ?? '',
                "chatId" => $_POST['tg_chat'] ?? ''
            ],
            "netgsm" => [
                "enabled" => isset($_POST['ng_enabled']) && $_POST['ng_enabled'] === '1',
                "usercode" => $_POST['ng_user'] ?? '',
                "password" => $_POST['ng_pass'] ?? '',
                "header" => $_POST['ng_header'] ?? '',
                "phone" => $_POST['ng_phone'] ?? ''
            ],
            "email" => [
                "enabled" => isset($_POST['em_enabled']) && $_POST['em_enabled'] === '1',
                "host" => $_POST['em_host'] ?? 'smtp.gmail.com',
                "port" => (int) ($_POST['em_port'] ?? 587),
                "secure" => isset($_POST['em_secure']) && $_POST['em_secure'] === '1',
                "user" => $_POST['em_user'] ?? '',
                "pass" => $_POST['em_pass'] ?? '',
                "to" => $_POST['em_to'] ?? ''
            ]
        ]
    ];

    file_put_contents($configFile, json_encode($newConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    $message = "Ayarlar başarıyla kaydedildi.";
}

// Load current config
$config = json_decode(file_get_contents($configFile), true);
$tg = $config['notifications']['telegram'] ?? [];
$ng = $config['notifications']['netgsm'] ?? [];
$em = $config['notifications']['email'] ?? [];
$bio = $config['bionluk'] ?? [];

$testMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_type'])) {
    $testType = escapeshellarg($_POST['test_type']);
    $cmd = 'node test_notify.js ' . $testType . ' 2>&1';
    $output = shell_exec($cmd);

    if ($output) {
        $testMessage = "<strong>Bilgi:</strong><br><pre style='background:#f8fafc;padding:10px;border-radius:4px;font-size:12px;margin-top:10px'>" . htmlspecialchars($output) . "</pre>";
    } else {
        $testMessage = "Test sırasında bir hata oluştu. Node.js çalıştırılamadı veya çıktı vermedi.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bildirim Ayarları</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #f5222d;
            text-align: center;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 15px;
        }

        .msg {
            background: #dcfce7;
            color: #166534;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #bbf7d0;
            font-weight: bold;
            text-align: center;
        }

        .card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 10px;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.2rem;
            color: #334155;
        }

        /* Toggle Switch */
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 26px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #cbd5e1;
            transition: .4s;
            border-radius: 26px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: #f5222d;
        }

        input:checked+.slider:before {
            transform: translateX(24px);
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #475569;
            font-size: 0.9rem;
        }

        input[type="text"],
        input[type="password"],
        input[type="number"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-sizing: border-box;
        }

        button {
            background-color: #1e293b;
            color: white;
            border: none;
            padding: 15px 20px;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #0f172a;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #3b82f6;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <a href="index.php" class="back-link">← Ana Panele Dön</a>
        <h1>Bildirim Ayarları</h1>

        <?php if ($message): ?>
            <div class="msg">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <?php if ($testMessage): ?>
            <div class="msg" style="background: #e0f2fe; color: #0369a1; border-color: #bae6fd; text-align: left;">
                <?php echo $testMessage; ?>
            </div>
        <?php endif; ?>

        <form action="" method="post" id="settingsForm">

            <!-- BIONLUK HESAP BİLGİLERİ -->
            <div class="card">
                <div class="card-header">
                    <h2>Bionluk Hesap Bilgileri</h2>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Kullanıcı Adı veya E-Posta</label>
                        <input type="text" name="bio_username"
                            value="<?php echo htmlspecialchars($bio['username'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Şifre</label>
                        <input type="password" name="bio_password"
                            value="<?php echo htmlspecialchars($bio['password'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- TELEGRAM -->
            <div class="card">
                <div class="card-header">
                    <h2>Telegram Bildirimleri</h2>
                    <label class="switch">
                        <input type="hidden" name="tg_enabled" value="0">
                        <input type="checkbox" name="tg_enabled" value="1" <?php echo !empty($tg['enabled']) ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Bot Token (örnek: 1234:ABC...)</label>
                        <input type="text" name="tg_token"
                            value="<?php echo htmlspecialchars($tg['botToken'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Chat ID</label>
                        <input type="text" name="tg_chat" value="<?php echo htmlspecialchars($tg['chatId'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row" style="margin-top: 15px;">
                    <button type="submit" name="test_type" value="telegram"
                        style="background-color: #3b82f6; width: auto; padding: 10px 15px; font-size: 14px; border-radius: 4px;"
                        onclick="document.forms['settingsForm'].action='?action=test_telegram';">✈️ Telegram Test
                        Gönder</button>
                </div>
            </div>

            <!-- NETGSM -->
            <div class="card">
                <div class="card-header">
                    <h2>NetGSM (SMS) Bildirimleri</h2>
                    <label class="switch">
                        <input type="hidden" name="ng_enabled" value="0">
                        <input type="checkbox" name="ng_enabled" value="1" <?php echo !empty($ng['enabled']) ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Usercode</label>
                        <input type="text" name="ng_user"
                            value="<?php echo htmlspecialchars($ng['usercode'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="ng_pass"
                            value="<?php echo htmlspecialchars($ng['password'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Mesaj Başlığı (Header)</label>
                        <input type="text" name="ng_header" value="<?php echo htmlspecialchars($ng['header'] ?? ''); ?>"
                            maxlength="11">
                    </div>
                    <div class="form-group">
                        <label>Hedef Telefon No (örn: 5551234567)</label>
                        <input type="text" name="ng_phone" value="<?php echo htmlspecialchars($ng['phone'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row" style="margin-top: 15px;">
                    <button type="submit" name="test_type" value="netgsm"
                        style="background-color: #eab308; color: #000; width: auto; padding: 10px 15px; font-size: 14px; border-radius: 4px;"
                        onclick="document.forms['settingsForm'].action='?action=test_netgsm';">💬 SMS Test
                        Gönder</button>
                </div>
            </div>

            <!-- E-POSTA -->
            <div class="card">
                <div class="card-header">
                    <h2>E-Posta Bildirimleri</h2>
                    <label class="switch">
                        <input type="hidden" name="em_enabled" value="0">
                        <input type="checkbox" name="em_enabled" value="1" <?php echo !empty($em['enabled']) ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>SMTP Host</label>
                        <input type="text" name="em_host"
                            value="<?php echo htmlspecialchars($em['host'] ?? 'smtp.gmail.com'); ?>">
                    </div>
                    <div class="form-group">
                        <label>SMTP Port</label>
                        <input type="number" name="em_port" value="<?php echo htmlspecialchars($em['port'] ?? 587); ?>">
                    </div>
                    <div class="form-group" style="flex: 0.5;">
                        <label>SSL/TLS (Secure)</label>
                        <label class="switch" style="margin-top:5px;">
                            <input type="hidden" name="em_secure" value="0">
                            <input type="checkbox" name="em_secure" value="1" <?php echo !empty($em['secure']) ? 'checked' : ''; ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>SMTP Kullanıcı (Emailiniz)</label>
                        <input type="text" name="em_user" value="<?php echo htmlspecialchars($em['user'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>SMTP Şifre (Uygulama Şifresi)</label>
                        <input type="password" name="em_pass"
                            value="<?php echo htmlspecialchars($em['pass'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Bildirim Gidecek Adres (Kime gönderilsin?)</label>
                    <input type="text" name="em_to" value="<?php echo htmlspecialchars($em['to'] ?? ''); ?>">
                </div>
                <div class="form-row" style="margin-top: 15px;">
                    <button type="submit" name="test_type" value="email"
                        style="background-color: #ef4444; width: auto; padding: 10px 15px; font-size: 14px; border-radius: 4px;"
                        onclick="document.forms['settingsForm'].action='?action=test_email';">📧 E-Posta Test
                        Gönder</button>
                </div>
            </div>

            <button type="submit" name="save_settings" value="1" style="background-color: #10b981; margin-top:10px;">💾
                Ayarları Kaydet</button>
        </form>
    </div>
</body>

</html>