<?php

namespace App\Filament\Concerns;

use App\Models\Product;
use App\Models\Setting;
use App\Support\PageCache;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Chave geral "avaliações na loja" (liga/desliga em todos os produtos de uma vez) */
trait ReviewsSwitch
{
    protected function reviewsSwitchAction(): Action
    {
        return Action::make('chaveGeral')
            ->label(fn () => Product::reviewsOnSite() ? 'Desativar avaliações na loja toda' : 'Ativar avaliações na loja toda')
            ->icon(fn () => Product::reviewsOnSite() ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedEye)
            ->color(fn () => Product::reviewsOnSite() ? 'danger' : 'success')
            ->requiresConfirmation()
            ->modalHeading(fn () => Product::reviewsOnSite() ? 'Desativar avaliações na loja toda?' : 'Ativar avaliações na loja toda?')
            ->modalDescription(fn () => Product::reviewsOnSite()
                ? 'Nenhuma avaliação vai aparecer no site, em nenhum produto. Elas continuam guardadas aqui e voltam quando você ativar de novo.'
                : 'As avaliações publicadas voltam a aparecer no site, nos produtos que estão com avaliações ativadas.')
            ->action(function () {
                $on = ! Product::reviewsOnSite();
                Setting::set('reviews.enabled', $on ? '1' : '0');
                PageCache::flush();
                Notification::make()->title($on ? 'Avaliações ativadas na loja' : 'Avaliações desativadas na loja')->success()->send();
            });
    }

    public function getSubheading(): ?string
    {
        return Product::reviewsOnSite()
            ? 'Avaliações ativadas na loja: aparecem nos produtos que estão com avaliações ligadas.'
            : '⚠ Avaliações DESATIVADAS na loja toda: nenhuma aparece no site agora.';
    }
}
