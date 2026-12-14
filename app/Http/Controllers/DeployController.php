<?php

namespace App\Http\Controllers;

use Database\Seeders\AdminUserSeeder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class DeployController extends Controller
{
    /**
     * Nach einem SFTP-Upload gibt es ohne SSH keinen anderen Weg, migrate
     * und die *:cache-Kommandos auszulösen. Der Key aus DEPLOY_KEY ersetzt
     * die fehlende SSH-Authentifizierung; hash_equals verhindert Timing-Angriffe.
     */
    public function __invoke(Request $request, string $key): Response
    {
        $expected = (string) config('fail4free.deploy_key');

        abort_if($expected === '' || ! hash_equals($expected, $key), 404);

        Log::info('Deploy ausgelöst', ['ip' => $request->ip()]);

        $output = '';

        foreach ([
            ['migrate', ['--force' => true]],
            ['db:seed', ['--class' => AdminUserSeeder::class, '--force' => true]],
            ['config:cache', []],
            ['route:cache', []],
            ['view:cache', []],
        ] as [$command, $arguments]) {
            Artisan::call($command, $arguments);
            $output .= "\$ php artisan {$command}\n".Artisan::output()."\n";
        }

        Log::info('Deploy abgeschlossen', ['ip' => $request->ip()]);

        return response($output)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
