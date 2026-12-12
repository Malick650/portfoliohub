<?php

namespace App\Support\Legacy;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

/** « exit » d'un script hérité : la sortie tamponnée devient la réponse HTTP. */
class LegacyExit extends \Error
{
}

/** « header('Location: …'); exit; » d'un script hérité. */
class LegacyRedirect extends \Error
{
    public function __construct(public string $url)
    {
        parent::__construct('redirect');
    }
}

/**
 * Exécute les blocs de logique serveur hérités (requêtes préparées PDO) sous le contrôle de Laravel :
 * session, utilisateur et connexion viennent de Laravel ; header()/exit()/http_response_code() sont interceptés
 * (aucune sortie directe, les en-têtes de sécurité et la session Laravel restent appliqués).
 */
final class Runtime
{
    public static array $headers = [];
    public static int $status = 200;
    public static bool $exited = false;
    public static string $output = '';

    /** @return array<string,mixed> variables définies par le script (pour la vue) */
    public static function page(string $name, Request $request): array
    {
        $result = self::execute($name, $request);

        return is_array($result['vars']) ? $result['vars'] : [];
    }

    /** Script « endpoint » : retourne la réponse (JSON le plus souvent). */
    public static function endpoint(string $name, Request $request, array $params = [], bool $html = false)
    {
        $r = self::execute($name, $request, $params);

        $resp = new Response($r['output'], self::$status ?: 200);
        foreach (self::$headers as $h => $v) {
            $resp->headers->set($h, $v);
        }
        if (! $resp->headers->has('Content-Type')) {
            $resp->headers->set('Content-Type', $html ? 'text/html; charset=UTF-8' : 'application/json; charset=utf-8');
        }

        return $resp;
    }

    /** Exécute un script hérité en ligne de commande (tâches planifiées) : même environnement SQL que les pages, sortie directe. */
    public static function cli(string $name): void
    {
        $pdo = DB::connection()->getPdo();
        $emulate = $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES);
        $mode = (string) $pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
        $pdo->exec("SET SESSION sql_mode = '" . preg_replace('/(^|,)(ONLY_FULL_GROUP_BY|STRICT_TRANS_TABLES|STRICT_ALL_TABLES)(?=,|$)/', '', $mode) . "'");
        $_SESSION = [];
        try {
            (static function (string $__file) {
                include $__file;
            })(app_path("Legacy/$name.php"));
        } catch (LegacyExit) {
            // fin normale du script
        } finally {
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, $emulate);
            $pdo->exec("SET SESSION sql_mode = '" . $mode . "'");
        }
    }

    private static function execute(string $name, Request $request, array $params = []): array
    {
        self::$headers = [];
        self::$status = 200;
        self::$exited = false;
        self::$output = '';
        $user = $request->user();

        $_SESSION = $user ? [
            'user_id' => $user->id, 'user_name' => $user->fullname, 'user_email' => $user->email,
            'is_blocked' => (int) $user->is_blocked, 'role' => $user->role,
        ] : [];

        // Les scripts hérités ont été écrits pour PDO avec requêtes « émulées » (ex. LIMIT ? avec entiers) :
        // on restaure ce mode le temps de leur exécution seulement.
        $pdo = DB::connection()->getPdo();
        $previousEmulation = $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
        $previousMode = (string) $pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
        $pdo->exec("SET SESSION sql_mode = '" . preg_replace('/(^|,)(ONLY_FULL_GROUP_BY|STRICT_TRANS_TABLES|STRICT_ALL_TABLES)(?=,|$)/', '', $previousMode) . "'");

        $file = app_path("Legacy/$name.php");
        ob_start();
        $vars = null;
        try {
            foreach ($params as $k => $v) {
                $_GET[$k] = $v; // paramètres de route (ex. :id) exposés comme dans l'ancien routeur
            }
            $vars = (static function (string $__file, array $__params) {
                extract($__params, EXTR_SKIP);

                return include $__file;
            })($file, $params);
            $output = ob_get_clean();
        } catch (LegacyExit) {
            $output = ob_get_clean();
            self::$exited = true;
        } catch (LegacyRedirect $r) {
            ob_end_clean();
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, $previousEmulation);
        $pdo->exec("SET SESSION sql_mode = '" . $previousMode . "'");
            throw $r;
        } catch (Throwable $e) {
            ob_end_clean();
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, $previousEmulation);
        $pdo->exec("SET SESSION sql_mode = '" . $previousMode . "'");
            throw $e;
        }

        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, $previousEmulation);
        $pdo->exec("SET SESSION sql_mode = '" . $previousMode . "'");
        self::$output = (string) $output;

        return ['vars' => $vars, 'output' => $output];
    }
}
