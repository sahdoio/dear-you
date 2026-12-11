<?php

namespace DearYou\Modules\Auth\Infra;


use Closure;
use InvalidArgumentException;

use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response\Resources\Database;
use DearYou\Modules\Auth\App\UseCases\AuthenticateAccount;
use DearYou\Modules\Auth\App\UseCases\CreateAccount;
use DearYou\Modules\Auth\App\UseCases\EndSession;
use DearYou\Modules\Auth\App\UseCases\RefreshSession;
use DearYou\Modules\Auth\App\UseCases\RegisterAccount;
use DearYou\Modules\Auth\App\UseCases\ShowProfile;
use DearYou\Modules\Auth\Infra\Persistence\Accounts;
use DearYou\Modules\Auth\Infra\Security\Keys;
use DearYou\Modules\Auth\Infra\Security\Tokens;
use DearYou\Modules\Shared\Infra\Configs;


/**
 * Auth module composition root and unit of work.
 *
 * Opens one transaction per use case run, binds the adapters to it and hands
 * the wired use case to the caller. Whatever the closure returns is returned
 * after the transaction has committed.
 */
final class Container
{
   // * Config
   private SQL|Database $Database;


   public function __construct (SQL|Database $Database)
   {
      // * Config
      $this->Database = $Database;
   }

   /**
    * Run a use case inside a transaction.
    *
    * @template T
    * @param class-string $UseCase
    * @param Closure(object): T $work
    * @return T
    */
   public function run (string $UseCase, Closure $work): mixed
   {
      // :
      return $this->Database->transact(
         fn (Transaction $Transaction): mixed => $work($this->build($UseCase, $Transaction))
      );
   }

   /**
    * Wire a use case to adapters bound to the given database surface.
    *
    * @param class-string $UseCase
    */
   public function build (string $UseCase, SQL|Transaction $Database): object
   {
      $Accounts = new Accounts($Database);
      // ! Lazy — the token adapter needs the JWT secret, which account-only
      //   use cases (e.g. seeding) must not require
      $Tokens = fn (): Tokens => $this->issue($Database);

      // :
      return match ($UseCase) {
         CreateAccount::class => new CreateAccount($Accounts),
         RegisterAccount::class => new RegisterAccount($Accounts, $Tokens()),
         AuthenticateAccount::class => new AuthenticateAccount($Accounts, $Tokens()),
         RefreshSession::class => new RefreshSession($Accounts, $Tokens()),
         EndSession::class => new EndSession($Tokens()),
         ShowProfile::class => new ShowProfile($Accounts),
         default => throw new InvalidArgumentException("Unknown Auth use case: {$UseCase}"),
      };
   }

   /**
    * Build the token adapter from the `auth` config.
    */
   private function issue (SQL|Transaction $Database): Tokens
   {
      $Auth = Configs::read('auth');

      // :
      return new Tokens(
         Database: $Database,
         JWT: Keys::load(),
         issuer: (string) ($Auth?->JWT->Issuer->get() ?? 'dear-you'),
         access: (int) ($Auth?->Access->TTL->get() ?? 900),
         refresh: (int) ($Auth?->Refresh->TTL->get() ?? 2592000)
      );
   }
}
