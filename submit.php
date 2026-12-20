<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function reply(int $code, bool $ok): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, false);
function pick(string $key, array $allowed): string {
    $value = $_POST[$key] ?? null;
    if (!is_string($value) || !in_array($value, $allowed, true)) reply(400, false);
    return $value;
}
function optional(string $key, int $max): string {
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || strlen($value) > $max * 4 || preg_match('//u', $value) !== 1) reply(400, false);
    return trim($value);
}
$allowed = ['Music and cultural performances','Food and campus stalls','Technical and creative events','Sports and games','Other or none'];
$highlights = $_POST['highlights'] ?? null;
if (!is_array($highlights) || count($highlights) < 1 || count($highlights) > count($allowed)) reply(400, false);
foreach ($highlights as $value) {
    if (!is_string($value) || !in_array($value,$allowed,true)) reply(400, false);
}
$entry = [
    'submitted_at_utc' => gmdate('c'),
    'role' => pick('role',['Student','Participant','Volunteer','Visitor']),
    'attendance' => pick('attendance',['A few hours','One day','More than one day','Entire festival']),
    'highlights' => array_values(array_unique($highlights)),
    'favorite' => optional('favorite',120),
    'overall' => pick('overall',['1','2','3','4','5']),
    'organization' => pick('organization',['1','2','3','4','5']),
    'return_visit' => pick('return_visit',['Definitely','Maybe','No']),
    'improvements' => optional('improvements',800),
    'ideas' => optional('ideas',400)
];
// The executable PHP header prevents direct browsing, and JSON_HEX_TAG ensures
// submitted input cannot insert a PHP opening tag into the response file.
$line = json_encode($entry, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
if ($line === false) reply(400, false);
$file = __DIR__ . '/responses.php';
$handle = @fopen($file,'c+b');
if ($handle === false) reply(500, false);
if (!flock($handle, LOCK_EX)) { fclose($handle); reply(500,false); }
if (fseek($handle,0,SEEK_END) !== 0) { fclose($handle); reply(500,false); }
if (ftell($handle) === 0) {
    if (fwrite($handle,"<?php http_response_code(404); exit; ?>\n") === false) { fclose($handle); reply(500,false); }
}
$payload = $line . "\n";
$ok = fwrite($handle,$payload) === strlen($payload) && fflush($handle);
flock($handle,LOCK_UN);
fclose($handle);
reply($ok ? 200 : 500,$ok);
