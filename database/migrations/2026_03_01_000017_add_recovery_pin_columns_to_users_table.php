<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('recovery_pin')->nullable()->after('password');
            $table->text('recoverable_password_encrypted')->nullable()->after('recovery_pin');
            $table->unsignedTinyInteger('recovery_failed_attempts')->default(0)->after('recoverable_password_encrypted');
            $table->timestamp('recovery_locked_until')->nullable()->after('recovery_failed_attempts');
        });

        $demoNames = [
            'admin',
            'organizer1', 'organizer2', 'organizer3', 'organizer4', 'organizer5',
            'customer1', 'customer2', 'customer3', 'customer4', 'customer5', 'customer6',
        ];

        $defaultPinHash = Hash::make('123456');
        $existingDemos = DB::table('users')->whereIn('name', $demoNames)->get();

        foreach ($existingDemos as $row) {
            if (Hash::check('password123', (string) $row->password) && empty($row->recovery_pin)) {
                DB::table('users')->where('id', $row->id)->update([
                    'recovery_pin' => $defaultPinHash,
                    'recoverable_password_encrypted' => Crypt::encryptString('password123'),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'recovery_pin',
                'recoverable_password_encrypted',
                'recovery_failed_attempts',
                'recovery_locked_until',
            ]);
        });
    }
};
