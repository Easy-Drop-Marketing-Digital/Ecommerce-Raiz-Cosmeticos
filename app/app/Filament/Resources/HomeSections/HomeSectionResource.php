<?php

namespace App\Filament\Resources\HomeSections;

use App\Filament\Resources\Banners\BannerResource;
use App\Models\Category;
use App\Models\HomeSection;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use App\Filament\Support\ImageField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class HomeSectionResource extends Resource
{
    protected static ?string $model = HomeSection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = 'Loja online';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Página inicial';

    protected static ?string $modelLabel = 'seção da home';

    protected static ?string $pluralModelLabel = 'seções da página inicial';

    public const TYPES = [
        'hero' => 'Banner grande com título, texto e botão',
        'slideshow' => 'Banner / carrossel de banners (só imagem)',
        'image_tiles' => 'Blocos com imagem, título e botão (lado a lado)',
        'marquee' => 'Faixa de frases rolando',
        'text_row' => 'Colunas de texto (diferenciais da loja)',
        'collection_list' => 'Carrossel de coleções',
        'product_list' => 'Vitrine de produtos de uma coleção',
        'benefits' => 'Faixa de benefícios (frete, PIX, parcelas, retirada)',
        'brand_list' => 'Compre por marca (cartões das marcas)',
        'about' => 'Sobre nós (foto da loja + texto)',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->label('Tipo de seção')->options(self::TYPES)->required()->live(),
            TextInput::make('title')->label('Título exibido (opcional)'),

            Select::make('settings.placement')->label('Banners de qual posição')->options(fn () => BannerResource::placements())
                ->visible(fn (Get $get) => $get('type') === 'slideshow')->required(fn (Get $get) => $get('type') === 'slideshow')
                ->helperText('Cadastre/edite as imagens em Marketing → Banners.'),
            TextInput::make('settings.autoplay')->label('Trocar banner a cada (milissegundos)')->numeric()->minValue(2500)->placeholder('6000 = 6 segundos; vazio = não troca sozinho')
                ->visible(fn (Get $get) => $get('type') === 'slideshow'),

            Select::make('settings.category_ids')->label('Coleções (na ordem)')->multiple()->options(fn () => Category::orderBy('name')->pluck('name', 'id'))
                ->visible(fn (Get $get) => $get('type') === 'collection_list')->required(fn (Get $get) => $get('type') === 'collection_list')->columnSpanFull(),

            Select::make('settings.category_id')->label('Produtos da coleção')->options(fn () => Category::orderBy('name')->pluck('name', 'id'))
                ->visible(fn (Get $get) => $get('type') === 'product_list')->required(fn (Get $get) => $get('type') === 'product_list')
                ->helperText('A ordem dos produtos é a da coleção (Catálogo → Coleções → arraste).'),
            TextInput::make('settings.limit')->label('Quantidade de produtos')->numeric()->default(12)
                ->visible(fn (Get $get) => $get('type') === 'product_list'),
            TextInput::make('settings.view_all_label')->label('Texto do link "ver todos" (vazio = sem link)')->placeholder('Ver todos')
                ->visible(fn (Get $get) => $get('type') === 'product_list'),

            // Banner grande com texto
            ImageField::make('settings.image_desktop', 'Imagem para computador (ideal 1920×1080)', 'home', 1920)
                ->visible(fn (Get $get) => $get('type') === 'hero')->required(fn (Get $get) => $get('type') === 'hero'),
            ImageField::make('settings.image_mobile', 'Imagem para celular (opcional, vertical 828×1200)', 'home', 828)
                ->visible(fn (Get $get) => $get('type') === 'hero'),
            Textarea::make('settings.text')->label('Texto abaixo do título')->rows(2)
                ->visible(fn (Get $get) => $get('type') === 'hero'),
            TextInput::make('settings.button')->label('Texto do botão')->placeholder('VER MAIS VENDIDOS')
                ->visible(fn (Get $get) => $get('type') === 'hero'),
            TextInput::make('settings.link')->label('Link do botão')->placeholder('/collections/mais-vendidos')
                ->visible(fn (Get $get) => $get('type') === 'hero'),
            // Sobre nós: foto da loja + texto
            ImageField::make('settings.image', 'Foto (horizontal, ideal 1800×800)', 'home', 1800)
                ->visible(fn (Get $get) => $get('type') === 'about')->required(fn (Get $get) => $get('type') === 'about'),
            TextInput::make('settings.eyebrow')->label('Texto pequeno acima do título')->placeholder('SOBRE NÓS')
                ->visible(fn (Get $get) => $get('type') === 'about'),
            Textarea::make('settings.about_text')->label('Texto (deixe uma linha em branco entre os parágrafos)')->rows(6)->columnSpanFull()
                ->visible(fn (Get $get) => $get('type') === 'about')->required(fn (Get $get) => $get('type') === 'about'),
            TextInput::make('settings.about_button')->label('Texto do botão (opcional)')->placeholder('FALE COM A GENTE')
                ->visible(fn (Get $get) => $get('type') === 'about'),
            TextInput::make('settings.about_link')->label('Link do botão')->placeholder('/policies/contact-information')
                ->visible(fn (Get $get) => $get('type') === 'about'),

            Select::make('settings.align')->label('Posição do texto')->options(['left' => 'Embaixo, à esquerda', 'center' => 'Centralizado'])->default('left')
                ->visible(fn (Get $get) => $get('type') === 'hero'),

            // Blocos com imagem
            Repeater::make('settings.tiles')->label('Blocos')->columnSpanFull()->columns(2)->defaultItems(2)->maxItems(4)
                ->schema([
                    ImageField::make('image', 'Imagem (quadrada ou vertical, ideal 1000×1100)', 'home', 1100)->required()->columnSpanFull(),
                    TextInput::make('title')->label('Título'),
                    TextInput::make('text')->label('Texto'),
                    TextInput::make('button')->label('Texto do botão'),
                    TextInput::make('link')->label('Link')->placeholder('/collections/eucerin'),
                ])
                ->visible(fn (Get $get) => $get('type') === 'image_tiles'),

            // Faixa rolando
            Textarea::make('settings.phrases')->label('Frases (uma por linha)')->rows(4)->columnSpanFull()
                ->visible(fn (Get $get) => $get('type') === 'marquee')->required(fn (Get $get) => $get('type') === 'marquee'),

            // Colunas de texto
            Repeater::make('settings.items')->label('Colunas')->columnSpanFull()->columns(2)->defaultItems(3)->maxItems(4)
                ->schema([
                    TextInput::make('title')->label('Título')->required(),
                    TextInput::make('text')->label('Texto'),
                ])
                ->visible(fn (Get $get) => $get('type') === 'text_row'),

            Toggle::make('is_active')->label('Ativa')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        $forget = fn () => Cache::forget('home.sections');

        return $table
            ->reorderable('position')
            ->defaultSort('position')
            ->paginated(false)
            ->description('Arraste para mudar a ordem das seções na página inicial.')
            ->columns([
                TextColumn::make('type')->label('Seção')->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state)->weight('medium'),
                TextColumn::make('detalhe')->label('Conteúdo')->state(function (HomeSection $r) {
                    $s = $r->settings ?? [];

                    return match ($r->type) {
                        'slideshow' => 'Banners: '.(BannerResource::placements()[$s['placement'] ?? ''] ?? ($s['placement'] ?? '—')),
                        'collection_list' => Category::whereIn('id', $s['category_ids'] ?? [])->pluck('name')->implode(', '),
                        'product_list' => 'Coleção: '.(Category::find($s['category_id'] ?? 0)?->name ?? '—').' · '.($s['limit'] ?? 12).' produtos',
                        'hero' => ($r->title ?: 'Banner').(!empty($s['button']) ? ' · botão: '.$s['button'] : ''),
                        'image_tiles' => collect($s['tiles'] ?? [])->pluck('title')->filter()->implode(' · '),
                        'marquee' => str_replace("\n", ' · ', trim((string) ($s['phrases'] ?? ''))),
                        'text_row' => collect($s['items'] ?? [])->pluck('title')->implode(' · '),
                        'about' => $r->title ?: 'Sobre nós',
                        default => '—',
                    };
                })->wrap(),
                TextColumn::make('title')->label('Título')->placeholder('—'),
                ToggleColumn::make('is_active')->label('Ativa')->afterStateUpdated($forget),
            ])
            ->headerActions([CreateAction::make()->label('Nova seção')->after($forget)])
            ->recordActions([EditAction::make()->after($forget), DeleteAction::make()->after($forget)])
            ->reorderRecordsTriggerAction(fn ($action) => $action->after($forget));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageHomeSections::route('/')];
    }
}
