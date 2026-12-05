---
title: Ask for cookie consent
weight: 20
description: Show your cookie groups, save a signed-in person's choice under the current policy version, and ask again when the policy changes.
doc_type: how-to
---

You end up with a cookie banner of your own that shows the cookie groups you declare, stores each signed-in person's choice, and asks again when the cookie policy changes.

## Before you start

- `filagora/filagora-compliance` installed, with its migrations run or adopted and the plugin registered on your Filament panel.
- Cookie groups and cookies declared in the dashboard.
- The setting `enable_cookie_consent_workflow` switched on. With it off, the consent service does nothing.

The package has no routes, views or JavaScript. The endpoints and the banner are yours, and are a few lines over the services.

## Steps

1. Read what to show:

   ```php
   use Filagora\Compliance\Services\CookieConsent;

   $consent = app(CookieConsent::class);

   $groups = $consent->enabledGroups();
   $record = $consent->forUser($request->user());
   $askAgain = $record === null || $consent->requiresReconsent($record);
   ```

   `enabledGroups()` is the enabled groups and cookies. `forUser()` is the person's stored choice, or `null`. `requiresReconsent()` is `true` when their choice was given under a policy version that is no longer active.

2. Save a choice:

   ```php
   Route::post('/profile/cookie-consent', function (Request $request, CookieConsent $consent) {
       $record = $consent->save(
           $request->user(),
           $request->validate(['groups' => 'array', 'cookies' => 'array']),
           $request->ip(),
           $request->userAgent(),
       );

       return response()->json($record->consent);
   })->middleware('auth');
   ```

   There is one row per person, replaced on each save, under the active policy version. Addresses and user agents are stored only as hashes. The choice is cleaned for you: a required group is always on, a cookie's own choice wins over its group's, and a group is on when any of its cookies is.

3. Ask again when the policy changes. Publishing the page named by the `cookie_policy_page` setting, which is a route beginning with `/` or a page slug, creates a new cookie policy version when `filagora/filagora-cms` is installed. Versions are numbered by day, such as `2026.10.14.1`. Everyone's `requiresReconsent()` then returns `true` until they choose again.

## Check it worked

Save a choice and fetch `forUser()` again: the stored `consent` matches, with the required groups on. Publish a new cookie policy version and `requiresReconsent()` returns `true` for that person.

## Related

- [Require acceptance of the privacy policy](/docs/packages/compliance/require-acceptance-of-the-privacy-policy/)
- [Compliance package reference](/docs/packages/compliance/)
