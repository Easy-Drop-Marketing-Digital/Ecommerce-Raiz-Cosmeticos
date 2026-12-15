@extends('emails.layout')
@section('preheader', 'Nova mensagem de '.$msg->name.' pelo formulário de contato.')
@section('content')
<h1 style="font-size:20px;margin:0 0 8px;">Nova mensagem pelo site</h1>
<p style="margin:0 0 14px;">Alguém escreveu pelo formulário da página Contato. Para responder, use o e-mail ou o WhatsApp abaixo.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse;">
    <tr><td style="padding:6px 0;color:#777;width:130px;">Nome</td><td style="padding:6px 0;font-weight:700;">{{ $msg->name }}</td></tr>
    <tr><td style="padding:6px 0;color:#777;">E-mail</td><td style="padding:6px 0;"><a href="mailto:{{ $msg->email }}">{{ $msg->email }}</a></td></tr>
    @if ($msg->phone)<tr><td style="padding:6px 0;color:#777;">WhatsApp</td><td style="padding:6px 0;"><a href="https://wa.me/55{{ preg_replace('/\D/', '', $msg->phone) }}">{{ $msg->phone }}</a></td></tr>@endif
    @if ($msg->order_number)<tr><td style="padding:6px 0;color:#777;">Pedido</td><td style="padding:6px 0;">#{{ $msg->order_number }}</td></tr>@endif
</table>
<div style="margin:16px 0;padding:14px 16px;background:#f7eeed;border-radius:8px;font-size:14px;line-height:1.6;white-space:pre-line;">{{ $msg->message }}</div>
@include('emails.partials.button', ['url' => url('/admin/contact-messages'), 'label' => 'Ver mensagens no admin', 'color' => '#111111'])
@endsection
