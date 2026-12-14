<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RotateSecurityTokens extends Command
{
    protected $signature = 'security:rotate-tokens';

    protected $description = 'Revoca tokens de acceso, códigos OTP y enlaces de activación vigentes.';

    public function handle(): int
    {
        $activaciones = User::whereNotNull('activation_token_hash')->update([
            'activation_token_hash' => null,
            'activation_token_expira_en' => null,
        ]);

        $otps = User::whereNotNull('otp_codigo_hash')
            ->orWhereNotNull('otp_bloqueado_hasta')
            ->update([
                'otp_codigo_hash' => null,
                'otp_expira_en' => null,
                'otp_intentos' => 0,
                'otp_bloqueado_hasta' => null,
            ]);

        $tokens = DB::table('personal_access_tokens')->delete();

        $this->info("Rotación completada: {$activaciones} activaciones y {$otps} OTP invalidados; {$tokens} tokens revocados.");

        return self::SUCCESS;
    }
}
