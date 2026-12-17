<?php

use App\Http\Controllers\ActualiteController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CandidatExportController;
use App\Http\Controllers\Admin\CandidatFormationReviewController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ParamsController;
use App\Http\Controllers\Admin\PrintController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\FrontAuthController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ResourcesController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\SitemapController;
use App\Livewire\Admin\Actualite\ActualiteForm;
use App\Livewire\Admin\Actualite\ActualiteManagement;
use App\Livewire\Admin\Address\AddressManager;
use App\Livewire\Admin\Admin\CreateAdmin;
use App\Livewire\Admin\Admin\EditAdmin;
use App\Livewire\Admin\Admin\ShowAdmin;
use App\Livewire\Admin\Profile\MyProfile;
use App\Livewire\Admin\Apropos\Apropos;
use App\Livewire\Admin\Article\ArticleForm;
use App\Livewire\Admin\Article\ArticleManagement;
use App\Livewire\Admin\Candidat\CandidatEvaluationCreate;
use App\Livewire\Admin\Candidat\CandidatSubmissions;
use App\Livewire\Admin\Candidat\CreateCandidat;
use App\Livewire\Admin\Candidat\EditCandidat;
use App\Livewire\Admin\Candidat\ShowCandidat;
use App\Livewire\Admin\Chat\BroadcastMessage;
use App\Livewire\Admin\Chat\ChatConversation;
use App\Livewire\Admin\Chat\ChatList;
use App\Livewire\Admin\Contact\ContactManagement;
use App\Livewire\Admin\Content\ClcForm;
use App\Livewire\Admin\Content\ClcManagement;
use App\Livewire\Admin\Content\ZettatForm;
use App\Livewire\Admin\Content\ZettatManagement;
use App\Livewire\Admin\DeveloperNotes\DeveloperNoteManager;
use App\Livewire\Admin\Finance\ChargeCreate;
use App\Livewire\Admin\Finance\FinanceDashboard;
use App\Livewire\Admin\Finance\TransactionCreate;
use App\Livewire\Admin\Finance\TransactionEdit;
use App\Livewire\Admin\Finance\TransactionShow;
use App\Livewire\Admin\Formulaire\FormulaireBuilder;
use App\Livewire\Admin\Formulaire\FormulaireList;
use App\Livewire\Admin\Formulaire\FormulaireSubmissionDetail;
use App\Livewire\Admin\Logs\ActivityLogs;
use App\Livewire\Admin\Logs\AuditCenter;
use App\Livewire\Admin\Material\MaterialCreate;
use App\Livewire\Admin\Material\MaterialDashboard;
use App\Livewire\Admin\Material\MaterialEdit;
use App\Livewire\Admin\Material\MaterialShow;
use App\Livewire\Admin\Media\MediaManagement;
use App\Livewire\Admin\Newsletter\NewsletterManagement;
use App\Livewire\Admin\Notifications\NotificationCenter;
use App\Livewire\Admin\Notifications\NotificationEmails;
use App\Livewire\Admin\Notifications\NotificationHistory;
use App\Livewire\Admin\Notifications\NotificationSettings;
use App\Livewire\Admin\Project\ProjectForm;
use App\Livewire\Admin\Project\ProjectManagement;
use App\Livewire\Admin\Projects\ProjectsCreate;
use App\Livewire\Admin\Projects\ProjectsDetail;
use App\Livewire\Admin\Projects\ProjectsList;
use App\Livewire\Admin\Projects\ProjectsSubmissions;
use App\Livewire\Admin\Publication\PublicationForm;
use App\Livewire\Admin\Publication\PublicationManagement;
use App\Livewire\Admin\Rh\RhCreate;
use App\Livewire\Admin\Rh\RhEdit;
use App\Livewire\Admin\Rh\RhManagement;
use App\Livewire\Admin\Rh\RhShow;
use App\Livewire\Admin\Roles\RoleForm;
use App\Livewire\Admin\Roles\RoleManagement;
use App\Livewire\Admin\Settings\AssociationParameters;
use App\Livewire\Admin\Settings\ParamsManager;
use App\Livewire\Admin\Statistics\WebsiteAnalytics;
use App\Livewire\Admin\Submissions\AllSubmissions;
use App\Livewire\Admin\Submissions\EngagedCandidates;
use App\Livewire\Admin\Submissions\HistoryAudit;
use App\Livewire\Admin\Submissions\MyAssignedSubmissions;
use App\Livewire\Admin\Support\SupportTickets;
use App\Livewire\Admin\Tools\DevTools;
use App\Livewire\Admin\User\UserManagement;
use App\Livewire\Admin\User\UserRoleAssignment;
use App\Livewire\EditorHarness;
use App\Livewire\Front\Blog\BlogList;
use App\Livewire\Front\Blog\BlogShow;
use App\Livewire\Front\Dashboard\BroadcastHistory;
use App\Livewire\Front\Dashboard\Chat;
use App\Livewire\Front\Dashboard\Dashboard;
use App\Livewire\Front\Dashboard\Settings;
use App\Livewire\Front\Dashboard\Support;
use App\Livewire\Front\DynamicFormWizard;
use App\Livewire\Front\Programe\ProjectConditionAgreement;
use App\Livewire\Front\Programe\ProjectDetail;
use App\Livewire\Front\Programe\ProjectFormationReview;
use App\Livewire\Front\Programe\ProjectFormulaireView;
use App\Livewire\Front\Programe\ProjectList;
use App\Livewire\Front\Programe\SubmissionList;
use App\Models\Candidat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/personnel', function () {
    return redirect()->route('admin.dashboard');
});

