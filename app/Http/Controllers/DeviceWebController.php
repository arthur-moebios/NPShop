<?php

namespace App\Http\Controllers;

use App\Models\DeviceCode;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class DeviceWebController extends Controller
{
    public function form(Request $r)
    {
        $user = \Auth::user();

        // Se acabou de logar e tínhamos um code pendente, aprove aqui
        if ($user && $r->session()->has('pending_device_user_code')) {
            $code = $this->normalizeUserCode((string) $r->session()->pull('pending_device_user_code'));

            if ($code !== '') {
                $rec = DeviceCode::where('user_code', $code)
                    ->where('status', 'pending')
                    ->orderByDesc('id')
                    ->first();

                if ($rec) {
                    $rec->user_id     = $user->id;
                    $rec->status      = 'approved';
                    $rec->approved_at = now();
                    $rec->save();

                    Cache::forget("devstat:{$rec->device_id}");

                    return redirect()
                        ->route('devices.index')
                        ->with('status', 'Dispositivo aprovado com sucesso!');
                }
            }
        }

        return view('auth.device-code', [
            'q' => (string) $r->query('q', ''),
        ]);
    }

    public function approve(Request $r)
    {
        $r->validate(
            [
                'user_code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{4}-?[A-Za-z0-9]{4}$/'],
            ],
            [
                'user_code.required' => 'Informe o código exibido no console.',
                'user_code.regex' => 'Código inválido. Use o formato ABCD-EFGH.',
            ]
        );

        $user = \Auth::user(); // SEMPRE via Auth

        if (!$user) {
            return back()->with('error', 'Faça login para aprovar o dispositivo.');
        }

        $code = $this->normalizeUserCode((string) $r->input('user_code'));

        $rec = DeviceCode::where('user_code', $code)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        if (!$rec) {
            return back()->with('error', 'Código inválido ou expirado.');
        }

        $rec->status      = 'approved';
        $rec->user_id     = $user->id;
        $rec->approved_at = now();
        $rec->save();

        Cache::forget("devstat:{$rec->device_id}");

        return redirect()
            ->route('devices.index')
            ->with('status', 'Dispositivo aprovado com sucesso.');
    }

    public function qrAuto(Request $r)
    {
        $code = $this->normalizeUserCode((string) $r->query('code', ''));

        if ($code === '') {
            return redirect()
                ->route('device.form')
                ->withErrors(['user_code' => 'Código ausente']);
        }

        $user = \Auth::user();

        // Não logado → guarda apenas o code na sessão
        if (!$user) {
            $r->session()->put('pending_device_user_code', $code);

            return redirect()
                ->route('login')
                ->with('info', 'Faça login para autorizar o dispositivo.');
        }

        // Já logado → aprova imediatamente
        $rec = DeviceCode::where('user_code', $code)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        if (!$rec) {
            return redirect()
                ->route('device.form')
                ->withErrors(['user_code' => 'Código não encontrado ou expirado']);
        }

        $rec->user_id     = $user->id;
        $rec->status      = 'approved';
        $rec->approved_at = now();
        $rec->save();

        Cache::forget("devstat:{$rec->device_id}");

        return redirect()
            ->route('devices.index')
            ->with('status', 'Dispositivo aprovado com sucesso!');
    }

    public function scanPage()
    {
        return view('devices.scan');
    }

    public function userCodeStatus(Request $r)
    {
        $code = $this->normalizeUserCode((string) $r->query('code', ''));

        if ($code === '') {
            return response()->json([
                'ok'    => false,
                'error' => 'missing_code',
            ], 400);
        }

        $rec = DeviceCode::where('user_code', $code)
            ->orderByDesc('id')
            ->first();

        if (!$rec) {
            return response()->json([
                'ok'       => true,
                'status'   => 'unknown',
                'approved' => false,
            ]);
        }

        $status   = strtolower((string) $rec->status);
        $approved = in_array($status, ['approved', 'active', 'enabled', 'ok'], true);

        $user = \Auth::user();

        // Só considera aprovado se pertencer ao usuário autenticado
        $sameUser = $user && ((int) $rec->user_id === (int) $user->id);

        return response()
            ->json([
                'ok'       => true,
                'status'   => $status,
                'approved' => $approved && $sameUser,
            ])
            ->header('Cache-Control', 'no-store');
    }

    private function normalizeUserCode(string $raw): string
    {
        $compact = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $raw));
        if (preg_match('/^[A-Z0-9]{8}$/', $compact) !== 1) {
            return '';
        }

        return substr($compact, 0, 4) . '-' . substr($compact, 4, 4);
    }
}
