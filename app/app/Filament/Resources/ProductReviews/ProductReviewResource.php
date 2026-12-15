<?php

namespace App\Filament\Resources\ProductReviews;

use App\Filament\Resources\ProductReviews\Pages\ManageProductReviews;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Product;
use App\Models\Review;
use App\Support\PageCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

/** Avaliações por produto: liga/desliga, publica/oculta e apaga as avaliações de cada produto */
class ProductReviewResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $slug = 'avaliacoes-por-produto';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Avaliações';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Por produto';

    protected static ?string $modelLabel = 'produto';

    protected static ?string $pluralModelLabel = 'avaliações por produto';

    protected static ?string $recordTitleAttribute = 'title';

    public static function table(Table $table): Table
    {
        $setStatus = function (Product $p, string $status) {
            $n = Review::where('product_id', $p->id)->where('status', '!=', $status)->update(['status' => $status]);
            Review::refreshProduct($p->id);
            PageCache::flush();

            return $n;
        };

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'reviews as total_reviews',
                'reviews as hidden_reviews' => fn ($r) => $r->where('status', '!=', 'approved'),
            ]))
            ->defaultSort('total_reviews', 'desc')
            ->columns([
                TextColumn::make('title')->label('Produto')->searchable()->wrap()
                    ->description(fn (Product $p) => $p->is_active ? null : 'Produto inativo na loja'),
                TextColumn::make('rating_avg')->label('Nota')->sortable()
                    ->formatStateUsing(fn ($state, Product $p) => $p->rating_count ? '★ '.number_format((float) $state, 1, ',', '') : '—'),
                TextColumn::make('total_reviews')->label('Avaliações')->sortable()->alignCenter()
                    ->description(fn (Product $p) => $p->hidden_reviews ? $p->hidden_reviews.' fora do site' : null),
                ToggleColumn::make('reviews_enabled')->label('Mostrar no site')->alignCenter()
                    ->afterStateUpdated(fn () => PageCache::flush()),
            ])
            ->filters([
                TernaryFilter::make('reviews_enabled')->label('Avaliações no site')->trueLabel('Ativadas')->falseLabel('Desativadas'),
                TernaryFilter::make('com_avaliacoes')->label('Tem avaliações')
                    ->queries(true: fn (Builder $query) => $query->has('reviews'), false: fn (Builder $query) => $query->doesntHave('reviews'), blank: fn (Builder $query) => $query),
            ])
            ->recordActions([
                Action::make('ver')->label('Ver avaliações')->icon(Heroicon::OutlinedStar)
                    ->url(fn (Product $p) => ReviewResource::getUrl('index', ['produto' => $p->id])),
                ActionGroup::make([
                    Action::make('publicarTodas')->label('Publicar todas')->icon(Heroicon::OutlinedCheck)->color('success')
                        ->requiresConfirmation()->modalDescription('Todas as avaliações deste produto passam a aparecer no site.')
                        ->action(fn (Product $p) => Notification::make()->title($setStatus($p, 'approved').' avaliação(ões) publicada(s)')->success()->send()),
                    Action::make('ocultarTodas')->label('Ocultar todas')->icon(Heroicon::OutlinedEyeSlash)->color('gray')
                        ->requiresConfirmation()->modalDescription('Todas as avaliações deste produto saem do site, mas continuam guardadas aqui.')
                        ->action(fn (Product $p) => Notification::make()->title($setStatus($p, 'hidden').' avaliação(ões) ocultada(s)')->success()->send()),
                    Action::make('apagarTodas')->label('Apagar todas')->icon(Heroicon::OutlinedTrash)->color('danger')
                        ->visible(fn (Product $p) => $p->total_reviews > 0)
                        ->requiresConfirmation()
                        ->modalHeading(fn (Product $p) => 'Apagar as '.$p->total_reviews.' avaliações de "'.$p->title.'"?')
                        ->modalDescription('Elas somem do site e do painel. Não dá para desfazer.')
                        ->modalSubmitActionLabel('Apagar todas')
                        ->action(function (Product $p) {
                            $n = Review::where('product_id', $p->id)->delete();
                            Review::refreshProduct($p->id);
                            PageCache::flush();
                            Notification::make()->title($n.' avaliação(ões) apagada(s)')->success()->send();
                        }),
                ])->label('Mais')->icon(Heroicon::OutlinedEllipsisVertical),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('ativar')->label('Mostrar avaliações no site')->icon(Heroicon::OutlinedEye)
                        ->action(function (Collection $records) {
                            Product::whereKey($records->modelKeys())->update(['reviews_enabled' => true]);
                            PageCache::flush();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('desativar')->label('Esconder avaliações do site')->icon(Heroicon::OutlinedEyeSlash)
                        ->action(function (Collection $records) {
                            Product::whereKey($records->modelKeys())->update(['reviews_enabled' => false]);
                            PageCache::flush();
                        })->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageProductReviews::route('/')];
    }
}
