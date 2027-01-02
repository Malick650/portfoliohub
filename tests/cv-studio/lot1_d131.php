<?php
/** D-131 : offre envoyée à la place d'un CV, IA vraiment arrêtée, fausse « attaque en cours », nom des formules. Chargé par run.php. */

use App\Support\Cv\OffreImportee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Offre envoyée à la place d\'un CV (D-131)', function () {
    $offre = <<<'TXT'
RECRUTEMENT
ALPHA Assurances Vie Cameroun
Responsable Réseau Propriétaire (F/H)
Q Douala / Cameroun
Développer, animer et piloter le réseau commercial propriétaire afin
d'atteindre les objectifs de production, de fidélisation et de rentabilité.
Responsabilités principales
= Décliner le plan stratégique en objectifs de production
par Bureau Direct, par agence et par commercial ;
= Produire les tableaux de bord mensuels et mettre en
œuvre les plans correctifs ;
Compétences requises
= Maîtrise des produits d'assurance Vie et des
contraintes de placement associées
= Bonne connaissance du code CIMA;
= Bonne maîtrise de la suite Office 365;
“ Bonnes aptitudes rédactionnelles;
= Sens de rigueur et d'éthique professionnelle
= Sens aigu de l'analyse et de la décision,
= Capacité d'anticipation,
= Qualités de négociation
= Discrétion et confidentialité
Profil
= Être titulaire d'un diplôme de niveau Bac+4/5 en commerce, gestion ou assurance ;
= Justifier d'au moins 5 à 8 ans d'expérience commerciale en assurance vie, dont 3 ans en management
d'équipe:
Comment postuler ?
Merci d'envoyer votre Curriculum Vitae en précisant en oi « Recrutement Responsable Réseau
Propriétaire», à l'adresse suivante : recrutement@alpha.test au plus tard le vendredi 08
janvier 2027 à 17h00.
NB : Seules les candidatures retenues seront recontactées.
TXT;
    ok(OffreImportee::est($offre), 'affiche de recrutement reconnue');
    $o = OffreImportee::lire($offre);
    ok($o['titre'] === 'Responsable Réseau Propriétaire', 'poste lu sans « (F/H) » : ' . $o['titre']);
    ok(str_contains($o['employeur'], 'ALPHA Assurances'), 'entreprise lue : ' . $o['employeur']);
    ok($o['lieu'] === 'Douala', 'ville lue : ' . $o['lieu']);
    ok($o['date_limite'] === '2027-01-08', 'date limite lue : ' . $o['date_limite']);
    ok(in_array('Code CIMA', $o['competences'], true) && in_array('Capacité d\'anticipation', $o['competences'], true) && count($o['competences']) >= 7, 'compétences demandées : ' . implode(' | ', $o['competences']));
    ok($o['logiciels'] === ['Microsoft 365'], 'logiciel demandé : ' . implode(', ', $o['logiciels']));
    ok(! str_contains((string) json_encode(array_diff_key($o, ['texte' => 1])), '@'), 'l\'adresse du recruteur n\'est jamais proposée comme celle de la personne');
    $cv = "Awa KONÉ\nComptable\nawa@exemple.test\nNée le 12/03/1994\nProfil\nComptable rigoureuse, au moins 5 ans d'expérience.\nExpériences professionnelles\nComptable, Cabinet Alpha\n2018 - 2021\nAssistante, Beta\n2021 - présent\nFormation\nLicence en gestion\n2014 - 2017\nCompétences\nSage\nExcel";
    ok(! OffreImportee::est($cv), 'un vrai CV n\'est pas pris pour une offre');
    ok(! OffreImportee::est('Bonjour, je cherche un poste de vendeur à Cotonou.'), 'texte court : non');
});

group('Contrôle de l\'administrateur et libellés (D-131)', function () {
    $racine = dirname(__DIR__, 2);
    $f = (string) file_get_contents("$racine/app/Providers/AppServiceProvider.php");
    ok(str_contains($f, "config(['portfoliohub.openrouter.key' => '']);") && strpos($f, "=> '']);") > strpos($f, 'if (! $row &&'), 'toutes les clés désactivées : la clé du .env ne prend pas le relais');
    $s = (string) file_get_contents("$racine/app/Services/Commande/Securite.php");
    preg_match('/const ATTAQUES = \[(.*?)\]/s', $s, $m);
    ok(isset($m[1]) && ! preg_match('/paiement_|retrait|trop_de_requetes|recu_/', $m[1]), 'paiement, retrait ou clics répétés : jamais annoncés comme une attaque');
    ok(! str_contains((string) file_get_contents("$racine/app/Legacy/admin_subscriptions_index.php"), '?>Gratuit<?php'), 'abonnements : le nom écrit par l\'administration, jamais « Gratuit » à la place');
});
