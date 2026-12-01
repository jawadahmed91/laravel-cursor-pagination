<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\Cursor;
use LaravelExamples\CursorPagination\WorkspaceFeed;
use PHPUnit\Framework\TestCase;

final class WorkspaceFeedTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $manager = new Manager();
        $manager->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->db = $manager->getConnection();
        $this->db->getSchemaBuilder()->create('feed_entries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('title');
        });

        foreach ([1, 1, 2, 1, 1] as $workspace) {
            $this->insert($workspace);
        }
    }

    public function test_pages_stay_scoped_when_new_entries_are_inserted(): void
    {
        $feed = new WorkspaceFeed($this->db);
        $first = $feed->page(1, 2);
        self::assertSame([5, 4], $first->getCollection()->pluck('id')->all());

        $this->insert(1);
        $second = $feed->page(1, 2, $first->nextCursor()->encode());
        self::assertSame([2, 1], $second->getCollection()->pluck('id')->all());
        self::assertNull($second->nextCursor());

        $previous = $feed->page(1, 2, $second->previousCursor()->encode());
        self::assertSame([5, 4], $previous->getCollection()->pluck('id')->all());
    }

    public function test_it_rejects_a_cursor_without_the_expected_sort_column(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new WorkspaceFeed($this->db))->page(1, 2, (new Cursor(['title' => 'Example']))->encode());
    }

    private function insert(int $workspaceId): void
    {
        $this->db->table('feed_entries')->insert(['workspace_id' => $workspaceId, 'title' => 'Example']);
    }
}
