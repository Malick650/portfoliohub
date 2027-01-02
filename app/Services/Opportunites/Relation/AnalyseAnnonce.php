<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Relation;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Classement\Intitules;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Noyau\Villes;
use App\Services\Opportunites\Pipeline\AntiArnaque;
use App\Services\Opportunites\Pipeline\Dedoublonneur;
use App\Services\Opportunites\Pipeline\Extracteur;
use App\Services\Opportunites\Pipeline\LectureReseaux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lit une annonce collée (message WhatsApp, affiche recopiée, e-mail) et remplit le formulaire (D-089) : recruteurs et administration.
 * Aucune IA, aucun appel extérieur, rien n'est enregistré. Ce qui n'est pas écrit reste vide et est signalé, jamais inventé.
 */
final class AnalyseAnnonce
{
    private const INDICATIFS = ['229' => 'BJ', '228' => 'TG', '225' => 'CI', '221' => 'SN', '226' => 'BF', '223' => 'ML', '227' => 'NE', '224' => 'GN', '237' => 'CM', '241' => 'GA',
        '242' => 'CG', '243' => 'CD', '235' => 'TD', '236' => 'CF', '234' => 'NG', '233' => 'GH', '254' => 'KE', '256' => 'UG', '255' => 'TZ', '250' => 'RW', '257' => 'BI', '251' => 'ET',
        '212' => 'MA', '213' => 'DZ', '216' => 'TN', '20' => 'EG', '261' => 'MG', '27' => 'ZA', '260' => 'ZM', '258' => 'MZ', '244' => 'AO', '509' => 'HT', '33' => 'FR', '32' => 'BE', '41' => 'CH',
        '352' => 'LU', '44' => 'GB', '49' => 'DE', '34' => 'ES', '39' => 'IT', '351' => 'PT', '971' => 'AE', '966' => 'SA', '974' => 'QA', '90' => 'TR', '91' => 'IN', '55' => 'BR', '52' => 'MX'];

    private const COMPETENCES = ['Excel', 'Word', 'PowerPoint', 'Pack Office', 'Sage', 'SAP', 'QuickBooks', 'Odoo', 'Photoshop', 'Illustrator', 'InDesign', 'Canva', 'Figma', 'AutoCAD', 'Revit', 'ArchiCAD',
        'PHP', 'Laravel', 'JavaScript', 'TypeScript', 'React', 'Vue.js', 'Angular', 'Node.js', 'Python', 'Django', 'Java', 'Spring Boot', 'Flutter', 'Kotlin', 'Swift', 'SQL', 'MySQL', 'PostgreSQL', 'MongoDB',
        'Docker', 'Linux', 'Git', 'WordPress', 'HTML', 'CSS', 'Power BI', 'Google Analytics', 'SEO', 'Community management', 'Permis B', 'Permis C', 'Permis D', 'Gestion de projet', 'Comptabilité générale',
        'Fiscalité', 'Audit', 'Négociation', 'Prospection', 'Service client', 'Gestion des stocks', 'Soins infirmiers', 'Électricité', 'Plomberie', 'Soudure', 'Maintenance'];

    private const LANGUES = ['Français' => 'francais|french', 'Anglais' => 'anglais|english', 'Espagnol' => 'espagnol|spanish|espanol', 'Allemand' => 'allemand|german|deutsch', 'Portugais' => 'portugais|portuguese|portugues',
        'Arabe' => 'arabe|arabic', 'Chinois' => 'chinois|mandarin|chinese', 'Italien' => 'italien|italian'];

