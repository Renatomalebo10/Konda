<?php

namespace App\Providers;

use App\Models\Ocorrencia;
use App\Models\User;
use App\Policies\OcorrenciaPolicy;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('admin-access', function (User $user) {
            return in_array($user->estado, ['ativo']);
        });

        Gate::define('gerir-ocorrencias', function (User $user) {
            return $user->temPermissao('gestao_ocorrencias');
        });

        Gate::define('atender-ocorrencias', function (User $user) {
            return $user->temPermissao('atender_ocorrencias');
        });

        Gate::define('validar-ocorrencias', function (User $user) {
            return $user->temPermissao('validar_ocorrencias');
        });

        Gate::define('encaminhar-ocorrencias', function (User $user) {
            return $user->temPermissao('encaminhar_ocorrencias');
        });

        Gate::define('gerir-usuarios', function (User $user) {
            return $user->temPermissao('gestao_usuarios');
        });

        Gate::define('gerir-entidades', function (User $user) {
            return $user->temPermissao('gestao_entidades');
        });

        Gate::define('gerir-categorias', function (User $user) {
            return $user->temPermissao('gestao_categorias');
        });

        Gate::define('visualizar-relatorios', function (User $user) {
            return $user->temPermissao('visualizar_relatorios');
        });

        Gate::define('visualizar-auditoria', function (User $user) {
            return $user->temPermissao('visualizar_auditoria');
        });

        Gate::define('gerir-configuracoes', function (User $user) {
            return $user->temPermissao('gestao_configuracoes');
        });
    }
}
