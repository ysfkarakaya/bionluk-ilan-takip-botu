const puppeteer = require('puppeteer');
const fs = require('fs');
const path = require('path');
const { notifyNewRequests, notifyError } = require('./notify.js');

const DATA_FILE = path.join(__dirname, 'requests.json');
const COOKIE_FILE = path.join(__dirname, 'cookies.json');
const ERROR_STATE_FILE = path.join(__dirname, 'error_state.json');

(async () => {
    let username = process.argv[2] || '';
    let password = process.argv[3] || '';
    
    // Load config fallback
    const configPath = path.join(__dirname, 'config.json');
    if (fs.existsSync(configPath)) {
        try {
            const config = JSON.parse(fs.readFileSync(configPath, 'utf8'));
            if (!username && config.bionluk && config.bionluk.username) username = config.bionluk.username;
            if (!password && config.bionluk && config.bionluk.password) password = config.bionluk.password;
        } catch(e) {}
    }

    // Default fallbacks if both argv and config are empty
    if(!username) username = 'ykyazilimm';
    if(!password) password = 'kartal123';

    try {
        const browser = await puppeteer.launch({
            headless: 'new',
            args: ['--no-sandbox', '--disable-setuid-sandbox']
        });
        const page = await browser.newPage();
        await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/115.0.0.0 Safari/537.36');
        
        // Try to load cookies first
        let loggedIn = false;
        if (fs.existsSync(COOKIE_FILE)) {
            const cookiesString = fs.readFileSync(COOKIE_FILE, 'utf8');
            try {
                const cookies = JSON.parse(cookiesString);
                await page.setCookie(...cookies);
                await page.goto('https://bionluk.com/panel/alici-istekleri', { waitUntil: 'domcontentloaded' });
                // Check if we are actually logged in (e.g. login form doesn't appear)
                if (await page.$('a[href="/login"]') === null) {
                    loggedIn = true;
                }
            } catch(e) {}
        }

        if (!loggedIn) {
            // Need to login
            await page.goto('https://bionluk.com/login', { waitUntil: 'domcontentloaded' });
            await page.waitForSelector('input[placeholder*="E-posta"]');
            const textInputs = await page.$$('input[placeholder*="E-posta"]');
            if (textInputs.length > 0) {
                await textInputs[0].type(username);
            }
            
            const passwordInputs = await page.$$('input[type="password"]');
            if (passwordInputs.length > 0) {
                await passwordInputs[0].type(password);
            }
            
            const buttons = await page.$$('button');
            let loginClicked = false;
            for (const btn of buttons) {
                const text = await page.evaluate(el => el.textContent, btn);
                if (text.toLowerCase().includes('giriş') || text.toLowerCase().includes('login')) {
                    await btn.click();
                    loginClicked = true;
                    break;
                }
            }
            
            if (!loginClicked) {
                await page.keyboard.press('Enter');
            }
            
            await page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 15000 }).catch(() => {});
            
            // Save cookies for next time
            const cookies = await page.cookies();
            fs.writeFileSync(COOKIE_FILE, JSON.stringify(cookies));
            
            // Go to buyer requests
            await page.goto('https://bionluk.com/panel/alici-istekleri', { waitUntil: 'networkidle2' });
        }

        // Wait a bit for dynamic content to load
        await new Promise(resolve => setTimeout(resolve, 3000));
        
        // Scrape the requests
        const scrapedRequests = await page.evaluate(() => {
            const results = [];
            const items = document.querySelectorAll('.request-box');
            
            items.forEach(el => {
                const titleEl = el.querySelector('.body-title');
                const descEl = el.querySelector('.body-text');
                const userEl = el.querySelector('.username');
                
                const budgetEl = el.querySelector('.foot-right .item:nth-child(1) .foot-value');
                const timeEl = el.querySelector('.foot-right .item:nth-child(2) .foot-value');
                const offerEl = el.querySelector('.foot-right .item:nth-child(3) .foot-value');
                const dateEl = el.querySelector('.foot-date');
                
                if (titleEl && titleEl.innerText.trim() !== '') {
                    results.push({
                        id: titleEl.innerText.trim() + '-' + (userEl ? userEl.innerText.trim() : ''),
                        title: titleEl.innerText.trim(),
                        description: descEl ? descEl.innerText.trim() : '',
                        username: userEl ? userEl.innerText.trim() : 'Anonim',
                        budget: budgetEl ? budgetEl.innerText.trim() : 'Belirtilmedi',
                        timeframe: timeEl ? timeEl.innerText.trim() : 'Belirtilmedi',
                        offers: offerEl ? offerEl.innerText.trim() : '0',
                        date: dateEl ? dateEl.innerText.trim() : '',
                        dateScraped: new Date().toISOString()
                    });
                }
            });
            return results;
        });
        
        // Read previous data
        let previousData = { lastRun: null, newRequestsFound: 0, requests: [] };
        if (fs.existsSync(DATA_FILE)) {
            try {
                previousData = JSON.parse(fs.readFileSync(DATA_FILE, 'utf8'));
            } catch(e) {}
        }
        
        // Compare and find newbies
        let newCount = 0;
        let newRequestsForNotification = [];
        const existingIds = previousData.requests.map(r => r.id);
        
        for (const req of scrapedRequests) {
            if (!existingIds.includes(req.id)) {
                newCount++;
                previousData.requests.unshift(req); // Add to top
                newRequestsForNotification.push(req);
            }
        }
        
        // Keep only top 100 to avoid giant file
        if (previousData.requests.length > 100) {
            previousData.requests = previousData.requests.slice(0, 100);
        }
        
        previousData.lastRun = new Date().toISOString();
        previousData.newRequestsFound = newCount;
        
        // Save back
        fs.writeFileSync(DATA_FILE, JSON.stringify(previousData, null, 2));

        // Notify if there are new requests
        if (newRequestsForNotification.length > 0) {
            await notifyNewRequests(newRequestsForNotification);
        }
        
        // Everything worked properly, clear error state if exists
        if (fs.existsSync(ERROR_STATE_FILE)) {
            fs.unlinkSync(ERROR_STATE_FILE);
        }

        console.log(JSON.stringify({
            status: 'success',
            data: {
                title: await page.title(),
                url: page.url(),
                scrapedCount: scrapedRequests.length,
                newCount: newCount,
                lastRun: previousData.lastRun
            }
        }));
        
        await browser.close();
    } catch (error) {
        // Evaluate if we should send alert
        let shouldNotify = true;
        if (fs.existsSync(ERROR_STATE_FILE)) {
            const stat = fs.statSync(ERROR_STATE_FILE);
            const hoursSinceLastErr = (Date.now() - stat.mtimeMs) / (1000 * 60 * 60);
            if (hoursSinceLastErr < 12) {
                shouldNotify = false; // spam prevention (1 notify per 12 hours)
            }
        }
        
        if (shouldNotify) {
            fs.writeFileSync(ERROR_STATE_FILE, JSON.stringify({ error: error.toString(), time: new Date().toISOString() }));
            await notifyError(error.toString()).catch(() => {});
        }

        console.log(JSON.stringify({
            status: 'error',
            message: error.toString()
        }));
    }
})();