    /**
     * @param  array<string,mixed>  $connu  champs déjà remplis par la personne : ils passent avant ce qui est lu
     * @return array{champs:array<string,mixed>, manques:list<array{champ:string,texte:string}>, alerte:?string, bloquant:bool, doublon:?array{id:int,titre:string}, intitule:?string}
     */
    public static function lire(string $texte, array $connu = []): array
    {
        $texte = mb_substr(trim(strip_tags(str_replace(["\r\n", "\r"], "\n", $texte))), 0, 8000);
        $clair = Texte::lettresSimples($texte);
        $lignes = array_values(array_filter(array_map(fn ($l) => trim((string) preg_replace('/^[^\p{L}\p{N}«"(+]+/u', '', $l)), explode("\n", $clair)), fn ($l) => $l !== ''));
        $plat = implode(' • ', $lignes);
        $n = ' ' . Texte::normaliser($clair) . ' ';

        $poste = self::poste($lignes, $plat);
        $employeur = self::employeur($plat);
        $ex = Extracteur::extraire($poste, $clair, ['employeur' => $employeur]);
        $lieu = LectureReseaux::lieu($poste, $plat);
        $v = ($lieu !== '' ? Villes::detecter($lieu) : null) ?? Villes::detecter($poste) ?? Villes::detecter($clair);
        $pays = $v[1] ?? self::paysCite($n) ?? self::paysDuNumero($ex['whatsapp'] ?? $ex['tel'] ?? '');
        $champs = [
            'poste' => $poste, 'employeur' => (string) ($ex['employeur'] ?? $employeur), 'pays' => $pays ?? '', 'ville' => $v[0] ?? '',
            'service' => match (true) {
                (bool) preg_match('/\b(bourses? d etudes?|bourses?|scholarships?|fellowship)\b/', $n) && ! preg_match('/\b(recrute|cdi|cdd)\b/', $n) => 'bourse',
                (bool) preg_match('/\b(stages?|stagiaires?|internships?|interns?|trainees?)\b/', Texte::normaliser($poste . ' ' . mb_substr($clair, 0, 200))) => 'stage',
                default => 'emploi',
            },
            'type_contrat' => self::contrat($n), 'date_limite' => $ex['date_limite'] ?? '', 'niveau_etudes' => self::niveau($n), 'experience_min' => self::experience($n),
            'competences' => self::competences($plat, $n), 'langues' => self::langues($n), 'salaire' => self::salaire($clair),
            'contact_email' => $ex['email'] ?? '', 'contact_tel' => $ex['tel'] ?? $ex['whatsapp'] ?? self::telephone($clair), 'contact_whatsapp' => $ex['whatsapp'] ?? '',
            'lien' => preg_match('#https?://[^\s<>"\']+#i', $clair, $m) ? rtrim($m[0], '.,;)') : '',
            'teletravail' => (bool) preg_match('/\b(teletravail|a distance|full remote|remote|home office)\b/', $n) && ! preg_match('/\b(pas de|sans|no) (teletravail|remote)\b/', $n),
        ];
        foreach ($connu as $k => $x) {
            if (array_key_exists($k, $champs) && $x !== null && $x !== '' && $x !== []) {
                $champs[$k] = $x;
            }
        }

        $manques = [];
        $dire = function (string $champ, bool $absent, string $phrase) use (&$manques) {
            if ($absent) {
                $manques[] = ['champ' => $champ, 'texte' => $phrase];
            }
        };
        $dire('poste', $champs['poste'] === '', 'Le poste recherché n’est pas clair.');
        $dire('employeur', $champs['employeur'] === '', 'Le nom de l’entreprise n’est pas écrit.');
        $dire('pays', $champs['pays'] === '', 'Le pays n’est pas précisé.');
        $dire('ville', $champs['ville'] === '' && ! $champs['teletravail'], 'La ville aide les candidats proches à trouver l’offre.');
        $dire('contact_email', $champs['contact_email'] === '' && $champs['contact_tel'] === '' && $champs['lien'] === '', 'Les candidats ne savent pas comment postuler.');
        $dire('type_contrat', $champs['type_contrat'] === '' && $champs['service'] === 'emploi', 'Le type de contrat n’est pas indiqué.');
        $dire('date_limite', $champs['date_limite'] === '', 'Aucune date limite : l’offre restera visible 60 jours au plus.');
        $dire('salaire', $champs['salaire'] === '' && $champs['service'] !== 'bourse', 'Le salaire n’est pas indiqué.');
        $dire('description', mb_strlen($texte) < 80, 'Ajoutez les missions et le profil recherché (80 caractères au moins).');

        $ar = AntiArnaque::evaluer((string) $champs['poste'], $clair, $champs['employeur'] ?: null, $champs['contact_whatsapp'] ?: null);
        $bloquant = $ar['score'] >= Reglages::entier('arnaque_rejet');
        $alerte = null;
        if ($bloquant || array_intersect(['argent', 'mobile_money', 'pyramide', 'montant'], $ar['signaux']) !== []) {
            $alerte = 'Cette annonce semble demander de l’argent ou promettre des gains. Les offres de ce type sont refusées.';
        } elseif ($ar['score'] >= Reglages::entier('arnaque_verifier')) {
            $alerte = 'Cette annonce sera relue par l’équipe avant d’être publiée.';
        }

        return ['champs' => $champs, 'manques' => $manques, 'alerte' => $alerte, 'bloquant' => $bloquant, 'doublon' => self::doublon($champs),
            'intitule' => ($i = Intitules::reperer((string) $champs['poste'])) ? Intitules::libelle($i['id']) : null];
    }

