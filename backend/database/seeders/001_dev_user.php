<?php

use function getenv;

use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Seed;
use Bootgly\ADI\Databases\SQL\Seed\Seeder;
use DearYou\Modules\Auth\App\UseCases\CreateAccount;
use DearYou\Modules\Shared\Infra\Container;
use DearYou\Modules\Shared\Infra\Work;


// ? Keep seeder files return-only (they may be required more than once per process).
// Development account, ready to sign in (web and Bruno). Idempotent: an existing
// e-mail is left untouched. Never runs when APP_ENV=production.
return new Seeder(
   Run: function (SQL $Database, Seed $Seed) {
      // ?
      if (getenv('APP_ENV') === 'production') {
         return null;
      }

      $name = getenv('SEED_USER_NAME') ?: 'Lucas Sahdo';
      $email = getenv('SEED_USER_EMAIL') ?: 'lucas@dearyou.local';
      $password = getenv('SEED_USER_PASSWORD') ?: 'segredo-forte-1';

      // @ Through the use case — seeders follow the same rules as controllers
      Container::root()->get(Work::class)->run(
         $Database,
         CreateAccount::class,
         static fn (CreateAccount $useCase) => $useCase->execute($name, $email, $password)
      );

      // :
      return null;
   }
);
