<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Post;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    public static function table(Table $table): Table
    {
        return $table
            // The table eager loads a belongsTo relationship.
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                TextColumn::make('title'),
                TextColumn::make('user.name'),
            ])
            ->recordActions([
                // A delete that refuses, e.g. because the record is still linked elsewhere.
                // Nothing is changed on the record and nothing is written.
                DeleteAction::make()
                    ->before(fn (DeleteAction $action) => $action->halt()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
        ];
    }
}