    /** Même offre déjà publiée (même poste, même employeur, même pays, moins de 60 jours). @return array{id:int,titre:string}|null */
    public static function doublon(array $c, int $sauf = 0): ?array
    {
        if (($c['poste'] ?? '') === '' || ($c['employeur'] ?? '') === '' || ! Schema::hasColumn('job_offers', 'empreinte_contenu')) {
            return null;
        }
        $o = DB::table('job_offers')->where('empreinte_contenu', Dedoublonneur::empreinteContenu((string) $c['poste'], (string) $c['employeur'], (string) ($c['pays'] ?: 'XX')))
            ->where('created_at', '>=', now()->subDays(60))->where('statut', 'actif')->where('id', '<>', $sauf)->first(['id', 'titre']);

        return $o ? ['id' => (int) $o->id, 'titre' => (string) $o->titre] : null;
    }

    private static function poste(array $lignes, string $plat): string
    {
        $fin = '(?=\s*(?:[•|;!?.\n]|,|\s[-–—]\s|\s\(|\((?!h|f|m)|$)|\s+(?:pour|bas[ée]e?s?|à|au|en|afin|ayant|avec|chez|dans|qui|dont|for|in|based|to|with|at|para|en|em)\s)';
        $article = '(?:un\s*\(e\)\s*|une?\s*\/\s*une?\s+|une?\s+|des\s+|deux\s+|trois\s+|quatre\s+|cinq\s+|an?\s+|\(?\d{1,3}\)?\s+)?';
        $essais = [
            '/(?:^|[•!.]\s*)(?:Intitul[ée](?: du poste)?|Poste(?: [àa] pourvoir| recherch[ée]| propos[ée])?|Titre(?: du poste)?|Profil recherch[ée]|Job Title|Position|Puesto|Cargo|Stelle|Vaga)\s*[:：]\s*(.{3,110}?)(?=\s*(?:•|\||;|$))/iu',
            '/(?:^|•\s*)(?:Offre (?:de stage|d[\'’]emploi)|Avis de recrutement|Recrutement|Stage|Bourse(?: d[\'’][ée]tudes?)?)\s*[:：\-–—]\s*(?:d[\'’]|de\s+)?' . $article . '(\p{L}.{2,90}?)(?=\s*(?:•|\||;|\s[-–—]\s|$))/iu',
            '/\b(?:recrutons|recrute(?:nt)?|recherchons|recherche(?:nt)?|embauche(?:nt|ons)?|cherche(?:nt|ons)?|hiring|looking for|contrata(?:mos)?|busca(?:mos)?)\b\s*(?:[:：\-–—•]\s*)*(?:activement\s+|actuellement\s+|urgemment\s+)?' . $article . '(\p{L}.{2,90}?)' . $fin . '/iu',
        ];
        foreach ($essais as $re) {
            if (preg_match($re, $plat, $m) && ($p = self::propre($m[1])) !== '' && Texte::normaliser($p) !== 'stagiaire') {
                return $p;
            }
        }
        // titre seul sur une ligne : « COMPTABLE CONFIRMÉ (H/F) – Dakar »
        foreach (array_slice($lignes, 0, 4) as $k => $l) {
            $l = (string) preg_replace('/^\s*(offre d[\'’]emploi|avis de recrutement|recrutement|urgent)\s*[:\-–—!]*\s*/iu', '', $l);
            $l = (string) preg_split('/\s[-–—|]\s|[.]\s/u', $l)[0];
            if (mb_strlen($l) >= 3 && mb_strlen($l) <= 90 && ! preg_match('/[!:@]|\d{4}|\b(?:recrut\w*|recherch\w*|embauch\w*|hiring|contrata\w*|busca\w*)\s*$/iu', $l)
                && (Intitules::reperer($l) !== null || preg_match('/(?:\(\s*|\s)[hfm]\s*\/\s*[hfm]\b/iu', $l) || ($k === 0 && count($lignes) > 1 && str_word_count(Texte::normaliser($l)) <= 6))) {
                $p = self::propre((string) preg_replace('~\s+[hfm]\s*/\s*[hfm]\s*$~iu', '', $l));   // « Chef comptable H/F » sans parenthèses
                if ($p !== '') {
                    return $p;
                }
            }
        }
        $i = Intitules::reperer($plat);

        return $i ? (string) Intitules::libelle($i['id']) : '';
    }

