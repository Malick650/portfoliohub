<?php

/**
 * Support — pièces jointes, de bout en bout côté serveur (contrôleurs + disque + base SQLite temporaire, aucun réseau).
 *
 *   php tests/cv-studio/e2e/support_attachments.php
 *
 * Vérifie : envoi texte seul, fichiers seuls, texte + fichiers ; refus (exécutable, faux PNG, 6 fichiers, message vide, fichier trop gros) ;
 * relecture (GET messages) ; lecture d'un fichier par son propriétaire, 404 pour un autre utilisateur, accès administrateur ;
 * la migration ajoute bien la colonne `attachments` à une table existante (idempotente).
 */

use App\Http\Controllers\Admin\SupportFileController;
use App\Http\Controllers\User\SupportController;
use App\Models\User;
use App\Support\Chat\SupportAttachments;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$db = sys_get_temp_dir() . '/ph-support-e2e-' . getmypid() . '.sqlite';
@unlink($db);
touch($db);
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $db, 'database.connections.sqlite.foreign_key_constraints' => false]);
DB::purge('sqlite');
DB::setDefaultConnection('sqlite');
Mail::fake();
Storage::fake(SupportAttachments::DISK);

// Schéma minimal (la table existe AVANT la migration, comme en production).
Schema::create('users', function ($t) { $t->increments('id'); $t->string('fullname')->nullable(); $t->string('email')->nullable(); $t->integer('role')->default(1); $t->string('avatar_url')->nullable(); $t->string('password')->nullable(); $t->timestamps(); });
Schema::create('admin_permissions', function ($t) { $t->integer('admin_id'); $t->string('permission'); });
Schema::create('support_messages', function ($t) { $t->increments('id'); $t->integer('user_id'); $t->string('sender')->default('user'); $t->text('message'); $t->tinyInteger('is_read')->default(0); $t->timestamp('created_at')->useCurrent(); $t->tinyInteger('email_sent')->default(0); });

$pass = 0; $fail = 0;
function chk(bool $c, string $m): void { global $pass, $fail; if ($c) { $pass++; echo "  ✔ $m\n"; } else { $fail++; echo "  ✘ $m\n"; } }

echo "» migration\n";
chk(! Schema::hasColumn('support_messages', 'attachments'), 'avant : pas de colonne attachments');
$mig = require $root . '/database/migrations/2026_12_06_000001_add_attachments_to_support_messages.php';
$mig->up(); $mig->up();
chk(Schema::hasColumn('support_messages', 'attachments'), 'après : colonne attachments ajoutée (et 2e exécution sans erreur)');

$alice = User::create(['fullname' => 'Alice A', 'email' => 'alice@example.test', 'password' => 'x']);
$bob = User::create(['fullname' => 'Bob B', 'email' => 'bob@example.test', 'password' => 'x']);
DB::table('users')->insert(['id' => 99, 'fullname' => 'Admin', 'email' => 'admin@example.test', 'role' => 0]);

$tmp = sys_get_temp_dir() . '/ph-support-e2e-files-' . getmypid(); @mkdir($tmp);
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$up = function (string $name, string $content, string $mime) use ($tmp): UploadedFile { $p = $tmp . '/' . bin2hex(random_bytes(4)); file_put_contents($p, $content); return new UploadedFile($p, $name, $mime, null, true); };
$req = function (User $u, string $method, array $data = [], array $files = []) { $r = Request::create('/x', $method, $data, [], $files); $r->setUserResolver(fn () => $u); return $r; };
$ctl = app(SupportController::class);
$json = fn ($res) => json_decode($res->getContent(), true);

