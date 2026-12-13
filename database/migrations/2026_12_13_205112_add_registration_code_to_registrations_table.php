<?php

use App\Models\Registration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adiciona um identificador codificado único (`registration_code`) às matrículas,
 * desacoplando o código exibido do ID sequencial interno da base de dados.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('registrations', 'registration_code')) {
            Schema::table('registrations', function (Blueprint $table): void {
                $table->string('registration_code', 32)->nullable()->unique()->after('id');
            });
        }

        // Preenche matrículas já existentes com códigos únicos no formato MAT-AAAA-XXXXXX
        DB::table('registrations')
            ->whereNull('registration_code')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $code = Registration::generateRegistrationCode($row->academic_year ?? null);
                    DB::table('registrations')
                        ->where('id', $row->id)
                        ->update(['registration_code' => $code]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('registrations', 'registration_code')) {
            Schema::table('registrations', function (Blueprint $table): void {
                $table->dropUnique(['registration_code']);
                $table->dropColumn('registration_code');
            });
        }
    }
};