    private static function propre(string $t): string
    {
        $t = trim((string) preg_replace(['/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u', '/\s+/u'], ['', ' '], $t));
        $t = trim((string) preg_replace('/^[\s:.,;*•"\'«»–—-]+|[\s:.,;*•"\'«»–—-]+$/u', '', $t));
        if (! Texte::valeurSure($t, 3, 120) || preg_match('/^(poste|profil|personnel|candidats?|personnes?|collaborateurs?|talents?|suivante?s?|urgent)$/iu', $t)) {
            return '';
        }
        if (Texte::partMajuscules($t) > 0.6 && mb_strlen($t) > 4) {
            $t = Texte::casse($t);
        }

        return mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
    }

    private static function employeur(string $plat): string
    {
        // « La société SOTRAB SARL recrute », « Restaurant Le Baobab cherche »
        $nom = '((?:(?:Restaurant|H[ôo]tel|Cabinet|Groupe|Clinique|[ÉE]cole|Pharmacie|Boulangerie|Agence|Garage|Universit[ée]|Institut|ONG|Association|Banque)\s+)?\p{Lu}[\p{L}\p{N}&.\'’\-]*(?:\s+(?:de|du|des|la|le|et|&|\p{Lu}[\p{L}\p{N}&.\'’\-]*)){0,5})';
        if (preg_match('/(?:^|[•.!]\s*|\b(?:soci[ée]t[ée]|entreprise|structure|start-?up|ONG)\s+)' . $nom . '\s+(?:recrute|recherche|cherche|embauche|is hiring|contrata|busca)\b/u', $plat, $m)
            && ! preg_match('/^(Nous|On|Offre|Avis|Urgent|Une?|La|Le|Notre)\b(?!\s+\p{Lu})/u', $m[1])) {
            return trim((string) preg_replace('/^(La soci[ée]t[ée]|L[\'’]entreprise|La|Le|L[\'’])\s+(?=\p{Lu})/u', '', $m[1]), ' .-');
        }
        $e = LectureReseaux::employeur($plat);
        if ($e === '' && preg_match('/(?:^|•\s*)(Universit[ée]\s+(?:de |d[\'’])?\p{Lu}[\p{L}\-]+)/u', $plat, $m)) {
            $e = $m[1];
        }
        if ($e === '' && preg_match('/\b(?:au sein de|chez|rejoignez|l[\'’]entreprise|la soci[ée]t[ée]|le cabinet|le groupe|la structure)\s+((?:\p{Lu}[\p{L}\p{N}&.\'’\-]*)(?:\s+(?:de|du|des|et|&|\p{Lu}[\p{L}\p{N}&.\'’\-]*)){0,4})/u', $plat, $m)) {
            $e = $m[1];
        }
        $e = trim((string) preg_replace('/^(la soci[ée]t[ée]|l[\'’]entreprise|le cabinet(?=\s+\p{Ll}))\s+/iu', '', $e));

        return preg_match('/^(poste|avis|offre|urgent|recrutement|nous|cotonou|dakar)$/iu', $e) ? '' : $e;
    }

