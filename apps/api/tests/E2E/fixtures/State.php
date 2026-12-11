<?php

namespace DearYou\tests\E2E\fixtures;


use const JSON_THROW_ON_ERROR;
use function implode;
use function is_array;
use function json_decode;
use function json_encode;
use function preg_match;
use function strlen;
use function strpos;
use function substr;

use Bootgly\ADI\Databases\SQL;


/**
 * Client-side state carried between the serial E2E cases (tokens, accounts)
 * plus raw HTTP helpers — every `request:`/`test:` closure runs in the
 * master test process.
 */
final class State
{
   // * Data
   public static string $email = '';
   public static string $password = 'segredo-forte-1';
   public static string $user = '';
   public static string $access = '';
   public static string $refresh = '';
   /** Refresh token of the first generation (kept for the reuse case). */
   public static string $original = '';
   /** Refresh token of the second generation. */
   public static string $second = '';
   /** Body of the wrong-password login (compared with the unknown-e-mail one). */
   public static string $failure = '';
   public static null|SQL $Database = null;


   /**
    * Build one raw JSON request.
    *
    * @param null|array<string,mixed>|string $body
    * @param array<int,string> $headers
    */
   public static function send (string $method, string $path, null|array|string $body = null, array $headers = []): string
   {
      $request = "{$method} {$path} HTTP/1.1\r\nHost: localhost\r\n";
      foreach ($headers as $header) {
         $request .= "{$header}\r\n";
      }

      // ?:
      if ($body === null) {
         return "{$request}\r\n";
      }

      $payload = is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : $body;
      $request .= "Content-Type: application/json\r\n";
      $request .= 'Content-Length: ' . strlen($payload) . "\r\n\r\n";

      // :
      return $request . $payload;
   }

   /**
    * Authorization header for the current access token (or a given one).
    */
   public static function bear (null|string $token = null): string
   {
      $token ??= self::$access;

      // :
      return "Authorization: Bearer {$token}";
   }

   /**
    * Read the response status code.
    */
   public static function code (string $response): int
   {
      // :
      return preg_match('#\AHTTP/1\.\d (\d{3})#', $response, $match) === 1
         ? (int) $match[1]
         : 0;
   }

   /**
    * Read one response header value ('' when absent).
    */
   public static function read (string $response, string $name): string
   {
      // :
      return preg_match("#\r\n{$name}: ([^\r\n]*)#i", $response, $match) === 1
         ? $match[1]
         : '';
   }

   /**
    * Raw response body.
    */
   public static function extract (string $response): string
   {
      $offset = strpos($response, "\r\n\r\n");

      // :
      return $offset === false ? '' : substr($response, $offset + 4);
   }

   /**
    * Decoded JSON body (`[]` when not JSON).
    *
    * @return array<string,mixed>
    */
   public static function decode (string $response): array
   {
      $data = json_decode(self::extract($response), true);

      // :
      return is_array($data) ? $data : [];
   }

   /**
    * Assert a problem+json answer with status and machine code.
    */
   public static function expect (string $response, int $status, string $code): true|string
   {
      $data = self::decode($response);
      $type = self::read($response, 'Content-Type');

      // ?
      if (self::code($response) !== $status) {
         return "expected HTTP {$status}, got " . self::code($response) . ': ' . self::extract($response);
      }
      // ?
      if ($type !== 'application/problem+json') {
         return "expected application/problem+json, got '{$type}'";
      }
      // ?
      if (($data['code'] ?? null) !== $code || ($data['status'] ?? null) !== $status) {
         return "expected problem code '{$code}', got: " . self::extract($response);
      }

      // :
      return true;
   }

   /**
    * Check the token pair shape.
    *
    * @param array<string,mixed> $tokens
    * @return array<int,string> Problems found.
    */
   public static function inspect (array $tokens): array
   {
      $problems = [];
      if (preg_match('/\A[\w-]+\.[\w-]+\.[\w-]+\z/', (string) ($tokens['access_token'] ?? '')) !== 1) {
         $problems[] = 'access_token is not a compact JWT';
      }
      if (($tokens['token_type'] ?? null) !== 'Bearer') {
         $problems[] = 'token_type is not Bearer';
      }
      if (($tokens['expires_in'] ?? null) !== 900) {
         $problems[] = 'expires_in is not 900';
      }
      if (preg_match('/\A[0-9a-f]{16}\.[0-9a-f]{64}\z/', (string) ($tokens['refresh_token'] ?? '')) !== 1) {
         $problems[] = 'refresh_token has not the selector.validator shape';
      }

      // :
      return $problems;
   }

   /**
    * Run one SQL statement on the test database and return its rows.
    *
    * @param array<int,mixed> $parameters
    * @return array<int,array<string,mixed>>
    */
   public static function query (string $sql, array $parameters = []): array
   {
      $Database = self::$Database;
      // ?
      if ($Database === null) {
         return [];
      }

      $Operation = $Database->await($Database->query($sql, $parameters));

      // :
      return $Operation->Result?->rows ?? [];
   }

   /**
    * Join failures into one message (true when none).
    *
    * @param array<int,string> $problems
    */
   public static function report (array $problems): true|string
   {
      // :
      return $problems === [] ? true : implode('; ', $problems);
   }
}
