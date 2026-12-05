---
title: Include your data in exports and erasures
weight: 10
description: Register a privacy contributor and a retention rule so a person's export, an erasure and the prune command cover your own tables.
doc_type: how-to
---

You end up with your own tables included when someone exports their data or asks to be erased, and with old records pruned by the same command as everyone else's.

## Before you start

- `filagora/filagora-compliance` installed. The contracts you implement live in `filagora/filagora-core`, so a package can offer them without requiring compliance.
- A package or application with a service provider.

## Steps

1. Implement `PrivacyContributor` for the data you hold about a person:

   ```php
   use Filagora\Core\Contracts\PrivacyContributor;
   use Illuminate\Database\Eloquent\Model;

   final class OrdersPrivacy implements PrivacyContributor
   {
       public function key(): string
       {
           return 'orders';
       }

       public function export(Model $user): array
       {
           return \App\Models\Order::where('user_id', $user->getKey())->get()->toArray();
       }

       public function erase(Model $user): void
       {
           \App\Models\Order::where('user_id', $user->getKey())->update(['shipping_address' => null]);
       }
   }
   ```

   `key()` names your section in the export file. `export()` returns everything you hold about the person as JSON-serialisable data. `erase()` erases or anonymises it.

2. Register it in your service provider's `boot` method:

   ```php
   use Filagora\Core\Privacy\PrivacyContributorRegistry;

   $this->app->make(PrivacyContributorRegistry::class)->register(new OrdersPrivacy);
   ```

3. Register a retention rule for records you keep for a limited time:

   ```php
   use Filagora\Core\Contracts\RetentionRule;

   final class OldOrderLogs implements RetentionRule
   {
       public function key(): string
       {
           return 'orders.logs';
       }

       public function prune(bool $dryRun): int
       {
           $query = \App\Models\OrderLog::where('created_at', '<', now()->subYear());

           return $dryRun ? $query->count() : $query->delete();
       }
   }
   ```

   ```php
   use Filagora\Core\Privacy\RetentionRuleRegistry;

   $this->app->make(RetentionRuleRegistry::class)->register(new OldOrderLogs);
   ```

   With `$dryRun` set, delete nothing and return how many records would go.

4. Tell the package how to anonymise the user row itself. The default blanks `name` and `email`, empties the verification date and makes the password unusable. If your user table has other personal columns, bind your own `UserAnonymizer`:

   ```php
   use Filagora\Compliance\Contracts\UserAnonymizer;

   $this->app->bind(UserAnonymizer::class, SiteUserAnonymizer::class);
   ```

## Check it worked

Submit an export request for a test person and fulfil it, then look for your `orders` section in the JSON file:

```php
$requests = app(\Filagora\Compliance\Services\PrivacyRequests::class);

$request = $requests->submit($user, 'export', null);
$requests->fulfilExport($request);
```

Then run the retention command and read the report:

```bash
php artisan filagora:compliance:prune --dry-run
```

Your rule's key appears with the number of records it would remove. A rule that fails is reported and mailed to the `dsar_request_email` setting, and it does not stop the others.

## Related

- [Ask for cookie consent](/docs/packages/compliance/ask-for-cookie-consent/)
- [Compliance package reference](/docs/packages/compliance/)
