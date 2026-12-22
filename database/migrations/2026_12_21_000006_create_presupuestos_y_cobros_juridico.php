<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jurídico: presupuestos a clientes (imprimibles) y pagos de clientes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presupuestos', function (Blueprint $table) {
            $table->id(); // también es el N° de presupuesto
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->unsignedSmallInteger('validez_dias')->default(15);
            $table->string('asunto');
            $table->string('moneda', 3)->default('PYG');
            $table->decimal('total', 15, 2)->default(0);
            $table->text('observaciones')->nullable();
            $table->string('estado', 20)->default('pendiente'); // pendiente | aceptado | rechazado
            $table->timestamps();

            $table->index(['estado', 'fecha']);
        });

        Schema::create('presupuesto_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presupuesto_id')->constrained('presupuestos')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->string('descripcion');
            $table->decimal('cantidad', 10, 2)->default(1);
            $table->decimal('precio', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('cobros_juridico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('presupuesto_id')->nullable()->constrained('presupuestos')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->string('moneda', 3)->default('PYG');
            $table->decimal('monto', 15, 2);
            $table->string('medio', 20);
            $table->string('comprobante', 60)->nullable();
            $table->string('concepto');
            $table->string('observacion')->nullable();
            $table->timestamps();

            $table->index(['fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cobros_juridico');
        Schema::dropIfExists('presupuesto_items');
        Schema::dropIfExists('presupuestos');
    }
};
