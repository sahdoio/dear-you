<?php

namespace DearYou\Modules\Shared\App\Http;


use function is_scalar;

use Bootgly\ADI\Validation;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Web\API\Problem;


/**
 * Controller base for every module — JSON input, validation and RFC 9457 problems.
 *
 * Controllers are delivery only: they never query a database or call an
 * external service; a use case does.
 */
abstract class Controller
{
   /**
    * Build an RFC 9457 problem with a stable machine `code`.
    *
    * @param array<string,mixed> $extensions
    */
   public static function fail (int $status, string $code, string $detail, array $extensions = []): Problem
   {
      // :
      return new Problem(
         status: $status,
         detail: $detail,
         type: "https://dear-you.app/problems/{$code}",
         extensions: ['code' => $code] + $extensions
      );
   }

   /**
    * Read the JSON body fields as strings (non-scalar values become '').
    *
    * @param array<int,string> $keys
    * @return array<string,string>
    */
   protected function parse (Request $Request, array $keys): array
   {
      $fields = $Request->fields;

      $input = [];
      foreach ($keys as $key) {
         $value = $fields[$key] ?? '';
         $input[$key] = is_scalar($value) ? (string) $value : '';
      }

      // :
      return $input;
   }

   /**
    * Validate input or throw a 422 problem with per-field errors.
    *
    * @param array<string,mixed> $source
    * @param array<string,array<int,object>> $rules
    */
   protected function validate (array $source, array $rules): void
   {
      $Validation = new Validation(source: $source, rules: $rules);
      // ?
      if ($Validation->valid === false) {
         throw self::fail(422, 'validation_failed', 'The given data was invalid.', [
            'errors' => $Validation->errors,
         ]);
      }
   }
}
