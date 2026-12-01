# Laravel Cursor Pagination

Browse a workspace feed with Laravel's cursor paginator. An indexed, unique ID gives each entry a stable sort position and keeps a new insert at the front from shifting the next page.

## Run the example tests

~~~sh
composer install
composer test
~~~

## Add this to an existing Laravel project

1. Use Laravel 13 and PHP 8.3 or newer. Enable PDO for your production database and PDO SQLite to run the included PHPUnit suite.
2. Run `php artisan make:migration create_feed_entries_table`. Give the table a unique primary key, a workspace foreign key, a title, and a composite index for the feed query. Then run `php artisan migrate`.

   ~~~php
   Schema::create('feed_entries', function (Blueprint $table) {
       $table->id();
       $table->foreignId('workspace_id')->constrained();
       $table->string('title');
       $table->index(['workspace_id', 'id']);
   });
   ~~~

3. Copy `WorkspaceFeed.php` to `app/Services/WorkspaceFeed.php` and change its namespace to `App\Services`. Laravel injects the default `ConnectionInterface`. Bind a specific connection only if the table lives on a different database.
4. In `app/Http/Controllers/WorkspaceFeedController.php`, import `App\Models\Workspace`, `App\Services\WorkspaceFeed`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\Gate`, and `Illuminate\Validation\ValidationException`. Use your workspace membership policy before reading the feed.

   ~~~php
   public function __invoke(Request $request, Workspace $workspace, WorkspaceFeed $feed)
   {
       Gate::authorize('view', $workspace);
       $input = $request->validate([
           'size' => ['sometimes', 'integer', 'between:1,100'],
           'cursor' => ['sometimes', 'required', 'string', 'max:256'],
       ]);

       try {
           $page = $feed->page((int) $workspace->getKey(), (int) ($input['size'] ?? 25), $input['cursor'] ?? null);
       } catch (\InvalidArgumentException) {
           throw ValidationException::withMessages(['cursor' => 'Invalid feed cursor.']);
       }

       return response()->json([
           'data' => $page->items(),
           'next_cursor' => $page->nextCursor()?->encode(),
           'previous_cursor' => $page->previousCursor()?->encode(),
       ]);
   }
   ~~~

5. In `routes/web.php`, import `App\Http\Controllers\WorkspaceFeedController` and add `Route::get('/workspaces/{workspace}/feed', WorkspaceFeedController::class)->middleware('auth');`. This assumes an existing workspace model and its `view` policy.
6. While signed in as a workspace member, request `/workspaces/1/feed?size=2`. Send the returned `next_cursor` as the `cursor` parameter of the next GET request while retaining the same workspace, page size, and filters. Restart from the first page when changing filters.
7. Copy `WorkspaceFeedTest.php` to `tests/Unit/WorkspaceFeedTest.php`, update the service import, and run `php artisan test --filter=WorkspaceFeedTest`. In an app feature test, verify that a nonmember receives a denial, a malformed cursor produces a 422 with an `Accept: application/json` request, and paging through a workspace returns only its entries.

[Laravel pagination documentation](https://laravel.com/docs/13.x/pagination)
