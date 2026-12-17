<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CandidatFormationReviewController;
use App\Http\Controllers\Admin\PrintController;
use App\Http\Controllers\FrontAuthController ;
use App\Livewire\Front\Dashboard\Dashboard;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ActualiteController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\ResourcesController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SitemapController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/personnel', function () {
    return redirect()->route('admin.dashboard');
});

Route::get('/candidat', function () {
    return redirect()->route('user.dashboard');
});


Route::get('/__editor-harness', \App\Livewire\EditorHarness::class);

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

        Route::get('/dashboard', \App\Livewire\Admin\Dashboard::class)->name('dashboard');
        Route::post('/address/create', [\App\Http\Controllers\Admin\DashboardController::class, 'createAddress'])->name('address.create');
        Route::post('/address/delete/{id}', [\App\Http\Controllers\Admin\DashboardController::class, 'DeleteAddess'])->name('address.delete');
        Route::get('/projects/{id}', \App\Livewire\Admin\Projects\ProjectsDetail::class)->name('projects.show')->where('id', '[0-9]+');
        Route::get('/projects/{id}/export-pdf', [\App\Http\Controllers\Admin\CandidatExportController::class, 'exportProject'])->name('projects.export.pdf')->where('id', '[0-9]+')->middleware('module:programe');
        


        // Redirect old admin top-level paths to new console-prefixed paths
        Route::permanentRedirect('users', 'console/users');
        Route::permanentRedirect('roles', 'console/roles');
        Route::permanentRedirect('addresses', 'console/addresses');
        Route::permanentRedirect('formulaires', 'console/formulaires');



        Route::get('/console/users', \App\Livewire\Admin\User\UserManagement::class)->name('users.index')->middleware('module:users');
        Route::get('/candidats/{id}', \App\Livewire\Admin\Candidat\ShowCandidat::class)->name('candidats.show')->middleware('module:candidats');
        Route::get('/candidats/{id}/edit', \App\Livewire\Admin\Candidat\EditCandidat::class)->name('candidats.edit')->middleware('module:candidats:edit');
        Route::get('/candidats/{id}/print/fiche_inscription', [PrintController::class, 'fiche_inscription'])->name('candidats.print.fiche_inscription')->middleware('module:candidats:print');
        Route::post('/candidats/{id}/formation-review', [CandidatFormationReviewController::class, 'start'])->name('candidats.formation-review')->middleware('module:candidats:validate');
        Route::get('/candidats/{id}/project/{projectId}/print/avis_formation', [PrintController::class, 'avisformation'])->name('project.print.avis_formation')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/fiche_inscription', [PrintController::class, 'projectFicheInscription'])->name('project.print.fiche')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/agreement', [PrintController::class, 'projectAgreement'])->name('project.print.agreement')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/evaluation', [PrintController::class, 'projectEvaluation'])->name('project.print.evaluation')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/review', [PrintController::class, 'projectReview'])->name('project.print.review')->middleware('module:candidats:print');
        Route::get('/candidats/{id}/project/{projectId}/print/folder', [PrintController::class, 'printFolder'])->name('project.print.folder')->middleware('module:candidats:print');
        Route::get('/formulaire/submission/{id}/print', [PrintController::class, 'printFormulaire'])->name('formulaire.print.submission')->middleware('module:candidats:print');
        Route::get('/console/users/create', \App\Livewire\Admin\Admin\CreateAdmin::class)->name('users.create')->middleware('module:users:add');
        Route::get('/console/users/{id}', \App\Livewire\Admin\Admin\ShowAdmin::class)->name('users.show')->middleware('module:users');
        Route::get('/console/users/{id}/edit', \App\Livewire\Admin\Admin\EditAdmin::class)->name('users.edit')->middleware('module:users:edit');
        Route::get('/console/users/{id}/roles', \App\Livewire\Admin\User\UserRoleAssignment::class)->name('users.roles')->middleware('module:users:assign');
        Route::get('/console/addresses', \App\Livewire\Admin\Address\AddressManager::class)->name('addresses.index')->middleware('module:addresses');
        Route::get('/activity-logs', \App\Livewire\Admin\Logs\ActivityLogs::class)->name('activity.logs')->middleware('module:activity_logs');
        Route::get('/dev-tools', \App\Livewire\Admin\Tools\DevTools::class)->name('dev.tools')->middleware('module:dev_tools');
        Route::get('/rh', \App\Livewire\Admin\Rh\RhManagement::class)->name('rh.index')->middleware('module:rh');
        Route::get('/rh/create', \App\Livewire\Admin\Rh\RhCreate::class)->name('rh.create')->middleware('module:rh:add');
        Route::get('/rh/{id}/edit', \App\Livewire\Admin\Rh\RhEdit::class)->name('rh.edit')->middleware('module:rh:edit');
        Route::get('/rh/{id}', \App\Livewire\Admin\Rh\RhShow::class)->name('rh.show')->middleware('module:rh');
        Route::get('/rh/{id}/print/attestation', [PrintController::class, 'rhAttestation'])->name('rh.print.attestation')->middleware('module:rh:print');
        Route::get('/rh/{id}/print/fiche', [PrintController::class, 'rhFiche'])->name('rh.print.fiche')->middleware('module:rh:print');
        Route::get('/rh/print/list', [PrintController::class, 'rhList'])->name('rh.print.list')->middleware('module:rh:print');

        // Finance Module
        Route::get('/finance', \App\Livewire\Admin\Finance\FinanceDashboard::class)->name('finance.index')->middleware('module:finance');
        Route::get('/finance/transaction/create', \App\Livewire\Admin\Finance\TransactionCreate::class)->name('finance.create')->middleware('module:finance:add');
        Route::get('/finance/transaction/{id}/edit', \App\Livewire\Admin\Finance\TransactionEdit::class)->name('finance.edit')->middleware('module:finance:edit');
        Route::get('/finance/transaction/{id}', \App\Livewire\Admin\Finance\TransactionShow::class)->name('finance.show')->middleware('module:finance');
        Route::get('/finance/charge/create', \App\Livewire\Admin\Finance\ChargeCreate::class)->name('finance.charges.create')->middleware('module:finance:add');
        Route::get('/finance/transaction/{id}/print', [PrintController::class, 'financeTransaction'])->name('finance.print')->middleware('module:finance:print');
        Route::get('/finance/report', [PrintController::class, 'financeReport'])->name('finance.report')->middleware('module:finance:print');

        // Material Module
        Route::get('/material', \App\Livewire\Admin\Material\MaterialDashboard::class)->name('material.index')->middleware('module:material');
        Route::get('/material/create', \App\Livewire\Admin\Material\MaterialCreate::class)->name('material.create')->middleware('module:material:add');
        Route::get('/material/{id}/edit', \App\Livewire\Admin\Material\MaterialEdit::class)->name('material.edit')->middleware('module:material:edit');
        Route::get('/material/{id}', \App\Livewire\Admin\Material\MaterialShow::class)->name('material.show')->middleware('module:material');
        Route::get('/material/{id}/print/fiche', [PrintController::class, 'materialFiche'])->name('material.print.fiche')->middleware('module:material:print');
        Route::get('/material/print/inventory', [PrintController::class, 'materialInventory'])->name('material.print.inventory')->middleware('module:material:print');
        Route::get('/console/roles', \App\Livewire\Admin\Roles\RoleManagement::class)->name('roles.index')->middleware('module:gestion_roles');
        Route::get('/console/roles/create', \App\Livewire\Admin\Roles\RoleForm::class)->name('roles.create')->middleware('module:gestion_roles:add');
        Route::get('/console/roles/{id}/edit', \App\Livewire\Admin\Roles\RoleForm::class)->name('roles.edit')->middleware('module:gestion_roles:edit');
        Route::get('/console/developer-notes', \App\Livewire\Admin\DeveloperNotes\DeveloperNoteManager::class)->name('developer-notes.index')->middleware('module:developer_notes');
        // Centralized parameters console + audit center
        Route::get('/console/params', \App\Livewire\Admin\Settings\ParamsManager::class)->name('params.index')->middleware('module:system_params');
        Route::get('/console/params/export', [\App\Http\Controllers\Admin\ParamsController::class, 'export'])->name('params.export')->middleware('module:system_params:export');
        Route::get('/console/audit-logs', \App\Livewire\Admin\Logs\AuditCenter::class)->name('audit.index')->middleware('module:activity_logs');
        Route::get('/my-submissions', \App\Livewire\Admin\Submissions\MyAssignedSubmissions::class)->name('my.submissions')->middleware('module:my_submissions');
        Route::get('/all-submissions', \App\Livewire\Admin\Submissions\AllSubmissions::class)->name('all.submissions')->middleware('module:all_submissions');
        Route::get('/candidats-engages', \App\Livewire\Admin\Submissions\EngagedCandidates::class)->name('candidats.engages')->middleware('module:all_submissions');
        Route::get('/console/association-parameters', \App\Livewire\Admin\Settings\AssociationParameters::class)->name('association.parameters')->middleware('module:association_parameters');
        
        
        // media
        Route::get('/media/website-analytics', \App\Livewire\Admin\Statistics\WebsiteAnalytics::class)->name('website.analytics')->middleware('module:statistics');
        Route::get('/media/article', \App\Livewire\Admin\Article\ArticleManagement::class)->name('article.index')->middleware('module:article');
        Route::get('/media/article/{id}', \App\Livewire\Admin\Article\ArticleForm::class)->name('article.form')->middleware('module:article');
        Route::get('/media/actualite', \App\Livewire\Admin\Actualite\ActualiteManagement::class)->name('actualite.index')->middleware('module:actualite');
        Route::get('/media/actualite/{id}', \App\Livewire\Admin\Actualite\ActualiteForm::class)->name('actualite.form')->middleware('module:actualite');
        Route::get('/media/clc', \App\Livewire\Admin\Content\ClcManagement::class)->name('clc.index')->middleware('module:clc');
        Route::get('/media/clc/{id}', \App\Livewire\Admin\Content\ClcForm::class)->name('clc.form')->middleware('module:clc');
        Route::get('/media/zettat', \App\Livewire\Admin\Content\ZettatManagement::class)->name('zettat.index')->middleware('module:zettat');
        Route::get('/media/zettat/{id}', \App\Livewire\Admin\Content\ZettatForm::class)->name('zettat.form')->middleware('module:zettat');
        Route::get('/media/publication', \App\Livewire\Admin\Publication\PublicationManagement::class)->name('publication.index')->middleware('module:publication');
        Route::get('/media/publication/{id}', \App\Livewire\Admin\Publication\PublicationForm::class)->name('publication.form')->middleware('module:publication');
        Route::get('/media/newsletters', \App\Livewire\Admin\Newsletter\NewsletterManagement::class)->name('newsletters.index')->middleware('module:blog');
        Route::get('/media/contact', \App\Livewire\Admin\Contact\ContactManagement::class)->name('contact.index')->middleware('module:contact');
        Route::get('/media', \App\Livewire\Admin\Media\MediaManagement::class)->name('media.index')->middleware('module:media');
        Route::get('/media/project', \App\Livewire\Admin\Project\ProjectManagement::class)->name('project.index')->middleware('module:project');
        Route::get('/media/project/{id}', \App\Livewire\Admin\Project\ProjectForm::class)->name('project.form')->middleware('module:project');
        Route::get('/media/apropos', \App\Livewire\Admin\Apropos\Apropos::class)->name('apropos.index')->middleware('module:apropos');
        
        Route::get('/console/history-audit', \App\Livewire\Admin\Submissions\HistoryAudit::class)->name('history.audit')->middleware('module:history_audit');
        Route::get('/console/support-tickets', \App\Livewire\Admin\Support\SupportTickets::class)->name('support.tickets')->middleware('module:support');

        // Chat
        Route::get('/console/chat', \App\Livewire\Admin\Chat\ChatList::class)->name('chat.list')->middleware('module:chat');
        Route::get('/console/chat/{candidatId}', \App\Livewire\Admin\Chat\ChatConversation::class)->name('chat.conversation')->middleware('module:chat');
        Route::get('/console/broadcast', \App\Livewire\Admin\Chat\BroadcastMessage::class)->name('chat.broadcast')->middleware('module:chat');

        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        
        
        Route::get('/projects', App\Livewire\Admin\Projects\ProjectsList::class)->name('programe')->middleware('module:programe');
        Route::get('/projects/create', App\Livewire\Admin\Projects\ProjectsCreate::class)->name('programe.create')->middleware('module:programe:add');
        Route::get('/projects/edit/{id}', App\Livewire\Admin\Projects\ProjectsCreate::class)->name('programe.edit')->middleware('module:programe:edit');
        Route::get('/projects/submissions/{id}', App\Livewire\Admin\Projects\ProjectsSubmissions::class)->name('project.submissions')->middleware('module:programmes');
        Route::get('/projects/candidat/{id}/submissions/{projectId?}', \App\Livewire\Admin\Candidat\CandidatSubmissions::class)->name('candidat.submissions')->middleware('module:programmes');
        Route::get('/projects/candidat/{id}/project/{projectId}/evaluation', \App\Livewire\Admin\Candidat\CandidatEvaluationCreate::class)->name('candidat.evaluation.create')->middleware('module:programmes:add');
        Route::get('/projects/candidat/{candidatId}/submission/{id}/export-pdf', [\App\Http\Controllers\Admin\CandidatExportController::class, 'exportSingle'])->name('candidat.submission.export')->middleware('module:candidats:export');
        Route::get('/projects/candidat/{id}/export-all-pdf', [\App\Http\Controllers\Admin\CandidatExportController::class, 'exportAll'])->name('candidat.export-all')->middleware('module:candidats:export');
       
        Route::get('/uploads/{path}/download', function ($path) {
            if (!Auth::guard('web')->check() && !Auth::guard('candidat')->check()) {
                abort(403);
            }

            $filePath = base_path('uploads/' . $path);

            if (!file_exists($filePath)) {
                abort(404);
            }

            return response()->download($filePath, basename($filePath));
        })->where('path', '.*')->name('uploads.download');
        

        // Dynamic Form Builder (Referential)
        Route::get('/console/formulaires', \App\Livewire\Admin\Formulaire\FormulaireList::class)->name('formulaires.index')->middleware('module:formulaires');
        Route::get('/console/formulaires/create', \App\Livewire\Admin\Formulaire\FormulaireBuilder::class)->name('formulaires.create')->middleware('module:formulaires:add');
        Route::get('/console/formulaires/{id}/edit', \App\Livewire\Admin\Formulaire\FormulaireBuilder::class)->name('formulaires.edit')->middleware('module:formulaires:edit');
        Route::get('/console/formulaires/submissions/{id}', \App\Livewire\Admin\Formulaire\FormulaireSubmissionDetail::class)->name('formulaires.submission.detail')->middleware('module:formulaires');

    });
});

