<?php

namespace DearYou\Modules\Shared\Infra;


/**
 * PHP-DI definitions of one module, registered in `Container::MODULES`.
 *
 * Autowiring covers every class whose constructor only takes classes. Declare
 * only what it cannot infer: ports (interfaces) and constructors with scalars.
 */
interface Definitions
{
   /**
    * @return array<string,mixed>
    */
   public static function define (): array;
}
