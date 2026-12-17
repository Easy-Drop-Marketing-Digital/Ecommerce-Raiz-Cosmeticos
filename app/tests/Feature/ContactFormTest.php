<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\EmailLog;
use App\Models\Page;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use DatabaseTransactions;

    public function test_contact_page_shows_form_and_store_address(): void
    {
        Page::updateOrCreate(['slug' => 'contact-information'], [
            'title' => 'Contato', 'is_active' => true,
            'content' => file_get_contents(database_path('seeders/pages/contact-information.html')),
        ]);

        $this->get('/policies/contact-information')->assertOk()
            ->assertSee('Envie sua mensagem')
            ->assertSee('Nosso endereço')
            ->assertSee('Rua Pública 06, 10')
            ->assertDontSee('Endereço administrativo');
    }

    public function test_message_is_saved_and_store_is_notified(): void
    {
        Mail::fake();

        $this->from('/policies/contact-information')->post('/contato', [
            'name' => 'Maria Teste', 'email' => 'maria@example.com', 'phone' => '(31) 99999-0000',
            'message' => 'Quero saber sobre o kit firmeza.',
        ])->assertRedirect()->assertSessionHas('contact_ok');

        $this->assertDatabaseHas('contact_messages', ['email' => 'maria@example.com', 'read_at' => null]);
        $this->assertTrue(EmailLog::where('template', 'admin_contact')->where('to', setting('store.email'))->exists());
    }

    public function test_invalid_message_is_rejected_and_bots_are_ignored(): void
    {
        $this->post('/contato', ['name' => '', 'email' => 'x', 'message' => ''])->assertSessionHasErrors(['name', 'email', 'message']);

        $before = ContactMessage::count();
        $this->post('/contato', ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'spam spam', 'website' => 'http://x'])
            ->assertSessionHas('contact_ok');
        $this->assertSame($before, ContactMessage::count());
    }
}
