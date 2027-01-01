<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Buyer;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\EmailPreferenceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocalMailboxController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\Supplier;
use Illuminate\Support\Facades\Route;

// Pages publiques
Route::get('/', HomeController::class)->name('home');

// Moteurs de recherche
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots']);
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap']);
Route::get('/catalogue', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/fournisseurs', [ShopController::class, 'index'])->middleware('feature:shops_directory')->name('shops.index');
Route::get('/produits/{slug}', [CatalogController::class, 'show'])->name('catalog.show');

// Connexion et inscription
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store']);
    Route::get('/inscription', [RegisterController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisterController::class, 'store']);
    // Connexion par code reçu (WhatsApp, SMS ou e-mail), sans mot de passe
    Route::get('/connexion/code', [\App\Http\Controllers\Auth\LoginCodeController::class, 'create'])->name('login.code');
    Route::post('/connexion/code', [\App\Http\Controllers\Auth\LoginCodeController::class, 'send'])->middleware('throttle:10,1');
    Route::post('/connexion/code/verifier', [\App\Http\Controllers\Auth\LoginCodeController::class, 'verify'])->middleware('throttle:10,1')->name('login.code.verify');
    Route::post('/connexion/code/recommencer', [\App\Http\Controllers\Auth\LoginCodeController::class, 'restart'])->name('login.code.restart');
    // Continuer avec Google
    Route::get('/connexion/google', [\App\Http\Controllers\Auth\GoogleController::class, 'redirect'])->name('login.google');
    Route::get('/connexion/google/retour', [\App\Http\Controllers\Auth\GoogleController::class, 'callback']);
    Route::get('/mot-de-passe/oublie', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/mot-de-passe/oublie', [PasswordController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/mot-de-passe/nouveau/{token}', [PasswordController::class, 'edit'])->name('password.reset');
    Route::post('/mot-de-passe/nouveau', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});
Route::post('/deconnexion', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Confirmation de l'adresse e-mail
Route::middleware('auth')->group(function () {
    Route::get('/email/a-confirmer', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/a-confirmer', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');
});
Route::get('/email/confirmer/{user}/{hash}', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'verify'])
    ->middleware(['signed:relative', 'throttle:10,1'])->name('verification.verify');

// Alertes par e-mail : lien signé, sans connexion
Route::middleware('signed:relative')->group(function () {
    Route::get('/alertes-email/{user}', [EmailPreferenceController::class, 'edit'])->name('emails.preferences');
    Route::post('/alertes-email/{user}', [EmailPreferenceController::class, 'update']);
});

// E-mails de test : sur ce PC, en développement seulement
// Notification de l'agrégateur de paiement (de serveur à serveur, sans session).
Route::post('/paiement/notification/{provider}', [PaymentController::class, 'notify'])
    ->whereIn('provider', ['paydunya', 'paytech'])->middleware('throttle:60,1')->name('payments.notify');

Route::get('/emails-test', [LocalMailboxController::class, 'index']);
Route::get('/emails-test/{id}', [LocalMailboxController::class, 'show'])->where('id', '[0-9a-z-]+');

// Photos des réclamations : réservées à l'acheteur, au fournisseur et à l'administration
Route::get('/litiges/photos/{message}/{index}', [DisputeController::class, 'photo'])->whereNumber('index')->middleware('auth')->name('disputes.photo');

