<?php

namespace App\Http\Controllers;

use App\Services\Storage\OneDriveProvider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OneDriveController extends Controller
{
    private const IMPORT_DISABLED_MESSAGE = 'Importação de jogos via OneDrive está temporariamente desabilitada. O login Microsoft permanece disponível apenas para saves enquanto corrigimos os problemas atuais de Google Drive e OneDrive.';

    public function __construct(
        private OneDriveProvider $provider
    )
    {
    }

    public function redirectToOneDrive(Request $request)
    {
        if (!\App\Support\OAuthProviderConfig::isReady('onedrive')
            || trim((string) config('services.onedrive.redirect_uri')) === '') {
            return redirect()->route('settings.index')->with('error', 'OAuth do OneDrive ainda não foi configurado neste ambiente.');
        }

        return redirect()->away(
            $this->provider->authUrl($request)
        );
    }

    public function handleOneDriveCallback(Request $request)
    {
        try {
            $this->provider->handleOAuthCallback($request, \Auth::user());
        } catch (\Throwable $e) {
            $oauthError = 'oauth_callback_failed';
            $aadstsCode = null;
            $httpStatus = null;

            if ($e instanceof \Illuminate\Http\Client\RequestException) {
                $response = $e->response;
                $httpStatus = $response->status();
                $oauthError = (string) $response->json('error', 'oauth_http_error');
                $codes = $response->json('error_codes', []);
                $aadstsCode = is_array($codes) && isset($codes[0])
                    ? (string) $codes[0]
                    : null;
                if (!$aadstsCode && preg_match('/AADSTS[0-9]+/', (string) $response->json('error_description', ''), $match)) {
                    $aadstsCode = $match[0];
                }
            }

            $oauthError = preg_replace('/[^a-zA-Z0-9_.-]/', '', $oauthError) ?: 'oauth_http_error';
            \Log::warning('OneDrive OAuth callback failed', [
                'user_id' => (int) (\Auth::id() ?? 0),
                'exception' => get_class($e),
                'oauth_error' => $oauthError,
                'aadsts_code' => $aadstsCode,
                'http_status' => $httpStatus,
            ]);

            $message = match ($oauthError) {
                'invalid_client' => 'O Client ID ou o Client Secret do OneDrive não corresponde a este aplicativo. Confira as credenciais no Entra e tente novamente.',
                'invalid_grant' => 'A autorização do OneDrive expirou ou o callback não corresponde. Tente conectar novamente e confira a URI de redirecionamento.',
                'unauthorized_client' => 'Este aplicativo Microsoft não aceita este tipo de conta. Confira os tipos de conta suportados no Entra.',
                default => 'Não foi possível conectar ao OneDrive. Código OAuth: ' . $oauthError . ($aadstsCode ? ' (' . $aadstsCode . ')' : '') . '.',
            };

            return redirect()->route('settings.index')->with('error', $message);
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'Conectado ao OneDrive com sucesso!');
    }

    public function disconnectOneDrive()
    {
        $this->provider->disconnect(\Auth::user());

        return redirect()
            ->route('settings.index')
            ->with('success', 'Conexão com OneDrive removida.');
    }

    public function onedriveUploadBytesForUser(int $userId, string $bytes, string $filename, array $pathSegments): ?array
    {
        $user = User::find($userId);
        return $user
            ? $this->provider->uploadBytesForUser($user, $bytes, $filename, $pathSegments)
            : null;
    }

    public function onedriveFileExists(int $userId, string $fileId): bool
    {
        $user = User::find($userId);
        return $user ? $this->provider->fileExists($user, $fileId) : false;
    }

    public function getOnedriveFileStream(int $userId, string $fileId)
    {
        $user = User::find($userId);
        return $user ? $this->provider->getFileStream($user, $fileId) : null;
    }

    public function getOnedriveFileSize(int $userId, string $fileId): int
    {
        $user = User::find($userId);
        if (!$user) {
            return 0;
        }

        return $this->provider->getFileMeta($user, $fileId)?->size ?? 0;
    }

    public function listFolders(Request $request)
    {
        if ($disabled = $this->gameImportDisabledResponse($request)) {
            return $disabled;
        }

        $folders = $this->provider->listFolders(
            \Auth::user(),
            $request->input('parentId', 'root')
        );

        return response()->json([
            'files' => $folders
        ]);
    }

    public function browseFolders(Request $request)
    {
        if ($disabled = $this->gameImportDisabledResponse($request)) {
            return $disabled;
        }

        return view('onedrive.browse', [
            'parentId' => $request->input('parentId', 'root'),
            'currentFolder' => $this->provider->getFolderMeta(
                \Auth::user(),
                $request->input('parentId')
            )
        ]);
    }

    public function processFolder(Request $request)
    {
        if ($disabled = $this->gameImportDisabledResponse($request)) {
            return $disabled;
        }

        $request->validate([
            'folder_path' => 'nullable|string' // Permite enviar ID ou Path
        ]);

        // Fallback: se não vier folder_path, tenta folder_id (compatibilidade)
        $target = $request->input('folder_path') ?? $request->input('folder_id');

        if (!$target) {
            return response()->json(['message' => 'Nenhuma pasta especificada.'], 422);
        }

        \Log::info("OneDrive: Recebida solicitação de scan", [
            'user' => \Auth::id(),
            'target' => $target
        ]);

        try {
            $user = \Auth::user();
            if (!$user) return response()->json(['message' => 'Unauthorized'], 401);

            $jobId = (string)\Illuminate\Support\Str::uuid();

            // Se o driver for 'sync', usamos dispatchAfterResponse para tentar retornar o ID antes de processar
            // Isso evita 503/Timeout no browser, pois a request fecha antes do trabalho pesado começar.
            if (config('queue.default') === 'sync') {
                 \App\Jobs\ScanOneDriveFolderJob::dispatchAfterResponse(
                    $jobId,
                    $user->id,
                    $target
                );
            } else {
                 \App\Jobs\ScanOneDriveFolderJob::dispatch(
                    $jobId,
                    $user->id,
                    $target
                )->onQueue('default');
            }

            return response()->json([
                'message' => 'Scan do OneDrive iniciado em segundo plano.',
                'job_id'  => $jobId,
            ]);

        } catch (\Throwable $e) {
            \Log::error('OneDrive scan dispatch failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Erro interno ao iniciar scan: ' . $e->getMessage(),
            ], 500);
        }
    }


    private function gameImportDisabledResponse(Request $request)
    {
        if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
            return response()->json([
                'ok' => false,
                'import_enabled' => false,
                'message' => self::IMPORT_DISABLED_MESSAGE,
            ], 503);
        }

        return redirect()
            ->route('settings.index')
            ->with('warning', self::IMPORT_DISABLED_MESSAGE);
    }
}
