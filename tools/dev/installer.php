<?php
/**
 * INSTALLE UNE VERSION SUR LE SERVEUR, à partir de GitHub (docs/DEPLOIEMENT.md). À lancer dans le terminal du serveur :
 *   curl -fsS https://raw.githubusercontent.com/Malick650/portfoliohub/<commit>/tools/dev/installer.php | php -- <commit installé> <commit voulu> <nom de la sauvegarde>
 *
 * Avant d'écrire : chaque fichier reçu est comparé à son empreinte Git, et chaque fichier en place doit être exactement celui de la version installée.
 * Au moindre écart, rien n'est modifié. Les anciens fichiers sont copiés dans ~/avant-<nom>. Ne touche ni à la base, ni à .env, ni aux fichiers des membres.
 */
[$moi, $ancien, $voulu, $nom] = $argv + [1 => '', 2 => '', 3 => ''];
$stop = function (string $m) { fwrite(STDERR, "RATE : $m\n"); exit(1); };
preg_match('/^[0-9a-f]{40}$/', $ancien) && preg_match('/^[0-9a-f]{40}$/', $voulu) && preg_match('/^[0-9]{3,6}$/', $nom) || $stop('paramètres');
$app = getenv('PH_APP') ?: getenv('HOME') . '/portfoliohub';
$sauve = dirname($app) . '/avant-' . $nom;
is_file("$app/artisan") || $stop("application absente : $app");
is_dir($sauve) && $stop("la sauvegarde $sauve existe déjà");

/** Plusieurs adresses à la fois (8 au plus) : [clé => contenu ou null] */
$lireTout = function (array $urls) {
    $r = [];
    foreach (array_chunk($urls, 8, true) as $lot) {
        $m = curl_multi_init();
        $h = [];
        foreach ($lot as $k => $url) {
            $h[$k] = curl_init($url);
            curl_setopt_array($h[$k], [CURLOPT_RETURNTRANSFER => true, CURLOPT_FAILONERROR => true, CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'installateur', CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]
                + (getenv('SSL_CERT_FILE') ? [CURLOPT_CAINFO => getenv('SSL_CERT_FILE')] : []));
            curl_multi_add_handle($m, $h[$k]);
        }
        do {
            curl_multi_exec($m, $actifs);
            $actifs && curl_multi_select($m, 1);
        } while ($actifs);
        foreach ($h as $k => $x) {
            $r[$k] = curl_errno($x) === 0 && curl_getinfo($x, CURLINFO_RESPONSE_CODE) === 200 ? curl_multi_getcontent($x) : null;
            curl_multi_remove_handle($m, $x);
        }
    }

    return $r;
};
$lire = fn (string $url) => $lireTout([$url])[0];
$empreinte = fn (string $t) => sha1('blob ' . strlen($t) . "\0" . $t);
$arbre = function (string $commit) use ($lire, $stop) {
    $j = json_decode((string) $lire("https://api.github.com/repos/Malick650/portfoliohub/git/trees/$commit?recursive=1"), true);
    is_array($j['tree'] ?? null) && empty($j['truncated']) || $stop('liste des fichiers illisible');
    $l = [];
    foreach ($j['tree'] as $f) {
        if ($f['type'] === 'blob' && ! preg_match('~^(docs|tests|tools|\.github|public/uploads)/|^\.env|\.\.~', $f['path'])) {
            $l[$f['path']] = $f['sha'];
        }
    }

    return $l;
};
$a = $arbre($ancien);
$b = $arbre($voulu);
$neufs = [];
$liste = array_diff_assoc($b, $a);
$urls = [];
foreach ($liste as $f => $sha) {
    $urls[$f] = "https://raw.githubusercontent.com/Malick650/portfoliohub/$voulu/" . str_replace('%2F', '/', rawurlencode($f));
}
$recus = $lireTout($urls);
for ($i = 0; $i < 2; $i++) {   // réseau coupé un instant : seuls les fichiers manquants sont redemandés
    $recus = $lireTout(array_intersect_key($urls, array_filter($recus, fn ($t) => $t === null))) + $recus;
}
foreach ($recus as $f => $t) {
    $t !== null && $empreinte($t) === $liste[$f] || $stop("reçu différent : $f");
    $neufs[$f] = $t;
}
$retires = array_keys(array_diff_key($a, $b));
$neufs || $retires || $stop('rien à installer');
echo count($neufs) . " fichiers reçus\n";

foreach ([...array_keys($neufs), ...$retires] as $f) {
    $present = is_file("$app/$f");
    if (isset($a[$f]) ? ! $present && ! in_array($f, $retires, true) || $present && $empreinte((string) file_get_contents("$app/$f")) !== $a[$f] : $present) {
        $stop("le fichier en place n'est pas celui attendu : $f");
    }
}
foreach ($neufs as $f => $t) {
    if (str_ends_with($f, '.php')) {
        try { token_get_all($t, TOKEN_PARSE); } catch (ParseError $e) { $stop("erreur de syntaxe : $f"); }
    }
}
echo "version en place reconnue\n";

foreach ([...array_keys($neufs), ...$retires] as $f) {
    if (is_file("$app/$f")) {
        is_dir(dirname("$sauve/$f")) || mkdir(dirname("$sauve/$f"), 0750, true);
        copy("$app/$f", "$sauve/$f") || $stop("sauvegarde impossible : $f");
    }
}
foreach ($neufs as $f => $t) {
    is_dir(dirname("$app/$f")) || mkdir(dirname("$app/$f"), 0755, true);
    $tmp = "$app/$f.neuf";
    file_put_contents($tmp, $t) === strlen($t) && rename($tmp, "$app/$f") || $stop("écriture impossible : $f (anciens fichiers dans $sauve)");
}
foreach ($retires as $f) {
    is_file("$app/$f") && unlink("$app/$f");
}
passthru('cd ' . escapeshellarg($app) . ' && ' . escapeshellarg(PHP_BINARY) . ' artisan view:clear');
echo "INSTALLE $nom\n";
