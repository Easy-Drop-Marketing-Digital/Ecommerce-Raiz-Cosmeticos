<?php

namespace App\Filament\Resources\ProductReviews\Pages;

use App\Filament\Concerns\ReviewsSwitch;
use App\Filament\Resources\ProductReviews\ProductReviewResource;
use Filament\Resources\Pages\ManageRecords;

class ManageProductReviews extends ManageRecords
{
    use ReviewsSwitch;

    protected static string $resource = ProductReviewResource::class;

    protected ?string $heading = 'Avaliações por produto';

    protected function getHeaderActions(): array
    {
        return [$this->reviewsSwitchAction()];
    }
}
