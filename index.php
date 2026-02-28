<?php
// Bionluk Alıcı İstekleri Bot - Web Paneli
set_time_limit(120);

$action = $_GET['action'] ?? '';
$data = null;
$error = null;

$dataFile = __DIR__ . '/requests.json';
$configFile = __DIR__ . '/config.json';

$defaultUser = '';
$defaultPass = '';
if (file_exists($configFile)) {
    $config = json_decode(file_get_contents($configFile), true);
    if (!empty($config['bionluk']['username'])) $defaultUser = $config['bionluk']['username'];
    if (!empty($config['bionluk']['password'])) $defaultPass = $config['bionluk']['password'];
}

if ($action === 'run_bot') {
    $username = !empty($_POST['username']) ? $_POST['username'] : $defaultUser;
    $password = !empty($_POST['password']) ? $_POST['password'] : $defaultPass;

    // Detaylı sistem kontrolleri
    $checks = [];
    
    // 1. shell_exec kontrolü
    if (!function_exists('shell_exec')) {
        $checks[] = "PHP <code>shell_exec</code> fonksiyonu devre dışı bırakılmış. php.ini dosyasından <code>disable_functions</code> kısmını kontrol edin.";
    }

    // 2. Node.js kontrolü
    if (empty($checks)) {
        $nodeVersion = shell_exec('node -v 2>&1');
        if (!$nodeVersion || !preg_match('/v\d+\./', $nodeVersion)) {
            $checks[] = "Node.js sistemde kurulu görünmüyor veya PATH'e ekli değil. Lütfen Node.js'in yüklü olduğunu kontrol edin.";
        }
    }

    // 3. Dosya kontrolü
    if (!file_exists(__DIR__ . '/bot.js')) {
        $checks[] = "<code>bot.js</code> ana dizinde bulunamadı. Lütfen dosyaların tam olduğunu kontrol edin.";
    }

    // 4. Puppeteer kütüphane kontrolü
    if (!is_dir(__DIR__ . '/node_modules/puppeteer')) {
        $checks[] = "Puppeteer kütüphanesi (node_modules/puppeteer) bulunamadı. Lütfen terminalden <code>npm install</code> komutunu çalıştırın.";
    }

    if (empty($checks)) {
        $cmd = 'node bot.js ' . escapeshellarg($username) . ' ' . escapeshellarg($password) . ' 2>&1';
        $output = shell_exec($cmd);

        if ($output) {
            $parsed = json_decode($output, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                if ($parsed['status'] === 'success') {
                    $data = $parsed['data'];
                } else {
                    $error = "<strong>Bot Hatası:</strong> " . ($parsed['message'] ?? 'Bilinmeyen hata');
                }
            } else {
                // Eğer JSON değilse, muhtemelen bir kütüphane veya sistem hatasıdır
                $error = "<strong>Bot Çalıştırılamadı (Sistem Hatası):</strong><br><pre>" . htmlspecialchars($output) . "</pre>";
                $error .= "<br><small>İpucu: Puppeteer bağımlılıklarının kurulu olduğundan ve yönetici izinlerinden emin olun.</small>";
            }
        } else {
            $error = "Bot çalıştırılamadı. Komut hiçbir çıktı üretmedi. Sistem kısıtlamaları veya bellek yetersizliği olabilir.";
        }
    } else {
        $error = "<strong>Başlatma Öncesi Eksiklik Bulundu:</strong><br><ul style='margin-bottom:0'>";
        foreach ($checks as $c) {
            $error .= "<li>$c</li>";
        }
        $error .= "</ul>";
    }
}

// Read current data
$requestsData = ['lastRun' => 'Hiç Çalışmadı', 'newRequestsFound' => 0, 'requests' => []];
if (file_exists($dataFile)) {
    $content = file_get_contents($dataFile);
    $decoded = json_decode($content, true);
    if ($decoded) {
        $requestsData = $decoded;
    }
}