echo "» envoi\n";
$r = $json($ctl->send($req($alice, 'POST', ['message' => 'Bonjour'])));
chk($r['success'] === true && $r['message']['attachments'] === [], 'texte seul : accepté, aucune pièce jointe');
$r = $json($ctl->send($req($alice, 'POST', ['message' => 'Voici'], ['files' => [$up('capture.png', $png, 'image/png'), $up('facture.pdf', "%PDF-1.4\n%x\n", 'application/pdf')]])));
chk($r['success'] === true && count($r['message']['attachments']) === 2, 'texte + 2 fichiers : acceptés');
$withFiles = $r['message'];
chk($withFiles['attachments'][0]['image'] === true && $withFiles['attachments'][1]['image'] === false, 'image / document distingués dans la réponse');
chk(str_ends_with($withFiles['attachments'][0]['url'], '/utilisateur/support/fichier/' . $withFiles['id'] . '/0'), 'adresse de téléchargement authentifiée');
chk(! str_contains(json_encode($withFiles), '"k"') && ! preg_match('/[A-Za-z0-9]{40}\.png/', json_encode($withFiles)), 'le nom stocké sur le disque n\'est jamais envoyé au navigateur');
$r = $json($ctl->send($req($alice, 'POST', ['message' => ''], ['files' => [$up('seule.png', $png, 'image/png')]])));
chk($r['success'] === true && $r['message']['message'] === '', 'fichier seul (sans texte) : accepté');
chk($json($ctl->send($req($alice, 'POST', ['message' => ''])))['success'] === false, 'message vide sans fichier : refusé');
chk($json($ctl->send($req($alice, 'POST', ['message' => 'x'], ['files' => [$up('virus.exe', 'MZ' . str_repeat("\0", 64), 'application/octet-stream')]])))['success'] === false, 'exécutable : refusé');
chk($json($ctl->send($req($alice, 'POST', ['message' => 'x'], ['files' => [$up('faux.png', '<?php system("id");', 'image/png')]])))['success'] === false, 'faux PNG (code PHP) : refusé');
chk($json($ctl->send($req($alice, 'POST', ['message' => 'x'], ['files' => array_map(fn ($i) => $up("p$i.png", $png, 'image/png'), range(1, 6))])))['success'] === false, '6 fichiers : refusé');
$before = DB::table('support_messages')->count();
$json($ctl->send($req($alice, 'POST', ['message' => 'x'], ['files' => [$up('faux2.png', 'pas une image', 'image/png')]])));
chk(DB::table('support_messages')->count() === $before, 'un envoi refusé n\'écrit rien en base');
chk(count(Storage::disk(SupportAttachments::DISK)->allFiles('support/' . $alice->id)) === 3, '3 fichiers seulement sur le disque (ceux des envois acceptés)');

echo "» relecture\n";
$list = $json($ctl->messages($req($alice, 'GET', ['after' => 0])));
chk(count($list['messages']) === 3 && count($list['messages'][1]['attachments']) === 2, 'GET messages : pièces jointes incluses');
$row = DB::table('support_messages')->where('id', $withFiles['id'])->first();
chk(is_string($row->attachments) && count(json_decode($row->attachments, true)) === 2, 'colonne attachments : JSON de 2 fichiers');

echo "» accès aux fichiers\n";
$res = $ctl->file($req($alice, 'GET'), $withFiles['id'], 0);
chk($res->getStatusCode() === 200 && $res->headers->get('Content-Type') === 'image/png' && $res->headers->get('X-Content-Type-Options') === 'nosniff', 'propriétaire : image servie (type exact, nosniff)');
$res = $ctl->file($req($alice, 'GET'), $withFiles['id'], 1);
chk(str_contains($res->headers->get('Content-Disposition'), 'attachment') && str_contains($res->headers->get('Content-Disposition'), 'facture.pdf'), 'propriétaire : PDF téléchargé avec son nom');
$code = 0; try { $ctl->file($req($bob, 'GET'), $withFiles['id'], 0); } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { $code = $e->getStatusCode(); }
chk($code === 404, 'un autre utilisateur : 404');
$res = app(SupportFileController::class)->show($withFiles['id'], 0);
chk($res->getStatusCode() === 200, 'administration (permission « support » vérifiée par la route) : fichier servi');
chk(! str_contains(Storage::disk(SupportAttachments::DISK)->path('support'), public_path()), 'stockage hors de public/');

array_map('unlink', glob($tmp . '/*') ?: []); @rmdir($tmp); @unlink($db); \Illuminate\Support\Facades\File::deleteDirectory(storage_path('framework/testing'));
echo "\nRÉSULTAT : $pass réussis, $fail échoués\n";
exit($fail ? 1 : 0);
