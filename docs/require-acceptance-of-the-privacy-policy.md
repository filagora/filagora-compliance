---
title: Require acceptance of the privacy policy
weight: 30
description: Ask signed-in people to accept the current privacy policy version, with a cheap check you can run on every request.
doc_type: how-to
---

You end up with signed-in people who have not accepted the active privacy policy version being sent to accept it, and with each acceptance recorded.

## Before you start

- `filagora/filagora-compliance` installed, with an active privacy policy version created in the dashboard.
- The setting `enforce_gdpr` switched on. With it off, the acceptance service treats everyone as accepted.

## Steps

1. Check acceptance in a middleware. The active version is cached, so the check is cheap enough for every request:

   ```php
   use Filagora\Compliance\Services\PolicyAcceptance;

   final class RequirePolicyAcceptance
   {
       public function __construct(private readonly PolicyAcceptance $policy) {}

       public function handle(Request $request, Closure $next)
       {
           $user = $request->user();

           if ($user !== null && ! $this->policy->hasAcknowledgedActivePolicy($user)) {
               return redirect()->route('privacy.accept');
           }

           return $next($request);
       }
   }
   ```

   Register it as middleware on the routes that need it, and leave your accept page and sign-out route outside it.

2. Record the acceptance on your accept page:

   ```php
   Route::post('/privacy/accept', function (Request $request, PolicyAcceptance $policy) {
       $policy->accept($request->user(), $request->ip(), $request->userAgent());

       return redirect()->intended();
   })->middleware('auth')->name('privacy.accept');
   ```

   `accept()` records that the person accepted the active version, again if they had before. It returns `null` when there is no active version. Addresses and user agents are stored only as hashes.

3. Build a profile section from one call. `stateFor($user)` gives everything a profile page needs about the person's acceptance. `activePolicyVersion()` is the version they are being asked to accept.

## Check it worked

A signed-in person who has not accepted the active version is redirected to your accept page. After posting to it, `hasAcknowledgedActivePolicy()` returns `true`. Publish a new privacy policy version and it returns `false` again.

## Related

- [Ask for cookie consent](/docs/packages/compliance/ask-for-cookie-consent/)
- [Compliance package reference](/docs/packages/compliance/)
