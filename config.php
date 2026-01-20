<?php
// --- SAAT DİLİMİ ---
date_default_timezone_set('Europe/Istanbul');

// --- GENEL AYARLAR ---
define('SITE_URL', 'https://WEBSITE_URL'); 
define('API_TOKEN', 'API_TOKEN_ENTER_HERE'); 
define('ADMIN_USER', 'ENTER_USERNAME_HERE');
define('ADMIN_PASS', 'ENTER_PASSWORD_HERE'); 

// --- TELEGRAM AYARLARI ---
define('TG_BOT_TOKEN', 'TELEGRAM_TOKEN_ENTER_HERE');
define('TG_CHAT_ID', 'CHAT_ID_ENTER_HERE');

// --- VERİTABANI ---
define('DB_FILE', __DIR__ . '/database.sqlite');

// --- YARDIMCI FONKSİYONLAR ---
function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// IP Adresi Bulucu
function get_ip() {
    return $_SERVER["HTTP_CF_CONNECTING_IP"] ?? $_SERVER["REMOTE_ADDR"] ?? '0.0.0.0';
}

// Global Telegram Fonksiyonu (Hem Admin Hem Motor Kullanır)
function send_telegram($msg) {
    if (TG_BOT_TOKEN === 'TOKEN_BURAYA') return;
    $url = "https://api.telegram.org/bot" . TG_BOT_TOKEN . "/sendMessage";
    $postData = [
        'chat_id' => TG_CHAT_ID, 
        'text' => $msg, 
        'parse_mode' => 'HTML', 
        'disable_web_page_preview' => true
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 1); 
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
    curl_exec($ch);
    curl_close($ch);
}

if (!function_exists('getallheaders')) {
    function getallheaders() {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
            }
        }
        return $headers;
    }
}
?>