// User Authentication Routes
Route::prefix('user')->name('user.')->group(function () {
    Route::get('/login', [FrontAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [FrontAuthController::class, 'login'])->name('login.post');
    Route::get('/register', [FrontAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [FrontAuthController::class, 'register'])->name('register.post');

    // Password Reset
    Route::get('/password/forgot',          [FrontAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/password/forgot',         [FrontAuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/password/reset/{token}',   [FrontAuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/password/reset',          [FrontAuthController::class, 'resetPassword'])->name('password.update');

    Route::post('/logout', [FrontAuthController::class, 'logout'])->name('logout');

    // Protected User Dashboard Routes
    Route::middleware('candidat')->group(function () {
        Route::get('/keep-alive', function () {
            return response()->json(['ok' => true, 'time' => now()->toDateTimeString()]);
        })->name('keep-alive');

        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/settings', \App\Livewire\Front\Dashboard\Settings::class)->name('settings');
        Route::get('/support', \App\Livewire\Front\Dashboard\Support::class)->name('support');
        Route::get('/chat', \App\Livewire\Front\Dashboard\Chat::class)->name('chat');
        Route::get('/f/{slug}', \App\Livewire\Front\DynamicFormWizard::class)->name('dynamic_form')->middleware('profile.complete');
        // Project Routes
        Route::get('/projects', \App\Livewire\Front\Programe\ProjectList::class)->name('projects.list')->middleware('profile.complete');
        Route::get('/submissions', \App\Livewire\Front\Programe\SubmissionList::class)->name('submissions.list')->middleware('profile.complete');
        Route::get('/projects/{id}/conditions', \App\Livewire\Front\Programe\ProjectConditionAgreement::class)->name('project.conditions')->middleware('profile.complete');
        Route::get('/projects/{id}', \App\Livewire\Front\Programe\ProjectDetail::class)->name('project.detail')->middleware('profile.complete');
        Route::get('/projects/{id}/review', \App\Livewire\Front\Programe\ProjectFormationReview::class)->name('project.review')->middleware('profile.complete');
        Route::get('/projects/{projectId}/formulaire/{formulaireSlug}/{order}', \App\Livewire\Front\Programe\ProjectFormulaireView::class)->name('project.formulaire')->middleware('profile.complete');
        Route::get('/blog', \App\Livewire\Front\Blog\BlogList::class)->name('blog');
        Route::get('/blog/{slug}', \App\Livewire\Front\Blog\BlogShow::class)->name('blog.show');
            Route::get('/broadcasts', \App\Livewire\Front\Dashboard\BroadcastHistory::class)->name('broadcasts.history');
    });





    
    Route::get('/email/verify', function () {
        if (!Auth::guard('candidat')->check()) {
            return redirect()->route('user.login');
        }
        if (Auth::guard('candidat')->user()->hasVerifiedEmail()) {
            return redirect()->route('user.dashboard');
        }
        return view('livewire.candidat.auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (Request $request, $id, $hash) {
        $candidat = \App\Models\Candidat::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($candidat->getEmailForVerification()))) {
            abort(403);
        }

        if (!$candidat->hasVerifiedEmail()) {
            $candidat->markEmailAsVerified();
        }

        if (!Auth::guard('candidat')->check()) {
            Auth::guard('candidat')->login($candidat);
        }

        return redirect()->route('user.dashboard')->with('verified', true);
    })->middleware('signed')->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        if (!Auth::guard('candidat')->check()) {
            return redirect()->route('user.login');
        }
        try {
            Auth::guard('candidat')->user()->sendEmailVerificationNotification();
            return back()->with('message', 'Verification link sent!');
        } catch (\Exception $e) {
            return back()->withErrors(['email' => 'Failed to send email: ' . $e->getMessage()]);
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
    if (!Auth::guard('web')->check() && !Auth::guard('candidat')->check()) {
        abort(403);
    }

    $filePath = base_path('uploads/' . $path);

    if (!file_exists($filePath)) {
        abort(404);
    }

    return response()->download($filePath, basename($filePath));
})->where('path', '.*')->name('uploads.download');

Route::get('/uploads/{path}', function ($path) {
    $filePath = base_path('uploads/' . $path);

    if (!file_exists($filePath)) {
        abort(404);
    }

    return response()->file($filePath);
})->where('path', '.*')->name('uploads.show');