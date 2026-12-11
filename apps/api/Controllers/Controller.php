<?php

namespace DearYou\Controllers;


use function is_scalar;
use function strlen;
use RuntimeException;

use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\ADI\Validation;
use Bootgly\API\Security\JWT;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use DearYou\Auth\Sessions;
use Web\API\Problem;


/**
 * Dear You API controller base — JSON input, validation and RFC 9457 problems.
 */
abstract class Controller
{
   // * Metadata
   /** Per-worker JWT signer/verifier (built once from the `auth` config). */
   private static null|JWT $JWT = null;


   /**
    * Signer/verifier for access tokens (HS256, secret from `AUTH_JWT_SECRET`).
    *
    * @throws RuntimeException When the secret is missing or shorter than 32 bytes.
    */
   public static function authorize (): JWT
   {
      // ?:
      if (self::$JWT !== null) {
         return self::$JWT;
      }

      $secret = (string) (self::configure('auth')?->JWT->Secret->get() ?? '');
      // ?
      if (strlen($secret) < 32) {
         throw new RuntimeException('AUTH_JWT_SECRET must be set with at least 32 bytes (openssl rand -hex 32).');
      }

      // :
      return self::$JWT = new JWT($secret);
   }

   /**
    * Read one project config scope.
    */
   public static function configure (string $scope): null|object
   {
      // :
      return BOOTGLY_PROJECT->Configs?->get($scope);
   }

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

   /**
    * Session service bound to a database surface (facade or transaction).
    */
   protected function open (SQL|Transaction $Database): Sessions
   {
      $Auth = self::configure('auth');

      // :
      return new Sessions(
         Database: $Database,
         JWT: self::authorize(),
         issuer: (string) ($Auth?->JWT->Issuer->get() ?? 'dear-you'),
         access: (int) ($Auth?->Access->TTL->get() ?? 900),
         refresh: (int) ($Auth?->Refresh->TTL->get() ?? 2592000)
      );
   }
}
