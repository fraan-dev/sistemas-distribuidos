<?php

namespace App\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Http::macro('sistaut', function (string $metodo, string $rota, array $dados = [], ?string $token = null): Response {
            $pedido = Http::acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(5);
            if ($token !== null) {
                $pedido->withToken($token);
            }

            try {
                $resposta = $pedido->send($metodo, rtrim(config('services.sistaut.url'), '/').$rota,
                    $dados === [] ? [] : ['json' => $dados]);
            } catch (ConnectionException $erro) {
                file_put_contents('php://stderr', "{$metodo} {$rota} 503".PHP_EOL);
                throw $erro;
            }

            file_put_contents('php://stderr', "{$metodo} {$rota} {$resposta->status()}".PHP_EOL);

            return $resposta;
        });
    }
}
