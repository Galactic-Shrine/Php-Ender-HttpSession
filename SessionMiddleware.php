<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Bridge\HttpSession;

use GalacticShrine\Ender\HttpFoundation\Cookie;
use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;
use GalacticShrine\Ender\HttpKernel\MiddlewareInterface;
use GalacticShrine\Ender\HttpKernel\RequestHandlerInterface;
use GalacticShrine\Ender\Session\Exception\SessionConflictException;
use GalacticShrine\Ender\Session\Session;
use GalacticShrine\Ender\Session\SessionManager;
use GalacticShrine\Translation\Contracts\TranslatorInterface;
use Throwable;

/** Add before authentication/CSRF middlewares, for browser endpoints only. */
final readonly class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private SessionManager $Sessions,
        private string $CookieName = '__Host-ender_session',
        private bool $Secure = true,
        private string $SameSite = 'Lax',
        private int $CookieLifetime = 1800,
        private ?TranslatorInterface $Translator = null,
        private string $Locale = 'en',
    ) {
        new Cookie($CookieName, 'test', '/', $CookieLifetime, $Secure, true, $SameSite);
    }

    public function Process(Request $Request, RequestHandlerInterface $Handler): Response
    {
        $Session = $this->Sessions->Start($Request->Cookie($this->CookieName));
        try {
            $Response = $Handler->Handle($Request->WithAttribute(Session::class, $Session));
        } catch (Throwable $Error) {
            // Save one-time CSRF token consumption, but preserve the original application error.
            try { $this->Sessions->Save($Session); }
            catch (SessionConflictException) {}
            throw $Error;
        }
        $RefreshCookie = $Session->IsNew() || $Session->IsDirty();
        try { $this->Sessions->Save($Session); }
        catch (SessionConflictException $Error) {
            return (new Response($Error->GetTranslatableMessage()->Render($this->Translator, $this->Locale),
                409, ['content-type' => 'text/plain; charset=UTF-8', 'cache-control' => 'no-store']))
                ->WithCookie(new Cookie($this->CookieName, '', '/', 0, $this->Secure, true, $this->SameSite));
        }
        if (!$RefreshCookie) { return $Response; }
        return $Response->WithCookie(new Cookie($this->CookieName, $Session->Id(),
            '/', $this->CookieLifetime, $this->Secure, true, $this->SameSite));
    }
}
