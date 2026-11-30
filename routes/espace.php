<?php
declare(strict_types=1);

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\Router;
use App\Modules\Auth\LoginThrottle;
use App\Modules\Social\SocialMemberView;
use App\Modules\Espace\AccountController;
use App\Modules\Espace\EspaceController;
use App\Modules\Espace\LoginController;
use App\Modules\Espace\MemberMessages;
use App\Modules\Espace\CorrectionService;

/**
 * Espace adhérent : chargé entre routes/admin.php et routes/web.php (avant l'attrape-tout public, qui exclut /espace).
 * Session et jeton propres (member_session, member_csrf) ; aucune route n'accepte une session d'administration.
 * Toute route protégée porte $requireMember ; les écritures métier aussi $requireMemberWrite.
 *
 * @param array<string,mixed> $deps services de app/kernel.php
 */
return static function (Router $r, array $deps): void {
    ['view' => $view, 'db' => $db, 'audit' => $audit, 'clock' => $clock, 'member_csrf' => $csrf, 'member_auth' => $auth, 'require_member' => $requireMember,
        'member_session' => $session, 'member_accounts' => $accounts] = $deps;
    $login = static fn (): LoginController => new LoginController($view, $csrf, $db(), $auth(), $audit(), new LoginThrottle($db()), Closure::fromCallable($clock));

    $r->get('/espace/connexion', static fn (Request $q): Response => $login()->show($q));
    $r->post('/espace/connexion', static fn (Request $q): Response => $login()->login($q));
    $r->post('/espace/deconnexion', static fn (Request $q): Response => $login()->logout($q), [$requireMember]);
    $account = static fn (): AccountController => new AccountController($view, $csrf, $session, $db(), $auth(), $accounts(), Closure::fromCallable($clock));
    // Sans session : activation (code d'activation ou de réinitialisation remis par un gestionnaire), oubli, lien de réinitialisation.
    $r->get('/espace/activer', static fn (Request $q): Response => $account()->activateForm($q));
    $r->post('/espace/activer', static fn (Request $q): Response => $account()->activate($q));
    $r->get('/espace/mot-de-passe-oublie', static fn (Request $q): Response => $account()->forgotForm($q));
    $r->post('/espace/mot-de-passe-oublie', static fn (Request $q): Response => $account()->forgot($q));
    $r->get('/espace/reinitialiser/{token:[a-f0-9]{64}}', static fn (Request $q): Response => $account()->resetForm($q));
    $r->post('/espace/reinitialiser/{token:[a-f0-9]{64}}', static fn (Request $q): Response => $account()->reset($q));
    $r->get('/espace/compte', static fn (Request $q): Response => $account()->account($q), [$requireMember]);
    $r->post('/espace/compte', static fn (Request $q): Response => $account()->changePassword($q), [$requireMember]);
    $write = [$requireMember, $deps['require_member_write']];
    $esp = static fn (): EspaceController => new EspaceController($view, $csrf, $db(), $deps['arrears'](), new SocialMemberView($db()), $deps['member_messages'](), $deps['corrections'](),
        $deps['uploads'](), $session, $deps['member_social']());
    $r->get('/espace', static fn (Request $q): Response => $esp()->home($q), [$requireMember]);
    $r->get('/espace/fiche', static fn (Request $q): Response => $esp()->profile($q), [$requireMember]);
    $r->get('/espace/photo', static fn (Request $q): Response => $esp()->photo($q), [$requireMember]);
    $r->get('/espace/messages', static fn (Request $q): Response => $esp()->messages($q), [$requireMember]);
    $r->get('/espace/cotisations', static fn (Request $q): Response => $esp()->contributions($q), [$requireMember]);
    $r->get('/espace/recus/{number:[A-Za-z0-9-]{1,40}}', static fn (Request $q): Response => $esp()->receipt($q), [$requireMember]);
    $r->get('/espace/carte', static fn (Request $q): Response => $esp()->card($q), [$requireMember]);
    $r->get('/espace/demandes', static fn (Request $q): Response => $esp()->requests($q), [$requireMember]);
    $r->get('/espace/demandes/nouvelle', static fn (Request $q): Response => $esp()->newRequestForm($q), $write);
    $r->post('/espace/demandes/nouvelle', static fn (Request $q): Response => $esp()->newRequest($q), $write);
    $r->post('/espace/demandes/{reference:[A-Za-z0-9-]{1,30}}/pieces', static fn (Request $q): Response => $esp()->addDocuments($q), $write);
    $r->get('/espace/fiche/correction', static fn (Request $q): Response => $esp()->correctionForm($q), $write);
    $r->post('/espace/fiche/correction', static fn (Request $q): Response => $esp()->correctionSubmit($q), $write);
};
