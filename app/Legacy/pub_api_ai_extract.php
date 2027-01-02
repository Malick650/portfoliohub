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

// Sans clé d'IA, un texte, un Word ou un PDF d'origine est quand même lu par le site (D-096) ; une photo est lue par l'appareil.
$sansCle = \App\Services\ApiKeyStore::clesIa() === [] && (!defined('OPENROUTER_API_KEY') || empty(OPENROUTER_API_KEY) || OPENROUTER_API_KEY === 'VOTRE_CLE_OPENROUTER_ICI');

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
{"prenom":"","nom":"","titre":"","localisation":"","bio":"","email":"","telephone":"","whatsapp":"","facebook":"","instagram":"","linkedin":"","competences":[""],"langues":[""],"experiences":[{"lieu":"","date_debut":"","date_fin":"","duree":""}],"formations":[{"filiere":"","ecole":"","annee":"","diplome":""}],"projets":[{"titre":"","description":"","lien":"","technologies":""}]}';
    }

    return 'Tu es un expert en extraction d\'informations pour la création de CV. Analyse MINUTIEUSEMENT tout document, image ou texte fourni.

RÈGLES D\'EXTRACTION CHIRURGICALE :

▸ IDENTITÉ
  - GENRE : détecte via civilité (M./Mme), pronoms (il/elle), accords (né=homme, née=femme, marié=homme, mariée=femme). Valeurs : "homme"|"femme"|""
  - DATE DE NAISSANCE : cherche "né(e) le", "Date de naissance", "D.N". Convertis TOUJOURS en DD/MM/YYYY. Ex: "né le 5 août 1990"→"05/08/1990". Année seule→"" (ne JAMAIS inventer le jour ni le mois)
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

// ── Construction du message ───────────────────────────────────

