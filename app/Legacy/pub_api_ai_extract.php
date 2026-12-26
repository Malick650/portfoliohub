<?php
// ============================================================
// pages/api/ai_extract.php  —  v18
// Extraction IA via OpenRouter avec sélection automatique
// du meilleur modèle gratuit disponible (fallback intelligent)
// Supporte : texte libre, PDF, DOCX, TXT, images multiples
// ============================================================

ph_header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    ph_status(401);
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    ph_exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ph_status(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    ph_exit();
}

if (!defined('OPENROUTER_API_KEY') || empty(OPENROUTER_API_KEY) || OPENROUTER_API_KEY === 'VOTRE_CLE_OPENROUTER_ICI') {
    ph_status(500);
    echo json_encode(['success' => false, 'error' => 'L\'assistant IA n\'est pas disponible sur ce site pour le moment.']);
    ph_exit();
}

// ── Garde-fou : upload rejeté silencieusement par PHP avant même que ce
// script ne s'exécute ──────────────────────────────────────────────────
// Quand la requête dépasse post_max_size (réglage serveur, impossible à
// changer avec ini_set() une fois la requête reçue), PHP vide entièrement
// $_POST ET $_FILES sans lever d'erreur exploitable — le script continue
// de s'exécuter normalement mais avec un formulaire vide. Résultat, avant
// ce contrôle : l'utilisateur recevait "Aucun contenu fourni. Collez du
// texte ou importez un fichier.", un message qui laisse croire qu'il a
// oublié de sélectionner un fichier alors qu'il en a bien envoyé un —
// c'est en réalité la taille totale de la requête qui dépasse la limite
// du serveur (particulièrement fréquent avec plusieurs photos prises à la
// caméra, souvent 3 à 8 Mo chacune). On distingue ce cas précis via
// CONTENT_LENGTH (rempli par le navigateur, jamais vidé par PHP) pour
// donner un message qui pointe vers la vraie cause.
if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    ph_status(413);
    echo json_encode([
        'success' => false,
        'error'   => "Les fichiers envoyés dépassent la taille maximale autorisée par le serveur pour cette requête. Réessayez avec moins de fichiers à la fois ou des photos moins lourdes (idéalement sous 5 Mo chacune)."
    ]);
    ph_exit();
}

$formType   = $_POST['form_type'] ?? 'cv';
// Modèles à essayer (Administration › API › OpenRouter) : mode Gratuit → modèle gratuit ; mode Optimisé → le moins cher qui lit les images, puis relève.
$freeModels = \App\Services\Ai\AiModels::forService($formType === 'portfolio' ? 'portfolio_import' : 'cv_import');

// ── Suivi de progression (facultatif) ────────────────────────────────────────
// La fenêtre d'import du CV envoie un identifiant « progress_id » (aléatoire, généré par le navigateur) et interroge
// GET /api/ai/extract/progress?id=… pendant que cette requête s'exécute. À chaque étape réelle (fichiers reçus, lecture de
// chaque document, essai de chaque modèle d'IA, lecture de la réponse) on dépose ici « où on en est » dans le cache,
// clé = utilisateur + identifiant (un utilisateur ne peut donc lire que SA progression). Sans identifiant, rien n'est écrit.
// Les scripts hérités s'exécutent dans une fonction : on garde la clé dans une variable statique, pas dans une globale.
if (!function_exists('aiProgress')) {
    function aiProgress(string $stage = '', int $pct = 0, string $label = '', ?string $initKey = null): void
    {
        static $key = null;
        if ($initKey !== null) { $key = ($initKey === '') ? null : $initKey; return; }   // '' = suivi désactivé (aussi pour une requête suivante dans un processus qui dure)
        if ($key === null) { return; }
        try {
            \Illuminate\Support\Facades\Cache::put($key, [
                'stage' => $stage,
                'pct'   => max(0, min(100, $pct)),
                'label' => mb_substr($label, 0, 160),
                'at'    => time(),
            ], 300);
        } catch (\Throwable $e) { /* le suivi ne doit jamais faire échouer l'analyse */ }
    }
}
$phProgressId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($_POST['progress_id'] ?? ''));
aiProgress('', 0, '', (strlen($phProgressId) >= 8 && strlen($phProgressId) <= 64) ? 'ph.aiprog.' . (int) $_SESSION['user_id'] . '.' . $phProgressId : '');


