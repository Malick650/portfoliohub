<?php
/**
 * Banc d'essai « éditeur de lettre » : rend l'aperçu d'une lettre à partir du JSON lu sur l'entrée standard — exactement ce que fait
 * User\LetterApiController@preview (POST /api/utilisateur/lettres/preview), mais sans HTTP ni base de données.
 * Usage : echo '{"content":{…},"template":"moderne","design":{…},"langue":"fr"}' | php render_letter_post.php
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;

$d = json_decode((string) stream_get_contents(STDIN), true);
$d = is_array($d) ? $d : [];
$lang = LetterContent::lang($d['langue'] ?? 'fr');
echo LetterTemplates::render(LetterContent::normalize($d['content'] ?? [], $lang), (string) ($d['template'] ?? ''), $d['design'] ?? [], $lang, ['preview' => true]);
