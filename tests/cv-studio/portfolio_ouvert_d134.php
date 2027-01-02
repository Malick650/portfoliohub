<?php
// D-134 : toutes les rubriques du formulaire de portfolio sont ouvertes à tous les plans.

group('Portfolio : témoignages et FAQ ouverts à tous les plans (D-134)', function () {
    $v = (string) file_get_contents(resource_path('views/user/portfolio-editor.php'));
    ok(! preg_match('/IS_PREMIUM_PLAN|\$is_premium_user|réservées? au plan/u', $v), 'aucune rubrique du formulaire ne dépend du plan');
    ok(substr_count($v, 'id="temoignageSect"') === 1 && substr_count($v, 'id="faqSect"') === 1, 'les deux rubriques sont dans la page, une seule fois');
    eq([preg_match_all("/temoignages *: collectDynSection\('temoignage'\)/", $v), preg_match_all("/faq *: collectDynSection\('faq'\)/", $v)], [2, 2], 'envoyés à l\'enregistrement et à l\'aperçu');
    ok(str_contains($v, "(initSections.temoignages ||[]).forEach") && str_contains($v, "(initSections.faq ||[]).forEach"), 'remis dans le formulaire à la réouverture');
});
