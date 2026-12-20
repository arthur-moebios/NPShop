<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FtpController extends Controller
{
    /**
     * Cria uma conta FTP usando a API do cPanel.
     */

    public function createFtpForExistingUsers()
    {
        $users = User::all(); // Busca todos os usuários
        foreach ($users as $user) {
            app(FtpController::class)->createFtpAccount($user);
        }
        return "Contas FTP criadas!";
    }

    public function createFtpAccount(User $user)
    {
        // Caminho da pasta para o usuário
        $userFolder = "saves/{$user->id}";

        // Verifica se a pasta existe, senão cria
        if (!Storage::exists($userFolder)) {
            Storage::makeDirectory($userFolder, 0755, true); // Cria com permissões 755 recursivamente
        }

        $ftpUsername = $user->username; // Nome único para a conta FTP
        $ftpPassword = $user->username; // Senha do FTP enviada no formulário
        $ftpQuota = 50; // Quota em MB

        // Caminho do diretório FTP
        $ftpHomeDir = "/example.com/storage/saves/{$user->id}/";

        // Dados do cPanel
        $cpanelUser = (string) config('services.cpanel.user', '');
        $cpanelPass = (string) config('services.cpanel.password', '');
        $cpanelDomain = (string) config('services.cpanel.domain', '');
        $cpanelFTPDomain = '@' . $cpanelDomain;

        // URL da API do cPanel
        $apiUrl = "https://{$cpanelDomain}:2083/json-api/cpanel";

        // Parâmetros para criar a conta FTP
        $params = http_build_query([
            'cpanel_jsonapi_user' => $cpanelUser,
            'cpanel_jsonapi_apiversion' => 2,
            'cpanel_jsonapi_module' => 'Ftp',
            'cpanel_jsonapi_func' => 'addftp',
            'user' => $ftpUsername.$cpanelFTPDomain,
            'pass' => $ftpPassword,
            'quota' => $ftpQuota,
            'homedir' => $ftpHomeDir
        ]);

        // Requisição HTTP para a API do cPanel
        $response = file_get_contents(
            "{$apiUrl}?{$params}",
            false,
            stream_context_create([
                "http" => [
                    "header" => "Authorization: Basic " . base64_encode("{$cpanelUser}:{$cpanelPass}")
                ]
            ])
        );

        // Decodifica o JSON retornado
        $result = json_decode($response, true);

        // Verifica a resposta
        if (isset($result['cpanelresult']['data'][0]['result']) && $result['cpanelresult']['data'][0]['result'] == 1) {
            return back()->with('success', 'Conta FTP criada com sucesso!');
        }

        return back()->with('error', 'Erro ao criar a conta FTP: ' . ($result['cpanelresult']['data'][0]['reason'] ?? 'Desconhecido'));
    }
}
