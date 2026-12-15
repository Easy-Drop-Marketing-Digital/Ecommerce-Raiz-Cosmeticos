<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Mensagens enviadas pelo formulário da página Contato */
class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Vendas';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Mensagens de contato';

    protected static ?string $modelLabel = 'mensagem';

    protected static ?string $pluralModelLabel = 'mensagens de contato';

    public static function getNavigationBadge(): ?string
    {
        $n = ContactMessage::whereNull('read_at')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Mensagens não lidas';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('name')->label('Nome'),
            TextEntry::make('created_at')->label('Recebida em')->dateTime('d/m/Y H:i'),
            TextEntry::make('email')->label('E-mail')->copyable(),
            TextEntry::make('phone')->label('WhatsApp')->placeholder('—')->copyable(),
            TextEntry::make('order_number')->label('Pedido')->placeholder('—'),
            TextEntry::make('message')->label('Mensagem')->columnSpanFull()->extraAttributes(['style' => 'white-space:pre-line']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Quando')->dateTime('d/m/Y H:i')->sortable()
                    ->description(fn (ContactMessage $r) => $r->created_at?->diffForHumans()),
                TextColumn::make('name')->label('Nome')->searchable()
                    ->weight(fn (ContactMessage $r) => $r->read_at ? null : 'bold')
                    ->description(fn (ContactMessage $r) => $r->email),
                TextColumn::make('phone')->label('WhatsApp')->placeholder('—')->toggleable(),
                TextColumn::make('message')->label('Mensagem')->limit(70)->searchable()->wrap(),
                TextColumn::make('read_at')->label('Situação')->badge()
                    ->getStateUsing(fn (ContactMessage $r) => $r->read_at ? 'Lida' : 'Nova')
                    ->color(fn (string $state) => $state === 'Nova' ? 'warning' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('read_at')->label('Situação')->nullable()
                    ->trueLabel('Lidas')->falseLabel('Novas'),
            ])
            ->recordActions([
                Action::make('ver')->label('Ver')->icon(Heroicon::OutlinedEye)
                    ->modalHeading(fn (ContactMessage $r) => 'Mensagem de '.$r->name)
                    ->schema(fn (Schema $schema) => static::infolist($schema))
                    ->fillForm(fn (ContactMessage $r) => $r->toArray())
                    ->modalSubmitAction(false)->modalCancelActionLabel('Fechar')
                    ->mountUsing(fn (ContactMessage $r) => $r->read_at ? null : $r->update(['read_at' => now()])),
                Action::make('responder')->label('Responder')->icon(Heroicon::OutlinedEnvelope)
                    ->url(fn (ContactMessage $r) => 'mailto:'.$r->email.'?subject='.rawurlencode('Re: seu contato com '.setting('store.name')))
                    ->openUrlInNewTab(),
                DeleteAction::make(),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageContactMessages::route('/')];
    }
}
