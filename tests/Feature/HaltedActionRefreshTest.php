<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Post;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class HaltedActionRefreshTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_halted_row_action_does_not_reload_the_record_again(): void
    {
        $this->actingAs(User::factory()->create());
        $post = Post::factory()->create();

        $component = Livewire::test(ListPosts::class);

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $component->callAction(TestAction::make(DeleteAction::class)->table($post));

        $this->assertDatabaseHas('posts', ['id' => $post->id]);

        // The query that Model::refresh() runs (no table prefix on the key).
        $refreshes = count(array_filter($queries, fn (string $sql): bool => str_starts_with($sql, 'select * from "posts" where "id" = ')));
        $userEagerLoads = count(array_filter($queries, fn (string $sql): bool => str_starts_with($sql, 'select * from "users" where "users"."id" in')));

        fwrite(STDERR, PHP_EOL."Record refreshes: {$refreshes}, users eager loads: {$userEagerLoads}".PHP_EOL);

        // v5.12.4: 0 refreshes, 4 users eager loads.
        // v5.12.5 / v5.12.6: discardUnsavedRecordChanges() calls $record->refresh() after the halt,
        // although nothing was changed or written: 1 refresh, 5 users eager loads.
        $this->assertSame(0, $refreshes, 'The halted action refreshed the record although nothing changed.');
        $this->assertSame(4, $userEagerLoads);
    }
}