// ── Prompts ──────────────────────────────────────────────────

function buildPrompt(string $ft): string {
    if ($ft === 'portfolio') {
        return 'Tu es un expert en extraction d\'informations professionnelles. Analyse ATTENTIVEMENT tout document, image ou texte fourni pour créer un portfolio professionnel complet.

RÈGLES D\'EXTRACTION AVANCÉES :
- Lis chaque page/image attentivement avant d\'extraire
- LOCALISATION : ville/pays de résidence actuelle si mentionnée (ex: "Cotonou, Bénin")
- DATES : convertis en YYYY-MM-DD si complet, sinon laisse vide
- EXPÉRIENCES : extrais CHAQUE poste séparément ; déduis la durée si dates présentes
- PROJETS : titre précis, description technique (technologies, objectif), lien si mentionné
- COMPÉTENCES : liste exhaustive depuis tout le document
- Ne génère JAMAIS de fausses informations — champ vide si absent
- N\'extrais QUE les champs du schéma ci-dessous : ce portfolio ne comporte ni genre, ni date de naissance, ni situation matrimoniale — n\'en déduis pas et ne les invente pas

Réponds UNIQUEMENT avec un objet JSON valide (zéro markdown, zéro backtick) :
{"prenom":"","nom":"","titre":"","localisation":"","bio":"","email":"","telephone":"","whatsapp":"","facebook":"","instagram":"","linkedin":"","competences":[""],"langues":[""],"experiences":[{"lieu":"","date_debut":"","date_fin":"","duree":""}],"projets":[{"titre":"","description":"","lien":"","technologies":""}]}';
    }

    return 'Tu es un expert en extraction d\'informations pour la création de CV. Analyse MINUTIEUSEMENT tout document, image ou texte fourni.

RÈGLES D\'EXTRACTION CHIRURGICALE :

▸ IDENTITÉ
  - GENRE : détecte via civilité (M./Mme), pronoms (il/elle), accords (né=homme, née=femme, marié=homme, mariée=femme). Valeurs : "homme"|"femme"|""
  - DATE DE NAISSANCE : cherche "né(e) le", "Date de naissance", "D.N". Convertis TOUJOURS en DD/MM/YYYY. Ex: "né le 5 août 1990"→"05/08/1990". Année seule→"01/01/YYYY"
  - LIEU DE NAISSANCE : extrais SÉPARÉMENT. Ex: "né le 23/12/1990 à Bamako"→date="23/12/1990" ET lieu="Bamako". Ne JAMAIS mélanger.
  - SITUATION : cherche célibataire/marié(e)/divorcé(e)/veuf-veuve/pacsé(e) → celibataire|marie|divorce|veuf|concubinage|pacse|""

▸ EXPÉRIENCES : extrais CHAQUE poste séparément (Emplois/Travaux/Work/Parcours pro)
  - Poste exact, entreprise, dates MM/YYYY, description missions (max 200 car.), en_cours=true si actuel
  - Extrais aussi séparément la ville et le pays du lieu de travail si mentionnés (ex: "Cotonou, Bénin" → ville="Cotonou", pays="Bénin")

▸ FORMATIONS : diplôme exact, établissement, années, description
  - Cherche aussi "Éducation", "Études", "Parcours académique"
  - Extrais aussi séparément la ville et le pays de l\'établissement si mentionnés

▸ COMPÉTENCES : niveau 0-100 (expert→90, avancé→75, intermédiaire→55, débutant→35)

▸ LOGICIELS / OUTILS : cherche aussi "Logiciels", "Outils", "Software", "Maîtrise informatique", "Compétences informatiques", "Informatique" — liste chaque logiciel/outil séparément (ex: Photoshop, Excel, AutoCAD, SAP…), avec niveau 0-100 (expert→90, avancé→75, intermédiaire→55, débutant→35). Ne pas confondre avec les langues parlées ni les compétences générales/soft skills.

▸ LANGUES : Langue maternelle|Bilingue|Courant|Intermédiaire|Débutant

▸ RÉFÉRENCES PROFESSIONNELLES : cherche aussi "Références", "References", "Personnes à contacter", "Recommandations", "Contacts professionnels"
  - Pour CHAQUE référence trouvée, extrais séparément : nom complet, poste/fonction de cette personne, entreprise/organisation, téléphone, email
  - Une référence est souvent introduite par un nom propre suivi d\'un poste et d\'un moyen de contact (téléphone ou email) — ne la confonds pas avec une expérience professionnelle du candidat lui-même

Réponds UNIQUEMENT avec un objet JSON valide (zéro markdown, zéro backtick) :
{"prenom":"","nom":"","titre":"","localisation":"","nationalite":"","date_naissance":"","lieu_naissance":"","genre":"","situation_matrimoniale":"","email":"","telephone":"","whatsapp":"","profil":"","objectif":"","competences":[{"nom":"","niveau":80}],"logiciels":[{"nom":"","niveau":80}],"langues":[{"nom":"","niveau":"Courant"}],"formations":[{"diplome":"","etablissement":"","ville":"","pays":"","annee_debut":"","annee_fin":"","description":""}],"experiences":[{"poste":"","entreprise":"","ville":"","pays":"","date_debut":"","date_fin":"","description":"","en_cours":false}],"certifications":[{"titre":"","organisme":"","annee":""}],"centres_interet":[""],"references_pro":[{"nom":"","poste":"","entreprise":"","telephone":"","email":""}],"reseaux":{"linkedin":"","github":"","portfolio":""}}
Règle absolue : champ vide si info absente — ne jamais inventer.';
}

