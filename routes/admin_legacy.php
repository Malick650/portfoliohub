<?php

use App\Http\Controllers\Admin\LegacyAdminController;
use Illuminate\Support\Facades\Route;

// GÉNÉRÉ depuis la table des routes de l'ancien site (voir docs/MIGRATION_STATUS.md).
Route::middleware(['auth', 'admin', 'throttle:api'])->group(function () {
    Route::redirect('/admin/cv-templates', '/admin/templates?tab=cv');
    Route::match(['GET'], '/admin/dashboard', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_dashboard')->name('admin.dashboard')->middleware('can.admin:dashboard');
    Route::match(['GET', 'POST'], '/admin/commande', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_commande')->middleware(['can.admin:commande', 'throttle:60,1']);
    Route::match(['GET'], '/admin/users', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_users_index')->middleware('can.admin:users');
    Route::match(['POST'], '/api/admin/users/toggle-block', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_users_toggle_block')->middleware('can.admin:users');
    Route::match(['GET'], '/api/admin/users/{id}', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_users_get')->where('id', '[0-9]+')->middleware('can.admin:users');
    Route::match(['POST'], '/api/admin/users/update', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_users_update')->middleware('can.admin:users');
    Route::match(['POST'], '/api/admin/users/delete', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_users_delete')->middleware('can.admin:users');
    Route::match(['POST'], '/api/admin/users/reset-modifications', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_users_reset_modifications')->middleware('can.admin:users');
    Route::match(['POST'], '/api/admin/users/activate-plan', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_users_activate_plan')->middleware('can.admin:users');
    Route::match(['GET'], '/api/admin/portfolios/user-stats', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_portfolios_api_user_stats')->middleware('can.admin:portfolios');
    Route::match(['GET'], '/api/admin/portfolios/user-content', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_portfolios_api_user_content')->middleware('can.admin:portfolios');
    Route::match(['POST'], '/api/admin/portfolios/toggle-active', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_portfolios_api_toggle_active')->middleware('can.admin:portfolios');
    Route::match(['GET'], '/api/admin/portfolios/search-users', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_portfolios_api_search_users')->middleware('can.admin:portfolios');
    Route::match(['POST'], '/api/admin/portfolios/assign', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_portfolios_api_assign')->middleware('can.admin:portfolios');
    Route::match(['GET'], '/admin/portfolios', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_ocean_portfolio')->middleware('can.admin:portfolios');
    Route::match(['GET'], '/admin/ocean-portfolio', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_ocean_portfolio')->middleware('can.admin:portfolios');
    Route::match(['GET'], '/admin/notifications', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_notifications')->middleware('can.admin:dashboard|support|payment-history');
    Route::match(['GET'], '/api/admin/notifications/count', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_notifications_api_count')->middleware('can.admin:dashboard|support|payment-history')->withoutMiddleware('throttle:api')->middleware('throttle:direct');
    Route::match(['POST'], '/api/admin/subscriptions/update-portfolio-price', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_subscriptions_update_portfolio_price')->middleware('can.admin:subscriptions');
    Route::match(['GET'], '/admin/payment-methods', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_payment_methods')->middleware('can.admin:payment-methods');
    Route::match(['GET'], '/api/admin/payment-methods', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_payment_methods_get')->middleware('can.admin:payment-methods');
    Route::match(['GET'], '/api/admin/payment_methods/{id}', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_payment_methods_get')->where('id', '[0-9]+')->middleware('can.admin:payment-methods');
    Route::match(['POST'], '/api/admin/payment_methods/create', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_payment_methods_create')->middleware('can.admin:payment-methods');
    Route::match(['POST'], '/api/admin/payment_methods/update', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_payment_methods_update')->middleware('can.admin:payment-methods');
    Route::match(['POST'], '/api/admin/payment_methods/delete', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_payment_methods_delete')->middleware('can.admin:payment-methods');
    Route::match(['POST'], '/api/admin/payment_methods/toggle', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_payment_methods_toggle')->middleware('can.admin:payment-methods');
    Route::match(['GET'], '/admin/payment-history', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_payment_history')->middleware('can.admin:payment-history');
    Route::match(['GET'], '/admin/retrait', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_retrait')->middleware('can.admin:retrait');
    Route::match(['POST'], '/api/admin/retraits/create', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_retraits_create')->middleware('can.admin:retrait');
    Route::match(['POST'], '/api/admin/retraits/verify', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_retraits_verify')->middleware('can.admin:retrait');
    Route::match(['POST'], '/api/admin/retraits/numeros', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_retraits_numeros')->middleware('can.admin:retrait');
    Route::match(['GET'], '/api/admin/soldes', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_soldes_lire')->middleware(['can.admin:retrait', 'throttle:40,1']);
    Route::match(['POST'], '/api/admin/soldes/cle', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_soldes_cle')->middleware(['can.admin:retrait', 'throttle:10,1']);
    Route::match(['GET'], '/admin/subscriptions', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_subscriptions_index')->middleware('can.admin:subscriptions');
    Route::match(['GET'], '/api/admin/subscriptions', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_subscriptions_get')->middleware('can.admin:subscriptions');
    Route::match(['GET'], '/api/admin/subscriptions/{id}', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_subscriptions_get')->where('id', '[0-9]+')->middleware('can.admin:subscriptions');
    Route::match(['POST'], '/api/admin/subscriptions/create', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_subscriptions_create')->middleware('can.admin:subscriptions');
    Route::match(['POST'], '/api/admin/subscriptions/update', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_subscriptions_update')->middleware('can.admin:subscriptions');
    Route::match(['POST'], '/api/admin/subscriptions/delete', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_subscriptions_delete')->middleware('can.admin:subscriptions');
    Route::match(['GET', 'POST'], '/admin/templates', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_templates_index')->middleware('can.admin:templates');
    Route::match(['POST'], '/api/admin/templates/create', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_templates_create')->middleware('can.admin:templates');
    Route::match(['POST'], '/api/admin/templates/update', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_templates_update')->middleware('can.admin:templates');
    Route::match(['POST'], '/api/admin/templates/delete', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_templates_delete')->middleware('can.admin:templates');
    Route::match(['POST'], '/api/admin/cvtemplates/update', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_cvtemplates_update')->middleware('can.admin:templates');
    Route::match(['GET'], '/admin/cv_templates/preview/{slug}', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_cv_templates_preview')->where('slug', '[0-9A-Za-z%_\\-]+')->middleware('can.admin:templates');
    Route::match(['POST'], '/api/admin/cv-templates', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_cv_templates_create')->middleware('can.admin:templates');
    Route::match(['PUT'], '/api/admin/cv_templates/{id}', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_cv_templates_update')->where('id', '[0-9]+')->middleware('can.admin:templates');
    Route::match(['POST'], '/api/admin/cv_templates/{id}/toggle', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_cv_templates_toggle')->where('id', '[0-9]+')->middleware('can.admin:templates');
    Route::match(['DELETE'], '/api/admin/cv_templates/{id}', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_cv_templates_delete')->where('id', '[0-9]+')->middleware('can.admin:templates');
    Route::match(['GET'], '/api/admin/cv-prices', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_cv_templates_get_prices')->middleware('can.admin:subscriptions');
    Route::match(['POST'], '/api/admin/cv-prices', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_cv_templates_save_prices')->middleware('can.admin:subscriptions');
    Route::match(['GET'], '/admin/support', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_support')->middleware('can.admin:support');
    Route::match(['POST'], '/admin/support', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_support')->middleware('can.admin:support');
    // AJOUT MANUEL (hors table générée) : pièces jointes de la conversation Support — voir App\Support\Chat\SupportAttachments.
    Route::get('/admin/support/fichier/{id}/{index}', [\App\Http\Controllers\Admin\SupportFileController::class, 'show'])->where(['id' => '[0-9]+', 'index' => '[0-9]+'])->middleware('can.admin:support')->name('admin.support.file');
    Route::match(['GET'], '/api/admin/support/messages', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_support_messages')->middleware('can.admin:support')->withoutMiddleware('throttle:api')->middleware('throttle:direct');
    // Page « API » : clés OpenRouter, SerpApi, état des clés de paiement (droit « API »)
    Route::match(['GET', 'POST'], '/admin/api', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_api')->middleware(['can.admin:api', 'throttle:30,1']);
    Route::match(['GET'], '/admin/settings', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_settings')->middleware('can.admin:settings');
    Route::match(['POST'], '/admin/settings', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_settings')->middleware('can.admin:settings');
    Route::match(['GET'], '/admin/diffusion', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_diffusion')->middleware('can.admin:diffusion');
    Route::match(['POST'], '/api/admin/diffusion/send', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_diffusion_send')->middleware('can.admin:diffusion');
    Route::match(['POST'], '/api/admin/diffusion/resend', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_diffusion_resend')->middleware('can.admin:diffusion');
    Route::match(['POST'], '/api/admin/diffusion/delete', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_diffusion_delete')->middleware('can.admin:diffusion');
    Route::match(['GET'], '/api/admin/diffusion/recipients', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_diffusion_recipients')->middleware('can.admin:diffusion');
    Route::match(['GET'], '/admin/offres-emploi', [LegacyAdminController::class, 'page'])->defaults('script', 'admin_offres_emploi')->middleware('can.admin:offres-emploi');
    Route::match(['POST'], '/api/admin/offres-emploi/{action}', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_offres_emploi_api')->where('action', '[A-Za-z\\-]+')->middleware('can.admin:offres-emploi');
    Route::match(['POST'], '/api/admin/subscriptions/update-cv-price', [LegacyAdminController::class, 'api'])->defaults('script', 'admin_api_admin_subscriptions_update_cv_price')->middleware('can.admin:subscriptions');
});