// Espace acheteur
Route::middleware(['auth', 'role:acheteur'])->group(function () {
    Route::get('/panier', [Buyer\CartController::class, 'index'])->middleware('feature:orders')->name('cart.index');
    Route::post('/panier', [Buyer\CartController::class, 'store'])->middleware('feature:orders')->name('cart.store');
    Route::patch('/panier/{item}', [Buyer\CartController::class, 'update'])->middleware('feature:orders')->name('cart.update');
    Route::delete('/panier/{item}', [Buyer\CartController::class, 'destroy'])->middleware('feature:orders')->name('cart.destroy');

    Route::get('/commande', [Buyer\CheckoutController::class, 'create'])->middleware('feature:orders')->name('checkout.create');
    Route::post('/commande', [Buyer\CheckoutController::class, 'store'])->middleware('feature:orders')->name('checkout.store');

    Route::get('/demandes-de-devis', [Buyer\QuoteRequestController::class, 'index'])->middleware('feature:quotes')->name('quotes.index');
    Route::get('/demandes-de-devis/nouvelle', [Buyer\QuoteRequestController::class, 'create'])->middleware('feature:quotes')->name('quotes.create');
    Route::post('/demandes-de-devis', [Buyer\QuoteRequestController::class, 'store'])->middleware('feature:quotes')->name('quotes.store');
    Route::get('/demandes-de-devis/{quoteRequest}', [Buyer\QuoteRequestController::class, 'show'])->middleware('feature:quotes')->name('quotes.show');
    Route::post('/demandes-de-devis/{quoteRequest}/devis/{quote}/accepter', [Buyer\QuoteRequestController::class, 'accept'])->middleware('feature:quotes')->name('quotes.accept');
    Route::post('/demandes-de-devis/{quoteRequest}/fermer', [Buyer\QuoteRequestController::class, 'close'])->middleware('feature:quotes')->name('quotes.close');

    Route::get('/messages', [MessageController::class, 'index'])->middleware('feature:messaging')->name('messages.index');
    Route::get('/messages/{shop:slug}', [MessageController::class, 'showForBuyer'])->middleware('feature:messaging')->name('messages.show');
    Route::post('/messages/{shop:slug}', [MessageController::class, 'storeForBuyer'])->middleware('feature:messaging')->middleware('throttle:30,1')->name('messages.store');

    Route::get('/mes-commandes', [Buyer\OrderController::class, 'index'])->name('orders.index');
    Route::get('/mes-commandes/{order}', [Buyer\OrderController::class, 'show'])->name('orders.show');
    Route::post('/mes-commandes/{order}/recue', [Buyer\ReviewController::class, 'received'])->name('orders.received');
    Route::get('/mes-commandes/{order}/reclamation', [DisputeController::class, 'create'])->name('disputes.create');
    Route::post('/mes-commandes/{order}/reclamation', [DisputeController::class, 'store'])->name('disputes.store');
    Route::get('/reclamations', [DisputeController::class, 'index'])->name('disputes.index');
    Route::get('/reclamations/{dispute}', [DisputeController::class, 'show'])->name('disputes.show');
    Route::post('/reclamations/{dispute}/messages', [DisputeController::class, 'message'])->middleware('throttle:30,1')->name('disputes.message');
    Route::post('/reclamations/{dispute}/retirer', [DisputeController::class, 'withdraw'])->name('disputes.withdraw');
    Route::post('/mes-commandes/{order}/payer', [PaymentController::class, 'pay'])->middleware('throttle:10,1')->name('orders.pay');
    Route::get('/paiement/{payment}/retour', [PaymentController::class, 'back'])->name('payments.return');
    Route::get('/paiement/{payment}/simulateur', [PaymentController::class, 'simulator'])->name('payments.simulator');
    Route::post('/paiement/{payment}/simulateur', [PaymentController::class, 'simulate']);
    Route::post('/mes-commandes/{order}/avis', [Buyer\ReviewController::class, 'store'])->middleware('feature:reviews')->name('orders.review');
});

// Espace fournisseur
Route::middleware(['auth', 'role:fournisseur'])->prefix('fournisseur')->name('supplier.')->group(function () {
    Route::get('/', Supplier\DashboardController::class)->name('dashboard');
    Route::resource('produits', Supplier\ProductController::class)
        ->except('show')
        ->parameters(['produits' => 'offer'])
        ->names('products');
    Route::get('/demandes-de-devis', [Supplier\QuoteRequestController::class, 'index'])->middleware('feature:quotes')->name('quotes.index');
    Route::get('/demandes-de-devis/{quoteRequest}', [Supplier\QuoteRequestController::class, 'show'])->middleware('feature:quotes')->name('quotes.show');
    Route::post('/demandes-de-devis/{quoteRequest}/devis', [Supplier\QuoteRequestController::class, 'respond'])->middleware('feature:quotes')->name('quotes.respond');
    Route::get('/messages', [MessageController::class, 'index'])->middleware('feature:messaging')->name('messages.index');
    Route::get('/messages/{buyer}', [MessageController::class, 'showForSupplier'])->middleware('feature:messaging')->name('messages.show');
    Route::post('/messages/{buyer}', [MessageController::class, 'storeForSupplier'])->middleware('feature:messaging')->middleware('throttle:30,1')->name('messages.store');
    Route::get('/reclamations', [DisputeController::class, 'index'])->name('disputes.index');
    Route::get('/reclamations/{dispute}', [DisputeController::class, 'show'])->name('disputes.show');
    Route::post('/reclamations/{dispute}/messages', [DisputeController::class, 'message'])->middleware('throttle:30,1')->name('disputes.message');
    Route::get('/avis', [Supplier\ReviewController::class, 'index'])->middleware('feature:reviews')->name('reviews.index');
    Route::post('/avis/{review}/reponse', [Supplier\ReviewController::class, 'reply'])->middleware('feature:reviews')->name('reviews.reply');
    Route::get('/commandes', [Supplier\OrderController::class, 'index'])->name('orders.index');
    Route::get('/commandes/{order}', [Supplier\OrderController::class, 'show'])->name('orders.show');
    Route::patch('/commandes/{order}', [Supplier\OrderController::class, 'update'])->name('orders.update');
    Route::get('/boutique', [Supplier\ShopController::class, 'edit'])->name('shop.edit');
    Route::post('/boutique', [Supplier\ShopController::class, 'update'])->middleware('throttle:20,1')->name('shop.update');
    Route::get('/reversements', [Supplier\PayoutController::class, 'index'])->name('payouts.index');
    Route::put('/reversements/compte', [Supplier\PayoutController::class, 'updateAccount'])->middleware('throttle:10,1')->name('payouts.account');
});

