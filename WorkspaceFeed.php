<?php

declare(strict_types=1);

namespace LaravelExamples\CursorPagination;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;
use InvalidArgumentException;

final class WorkspaceFeed
{
    public function __construct(private readonly ConnectionInterface $database)
    {
    }

    public function page(int $workspaceId, int $size = 25, ?string $token = null): CursorPaginator
    {
        if ($size < 1 || $size > 100) {
            throw new InvalidArgumentException('Page size must be between 1 and 100.');
        }

        $cursor = $token === null ? null : $this->decodeCursor($token);

        return $this->database->table('feed_entries')
            ->where('workspace_id', $workspaceId)
            ->orderByDesc('id')
            ->cursorPaginate($size, ['id', 'title'], 'cursor', $cursor);
    }

    private function decodeCursor(string $token): Cursor
    {
        if (! preg_match('/\A[A-Za-z0-9_-]{1,256}\z/', $token)) {
            throw new InvalidArgumentException('Invalid feed cursor.');
        }

        $cursor = Cursor::fromEncoded($token);
        $id = $cursor?->toArray()['id'] ?? null;

        if ($cursor === null || ! is_bool($cursor->pointsToNextItems())
            || ((! is_int($id) && ! is_string($id)) || ! ctype_digit((string) $id))) {
            throw new InvalidArgumentException('Invalid feed cursor.');
        }

        return $cursor;
    }
}
