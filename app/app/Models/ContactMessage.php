<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Mensagem do formulário da página Contato (Admin → Vendas → Mensagens de contato) */
class ContactMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['read_at' => 'datetime'];
}