Route::get('/candidat', function () {
    return redirect()->route('user.dashboard');
});

Route::get('/__editor-harness', EditorHarness::class);

// Official parameters console (short URL redirecting to the admin console)
Route::redirect('/console/params', '/admin/console/params');

// Public Routes (merged from site_iuhm)
Route::post('locale/{locale}', [LocaleController::class, 'update'])->name('locale.update');

// Search engine discovery.
Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('actualite', [ActualiteController::class, 'index'])->name('actualite.index');
Route::get('actualite/{slug}', [ActualiteController::class, 'show'])->name('actualite.show');
Route::get('clc', [SectionController::class, 'clcIndex'])->name('clc.index');
Route::get('clc/{slug}', [SectionController::class, 'clcShow'])->name('clc.show');
Route::get('zettat', [SectionController::class, 'zettatIndex'])->name('zettat.index');
Route::get('zettat/{slug}', [SectionController::class, 'zettatShow'])->name('zettat.show');
Route::get('services', [ServicesController::class, 'index'])->name('services.index');
Route::get('resources', [ResourcesController::class, 'index'])->name('resources.index');
Route::get('contact', [PageController::class, 'contact'])->name('contact.index');
Route::get('history', [PageController::class, 'history'])->name('history.index');
Route::get('projects', [PageController::class, 'projects'])->name('projects.index');
Route::get('projects/{slug}', [PageController::class, 'projectShow'])->name('projects.show');

