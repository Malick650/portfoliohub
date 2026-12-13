# Journal des Ã©volutions

> Document permanent : une entrÃ©e par intervention qui modifie au moins un fichier, **la plus rÃ©cente en haut**.
> L'historique antÃ©rieur au 12/12/2026 (reconstruction v45 â†’ v58) est dans `MIGRATION_STATUS.md` (archive gelÃ©e).
> Ne jamais rÃ©Ã©crire une entrÃ©e passÃ©e : ajouter une correction dans une nouvelle entrÃ©e si nÃ©cessaire.

## ModÃ¨le d'entrÃ©e

```markdown
## JJ/MM/AAAA â€” Titre court

- **Demande** : ce que l'utilisateur a demandÃ© (une ou deux phrases).
- **Changements** : ce qui a Ã©tÃ© fait, et pourquoi.
- **Fichiers** : fichiers crÃ©Ã©s / modifiÃ©s / supprimÃ©s.
- **DÃ©cisions** : fiches D-xxx crÃ©Ã©es ou modifiÃ©es (ou Â« aucune Â»).
- **Tests lancÃ©s** : commande exacte et rÃ©sultat rÃ©el ; Â« aucun Â» si rien n'a Ã©tÃ© exÃ©cutÃ© (dire pourquoi).
- **Documentation mise Ã  jour** : ARCHITECTURE / DECISIONS / ETAT_ACTUEL / document de module.
- **Reste Ã  faire / points d'attention** : ce qui n'est pas terminÃ© ou pas vÃ©rifiÃ©.
```

---

## 13/12/2026 â€” Offres pour tous les pays (LinkedIn + Facebook partout), fenÃªtre d'offre immÃ©diate, clÃ©s API modifiables, boutons des popups alignÃ©s

- **Demandes** :
  - Ne privilÃ©gier aucun pays ; chaque pays doit avoir au moins des offres LinkedIn et Facebook.
  - La fenÃªtre d'une offre tarde Ã  s'afficher ; sur LinkedIn elle montrait Â« page introuvable Â» en 20 langues.
  - Administration â€º API : icÃ´nes de suppression bien rouges en mode sombre ; bouton Â« Modifier Â» qui remplit le formulaire, clÃ© affichable / masquable.
  - Tout le site, format ordinateur : boutons des popups sur une mÃªme ligne.
- **Changements** :
  - **Moteur, monde entier** :
    - LinkedIn / Facebook interrogÃ©s Ã  CHAQUE collecte (avant : seulement si moins de 8 offres) ;
    - un rÃ©seau absent de la requÃªte commune est cherchÃ© seul ;
    - mots de recrutement dans la langue du pays (fr, en, es, pt, ar : `lang()`, `RECRUIT_WORDS`), `hl` et requÃªtes de dÃ©couverte de sites adaptÃ©s.
  - **Â« Tous les pays Â»** :
    - rotation horaire sur 42 pays de tous les continents (`WORLD_ROTATION`, `mix()`) au lieu de BÃ©nin, CÃ´te d'Ivoire et SÃ©nÃ©gal ;
    - 1re page : 4 offres les plus rÃ©centes de CHAQUE pays prÃ©sent, en alternance.
  - **FenÃªtre d'offre** :
    - ouverture immÃ©diate avec l'extrait ;
    - texte complet prÃ©chargÃ© au survol / toucher et pour les 3 premiÃ¨res offres ;
    - lecture de la page d'origine limitÃ©e Ã  6 s (au lieu de 25 s) ;
    - LinkedIn / Facebook jamais lus (connexion exigÃ©e) ;
    - pages d'erreur reconnues (`isErrorPage`, plusieurs langues et Ã©critures) : jamais enregistrÃ©es, celles dÃ©jÃ  en base effacÃ©es ;
    - limite de la route dÃ©tail portÃ©e Ã  120 / min (prÃ©chargement).
  - **Administration â€º API** :
    - bouton Â« Modifier Â» : action `reveal` (clÃ© dÃ©chiffrÃ©e pour le formulaire, rÃ©ponse `no-store`, permission settings + CSRF) et `update` (clÃ© rechiffrÃ©e seulement si changÃ©e) ;
    - suppression rouge (claire et sombre).
  - **Popups, format ordinateur** :
    - balayage automatique des 15 pages d'administration, 14 pages utilisateur et de l'accueil, popups masquÃ©s et confirmations crÃ©Ã©es Ã  la demande compris ;
    - 3 popups avaient des boutons empilÃ©s, dÃ©sormais centrÃ©s (560 px) avec les boutons sur une ligne : Â« ModÃ¨le non disponible Â» (CV, portfolio), Â« Portfolio enregistrÃ© Â», offre de l'accueil.
- **Fichiers** : `app/Services/Jobs/JobSearchEngine.php`, `app/Services/ApiKeyStore.php`, `app/Legacy/admin_api.php`, `app/Legacy/user_offres_emploi.php`, `app/Support/Legacy/jobs.php`, `app/Legacy/pub_accueil.php`, `resources/views/user/cv-editor.php`, `resources/views/user/portfolio-editor.php`, `routes/web.php`, `tests/cv-studio/run.php`, `docs/JOURNAL.md`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** :
  - `.\tools\dev\tests.ps1` : PHP 1495 rÃ©ussis / 0 Ã©chouÃ© avant les derniers tests ajoutÃ©s ; JS 10/10.
  - DerniÃ¨re sÃ©rie PHP : voir la demande de fusion.
  - Site local :
    - Â« Modifier Â» remplit le formulaire et l'Å“il affiche la clÃ© ; enregistrement puis retour Ã  Â« Ajouter Â» vÃ©rifiÃ©s ;
    - suppression rouge (#f87171) en sombre ;
    - fenÃªtre d'offre LinkedIn ouverte en 13 ms avec son texte ;
    - popups alignÃ©s (CV, portfolio).
- **Reste Ã  faire** :
  - en production, vÃ©rifier une collecte rÃ©elle LinkedIn / Facebook sur un pays hors Afrique ;
  - chaque collecte peut coÃ»ter jusqu'Ã  2 recherches SerpApi de plus (rÃ©seau absent).

## 13/12/2026 â€” Offres : profil CV/portfolio Ã  l'arrivÃ©e, pays du visiteur, suggestions, listes des sites locaux lues directement

- **Demandes** :
  - Analyser cv.fr (compte de l'utilisateur dans Chrome) et d'autres sites, y compris les sources locales.
  - Recherche sans rÃ©sultat : suggÃ©rer d'autres mots, des synonymes.
  - Champ vide Ã  l'arrivÃ©e : offres d'aprÃ¨s les mots-clÃ©s de TOUS les CV et portfolios (postes, compÃ©tences).
  - Pays par dÃ©faut : celui d'oÃ¹ l'utilisateur visite le site.
  - Sans profil : offres gÃ©nÃ©rales.
- **Analyse** :
  - **cv.fr** (`/app/jobs`, API `/api/jobs?countryCode=â€¦&jobsPosition=â€¦&jobsLocation=â€¦&jobsRadius=100`) :
    - il s'appuie aussi sur SerpApi / Google Jobs ;
    - poste et ville sont prÃ©-remplis depuis le profil ;
    - le choix du pays se fait dans une liste avec recherche ;
    - les rÃ©sultats ont un `score` de correspondance et un salaire ;
    - les offres sont verrouillÃ©es sans abonnement ;
    - Niger sans mot-clÃ© : 0 offre (le nÃ´tre en trouvait 16).
  - **Sources locales**, lues avec NOS extracteurs : emploibenin 25, emploisenegal 25, tanitjobs 20, emploiguinee 19, emploiburkina 19, mediacongo 19, minajobs 24, emploitic 10, rekrute 7.
  - **Bogue trouvÃ©** : sur les sites Drupal, le `<body>` porte la classe Â« one-sidebar sidebar-second Â». Elle faisait passer tous les liens de la page pour une barre latÃ©rale, donc 0 offre.
- **Changements** :
  - `jobs.php` : l'analyse des zones s'arrÃªte Ã  `body`.
  - `crawlListing()` :
    - un lien d'offre est aussi reconnu Ã  son numÃ©ro d'annonce ;
    - Â« appel d'offres Â», Â« candidature spontanÃ©e Â» et autres textes de ce genre sont Ã©cartÃ©s.
  - `LISTING_URLS` + `crawlDirect()` : listes des sites locaux lues directement au dÃ©but de chaque collecte (12 s au plus). C'est gratuit et fonctionne mÃªme sans clÃ© SerpApi. Pendant les tests, aucun appel rÃ©seau n'est fait (`JOBS_NO_NETWORK`).
  - `profile()` : postes visÃ©s, compÃ©tences les plus citÃ©es, villes et pays, tirÃ©s de tous les CV et portfolios.
  - `recommended()` utilise les postes puis les compÃ©tences et ajoute un `score` (ville, mots du profil retrouvÃ©s). La page s'ouvre sur l'onglet Â« Pour vous Â» quand un profil existe ; sinon, elle montre toutes les offres du pays.
  - `suggestions()` : quand une recherche ne donne rien, la page propose des recherches cliquables (mot principal, synonymes).
  - Pays par dÃ©faut, dans l'ordre :
    1. pays du profil ;
    2. pays du visiteur, avec `visitorCountry()` : en-tÃªte CDN, sinon gÃ©olocalisation IP via `VisitTracker::geo(â€¦, true)`, avec cache de 24 h ;
    3. rÃ©gion de la langue du navigateur ;
    4. Â« Tous les pays Â».
  - Affichage : les anciennes pages de listes ou de catÃ©gories ne sont plus montrÃ©es (`listingTitle()`), et les doublons sont rÃ©unis.
- **Fichiers** : `app/Services/Jobs/JobSearchEngine.php`, `app/Support/Legacy/jobs.php`, `app/Services/VisitTracker.php`, `app/Legacy/user_offres_emploi.php`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** :
  - `.\tools\dev\tests.ps1` : PHP 1486 rÃ©ussis, 0 Ã©chouÃ© ; JS 10/10.
  - Site local :
    - arrivÃ©e â†’ onglet Â« Pour vous Â» ouvert, avec des scores ;
    - Â« souffleur de verre artisanal Â» â†’ aucune offre, avec la suggestion Â« souffleur Â» ;
    - collecte au BÃ©nin â†’ 23 offres lues directement sur emploibenin.com.
- **Reste Ã  faire / points d'attention** :
  - La gÃ©olocalisation IP envoie l'adresse IP du visiteur Ã  ip-api.com, comme le suivi des visites quand `PH_GEOIP=true`, mais ici sans ce rÃ©glage. Une seule fois par adresse et par 24 h.
  - La liste `LISTING_URLS` est Ã  surveiller : un site qui change sa page renvoie simplement 0 offre, et les autres sources prennent le relais.

## 13/12/2026 â€” Offres : pays tapÃ© librement, Â« RecommandÃ©es pour vous Â», domaines (modÃ¨le simoon-cv) ; studio de CV en mode sombre complet

- **Demandes** :
  - Mode sombre : le panneau des traductions du CV (langue, date, format de page) restait blanc ; Â« il faut bien faire les choses Â».
  - Offres : Â« l'utilisateur, s'il ne voit pas son pays, peut taper son pays Â».
  - Analyser les sites d'emploi ouverts dans Chrome (compte simoon-cv de l'utilisateur) et implÃ©menter ce modÃ¨le.
- **Ce qu'on a vu chez simoon-cv** (compte fictif de l'utilisateur, `/account/job-offers`) :
  - deux onglets : Â« RecommandÃ©es pour vous Â» et Â« Toutes les offres Â» ;
  - chaque recommandation dit pourquoi elle est proposÃ©e (Â« Correspond Ã  votre mÃ©tier : â€¦ Â· Ã€ Cotonou Â») ;
  - un filtre Â« Tous les domaines Â» ;
  - des fourchettes de salaire (non reprises : nos sources ne donnent pas de salaire fiable).
- **Changements** :
  - **Mode sombre, studio de CV** (`public/css/ph-theme.css`) : toutes les surfaces blanches de `cv-studio.css` passent en sombre. Cela couvre :
    - le panneau Langue/Date/Format, la fenÃªtre Â« Traduire en â€¦ ? Â» et son bouton Â« Conserver mon texte Â», jusque-lÃ  blanc et illisible ;
    - les menus, les onglets, les cartes, les champs et la barre d'aperÃ§u ;
    - les variables de la barre du haut (`--tb-*`) et l'en-tÃªte de l'aperÃ§u sur mobile.
    Les rÃ¨gles passent par `:where()` : les Ã©tats actifs gardent leur couleur. La feuille du CV reste blanche. VÃ©rifiÃ© Ã  l'Ã©cran, sur ordinateur et en 375 px.
  - **Pays libre** :
    - `config/pays_monde.php` : 196 pays, avec leur nom franÃ§ais et le nom attendu par Google ;
    - `JobSearchEngine::world()`, `countryName()`, `locationName()` ;
    - `resolveCountry()` : nom franÃ§ais ou anglais, avec ou sans accents, code Ã  2 lettres, alias (rdc, usa, ukâ€¦), ou dÃ©but de nom sans ambiguÃ¯tÃ© ;
    - `country()` accepte n'importe quel pays ;
    - page : champ texte avec liste de suggestions (`#jsPaysTxt` + `datalist`), contrÃ´lÃ© Ã  EntrÃ©e et quand on quitte le champ ; un pays inconnu est signalÃ© en rouge. Pour un pays sans site de dÃ©part, le moteur part en mode dÃ©couverte.
  - **ModÃ¨le simoon-cv** :
    - `recommended()` cherche les offres d'aprÃ¨s le titre du poste des CV (et du portfolio). Les offres de la ville du CV passent en premier ; chacune porte sa raison dans `match`. Si un mÃ©tier n'a pas Ã©tÃ© cherchÃ© rÃ©cemment, la collecte se lance en arriÃ¨re-plan.
    - `domainOf()` et `DOMAINS` (13 domaines) remplissent le filtre Â« Tous les domaines Â», qui ne montre que les domaines prÃ©sents.
    - `sameOffer()` Ã©carte les doublons : mÃªme intitulÃ©, mÃªme employeur, mÃªme pays, moins de 60 jours. Ce cas a Ã©tÃ© vu sur le Nigeria, avec deux annonces LinkedIn identiques.
    - Route : `GET /api/utilisateur/offres/recommandees`.
- **Fichiers** : `config/pays_monde.php` (nouveau), `app/Services/Jobs/JobSearchEngine.php`, `app/Http/Controllers/User/JobSearchController.php`, `routes/web.php`, `app/Legacy/user_offres_emploi.php`, `public/css/ph-theme.css`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** :
  - `.\tools\dev\tests.ps1` : PHP 1475 rÃ©ussis, 0 Ã©chouÃ© ; JS 10/10.
  - Site local, mode sombre : panneau de langue, fenÃªtre de traduction, 9 panneaux de la barre d'outils, import, photo, signature, enregistrement et mobile, sans aucune surface claire restante.
  - Pays Â« Atlantide Â» refusÃ© ; Â« nigeria Â» donne 10 offres rÃ©elles (SerpApi).
  - Onglet Â« RecommandÃ©es Â» : 15 offres Â« Correspond Ã  votre mÃ©tier : Comptable Â» (titre de poste mis sur le CV de test de la base locale).
