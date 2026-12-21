<?php

namespace DearYou\Modules\Status\Infra;


use function DI\autowire;
use DearYou\Modules\Shared\Infra\Definitions as DefinitionsContract;
use DearYou\Modules\Status\Domain\Ports\Clock as ClockPort;
use DearYou\Modules\Status\Infra\Persistence\Clock;


/**
 * Status port → adapter bindings.
 */
final class Definitions implements DefinitionsContract
{
   public static function define (): array
   {
      // :
      return [
         ClockPort::class => autowire(Clock::class),
      ];
   }
}