// Espace administration
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/fournisseurs', [Admin\SupplierController::class, 'index'])->name('suppliers.index');
    Route::patch('/fournisseurs/{shop}', [Admin\SupplierController::class, 'update'])->name('suppliers.update');
    Route::get('/produits', [Admin\ProductController::class, 'index'])->name('products.index');
    Route::patch('/produits/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::get('/produits/{product}/modifier', [Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::put('/produits/{product}/fiche', [Admin\ProductController::class, 'updateSheet'])->name('products.sheet');
    Route::put('/offres/{offer}', [Admin\ProductController::class, 'updateOffer'])->name('offers.update');
    Route::get('/commandes', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/commandes/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('/commandes/{order}', [Admin\OrderController::class, 'update'])->middleware('throttle:30,1')->name('orders.update');
    Route::post('/commandes/{order}/encaissement', [Admin\OrderController::class, 'collectCash'])->middleware('throttle:30,1')->name('orders.cash');
    Route::post('/commandes/{order}/notes', [Admin\OrderController::class, 'note'])->middleware('throttle:30,1')->name('orders.note');
    Route::get('/reversements', [Admin\PayoutController::class, 'index'])->name('payouts.index');
    Route::post('/reversements', [Admin\PayoutController::class, 'store'])->middleware('throttle:30,1')->name('payouts.store');
    Route::get('/reclamations', [Admin\DisputeController::class, 'index'])->name('disputes.index');
    Route::get('/reclamations/{dispute}', [Admin\DisputeController::class, 'show'])->name('disputes.show');
    Route::post('/reclamations/{dispute}/messages', [DisputeController::class, 'message'])->name('disputes.message');
    Route::post('/reclamations/{dispute}/decision', [Admin\DisputeController::class, 'decide'])->name('disputes.decide');
    Route::post('/reclamations/{dispute}/rembourse', [Admin\DisputeController::class, 'refunded'])->name('disputes.refunded');
    Route::get('/avis', [Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/avis/{review}', [Admin\ReviewController::class, 'update'])->name('reviews.update');
    Route::get('/utilisateurs', [Admin\UserController::class, 'index'])->name('users.index');
    Route::patch('/utilisateurs/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::patch('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::middleware('super-admin')->group(function () {
        // Centre de contrôle
        Route::get('/controle', [Admin\ControlCenterController::class, 'index'])->name('control');
        Route::put('/controle', [Admin\ControlCenterController::class, 'update'])->middleware('throttle:10,1');
        Route::get('/statistiques', [Admin\StatsController::class, 'index'])->name('stats');
        Route::get('/referencement', [Admin\SeoSettingController::class, 'edit'])->name('seo');
        Route::put('/referencement', [Admin\SeoSettingController::class, 'update'])->middleware('throttle:10,1');
        Route::get('/journal', [Admin\JournalController::class, 'index'])->name('journal');
        Route::post('/utilisateurs', [Admin\UserController::class, 'store'])->middleware('throttle:10,1')->name('users.store');
        Route::post('/utilisateurs/{user}/lien', [Admin\UserController::class, 'link'])->middleware('throttle:10,1')->name('users.link');
        Route::patch('/fournisseurs/{shop}/officielle', [Admin\SupplierController::class, 'official'])->name('suppliers.official');
        Route::get('/parametres/paiement', [Admin\PaymentSettingController::class, 'edit'])->name('settings.payment');
        Route::put('/parametres/paiement', [Admin\PaymentSettingController::class, 'update'])->middleware('throttle:10,1');
        Route::get('/parametres/messages', [Admin\MessagingSettingController::class, 'edit'])->name('settings.messages');
        Route::put('/parametres/messages', [Admin\MessagingSettingController::class, 'update'])->middleware('throttle:10,1');
        Route::post('/parametres/messages/essai', [Admin\MessagingSettingController::class, 'test'])->middleware('throttle:5,1')->name('settings.messages.test');
        Route::get('/parametres/site', [Admin\SiteSettingController::class, 'edit'])->name('settings.site');
        Route::put('/parametres/site', [Admin\SiteSettingController::class, 'update'])->middleware('throttle:10,1');
        Route::put('/parametres/site/e-mails', [Admin\SiteSettingController::class, 'mail'])->middleware('throttle:10,1')->name('settings.mail');
        Route::put('/parametres/site/google', [Admin\SiteSettingController::class, 'google'])->middleware('throttle:10,1')->name('settings.google');
        Route::post('/parametres/site/e-mails/essai', [Admin\SiteSettingController::class, 'testMail'])->middleware('throttle:5,1')->name('settings.mail.test');
        Route::post('/parametres/equipe', [Admin\TeamController::class, 'store'])->middleware('throttle:10,1')->name('team.store');
        Route::patch('/parametres/equipe/{member}', [Admin\TeamController::class, 'update'])->middleware('throttle:10,1')->name('team.update');
        Route::get('/parametres/serveur', [Admin\ServerController::class, 'show'])->name('settings.server');
        Route::post('/parametres/serveur/relancer', [Admin\ServerController::class, 'restartWorkers'])->middleware('throttle:5,1')->name('settings.server.restart');
        Route::post('/parametres/serveur/renvoyer', [Admin\ServerController::class, 'retryFailed'])->middleware('throttle:5,1')->name('settings.server.retry');
    });
});
