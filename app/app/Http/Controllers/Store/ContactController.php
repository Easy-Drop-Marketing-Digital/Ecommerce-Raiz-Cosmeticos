<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\Mail\EmailService;
use Illuminate\Http\Request;

/** Formulário da página Contato: salva a mensagem e avisa a loja por e-mail. */
class ContactController extends Controller
{
    public function store(Request $request, EmailService $mail)
    {
        // Campo escondido: robôs preenchem, pessoas não veem. Finge sucesso e não salva nada.
        if (filled($request->input('website'))) {
            return back()->with('contact_ok', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'order_number' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ], [], [
            'name' => 'nome', 'email' => 'e-mail', 'phone' => 'WhatsApp', 'order_number' => 'número do pedido', 'message' => 'mensagem',
        ]);

        $msg = ContactMessage::create($data + ['ip' => $request->ip()]);

        $mail->send('admin_contact', setting('store.email'), 'Contato pelo site — '.$msg->name, ['msg' => $msg], $msg, force: true);

        return redirect(url()->previous().'#formulario-contato')->with('contact_ok', true);
    }
}
