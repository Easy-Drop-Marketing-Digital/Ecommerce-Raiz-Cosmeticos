<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Página de vendas de cada produto (selos, abas da descrição, "Complete seu ritual" e os blocos
 * de vendas abaixo da compra: texto, imagem + texto, colunas, ingredientes, provas, comparação, dúvidas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('sales_page')->nullable()->after('specs');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('sales_page'));
    }
};
