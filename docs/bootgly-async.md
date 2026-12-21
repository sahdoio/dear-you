# Asynchronous HTTP and PostgreSQL in Dear You

Bootgly 1.5.4 lets one PHP worker serve other requests while it waits for PostgreSQL or an
outbound HTTP response. **A suspended request can still hold a database connection.** Keep
transactions short, especially when a feature calls an external service.

Dear You already uses asynchronous PostgreSQL in its authentication routes. Bootgly also
supports asynchronous outbound HTTP. The outbound examples below describe options for future
integrations.

## What happens while a request waits?

PHP provides Fibers that can suspend and resume execution. Bootgly supplies the event loop
and integrates it with network I/O. In a controller, `$response->defer()` runs the response
work in a Fiber. When a supported resource needs to wait, the worker can switch tasks.

| Step | Request A · registration | Request B · health check |
| --- | --- | --- |
| 1 | Send a query to PostgreSQL | |
| 2 | Suspend the Fiber while waiting | Receive and answer the request on the same worker |
| 3 | Resume when the database socket is ready | Already complete |

This is cooperative concurrency. Two ordinary calls in the same Fiber still run in sequence.
Wrapping `sleep()`, a blocking SDK call or CPU-heavy work in `defer()` still occupies the worker.
The deferred work remains part of the HTTP request. Use a separate worker for long-running jobs
that need to continue after the response.

## Follow a registration through the database pool

[RegistrationsController](../backend/modules/Auth/App/Http/Controllers/RegistrationsController.php)
validates input and calls the following code inside `$response->defer()`.

```php
$result = $response->Database->transact(
   static fn (Transaction $transaction) => new RegisterAccount(
      new Accounts($transaction),
      Tokens::load($transaction)
   )->execute($input['name'], $input['email'], $input['password'])
);
```

The transaction reserves one connection. Both adapters receive the same transaction, so the
account and its first refresh token can commit together. A thrown exception triggers rollback.
Returning a domain `Failure` completes the callback normally, so any writes can commit before
the controller translates the result into an HTTP error.

**Preserve the wait behavior when refactoring.** The response resource lets the worker serve
other requests during database waits. Calling the standalone SQL object's `transact()` directly
blocks the worker, even inside a Fiber. The standalone API can be appropriate in a CLI script.
Keep Bootgly I/O in delivery and infrastructure code. Use cases receive ports.

### How much capacity is available?

Each HTTP worker reuses its own pool across requests. The [application](../backend/DearYou.Project.php)
starts two workers. The [database configuration](../backend/configs/database/database.Config.php)
reads the following environment variables.

| Setting | Default | Effect in Bootgly 1.5.4 |
| --- | ---: | --- |
| `DB_POOL_MAX` | 8 | Maximum connections per worker for the primary database |
| `DB_POOL_MIN` | 0 | Accepted but currently unused. Connections open on demand. |

At the defaults, one API instance can open **2 × 8 = 16 primary connections**. Count other
instances, CLI processes and test runs separately when budgeting PostgreSQL connections.

The pool tracks available connections in `idle`, occupied ones in `busy` and waiting operations
in `pending`. Compatible statements can share a busy connection through protocol pipelining.
Transactions require exclusive access until commit or rollback. With eight active transactions
on one worker, a ninth transaction on that worker waits for capacity even if the other worker
has an idle connection. Time spent waiting counts toward the operation deadline.

## Planning an outbound HTTP integration

For example, a future diary insight feature could use three steps.

1. Read the entry and its version, then end the database transaction.
2. Call the AI provider through a configured Bootgly HTTP response resource inside
   `defer()`. Set connection and response timeouts. The database connection is now
   available to other requests while the provider responds.
3. Save the insight in a short transaction after checking that the entry version still
   matches. Discard stale results if the user edited or deleted the entry.

For independent requests to the same upstream, the HTTP resource supports `batch()`,
multiple `request()` calls and `drain()` to wait for the group. Bound the batch size and
handle each result separately. Keep provider details in an infrastructure adapter behind a port.

## References for upgrades

Check the version in [Docker Compose](../docker/docker-compose.yml) before relying on these
defaults. The official Bootgly manual covers [response resources](https://github.com/bootgly/bootgly_docs/blob/9504edf/src/pages/manual/WPI/HTTP/HTTP_Server_CLI/Response/Resources.overview.en-US.md),
[transactions](https://github.com/bootgly/bootgly_docs/blob/9504edf/src/pages/guide/database-transactions.overview.en-US.md)
and [connection pooling](https://github.com/bootgly/bootgly_docs/blob/9504edf/src/pages/manual/ADI/Database/Pool.overview.en-US.md).
