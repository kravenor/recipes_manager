<?php

namespace App\Support;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Contracts\Foundation\Application;
use Matchish\ScoutElasticSearch\ElasticSearch\Config\Config;

/**
 * Limita l'attesa di Elasticsearch: se è lento o bloccato, chi usa l'app non deve aspettare minuti.
 */
class SearchTimeouts
{
    private const CONNECT_SECONDS = 1;

    private const REQUEST_SECONDS = 3;

    public static function register(Application $app): void
    {
        // Da console i tempi restano liberi: `scout:import` può richiedere di più
        if ($app->runningInConsole()) {
            return;
        }

        $app->bind(Client::class, function () {
            $builder = ClientBuilder::create()
                ->setHosts(Config::hosts())
                ->setSSLVerification(Config::sslVerification())
                ->setHttpClientOptions([
                    'connect_timeout' => self::CONNECT_SECONDS,
                    'timeout' => self::REQUEST_SECONDS,
                ]);

            if ($user = Config::user()) {
                $builder->setBasicAuthentication($user, Config::password());
            }

            return $builder->build();
        });
    }
}