// Admin Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::middleware('admin')->group(function () {
        Route::get('/keep-alive', function () {
            return response()->json(['ok' => true, 'time' => now()->toDateTimeString()]);
        })->name('keep-alive');

        Route::get('/dashboard', App\Livewire\Admin\Dashboard::class)->name('dashboard');
        Route::get('/console/profile', MyProfile::class)->name('profile.show');
        Route::post('/address/create', [DashboardController::class, 'createAddress'])->name('address.create');
        Route::post('/address/delete/{id}', [DashboardController::class, 'DeleteAddess'])->name('address.delete');
        Route::get('/projects/{id}', ProjectsDetail::class)->name('projects.show')->where('id', '[0-9]+');
        Route::get('/projects/{id}/export-pdf', [CandidatExportController::class, 'exportProject'])->name('projects.export.pdf')->where('id', '[0-9]+')->middleware('module:programe');

        // Redirect old admin top-level paths to new console-prefixed paths
        Route::permanentRedirect('users', 'console/users');
        Route::permanentRedirect('roles', 'console/roles');
        Route::permanentRedirect('addresses', 'console/addresses');
        Route::permanentRedirect('formulaires', 'console/formulaires');

        Route::get('/console/users', UserManagement::class)->name('users.index')->middleware('module:users');
        Route::get('/candidats/create', CreateCandidat::class)->name('candidats.create')->middleware('module:candidats:edit');
        Route::get('/candidats/{id}', ShowCandidat::class)->name('candidats.show')->middleware('module:candidats');
        Route::get('/candidats/{id}/edit', EditCandidat::class)->name('candidats.edit')->middleware('module:candidats:edit');
        Route::get('/candidats/{id}/print/fiche_inscription', [PrintController::class, 'fiche_inscription'])->name('candidats.print.fiche_inscription')->middleware('module:candidats:print');
        Route::post('/candidats/{id}/formation-review', [CandidatFormationReviewController::class, 'start'])->name('candidats.formation-review')->middleware('module:candidats:validate');
        Route::get('/candidats/{id}/project/{projectId}/print/avis_formation', [PrintController::class, 'avisformation'])->name('project.print.avis_formation')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/fiche_inscription', [PrintController::class, 'projectFicheInscription'])->name('project.print.fiche')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/agreement', [PrintController::class, 'projectAgreement'])->name('project.print.agreement')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/evaluation', [PrintController::class, 'projectEvaluation'])->name('project.print.evaluation')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/review', [PrintController::class, 'projectReview'])->name('project.print.review')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/folder', [PrintController::class, 'printFolder'])->name('project.print.folder')->middleware('module:candidats:print');
        Route::get('/formulaire/submission/{id}/print', [PrintController::class, 'printFormulaire'])->name('formulaire.print.submission')->middleware('module:candidats:print');
        Route::get('/console/users/create', CreateAdmin::class)->name('users.create')->middleware('module:users:add');
        Route::get('/console/users/{id}', ShowAdmin::class)->name('users.show')->middleware('module:users');
        Route::get('/console/users/{id}/edit', EditAdmin::class)->name('users.edit')->middleware('module:users:edit');
        Route::get('/console/users/{id}/roles', UserRoleAssignment::class)->name('users.roles')->middleware('module:users:assign');
        Route::get('/console/addresses', AddressManager::class)->name('addresses.index')->middleware('module:addresses');
        Route::get('/activity-logs', ActivityLogs::class)->name('activity.logs')->middleware('module:activity_logs');
        Route::get('/dev-tools', DevTools::class)->name('dev.tools')->middleware('module:dev_tools');
        Route::get('/rh', RhManagement::class)->name('rh.index')->middleware('module:rh');
        Route::get('/rh/create', RhCreate::class)->name('rh.create')->middleware('module:rh:add');
        Route::get('/rh/{id}/edit', RhEdit::class)->name('rh.edit')->middleware('module:rh:edit');
        Route::get('/rh/{id}', RhShow::class)->name('rh.show')->middleware('module:rh');
        Route::get('/rh/{id}/print/attestation', [PrintController::class, 'rhAttestation'])->name('rh.print.attestation')->middleware('module:rh:print');
        Route::get('/rh/{id}/print/fiche', [PrintController::class, 'rhFiche'])->name('rh.print.fiche')->middleware('module:rh:print');
        Route::get('/rh/print/list', [PrintController::class, 'rhList'])->name('rh.print.list')->middleware('module:rh:print');

        // Finance Module
        Route::get('/finance', FinanceDashboard::class)->name('finance.index')->middleware('module:finance');
        Route::get('/finance/transaction/create', TransactionCreate::class)->name('finance.create')->middleware('module:finance:add');
        Route::get('/finance/transaction/{id}/edit', TransactionEdit::class)->name('finance.edit')->middleware('module:finance:edit');
        Route::get('/finance/transaction/{id}', TransactionShow::class)->name('finance.show')->middleware('module:finance');
        Route::get('/finance/charge/create', ChargeCreate::class)->name('finance.charges.create')->middleware('module:finance:add');
        Route::get('/finance/transaction/{id}/print', [PrintController::class, 'financeTransaction'])->name('finance.print')->middleware('module:finance:print');
        Route::get('/finance/report', [PrintController::class, 'financeReport'])->name('finance.report')->middleware('module:finance:print');

        // Material Module
        Route::get('/material', MaterialDashboard::class)->name('material.index')->middleware('module:material');
        Route::get('/material/create', MaterialCreate::class)->name('material.create')->middleware('module:material:add');
        Route::get('/material/{id}/edit', MaterialEdit::class)->name('material.edit')->middleware('module:material:edit');
        Route::get('/material/{id}', MaterialShow::class)->name('material.show')->middleware('module:material');
        Route::get('/material/{id}/print/fiche', [PrintController::class, 'materialFiche'])->name('material.print.fiche')->middleware('module:material:print');
        Route::get('/material/print/inventory', [PrintController::class, 'materialInventory'])->name('material.print.inventory')->middleware('module:material:print');
        Route::get('/console/roles', RoleManagement::class)->name('roles.index')->middleware('module:gestion_roles');
        Route::get('/console/roles/create', RoleForm::class)->name('roles.create')->middleware('module:gestion_roles:add');
        Route::get('/console/roles/{id}/edit', RoleForm::class)->name('roles.edit')->middleware('module:gestion_roles:edit');
        Route::get('/console/developer-notes', DeveloperNoteManager::class)->name('developer-notes.index')->middleware('module:developer_notes');
        // Platform notifications: centre, preferences, recipient e-mails, history
        Route::get('/console/notifications', NotificationCenter::class)->name('notifications.index')->middleware('module:notifications');
        Route::get('/console/notifications/settings', NotificationSettings::class)->name('notifications.settings')->middleware('module:notifications');
        Route::get('/console/notifications/emails', NotificationEmails::class)->name('notifications.emails')->middleware('module:notifications');
        Route::get('/console/notifications/history', NotificationHistory::class)->name('notifications.history')->middleware('module:notifications');
        // Centralized parameters console + audit center
        Route::get('/console/params', ParamsManager::class)->name('params.index')->middleware('module:system_params');
        Route::get('/console/params/export', [ParamsController::class, 'export'])->name('params.export')->middleware('module:system_params:export');
        Route::get('/console/audit-logs', AuditCenter::class)->name('audit.index')->middleware('module:activity_logs');
        Route::get('/my-submissions', MyAssignedSubmissions::class)->name('my.submissions')->middleware('module:my_submissions');
        Route::get('/all-submissions', AllSubmissions::class)->name('all.submissions')->middleware('module:all_submissions');
        Route::get('/candidats-engages', EngagedCandidates::class)->name('candidats.engages')->middleware('module:all_submissions');
        Route::get('/console/association-parameters', AssociationParameters::class)->name('association.parameters')->middleware('module:association_parameters');

        // media
        Route::get('/media/website-analytics', WebsiteAnalytics::class)->name('website.analytics')->middleware('module:statistics');
        Route::get('/media/article', ArticleManagement::class)->name('article.index')->middleware('module:article');
        Route::get('/media/article/{id}', ArticleForm::class)->name('article.form')->middleware('module:article');
        Route::get('/media/actualite', ActualiteManagement::class)->name('actualite.index')->middleware('module:actualite');
        Route::get('/media/actualite/{id}', ActualiteForm::class)->name('actualite.form')->middleware('module:actualite');
        Route::get('/media/clc', ClcManagement::class)->name('clc.index')->middleware('module:clc');
        Route::get('/media/clc/{id}', ClcForm::class)->name('clc.form')->middleware('module:clc');
        Route::get('/media/zettat', ZettatManagement::class)->name('zettat.index')->middleware('module:zettat');
        Route::get('/media/zettat/{id}', ZettatForm::class)->name('zettat.form')->middleware('module:zettat');
        Route::get('/media/publication', PublicationManagement::class)->name('publication.index')->middleware('module:publication');
        Route::get('/media/publication/{id}', PublicationForm::class)->name('publication.form')->middleware('module:publication');
        Route::get('/media/newsletters', NewsletterManagement::class)->name('newsletters.index')->middleware('module:blog');
        Route::get('/media/contact', ContactManagement::class)->name('contact.index')->middleware('module:contact');
        Route::get('/media', MediaManagement::class)->name('media.index')->middleware('module:media');
        Route::get('/media/project', ProjectManagement::class)->name('project.index')->middleware('module:project');
        Route::get('/media/project/{id}', ProjectForm::class)->name('project.form')->middleware('module:project');
        Route::get('/media/apropos', Apropos::class)->name('apropos.index')->middleware('module:apropos');

        Route::get('/console/history-audit', HistoryAudit::class)->name('history.audit')->middleware('module:history_audit');
        Route::get('/console/support-tickets', SupportTickets::class)->name('support.tickets')->middleware('module:support');

        // Chat
        Route::get('/console/chat', ChatList::class)->name('chat.list')->middleware('module:chat');
        Route::get('/console/chat/{candidatId}', ChatConversation::class)->name('chat.conversation')->middleware('module:chat');
        Route::get('/console/broadcast', BroadcastMessage::class)->name('chat.broadcast')->middleware('module:chat');

        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/projects', ProjectsList::class)->name('programe')->middleware('module:programe');
        Route::get('/projects/create', ProjectsCreate::class)->name('programe.create')->middleware('module:programe:add');
        Route::get('/projects/edit/{id}', ProjectsCreate::class)->name('programe.edit')->middleware('module:programe:edit');
        Route::get('/projects/submissions/{id}', ProjectsSubmissions::class)->name('project.submissions')->middleware('module:programmes');
        Route::get('/projects/candidat/{id}/submissions/{projectId?}', CandidatSubmissions::class)->name('candidat.submissions')->middleware('module:programmes');
        Route::get('/projects/candidat/{id}/project/{projectId}/evaluation', CandidatEvaluationCreate::class)->name('candidat.evaluation.create')->middleware('module:programmes:add');
        Route::get('/projects/candidat/{candidatId}/submission/{id}/export-pdf', [CandidatExportController::class, 'exportSingle'])->name('candidat.submission.export')->middleware('module:candidats:export');
        Route::get('/projects/candidat/{id}/export-all-pdf', [CandidatExportController::class, 'exportAll'])->name('candidat.export-all')->middleware('module:candidats:export');

        Route::get('/uploads/{path}/download', function ($path) {
            if (! Auth::guard('web')->check() && ! Auth::guard('candidat')->check()) {
                abort(403);
            }

            $filePath = base_path('uploads/'.$path);

            if (! file_exists($filePath)) {
                abort(404);
            }

            return response()->download($filePath, basename($filePath));
        })->where('path', '.*')->name('uploads.download');

        // Dynamic Form Builder (Referential)
        Route::get('/console/formulaires', FormulaireList::class)->name('formulaires.index')->middleware('module:formulaires');
        Route::get('/console/formulaires/create', FormulaireBuilder::class)->name('formulaires.create')->middleware('module:formulaires:add');
        Route::get('/console/formulaires/{id}/edit', FormulaireBuilder::class)->name('formulaires.edit')->middleware('module:formulaires:edit');
        Route::get('/console/formulaires/submissions/{id}', FormulaireSubmissionDetail::class)->name('formulaires.submission.detail')->middleware('module:formulaires');

    });
});

