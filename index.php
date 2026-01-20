<?php

require_once __DIR__ . '/config.php';

// Hataları Gizle (Canlı Ortam)
error_reporting(0);
ini_set('display_errors', 0);

session_start();

// 1. FLOOD KORUMASI
$ip_key = 'req_limit_' . ($_SERVER['REMOTE_ADDR'] ?? '000');
$now = microtime(true);
if (!isset($_SESSION[$ip_key])) $_SESSION[$ip_key] = [];
$_SESSION[$ip_key] = array_filter($_SESSION[$ip_key], function($t) use ($now) { return ($now - $t) < 1; });
$_SESSION[$ip_key][] = $now;

if (count($_SESSION[$ip_key]) > 15) { 
    http_response_code(429); die("Too Many Requests.");
}

// 2. VERİTABANI BAĞLANTISI
try {
    $db = new SQLite3(DB_FILE, SQLITE3_OPEN_READWRITE); 
    $db->busyTimeout(2000);
    $db->exec('PRAGMA journal_mode = WAL;');
} catch (Exception $e) { 
    header("Location: ".SITE_URL."/admin.php"); exit; 
}

// --- API KISALTMA MODU ---
if (isset($_GET['token']) && $_GET['token'] === API_TOKEN) {
    header('Content-Type: text/plain; charset=utf-8');
    $url = $_GET['link'] ?? '';
    if (empty($url) || !filter_var(strpos($url, 'http')===0?$url:"https://$url", FILTER_VALIDATE_URL)) die("Error: Invalid URL");

    $slug = "";
    if (!empty($_GET['ozel'])) {
        $slug = preg_replace('/[^a-zA-Z0-9-_]/', '', $_GET['ozel']);
        if($db->querySingle("SELECT 1 FROM links WHERE slug='$slug'")) die("Error: Slug taken");
    } else {
        for($i=0;$i<5;$i++){
            $rnd = substr(str_shuffle("abcdefghjkmnpqrstuvwxyz23456789"), 0, 4);
            if(!$db->querySingle("SELECT 1 FROM links WHERE slug='$rnd'")) { $slug=$rnd; break; }
        }
    }
    
    $pass = !empty($_GET['sifre']) ? password_hash($_GET['sifre'], PASSWORD_DEFAULT) : null;
    $exp = (!empty($_GET['sure']) && is_numeric($_GET['sure'])) ? date('Y-m-d H:i:s', strtotime("+".intval($_GET['sure'])." days")) : null;
    $created_at = date('Y-m-d H:i:s');

    $stmt = $db->prepare("INSERT INTO links (slug, long_url, password, expires_at, created_at) VALUES (:s, :l, :p, :e, :c)");
    $stmt->bindValue(':s', $slug); 
    $stmt->bindValue(':l', preg_match("~^(?:f|ht)tps?://~i",$url)?$url:"https://".$url);
    $stmt->bindValue(':p', $pass); 
    $stmt->bindValue(':e', $exp);
    $stmt->bindValue(':c', $created_at);
    
    if ($stmt->execute()) {
        echo SITE_URL . '/' . $slug;
        // TELEGRAM BİLDİRİMİ (API İLE OLUŞTURULDU)
        $tg_msg = "🤖 <b>YENİ LİNK (API)</b>\n";
        $tg_msg .= "🔗 <b>Kısa:</b> ".SITE_URL."/$slug\n";
        $tg_msg .= "🎯 <b>Hedef:</b> $url\n";
        $tg_msg .= "👤 <b>IP:</b> ".get_ip()."\n";
        $tg_msg .= "🕒 <b>Tarih:</b> $created_at";
        send_telegram($tg_msg);
    } else {
        echo "Error: DB Write";
    }
    exit;
}

