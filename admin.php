<?php
session_start();
require_once __DIR__ . '/config.php';

// ÇIKIŞ
if(isset($_GET['logout'])){ session_destroy(); header("Location: admin.php"); exit; }

// OTURUM KONTROLÜ
if(!isset($_SESSION['admin_auth'])){
    if(isset($_POST['user']) && $_POST['user']===ADMIN_USER && $_POST['pass']===ADMIN_PASS){
        session_regenerate_id(true); 
        $_SESSION['admin_auth']=true; 
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); 
        header("Location: admin.php"); exit;
    }
    if($_SERVER['REQUEST_METHOD']==='POST') sleep(1);
    echo '<form method="POST" style="margin:10% auto;width:300px;text-align:center;font-family:system-ui">
          <h3>Giriş</h3>
          <input name="user" placeholder="Kullanıcı Adı" style="display:block;width:100%;margin:5px 0;padding:10px;box-sizing:border-box">
          <input type="password" name="pass" placeholder="Şifre" style="display:block;width:100%;margin:5px 0;padding:10px;box-sizing:border-box">
          <button style="padding:10px 20px;background:#007bff;color:#fff;border:none;cursor:pointer">GİRİŞ</button>
          </form>'; 
    exit;
}

$db = new SQLite3(DB_FILE);

// TABLO OLUŞTURMA
$db->exec("CREATE TABLE IF NOT EXISTS links (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT UNIQUE, long_url TEXT NOT NULL, password TEXT, expires_at DATETIME, allowed_ips TEXT, blocked_ips TEXT, click_count INTEGER DEFAULT 0, last_clicked DATETIME, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");
$db->exec("CREATE TABLE IF NOT EXISTS logs (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT, ip_address TEXT, user_agent TEXT, referer TEXT, headers TEXT, clicked_at DATETIME DEFAULT CURRENT_TIMESTAMP)");
$db->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT UNIQUE, value TEXT)");
$db->exec("CREATE INDEX IF NOT EXISTS idx_logs_slug ON logs(slug)");

// --- EYLEMLER ---
$msg = "";
$csrf = $_SESSION['csrf_token'];

if($_SERVER['REQUEST_METHOD']==='POST' && (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf)) {
    die("Güvenlik Hatası: Sayfayı yenileyip tekrar deneyin.");
}

if(isset($_GET['opt'])){ $db->exec("VACUUM"); $msg="DB ve Loglar Optimize Edildi (Vacuum)."; }

if(isset($_GET['backup'])){
    header('Content-Type: application/octet-stream'); 
    header('Content-Disposition: attachment; filename="backup_'.date('Ymd_His').'.sqlite"'); 
    readfile(DB_FILE); exit;
}

if(isset($_POST['add'])){
    $slug = trim($_POST['slug']) ?: substr(str_shuffle("abcdefghjkmnpqrstuvwxyz23456789"),0,4);
    $url = preg_match("~^(?:f|ht)tps?://~i", $_POST['url']) ? $_POST['url'] : "https://".$_POST['url'];
    $pass = $_POST['pass'] ? password_hash($_POST['pass'], PASSWORD_DEFAULT) : null;
    $exp = $_POST['exp'] ? str_replace('T',' ',$_POST['exp']).':00' : null;
    $created_at = date('Y-m-d H:i:s');
    
    $stmt = $db->prepare("INSERT INTO links(slug,long_url,password,expires_at,created_at) VALUES(:s,:l,:p,:e,:c)");
    $stmt->bindValue(':s',$slug); $stmt->bindValue(':l',$url); 
    $stmt->bindValue(':p',$pass); $stmt->bindValue(':e',$exp);
    $stmt->bindValue(':c',$created_at);
    
    if(@$stmt->execute()) {
        $msg="Link oluşturuldu: $slug";
        // TELEGRAM BİLDİRİMİ (ADMİN OLUŞTURDU)
        $tg_msg = "🆕 <b>YENİ LİNK (Admin Paneli)</b>\n";
        $tg_msg .= "🔗 <b>Kısa:</b> ".SITE_URL."/$slug\n";
        $tg_msg .= "🎯 <b>Hedef:</b> $url\n";
        $tg_msg .= "👤 <b>Oluşturan IP:</b> ".get_ip()."\n";
        $tg_msg .= "🕒 <b>Tarih:</b> $created_at";
        send_telegram($tg_msg);
    } else {
        $msg="Hata: Bu özel isim (slug) kullanılıyor olabilir.";
    }
}