    private static function paysCite(string $n): ?string
    {
        $trouve = null;
        $long = 0;
        foreach (JobSearchEngine::world() as $code => $noms) {
            foreach ((array) $noms as $nom) {
                $k = is_string($nom) ? Texte::normaliser($nom) : '';
                if (mb_strlen($k) >= 4 && mb_strlen($k) > $long && str_contains($n, ' ' . $k . ' ')) {
                    $trouve = (string) $code;
                    $long = mb_strlen($k);
                }
            }
        }

        return $trouve;
    }

    private static function paysDuNumero(string $tel): ?string
    {
        $t = preg_replace('/^00/', '+', preg_replace('/[^\d+]/', '', $tel) ?? '') ?? '';
        for ($l = 3; $l >= 2 && str_starts_with($t, '+'); $l--) {
            if (isset(self::INDICATIFS[substr($t, 1, $l)])) {
                return self::INDICATIFS[substr($t, 1, $l)];
            }
        }

        return null;
    }

    private static function telephone(string $t): string
    {
        return preg_match('/(?<![\d\/])((?:\+|00)\d[\d\s.\-]{7,17}\d)(?!\d)/', $t, $m) ? trim((string) preg_replace('/[^\d+ ]/', ' ', $m[1])) : '';
    }

    private static function contrat(string $n): string
    {
        foreach (['CDI' => 'cdi|contrat a duree indeterminee|permanent', 'CDD' => 'cdd|contrat a duree determinee|fixed term', 'Alternance' => 'alternance|apprentissage', 'Stage' => 'stages?|stagiaires?|internship',
            'Freelance' => 'freelance|independant', 'Consultance' => 'consultance|consultancy', 'Concours' => 'concours'] as $v => $re) {
            if (preg_match('/ (' . $re . ') /', $n)) {
                return $v;
            }
        }

        return '';
    }

    /** Ce qu'une annonce demande (texte déjà normalisé). @return array{annees:?int, niveau:?int} */
    public static function exigences(string $n): array
    {
        $a = self::experience(' ' . $n . ' ');
        $v = self::niveau(' ' . $n . ' ');

        return ['annees' => $a === '' ? null : (int) $a, 'niveau' => $v === '' ? null : (int) $v];
    }

    /** Niveau d'un diplôme écrit dans un CV (0 : inconnu). */
    public static function niveauDe(string $diplome): int
    {
        return (int) self::niveau(' ' . Texte::normaliser($diplome) . ' ');
    }

    private static function niveau(string $n): string
    {
        return match (true) {
            (bool) preg_match('/ (doctorat|phd|bac 8) /', $n) => '6',
            (bool) preg_match('/ (bac 5|bac 4|master|maitrise en|ingenieur d etat|diplome d ingenieur) /', $n) => '5',
            (bool) preg_match('/ (bac 3|licence|bachelor) /', $n) => '4',
            (bool) preg_match('/ (bac 2|bts|dut|deug) /', $n) => '3',
            (bool) preg_match('/ (bac|baccalaureat|high school) /', $n) => '2',
            (bool) preg_match('/ (bepc|cap|cep|bep) /', $n) => '1',
            (bool) preg_match('/ (sans diplome|aucun diplome) /', $n) => '0',
            default => '',
        };
    }

    private static function experience(string $n): string
    {
        if (preg_match('/ (\d{1,2}) (?:a \d{1,2} )?(?:ans?|annees?|years?)(?: \w+){0,4} (?:d )?(?:experience|expertise)/', $n, $m) || preg_match('/ experience(?: \w+){0,6} (\d{1,2}) (?:ans?|annees?|years?) /', $n, $m)) {
            return (int) $m[1] <= 40 ? (string) (int) $m[1] : '';
        }

        return preg_match('/ (debutants? accepte|sans experience|premiere experience|no experience)/', $n) ? '0' : '';
    }