// --- YÖNLENDİRME MODU ---
if (isset($_GET['q'])) {
    $slug = $_GET['q'];
    $stmt = $db->prepare("SELECT * FROM links WHERE slug = :s");
    $stmt->bindValue(':s', $slug);
    $res = $stmt->execute();
    $row = $res->fetchArray(SQLITE3_ASSOC);

    if (!$row) { http_response_code(404); die("Link bulunamadı."); }
    if ($row['expires_at'] && strtotime($row['expires_at']) < time()) die("Bu linkin süresi doldu.");

    $ip = get_ip();
    
    // IP KONTROLLERİ
    $g_block = $db->querySingle("SELECT value FROM settings WHERE key='blocked_ips'") ?: "";
    if (strpos($g_block, $ip) !== false) die("Erişim Reddedildi (Firewall).");
    if (!empty($row['blocked_ips']) && strpos($row['blocked_ips'], $ip) !== false) die("Erişim Reddedildi.");
    if (!empty($row['allowed_ips']) && strpos($row['allowed_ips'], $ip) === false) die("Bu linke erişim izniniz yok.");

    // LOG HAZIRLIK
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '-';
    $ref = $_SERVER['HTTP_REFERER'] ?? '-';
    $headerStr = "";
    foreach (getallheaders() as $name => $value) { $headerStr .= "$name: $value\n"; }
    $nowTR = date('Y-m-d H:i:s');

    // ŞİFRE VE GÜVENLİK KONTROLÜ
    if ($row['password']) {
        $sess_key = 'auth_' . $row['id'];
        
        // Şifre Gönderildi mi?
        if (isset($_POST['pass'])) {
            if (password_verify($_POST['pass'], $row['password'])) {
                $_SESSION[$sess_key] = true;
                // LOG: Başarılı Giriş
                $logMsg = "🔓 <b>ŞİFRE DOĞRU GİRİLDİ</b>\nLink: /$slug\nIP: $ip";
                send_telegram($logMsg);
                $db->exec("INSERT INTO logs (slug, ip_address, user_agent, headers, clicked_at) VALUES ('$slug', '$ip', '✅ Şifre Doğru: Giriş Başarılı', '$headerStr', '$nowTR')");
            } else {
                $err = "Hatalı şifre";
                // LOG: Hatalı Şifre
                $wrongPass = h(substr($_POST['pass'], 0, 50));
                $logMsg = "❌ <b>HATALI ŞİFRE DENEMESİ</b>\nLink: /$slug\nIP: $ip\nDenenen: $wrongPass";
                send_telegram($logMsg);
                $db->exec("INSERT INTO logs (slug, ip_address, user_agent, headers, clicked_at) VALUES ('$slug', '$ip', '⛔ Hatalı Şifre: $wrongPass', '$headerStr', '$nowTR')");
            }
        }

        // Oturum Yoksa Şifre Ekranı Göster
        if (!isset($_SESSION[$sess_key])) {
            // LOG: Şifre Ekranı Görüntülendi
            if($_SERVER['REQUEST_METHOD'] !== 'POST') { // Sadece ilk girişte logla
                $logMsg = "🔒 <b>ŞİFRE EKRANINA GİRİLDİ</b>\nLink: /$slug\nIP: $ip";
                send_telegram($logMsg);
                $db->exec("INSERT INTO logs (slug, ip_address, user_agent, headers, clicked_at) VALUES ('$slug', '$ip', '🔒 Şifre Ekranı Görüntülendi', '$headerStr', '$nowTR')");
            }

            echo '<meta name="viewport" content="width=device-width,initial-scale=1">
                  <form method="POST" style="text-align:center;padding:50px;font-family:sans-serif">
                  <h3>Korumalı Link</h3>'.($err?"<p style='color:red'>$err</p>":"").'
                  <input type="password" name="pass" placeholder="Şifre" style="padding:10px;border:1px solid #ccc;border-radius:4px">
                  <button style="padding:10px 20px;background:#007bff;color:#fff;border:none;border-radius:4px">GİR</button>
                  </form>';
            exit;
        }
    }

    // NORMAL ZİYARET İŞLEMLERİ (Şifresiz veya Şifreyi Geçmiş)
    $db->exec("UPDATE links SET click_count = click_count + 1, last_clicked = CURRENT_TIMESTAMP WHERE id = {$row['id']}");

    $log = $db->prepare("INSERT INTO logs (slug, ip_address, user_agent, referer, headers, clicked_at) VALUES (:s, :ip, :ua, :ref, :h, :time)");
    $log->bindValue(':s', $slug); $log->bindValue(':ip', $ip); 
    $log->bindValue(':ua', $ua); $log->bindValue(':ref', $ref); 
    $log->bindValue(':h', $headerStr);
    $log->bindValue(':time', $nowTR);
    $log->execute();

    // Bot değilse Telegram mesajı gönder
    $bots = ['bot', 'crawl', 'spider', 'google', 'facebook', 'twitter', 'telegram', 'whatsapp'];
    $is_bot = false;
    foreach ($bots as $b) { if (stripos($ua, $b) !== false) $is_bot = true; }

    if (!$is_bot) {
        $msg = "🚀 <b>ZİYARET</b>: /$slug\n";
        $msg .= "🌍 <b>IP:</b> $ip\n";
        $msg .= "🎯 <b>Hedef:</b> {$row['long_url']}\n";
        $msg .= "🕒 <b>Zaman:</b> $nowTR\n";
        $msg .= "🖥 <b>UA:</b> $ua";
        send_telegram($msg);
    }

    header("Location: " . $row['long_url'], true, 301);
    exit;
}

echo "System Active.";
?>