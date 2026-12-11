<?php
/**
 * tools/site_kok_uret.php — tanitim.php'den site-kok/index.html (ernsaha.com.tr KÖK dizini için
 * bağımsız statik kopya) üretir. Yalnız CLI:  php tools/site_kok_uret.php
 *
 * tanitim.php kurulumsuz ortamdaki gibi çalıştırılır (config.php okunmaz → sayaçlar varsayılan),
 * çıktıdaki göreli yollar /beton/… mutlak yola çevrilir (kopya kök dizinde durur), sayaçlara "+"
 * eklenir, telif yılı tarayıcıda yazılır. Dönüşüm bir yeri bulamazsa iş YARIDA BIRAKILIR —
 * tanitim.php değişip kopya sessizce bozulmasın. Kopyayı elle düzenleme; tanitim.php'yi düzenleyip
 * bunu çalıştır, çıktıyı aaPanel'den kök dizine yükle (deploy2.php bu dosyayı canlıya taşımaz).
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Yalnız komut satırından çalışır.'); }

$kok = dirname(__DIR__);
$kaynak = $kok . '/tanitim.php';
$hedef  = $kok . '/site-kok/index.html';

// tanitim.php config.php'siz geçici bir klasörde çalıştırılır: DB'ye bağlanmaz, varsayılan sayaçlar kullanılır
// (sunucuda config.php olsa da canlı sayılar statik kopyaya sızmaz).
$tmp = sys_get_temp_dir() . '/site_kok_' . bin2hex(random_bytes(4));
mkdir($tmp . '/includes', 0700, true);
copy($kaynak, $tmp . '/tanitim.php');
copy($kok . '/includes/functions.php', $tmp . '/includes/functions.php');
copy($kok . '/includes/auth.php', $tmp . '/includes/auth.php');   // yalnız MODULLER sayımı için okunur, çalıştırılmaz
$html = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmp . '/tanitim.php') . ' 2>&1');
array_map('unlink', glob($tmp . '/includes/*')); rmdir($tmp . '/includes'); unlink($tmp . '/tanitim.php'); rmdir($tmp);

if (!is_string($html) || !str_contains($html, '</html>')) { fwrite(STDERR, "tanitim.php çalıştırılamadı:\n" . $html . "\n"); exit(1); }
if (preg_match('/(Warning|Notice|Deprecated|Fatal error|Parse error)/', $html)) { fwrite(STDERR, "tanitim.php çıktısında PHP uyarısı var — düzeltin.\n"); exit(1); }

$yap = function (string $ad, string $desen, string $yerine, int $enAz = 1) use (&$html) {
    $html = preg_replace($desen, $yerine, $html, -1, $n);
    if ($n < $enAz) { fwrite(STDERR, "Dönüşüm bulunamadı: $ad\n"); exit(1); }
};
$yap('favicon',      '#href="favicon\.ico"#', 'href="/beton/favicon.ico"');
$yap('ikonlar',      '#href="assets/icons/#', 'href="/beton/assets/icons/', 3);
$yap('logolar',      '#src="uploads/logo/#', 'src="/beton/uploads/logo/', 4);
$yap('giriş',        '#href="login\.php"#', 'href="/beton/login.php"', 2);
$yap('sayaç başlığı', '#<!-- CANLI SAYAÇLAR -->#', '<!-- SAYAÇLAR -->');
// irsaliye ve depo hareketi sayaçları yuvarlanmış alt sınırdır → "+" ile yazılır
$yap('irsaliye +',   '#(<div class="deger" data-hedef="\d+")>0</div><div class="etiket">İşlenen İrsaliye#u', '$1 data-ek="+">0</div><div class="etiket">İşlenen İrsaliye');
$yap('hareket +',    '#(<div class="deger" data-hedef="\d+")>0</div><div class="etiket">Depo Hareketi#u', '$1 data-ek="+">0</div><div class="etiket">Depo Hareketi');
$yap('yıl',          '#© \d{4} ERN Holding#u', '© <span id="yil">' . date('Y') . '</span> ERN Holding');
$yap('yıl betiği',   '#<script>\n#', "<script>\ndocument.getElementById('yil').textContent = new Date().getFullYear();\n\n");
if (preg_match('/<\?|\bhref="(?!\/beton\/|https?:|#)[^"]*"|\bsrc="(?!\/beton\/|https?:)[^"]*"/', $html, $m)) {
    fwrite(STDERR, "Göreli yol ya da PHP kalıntısı kaldı: {$m[0]}\n"); exit(1);
}

file_put_contents($hedef, $html);
echo "Yazıldı: site-kok/index.html (" . strlen($html) . " bayt)\n";