// ── Extraction DOCX ───────────────────────────────────────────

function extractDocxText(string $path): string {
    $text = '';
    try {
        $zip = new ZipArchive();
        if ($zip->open($path) === true) {
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            if ($xml !== false) {
                $xml  = preg_replace('/<w:br[^>]*\/>/i', "\n", $xml);
                $xml  = preg_replace('/<\/w:p>/i', "\n", $xml);
                $xml  = preg_replace('/<\/w:tc>/i', "\t", $xml);
                $xml  = preg_replace('/<\/w:tr>/i', "\n", $xml);
                $xml  = preg_replace('/<w:instrText[^>]*>.*?<\/w:instrText>/s', '', $xml);
                $text = strip_tags($xml);
                $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                $text = preg_replace('/[ \t]{2,}/', ' ', $text);
                $text = preg_replace('/\n{3,}/', "\n\n", $text);
                $text = trim($text);
            }
        }
    } catch (Exception $e) { $text = ''; }
    return $text;
}

// ── Extraction PDF ────────────────────────────────────────────

function extractPdfText(string $path): string {
    if (function_exists('exec') && !in_array('exec', array_map('trim', explode(',', ini_get('disable_functions'))))) {
        $ep  = escapeshellarg($path);
        $out = [];
        @exec("pdftotext -layout {$ep} - 2>/dev/null", $out, $rc);
        if ($rc === 0 && !empty($out)) {
            $t = trim(implode("\n", $out));
            if (mb_strlen($t) >= 30) return mb_substr($t, 0, 30000);
        }
        $out2 = [];
        @exec("pdftotext {$ep} - 2>/dev/null", $out2, $rc2);
        if ($rc2 === 0 && !empty($out2)) {
            $t2 = trim(implode("\n", $out2));
            if (mb_strlen($t2) >= 30) return mb_substr($t2, 0, 30000);
        }
    }

    $raw  = @file_get_contents($path);
    if (!$raw) return '';
    $text = '';

    if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $sm)) {
        foreach ($sm[1] as $stream) {
            $dc = @gzuncompress($stream) ?: (@gzinflate($stream) ?: $stream);
            if (preg_match_all('/BT(.+?)ET/s', $dc, $bm)) {
                foreach ($bm[1] as $block) {
                    if (preg_match_all('/\(([^)]*)\)\s*Tj/s', $block, $ss))
                        foreach ($ss[1] as $s) $text .= pdf_decode($s) . ' ';
                    if (preg_match_all('/\[([^\]]*)\]\s*TJ/s', $block, $as))
                        foreach ($as[1] as $a) {
                            preg_match_all('/\(([^)]*)\)/', $a, $ps);
                            foreach ($ps[1] as $p) $text .= pdf_decode($p) . ' ';
                        }
                    if (preg_match('/T\*|Td/', $block)) $text .= "\n";
                }
            }
        }
    }

    if (mb_strlen(trim($text)) < 30) {
        $text = '';
        if (preg_match_all('/BT(.+?)ET/s', $raw, $m)) {
            foreach ($m[1] as $block) {
                if (preg_match_all('/\(([^)]*)\)\s*Tj/s', $block, $ss))
                    foreach ($ss[1] as $s) $text .= pdf_decode($s) . ' ';
                if (preg_match_all('/\[([^\]]*)\]\s*TJ/s', $block, $as))
                    foreach ($as[1] as $a) {
                        preg_match_all('/\(([^)]*)\)/', $a, $ps);
                        foreach ($ps[1] as $p) $text .= pdf_decode($p) . ' ';
                    }
            }
        }
    }

    $text = preg_replace('/\s{3,}/', "\n", $text);
    return (mb_strlen(trim($text)) >= 30) ? mb_substr(trim($text), 0, 30000) : '';
}

