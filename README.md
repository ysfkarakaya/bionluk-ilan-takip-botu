# Bionluk Alıcı İstekleri Botu 🎯

Bionluk "Alıcı İstekleri" sayfasını sizin yerinize takip eden ve yeni bir iş fırsatı (ilan) açıldığında size anında **Telegram, SMS veya E-Posta** ile bildirim gönderen web tabanlı bir araçtır.

## � Kurulum

Sunucunuzda **PHP (8.x)** ve **Node.js** kurulu olmalıdır.
Terminali açıp proje klasöründe şu komutu çalıştırarak gerekli kütüphaneleri yükleyin:

```bash
npm install puppeteer axios nodemailer
```

## ⚙️ Ayarlar ve Kullanım

1. Projeyi yerel veya uzak bir web sunucusunda barındırın ve tarayıcıdan açın.
2. Sağ üstten **⚙️ Bildirim Ayarları** menüsüne girin.
3. Bionluk kullanıcı adı ve şifrenizi girin.
4. Haber almak istediğiniz kanalları (Telegram, E-Posta, SMS) aktif edip bilgilerinizi girin ve **Ayarları Kaydet** butonuna basın. (Butonların altındaki "Test Gönder" seçenekleriyle sistemin çalışıp çalışmadığını test edebilirsiniz).
5. Ana panele dönüp **Hemen Botu Çalıştır ve Verileri Çek** diyerek test edebilirsiniz.

## 🔄 Otomatik Çalıştırma (Önerilen)

Botun arka planda sessizce her 5 dakikada bir çalışması ve size sadece "yeni" ilanları bildirmesi için Windows Görev Zamanlayıcısına (veya Linux Cron) şu komutu eklemeniz yeterlidir:

```bash
cd projenin_klasor_yolu && node bot.js
```

Hepsi bu kadar! Artık işleri bilgisayar başında veya Bionluk'a girerek beklemenize gerek yok. Fırsat geldiğinde bot cebinize ulaştıracaktır.