- **Reste Ã  faire** :
  - En local, la clÃ© IA est factice : pour un pays anglophone, le mot-clÃ© reste en franÃ§ais. En production, les synonymes IA (`job_synonyms`) donnent les intitulÃ©s locaux.
  - Pas de salaire affichÃ© : les sources n'en donnent pas de faÃ§on fiable.

## 13/12/2026 â€” Moteur d'offres : des rÃ©sultats pour tous les pays ; recommandations du CV Ã  chaque tÃ©lÃ©chargement

- **Demandes** :
  - France (et d'autres pays) : Â« aucun rÃ©sultat Â» alors que SerpApi doit chercher sur Google ; le moteur doit fouiller lui-mÃªme les sites, garder les sites trouvÃ©s par pays, en chercher de nouveaux, et aller aussi sur LinkedIn et Facebook. S'inspirer des sources de simoon-cv.
  - CV : la fenÃªtre Â« Avant de tÃ©lÃ©charger Â» ne vient pas toujours quand des informations manquent, et ne revient plus aprÃ¨s Â« TÃ©lÃ©charger quand mÃªme Â».
- **Causes trouvÃ©es** :
  - Google Jobs Ã©tait interrogÃ© sans le paramÃ¨tre `location` : SerpApi cherche alors depuis ses serveurs, hors du pays, et Google rÃ©pond Â« aucun rÃ©sultat Â». VÃ©rifiÃ© : Â« comptable Â» en France donne 0 offre sans `location`, 10 avec `location=France`.
  - Cette rÃ©ponse arrive en HTTP 200 avec un champ `error`, et elle Ã©tait prise pour une clÃ© refusÃ©e. La collecte s'arrÃªtait lÃ  : la recherche sur les sites du pays n'Ã©tait jamais lancÃ©e, et rien n'Ã©tait trouvÃ©.
  - Les rÃ©sultats Google sur les sites Ã©taient souvent des pages de LISTES (Â« Offres d'emploi Comptable Â»), enregistrÃ©es comme si c'Ã©taient des offres.
  - CV : un repÃ¨re de session cachait la fenÃªtre aprÃ¨s Â« TÃ©lÃ©charger quand mÃªme Â» (et ce repÃ¨re Ã©tait commun Ã  tous les CV pas encore enregistrÃ©s) ; un bloc ajoutÃ© mais vide comptait comme rempli ; la fenÃªtre gardait un fond blanc en mode sombre.
- **Changements** (`app/Services/Jobs/JobSearchEngine.php`) :
  - `LOCATIONS` : Google Jobs cherche dans le pays choisi. Si Google ne connaÃ®t pas le lieu, la recherche est refaite sans lui.
  - `serp()` : Â« aucun rÃ©sultat Â» n'est plus une erreur de clÃ©. Le vrai message de SerpApi est rapportÃ©.
  - `isListingPage()` + `crawlListing()` : les pages de listes trouvÃ©es (3 au plus, 10 s au plus) sont fouillÃ©es par le moteur. Il prend d'abord les offres JobPosting, sinon les liens d'offres du site. Il garde le mot-clÃ© et ses synonymes et Ã©carte les offres expirÃ©es.
  - `searchSocial()` : si la rÃ©colte reste maigre (moins de 8 offres), une requÃªte Google sur `linkedin.com/jobs/view`, `linkedin.com/posts` et `facebook.com`. Seules les publications de recrutement sont gardÃ©es, pas les noms de pages ou de groupes.
  - `notAnOffer()` : fiches mÃ©tier, guides et articles Â« salaire Â» Ã©cartÃ©s.
  - `SEED_SITES` : chaque pays d'Afrique a maintenant au moins un site de dÃ©part (alertejob.org, agrÃ©gateur repÃ©rÃ© chez simoon-cv, ainsi que emploibenin.com, emploi.ci, jobkonect.ai, emploidakar.com, emploi.cmâ€¦). France : hellowork.com, taf4all.fr.
  - `set_time_limit(90)` pendant une collecte.
  - Page : Â« Recherche des offres sur Internetâ€¦ Â» au lieu de Â« aucune offre Â» pendant la collecte.
  - CV (`studio.download.js`) : recommandations Ã  chaque tÃ©lÃ©chargement tant qu'un Ã©lÃ©ment manque ; seuls les blocs remplis comptent. `ph-theme.css` : fenÃªtres du studio sombres et lisibles.
- **Fonctionnement du moteur** (rappel) :
  1. Une recherche affiche tout de suite les offres dÃ©jÃ  en base pour le pays.
  2. En arriÃ¨re-plan, la collecte appelle d'abord Google Jobs (localisÃ©).
  3. Puis Google Search sur les sites du rÃ©pertoire du pays. Une fois sur cinq, des sites nouveaux sont cherchÃ©s en excluant ceux dÃ©jÃ  connus.
  4. Les pages de listes trouvÃ©es sont fouillÃ©es.
  5. Si la rÃ©colte est maigre, la collecte cherche sur LinkedIn et Facebook.
  6. Chaque site qui rapporte des offres entre au rÃ©pertoire du pays. Il devient actif Ã  2 offres et passe en pause s'il reste absent des rÃ©sultats 3 fois de suite. La mÃªme recherche n'est pas refaite avant 12 h ; refaite ensuite, elle demande la page suivante de Google Jobs.
- **VÃ©rification sur le site local** (vraies requÃªtes SerpApi, Free Plan, environ 15 recherches utilisÃ©es) :
  - France Â« infirmier Â» : 11 offres (HÃ´pital Cochin, Haysâ€¦) ;
  - BÃ©nin Â« comptable Â» : 15 offres (emploibenin.com fouillÃ©) ;
  - Togo Â« commercial Â» : 15 offres (TotalEnergies, JAXEâ€¦) ;
  - Gabon Â« chauffeur Â» : 2 offres ;
  - Niger sans mot-clÃ© : 16 offres (alertejob.org).
  - CV : la fenÃªtre revient au 2e tÃ©lÃ©chargement ; une formation vide reste signalÃ©e.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1`. La collecte simulÃ©e enchaÃ®ne Google Jobs sans rÃ©sultat, la page de liste fouillÃ©e, puis LinkedIn et Facebook. S'y ajoutent les tests des filtres et de la fenÃªtre du CV.
- **Limite** : le Free Plan SerpApi donne 250 recherches par mois, et une collecte en utilise 2 ou 3. Au-delÃ , il faut une formule payante ou des clÃ©s supplÃ©mentaires (Administration â€º API).

---

## 13/12/2026 â€” Offres d'emploi : description complÃ¨te dans la fenÃªtre de l'offre

- **Demande** : Ã  l'ouverture d'une offre, le texte de la fenÃªtre est toujours tronquÃ©.
- **Cause** : la fenÃªtre affichait bien tout le texte enregistrÃ©, mais l'enregistrement est dÃ©jÃ  coupÃ©. Les offres trouvÃ©es par Google ne gardent que l'extrait de recherche (deux lignes), et l'import RSS ne garde que 280 caractÃ¨res.
- **Changements** :
  - `JobSearchEngine::detail()` + route `GET /api/utilisateur/offres/detail/{id}` (30/min) : si la description fait moins de 700 caractÃ¨res, la page d'origine est lue une fois (`jobsHttpGet` â†’ `pf_safe_fetch`, adresses publiques uniquement ; repÃ¨re en cache 7 jours). Le texte complet est enregistrÃ© dans `job_offers.description` pour les visiteurs suivants.
  - `extractDescription()` cherche le texte dans cet ordre : JobPosting en JSON-LD, puis bloc Â« description / offre / annonce / entry-content Â» de la page (sans menu ni pied), puis `article` / `main`, puis mÃ©ta-description. `toText()` garde les paragraphes et les puces.
  - `user_offres_emploi.php` : la fenÃªtre affiche Â« Chargement de la description complÃ¨teâ€¦ Â» puis le texte complet, en paragraphes. Les titres longs passent Ã  la ligne.
- **VÃ©rification** : site local, 6 offres rÃ©elles (emploisenegal, emploibenin, Mon Jobâ€¦). Texte complet en 0,3 Ã  3 s, mise en page contrÃ´lÃ©e Ã  l'Ã©cran.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` (PHP 1453 rÃ©ussis / 0 Ã©chec, dont 6 nouveaux ; JS 10/10).
- **Ã€ noter** : plusieurs offres collectÃ©es par Google sont marquÃ©es Â« Annonce expirÃ©e Â» sur leur site (parfois depuis 2021) ; elles restent affichÃ©es comme actives.

---

## 13/12/2026 â€” ModÃ¨les Gris / Orange / Vert refaits, liste des CV sans excÃ¨s de bleu, police unique

- **Demandes** :
  - remplacer les modÃ¨les Â« CV Gris Â», Â« CV Orange Â» et Â« CV Vert Â» par les trois modÃ¨les des captures fournies par le propriÃ©taire ;
  - la page Â« Mes CV Â» met du bleu partout ;
  - une seule police, celle des Offres d'emploi, dans les deux panneaux, du haut en bas.
- **Changements** :
  - `resources/views/cv/templates/cvgray.php` â†’ Â« RÃ©volutionnaire Â» : colonne rose Ã  bord oblique, nom en serif, titre dorÃ©, compÃ©tences en Ã©tiquettes, titres de section alignÃ©s Ã  droite avec filet et point dorÃ©, dates en pastille.
  - `cvorange.php` â†’ Â« Ã‰meraude Pro Â» : colonne bleu nuit, photo ronde cerclÃ©e, coordonnÃ©es Ã  pastilles, titres en ruban Ã  pointe, compÃ©tences avec barre de niveau, nom en capitales (prÃ©nom en couleur).
  - `cvgreen.php` â†’ Â« Canadien Standard Â» : une seule colonne noir et gris, sans photo, profil encadrÃ©, compÃ©tences sur deux colonnes, dates Ã  droite.
  - MÃªme mÃ©canique du studio : sections, ordre, sections ajoutÃ©es, couleurs, jetons, inversion des colonnes (sauf Â« Vert Â», une seule colonne).
  - `app/Support/Legacy/cv_custom.php` : colonnes d'origine (Orange : compÃ©tences et logiciels dans la colonne latÃ©rale ; Vert : tout en colonne principale). `config/cv_studio_templates.php` : couleurs d'origine, motif, inversion. `tools/cv-studio/token-maps.json` mis Ã  jour. Vignettes `public/img/cv-templates/{cvgray,cvorange,cvgreen}.jpg` rÃ©gÃ©nÃ©rÃ©es avec le CV de dÃ©monstration.
  - `public/css/cv-list.css` Â§ 8 : le bleu ne reste que sur Â« Nouveau CV Â». Le compteur, le sÃ©lecteur de prÃ©sentation, les initiales, Â« Modifier Â» (contour) et Â« Voir Â» (discret) passent en neutre ; Â« PubliÃ© Â» passe en vert.
  - `public/css/ph-theme.css` : police unique Inter sur tous les Ã©lÃ©ments des deux panneaux (titres en police de titre, textes Ã  chasse fixe, Ã©diteur de lettre compris). Exceptions : aperÃ§us de documents et Ã©chantillons de police ou de signature.
- **VÃ©rification** :
  - aperÃ§u des trois modÃ¨les sur le site local, comparÃ© aux captures ;
  - relevÃ© de la police calculÃ©e de chaque texte sur 7 pages utilisateur et 15 pages admin : Inter seule, hors panneau de dÃ©bogage cachÃ© ;
  - liste des CV contrÃ´lÃ©e en clair et en sombre.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` (PHP 1447 rÃ©ussis / 0 Ã©chec, JS 10/10). Le test Â« barre latÃ©rale Â» tient compte des modÃ¨les Ã  une seule colonne.

---

## 13/12/2026 â€” ThÃ¨me sombre : tout en noir pur (cartes, Lettres, Ã©diteur de lettre, tÃ©lÃ©phone)

- **Demande** : sur certaines pages (Offres d'emploi), le menu et la barre du haut Ã©taient bien noirs mais pas le reste de la page.
- **Cause** :
  - les cartes, qui couvrent presque toute la zone de contenu, Ã©taient en `#0a0a0a` et non en noir ;
  - la page Lettres redÃ©finit `--bg` sur `body` (`letter-list.css`), ce qui annulait le noir posÃ© sur `html` ;
  - l'Ã©diteur de lettre ne chargeait pas du tout le thÃ¨me ;
  - sur tÃ©lÃ©phone, la barre du bas et la feuille Â« Plus Â» restaient blanches.
- **Changements** :
  - `public/css/ph-theme.css` : cartes et surfaces en `#000` (dÃ©limitÃ©es par une bordure fine), `--bg` reposÃ© sur `body`, barre du bas et feuille Â« Plus Â» noires ;
  - rÃ¨gles sombres complÃ¨tes de l'Ã©diteur de lettre ; en-tÃªte du rÃ©seau social, en-tÃªtes de l'Ã©diteur de CV et rangÃ©e d'actions des modÃ¨les admin en noir.
  - `resources/views/user/lettre-editor.php` : chargement du thÃ¨me.
- **VÃ©rification** : relevÃ© automatique du fond calculÃ© de chaque zone sur 15 pages utilisateur (dont les Ã©diteurs de CV et de lettre) et 15 pages admin, sur ordinateur et tÃ©lÃ©phone, en mode Â« SystÃ¨me Â» avec un appareil rÃ©glÃ© en sombre. Plus aucun fond gris, clair ou teintÃ©, hors aperÃ§us de documents et vignettes de modÃ¨les.
- **Fichiers** : `public/css/ph-theme.css`, `resources/views/user/lettre-editor.php`, `tests/cv-studio/run.php`.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` (PHP 1444 rÃ©ussis / 0 Ã©chec, JS 10/10).

---

## 13/12/2026 â€” ThÃ¨me sombre : noir pur, survols sans fond blanc, aucun dÃ©gradÃ©

- **Demande** : en sombre, les cartes des Offres d'emploi devenaient blanches au survol. Le propriÃ©taire veut aussi un noir pur, sans dÃ©gradÃ©, et que rien ne reste Ã  corriger sur les autres pages.
- **Changements** (`public/css/ph-theme.css`) :
  - Noir pur : fond `#000`, cartes `#0a0a0a` avec bordure, champs `#000`.
  - Toutes les rÃ¨gles de survol, de saisie et d'Ã©tat actif Ã  fond clair (relevÃ©es dans les feuilles de style de toutes les pages des deux panneaux) deviennent un lÃ©ger voile gris, bleu, vert ou rouge.
  - Menus, fenÃªtres et panneaux qui n'apparaissent qu'Ã  l'usage passÃ©s en sombre : dÃ©tail d'une offre, partage, modÃ¨les, Ã©mojis, menus de l'Ã©diteur de CVâ€¦
  - Textes foncÃ©s fixes rendus lisibles, et bleu foncÃ© Ã©clairci.
  - Boutons communs (`ph-buttons.css`) en version sombre.
  - DÃ©gradÃ©s dÃ©coratifs remplacÃ©s par une couleur pleine. Restent seulement l'anneau de score des offres, qui est un indicateur, et les vignettes de modÃ¨les, qui montrent leur rendu.
- **Fichiers** : `public/css/ph-theme.css`, `tests/cv-studio/run.php`, `docs/DECISIONS.md` (D-039 prÃ©cisÃ©e).
- **DÃ©cisions** : D-039 mise Ã  jour (noir pur, aucun dÃ©gradÃ©).
- **Tests lancÃ©s** :
  - `.\tools\dev\tests.ps1` â†’ PHP 1442 / 0, JS 10/10.
  - ContrÃ´le automatique des 13 pages utilisateur et des 14 pages admin : rÃ¨gles de survol et d'Ã©tat, blocs clairs y compris cachÃ©s, textes foncÃ©s, dÃ©gradÃ©s.
  - Ã€ l'Ã©cran : survol d'une carte et dÃ©tail d'une offre, menu de l'Ã©diteur de CV, liste des lettres.
- **Documentation mise Ã  jour** : ce journal, `DECISIONS.md`.
- **Reste Ã  faire / points d'attention** : une nouvelle page qui Ã©crit un fond clair au survol doit avoir sa ligne dans `ph-theme.css`.
## 13/12/2026 â€” ThÃ¨me SystÃ¨me / Clair / Sombre, menu admin comme celui de l'utilisateur, notifications de la page API

- **Demande** :
  - notifications sur la page API comme sur Moyens de paiement ;
  - sur le Tableau de bord, Â« API Â» n'apparaissait pas dans le menu ;
  - menu de l'administration avec les couleurs, le style et la police du menu utilisateur ;
  - thÃ¨me SystÃ¨me par dÃ©faut sur les deux panneaux, rÃ©glable dans ParamÃ¨tres, avec un noir bien foncÃ©.
- **Changements** :
  - `Theme` et `ph-theme.css` (nouveaux) : thÃ¨me posÃ© sur `<html>` dÃ¨s le chargement, cookie `ph_theme`, suit l'appareil en direct.
  - Le choix SystÃ¨me / Clair / Sombre est dans ParamÃ¨tres (utilisateur : onglet Profil ; administration : onglet Â« Mon compte Â», anciennement Â« Mot de passe Â»), avec une notification.
  - Le Tableau de bord admin utilise le menu commun : sa copie Ã  part n'avait pas Â« API Â». Le menu admin reprend les variables `--phs-*` du menu utilisateur.
  - Page API : notifications pour l'ajout, le test, le mode, l'activation, la suppression et le modÃ¨le, plus la fenÃªtre de confirmation du site pour la suppression. Le menu mobile y fonctionne aussi (`adminFooterScripts`).
- **Fichiers** : `app/Support/Ui/Theme.php`, `public/css/ph-theme.css`, `app/Legacy/admin_layout.php`, `admin_dashboard.php`, `admin_settings.php`, `admin_api.php`, `user_parametres.php`, `resources/views/user/partials/sidebar.php`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : D-039.
- **Tests lancÃ©s** :
  - `.\tools\dev\tests.ps1` â†’ PHP 1441 / 0, JS 10/10.
  - Site local : les 14 pages admin et les 12 pages utilisateur ont Ã©tÃ© contrÃ´lÃ©es automatiquement en sombre (aucun bloc blanc ni texte foncÃ© restant, sauf les aperÃ§us de documents, voulus). Ã‰diteur de CV vÃ©rifiÃ©. Choix du thÃ¨me et notification vÃ©rifiÃ©s.
- **Documentation mise Ã  jour** : ce journal, `DECISIONS.md`.
- **Reste Ã  faire / points d'attention** : une page qui Ã©crit ses couleurs en dur peut demander un ajout dans `ph-theme.css`.
## 13/12/2026 â€” Administration â€º API : prÃ©sentation de la page Moyens de paiement, Å“il afficher / masquer sur les clÃ©s

- **Demande** : donner aux onglets OpenRouter et SerpApi la prÃ©sentation de la page Moyens de paiement, en respectant les rÃ¨gles anti-IA, et ajouter un bouton pour afficher ou masquer les clÃ©s dans le formulaire.
- **Changements** :
  - `admin_api.php` : cartes Ã  en-tÃªte et icÃ´ne, nombre de clÃ©s, tableau Nom / Mode ou Quota / Active / Actions, interrupteur Â« Active Â», boutons Tester et Supprimer, formulaire d'ajout avec aide sous chaque champ. Le tableau Â« ModÃ¨le utilisÃ© par chaque service Â» reprend la mÃªme prÃ©sentation, et les onglets sont soulignÃ©s.
  - Version sobre : pas de majuscules forcÃ©es, pas de pastilles arrondies, pas d'ombre colorÃ©e ni de soulÃ¨vement.
  - Å’il afficher / masquer sur le champ de clÃ© (OpenRouter, SerpApi) et sur les champs Â« ClÃ© publique Â» et Â« ClÃ© secrÃ¨te Â» de la page Moyens de paiement, fenÃªtre de modification comprise. Le reste de cette page est inchangÃ©.
- **Fichiers** : `app/Legacy/admin_api.php`, `app/Legacy/admin_payment_methods.php`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1434 / 0, JS 10/10. Site local Ã  1280 px et 375 px : Å“il, interrupteur (dÃ©sactiver puis rÃ©activer), onglet SerpApi, 4 yeux dans l'onglet paiement, aucun dÃ©filement horizontal.
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** : aucun.
## 13/12/2026 â€” CV : curseur de niveau Ã  paliers nommÃ©s, nom du logiciel sur toute la largeur

- **Demande** : remplacer les boutons 1 Ã  5 par un curseur dont chaque palier est nommÃ© (pour les langues, normÃ© : B1, intermÃ©diaireâ€¦), et donner au champ du nom du logiciel la largeur de la section.
- **Changements** :
  - CompÃ©tences et logiciels : curseur de 5 paliers, de Notions Ã  Expert.
  - Langues : curseur A1-A2 Â· B1-B2 Â· C1-C2 Â· Bilingue Â· Natif, avec la lÃ©gende Â« IntermÃ©diaire (B1-B2) Â» ; Â« Autre : je l'Ã©cris Â» est conservÃ©.
  - Les donnÃ©es et les modÃ¨les de CV ne changent pas : les boutons et pastilles d'origine restent dans la page, masquÃ©s, et portent la valeur.
  - Le champ Â« Nom du logiciel Â» n'est plus dans une grille Ã  2 colonnes.
- **Fichiers** : `resources/views/user/cv-editor.php`, `tests/cv-studio/js/levels.test.cjs`, `tests/cv-studio/run.php`, `docs/CV_STUDIO.md` Â§ 25.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1431 / 0, JS 10/10 (9 nouveaux cas dans `levels.test.cjs`). Site local Ã  1280 px et 375 px : curseur, clic sur un palier, langue C1-C2, Â« Autre Â» puis retour sur un palier ; entrÃ©es de test retirÃ©es ensuite.
- **Documentation mise Ã  jour** : ce journal, `CV_STUDIO.md` Â§ 25.
- **Reste Ã  faire / points d'attention** : aucun.
## 13/12/2026 â€” IA Â« Gratuit / OptimisÃ© Â» par service ; Â« /admin Â» mÃ¨ne au tableau de bord

- **Demande** : sur la clÃ© OpenRouter, choisir Â« Gratuit Â» (`openrouter/free` pour tout) ou Â« OptimisÃ© Â» (pour chaque service, le modÃ¨le le moins cher qui fait bien le travail). AccÃ¨s admin impossible en local. Les paramÃ¨tres du site restent dans le `.env`.
- **Changements** :
  - `AiModels` (nouveau) : 5 services avec leurs modÃ¨les candidats ; le moins cher est retenu d'aprÃ¨s les prix en direct d'OpenRouter (liste publique, gardÃ©e 12 h en cache). RelÃ¨ve jusqu'au modÃ¨le gratuit ; modÃ¨le imposable par service.
  - `AiTextService::complete()` : nom du service et relÃ¨ve d'un modÃ¨le Ã  l'autre. Lettre, CV, offres, traduction et import du CV (`pub_api_ai_extract.php`) passent tous par ce choix.
  - Administration â€º API â€º OpenRouter : mode Ã  l'ajout et sur chaque clÃ©, tableau Â« ModÃ¨le utilisÃ© par chaque service Â» avec le coÃ»t pour 1 000 appels.
  - Migration `2026_12_13_000004_ai_modes_site_config` : colonne `api_keys.mode` et table `site_config` (modÃ¨le imposÃ©), idempotente.
  - `/admin` : tableau de bord pour un administrateur, page de connexion pour un visiteur.
  - Local : l'accÃ¨s admin fonctionnait dÃ©jÃ  avec le compte de test. C'est `/admin` seul qui affichait 404, tout comme une session ouverte avec un compte normal.
- **Fichiers** : `app/Services/Ai/AiModels.php`, `app/Services/Ai/AiTextService.php`, `app/Services/SiteConfig.php`, `app/Services/ApiKeyStore.php`, `app/Providers/AppServiceProvider.php`, `app/Legacy/admin_api.php`, `app/Legacy/pub_api_ai_extract.php`, `app/Services/Letter/LetterAiService.php`, `app/Services/Portfolio/CvAiService.php`, `app/Services/Jobs/JobSearchEngine.php`, `app/Support/Cv/CvI18n.php`, `routes/web.php`, `database/migrations/2026_12_13_000004_ai_modes_site_config.php`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : D-038.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1429 / 0, JS 10/10. Site local : `/admin` â†’ tableau de bord ; passage d'une clÃ© en Â« OptimisÃ© Â» â†’ modÃ¨les et coÃ»ts rÃ©els affichÃ©s (import CV : mistral-small-3.2, offres : mistral-nemoâ€¦).
- **Documentation mise Ã  jour** : ce journal, `DECISIONS.md` (D-038).
- **Reste Ã  faire / points d'attention** : un vrai appel payant n'a pas Ã©tÃ© fait (la clÃ© locale est factice) ; Ã  essayer en ligne avec la clÃ© payante.
## 13/12/2026 â€” CV : bouton Â« Supprimer Â» du saut de page visible (comme cv.fr)

- **Demande** : aprÃ¨s Â« InsÃ©rer un saut de page Â», pouvoir le supprimer dans le formulaire, comme sur cv.fr.
- **Changements** : la ligne Â« Saut de page Â» et sa corbeille existaient dÃ©jÃ , mais une rÃ¨gle de la liste des entrÃ©es remettait la ligne en `display:block`. Le trait n'avait donc plus de largeur, et la corbeille, grise et minuscule, ne se voyait pas. La ligne s'affiche maintenant ainsi : Â« Saut de page Â», un trait pointillÃ© sur toute la largeur, les flÃ¨ches â†‘ â†“, puis un bouton rouge Â« ðŸ—‘ Supprimer Â».
- **Fichiers** : `public/css/cv-studio.css`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1415 / 0, JS 10/10. Site local : â‹® â€º Â« InsÃ©rer un saut de page Â» â†’ ligne visible, clic sur Â« Supprimer Â» â†’ saut retirÃ© (donnÃ©es de test remises en l'Ã©tat).
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** : aucun.
## 13/12/2026 â€” FenÃªtre de tÃ©lÃ©chargement : 3 boutons sur une ligne, onde sur Â« TÃ©lÃ©charger en PDF Â», Â« CV enregistrÃ© ! Â»

- **Demande** : boutons Â« Fermer et continuer Ã  Ã©diter Â», Â« Voir mon CV Â» et Â« TÃ©lÃ©charger en PDF Â» sur une ligne sur ordinateur ; effet d'onde lÃ©ger sur le bouton Ã  cliquer ; titre Â« CV enregistrÃ© ! Â» au lieu de Â« CV publiÃ© ! Â».
- **Changements** :
  - `studio.savedialog.js` : libellÃ© Â« Voir mon CV Â» dans la fenÃªtre de tÃ©lÃ©chargement ; titre Â« CV enregistrÃ© ! Â» et texte Â« Votre CV est enregistrÃ©. Partagez votre lienâ€¦ Â» (traduits dans les 23 langues livrÃ©es).
  - `cv-studio.css` : les boutons restent sur une ligne au-delÃ  de 640 px, et une onde (`phPulse`) entoure le bouton principal ; elle est coupÃ©e si l'utilisateur demande moins d'animations.
  - Lettre : mÃªme onde et mÃªme disposition dans Â« Votre lettre est prÃªte Â».
- **Fichiers** : `public/js/cv-studio/studio.savedialog.js`, `public/css/cv-studio.css`, `public/js/letter/letter-editor.js`, `public/css/letter-editor.css`, `config/cv_studio_ui.php`, `resources/cv-i18n/ui/04.php`, `tests/cv-studio/run.php`, `tests/cv-studio/e2e/browser/{save-dialog,language-switch}.cjs`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1410 / 0, JS 10/10. Site local (1280 px) : 3 boutons sur une ligne, animation `phPulse` active.
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** : aucun.
## 13/12/2026 â€” SobriÃ©tÃ© (liste des CV, lettre, tableau de bord) ; TÃ©lÃ©charger sans nouvel onglet ; Supprimer un CV

- **Demande** : retirer les signes d'IA de la liste des CV, du formulaire de lettre et du tableau de bord ; enlever Â« Ouvrir en grand Â», le nom du modÃ¨le au-dessus des aperÃ§us et le bandeau Â« Votre CV est publiÃ© ! Â» ; Â« TÃ©lÃ©charger Â» sans nouvel onglet, avec la fenÃªtre Â« CV publiÃ© ! Â» et son lien ; Â« Supprimer Â» dans le menu â‹® de Â« Mes CV Â».
- **Changements** :
  - SobriÃ©tÃ©, sur 13 feuilles et vues : gÃ©lules â†’ 6 px, grands arrondis â†’ 8 px, halos colorÃ©s â†’ ombre neutre, plus de soulÃ¨vement au survol, plus de lettres serrÃ©es ni de majuscules ; encadrÃ© Â« Limite de CV atteinte Â» sur fond blanc. Les anneaux de focus sont gardÃ©s (accessibilitÃ©).
  - AperÃ§us : nom du modÃ¨le (lettre et CV) et Â« Ouvrir en grand Â» masquÃ©s. Les Ã©lÃ©ments restent, cachÃ©s, car les scripts et les tests les lisent. Le bandeau Â« Votre CV est publiÃ© ! Â» n'est plus affichÃ© (composant gardÃ©).
  - CV â€º TÃ©lÃ©charger : plus de `window.open`. AprÃ¨s les contrÃ´les serveur, la fenÃªtre Â« CV publiÃ© ! Â» s'affiche avec le lien public, Â« Copier le lien Â», Â« Voir mon CV en ligne Â» et Â« TÃ©lÃ©charger en PDF Â». Ce dernier bouton charge `/cv/<slug>?print=1` dans un cadre cachÃ©, qui ouvre la fenÃªtre d'impression.
  - Lettre â€º TÃ©lÃ©charger : enregistrement, puis fenÃªtre Â« Votre lettre est prÃªte Â» avec Â« TÃ©lÃ©charger en PDF Â», imprimÃ© dans la page de la mÃªme faÃ§on.
  - Supprimer un CV :
    - nouvelle route `POST /api/utilisateur/cv/delete` (`CvService::delete`), avec les mÃªmes rÃ¨gles que la page Statistiques : formule payante, CV Ã  soi, plus aucun collaborateur actif (les collaborateurs Â« fantÃ´mes Â» sont nettoyÃ©s) ;
    - l'Ã©lÃ©ment Â« Supprimer Â» (rouge, avec confirmation) n'apparaÃ®t que si la formule est payante (`data-can-del`).
- **Fichiers** : feuilles `cv-list`, `letter-*`, `ph-sidebar`, `user-dashboard-mobile` ; vues `cv-editor`, `dashboard`, `lettres`, `partials/cv-list`, `partials/letter-editor` ; `studio.download.js`, `studio.savedialog.js`, `studio.list.js`, `letter-editor.js` ; `CvService`, `CvApiController`, `CvStudioBoot`, `routes/web.php` ; `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1409 rÃ©ussis / 0 Ã©chouÃ©, JS 10/10. Nouveaux tests : suppression (formule gratuite, CV d'un autre, CV partagÃ©, collaborateur fantÃ´me, suppression rÃ©ussie), tÃ©lÃ©chargement sans onglet. Site local : liste des CV, tableau de bord, lettres, fenÃªtre Â« Votre lettre est prÃªte Â» sans onglet ouvert.
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** :
  - impression rÃ©elle du PDF (cadre cachÃ©) non dÃ©clenchÃ©e dans le navigateur intÃ©grÃ© : Ã  essayer sur un vrai navigateur ;
  - Â« Supprimer Â» non essayÃ© Ã  l'Ã©cran (le compte de test est en formule gratuite) ; rÃ¨gles couvertes par les tests.
## 13/12/2026 â€” Formulaire CV comme cv.fr ; interface plus sobre (Â« signes d'IA Â» retirÃ©s)

- **Demande** : corriger les signes qui trahissent un site fait par une IA ; formulaire CV alignÃ© sur cv.fr.
- **Changements** :
  - Formulaire CV : Â« PrÃ©nom Â» avant Â« Nom de famille Â» ; plus de badges Â« Obligatoire Â» ni de Â« (facultatif) Â» ; date et lieu de naissance, nationalitÃ©, genre, situation matrimoniale, WhatsApp, LinkedIn, GitHub, site internet repliÃ©s en boutons Â« + LibellÃ© Â» tant qu'ils sont vides (`public/js/cv-optional-fields.js`). Un champ rempli reste affichÃ©, y compris s'il est rempli par un import. Les identifiants des champs sont inchangÃ©s.
  - DÃ©gradÃ©s : 284 fonds `linear-gradient` remplacÃ©s par leur couleur principale et 3 halos radiaux supprimÃ©s, dans l'interface (vues utilisateur, connexion, administration, accueil public, feuilles communes). 31 fondus utiles (avec `transparent`) sont gardÃ©s. Exclus : modÃ¨les de CV et de portfolio, e-mails, aperÃ§us de modÃ¨les.
  - `ph-typography.css` Â§ 4 :
    - titres sans lettres serrÃ©es ni italique ;
    - petites Ã©tiquettes au-dessus des titres et sous-titres sans majuscules espacÃ©es ;
    - badges, pastilles et puces Ã  coins de 6 px.
  - Instrument Serif Ã©tait dÃ©jÃ  remplacÃ©e par Inter dans l'interface (alias).
- **Fichiers** : `resources/views/user/cv-editor.php`, `public/js/cv-optional-fields.js` (nouveau), `public/css/ph-typography.css`, 38 vues ou feuilles (dÃ©gradÃ©s), `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 0 Ã©chec, JS 10/10 ; groupe Â« sobriÃ©tÃ© Â» 6/0. Site local : formulaire CV (pastilles Â« + Â», clic â†’ champ affichÃ©), tableau de bord et accueil vÃ©rifiÃ©s.
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** :
  - pages peu visitÃ©es non revues une par une ;
  - dÃ©gradÃ©s dessinÃ©s en JavaScript non traitÃ©s ;
  - les modÃ¨les de portfolio gardent leurs effets (choix de l'utilisateur).
## 13/12/2026 â€” CV : aperÃ§u en direct rÃ©parÃ© (barre latÃ©rale, survol), pages A4 et saut de page comme cv.fr

- **Demande** : vÃ©rifier dans l'Ã©diteur de CV, comme sur cv.fr, les options au survol de l'aperÃ§u, les options des sections, le saut de page (formulaire, aperÃ§u, impression) et la police.
- **Changements** :
  - Cause principale : l'aperÃ§u est un iframe isolÃ© (origine Â« opaque Â») ; la CSP `'self'` y bloquait `preview-bridge.js`, `cv-studio-preview.css` et `cv-section-move.js`. Le script de liaison et sa feuille sont maintenant intÃ©grÃ©s Ã  la page d'aperÃ§u. Effet : le survol (cadre, poignÃ©e, â‹®) refonctionne, et Â« Section dans la barre latÃ©rale Â» dÃ©place bien la section, au chargement et Ã  chaque modification (dÃ©placement fait par la liaison elle-mÃªme).
  - AperÃ§u en pages A4 : au moins une feuille entiÃ¨re (au lieu d'une feuille rÃ©duite au contenu), un trait Â« Page N Â» Ã  chaque limite, et un saut de page fait commencer la suite sur la page suivante (l'impression le faisait dÃ©jÃ  par `break-before:page`).
  - Â« InsÃ©rer un saut de page Â» : placÃ© aprÃ¨s la derniÃ¨re entrÃ©e par dÃ©faut, comme cv.fr (les flÃ¨ches le dÃ©placent ensuite).
  - VÃ©rifiÃ© sans changement : les 13 polices sont celles de cv.fr ; le menu â‹® a les mÃªmes styles et options que cv.fr, avec quelques options en plus.
- **Fichiers** : `app/Support/Cv/CvRender.php`, `public/js/cv-studio/preview-bridge.js`, `public/js/cv-studio/studio.preview.js`, `public/js/cv-studio/studio.secopts.js`, `public/css/cv-studio-preview.css`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1386 rÃ©ussis / 0 Ã©chouÃ©, JS 10/10 ; nouveau groupe Â« AperÃ§u du CV Â» 7/0. Site local (CV de test) : barre latÃ©rale activÃ©e puis dÃ©sactivÃ©e en direct, survol avec â‹®, saut de page â†’ 2 pages avec la limite Â« Page 2 Â», puis donnÃ©es remises en l'Ã©tat.
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** : formulaire Ã  rapprocher de cv.fr (PrÃ©nom avant Nom, champs facultatifs en pastilles Â« + Â», plus de badges Â« OBLIGATOIRE Â») ; avec le correctif Â« signes d'IA Â», Ã  valider.

## 13/12/2026 â€” Administration â€º API : clÃ©s du .env enregistrÃ©es en base, onglet Â« Moyens de paiement Â» complet

- **Demande** : enregistrer en base les clÃ©s du fichier .env ; dans l'onglet Â« Moyens de paiement Â» de la page API, le formulaire complet de la page Moyens de paiement.
- **Changements** : `ApiKeyStore::importEnv()` (appelÃ© Ã  l'ouverture de la page API) copie, chiffrÃ©e, la clÃ© du .env de chaque service qui n'a encore aucune clÃ© (`OPENROUTER_API_KEY` ; `SERPAPI_API_KEY`, `SERPAPI_KEY` ou `SERP_API_KEY`) ; plus de ligne Â« .env Â» en double ensuite. L'onglet paiement affiche la page Moyens de paiement elle-mÃªme (`?embed=1` : sans menu ni barre du haut) : ajout, modification, mode live / sandbox, activation, suppression, numÃ©ros de test.
- **Fichiers** : `app/Services/ApiKeyStore.php`, `app/Legacy/admin_api.php`, `app/Legacy/admin_payment_methods.php`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 0 Ã©chec, JS 10/10 (aprÃ¨s reprise sur main) ; site local (compte administrateur de test) : onglet paiement avec numÃ©ros sandbox, liste des moyens et formulaire Â« Ajouter un moyen Â» ; clÃ© .env copiÃ©e en base (une seule ligne).
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** : le .env actuel ne contient AUCUNE clÃ© SerpApi : rien Ã  copier tant qu'elle n'y est pas ajoutÃ©e (ou saisie dans l'onglet SerpApi).
## 13/12/2026 â€” Offres d'emploi : synonymes par l'IA, sites par pays, Â« Tous les pays Â» ; lettre enregistrÃ©e plus vite

- **Demande** : moteur d'offres selon 3 scÃ©narios (mot-clÃ© + pays, pays seul, rien du tout) ; filtres affichÃ©s seulement quand l'information existe (comme cv.fr) ; enregistrement de la lettre sans attente.
- **Changements** :
  - Synonymes : Ã  la premiÃ¨re collecte d'un intitulÃ© dans un pays, l'IA (OpenRouter) propose 6 Ã  8 intitulÃ©s Ã©quivalents, gardÃ©s dans `job_synonyms` pour tout le monde (aucun nouvel appel ensuite ; IA indisponible â†’ rien de gardÃ©, nouvel essai plus tard). Ils Ã©largissent la recherche en base et les requÃªtes SerpApi (Google Jobs : mot + 2 synonymes ; Google Search : mot + 3 synonymes).
  - Sites : la rubrique d'offres de chaque site est retenue (`job_sites.jobs_path`, ex. `/offres-emploi`) et interrogÃ©e directement (`site:domaine/rubrique`) ; liste de dÃ©part de sites connus pour 11 pays (`SEED_SITES`), mise en pause automatique au 3e passage vide.
  - Pays seul (sans mot-clÃ©) : offres du pays affichÃ©es tout de suite, collecte Â« emploi <pays> Â» en arriÃ¨re-plan (Google Jobs + sites du pays).
  - Â« Tous les pays Â» (choix par dÃ©faut) : 1re page alternÃ©e entre les pays ; collecte pour BÃ©nin, CÃ´te d'Ivoire, SÃ©nÃ©gal ; pays affichÃ© sur chaque carte.
  - Filtres Â« Type de poste Â» / Â« Lieu de travail Â» masquÃ©s quand aucune offre affichÃ©e ne porte l'information ; champ de recherche vide par dÃ©faut (intitulÃ© du CV en exemple).
  - Lettre : enregistrement 0,4 s aprÃ¨s la derniÃ¨re frappe et au plus tard 1,2 s aprÃ¨s la premiÃ¨re modification (au lieu de 1,5 s de silence) ; aperÃ§u 180 ms.
- **Fichiers** : `app/Services/Jobs/JobSearchEngine.php`, `app/Http/Controllers/User/JobSearchController.php`, `app/Legacy/user_offres_emploi.php`, `database/migrations/2026_12_13_000003_job_engine_synonyms.php` (nouveau), `public/js/letter/letter-editor.js`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune fiche (plan validÃ© par l'utilisateur dans la conversation).
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1382 rÃ©ussis / 0 Ã©chouÃ© ; JS 10/10. Site local : page sans recherche â†’ offres affichÃ©es ; Â« Tous les pays Â» â†’ BÃ©nin et CÃ´te d'Ivoire mÃ©langÃ©s, pays sur les cartes ; Â« Lieu de travail Â» masquÃ© (aucune offre en tÃ©lÃ©travail).
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** : collecte rÃ©elle impossible sans clÃ© SerpApi (Ã  saisir dans Administration â€º API â€º SerpApi) ; domaines de la liste de dÃ©part Ã  confirmer Ã  l'usage (ceux qui ne rapportent rien passent en pause seuls) ; Ã©diteur de CV en attente Ã  la demande de l'utilisateur.
## 12/12/2026 â€” Lettre de motivation : aperÃ§u liÃ© au formulaire et menu Â« Personnaliser avec l'IA Â» (repris de cv.fr)

- **Demande** : reprendre le fonctionnement de l'Ã©diteur de lettre de cv.fr (inspectÃ© dans le navigateur intÃ©grÃ©) : un seul modÃ¨le d'abord, effets dans l'aperÃ§u quand le curseur est dans un champ ou qu'un texte est sÃ©lectionnÃ©, mÃªme police.
- **Changements** :
  - AperÃ§u liÃ© au formulaire : le champ qui a le curseur encadre en bleu le morceau correspondant de la lettre (paragraphe exact pour le texte, suivi du curseur) ; survol d'un morceau â†’ cadre lÃ©ger ; clic â†’ le champ reÃ§oit le curseur, rubrique dÃ©pliÃ©e, curseur au dÃ©but du paragraphe cliquÃ© (`PV_MAP`, `pvDecorate`, `pvHighlight` dans `letter-editor.js`).
  - SÃ©lection d'au moins une phrase dans le texte â†’ menu Â« Personnaliser avec l'IA Â» : DÃ©finir le ton (5), AmÃ©liorer le contenu (4), Ajuster la longueur (2). Seul le passage choisi est rÃ©Ã©crit (`LetterAiService::rewrite`, route `POST /api/utilisateur/lettres/ai/rewrite`, 30 / 10 min) ; Â« Revenir au texte prÃ©cÃ©dent Â» annule. Conseil au-dessus du texte, masquable.
  - Police : interface de l'Ã©diteur de lettre en police systÃ¨me (`ui-sans-serif, system-ui`, comme cv.fr) ; lettre du modÃ¨le Chrono en Arial (cv.fr utilise Liberation Sans, mÃªmes dimensions qu'Arial).
  - `el()` sait maintenant poser une icÃ´ne SVG constante (analyse XML, sans insertion de HTML) : les icÃ´nes des suggestions IA et de la signature s'affichent.
- **Fichiers** : `public/js/letter/letter-editor.js`, `public/css/letter-editor.css`, `resources/views/user/partials/letter-editor.php`, `resources/views/user/lettre-editor.php`, `app/Services/Letter/LetterAiService.php`, `app/Http/Controllers/User/LetterApiController.php`, `app/Support/Letter/LetterTemplates.php`, `routes/web.php`, `tests/cv-studio/run.php`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` â†’ PHP 1371 rÃ©ussis / 0 Ã©chouÃ© ; JS 10/10. Site local (navigateur intÃ©grÃ©, 1280 px) : focus PrÃ©nom â†’ nom encadrÃ© ; clic sur l'objet dans l'aperÃ§u â†’ champ Objet actif ; sÃ©lection d'un paragraphe â†’ paragraphe encadrÃ© + menu IA et sous-menus ; appel de rÃ©Ã©criture â†’ 503 propre (pas de clÃ© IA sur le site local), action inconnue â†’ 422.
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** : rÃ©Ã©criture rÃ©elle non essayÃ©e en local (pas de clÃ© IA) : Ã  vÃ©rifier en production ; les autres modÃ¨les restent proposÃ©s tels quels.
## 13/12/2026 â€” Offres d'emploi : moteur de recherche (base locale + SerpApi) et nouvelle page utilisateur

- Page `/utilisateur/offres-emploi` refaite sur le modÃ¨le des moteurs d'offres (cv.fr/app/jobs inspectÃ©) : Â« Emploi recherchÃ© Â», Â« Lieu Â», pays, filtres PubliÃ© / Type de poste / Lieu de travail, cartes (logo ou initiale, rÃ©sumÃ©, lieu, contrat, anciennetÃ©, Ã©toile), panneau de dÃ©tail avec Â« Sauvegarder Â» et Â« Voir l'offre Â» (site d'origine), Â« Offres sauvegardÃ©es Â».
- `App\Services\Jobs\JobSearchEngine` (spÃ©cification du moteur d'offres, phase 1) : la base locale rÃ©pond tout de suite (mots + mÃ©tiers de la mÃªme famille), puis la collecte SerpApi tourne en arriÃ¨re-plan et complÃ¨te la liste sans recharger.
  Google Jobs (`gl` = pays) puis Google Search sur le rÃ©pertoire de sites du pays : 4 passages sur 5 `site:` sur les sites actifs, 1 sur 5 en dÃ©couverte (`-site:` des sites connus). Domaine avec 2 offres â†’ actif ; 3 passages vides â†’ pause.
  Cache de 12 h par recherche (mots + pays + lieu) ; une recherche refaite repart de la page suivante (`next_page_token`) ; plafond par jour de chaque clÃ© ; clÃ© refusÃ©e â†’ suivante ; sans clÃ© saisie : `SERPAPI_API_KEY` du `.env`.
- Migration `2026_12_13_000002` : `job_offers` (pays, logo, origine, external_id), `job_searches`, `job_sites`, `api_usage_daily`. Routes `GET /api/utilisateur/offres/recherche`, `POST â€¦/collecte` (6/min), `GET â€¦/enregistrees`.
- Page API : la clÃ© du `.env` (OpenRouter ; SerpApi si `SERPAPI_API_KEY`) s'affiche et se teste, utilisÃ©e tant qu'aucune clÃ© n'est saisie.
- VÃ©rifiÃ© sur le site local (offres de test, base locale) : recherche, BÃ©nin â†’ CÃ´te d'Ivoire, panneau de dÃ©tail, Ã©toile, offres sauvegardÃ©es, tÃ©lÃ©phone. Collecte SerpApi rÃ©elle non testÃ©e (aucune clÃ© SerpApi en local) ; couverte par des tests avec rÃ©ponses simulÃ©es. Tests : voir publication.
- Pas encore fait : variantes de mÃ©tiers par l'IA (OpenRouter), collecte planifiÃ©e (cron), WhatsApp Business.

---

## 13/12/2026 â€” Administration : page Â« API Â» (OpenRouter, SerpApi, moyens de paiement)

- Nouvelle page `/admin/api` (super-admin, `app/Legacy/admin_api.php`), entrÃ©e Â« API Â» dans le menu. Onglets : OpenRouter (IA), SerpApi (offres d'emploi), Moyens de paiement (Ã©tat des clÃ©s, gestion dans la page dÃ©diÃ©e).
- Table `api_keys` (schÃ©ma de la spÃ©cification du moteur d'offres) : clÃ© chiffrÃ©e (`SecretVault`), 4 derniers caractÃ¨res affichÃ©s, quota mensuel et plafond par jour. Service `App\Services\ApiKeyStore` (ajout, activer / dÃ©sactiver, suppression, test sans consommer de recherche : SerpApi `account.json`, OpenRouter `/api/v1/key`).
- La clÃ© OpenRouter active saisie dans l'administration passe avant celle du `.env` (`AppServiceProvider::boot`).
- Non vÃ©rifiÃ© sur le site local.

---

## 12/12/2026 â€” Lettres : 3 onglets dans Â« SÃ©lectionner un CV Â» (Mes CV, Importer, Prendre en photo) ; demandes bloquÃ©es dÃ©bloquÃ©es

- Les demandes #15 Ã  #18 ne fusionnaient pas (conflit avec `main` aprÃ¨s la fusion de #14) : `main` fusionnÃ©e dans la derniÃ¨re branche, qui contient tout le travail.
- Onglets Ã©crasÃ©s en un trait (corps de fenÃªtre en colonne flexible) : `flex: 0 0 auto` sur les onglets et les volets.
- Onglet Â« Prendre en photo Â» : photos du CV papier (appareil photo, 4 pages) envoyÃ©es Ã  `/api/ai/extract` ; le texte lu va dans `ctx.cv_text`, images non conservÃ©es.
- Tests : PHP 1347 / 0, JS 10 / 10.

---

## 12/12/2026 â€” TÃ©lÃ©phone : barre du bas sans courbe, moins haute

- `ph-sidebar.css` : la courbe lumineuse au-dessus de l'onglet actif et la ligne du bas sont retirÃ©es ; barre de 66 Ã  58 px (espace rÃ©servÃ© 72 â†’ 64 px). DÃ©calages du CV Studio alignÃ©s (`cv-studio.css`).

---

## 12/12/2026 â€” Lettres : onglet Â« Importer un CV Â» ; la formule de politesse termine le texte proposÃ© par l'IA

- FenÃªtre du CV : onglets Â« Mes CV Â» / Â« Importer un CV Â» (PDF, DOCX, TXT, 5 Mo). `POST /api/utilisateur/lettres/cv-import` â†’ `App\Support\Letter\CvFileText` : texte lu, fichier NON conservÃ©.
  Texte rangÃ© dans `ctx.cv_text` (6 000 car.) + `ctx.cv_name`, transmis Ã  l'IA dans `<cv_text>` comme donnÃ©e non fiable. La croix du sÃ©lecteur retire aussi le CV importÃ©.
- IA : chaque proposition se termine par une formule de politesse (le champ dÃ©diÃ© a Ã©tÃ© retirÃ©) ; `cleanBody` ne la supprime plus.
- Tests : PHP 1347 / 0. Non vÃ©rifiÃ© sur le site local.

---

## 12/12/2026 â€” Ã‰diteurs de CV et de lettre : une seule police, gras lÃ©ger, plus d'italique ; cases CV / offre et photo refaites

- `public/css/ph-uniform.css` (chargÃ© en dernier sur les deux Ã©diteurs) : police de la barre latÃ©rale (Inter, `--ph-font`) partout, sauf aperÃ§us de police / signature et texte saisi ;
  plus d'italique dans l'interface ; titres et `b` / `strong` en 600. Graisses 700â€“900 ramenÃ©es Ã  600 et italiques retirÃ©s dans `letter-editor.css`, `signature-pad.css`, `cv-editor.php`.
- Lettre : Â« SÃ©lectionner un CV | une offre Â» en deux cases grises comme le formulaire du CV (icÃ´ne, choix, croix) ; case photo identique Ã  celle du CV.
- Tests : PHP 1347 / 0, JS 10 / 10. Non vÃ©rifiÃ© sur le site local.

---

## 12/12/2026 â€” Lettres : barre de l'aperÃ§u copiÃ©e du CV, champ de texte et IA comme le CV, croix offre / CV, champs inutiles retirÃ©s

- **Barre sous l'aperÃ§u** : copie de celle du CV (`public/js/letter/letter-toolbar.js`, `public/css/letter-toolbar.css` gÃ©nÃ©rÃ© depuis `cv-studio.css`) : Police (taille + liste, Â« Police d'origine du modÃ¨le Â»),
  Espacement (hauteur de ligne en %, paragraphes, sections, marges, Â« Tout rÃ©initialiser Â»), Mise en page (disposition, **motif de fond**, alignement, format), Couleurs (principale / texte / fond, code, contraste), plein Ã©cran.
  Seuls les modÃ¨les restent ceux des lettres. Design : clÃ©s `fs`, `gp`, `gs` (niveaux du CV), `bg` (motif, `CvBackgrounds`), `ink`, `paper` ; hauteur de ligne jusqu'Ã  2,1.
- **Texte de la lettre** : mÃªme champ que le CV (zone grise, barre intÃ©grÃ©e, Â« Suggestions de l'IA Â» Ã  droite avec âŸ³, panneau de cartes collÃ© au champ, Â« Ajouter Ã  la suite / Remplacer Â»).
- **Offre et CV choisis** : une croix pour les retirer. **RetirÃ©s** : bouton Â« Enregistrer Â» (enregistrement automatique), champs Â« Formule de politesse Â» et Â« PiÃ¨ce jointe Â» (plus affichÃ©s sur la lettre).
- Tests : PHP 1347 / 0. Non vÃ©rifiÃ© sur le site local (l'utilisateur teste lui-mÃªme).

---

## 12/12/2026 â€” Lettres : un seul modÃ¨le proposÃ©, barre d'aperÃ§u complÃ©tÃ©e comme celle du CV

- **ModÃ¨le** : le sÃ©lecteur ne propose plus que Â« chrono Â» (`LetterTemplates::OFFERED` / `offered()`) ; les 8 autres fichiers restent pour les lettres qui les utilisent dÃ©jÃ  (le modÃ¨le de la lettre ouverte reste affichÃ©).
- **Barre de l'aperÃ§u** : ajout de la taille de police (Police), des espacements entre paragraphes et entre blocs (Espacement), des couleurs du texte et du fond (Couleur).
  Nouvelles clÃ©s de design `size`, `para`, `sect`, `ink`, `paper`, bornÃ©es par `LetterTemplates::design()` et appliquÃ©es dans `letter/page.php`. Les fonds d'image des CV ne sont pas repris.
- Tests : PHP 1349 / 0. Non vÃ©rifiÃ© sur le site local (l'utilisateur teste lui-mÃªme).

---

## 12/12/2026 â€” Lettres : crÃ©ation directe, polices des CV, signature comme le CV, bouton Â« Suggestions de l'IA Â»

- **CrÃ©er** (liste des lettres) ouvre directement le formulaire d'une lettre vide : plus de fenÃªtre de choix (`public/js/letter/letter-list.js`).
- **Polices** : `LetterTemplates::fonts()` = les 3 polices d'origine + la liste des CV (`config/cv_studio.php`) ; la page de la lettre charge la police Google si besoin.
- **Signature** : mÃªme fenÃªtre que le CV (Dessiner / Taper / Importer, 3 couleurs, 3 polices) dans un module autonome `public/js/signature-pad.js` + `public/css/signature-pad.css` ;
  cadre gris 256 Ã— 128 + â‹® (Modifier / Supprimer). DonnÃ©e `signature {mode:image, image}` validÃ©e par `CvSections::cleanSignature` ; les anciennes signatures Â« texte Â» restent lues.
  Nouvelles lettres : aucune signature par dÃ©faut. Taille max. des requÃªtes enregistrer / aperÃ§u portÃ©e Ã  384 Ko.
- **IA** : le bloc Â« Assistant de rÃ©daction Â» est retirÃ© ; un bouton Â« Suggestions de l'IA Â» Ã  droite de la barre de mise en forme utilise l'offre et / ou le CV choisis en haut (2 propositions, remplacer ou ajouter, retour arriÃ¨re).
- Tests : PHP 1349 / 0, JS 10 / 10. Non vÃ©rifiÃ© sur le site local (l'utilisateur teste lui-mÃªme).

---

## 12/12/2026 â€” Lot E : type d'expÃ©rience (Stageâ€¦) et changement de colonne visible

- **Demande** : fusionner Â« Stages Â» dans Â« ExpÃ©riences Â» avec un champ Type ; rendre visible le dÃ©placement d'une section vers l'autre colonne.
- **Changements** :
  - champ Â« Type Â» dans chaque expÃ©rience (Emploi par dÃ©faut, Stage, Alternance, Freelance, BÃ©nÃ©volat), enregistrÃ© dans `experiences[].type` ;
    affichÃ© Â« Poste Â· Stage Â» par tous les modÃ¨les via `cvBegin(&$cv)` â†’ `CvRender::typedExperiences()` (aucun modÃ¨le modifiÃ©) ;
  - Â« Stages Â» retirÃ© du menu Â« + Â» des rubriques ; une rubrique Stages dÃ©jÃ  crÃ©Ã©e reste affichÃ©e et modifiable ;
  - **bug corrigÃ©** : `cvsLayout` n'Ã©tait pas accessible au module secopts (`window.cvsLayout` absent) â†’ l'option Â« Section dans la barre latÃ©rale Â» du menu â‹® n'apparaissait jamais ;
  - bouton visible Â« Changer de colonne Â» dans l'en-tÃªte des sections ouvertes (modÃ¨les Ã  deux colonnes).
- **Fichiers** : `app/Support/Cv/CvRender.php`, `app/Support/Cv/helpers.php`, `resources/views/user/cv-editor.php`, `public/js/cv-studio/studio.extras.js`, `studio.sections.js`, `public/css/cv-studio.css`, `tests/cv-studio/run.php`, `tests/cv-studio/js/secopts.test.cjs`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `tools/dev/tests.ps1` ; site local : type enregistrÃ© et affichÃ© Â« DÃ©veloppeur web Â· Stage Â», section dÃ©placÃ©e dans la barre latÃ©rale sur la page publique.
- **Reste Ã  faire / points d'attention** : dans l'**aperÃ§u de l'Ã©diteur** (iframe isolÃ©), les scripts externes du modÃ¨le ne s'exÃ©cutent pas : la section dÃ©placÃ©e n'y apparaÃ®t qu'aprÃ¨s enregistrement, sur la page publique / le PDF.
  Cause probable : politique de sÃ©curitÃ© hÃ©ritÃ©e par l'iframe Ã  origine opaque ; un essai d'ajout de l'origine dans la CSP n'a pas suffi (annulÃ©). Ã€ reprendre.

## 12/12/2026 â€” Nettoyage : fichiers morts supprimÃ©s, images allÃ©gÃ©es

- **Demande** : supprimer les fichiers inutilisÃ©s et allÃ©ger le site.
- **Changements** :
  - supprimÃ©s : modÃ¨les de portfolio `orange`, `rouge`, `sombre` (absents de la table `templates`, utilisÃ©s par aucun portfolio) ; script orphelin `app/Legacy/user_portfolio_preview.php` (P-14) ;
  - `connexion2.png` et `connexion3.png` supprimÃ©s : fichiers **tronquÃ©s** (1536 Ko pile, illisibles, aussi dans l'ancien dossier `uploads/`) qui s'affichaient Ã  moitiÃ© dans le carrousel de connexion ;
  - allÃ©gÃ©s (mÃªme nom, mÃªme format, 1600 px de large) : `accueil1.jpeg`, `inscription1..3.jpeg` (â‰ˆ 2,3 Mo â†’ 250 Ko chacune), `connexion1.png` (1,8 Mo â†’ 400 Ko) ; originaux dans `storage/app/images-originales/` (poste local).
  - Inventaire : les autres fichiers Â« non citÃ©s Â» sont appelÃ©s par leur nom construit (vignettes `img/cv-templates/<clÃ©>.jpg`, carrousels `findCarouselImages`, modules du CV Studio) et restent.
- **Fichiers** : supprimÃ©s `resources/views/portfolio/templates/{orange,rouge,sombre}.php`, `app/Legacy/user_portfolio_preview.php`, `public/uploads/connexion2.png`, `connexion3.png` ; modifiÃ© `public/uploads/connexion1.png`.
  Hors Git (Ã  dÃ©poser Ã  la main) : `public/uploads/accueil1.jpeg`, `inscription1.jpeg`, `inscription2.jpeg`, `inscription3.jpeg`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : `tools/dev/tests.ps1` ; image de connexion vÃ©rifiÃ©e dans le navigateur du site local.
- **Documentation mise Ã  jour** : ETAT_ACTUEL (P-14 rÃ©solu), ce journal.
- **Reste Ã  faire / points d'attention** : sur le serveur, supprimer aussi `public/uploads/connexion2.png`, `connexion3.png` et les 3 modÃ¨les ; fournir de nouvelles images de connexion si souhaitÃ©.
  Fichiers orphelins des utilisateurs sur le serveur : non traitÃ©s (outil de liste Ã  faire, sur accord).

## 12/12/2026 â€” Site local : les e-mails apparaissent enfin dans le journal ; inscription vÃ©rifiÃ©e

- **Demande** : vÃ©rifier sur le site local que l'inscription fonctionne et envoie son e-mail, avant la mise en ligne.
- **Changements** : le site local reprenait le `LOG_LEVEL=warning` de la production ; les e-mails Â« envoyÃ©s Â» par le transport `log` sont Ã©crits au niveau debug et disparaissaient.
  `site-local.ps1` impose `LOG_LEVEL=debug` (site local seulement).
- **Fichiers** : modifiÃ© `tools/dev/site-local.ps1`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s (site local)** : inscription d'un compte de test â†’ page Â« VÃ©rifiez votre email Â» ; e-mail Â« Votre code de vÃ©rification Â» trouvÃ© dans `storage/logs` ; code saisi â†’ tableau de bord, formule Basic.
  Constat : un code saisi d'un seul coup (outil d'automatisation) ne remplit que la premiÃ¨re case ; avec un vrai clavier chaque chiffre passe Ã  la case suivante (non vÃ©rifiÃ© Ã  la main).
- **Documentation mise Ã  jour** : ce journal.
- **Reste Ã  faire / points d'attention** : la connexion Google / Facebook et l'envoi rÃ©el des e-mails ne se vÃ©rifient qu'en ligne.

## 12/12/2026 â€” Site local de test (vrai site, copie de la base) et vÃ©rification des lots A, B, C

- **Demande** : pouvoir voir et tester le site pour vÃ©rifier les corrections ; le propriÃ©taire a fourni un export de la base de production.
- **Changements** :
  - MariaDB 11.5.2 de WAMP (dÃ©jÃ  prÃ©sente ; service non dÃ©marrable sans droits administrateur) lancÃ©e comme programme, **sur 127.0.0.1:3307 uniquement** ; base `portfoliohub_local` + utilisateur dÃ©diÃ© `ph_local` ;
  - outils : `tools/dev/site-local.ps1` (site sur http://127.0.0.1:8000, contrÃ´le bloquant de la configuration via `site-local-check.php`, e-mails en journal, IA factice, dÃ©lai 120 s),
    `site-local-import.ps1` (remplace la base locale par un export), `site-local-comptes.php` (comptes de test + clÃ©s de paiement neutralisÃ©es) ;
  - import de l'export fourni dans la base locale (37 tables, 88 utilisateurs, 47 CV) ; clÃ©s Moneroo de la copie neutralisÃ©es ; 3 comptes de test crÃ©Ã©s ;
  - constat : la reprise automatique des anciens fichiers (`UploadsMigrator`) a reconnu `D:\KALA` comme un ancien site et copiÃ© des mÃ©dias dans `public/uploads` (local, exclu de Git).
- **Fichiers** : crÃ©Ã©s `tools/dev/site-local.ps1`, `tools/dev/site-local-check.php`, `tools/dev/site-local-import.ps1`, `tools/dev/site-local-comptes.php` ; modifiÃ©s `tools/dev/README.md`, `CLAUDE.md`,
  `docs/DECISIONS.md` (D-037), `docs/DEPLOIEMENT.md` (Â§ 2 bis), `docs/ETAT_ACTUEL.md`, `docs/JOURNAL.md`. Locaux, non publiÃ©s : `docs/prive/.site-local-db`, `.site-local-admin`, `COMPTES_TEST.md`.
- **DÃ©cisions** : D-037.
- **Tests lancÃ©s (site local, navigateur intÃ©grÃ©)** : migration du lot B appliquÃ©e automatiquement (37 migrations, aucune donnÃ©e modifiÃ©e) ; enregistrement automatique (CV crÃ©Ã©, Â« EnregistrÃ© Â») ;
  tÃ©lÃ©chargement en formule gratuite â†’ recommandations puis Â« DÃ©bloquer le tÃ©lÃ©chargement Â» ; bandeau de limite disparu sans rechargement aprÃ¨s passage en Premium ;
  tÃ©lÃ©chargement en Premium autorisÃ© (`est_publie=1`, `modele_paye_id`, `telecharge_le`, rien comptÃ©) ; page publique OK. Le blocage de l'onglet par le navigateur intÃ©grÃ© (clic automatisÃ©)
  a confirmÃ© la fenÃªtre de secours Â« Votre CV est prÃªt Â».
- **Reste Ã  faire / points d'attention** : l'export de la base (donnÃ©es personnelles) est dans le dossier TÃ©lÃ©chargements du propriÃ©taire â€” Ã  supprimer s'il n'est plus utile ;
  MariaDB locale et site local s'arrÃªtent en fermant leurs onglets du terminal.

## 12/12/2026 â€” Lot C : abonnement et limites en temps rÃ©el dans les Ã©diteurs

- **Demande** : quand un abonnement change (par exemple dans un autre navigateur), le badge de limite doit disparaÃ®tre tout seul, sans actualiser la page.
- **Constat** : la boucle temps rÃ©el (`ph-react.js`, rÃ©sumÃ© toutes les 8 s) ne rÃ©agissait au changement d'abonnement que sur la page Abonnement ; dans les Ã©diteurs, les bandeaux
  de limite Ã©taient Ã©crits une seule fois au chargement ; l'Ã©diteur de portfolio bloquait l'enregistrement d'aprÃ¨s une variable figÃ©e au chargement.
- **Changements** : zones `data-live` `cvLimitZone` et `pfLimitZone` autour des bandeaux ; `index.jsx` : les Ã©diteurs rafraÃ®chissent leurs zones au changement d'abonnement ;
  `LiveController` : empreintes Â« cv Â» (+ `nb_modifications`, `modele_paye_id`) et Â« portfolios Â» (+ `nb_modifications`) ; portfolio : `MODIF_LIMIT_REACHED` recalculÃ© Ã  `live:updated` ;
  bundle `public/js/ph-react.js` recompilÃ© (`npm run build:react`).
- **Fichiers** : `resources/js/react/index.jsx`, `public/js/ph-react.js`, `app/Http/Controllers/User/LiveController.php`, `resources/views/user/cv-editor.php`, `resources/views/user/portfolio-editor.php`,
  `tests/cv-studio/run.php` (groupe Â« Lot C Â») ; documentation : `docs/ARCHITECTURE.md` (Â§ 9.2), `docs/JOURNAL.md`.
- **DÃ©cisions** : aucune nouvelle (D-009 : aucune action ne recharge la page).
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` : PHP **1340 rÃ©ussis / 0 Ã©chouÃ©** (groupe Â« Lot C Â» : 5 contrÃ´les), JavaScript **10 / 10**.
  Non testÃ© de bout en bout (exige un vrai compte et deux navigateurs) : changement d'abonnement rÃ©el â€” Ã  vÃ©rifier sur un site de test ou aprÃ¨s mise en ligne.
- **Reste Ã  faire** : mettre en place un site local complet (base de test, comptes de test) pour tester ces scÃ©narios de bout en bout.

## 12/12/2026 â€” Lot B : enregistrement automatique, contrÃ´les et recommandations au tÃ©lÃ©chargement

- **Demande** : le CV s'enregistre en temps rÃ©el, sans bouton Enregistrer ni fenÃªtre aprÃ¨s tÃ©lÃ©chargement ; les vÃ©rifications d'abonnement passent sur Â« TÃ©lÃ©charger Â» ;
  recommandations des Ã©lÃ©ments manquants (ignorables). RÃ¨gles validÃ©es par le propriÃ©taire (5 rÃ¨gles, D-036).
- **Changements** :
  - serveur : `CvService::save` ne compte plus de modification, ne bloque plus (limite, modÃ¨le, nombre de CV), n'annule plus de paiement au changement de modÃ¨le ; mÃ©morise le modÃ¨le payÃ© ;
    nouveau `CvService::prepareDownload` + route `POST /api/utilisateur/cv/download` (30/min, 16 Ko) ; limite de l'enregistrement portÃ©e Ã  120/min ;
  - migration additive `2026_12_12_000001_add_download_tracking_to_cv` (`cv.telecharge_le`, `cv.modele_paye_id`) ;
  - page publique : modÃ¨le payÃ© (`COALESCE(modele_paye_id, template_id)`) ; paiement d'un CV : mÃ©morise le modÃ¨le, autorisÃ© Ã  nouveau si le modÃ¨le a changÃ© ;
  - Ã©diteur : formulaire jamais gelÃ© par une limite ; bandeaux de limite rÃ©Ã©crits (Â« versions modifiÃ©es Ã  tÃ©lÃ©charger Â») ; `saveCV` silencieuse, sans contrÃ´le d'abonnement ni fenÃªtre ;
    boutons Enregistrer masquÃ©s ; nouveaux modules `studio.autosave.js` et `studio.download.js` ; Â« Dupliquer Â» enregistre d'abord ; Â« Mes CV Â» : plus de CV bloquÃ©.
- **Fichiers** : `app/Services/Portfolio/CvService.php`, `app/Http/Controllers/User/CvApiController.php`, `app/Http/Controllers/User/CvController.php`, `app/Http/Controllers/PublicCvController.php`,
  `app/Services/Payment/PaymentService.php`, `app/Support/Cv/CvStudioBoot.php`, `routes/web.php`, `database/migrations/2026_12_12_000001_add_download_tracking_to_cv.php`,
  `resources/views/user/cv-editor.php`, `resources/views/user/partials/cv-list.php`, `resources/views/user/partials/cv-studio-assets.php`, `public/js/cv-studio/studio.autosave.js` (nouveau),
  `public/js/cv-studio/studio.download.js` (nouveau), `public/js/cv-studio/studio.topbar.js`, `public/css/cv-studio.css`, `tests/cv-studio/run.php` ;
  documentation : `docs/CV_STUDIO.md` (Â§ 18 bis, Â§ 18), `docs/DECISIONS.md` (D-036 en place), `docs/ETAT_ACTUEL.md` (migration Ã  venir en production), `docs/JOURNAL.md`.
- **DÃ©cisions** : D-036 (validÃ©e et en place).
- **Tests lancÃ©s** : `php -l` / `node --check` sur les fichiers modifiÃ©s ; `.\tools\dev\tests.ps1` : PHP **1335 rÃ©ussis / 0 Ã©chouÃ©** (dont groupe Â« Lot B Â» : 14 scÃ©narios d'abonnement sur SQLite
  + 7 contrÃ´les de code), JavaScript **10 / 10** ; banc navigateur : modules chargÃ©s, Ã©tat Â« EnregistrÃ© Â», bouton Enregistrer masquÃ©, fenÃªtre de recommandations affichÃ©e.
  Non testÃ©s ici (exigent une vraie base et un vrai compte) : enregistrement rÃ©el par l'API, paiement Moneroo, impression de la page publique.
- **Reste Ã  faire / points d'attention** : la migration sera appliquÃ©e en production au premier chargement aprÃ¨s le dÃ©ploiement ; Ã  vÃ©rifier en production aprÃ¨s dÃ©ploiement :
  saisie â†’ Â« EnregistrÃ© Â», tÃ©lÃ©chargement (formule gratuite payÃ©e / non payÃ©e, formule payante).

## 12/12/2026 â€” Lot A : lisibilitÃ© et finitions (Ã©diteur de CV, Mes CV, menu du tÃ©lÃ©phone)

- **Demande** : corrections d'expÃ©rience utilisateur validÃ©es par le propriÃ©taire (lot A de la liste du 12/12/2026) : textes et titres moins gros et moins gras (ordinateur et tÃ©lÃ©phone),
  fonds bleus des cartes retirÃ©s, compteur en double sur les entrÃ©es, boutons Â« ModÃ¨les Â» / Â« Voir le CV Â» rectangulaires sans icÃ´ne aux deux bords, menu du tÃ©lÃ©phone qui couvre bien,
  panneaux de modÃ¨les et de disposition qui se referment au choix.
- **Constat prÃ©alable** (pages rÃ©elles affichÃ©es par le banc `tests/cv-studio/e2e/browser/server.cjs`, base isolÃ©e, navigateur intÃ©grÃ©) : libellÃ©s en graisse 700, titres et boutons en 800 ;
  bloc Â« LisibilitÃ© Â» du tÃ©lÃ©phone qui grossissait titres (1,12 rem), libellÃ©s (0,92 rem) et icÃ´nes ; barre du bas translucide Ã  10 px du bord ; feuille ModÃ¨les du tÃ©lÃ©phone qui restait ouverte
  (contrairement Ã  `CV_STUDIO.md`) ; pages CV en bleu `#173dff` par choix documentÃ© (Â« comme cv.fr Â») â€” conservÃ© sur les boutons (Q-003).
- **Changements** :
  - graisses : 800 â†’ 650 et 700 â†’ 600 dans `cv-studio.css` (46), `cv-list.css` (18), styles de `cv-editor.php` (53) ;
  - tÃ©lÃ©phone : tailles normalisÃ©es (titres de section 1 rem, libellÃ©s 0,85 rem, champs 46 px Ã  16 px, icÃ´nes 16-18 px, boutons d'icÃ´ne 34-38 px) ; grand titre 1,6 rem (ordinateur) / 1,3 rem (tÃ©lÃ©phone) ;
  - boutons du bas : Â« ModÃ¨les Â» (blanc) Ã  gauche, Â« Voir le CV Â» (bleu) Ã  droite, rectangulaires, sans icÃ´ne, sans dÃ©bordement ;
  - pastille numÃ©rotÃ©e des entrÃ©es masquÃ©e (Â« ExpÃ©rience 2 Â» suffit) ;
  - Mes CV : bandeau des cartes en fond neutre `#f4f5f9` ;
  - panneaux Â« ModÃ¨les Â» et Â« Disposition Â» (ordinateur) et feuille Â« ModÃ¨les Â» (tÃ©lÃ©phone) refermÃ©s dÃ¨s le choix ;
  - barre du bas du tÃ©lÃ©phone collÃ©e au bord, pleine largeur, opaque ; voile de la feuille Â« Plus Â» renforcÃ©.
- **Fichiers** : `public/css/cv-studio.css`, `public/css/cv-list.css`, `public/css/ph-sidebar.css`, `resources/views/user/cv-editor.php` (styles seulement), `public/js/cv-studio/studio.toolbar.js`,
  `public/js/cv-studio/studio.mobile.js`, `tests/cv-studio/run.php` (3 contrÃ´les mis Ã  jour, groupe Â« Lot A Â» ajoutÃ©) ; documentation : `docs/CV_STUDIO.md` (Â§ 23, 26, 30), `docs/SIDEBAR.md`,
  `docs/DESIGN_SYSTEM.md`, `docs/DECISIONS.md` (D-035, D-036, Q-003), `docs/JOURNAL.md`.
- **DÃ©cisions** : D-035 (typographie sobre, couleur rÃ©servÃ©e aux boutons) ; D-036 enregistrÃ©e pour le lot B (enregistrement automatique, contrÃ´les au tÃ©lÃ©chargement) ; Q-003 ouverte.
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` : PHP **1314 rÃ©ussis / 0 Ã©chouÃ©** (dont 13 contrÃ´les Â« Lot A Â») ; JavaScript **10 / 10** ; contrÃ´le visuel sur le banc Ã  375 px et 1280 px.
  ScÃ©narios Chrome `tabbar.cjs` et `mobile-form.cjs` (positions de la barre, pastille numÃ©rotÃ©e) non relancÃ©s (puppeteer absent) : ils dÃ©crivent l'ancien rendu et seront Ã  adapter.
- **Reste Ã  faire / points d'attention** : titre lu Â« Modifier mon Mes CV Â» par les lecteurs d'Ã©cran (les deux variantes sont dans le titre, une seule est affichÃ©e) â€” Ã  corriger avec le lot H ;
  Q-003 (bleu ou violet pour les pages CV).

## 12/12/2026 â€” DÃ©pÃ´t rendu public

- **Demande** : fin du plan validÃ© (fusion dans `main` aprÃ¨s vÃ©rification verte, puis dÃ©pÃ´t public).
- **Changements** : demande de fusion nÂ° 1 fusionnÃ©e dans `main` (`6bd4287`, fusion Â« squash Â», branche supprimÃ©e) aprÃ¨s vÃ©rification verte (`fusionner.ps1`) ;
  contrÃ´le complet avant publication (`scan-secrets.php --all` : 584 fichiers, 0 alerte ; aucun fichier interdit suivi) ; dÃ©pÃ´t passÃ© **public** ;
  mots-clÃ©s : laravel, php, saas, portfolio, cv-builder, react, mariadb, francais ; dÃ©tection de secrets Ã  l'envoi et alertes de dÃ©pendances activÃ©es ;
  **`main` protÃ©gÃ©e** (vÃ©rifications PHP et JavaScript obligatoires, historique linÃ©aire, ni rÃ©Ã©criture ni suppression) et **fusion automatique** activÃ©e sur le dÃ©pÃ´t ;
  `publier.ps1` active la fusion automatique de chaque demande ; nouveau `demarrer.ps1` (retour sur `main` Ã  jour + crÃ©ation de la branche).
- **Fichiers** : `docs/ETAT_ACTUEL.md` (P-11, vÃ©rification automatique), `docs/DECISIONS.md` (D-033 point 11), `CLAUDE.md` (dÃ©marrage, cycle : fusion automatique),
  `tools/dev/publier.ps1`, `tools/dev/demarrer.ps1`, `tools/dev/README.md`, `docs/JOURNAL.md`.
- **DÃ©cisions** : D-033 complÃ©tÃ©e (point 11 : protection de `main`, fusion automatique).
- **Tests lancÃ©s** : vÃ©rification GitHub sur `main` `6bd4287` : **verte** (PHP 1301 / 0, JavaScript 10 / 10) â€” badge du README au vert.
- **Reste Ã  faire / points d'attention** : P-21 (retirer `delete_repo`), P-17, P-18 Ã  dÃ©cider. Pas de nouvelle version : le code du site n'a pas changÃ© depuis `v1.0.0`.

## 12/12/2026 â€” Correction P-20 : tests JavaScript au vert (jsdom 31)

- **Demande** : enquÃªter sur les 2 fichiers de tests JavaScript en Ã©chec, puis appliquer le plan validÃ© (jsdom 31, Node Ã  jour, fusion, dÃ©pÃ´t public).
- **EnquÃªte** : essais isolÃ©s hors projet avec jsdom 24.1.3, 26.1.0, 29.1.1 et 31.2.0 (prÃ©chargement qui redirige `require('jsdom')`) :
  `situation.test.cjs` Ã©choue jusqu'Ã  26 (le *setter* redÃ©fini sur un `<select>` n'est jamais appelÃ© â€” dÃ©montrÃ© par un script minimal), passe dÃ¨s 29 ;
  `secopts.test.cjs` Ã©choue jusqu'Ã  29, passe avec 31 ; avec 31.2.0 les 10 fichiers passent. Conclusion : limites de jsdom, aucun dÃ©faut du site.
- **Changements** : `jsdom` 24.1.3 â†’ **31.2.0** (`package.json`, `package-lock.json`) ; Node.js du poste 24.13.1 â†’ **24.22.3** (`winget`, jsdom 31 exige 24.15+) ;
  vÃ©rification GitHub sur Node 24 (`.github/workflows/tests.yml`).
- **Fichiers** : `package.json`, `package-lock.json`, `.github/workflows/tests.yml`, `docs/ETAT_ACTUEL.md` (P-20 rÃ©solu, environnement), `docs/JOURNAL.md`. Aucun fichier du site modifiÃ©.
- **DÃ©cisions** : aucune nouvelle (application de D-033, D-034).
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` : **PHP 1301 rÃ©ussis / 0 Ã©chouÃ© ; JavaScript 10 fichiers sur 10 rÃ©ussis**. `esbuild` vÃ©rifiÃ© fonctionnel malgrÃ© son script
  d'installation bloquÃ© par npm 11.
- **Reste Ã  faire / points d'attention** : fusion dans `main` et passage du dÃ©pÃ´t en public aprÃ¨s vÃ©rification GitHub verte ; P-21 (retirer `delete_repo`), P-17, P-18 Ã  dÃ©cider.

## 12/12/2026 â€” Suppression des anciens dÃ©pÃ´ts GitHub

- **Demande** : supprimer tous les anciens dÃ©pÃ´ts du compte GitHub (confirmÃ© par le propriÃ©taire aprÃ¨s avoir Ã©tÃ© prÃ©venu que 3 d'entre eux hÃ©bergeaient des sites en ligne).
- **Changements** : droit `delete_repo` ajoutÃ© Ã  la connexion GitHub CLI (autorisation donnÃ©e par le propriÃ©taire sur github.com) ; suppression **dÃ©finitive** de
  `Check-Malick` (public, site GitHub Pages), `portfolio-malick` (public, site GitHub Pages), `Malick_Porfolio` (public, site GitHub Pages) et `agri` (privÃ©).
  Les trois sites `malick650.github.io/â€¦` correspondants ne sont plus en ligne.
- **Fichiers** : `docs/JOURNAL.md`, `docs/ETAT_ACTUEL.md`.
- **DÃ©cisions** : aucune.
- **Tests lancÃ©s** : liste des dÃ©pÃ´ts aprÃ¨s suppression : seul `portfoliohub` (privÃ©) reste.
- **Reste Ã  faire / points d'attention** : la connexion GitHub CLI garde le droit `delete_repo` tant qu'il n'est pas retirÃ© (`gh auth refresh -h github.com --remove-scopes delete_repo`,
  nouvelle autorisation par code) â€” recommandÃ©.

## 12/12/2026 â€” Environnement de dÃ©veloppement et automatismes en place

- **Demande** : vÃ©rifier le compte GitHub, rendre l'environnement entiÃ¨rement opÃ©rationnel (certificat, PHPâ€¦), mettre en place des automatismes Ã©conomes en tokens,
  et une documentation qui permette Ã  toute session Claude (mÃªme un autre compte) de lire la documentation, corriger, documenter et publier seule ; versions Ã  partir de v1.0.0 ;
  supprimer les anciens dÃ©pÃ´ts GitHub (en attente de confirmation : 3 d'entre eux hÃ©bergent des sites en ligne).
- **Changements** :
  - **Certificats (P-19)** : `C:\php\cacert.pem` crÃ©Ã© (copie du paquet de certificats de Git) â€” la variable `SSL_CERT_FILE` devient valide ; `php.ini` : `openssl.cafile` et `curl.cainfo`
    pointent dessus, la ligne d'exemple `openssl.cafile="C:\chemin\vers\cacert.pem"` est neutralisÃ©e (sauvegarde `C:\php\php.ini.bak-20261212`) ;
  - **PHP (P-15)** : `extension=gd` activÃ©e ;
  - **Fins de ligne** : LF partout (`.gitattributes` `eol=lf`, `core.autocrlf=false`), 471 fichiers du poste convertis (contenu inchangÃ© pour Git) â€” `levels.test.cjs` Ã©chouait en local Ã  cause des CRLF ;
  - **Tests (P-10, P-16)** : `jsdom` 24.1.3 en dÃ©pendance de dÃ©veloppement ; `npm run test:js` (`tools/dev/js-tests.mjs`) ; `run.php` passe la configuration Ã  `render_cfg.php` en base64 ;
    vÃ©rification GitHub alignÃ©e (`npm ci` + `npm run test:js`) ;
  - **Automatismes** : `tools/dev/` (`tests.ps1`, `verifier.ps1`, `scan-secrets.php`, `publier.ps1`, `fusionner.ps1`, `version.ps1`, `README.md`) ;
  - **`CLAUDE.md`** rÃ©Ã©crit, plus court : dÃ©marrage de session, mÃ©thode, cycle d'une correction, publication, retour arriÃ¨re, poste ;
  - compte GitHub vÃ©rifiÃ© (lecture seule) : `Malick650`, nom Â« CHECK Malick Â», connexion `gh` active avec les droits `repo`, `workflow` ; 4 anciens dÃ©pÃ´ts listÃ©s.
- **Fichiers** : crÃ©Ã©s `tools/dev/*` ; modifiÃ©s `.gitattributes`, `.github/workflows/tests.yml`, `package.json`, `package-lock.json`, `tests/cv-studio/run.php`, `tests/cv-studio/e2e/render_cfg.php`,
  `CLAUDE.md`, `docs/DECISIONS.md` (D-033 point 10, D-034), `docs/ETAT_ACTUEL.md`, `docs/README.md`, `docs/JOURNAL.md`. Hors dÃ©pÃ´t : `C:\php\php.ini`, `C:\php\cacert.pem`.
- **DÃ©cisions** : D-034 crÃ©Ã©e ; D-033 complÃ©tÃ©e (v1.0.0 = commit `a5f2c9e`).
- **Tests lancÃ©s** : `.\tools\dev\tests.ps1` sur le poste : **PHP 1301 rÃ©ussis / 0 Ã©chouÃ©** (126 s, identique Ã  GitHub) ; **JavaScript 8 fichiers sur 10** (Ã©checs P-20 inchangÃ©s) ;
  https vÃ©rifiÃ© sans contournement (PHP flux, PHP curl, GitHub CLI) ; syntaxe des scripts PowerShell vÃ©rifiÃ©e.
- **Documentation mise Ã  jour** : voir Fichiers.
- **Reste Ã  faire / points d'attention** : P-20 (enquÃªte validÃ©e, Ã  mener) ; suppression des anciens dÃ©pÃ´ts (confirmation demandÃ©e) ; passage du dÃ©pÃ´t en public aprÃ¨s P-20 ; P-17, P-18 Ã  dÃ©cider.

## 12/12/2026 â€” DÃ©pÃ´t GitHub crÃ©Ã© (privÃ©) et premiÃ¨re vÃ©rification automatique

- **Demande** : prendre en charge la publication ; le propriÃ©taire se connecte quand c'est nÃ©cessaire.
- **Changements** :
  - connexion GitHub : `gh auth login` (flux par code) lancÃ© dans le terminal du propriÃ©taire, autorisation donnÃ©e par lui sur github.com (compte `Malick650`) ;
    premier essai bloquÃ© par P-19 (`SSL_CERT_FILE` pointe vers un fichier absent), contournÃ© en neutralisant la variable pour la commande seulement ;
  - Git configurÃ© globalement : nom Â« CHECK Malick Â», adresse masquÃ©e `173900586+Malick650@users.noreply.github.com`, `gh auth setup-git` ;
  - `README.md` : liens du badge complÃ©tÃ©s avec `Malick650` ;
  - premier commit `a5f2c9e` Â« chore: premiÃ¨re version publiÃ©e de PortfolioHub (Laravel 12) Â» (575 fichiers) ; dÃ©pÃ´t **privÃ©** `Malick650/portfoliohub` crÃ©Ã© et `main` envoyÃ©e.
- **Fichiers** : `README.md` ; documentation : `docs/ETAT_ACTUEL.md` (P-11, P-16, P-18, P-19, P-20, vÃ©rification automatique), `CLAUDE.md` (commandes git/gh sur ce poste), `docs/JOURNAL.md`.
- **DÃ©cisions** : aucune nouvelle (application de D-033).
- **Tests lancÃ©s** : avant le commit, contrÃ´le des fichiers indexÃ©s (575, aucun fichier interdit) et des secrets (0 alerte). VÃ©rification automatique GitHub nÂ° 48970938148 :
  **rouge** â€” tests PHP 1301 rÃ©ussis / 0 Ã©chouÃ© ; tests JavaScript : 8 fichiers sur 10 rÃ©ussis, Ã©checs dans `secopts.test.cjs` et `situation.test.cjs` (P-20).
- **Documentation mise Ã  jour** : voir Fichiers.
- **Reste Ã  faire / points d'attention** : le dÃ©pÃ´t reste privÃ© et sans Ã©tiquette `v1.0.0` tant que la vÃ©rification n'est pas verte (D-033) â€” dÃ©cision du propriÃ©taire demandÃ©e
  (enquÃªter et corriger P-20, ou publier quand mÃªme) ; P-18 et P-19 Ã  dÃ©cider.

## 12/12/2026 â€” PrÃ©paration de la publication sur GitHub

- **Demande** : publier automatiquement le projet sur GitHub, de faÃ§on professionnelle, pour pouvoir revenir Ã  une version prÃ©cÃ©dente et le prÃ©senter sur le portfolio
  du propriÃ©taire. Plan proposÃ© puis validÃ© (Â« ta recommandation Â» : dÃ©pÃ´t public, licence Â« Tous droits rÃ©servÃ©s Â», nom `portfoliohub`, branches + fusion, adresse e-mail masquÃ©e).
- **Changements** :
  - installation de Git 2.56.1 et GitHub CLI 2.106.1 (`winget`, sources officielles, empreintes vÃ©rifiÃ©es par l'installateur) ;
  - `.gitignore` complÃ©tÃ© : ancien dossier `uploads/`, fichiers des utilisateurs de `public/uploads/` (seuls `.htaccess`, `demo/`, `connexion*.png` gardÃ©s), `docs/prive/`,
    `.claude/settings.local.json`, sauvegardes ; ajout de `.gitattributes` (fins de ligne, fichiers binaires) ;
  - documentation rendue publiable : nom de base, de compte et chemins du serveur retirÃ©s de `DECISIONS.md`, `ETAT_ACTUEL.md`, `JOURNAL.md` (deux passages d'entrÃ©es
    prÃ©cÃ©dentes rendus gÃ©nÃ©riques, pour la sÃ©curitÃ©) et `CLAUDE.md` ; dÃ©tails dÃ©placÃ©s dans la note locale non publiÃ©e `docs/prive/PRODUCTION.md` ;
  - vitrine : nouveau `README.md` (prÃ©sentation, fonctionnalitÃ©s, aperÃ§us, technologies, architecture, sÃ©curitÃ©, tests, installation, licence) ; l'ancien contenu
    orientÃ© dÃ©ploiement est repris et complÃ©tÃ© dans `docs/DEPLOIEMENT.md` ; `LICENSE` Â« Tous droits rÃ©servÃ©s Â» ; `composer.json` : licence `proprietary` ;
    `LISEZMOI.txt` : renvoi vers `docs/DEPLOIEMENT.md` ;
  - vÃ©rification automatique : `.github/workflows/tests.yml` (tests PHP et JavaScript sous Linux) ;
  - dÃ©pÃ´t Git local initialisÃ© (branche `main`, `core.quotepath=off`), aucun commit encore (identitÃ© de commit = adresse masquÃ©e GitHub, connue aprÃ¨s connexion).
- **Fichiers** : crÃ©Ã©s `.gitattributes`, `.github/workflows/tests.yml`, `LICENSE`, `docs/DEPLOIEMENT.md`, `docs/prive/PRODUCTION.md` (non publiÃ©) ;
  modifiÃ©s `.gitignore`, `README.md`, `composer.json` (licence), `LISEZMOI.txt`, `CLAUDE.md`, `docs/DECISIONS.md`, `docs/ETAT_ACTUEL.md`, `docs/README.md`, `docs/JOURNAL.md`.
- **DÃ©cisions** : D-033 crÃ©Ã©e ; `CLAUDE.md` : rÃ¨gle 11 (publication automatique) et section Â« Git et GitHub Â».
- **Tests lancÃ©s** :
  - liste des fichiers Ã  publier (`git ls-files --others --exclude-standard`) : 575 fichiers, aucun fichier interdit (`.env`, `vendor/`, `uploads/`, photos d'utilisateurs, `docs/prive/`, journaux) ;
  - contrÃ´le des secrets (script temporaire hors projet `scan_secrets.php`, valeurs jamais affichÃ©es) : 8 valeurs secrÃ¨tes du `.env` + 5 motifs de clÃ©s recherchÃ©s
    dans les 575 fichiers : **0 alerte** ;
  - images `public/uploads/connexion*.png` regardÃ©es : visuels promotionnels du site, sans donnÃ©e personnelle ;
  - vÃ©rification automatique GitHub : pas encore exÃ©cutÃ©e (dÃ©pÃ´t non publiÃ©).
- **Documentation mise Ã  jour** : voir Fichiers.
- **Reste Ã  faire / points d'attention** : connexion GitHub par le propriÃ©taire, premier commit, crÃ©ation du dÃ©pÃ´t (d'abord privÃ© le temps de vÃ©rifier la vÃ©rification
  automatique, puis public), Ã©tiquette `v1.0.0` ; P-18 (`composer.lock` absent) Ã  dÃ©cider.

## 12/12/2026 â€” RÃ¨gles de travail permanentes et Ã©criture en production depuis le poste local

- **Demande** : intÃ©grer les 10 rÃ¨gles de travail du propriÃ©taire pour toutes les futures sessions (documentation tenue Ã  jour sans demande manuelle) ;
  l'accÃ¨s Ã  la base de production doit fonctionner en Ã©criture comme en lecture (par exemple pour appliquer des migrations), sinon travailler en local et dÃ©ployer Ã  la fin.
- **Changements** :
  - vÃ©rification sans Ã©criture des droits du compte (`SHOW GRANTS`) : `ALL PRIVILEGES` sur la base â†’ Ã©criture et migrations possibles depuis le poste local, repli inutile ;
  - D-031 (lecture libre ; Ã©criture lorsque l'opÃ©ration figure dans un plan validÃ©, avec contrÃ´le prÃ©alable, sauvegarde des tables touchÃ©es si des donnÃ©es changent,
    confirmation juste avant toute opÃ©ration destructive) remplace D-030 ; D-032 enregistre les 10 rÃ¨gles de travail ;
  - `CLAUDE.md` rÃ©organisÃ© : section Â« MÃ©thode de travail â€” rÃ¨gles permanentes Â», documentation, base de production, commandes avec / sans Ã©criture ;
  - en-tÃªte de `DECISIONS.md` : seules les dÃ©cisions validÃ©es y entrent, les idÃ©es deviennent des questions Â« Ã€ trancher Â» (rÃ¨gle 8) ;
  - nouveau problÃ¨me P-17 : compte de base accessible depuis n'importe quelle adresse avec tous les droits.
- **Fichiers** : modifiÃ©s `CLAUDE.md`, `docs/DECISIONS.md`, `docs/ETAT_ACTUEL.md`, `docs/README.md`, `docs/JOURNAL.md`. Aucun fichier du code source modifiÃ©.
- **DÃ©cisions** : D-031 et D-032 crÃ©Ã©es ; D-030 passe Ã  Â« RemplacÃ©e par D-031 Â».
- **Tests lancÃ©s** : `SHOW GRANTS FOR CURRENT_USER()` en session lecture seule (script temporaire hors projet `prod_grants_check.php`) : droits d'Ã©criture et de modification du schÃ©ma confirmÃ©s (dÃ©tail dans `docs/prive/PRODUCTION.md`). *[Passage rendu gÃ©nÃ©rique le 12/12/2026 avant publication sur GitHub.]*
  Relecture du code de `ph:keys` : sans option, la commande ne fait que lire (Ã©critures seulement avec `--migrate` / `--apply`). Aucune Ã©criture en production.
- **Documentation mise Ã  jour** : voir Fichiers.
- **Reste Ã  faire / points d'attention** : P-17 Ã  dÃ©cider (mot de passe, restriction d'accÃ¨s).

## 12/12/2026 â€” AccÃ¨s local Ã  la base de production (lecture seule par dÃ©faut)

- **Demande** : le propriÃ©taire autorise l'utilisation des coordonnÃ©es alwaysdata pour se connecter depuis le poste local Ã  la base en ligne, en vue de mises en production aprÃ¨s corrections.
- **Changements** : nouvelle dÃ©cision D-030 (lecture autorisÃ©e avec `PH_AUTO_HEAL=false` et session SQL en lecture seule ; Ã©criture uniquement sur accord explicite par opÃ©ration ;
  tests toujours isolÃ©s) qui remplace D-028 ; contrÃ´le en lecture seule de la base de production.
- **Fichiers** : modifiÃ©s `docs/DECISIONS.md` (D-028 remplacÃ©e, D-030 crÃ©Ã©e), `CLAUDE.md` (section sÃ©curitÃ© du poste local), `docs/ETAT_ACTUEL.md` (Â§ 1 Â« Base de production Â», P-01, Â§ 6), `docs/JOURNAL.md`. Aucun fichier du code source modifiÃ©.
- **DÃ©cisions** : D-030 crÃ©Ã©e ; D-028 passe Ã  Â« RemplacÃ©e par D-030 Â» (sa procÃ©dure d'isolement reste celle des tests).
- **Tests lancÃ©s** : script temporaire hors du projet (`prod_readonly_check.php`), `PH_AUTO_HEAL=false`, session `READ ONLY` confirmÃ©e par le serveur ; aucune donnÃ©e personnelle lue
  (version, liste des tables, table `migrations`, prÃ©sence de colonnes). RÃ©sultat : connexion OK, MariaDB 11.4.14, 37 tables, 36 migrations exÃ©cutÃ©es = 36 fichiers locaux, aucune en attente.
- **Documentation mise Ã  jour** : voir Fichiers.
- **Reste Ã  faire / points d'attention** : cohÃ©rence des fichiers dÃ©ployÃ©s non vÃ©rifiable depuis la base (P-06, P-07) ; Ã©tat des clÃ©s Moneroo (P-04) vÃ©rifiable par `php artisan ph:keys`, non lancÃ©.

## 12/12/2026 â€” Correction P-13 : plus d'`exit()` natif dans les scripts hÃ©ritÃ©s

- **Demande** : corriger le problÃ¨me P-13 repÃ©rÃ© lors de la mise en place de la documentation.
- **Changements** : dans les 3 scripts concernÃ©s, le bloc `catch (Exception $e)` qui faisait `exit('Erreur : ' . $e->getMessage())` :
  - relance dÃ©sormais les exceptions HTTP (`HttpExceptionInterface`) : le `abort(404)` placÃ© dans le `try` (CV ou portfolio introuvable / d'un autre utilisateur)
    donne de nouveau une **vraie page 404** au lieu d'une erreur 500 Â« Erreur : Â» â€” **changement de comportement visible**, conforme Ã  l'intention du code ;
  - pour toute autre erreur : `Log::error('[nom_du_script] â€¦')` avec l'exception, statut 500, message gÃ©nÃ©rique en franÃ§ais, fin par `ph_exit()` (la rÃ©ponse repasse par Laravel :
    en-tÃªtes de sÃ©curitÃ©, session).
- **Fichiers** : modifiÃ©s `app/Legacy/user_cv_preview.php`, `app/Legacy/user_cv_print.php`, `app/Legacy/user_portfolio_preview.php` (bloc `catch` final uniquement) ;
  `docs/ETAT_ACTUEL.md`, `docs/ARCHITECTURE.md` (Â§ 4.2), `docs/DECISIONS.md` (D-004 prÃ©cisÃ©e), `docs/JOURNAL.md`.
- **DÃ©cisions** : D-004 prÃ©cisÃ©e (rÃ¨gles `ph_exit` / relance des exceptions HTTP / journalisation dans les `catch`). Aucune nouvelle dÃ©cision.
- **Tests lancÃ©s** :
  - `php -l` sur les 3 fichiers : aucune erreur de syntaxe ;
  - script de vÃ©rification temporaire **hors du projet** (`verif_p13.php`, dossier de travail de la session), base SQLite en mÃ©moire (D-028), journal redirigÃ© vers un fichier temporaire :
    il exÃ©cute chaque script comme `Runtime` (session, `$_GET`, tampon, `LegacyExit`). Cas 1, tables absentes (erreur SQL) : fin par `ph_exit()`, statut 500, message gÃ©nÃ©rique,
    aucun `SQLSTATE` affichÃ©, dÃ©tail Ã©crit dans le journal. Cas 2, tables vides : `NotFoundHttpException` 404 relancÃ©e, rien affichÃ©, rien journalisÃ©.
    **RÃ©sultat : 24 rÃ©ussis, 0 Ã©chouÃ©.**
  - Limite : `Runtime::endpoint()` lui-mÃªme n'a pas Ã©tÃ© exÃ©cutÃ© (il lance `SELECT @@SESSION.sql_mode`, propre Ã  MySQL, impossible sur SQLite) ; le passage par une vraie requÃªte HTTP n'a pas Ã©tÃ© testÃ©.
  - `tests/cv-studio/run.php` non relancÃ© : aucun de ses tests ne vise ces 3 scripts (vÃ©rifiÃ© par recherche dans `tests/`).
- **Documentation mise Ã  jour** : voir Fichiers.
- **Reste Ã  faire / points d'attention** : `user_portfolio_preview.php` reste orphelin (P-14), corrigÃ© par cohÃ©rence. Les fichiers modifiÃ©s doivent Ãªtre dÃ©posÃ©s sur le serveur pour prendre effet.

## 12/12/2026 â€” Mise en place de la documentation permanente

- **Demande** : crÃ©er une documentation de rÃ©fÃ©rence (architecture, dÃ©cisions, Ã©tat actuel, suivi des Ã©volutions) et des rÃ¨gles dans `CLAUDE.md`
  pour la consulter et la tenir Ã  jour, sans modifier le code source ni toucher Ã  la base de production. Organisation proposÃ©e puis validÃ©e par le propriÃ©taire.
- **Changements** :
  - analyse du code source (routes, `Runtime`, middlewares, auto-rÃ©paration, `LegacyBridge`, `MediaStore`, migrations, vues, JavaScript), des documents existants,
    du `.env` (valeurs secrÃ¨tes masquÃ©es) et des journaux `storage/logs/` ;
  - `ARCHITECTURE.md` rÃ©Ã©crit et complÃ©tÃ© en conservant le contenu de l'ancienne version (auto-rÃ©paration, sÃ©curitÃ©, rÃ¨gle des mÃ©dias) ;
    correction de l'affirmation Â« pas de SQL brut Â» (fausse pour les scripts hÃ©ritÃ©s) ;
  - crÃ©ation du registre des dÃ©cisions (29 dÃ©cisions reconstituÃ©es depuis l'existant + 2 questions Ã  trancher), de l'Ã©tat actuel, de ce journal et du sommaire ;
  - `MIGRATION_STATUS.md` gelÃ© (note d'archive en tÃªte, contenu inchangÃ©) ;
  - `CLAUDE.md` rÃ©Ã©crit en franÃ§ais, avec les rÃ¨gles de consultation / mise Ã  jour de la documentation et la procÃ©dure d'isolement de la base.
- **Fichiers** : crÃ©Ã©s `docs/README.md`, `docs/DECISIONS.md`, `docs/ETAT_ACTUEL.md`, `docs/JOURNAL.md` ; modifiÃ©s `docs/ARCHITECTURE.md`, `docs/MIGRATION_STATUS.md` (en-tÃªte seulement), `CLAUDE.md`.
  Aucun fichier du code source modifiÃ©.
- **DÃ©cisions** : D-001 Ã  D-029, Q-001, Q-002 (D-028 et D-029 sont nouvelles ; les autres dÃ©crivent l'existant).
- **Tests lancÃ©s** :
  - vÃ©rification de l'isolement de la base (script temporaire hors du projet qui affiche la configuration chargÃ©e) : d'abord MariaDB factice `127.0.0.1:1`
    (isolÃ© mais dÃ©marrage de plus de 60 s, chaque connexion refusÃ©e coÃ»tant environ 3,1 s), puis SQLite en mÃ©moire (`default=sqlite`, `auto_heal=false`, dÃ©marrage en 5,6 s) â€” retenu dans D-028 ;
  - premier lancement de `php tests/cv-studio/run.php` avec la base MariaDB factice : arrÃªtÃ© par moi aprÃ¨s blocage (processus en attente des connexions refusÃ©es) ; aucun rÃ©sultat retenu ;
  - `php tests/cv-studio/run.php` avec SQLite en mÃ©moire : **1075 rÃ©ussis, 163 Ã©chouÃ©s**, 161 s. Les 163 Ã©checs ont deux causes liÃ©es au poste :
    extension `gd` absente (2 exceptions) et configuration JSON abÃ®mÃ©e par `escapeshellarg()` sous Windows pour les rendus `render_cfg.php` (161 vÃ©rifications) â€” voir `ETAT_ACTUEL.md` P-15, P-16 ;
  - tests jsdom, scÃ©narios Chrome, `tests/ui/ui.js`, tokeniseur : **non lancÃ©s** (jsdom / puppeteer absents du poste, `bash` absent, `ui.js` exige un serveur et une base).
- **Documentation mise Ã  jour** : toutes (voir Fichiers).
- **Reste Ã  faire / points d'attention** : voir `ETAT_ACTUEL.md` Â§ 5 (problÃ¨mes P-01 Ã  P-16) et `DECISIONS.md` Q-001, Q-002.
  Fichiers temporaires de vÃ©rification crÃ©Ã©s **hors du projet** (dossier de travail de la session) : `check_env.php`, `pdo_time.php`. Aucun fichier du projet crÃ©Ã© par les tests n'a Ã©tÃ© laissÃ© (le lanceur nettoie ses fichiers temporaires).