function pdf_decode(string $s): string {
    $s = str_replace(['\\n','\\r','\\t','\\(','\\)','\\\\'], ["\n","\r","\t",'(',')',"\\"], $s);
    return preg_replace_callback('/\\\\([0-3][0-7]{2}|[0-7]{1,2})/', fn($m) => chr(octdec($m[1])), $s);
}

// ── Construction du message ───────────────────────────────────

$prompt         = buildPrompt($formType);
$hasContent     = false;
$messageContent = [];
$hasImages      = false;
$otherTextBlocks = [];
$pdfRasterFallbackCandidates = [];

// CAS 1 : Texte libre
$textInput = trim($_POST['text_input'] ?? '');
if (!empty($textInput)) {
    $messageContent[] = ['type' => 'text', 'text' => $prompt . "\n\nVoici le texte à analyser :\n\n" . $textInput];
    $hasContent = true;
    aiProgress('reading', 40, 'Lecture du texte collé');
}

// CAS 2 : Fichiers (un ou plusieurs)
if (!$hasContent) {
    $uploadedFiles = [];

    // Champ multi : files[]
    if (!empty($_FILES['files']['name'][0])) {
        $count = count($_FILES['files']['name']);
        for ($i = 0; $i < $count; $i++) {
            if ($_FILES['files']['error'][$i] === UPLOAD_ERR_OK) {
                $uploadedFiles[] = [
                    'tmp_name' => $_FILES['files']['tmp_name'][$i],
                    'name'     => $_FILES['files']['name'][$i],
                    'size'     => $_FILES['files']['size'][$i],
                ];
            }
        }
    }
    // Champ unique : file (compat)
    if (empty($uploadedFiles) && isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $uploadedFiles[] = [
            'tmp_name' => $_FILES['file']['tmp_name'],
            'name'     => $_FILES['file']['name'],
            'size'     => $_FILES['file']['size'],
        ];
    }

    if (empty($uploadedFiles)) {
        echo json_encode(['success' => false, 'error' => 'Aucun contenu fourni. Collez du texte ou importez un fichier.']);
        ph_exit();
    }

    $totalSize = array_sum(array_column($uploadedFiles, 'size'));
    if ($totalSize > 20 * 1024 * 1024) {
        ph_status(413);
        echo json_encode(['success' => false, 'error' => 'Fichiers trop volumineux (max 20 Mo au total)']);
        ph_exit();
    }

    // Prompt en premier
    $messageContent[] = ['type' => 'text', 'text' => $prompt];
    aiProgress('received', 30, count($uploadedFiles) > 1 ? count($uploadedFiles) . ' fichiers reçus' : 'Fichier reçu');

    $mimeMap    = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif'];
    $textBlocks = [];
    $otherTextBlocks = [];              // blocs texte docx/txt — toujours fiables, réutilisés tels quels en cas de repli
    $pdfRasterFallbackCandidates = [];   // noms des PDF dont le texte a été extrait mais qui pourraient tout de même donner un résultat vide

    $nbToRead = count($uploadedFiles);
    foreach ($uploadedFiles as $idx => $file) {
        $tmpPath  = $file['tmp_name'];
        $origName = $file['name'];
        aiProgress('reading', 32 + intdiv(14 * $idx, max(1, $nbToRead)), $nbToRead > 1
            ? 'Lecture du document ' . ($idx + 1) . ' sur ' . $nbToRead . ' : ' . mb_substr($origName, 0, 60)
            : 'Lecture du document : ' . mb_substr($origName, 0, 60));
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $fileOk   = false; // devient true seulement si on a effectivement récupéré quelque chose d'exploitable

        if (isset($mimeMap[$ext])) {
            // Image → vision
            $b64 = base64_encode(file_get_contents($tmpPath));
            $messageContent[] = [
                'type'      => 'image_url',
                'image_url' => ['url' => 'data:' . $mimeMap[$ext] . ';base64,' . $b64],
            ];
            $hasImages = true;
            $fileOk    = true;

        } elseif ($ext === 'pdf') {
            $pdfText = extractPdfText($tmpPath);
            if (!empty($pdfText)) {
                $textBlocks[] = "--- PDF : $origName ---\n" . $pdfText;
                // Le texte a été "extrait" (≥30 caractères), mais rien ne garantit qu'il soit
                // exploitable (mise en page multi-colonnes, police custom mal décodée…). On garde
                // une trace de ce PDF pour le message d'erreur si le résultat final est vide.
                $pdfRasterFallbackCandidates[] = $origName;
                $fileOk = true;
            }
            // Si aucun texte n'a pu être extrait, $fileOk reste false : on ne tente plus
            // de convertir le PDF en image. L'échec est signalé clairement plus bas et
            // l'utilisateur peut réessayer (autre fichier, photo, ou coller le texte).

        } elseif ($ext === 'docx') {
            $docxText = extractDocxText($tmpPath);
            if (!empty($docxText)) {
                $block = "--- DOCX : $origName ---\n" . mb_substr($docxText, 0, 30000);
                $textBlocks[] = $block;
                $otherTextBlocks[] = $block;
                $fileOk = true;
            }

        } elseif (in_array($ext, ['txt','md'])) {
            $content = @file_get_contents($tmpPath);
            if ($content !== false && !empty(trim($content))) {
                $block = "--- Fichier : $origName ---\n" . mb_substr($content, 0, 30000);
                $textBlocks[] = $block;
                $otherTextBlocks[] = $block;
                $fileOk = true;
            }

        } else {
            if (count($uploadedFiles) === 1) {
                echo json_encode(['success' => false, 'error' => "Format non supporté (.$ext). Utilisez : PDF, JPG, PNG, WEBP, DOCX, TXT"]);
                ph_exit();
            }
        }

        if ($fileOk) {
            $hasContent = true;
        } elseif (count($uploadedFiles) === 1) {
            // Un seul fichier fourni, et rien n'a pu en être extrait : on le dit clairement
            // plutôt que de laisser l'IA répondre avec un formulaire vide déguisé en succès.
            $reason = ($ext === 'pdf')
                ? "ce PDF ne contient pas de texte extractible (probablement un document scanné/photographié)."
                : "aucun contenu exploitable n'a pu être extrait de ce fichier (.$ext).";
            echo json_encode([
                'success' => false,
                'error'   => "Impossible d'analyser « $origName » : $reason Réessayez avec un autre fichier, ou importez des photos/scans (JPG ou PNG) de chaque page, ou collez le texte directement dans l'onglet « Texte »."
            ]);
            ph_exit();
        }
    }

    if (!empty($textBlocks)) {
        $messageContent[] = ['type' => 'text', 'text' => "\n\nDocuments à analyser :\n\n" . implode("\n\n", $textBlocks)];
    }

    if (!$hasContent) {
        echo json_encode(['success' => false, 'error' => 'Aucun contenu exploitable trouvé dans les fichiers.']);
        ph_exit();
    }
}

