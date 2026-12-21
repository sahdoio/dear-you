<?php

namespace DearYou\tests\Unit\fixtures;


use DearYou\Modules\Status\Domain\Ports\Clock as ClockPort;


/**
 * Fixed fake of the Clock port.
 */
final class Clock implements ClockPort
{
   public function read (): string
   {
      // :
      return '2026-01-02T03:04:05Z';
   }
}
