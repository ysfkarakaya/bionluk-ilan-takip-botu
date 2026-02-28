const axios = require('axios');
const nodemailer = require('nodemailer');
const fs = require('fs');
const path = require('path');

const CONFIG_FILE = path.join(__dirname, 'config.json');

function getConfig() {
    if (fs.existsSync(CONFIG_FILE)) {
        try {
            return JSON.parse(fs.readFileSync(CONFIG_FILE, 'utf8'));
        } catch(e) {
            return null;
        }
    }
    return null;
}

async function sendTelegram(config, text) {
    if (!config || !config.enabled || !config.botToken || !config.chatId) return;
    try {
        const url = `https://api.telegram.org/bot${config.botToken}/sendMessage`;
        await axios.post(url, {
            chat_id: config.chatId,
            text: text,
            parse_mode: 'HTML'
        });
        console.log("Telegram notification sent!");
    } catch (e) {
        console.error('Telegram Error:', e.message);
    }
}

async function sendNetgsm(config, text) {
    if (!config || !config.enabled || !config.usercode || !config.password || !config.phone) return;
    try {
        // Build XML for NetGSM
        const xml = `<?xml version="1.0"?>
<mainbody>
    <header>
        <usercode>${config.usercode}</usercode>
        <password>${config.password}</password>
        <msgheader>${config.header}</msgheader>
    </header>
    <body>
        <msg><![CDATA[${text}]]></msg>
        <no>${config.phone}</no>
    </body>
</mainbody>`;

        const response = await axios.post('https://api.netgsm.com.tr/sms/send/xml', xml, {
            headers: { 'Content-Type': 'application/xml' }
        });
        console.log("NetGSM notification sent!", response.data);
    } catch (e) {
        console.error('NetGSM Error:', e.message);
    }
}

async function sendEmail(config, subject, html) {
    if (!config || !config.enabled || !config.user || !config.pass || !config.to) return;
    try {
        const transporter = nodemailer.createTransport({
            host: config.host || "smtp.gmail.com",
            port: config.port || 587,
            secure: config.secure || false, 
            auth: {
                user: config.user,
                pass: config.pass
            }
        });
        await transporter.sendMail({
            from: `"Bionluk Bot" <${config.user}>`,
            to: config.to,
            subject: subject,
            html: html
        });
        console.log("Email notification sent!");
    } catch (e) {
        console.error('Email Error:', e.message);
    }
}

async function notifyNewRequests(requests) {
    if (!requests || requests.length === 0) return;
    const configData = getConfig();
    if (!configData || !configData.notifications) return;

    for (const req of requests) {
        // HTML formatting for Telegram and Email
        const telegramText = `🔥 <b>YENİ ALICI İSTEĞİ</b> 🔥\n\n<b>Başlık:</b> ${req.title}\n<b>Bütçe:</b> ${req.budget}\n<b>Süre:</b> ${req.timeframe}\n<b>Teklifler:</b> ${req.offers}\n\n<b>Açıklama:</b>\n${req.description}\n\n<b>Kullanıcı:</b> ${req.username}`;
        
        // Plain text for SMS (Limit to ~150 chars usually)
        let smsText = `BIONLUK İLAN: ${req.title} |\nButçė: ${req.budget}\nToplam Teklif: ${req.offers}`;
        
        const emailHtml = `
            <div style="font-family: Arial, sans-serif; padding: 20px; color: #333;">
                <h2 style="color: #f5222d;">🔥 Yeni Alıcı İsteği Bulundu</h2>
                <div style="background: #f1f5f9; padding: 15px; border-radius: 8px;">
                    <h3 style="margin-top: 0;">${req.title}</h3>
                    <p><strong>Bütçe:</strong> <span style="color: green;">${req.budget}</span></p>
                    <p><strong>Süre:</strong> ${req.timeframe}</p>
                    <p><strong>Teklifler:</strong> ${req.offers}</p>
                    <p><strong>Kullanıcı:</strong> ${req.username}</p>
                </div>
                <h4>Açıklama:</h4>
                <p style="white-space: pre-wrap;">${req.description}</p>
                <hr style="border:0; border-top:1px solid #ddd;" />
                <p style="font-size: 12px; color: #777;">Bu mesaj Bionluk Bot tarafından otomatik gönderilmiştir.</p>
            </div>
        `;

        await Promise.all([
            sendTelegram(configData.notifications.telegram, telegramText),
            sendNetgsm(configData.notifications.netgsm, smsText),
            sendEmail(configData.notifications.email, `🔥 Bionluk: ${req.title}`, emailHtml)
        ]);
        
        // Wait 1s between notifications to prevent API rate limits if there are many new requests
        await new Promise(r => setTimeout(r, 1000));
    }
}

async function notifyError(errorMessage) {
    const configData = getConfig();
    if (!configData || !configData.notifications) return;

    const telegramText = `🚨 <b>BIONLUK BOT HATASI</b> 🚨\n\nBot çalışırken bir sorunla karşılaştı:\n<code>${errorMessage}</code>\n\nLütfen paneli veya Bionluk hesabınızı kontrol edin.`;
    const smsText = `BIONLUK BOT HATA: Lutfen paneli ve bionluk hesabinizi kontrol edin.`;
    const emailHtml = `
        <div style="font-family: Arial, sans-serif; padding: 20px; color: #333;">
            <h2 style="color: #f5222d;">🚨 Bionluk Bot Uyarısı</h2>
            <div style="background: #fee2e2; border: 1px solid #fecaca; padding: 15px; border-radius: 8px;">
                <p>Bot alıcı isteklerini çekerken aşağıdaki hatayla karşılaştı:</p>
                <pre style="background: #fff; padding: 10px; border-radius: 4px; overflow-x: auto;">${errorMessage}</pre>
                <p>Olası sebepler:</p>
                <ul>
                    <li>Bionluk şifreniz değişmiş olabilir.</li>
                    <li>Sistem geçici bir Captcha/Bulmaca doğrulaması istemiş olabilir.</li>
                    <li>Bionluk sitesinde geçici bir kesinti olabilir.</li>
                </ul>
                <p>Lütfen web panelinize girerek durumu veya şifrenizi kontrol edin.</p>
            </div>
            <p style="font-size: 11px; color: #777; margin-top:20px;">Bu mesaj spam olmaması için aynı arıza devam ettiği sürece 12 saatte bir gönderilecektir.</p>
        </div>
    `;

    await Promise.all([
        sendTelegram(configData.notifications.telegram, telegramText),
        sendNetgsm(configData.notifications.netgsm, smsText),
        sendEmail(configData.notifications.email, `🚨 Bionluk Bot Hatası!`, emailHtml)
    ]);
}

module.exports = { notifyNewRequests, notifyError };