if(isset($_POST['del']) && is_array($_POST['del'])){
    foreach($_POST['del'] as $id){
        $id = (int)$id;
        $slugInfo = $db->querySingle("SELECT slug FROM links WHERE id=$id");
        if($slugInfo){
            $db->exec("DELETE FROM links WHERE id=$id");
            $db->exec("DELETE FROM logs WHERE slug='$slugInfo'");
        }
    }
    $msg = count($_POST['del']) . " link ve logları silindi.";
}

if(isset($_POST['upd'])){
    $sql="UPDATE links SET long_url=:l, expires_at=:e, allowed_ips=:ai, blocked_ips=:bi";
    if(!empty($_POST['new_pass'])) $sql.=", password='".password_hash($_POST['new_pass'], PASSWORD_DEFAULT)."'";
    else if($_POST['new_pass']=='REMOVE') $sql.=", password=NULL";
    
    $sql.=" WHERE id=:id";
    $stmt=$db->prepare($sql);
    $stmt->bindValue(':l',$_POST['url']); 
    $stmt->bindValue(':e',$_POST['exp']?str_replace('T',' ',$_POST['exp']):null);
    $stmt->bindValue(':ai',$_POST['ai']); 
    $stmt->bindValue(':bi',$_POST['bi']); 
    $stmt->bindValue(':id',$_POST['id']);
    $stmt->execute(); 
    $msg="Link özellikleri güncellendi.";
}

