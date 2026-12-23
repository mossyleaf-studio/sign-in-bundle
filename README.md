# Sign-in bundle

Sign-in with the mossyleaf accounts (OpenID Connect), shared by the Symfony apps mossytrunk, website, mossydew and
mossy-meal. It holds the code that does not depend on an app; each app keeps the code that loads its own user.

It needs PHP 8.5 and Symfony 8.1 or later.

## Install it in an app

1. Name the repository in the app's `composer.json`, since the package is not on Packagist:

   ```json
   "repositories": [
       { "type": "vcs", "url": "https://github.com/mossyleaf-studio/sign-in-bundle" }
   ]
   ```

2. Run `composer require mossyleaf-studio/sign-in-bundle:^1.0`.
3. Check that `config/bundles.php` has the line below. Symfony Flex adds it, but removes `declare(strict_types=1);` from
   that file: put it back.

   ```php
   Mossyleaf\SignIn\SignInBundle::class => ['all' => true],
   ```

The services are autowired. The routes `login_check` (`GET /login/check`) and `logout` (`POST /logout`) load with the
app's own `resource: routing.controllers`: there is no routing file to import.

## What the app must provide

- **Environment variables**: `OIDC_CLIENT_ID`, `OIDC_CLIENT_SECRET`, `OIDC_AUTHORIZE_URL`, `OIDC_TOKEN_URL`,
  `OIDC_USERINFO_URL` and `OIDC_LOGOUT_URL`. The accounts server must accept `https://<app>/login/check` as a redirect
  address, and `https://<app>/` as the address to return to after signing out.
- **A firewall named `main`**, with `logout: { path: logout }` and its own authenticator. The bundle listens to the
  logout of that firewall only.
- **Sessions**: the pending sign-ins and the id token are kept there.
- **Translations**, in the default domain: `problem.cross_origin.title` and `problem.cross_origin.detail` (a refused
  request), `login.failed` and `login.expired` (the message keys of the exceptions the authenticator lets through).
- **Its own classes**: the authenticator, the user provider, the handler that turns a `SignIn` into a user, the login page
  and the entry point.

The authenticator handles the `login_check` route in this order:

```php
$verifier = $this->attempts->finish($request->query->getString('state'));
$signIn = $this->accounts->signIn($code, $verifier, $this->singleSignOn->redirectUri());
$user = ($this->signIn)($signIn->command);
$this->session->remember($signIn->idToken);
```

Without the last line, signing out still ends the session on the accounts server, but does not come back to the app.

## What an app may use

| Class | Use |
|---|---|
| `Application\SingleSignOn` | `signInUrl()` for the login page, `signOutUrl()` |
| `Application\SignIn` | the claims of the account, given to the app's handler |
| `Infrastructure\SignInAttempts` | `finish($state)` gives the PKCE verifier, or refuses an unknown state; the five newest pending sign-ins are kept |
| `Infrastructure\AccountsClient` | `signIn($code, $verifier, $redirectUri)` gives an `AccountsSignIn`: the `SignIn` and the id token |
| `Infrastructure\OidcSingleSignOn` | `redirectUri()` |
| `Infrastructure\AccountsSession` | `remember($idToken)` |
| `Presentation\ApiPreload` | `json($urls)`: the answers of the app's API, to embed in a page |

`Presentation\SameOriginGuard` works on its own: it refuses, with a 403, any `POST`, `PUT`, `PATCH` or `DELETE` under
`/api/` or `/beta/api/` that comes from another origin.

These classes, the two routes, the environment variables and the translation keys are what the version number covers.
Everything else can change in any release.

## Change it

Everything runs in Docker, through `make`:

- `make qa` runs every check CI runs, on Symfony 8.1; `make qa SYMFONY=^8.1` runs them on the newest Symfony. CI does both.
- `make test PHPUNIT_ARGS="--filter SameOriginGuard"` runs some of the tests (after `make install`).
- `make cs-fix` applies the coding standard.

Tests come first, and there are no comments in the code. `Presentation` and `Infrastructure` may use `Application`, never
each other (`deptrac.yaml`). `main` only accepts pull requests whose `gate` job is green.

To try a branch in an app before releasing it: `composer require mossyleaf-studio/sign-in-bundle:dev-<branch>`.

## Release a version

1. Choose the number: a fix is `1.0.1`, an addition `1.1.0`, and a change that makes an app edit its code, its
   configuration or its translations `2.0.0`.
2. On an up-to-date `main` whose `gate` is green: `git tag v1.0.1 && git push origin v1.0.1`. Never move a tag once it is
   pushed.
3. In each app: `composer update mossyleaf-studio/sign-in-bundle`, then a pull request with the new `composer.lock`. The
   app's production image contains the version that file names.
