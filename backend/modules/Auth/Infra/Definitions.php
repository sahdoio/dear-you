<?php

namespace DearYou\Modules\Auth\Infra;


use function DI\factory;
use function DI\get;

use Bootgly\ADI\Databases\SQL\Transaction;
use DearYou\Modules\Auth\Domain\Ports\Accounts as AccountsPort;
use DearYou\Modules\Auth\Domain\Ports\Tokens as TokensPort;
use DearYou\Modules\Auth\Infra\Persistence\Accounts;
use DearYou\Modules\Auth\Infra\Security\Tokens;
use DearYou\Modules\Shared\Infra\Definitions as DefinitionsContract;


/**
 * Auth port → adapter bindings.
 *
 * Adapters take `SQL|Transaction` (not autowirable), so each one gets a factory
 * bound to the scoped `Transaction`. Factories run on demand: `Tokens` (and the
 * JWT secret it needs) is only built for use cases that ask for it.
 */
final class Definitions implements DefinitionsContract
{
   public static function define (): array
   {
      // :
      return [
         // # Ports
         AccountsPort::class => get(Accounts::class),
         TokensPort::class => get(Tokens::class),

         // # Adapters
         Accounts::class => factory(static fn (Transaction $transaction): Accounts => new Accounts($transaction)),
         Tokens::class => factory(static fn (Transaction $transaction): Tokens => Tokens::load($transaction)),
      ];
   }
}