// ── Appel API avec fallback modèles ──────────────────────────
// Isolé en fonction pour pouvoir être rejoué avec un contenu différent
// (ex : bascule texte → images rasterisées) sans dupliquer la logique.
function callOpenRouterModels(array $messageContent, bool $hasImages, array $freeModels, int $maxTokens): array {
    $payload = [
        'messages'    => [['role' => 'user', 'content' => $messageContent]],
        'temperature' => 0.05,
        'max_tokens'  => $maxTokens,
    ];

    $lastError     = 'Aucun modèle disponible.';
    $finalResponse = null;
    $modelUsed     = '';

    // Budget de temps global : au-delà, on arrête d'essayer d'autres modèles plutôt que
    // de garder le worker PHP occupé pendant des minutes (ce qui peut provoquer des
    // "502 Bad Gateway" sur TOUT le site le temps que les workers PHP-FPM se libèrent).
    $requestStartedAt = microtime(true);
    $maxTotalSeconds   = 45;

    $cles = \App\Services\ApiKeyStore::clesIa() ?: [OPENROUTER_API_KEY];   // relève si la première clé est refusée ou épuisée
    $nbModels = max(1, count($freeModels));
    foreach (array_values($freeModels) as $mi => $model) {
        aiProgress('analysing', 48 + intdiv(40 * $mi, $nbModels), $mi === 0
            ? "Analyse de votre CV par l'IA…"
            : "Analyse de votre CV par l'IA… (nouvel essai " . ($mi + 1) . ' sur ' . $nbModels . ')');
        if ((microtime(true) - $requestStartedAt) > $maxTotalSeconds) {
            $lastError = 'Délai global dépassé en essayant les modèles disponibles.';
            break;
        }

        $payload['model'] = $model;
        $jsonPayload      = json_encode($payload);

        cleSuivante:
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => OPENROUTER_API_URL,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonPayload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $cles[0],
                'HTTP-Referer: ' . (defined('APP_URL') ? APP_URL : 'https://localhost'),
                'X-Title: ' . (defined('APP_NAME') ? APP_NAME : 'PortfolioHub'),
            ],
            CURLOPT_TIMEOUT        => 35,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) { $lastError = 'Erreur réseau : ' . $curlError; continue; }

        $decoded = json_decode($response, true);

        if ($httpCode !== 200) {
            $apiMsg = $decoded['error']['message'] ?? '';
            if (in_array($httpCode, [401, 402, 403, 429], true) && count($cles) > 1) { array_shift($cles); goto cleSuivante; }

            // Modèle indisponible → essayer suivant
            if (stripos($apiMsg,'no endpoints')!==false || stripos($apiMsg,'not available')!==false ||
                stripos($apiMsg,'unavailable')!==false || $httpCode===503) {
                $lastError = "Modèle $model indisponible.";
                continue;
            }

            if ($httpCode === 429) {
                return ['terminal' => true, 'httpCode' => 429, 'error' => 'L\'assistant IA est très demandé en ce moment. Réessayez dans une minute.', 'quota_exceeded' => true];
            }
            if ($httpCode === 401 || $httpCode === 403) {
                return ['terminal' => true, 'httpCode' => 403, 'error' => 'L\'assistant IA est momentanément indisponible. Vous pouvez remplir le formulaire à la main.'];
            }

            // Modèle ne supporte pas les images → réessayer en texte seul
            if ($hasImages && (stripos($apiMsg,'image')!==false || stripos($apiMsg,'vision')!==false || stripos($apiMsg,'multimodal')!==false)) {
                $textOnly = array_values(array_filter($messageContent, fn($b)=>$b['type']==='text'));
                if (!empty($textOnly)) {
                    $payload['messages'][0]['content'] = $textOnly;
                    $hasImages = false;
                    // ne pas continuer, retenter avec ce modèle en texte seul
                    $jsonPayload2 = json_encode($payload);
                    $ch2 = curl_init();
                    curl_setopt_array($ch2, [
                        CURLOPT_URL=>OPENROUTER_API_URL,CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,
                        CURLOPT_POSTFIELDS=>$jsonPayload2,
                        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$cles[0],'HTTP-Referer:'.(defined('APP_URL')?APP_URL:'https://localhost'),'X-Title:'.(defined('APP_NAME')?APP_NAME:'PortfolioHub')],
                        CURLOPT_TIMEOUT=>35,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_SSL_VERIFYPEER=>true,
                    ]);
                    $resp2 = curl_exec($ch2);
                    $code2 = curl_getinfo($ch2,CURLINFO_HTTP_CODE);
                    curl_close($ch2);
                    if ($code2===200) {
                        $dec2 = json_decode($resp2,true);
                        if (!empty($dec2['choices'][0]['message']['content'])) {
                            $finalResponse = $dec2; $modelUsed = $model; break;
                        }
                    }
                    continue;
                }
            }

            $lastError = $apiMsg ?: "Erreur HTTP $httpCode";
            continue;
        }

        $finalResponse = $decoded;
        $modelUsed     = $model;
        break;
    }

    if ($finalResponse === null) {
        \Illuminate\Support\Facades\Log::warning('Import IA : aucun modèle n\'a répondu', ['detail' => mb_substr((string) $lastError, 0, 300)]);
        return ['terminal' => true, 'httpCode' => 502, 'error' => 'L\'assistant IA n\'a pas pu répondre. Réessayez dans un instant ou remplissez le formulaire à la main.'];
    }

    return ['terminal' => false, 'response' => $finalResponse, 'model' => $modelUsed];
}

