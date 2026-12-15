<?php

namespace Tests\Feature;

use App\Filament\Resources\HomeSections\Pages\ManageHomeSections;
use App\Models\HomeSection;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Abre o editor de cada tipo novo de seção da home (estilo Evora) e salva sem erro. */
class HomeSectionsEditorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_new_section_types_open_and_save_in_admin(): void
    {
        $this->actingAs(User::create(['name' => 'Dona', 'email' => 'dona-'.uniqid().'@example.com', 'password' => 'senha-de-teste-123', 'role' => 'owner']));

        $sections = [
            HomeSection::create(['type' => 'hero', 'title' => 'Banner', 'is_active' => true, 'position' => 90, 'settings' => ['image_desktop' => 'home/teste.webp', 'text' => 'Oi', 'button' => 'Ver', 'link' => '/collections/x', 'align' => 'left']]),
            HomeSection::create(['type' => 'image_tiles', 'title' => 'Blocos', 'is_active' => true, 'position' => 91, 'settings' => ['tiles' => [['image' => 'home/bloco.webp', 'title' => 'A', 'link' => '/']]]]),
            HomeSection::create(['type' => 'marquee', 'title' => 'Faixa', 'is_active' => true, 'position' => 92, 'settings' => ['phrases' => "um\ndois"]]),
            HomeSection::create(['type' => 'text_row', 'title' => 'Textos', 'is_active' => true, 'position' => 93, 'settings' => ['items' => [['title' => 'A', 'text' => 'B']]]]),
        ];

        foreach ($sections as $s) {
            Livewire::test(ManageHomeSections::class)
                ->callAction(TestAction::make('edit')->table($s), ['title' => $s->title.' editado'])
                ->assertHasNoActionErrors();
            $this->assertSame($s->title.' editado', $s->fresh()->title);
        }
    }
}
