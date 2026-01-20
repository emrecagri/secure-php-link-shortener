# 🚀 High-Performance Custom Link Shortener & Analytics Engine

![Language](https://img.shields.io/badge/Language-PHP%208-777BB4?style=flat&logo=php&logoColor=white)
![Database](https://img.shields.io/badge/Database-SQLite3%20(WAL)-003B57?style=flat&logo=sqlite&logoColor=white)
![License](https://img.shields.io/badge/License-GNU%20GPLv3-blue.svg)

[🇹🇷 Türkçe](#-türkçe) | [🇬🇧 English](#-english)

---

## 🇹🇷 Türkçe

### 📌 Proje Hakkında

Bu proje, herhangi bir hazır framework kullanılmadan **Saf (Native) PHP** ile geliştirilmiş, yüksek performanslı ve siber güvenlik odaklı bir URL kısaltma servisidir.

Geleneksel veritabanı sunucularına (MySQL/PostgreSQL) ihtiyaç duymadan, **SQLite (WAL Modu)** mimarisi üzerinde çalışan sistem; milisaniyeler mertebesinde yönlendirme hızı sunarken, aynı zamanda gelişmiş bir **Saldırı Tespit Sistemi (IDS)** gibi davranarak linklerinizi ve trafiğinizi korur.

### ✨ Temel Teknik Özellikler

#### 1. Mimari ve Performans
* **Zero-Dependency (Sıfır Bağımlılık):** Framework yükü olmadan, Saf PHP 8.x ile yazılarak maksimum işlem hızı (overhead minimize edildi).
* **Veritabanı Optimizasyonu:** SQLite **WAL (Write-Ahead Logging)** modu ile yüksek trafik altında eş zamanlı okuma/yazma performansı.

![image](screenshots/tr/1.png)

#### 2. Gelişmiş Güvenlik Katmanı (WAF & IDS)
* **Kademeli Erişim Kontrolü (ACL):** Link bazlı şifreleme (Bcrypt), Son Kullanma Tarihi (TTL) ve IP Whitelist/Blacklist.
* **Anti-Flood Koruması:** DoS saldırılarını ve bot trafiğini engelleyen oturum tabanlı hız sınırlama.
* **Brute-Force Koruması:** Şifreli linklere yapılan hatalı denemelerde yapay gecikme (delay) mekanizması.

![image](screenshots/tr/2.png)
![image](screenshots/tr/3.png)

#### 3. Olay Güdümlü Bildirimler (Telegram API)
* **Gerçek Zamanlı İstihbarat:** Sistemdeki kritik olaylar (yeni link, saldırı denemesi vb.) **Telegram Bot API** ile anlık olarak yöneticiye raporlanır.
* **Saldırı Tespiti:** Şifreli linklere yapılan hatalı girişlerde; saldırganın IP adresi, denediği şifre ve User-Agent bilgisi raporlanır.

![image](screenshots/tr/4.png)

#### 4. Forensic Loglama & Analiz
* **Detaylı Trafik Analizi:** Ziyaretçilerin IP, User-Agent, Referrer ve tüm HTTP Header bilgileri ham veri olarak saklanır.
* **RESTful API:** 3. parti araçlar (örn. Apple Shortcuts) için Token tabanlı güvenli API uç noktası.

![image](screenshots/tr/5.png)
![image](screenshots/tr/6.png)
![image](screenshots/tr/7.png)
![image](screenshots/tr/8.png)


### 🛠 Kullanılan Teknolojiler

* **Backend:** PHP 8 (Native), cURL
* **Database:** SQLite3 (WAL Mode Enabled)
* **Frontend:** HTML5, CSS3 (Responsive Admin UI)
* **Integration:** Telegram Bot API, Custom REST API

### 🚀 Kurulum (Local)

1.  Repoyu klonlayın:
    ```bash
    git clone [https://github.com/emrecagri/secure-php-link-shortener.git)
    ```
2.  PHP sunucusunu başlatın:
    ```bash
    php -S localhost:8000
    ```
3.  `config.php` dosyasını düzenleyerek Telegram API anahtarlarınızı girin.

---

## 🇬🇧 English

### 📌 Executive Summary

A lightweight, secure, and framework-free link management system built with **Native PHP**. Designed to operate without heavy database servers like MySQL, this project utilizes a highly optimized **SQLite (WAL Mode)** architecture.

It serves not only as a URL shortener but also as a traffic monitoring tool with integrated **Intrusion Detection (IDS)** capabilities, ensuring ultra-low latency redirection and robust security.

### ✨ Key Technical Features

#### 1. Architecture & Performance
* **Zero-Dependency Core:** Built with pure PHP 8.x to eliminate framework overhead, ensuring maximum execution speed.
* **Database Optimization:** Configured with **SQLite Write-Ahead Logging (WAL)** mode to handle high concurrency and prevent database locks.

![image](screenshots/en/1.png)

#### 2. Security Architecture (WAF & IDS)
* **Granular Access Control:** Password protection (Bcrypt), Time-to-Live (TTL) expiration, and IP Whitelisting/Blacklisting.
* **Anti-Flood Mechanism:** Session-based rate-limiting algorithm to mitigate DoS attacks and abusive bot traffic.
* **Brute-Force Mitigation:** Artificial delay injection for failed authentication attempts.

![image](screenshots/en/2.png)
![image](screenshots/en/3.png)

#### 3. Event-Driven Notification System
* **Real-Time Intelligence:** Integrated with **Telegram Bot API** to push instant alerts for critical system events.
* **Intrusion Detection:** Detects and reports **failed password attempts**, capturing the intruder’s IP, payload, and device fingerprint.

![image](screenshots/en/4.png)

#### 4. Forensic Logging & Analytics
* **Deep Traffic Analysis:** Captures granular visitor data including IP addresses, User-Agents, and full HTTP Headers for security auditing.
* **RESTful API:** Secure, token-based API endpoint for third-party integrations and automation tools.

![image](screenshots/en/5.png)
![image](screenshots/en/6.png)
![image](screenshots/en/7.png)
![image](screenshots/en/8.png)

### 🛠 Tech Stack

* **Backend:** PHP 8 (Native), cURL Library
* **Database:** SQLite3 (WAL Mode Enabled)
* **Frontend:** HTML5, CSS3 (Responsive Admin UI)
* **Integration:** Telegram Bot API, Custom REST API

### 🚀 Installation (Local)

1.  Clone the repository:
    ```bash
    git clone [https://github.com/emrecagri/secure-php-link-shortener.git)
    ```
2.  Start the PHP built-in server:
    ```bash
    php -S localhost:8000
    ```
3.  Configure your Telegram API keys in `config.php`.

---

## 📄 License

This project is licensed under the GNU General Public License v3.0 (GPLv3). See the [LICENSE](LICENSE) file for details.
