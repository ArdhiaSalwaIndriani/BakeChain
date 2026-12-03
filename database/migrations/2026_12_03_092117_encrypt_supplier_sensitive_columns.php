<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['kontak', 'telepon', 'alamat'];

    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->text('kontak')->nullable()->change();
            $table->text('telepon')->nullable()->change();
            $table->text('alamat')->nullable()->change();
        });

        DB::table('suppliers')->orderBy('id')->get()->each(function ($row) {
            $update = [];

            foreach (self::COLUMNS as $column) {
                $value = $row->{$column};

                if ($value === null) {
                    continue;
                }

                if ($value === '') {
                    $update[$column] = null;
                    continue;
                }

                if (! $this->isEncrypted($value)) {
                    $update[$column] = Crypt::encryptString($value);
                }
            }

            if ($update !== []) {
                DB::table('suppliers')->where('id', $row->id)->update($update);
            }
        });
    }

    public function down(): void
    {
        DB::table('suppliers')->orderBy('id')->get()->each(function ($row) {
            $plain = [];

            foreach (self::COLUMNS as $column) {
                $value = $row->{$column};

                if ($value !== null && $this->isEncrypted($value)) {
                    $plain[$column] = Crypt::decryptString($value);
                }
            }

            if ($plain !== []) {
                DB::table('suppliers')->where('id', $row->id)->update($plain);
            }
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('kontak')->nullable()->change();
            $table->string('telepon', 30)->nullable()->change();
            $table->string('alamat', 1000)->nullable()->change();
        });
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};