    private static function competences(string $plat, string $n): string
    {
        $l = [];
        foreach (self::COMPETENCES as $c) {
            if (str_contains($n, ' ' . Texte::normaliser($c) . ' ')) {
                $l[Texte::normaliser($c)] = $c;
            }
        }
        if (preg_match('/(?:Comp[ée]tences?(?: requises| recherch[ée]es| cl[ée]s)?|Skills)\s*[:：]\s*(?:•\s*)?([^•]{4,220})/iu', $plat, $m)) {
            foreach (preg_split('/[,;\/]| et | and /u', $m[1]) ?: [] as $x) {
                $x = trim($x, ' .-');
                if (mb_strlen($x) >= 2 && mb_strlen($x) <= 40) {
                    $l[Texte::normaliser($x)] ??= mb_strtoupper(mb_substr($x, 0, 1)) . mb_substr($x, 1);
                }
            }
        }

        return implode(', ', array_slice(array_values($l), 0, 12));
    }

    private static function langues(string $n): string
    {
        return implode(', ', array_keys(array_filter(self::LANGUES, fn ($re) => (bool) preg_match('/ (' . $re . ') /', $n))));
    }

    private static function salaire(string $t): string
    {
        return preg_match('/(\d[\d\s.,]{2,12}(?:\s*(?:à|-|–|to|et)\s*\d[\d\s.,]{2,12})?\s*(?:f\s?cfa|fcfa|xof|xaf|euros?|€|\$|usd|dirhams?|mad|naira|ngn|gnf|cdf|ghs|kes)(?:\s*(?:net|brut|nets|bruts))?(?:\s*(?:\/|par|per)\s*(?:mois|an|jour|heure|month|year|day|hour))?)/iu', $t, $m)
            && preg_match('/(salaire|r[ée]mun[ée]ration|salary|gratification|indemnit[ée]|paie|pay|\/|par mois|per month)/iu', $t) ? trim((string) preg_replace('/\s+/u', ' ', $m[1])) : '';
    }

    /**
     * Range une offre saisie dans l'administration comme celles du moteur : pays, ville, service, métier, note, contacts et alertes.
     * Sans cela, elle n'apparaissait dans aucune recherche par pays (constaté le 26/12/2026).
     */
    public static function ranger(int $id, array $saisi = [], bool $prevenir = true): void
    {
        $o = DB::table('job_offers')->where('id', $id)->first();
        if (! $o) {
            return;
        }
        $a = self::lire($o->titre . "\n" . $o->lieu . "\n" . $o->description, array_filter(['poste' => $o->titre, 'employeur' => $o->employeur, 'pays' => $saisi['pays'] ?? '']))['champs'];
        $v = Villes::detecter((string) $o->lieu);
        $pays = JobSearchEngine::resolveCountry((string) ($saisi['pays'] ?? '')) ?: ($o->pays ?: ($v[1] ?? $a['pays'])) ?: null;
        $maj = ['pays' => $pays, 'service' => in_array($saisi['service'] ?? '', ['emploi', 'stage', 'bourse'], true) ? $saisi['service'] : ($o->service ?: $a['service']), 'canal' => $o->canal ?: 'depot',
            'origine' => $o->origine ?: 'manuel', 'ville' => $v[0] ?? $o->ville, 'date_publication' => $o->date_publication ?: date('Y-m-d'),
            'empreinte_contenu' => Dedoublonneur::empreinteContenu((string) $o->titre, (string) $o->employeur, $pays ?? 'XX'),
            'note' => max((int) $o->note, 70 + ($a['contact_email'] || $a['contact_tel'] || $o->lien_source ? 8 : 0) + ($o->employeur ? 4 : 0) + ($v ? 3 : 0)), 'updated_at' => now()];
        foreach (['contact_email', 'contact_tel', 'contact_whatsapp'] as $k) {
            $maj[$k] = array_key_exists($k, $saisi) ? (trim((string) $saisi[$k]) ?: null) : ($o->$k ?: ($a[$k] ?: null));
        }
        if (! $o->ulid) {
            $maj['ulid'] = (string) \Illuminate\Support\Str::ulid();
        }
        $cols = array_flip(Schema::getColumnListing('job_offers'));
        DB::table('job_offers')->where('id', $id)->update(array_intersect_key($maj, $cols));
        Intitules::classerOffre($id, (string) $o->titre, (string) $pays, (string) $o->employeur, 'depot');
        if ($prevenir && $o->statut === 'actif') {
            Alertes::planifier([$id]);
        }
    }
}