// User Authentication Routes
Route::prefix('user')->name('user.')->group(function () {
    Route::get('/login', [FrontAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [FrontAuthController::class, 'login'])->name('login.post');
    Route::get('/register', [FrontAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [FrontAuthController::class, 'register'])->name('register.post');

    // Password Reset
    Route::get('/password/forgot', [FrontAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/password/forgot', [FrontAuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/password/reset/{token}', [FrontAuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/password/reset', [FrontAuthController::class, 'resetPassword'])->name('password.update');

    Route::post('/logout', [FrontAuthController::class, 'logout'])->name('logout');

    // Protected User Dashboard Routes
    Route::middleware('candidat')->group(function () {
        Route::get('/keep-alive', function () {
            return response()->json(['ok' => true, 'time' => now()->toDateTimeString()]);
        })->name('keep-alive');

        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/settings', Settings::class)->name('settings');
        Route::get('/notifications', App\Livewire\Front\Notifications\NotificationCenter::class)->name('notifications');
        Route::get('/support', Support::class)->name('support');
        Route::get('/chat', Chat::class)->name('chat');
        Route::get('/f/{slug}', DynamicFormWizard::class)->name('dynamic_form')->middleware('profile.complete');
        // Project Routes
        Route::get('/projects', ProjectList::class)->name('projects.list')->middleware('profile.complete');
        Route::get('/submissions', SubmissionList::class)->name('submissions.list')->middleware('profile.complete');
        Route::get('/projects/{id}/conditions', ProjectConditionAgreement::class)->name('project.conditions')->middleware('profile.complete');
        Route::get('/projects/{id}', ProjectDetail::class)->name('project.detail')->middleware('profile.complete');
        Route::get('/projects/{id}/review', ProjectFormationReview::class)->name('project.review')->middleware('profile.complete');
        Route::get('/projects/{projectId}/formulaire/{formulaireSlug}/{order}', ProjectFormulaireView::class)->name('project.formulaire')->middleware('profile.complete');
        Route::get('/blog', BlogList::class)->name('blog');
        Route::get('/blog/{slug}', BlogShow::class)->name('blog.show');
        Route::get('/broadcasts', BroadcastHistory::class)->name('broadcasts.history');
    });

    Route::get('/email/verify', function () {
        if (! Auth::guard('candidat')->check()) {
            return redirect()->route('user.login');
        }
        if (Auth::guard('candidat')->user()->hasVerifiedEmail()) {
            return redirect()->route('user.dashboard');
        }

        return view('livewire.candidat.auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (Request $request, $id, $hash) {
        $candidat = Candidat::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($candidat->getEmailForVerification()))) {
            abort(403);
        }

        if (! $candidat->hasVerifiedEmail()) {
            $candidat->markEmailAsVerified();
        }

        if (! Auth::guard('candidat')->check()) {
            Auth::guard('candidat')->login($candidat);
        }

        return redirect()->route('user.dashboard')->with('verified', true);
    })->middleware('signed')->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        if (! Auth::guard('candidat')->check()) {
            return redirect()->route('user.login');
        }
        try {
            Auth::guard('candidat')->user()->sendEmailVerificationNotification();

            return back()->with('message', 'Verification link sent!');
        } catch (Exception $e) {
            return back()->withErrors(['email' => 'Failed to send email: '.$e->getMessage()]);
        }
    })->middleware('throttle:'.config('params.notifications.auth.verification_resend_throttle.value', 6).',1')->name('verification.send');

});

Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'ar', 'fr'])) {
        session(['locale' => $locale]);
        app()->setLocale($locale);
    }

    return back();
})->name('lang.switch');

Route::get('/uploads/{path}/download', function ($path) {
    if (! Auth::guard('web')->check() && ! Auth::guard('candidat')->check()) {
        abort(403);
    }

    $filePath = base_path('uploads/'.$path);

    if (! file_exists($filePath)) {
        abort(404);
    }

    return response()->download($filePath, basename($filePath));
})->where('path', '.*')->name('uploads.download');

Route::get('/uploads/{path}', function ($path) {
    $filePath = base_path('uploads/'.$path);

    if (! file_exists($filePath)) {
        abort(404);
    }

    return response()->file($filePath);
})->where('path', '.*')->name('uploads.show');