// ── Garde-fou : un JSON valide mais entièrement vide n'est PAS un succès ──
// Sans ce contrôle, l'utilisateur voit "Formulaire pré-rempli avec succès !"
// alors qu'aucun champ n'a réellement été rempli. On cherche RÉCURSIVEMENT
// s'il existe au moins une chaîne de texte non vide quelque part dans la
// structure (y compris dans les tableaux d'objets imbriqués : compétences,
// expériences, formations…). Un tableau contenant un seul élément vide
// (ex: ["ou {"nom":"","niveau":80}]) doit être considéré comme vide — un
// simple `!empty($array)` ne suffit pas car un tableau à 1 élément vide
// n'est PAS un tableau PHP vide, d'où le faux "succès" précédent.
function aiValueHasContent($value): bool {
    if (is_array($value)) {
        foreach ($value as $v) {
            if (aiValueHasContent($v)) return true;
        }
        return false;
    }
    if (is_string($value)) return trim($value) !== '';
    return false; // nombres/booléens seuls (ex: niveau par défaut) ne comptent jamais comme "contenu extrait"
}

function aiResponseIsEffectivelyEmpty(array $data): bool {
    return !aiValueHasContent($data);
}

// ── Répare une réponse JSON coupée en cours de génération (finish_reason
// "length" ou tout autre arrêt prématuré du modèle) : on referme
// proprement les chaînes/tableaux/objets restés ouverts, en respectant
// les guillemets et échappements, au lieu d'abandonner le formulaire.
// Sans ça, un CV volumineux qui dépasse d'un cheveu le budget de tokens
// renvoyait systématiquement "Impossible de parser la réponse IA" alors
// que 95% des champs étaient déjà présents dans la réponse tronquée.
function attemptJsonRepair(string $text): ?array {
    $stack    = [];
    $inString = false;
    $escape   = false;
    $len      = strlen($text);

    for ($i = 0; $i < $len; $i++) {
        $c = $text[$i];
        if ($escape) { $escape = false; continue; }
        if ($c === '\\') { $escape = true; continue; }
        if ($c === '"') { $inString = !$inString; continue; }
        if ($inString) continue;
        if ($c === '{' || $c === '[') { $stack[] = $c; }
        elseif ($c === '}' && end($stack) === '{') { array_pop($stack); }
        elseif ($c === ']' && end($stack) === '[') { array_pop($stack); }
    }

    $repaired = $text;
    if ($inString) $repaired .= '"';           // chaîne restée ouverte
    $repaired = rtrim($repaired);
    $repaired = rtrim($repaired, ',');         // virgule traînante avant fermeture
    while (!empty($stack)) {
        $repaired .= (array_pop($stack) === '{') ? '}' : ']';
    }

    $data = json_decode($repaired, true);
    return (json_last_error() === JSON_ERROR_NONE && is_array($data)) ? $data : null;
}

