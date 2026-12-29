<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LoginLinks;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AdminRecovery extends Command
{
    protected $signature = 'antikor:secours {email : Adresse du compte antikor}';

    protected $description = 'Générer un lien de secours à usage unique pour un administrateur antikor';

    public function handle(LoginLinks $links): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user || ! $user->hasRole('antikor')) {
            $this->error('Aucun administrateur antikor ne correspond à cette adresse.');

            return self::FAILURE;
        }

        if (app()->isProduction() && parse_url(config('app.url'), PHP_URL_SCHEME) !== 'https') {
            $this->error('Configurez APP_URL en HTTPS avant de générer un lien de secours.');

            return self::FAILURE;
        }

        $url = $links->issue($user, recovery: true);
        Log::notice('Lien de secours généré en console.', ['user_id' => $user->id]);
        $this->warn('Lien confidentiel à usage unique, valable '.LoginLinks::MINUTES.' minutes. Ne le partagez pas.');
        $this->line($url);

        return self::SUCCESS;
    }
}
