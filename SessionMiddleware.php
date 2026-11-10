<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Bridge\HttpSession;

use GalacticShrine\Ender\HttpFoundation\Cookie;
use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;
use GalacticShrine\Ender\HttpKernel\MiddlewareInterface;
use GalacticShrine\Ender\HttpKernel\RequestHandlerInterface;
use GalacticShrine\Ender\Session\Session;
use GalacticShrine\Ender\Session\SessionManager;

/** Add before authentication/CSRF middlewares, for browser endpoints only. */
final readonly class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private SessionManager $Sessions,
        private string $CookieName = '__Host-ender_session',
        private bool $Secure = true,
        private string $SameSite = 'Lax',
        private int $CookieLifetime = 1800,
    ) {
        new Cookie($CookieName, 'test', '/', $CookieLifetime, $Secure, true, $SameSite);
    }

    public function Process(Request $Request, RequestHandlerInterface $Handler): Response
    {
        $Session = $this->Sessions->Start($Request->Cookie($this->CookieName));
        try {
            $Response = $Handler->Handle($Request->WithAttribute(Session::class, $Session));
        } finally {
            // Preserve rotation and one-time CSRF consumption even if the handler throws.
            $this->Sessions->Save($Session);
        }
        return $Response->WithCookie(new Cookie($this->CookieName, $Session->Id(),
            '/', $this->CookieLifetime, $this->Secure, true, $this->SameSite));
    }
}