// ── Parse la réponse brute d'un modèle en tableau JSON, ou null si invalide ──
function parseAiJsonResponse(array $apiResponse): ?array {
    $rawText = $apiResponse['choices'][0]['message']['content'] ?? '';
    if (empty($rawText)) return null;

    $rawText = trim($rawText);
    $rawText = preg_replace('/^```(?:json)?\s*/i', '', $rawText);
    $rawText = preg_replace('/\s*```$/', '', $rawText);
    $rawText = trim($rawText);

    if (!str_starts_with($rawText, '{')) {
        $start = strpos($rawText, '{');
        if ($start !== false) $rawText = substr($rawText, $start);
    }

    $end = strrpos($rawText, '}');
    $candidate = ($end !== false) ? substr($rawText, 0, $end + 1) : $rawText;

    $data = json_decode($candidate, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) return $data;

    // La coupure du dernier "}" par strrpos n'a pas donné un JSON valide
    // (réponse tronquée en plein milieu d'une valeur) : on tente une
    // réparation structurelle sur le texte brut plutôt que d'abandonner.
    return attemptJsonRepair($rawText);
}

// Le schéma JSON du CV est nettement plus riche que celui du portfolio
// (compétences+logiciels+langues+formations+expériences+certifications+
// centres d'intérêt+références+réseaux, avec descriptions détaillées) :
// avec un max_tokens identique pour les deux, la réponse IA pour le CV
// était régulièrement tronquée en plein milieu du JSON, ce qui cassait
// systématiquement le parsing (alors que le portfolio, plus léger,
// tenait toujours dans la limite). On adapte donc le budget de tokens
// au type de formulaire soumis, quel que soit le document fourni.
$maxTokensForType = ($formType === 'cv') ? 8000 : 4096;

