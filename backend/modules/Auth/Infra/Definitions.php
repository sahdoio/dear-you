<?php

namespace DearYou\Modules\Auth\Infra;


use function DI\autowire;
use function DI\factory;
use DearYou\Modules\Auth\Domain\Ports\Accounts as AccountsPort;
use DearYou\Modules\Auth\Domain\Ports\Tokens as TokensPort;
use DearYou\Modules\Auth\Infra\Persistence\Accounts;
use DearYou\Modules\Auth\Infra\Security\Tokens;
use DearYou\Modules\Shared\Infra\Definitions as DefinitionsContract;


/**
 * Auth port → adapter bindings.
 */
final class Definitions implements DefinitionsContract
{
   public static function define (): array
   {
      // :
      return [
         AccountsPort::class => autowire(Accounts::class),
         // ! Reads the `auth` config; runs only for use cases that need tokens
         TokensPort::class => factory(Tokens::load(...)),
      ];
   }
}
