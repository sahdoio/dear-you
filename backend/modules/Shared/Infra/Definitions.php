<?php

namespace DearYou\Modules\Shared\Infra;


/**
 * PHP-DI definitions of one module, registered in `Container::MODULES`.
 *
 * Autowiring covers classes with class-typed constructors; a module only
 * declares what autowiring cannot infer: ports (interfaces) and adapters
 * whose constructor takes a union type or scalars (e.g. `SQL|Transaction`).
 * Adapters that need the open transaction ask for `Transaction`, which only
 * `Container::scope()` provides.
 */
interface Definitions
{
   /**
    * @return array<string,mixed>
    */
   public static function define (): array;
}