$prompt         = buildPrompt($formType) . "\n\nEXCEPTION : si le document est une OFFRE D'EMPLOI (recrutement, missions, profil recherché, comment postuler) et non le CV d'une personne, réponds seulement {\"type_document\":\"offre\",\"texte\":\"<tout le texte du document recopié, une ligne par point>\"}.";
$hasContent     = false;
$messageContent = [];
$hasImages      = false;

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

    $mimeMap    = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    $textBlocks = [];

    $nbToRead = count($uploadedFiles);
    foreach ($uploadedFiles as $idx => $file) {
        $tmpPath  = $file['tmp_name'];
        $origName = $file['name'];
        aiProgress('reading', 32 + intdiv(14 * $idx, max(1, $nbToRead)), $nbToRead > 1
            ? 'Lecture du document ' . ($idx + 1) . ' sur ' . $nbToRead . ' : ' . mb_substr($origName, 0, 60)
            : 'Lecture du document : ' . mb_substr($origName, 0, 60));
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $fileOk   = false; // devient true seulement si on a effectivement récupéré quelque chose d'exploitable

        // Lecture commune à tout le site (D-091) : texte lu sur le serveur ; photo ou PDF scanné → pages allégées pour l'IA.
        if (isset($mimeMap[$ext])) {
            foreach (\App\Support\Documents\TexteDocument::images($tmpPath, $ext) as $adresse) {
                $messageContent[] = ['type' => 'image_url', 'image_url' => ['url' => $adresse]];
                $hasImages = $fileOk = true;
            }

        } elseif (in_array($ext, ['pdf', 'docx', 'txt', 'md'], true)) {
            $texte = (string) \App\Support\Documents\TexteDocument::lire($tmpPath, $ext);
            if (mb_strlen(trim($texte)) >= 40) {
                $textBlocks[] = "--- Document : $origName ---\n" . mb_substr($texte, 0, 30000);
                $fileOk = true;
            } elseif ($ext === 'pdf') {
                $nettes = false;
                foreach (\App\Support\Documents\TexteDocument::images($tmpPath, 'pdf', $nettes) as $adresse) {
                    $messageContent[] = ['type' => 'image_url', 'image_url' => ['url' => $adresse]];
                    $hasImages = $fileOk = true;
                }
                $toutNet = $nettes && ($toutNet ?? true);
            }

        } else {
            if (count($uploadedFiles) === 1 && $ext === 'doc') {
                echo json_encode(['success' => false, 'error' => 'Ancien format Word (.doc) : ouvrez-le et enregistrez-le en .docx ou en PDF, puis renvoyez-le.']);
                ph_exit();
            }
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
            $reason = isset($mimeMap[$ext]) ? "l'image est abîmée ou d'un format inattendu."
                : ($ext !== 'pdf' ? 'le document est vide ou abîmé.'
                : (\App\Support\Documents\LecteurPdf::protege($tmpPath) ? 'ce PDF est protégé. Enregistrez-le sans protection.' : 'aucun texte et aucune page scannée lisible dans ce PDF.'));
            echo json_encode([
                'success' => false,
                'error'   => "Impossible de lire « $origName » : $reason Vous pouvez aussi envoyer une photo de chaque page ou coller le texte."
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
        'reasoning'   => ['enabled' => false],   // la réflexion ralentit et coûte sans mieux extraire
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
            CURLOPT_TIMEOUT        => $hasImages && \App\Services\Ai\AiModels::mode() !== 'optimized' ? 18 : 35,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $debutIa   = microtime(true);
        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $lue = json_decode((string) $response, true);
        \App\Services\Commande\Mesures::ia(($_POST["form_type"] ?? "cv") === "portfolio" ? "portfolio_import" : "cv_import", $model, $cles[0], $debutIa, $curlError ? 0 : (int) $httpCode, $lue, trim((string) ($lue['choices'][0]['message']['content'] ?? '')) !== '', $curlError);
        if ($curlError) { \App\Services\Ai\AiModels::signaler($model); $lastError = 'Erreur réseau : ' . $curlError; continue; }

        $decoded = json_decode($response, true);

        if ($httpCode !== 200) {
            $apiMsg = $decoded['error']['message'] ?? '';
            if (in_array($httpCode, [401, 402, 403, 429], true) && count($cles) > 1) { array_shift($cles); goto cleSuivante; }

            // Modèle indisponible → essayer suivant
            if (stripos($apiMsg,'no endpoints')!==false || stripos($apiMsg,'not available')!==false ||
                stripos($apiMsg,'unavailable')!==false || $httpCode===503) {
                \App\Services\Ai\AiModels::signaler($model);
                $lastError = "Modèle $model indisponible.";
                continue;
            }

            // limite du jour du compte gratuit : inutile d'insister ; limite passagère : modèle suivant, puis un nouvel essai (D-090)
            if ($httpCode === 429 && !\App\Services\Ai\LimiteIa::noter($decoded) && $mi < $nbModels - 1) {
                $lastError = 'Modèle très demandé.';
                sleep(2);
                continue;
            }
            if ($httpCode === 429) {
                return ['terminal' => true, 'httpCode' => 429, 'error' => \App\Services\Ai\LimiteIa::epuisee() ? \App\Services\Ai\LimiteIa::MESSAGE : 'L\'assistant IA est très demandé en ce moment. Réessayez dans une minute.', 'quota_exceeded' => true];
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
        if ($mi < $nbModels - 1 && parseAiJsonResponse($decoded) === null) { \App\Services\Ai\AiModels::signaler($model); $lastError = 'Réponse illisible.'; continue; }   // réponse illisible : modèle suivant, sans refaire cliquer
        \App\Services\Ai\AiModels::retenir('cv_import', $decoded['model'] ?? null);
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

// Longueur de réponse : la même pour tous. Trop courte, elle coupe le JSON au milieu et les dernières rubriques
// (projets, réseaux) d'un document long sont perdues.
$maxTokensForType = 8000;

// Lecture directe (D-091) : quand le texte se range en entier dans les rubriques, l'IA n'apporterait rien : réponse immédiate et gratuite.
$brut = $textInput !== '' ? $textInput : implode("\n", $textBlocks ?? []);
// Une offre d'emploi à la place d'un CV (D-131) : le poste et les compétences demandées sont proposés, au lieu d'un échec.
if (!$hasImages && \App\Support\Cv\OffreImportee::est($brut)) {
    aiProgress('done', 100, 'Lecture terminée');
    echo json_encode(['success' => true, 'data' => new \stdClass(), 'offre' => \App\Support\Cv\OffreImportee::lire($brut), 'form_type' => $formType, 'model_used' => '']);
    ph_exit();
}
if (!$hasImages && \App\Support\Cv\CvTexteBrut::complet($brut)) {
    aiProgress('done', 100, 'Lecture terminée');
    echo json_encode(['success' => true, 'data' => \App\Support\Cv\CvTexteBrut::lire($brut, $formType === 'portfolio' ? 'portfolio' : 'cv'), 'form_type' => $formType, 'model_used' => '']);
    ph_exit();
}

// Lettres transformées en dessins (« Microsoft Print to PDF », D-095) : l'appareil lit ces pages nettes en quelques secondes, l'IA gratuite en plus d'une minute.
if ($hasImages && !empty($toutNet) && empty($textBlocks) && count($uploadedFiles) === 1) {
    aiProgress('reading', 46, 'Lecture des pages sur votre appareil');
    echo json_encode(['success' => false, 'error' => \App\Support\Documents\TexteDocument::DESSINE,
        'pages' => array_values(array_map(fn ($b) => $b['image_url']['url'], array_filter($messageContent, fn ($b) => $b['type'] === 'image_url')))]);
    ph_exit();
}

// le modèle gratuit change à chaque appel : un second essai a de bonnes chances
// ; pour une photo, un seul essai court : l'appareil la lit en 2 à 3 secondes si l'IA gratuite ne répond pas (D-096)
$photoGratuite = $hasImages && \App\Services\Ai\AiModels::mode() !== 'optimized';
if ($photoGratuite) { $freeModels = array_slice($freeModels, 0, 2); }   // le modèle qui vient de réussir, puis le routeur gratuit
if (count($freeModels) === 1 && !$photoGratuite) { $freeModels[] = $freeModels[0]; }
// Même document renvoyé (double envoi, page rechargée) : la lecture déjà faite est rendue tout de suite (D-096). Chiffrée, propre au compte, 15 minutes.
$memeDoc = 'ia-lu:' . (int) $_SESSION['user_id'] . ':' . hash('sha256', $formType . json_encode($messageContent, JSON_INVALID_UTF8_SUBSTITUTE));
$dejaLu = rescue(fn () => json_decode(\Illuminate\Support\Facades\Crypt::decryptString((string) \Illuminate\Support\Facades\Cache::get($memeDoc, '')), true), null, false);
if (is_array($dejaLu)) {
    aiProgress('done', 100, 'Lecture terminée');
    echo json_encode(['success' => true, 'data' => $dejaLu, 'form_type' => $formType, 'model_used' => '']);
    ph_exit();
}

$place = null;
if ($sansCle) {
    $attempt = ['terminal' => true, 'httpCode' => 503, 'error' => 'L\'assistant IA n\'est pas disponible sur ce site pour le moment.'];
} elseif (\App\Services\Ai\LimiteIa::epuisee()) {
    $attempt = ['terminal' => true, 'httpCode' => 429, 'error' => \App\Services\Ai\LimiteIa::MESSAGE, 'quota_exceeded' => true];
} elseif ($photoGratuite && \Illuminate\Support\Facades\Cache::has('ia:photo-gratuite-en-panne')) {
    $attempt = ['terminal' => true, 'httpCode' => 503, 'error' => "L'image n'a pas pu être lue. Envoyez votre CV en Word ou en PDF d'origine : il est lu tout de suite."];
} elseif (($place = \App\Services\Ai\Places::prendre('import')) === null) {
    $attempt = ['terminal' => true, 'httpCode' => 429, 'error' => 'Beaucoup de documents sont lus en ce moment. Réessayez dans une minute.'];
} else {
    try {
        $attempt = callOpenRouterModels($messageContent, $hasImages, $freeModels, $maxTokensForType);
        if ($photoGratuite && $attempt['terminal']) { \Illuminate\Support\Facades\Cache::put('ia:photo-gratuite-en-panne', 1, 600); }   // les photos suivantes n'attendent pas la même panne
    } finally {
        rescue(fn () => $place->release(), null, false);
    }
}
if ($attempt['terminal']) {
    // Secours sans IA (D-090) : le texte du document est rangé par rubriques, l'import ne se termine plus par un simple refus
    if (mb_strlen(trim($brut)) >= 60) {
        $lu = \App\Support\Cv\CvTexteBrut::lire($brut, $formType === 'portfolio' ? 'portfolio' : 'cv');
        if (\App\Support\Cv\CvTexteBrut::utile($lu)) {
            aiProgress('done', 100, 'Lecture terminée');
            echo json_encode(['success' => true, 'data' => $lu, 'form_type' => $formType, 'model_used' => '', 'sans_ia' => true]);
            ph_exit();
        }
    }
    ph_status($attempt['httpCode']);
    $out = ['success' => false, 'error' => $hasImages && !empty($attempt['quota_exceeded']) && \App\Services\Ai\LimiteIa::epuisee()
        ? "La lecture d'une photo ou d'un scan a besoin de l'assistant IA, qui a atteint sa limite d'aujourd'hui. Envoyez votre CV en Word ou en PDF d'origine : il est lu tout de suite."
        : $attempt['error']];
    if (!empty($attempt['quota_exceeded'])) { $out['quota_exceeded'] = true; }
    // photo ou scan : le navigateur sait lire ces pages sans IA (public/js/ph-lire-photo.js, D-091)
    if ($hasImages) {
        $out['pages'] = array_slice(array_values(array_map(fn ($b) => $b['image_url']['url'], array_filter($messageContent, fn ($b) => $b['type'] === 'image_url'))), 0, 6);
    }
    echo json_encode($out);
    ph_exit();
}

aiProgress('parsing', 92, 'Lecture de la réponse de l\'IA');
$extractedData = parseAiJsonResponse($attempt['response']);
$modelUsed     = $attempt['model'];

if ($extractedData === null && mb_strlen(trim($brut)) >= 60 && \App\Support\Cv\CvTexteBrut::utile($lu = \App\Support\Cv\CvTexteBrut::lire($brut, $formType === 'portfolio' ? 'portfolio' : 'cv'))) {
    $extractedData = $lu;   // réponse de l'IA illisible : le texte est rangé sans elle
}
if ($extractedData === null) {
    echo json_encode(['success'=>false,'error'=>'La réponse de l\'assistant IA est illisible. Réessayez.']);
    ph_exit();
}

// L'IA a reconnu une offre sur l'image (D-131) : elle rend le texte recopié, rangé ici sans rien inventer.
if (($extractedData['type_document'] ?? '') === 'offre' && is_string($extractedData['texte'] ?? null) && mb_strlen(trim($extractedData['texte'])) >= 80) {
    aiProgress('done', 100, 'Analyse terminée');
    echo json_encode(['success' => true, 'data' => new \stdClass(), 'offre' => \App\Support\Cv\OffreImportee::lire($extractedData['texte']), 'form_type' => $formType, 'model_used' => $modelUsed]);
    ph_exit();
}
unset($extractedData['type_document'], $extractedData['texte']);

// Image dont l'IA ne tire rien : l'appareil la lit, puis le texte revient ici (D-131). Plus d'échec sans seconde lecture.
if ($hasImages && aiResponseIsEffectivelyEmpty($extractedData)) {
    echo json_encode(['success' => false, 'error' => "Ce document n'a pas pu être lu. Reprenez la photo bien à plat, nette et éclairée, ou collez le texte.",
        'pages' => array_slice(array_values(array_map(fn ($b) => $b['image_url']['url'], array_filter($messageContent, fn ($b) => $b['type'] === 'image_url'))), 0, 6)]);
    ph_exit();
}

if (aiResponseIsEffectivelyEmpty($extractedData)) {
    echo json_encode([
        'success' => false,
        'error'   => "L'analyse n'a trouvé aucune information exploitable dans le contenu fourni. Si c'est un PDF scanné/photographié ou avec une mise en page complexe, essayez d'importer directement des photos (JPG/PNG) de chaque page, ou collez le texte dans l'onglet « Texte »."
    ]);
    ph_exit();
}

rescue(fn () => \Illuminate\Support\Facades\Cache::put($memeDoc, \Illuminate\Support\Facades\Crypt::encryptString((string) json_encode($extractedData)), 900), null, false);
aiProgress('done', 100, 'Analyse terminée');
echo json_encode(['success'=>true,'data'=>$extractedData,'form_type'=>$formType,'model_used'=>$modelUsed]);