// Auto-refresh calculation
$now = time();
$lastRunTime = $requestsData['lastRun'] !== 'Hiç Çalışmadı' ? strtotime($requestsData['lastRun']) : 0;
$timeSinceLastRun = $now - $lastRunTime;
$bgClass = $timeSinceLastRun < 300 ? 'status-green' : 'status-red';
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bionluk Alıcı İstekleri Botu</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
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

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #475569;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .flex-form {
            display: flex;
            gap: 15px;
        }

        .flex-form .form-group {
            flex: 1;
        }

        button {
            background-color: #f5222d;
            color: white;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #d4141d;
        }

        .status-box {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .status-green {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .status-red {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .error {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 15px;
            border-radius: 6px;
            margin-top: 20px;
        }

        .request-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .request-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
        }

        .request-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .req-title {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 10px 0;
        }

        .req-desc {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .req-meta {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #475569;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }

        .req-meta span {
            display: flex;
            flex-direction: column;
        }

        .meta-label {
            font-size: 11px;
            text-transform: uppercase;
            color: #94a3b8;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .meta-val {
            font-weight: 700;
            color: #1e293b;
        }

        .user-badge {
            display: inline-block;
            background: #f1f5f9;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #3b82f6;
        }

        .cron-note {
            background: #fff8eb;
            border: 1px solid #fde68a;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 14px;
            color: #92400e;
        }

        pre {
            background: #f8fafc;
            padding: 10px;
            border-radius: 6px;
            overflow-x: auto;
        }

        .badge-new {
            background-color: #f5222d;
            color: white;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
            margin-left: 5px;
            vertical-align: middle;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Ayarlar Linki -->
        <div style="text-align: right; margin-bottom: 10px;">
            <a href="ayarlar.php"
                style="color: #475569; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                ⚙️ Bildirim Ayarları
            </a>
        </div>
        <h1>Bionluk Alıcı İstekleri Radarı 🎯</h1>

        <form action="?action=run_bot" method="post">
            <div class="flex-form">
                <div class="form-group">
                    <label for="username">Kullanıcı Adı / E-posta:</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($defaultUser); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Şifre:</label>
                    <input type="password" id="password" name="password" value="<?php echo htmlspecialchars($defaultPass); ?>" required>
                </div>
            </div>
            <button type="submit">Hemen Botu Çalıştır ve Verileri Çek</button>
        </form>

        <?php if ($error): ?>
            <div class="error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="cron-note">
            <strong>🚀 Otomatik Çalışma (Cron Job) Bilgisi:</strong> Sisteminizin arka planda her 5 dakikada bir
            otomatik veri çekebilmesi için sunucunuzda (veya bilgisayarınızda) Görev Zamanlayıcı / Cron Job ayarı
            yapmanız gerekir. Şunu ekleyebilirsiniz:<br>
            <pre>*/5 * * * * cd c:\laragon\www\bionluk && node bot.js</pre>
        </div>

        <div class="status-box <?php echo $bgClass; ?>">
            <div>
                Son Kontrol:
                <strong><?php echo $requestsData['lastRun'] !== 'Hiç Çalışmadı' ? date('d.m.Y H:i:s', strtotime($requestsData['lastRun'])) : 'Hiç Çalışmadı'; ?></strong>
                <span style="font-size:13px;font-weight:normal;margin-left:15px">
                    Bulunan Son Yeni İstek: <strong><?php echo $requestsData['newRequestsFound']; ?> adet</strong>
                </span>
            </div>
            <div>
                Aktivite:
                <?php echo $timeSinceLastRun < 300 ? '🟢 Aktif (Son 5 dk içinde çalıştı)' : '🔴 Pasif / Manuel tetikleme bekliyor'; ?>
            </div>
        </div>

        <h2>Güncel İstekler (Son 100)</h2>
        <div class="request-grid">
            <?php
            if (!empty($requestsData['requests'])) {
                foreach ($requestsData['requests'] as $req) {
                    $isNew = false;
                    // Eğer data son 5 dakika içinde eklendiyse YENI diyelim (Basit bir kontrol)
                    if (isset($req['dateScraped']) && (time() - strtotime($req['dateScraped'])) < 300) {
                        $isNew = true;
                    }
                    ?>
                    <div class="request-card">
                        <div class="user-badge"><?php echo htmlspecialchars($req['username']); ?></div>
                        <h3 class="req-title">
                            <?php echo htmlspecialchars($req['title']); ?>
                            <?php if ($isNew): ?><span class="badge-new">YENİ</span><?php endif; ?>
                        </h3>
                        <div class="req-desc"><?php echo htmlspecialchars($req['description']); ?></div>
                        <div style="font-size: 12px; color: #888; margin-bottom: 15px;">Yayına Alınma:
                            <?php echo htmlspecialchars($req['date']); ?>
                        </div>

                        <div class="req-meta">
                            <span>
                                <span class="meta-label">Bütçe</span>
                                <span class="meta-val"><?php echo htmlspecialchars($req['budget']); ?></span>
                            </span>
                            <span>
                                <span class="meta-label">Süre</span>
                                <span class="meta-val"><?php echo htmlspecialchars($req['timeframe']); ?></span>
                            </span>
                            <span>
                                <span class="meta-label">Teklifler</span>
                                <span class="meta-val"><?php echo htmlspecialchars($req['offers']); ?></span>
                            </span>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo "<p>Henüz kayıtlı alıcı isteği bulunmuyor.</p>";
            }
            ?>
        </div>
    </div>

    <script>
        // Sayfa otomatik yenileme scripti eklenebilir. Örneğin her 1 dakikada paneli refresh et:
        // setInterval(() => { window.location.reload(); }, 60000);
    </script>
</body>

</html>