if(isset($_POST['sets'])){ 
    $db->exec("INSERT OR REPLACE INTO settings(key,value) VALUES('blocked_ips','{$_POST['bip']}')"); 
    $msg="Global IP Engelleri Kaydedildi.";
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Link Yöneticisi</title>
<style>
body{font-family:system-ui,-apple-system,sans-serif;background:#f4f6f8;margin:0;padding:20px;color:#333}
.head{display:flex;justify-content:space-between;align-items:center;background:#fff;padding:15px;border-radius:8px;box-shadow:0 2px 5px rgba(0,0,0,0.05);margin-bottom:20px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 5px rgba(0,0,0,0.05);margin-bottom:20px}
.btn{text-decoration:none;padding:8px 15px;color:#fff;border-radius:6px;font-size:13px;border:none;cursor:pointer;display:inline-block}
.blue{background:#007bff}.red{background:#dc3545}.green{background:#28a745}.orange{background:#fd7e14}
input,select,textarea{width:100%;padding:10px;margin:5px 0;border:1px solid #dfe3e8;border-radius:6px;box-sizing:border-box}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:12px;border-bottom:1px solid #eee;text-align:left}
details{background:#f8f9fa;padding:10px;margin-top:5px;border:1px solid #eee;border-radius:4px}
code{background:#2d2d2d;color:#76ff03;padding:2px 5px;border-radius:3px;font-family:monospace}
.tag{font-size:11px;padding:2px 6px;border-radius:4px;background:#eee;color:#555;margin-right:5px}
</style>
</head>
<body>

<div class="head">
    <div style="font-size:18px;font-weight:bold">GO.LORUV.COM <span style="font-weight:normal;font-size:14px;color:#777">Admin</span></div>
    <div style="gap:5px;display:flex">
        <a href="?opt=1" class="btn orange">⚡ BAKIM</a>
        <a href="?backup=1" class="btn blue">📥 YEDEK</a>
        <a href="?logout=1" class="btn red">ÇIKIŞ</a>
    </div>
</div>

<?php if($msg) echo "<div style='background:#d4edda;color:#155724;padding:15px;margin-bottom:20px;border-radius:6px'>$msg</div>"; ?>

<div class="card">
    <h3>➕ Yeni Link Oluştur</h3>
    <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap">
        <input type="hidden" name="csrf" value="<?=$csrf?>">
        <input name="url" placeholder="Hedef URL (Örn: google.com)" style="flex:3" required>
        <input name="slug" placeholder="Özel İsim (Boşsa rastgele)" style="flex:1">
        <div style="flex:1"><input type="datetime-local" name="exp" title="Son Kullanma Tarihi"></div>
        <input name="pass" placeholder="Şifre (Opsiyonel)" style="flex:1">
        <button name="add" class="btn green" style="flex:0.5">OLUŞTUR</button>
    </form>
</div>

<div class="card">
    <details>
        <summary style="cursor:pointer;font-weight:bold">🛠️ Sistem Ayarları & API Dokümantasyonu</summary>
        <div style="margin-top:10px">
            <form method="POST">
                <input type="hidden" name="csrf" value="<?=$csrf?>">
                <p><b>Global Yasaklı IP Listesi (Her satıra bir IP):</b></p>
                <textarea name="bip" rows="4"><?php echo h($db->querySingle("SELECT value FROM settings WHERE key='blocked_ips'")); ?></textarea>
                <button name="sets" class="btn blue">KAYDET</button>
            </form>
            
            <hr style="margin:20px 0;border:0;border-top:1px solid #eee">
            
            <h3 style="margin-bottom:10px">🔌 API Kullanım Kılavuzu</h3>
            <div style="background:#fff;border:1px solid #ddd;padding:15px;border-radius:5px">
                <p><b>API Endpoint:</b> <code><?=SITE_URL?>/index.php</code></p>
                <p><b>Metod:</b> GET</p>
                
                <h4 style="margin-top:15px">Parametreler</h4>
                <table style="font-size:13px;background:#f9f9f9">
                    <tr><th>Parametre</th><th>Durum</th><th>Açıklama</th></tr>
                    <tr><td><code>token</code></td><td><span style="color:red">Zorunlu</span></td><td>API Anahtarınız: <b><?=API_TOKEN?></b></td></tr>
                    <tr><td><code>link</code></td><td><span style="color:red">Zorunlu</span></td><td>Kısaltılacak URL (Örn: google.com)</td></tr>
                    <tr><td><code>ozel</code></td><td>Opsiyonel</td><td>Özel link ismi (Örn: kampanyam)</td></tr>
                    <tr><td><code>sifre</code></td><td>Opsiyonel</td><td>Linke şifre koymak için</td></tr>
                    <tr><td><code>sure</code></td><td>Opsiyonel</td><td>Linkin ömrü (Gün sayısı)</td></tr>
                </table>

                <h4 style="margin-top:15px">Örnek 1: Basit Link Kısaltma</h4>
                <pre style="background:#2d2d2d;color:#fff;padding:10px;border-radius:4px;overflow-x:auto">
https://go.loruv.com/index.php?token=<?=API_TOKEN?>&link=google.com</pre>

                <h4 style="margin-top:15px">Örnek 2: Özel İsimli ve Şifreli Link</h4>
                <pre style="background:#2d2d2d;color:#fff;padding:10px;border-radius:4px;overflow-x:auto">
https://go.loruv.com/index.php?token=<?=API_TOKEN?>&link=google.com&ozel=kampanya2026&sifre=12345</pre>

                <h4 style="margin-top:15px">cURL ile Kullanım (PHP)</h4>
                <pre style="background:#2d2d2d;color:#aaccff;padding:10px;border-radius:4px;overflow-x:auto">
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "<?=SITE_URL?>/index.php?token=<?=API_TOKEN?>&link=google.com");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
$result = curl_exec($ch);
curl_close($ch);
echo "Kısa Link: " . $result;</pre>
            </div>
        </div>
    </details>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;margin-bottom:15px">
        <form method="GET">
            <input name="q" placeholder="Linklerde ara..." value="<?php echo h($_GET['q']??'')?>" style="width:250px;display:inline">
            <button class="btn blue">ARA</button>
        </form>
        <button type="submit" form="bulkDeleteForm" name="del_action" class="btn red" onclick="return confirm('Seçili linkler ve logları silinecek?')">SEÇİLİLERİ SİL</button>
    </div>
    
    <form method="POST" id="bulkDeleteForm">
        <input type="hidden" name="csrf" value="<?=$csrf?>">
        <table>
            <thead>
                <tr>
                    <th width="30"><input type="checkbox" onclick="document.querySelectorAll('input[name=\'del[]\']').forEach(e=>e.checked=this.checked)"></th>
                    <th>Link Bilgisi</th>
                    <th>İstatistik & Ayarlar</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $q = SQLite3::escapeString($_GET['q']??'');
            $wh = $q ? "WHERE slug LIKE '%$q%' OR long_url LIKE '%$q%'" : "";
            $res = $db->query("SELECT * FROM links $wh ORDER BY id DESC LIMIT 50");
            while($r=$res->fetchArray(SQLITE3_ASSOC)):
                $url = SITE_URL.'/'.$r['slug'];
                $is_exp = $r['expires_at'] && strtotime($r['expires_at']) < time();
            ?>
            <tr style="<?php echo $is_exp?'background:#fff5f5;opacity:0.7':''?>">
                <td><input type="checkbox" name="del[]" value="<?php echo $r['id']?>"></td>
                <td>
                    <a href="<?php echo $url?>" target="_blank" style="font-weight:bold;color:#007bff;text-decoration:none;font-size:16px">/<?php echo h($r['slug'])?></a>
                    <div style="color:#666;font-size:13px;margin-top:4px;word-break:break-all"><?php echo h(substr($r['long_url'],0,80))?>...</div>
                    <div style="margin-top:8px">
                        <?php if($r['password']):?><span class="tag">🔒 Şifreli</span><?php endif;?>
                        <?php if($is_exp):?><span class="tag" style="background:#ffebee;color:red">Süresi Doldu</span><?php endif;?>
                    </div>
                </td>
                <td width="350">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px">
                        <span>👁 <b><?php echo $r['click_count']?></b> Tık</span>
                        <a href="?logs=<?php echo $r['slug']?>" class="btn orange" style="padding:4px 8px;font-size:11px">LOGLAR</a>
                    </div>
                    <details>
                        <summary style="font-size:12px;cursor:pointer;color:#007bff">⚙️ Düzenle / Süre Uzat</summary>
                        <div style="padding:10px;background:#f1f1f1;border-radius:4px;margin-top:5px">
                            <form method="POST" id="editForm_<?php echo $r['id']?>">
                                <input type="hidden" name="csrf" value="<?=$csrf?>">
                                <input type="hidden" name="id" value="<?php echo $r['id']?>">
                                <small>Hedef URL:</small> <input name="url" value="<?php echo h($r['long_url'])?>">
                                <small>Bitiş Zamanı:</small> <input type="datetime-local" name="exp" value="<?php echo $r['expires_at']?date('Y-m-d\TH:i',strtotime($r['expires_at'])):''?>">
                                <small>Şifre (Silmek için REMOVE yaz):</small><input name="new_pass" placeholder="Değiştirmek için yaz">
                                <div style="display:flex;gap:5px">
                                    <div style="flex:1"><small>İzinli IP'ler:</small><input name="ai" value="<?php echo h($r['allowed_ips'])?>"></div>
                                    <div style="flex:1"><small>Yasaklı IP'ler:</small><input name="bi" value="<?php echo h($r['blocked_ips'])?>"></div>
                                </div>
                                <button name="upd" class="btn green" style="width:100%">GÜNCELLE</button>
                            </form>
                        </div>
                    </details>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </form>
</div>
<?php if(isset($_GET['logs'])): ?>
<div style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);display:flex;justify-content:center;align-items:center;z-index:9999">
    <div style="background:#fff;width:90%;height:90%;padding:25px;border-radius:10px;display:flex;flex-direction:column">
        <div style="display:flex;justify-content:space-between;margin-bottom:15px">
            <h3>Log Kayıtları: /<?php echo h($_GET['logs'])?></h3>
            <a href="admin.php" class="btn red">KAPAT X</a>
        </div>
        <div style="overflow:auto;flex:1;border:1px solid #eee;border-radius:6px">
            <table style="font-size:12px;width:100%">
                <tr style="background:#f8f9fa;position:sticky;top:0"><th>Zaman</th><th>IP Adresi</th><th>Olay / Tarayıcı</th></tr>
                <?php 
                $slugLog = SQLite3::escapeString($_GET['logs']);
                $lres=$db->query("SELECT * FROM logs WHERE slug='$slugLog' ORDER BY id DESC LIMIT 100");
                while($l=$lres->fetchArray(SQLITE3_ASSOC)): 
                    // Log tipine göre renklendirme
                    $rowColor = "";
                    if(strpos($l['user_agent'], 'Hatalı Şifre') !== false) $rowColor = "background:#fff5f5;color:#d32f2f";
                    elseif(strpos($l['user_agent'], 'Şifre Doğru') !== false) $rowColor = "background:#e8f5e9;color:#2e7d32";
                    elseif(strpos($l['user_agent'], 'Şifre Ekranı') !== false) $rowColor = "background:#e3f2fd;color:#0277bd";
                ?>
                <tr style="<?=$rowColor?>">
                    <td style="white-space:nowrap"><?php echo $l['clicked_at']?></td>
                    <td><?php echo h($l['ip_address'])?></td>
                    <td>
                        <div style="font-weight:bold;margin-bottom:3px"><?php echo h($l['user_agent'])?></div>
                        <details><summary style="cursor:pointer;opacity:0.7">Tüm Header Bilgisi</summary>
                        <pre style="background:#333;color:#fff;padding:10px;border-radius:4px;overflow-x:auto"><?php echo h($l['headers'])?></pre>
                        </details>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

</body>
</html>