$attempt = callOpenRouterModels($messageContent, $hasImages, $freeModels, $maxTokensForType);
if ($attempt['terminal']) {
    ph_status($attempt['httpCode']);
    $out = ['success' => false, 'error' => $attempt['error']];
    if (!empty($attempt['quota_exceeded'])) { $out['quota_exceeded'] = true; }
    echo json_encode($out);
    ph_exit();
}

aiProgress('parsing', 92, 'Lecture de la réponse de l\'IA');
$extractedData = parseAiJsonResponse($attempt['response']);
$modelUsed     = $attempt['model'];

if ($extractedData === null) {
    echo json_encode(['success'=>false,'error'=>'La réponse de l\'assistant IA est illisible. Réessayez.']);
    ph_exit();
}

if (aiResponseIsEffectivelyEmpty($extractedData)) {
    echo json_encode([
        'success' => false,
        'error'   => "L'analyse n'a trouvé aucune information exploitable dans le contenu fourni. Si c'est un PDF scanné/photographié ou avec une mise en page complexe, essayez d'importer directement des photos (JPG/PNG) de chaque page, ou collez le texte dans l'onglet « Texte »."
    ]);
    ph_exit();
}

aiProgress('done', 100, 'Analyse terminée');
echo json_encode(['success'=>true,'data'=>$extractedData,'form_type'=>$formType,'model_used'=>$modelUsed]);
