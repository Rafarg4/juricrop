<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // quién la cargó

            // Lote (carga manual)
            $table->string('lote', 30);
            $table->string('manzana', 30);
            $table->decimal('superficie', 12, 2)->nullable(); // m²

            // Condiciones
            $table->date('fecha_venta');
            $table->string('moneda', 3);
            $table->decimal('precio_total', 15, 2);
            $table->decimal('entrega_inicial', 15, 2)->default(0);
            $table->date('fecha_entrega')->nullable();
            $table->decimal('monto_financiado', 15, 2);
            $table->decimal('tasa_interes', 6, 3)->default(0); // % anual
            $table->unsignedSmallInteger('cantidad_cuotas');
            $table->decimal('monto_cuota', 15, 2);
            $table->decimal('total_intereses', 15, 2)->default(0);
            $table->date('fecha_primer_vencimiento');

            $table->string('estado', 20)->default('activa'); // activa | anulada
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['manzana', 'lote']);
        });

        Schema::create('cuotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->date('fecha_vencimiento');
            $table->decimal('capital', 15, 2);
            $table->decimal('interes', 15, 2)->default(0);
            $table->decimal('monto', 15, 2);
            $table->decimal('saldo_capital', 15, 2); // capital pendiente tras esta cuota
            $table->decimal('monto_pagado', 15, 2)->default(0);
            $table->string('estado', 20)->default('pendiente'); // pendiente | parcial | pagada
            $table->date('fecha_pago')->nullable();
            $table->timestamps();

            $table->unique(['venta_id', 'numero']);
            $table->index(['estado', 'fecha_vencimiento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuotas');
        Schema::dropIfExists('ventas');
    }
};
