<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            // Index for date filtering
            $table->index('data_hora');
            
            // Composite index for tenant-scoped date queries (common in Agenda)
            $table->index(['tenant_id', 'data_hora']);
            
            // Composite index for status-based filtering with date
            $table->index(['tenant_id', 'status', 'data_hora']);
        });

        Schema::table('pacientes', function (Blueprint $table) {
            // Index for name search (sorting and searching)
            $table->index('nome');
            
            // Composite index for tenant-scoped name search
            $table->index(['tenant_id', 'nome']);
        });

        Schema::table('users', function (Blueprint $table) {
            // Index for role-based queries (e.g., getting all dentists)
            $table->index(['tenant_id', 'role', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->dropIndex(['data_hora']);
            $table->dropIndex(['tenant_id', 'data_hora']);
            $table->dropIndex(['tenant_id', 'status', 'data_hora']);
        });

        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropIndex(['nome']);
            $table->dropIndex(['tenant_id', 'nome']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'role', 'name']);
        });
    }
};
