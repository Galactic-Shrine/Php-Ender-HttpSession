# Ender HTTP Session Bridge

Register `SessionMiddleware` **before** login, authentication and CSRF middleware. The request-scoped `Session` is available using `$Request->Attribute(Session::class)`. The default cookie is `__Host-ender_session`, with `Secure`, `HttpOnly`, `SameSite=Lax`, `Path=/`. For HTTP-only local development explicitly choose a non-prefixed cookie name and `Secure: false`; never do this in production. Middleware writes the session after successful handler completion; do not install it on stateless API routes.
