const { notifyNewRequests } = require('./notify.js');
const fs = require('fs');
const path = require('path');

const CONFIG_FILE = path.join(__dirname, 'config.json');

async function runTest() {
    let type = process.argv[2]; // telegram, netgsm, email
    if (!type) {
        console.log(JSON.stringify({ status: 'error', message: 'Test tipi belirtilmedi.' }));
        return;
    }

    let config = null;
    if (fs.existsSync(CONFIG_FILE)) {
        config = JSON.parse(fs.readFileSync(CONFIG_FILE, 'utf8'));
    }

    if (!config || !config.notifications) {
        console.log(JSON.stringify({ status: 'error', message: 'Config bulunamadı.' }));
        return;
    }

    // Force enable the specific notification type just for this test
    const originalEnableTelegram = config.notifications.telegram.enabled;
    const originalEnableNetgsm = config.notifications.netgsm.enabled;
    const originalEnableEmail = config.notifications.email.enabled;

    config.notifications.telegram.enabled = type === 'telegram';
    config.notifications.netgsm.enabled = type === 'netgsm';
    config.notifications.email.enabled = type === 'email';

    // Temporary save to config so notifyNewRequests picks it up correctly (if modifying notify.js isn't done, but notify.js reads from file...)
    // Actually, notifyNewRequests reads from file directly. So let's override it or write it back temporarily.
    // Wait, let's just create a mock request and call the internal functions of notify if we exported them, 
    // BUT we didn't export `sendTelegram` etc.
    // Instead, let's just briefly rewrite config.json, test, then restore.
    
    fs.writeFileSync(CONFIG_FILE, JSON.stringify(config, null, 2));

    const mockRequest = [{
        title: '🧪 TEST BİLDİRİMİ',
        budget: '500 TL',
        timeframe: 'Birkaç Gün İçinde',
        offers: '0',
        description: 'Bu bir test bildirimidir. Sisteminizin doğru çalışıp çalışmadığını kontrol etmek için gönderilmiştir.',
        username: 'BionlukBot'
    }];

    try {
        await notifyNewRequests(mockRequest);
        
        // Restore config
        config.notifications.telegram.enabled = originalEnableTelegram;
        config.notifications.netgsm.enabled = originalEnableNetgsm;
        config.notifications.email.enabled = originalEnableEmail;
        fs.writeFileSync(CONFIG_FILE, JSON.stringify(config, null, 2));

        console.log(JSON.stringify({ status: 'success', message: 'Test bildirimi başarıyla tetiklendi. Lütfen ilgili platformu kontrol edin.' }));
    } catch (e) {
        // Restore config
        config.notifications.telegram.enabled = originalEnableTelegram;
        config.notifications.netgsm.enabled = originalEnableNetgsm;
        config.notifications.email.enabled = originalEnableEmail;
        fs.writeFileSync(CONFIG_FILE, JSON.stringify(config, null, 2));

        console.log(JSON.stringify({ status: 'error', message: e.toString() }));
    }
}

runTest();
