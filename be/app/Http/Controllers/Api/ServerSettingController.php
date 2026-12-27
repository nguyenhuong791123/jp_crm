<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServerSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServerSettingController extends Controller
{
    public function index(Request $request)
    {
        $q = ServerSetting::query();
        if ($kind = $request->get('kind')) $q->where('kind', $kind);
        return response()->json(['status' => 'ok', 'data' => $q->get()]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateSetting($request);

        if (!empty($validated['is_default'])) {
            ServerSetting::where('kind', $validated['kind'])->update(['is_default' => false]);
        }

        $password = $validated['password'] ?? '';
        unset($validated['password']);
        $validated['state_version'] = 1;

        $setting = ServerSetting::create($validated);
        if ($password !== '') {
            $setting->password = $password;
            $setting->save();
        }

        return response()->json(['status' => 'ok', 'data' => $setting], 201);
    }

    public function show(int $id)
    {
        $s = ServerSetting::findOrFail($id);
        return response()->json(['status' => 'ok', 'data' => $s, 'state_version' => $s->state_version]);
    }

    public function update(Request $request, int $id)
    {
        $s = ServerSetting::findOrFail($id);
        $request->validate(['state_version' => 'required|integer']);
        if ((int)$request->state_version !== $s->state_version) {
            return response()->json(['status' => 'error', 'error' => ['code' => 'CONFLICT', 'message' => '競合しています']], 409);
        }

        $validated = $this->validateSetting($request, false);
        $password = $validated['password'] ?? null;
        unset($validated['password']);

        if (!empty($validated['is_default'])) {
            ServerSetting::where('kind', $s->kind)->where('id', '!=', $id)->update(['is_default' => false]);
        }

        $validated['state_version'] = $s->state_version + 1;
        $s->update($validated);

        if ($password !== null && $password !== '') {
            $s->password = $password;
            $s->save();
        }

        return response()->json(['status' => 'ok', 'data' => $s->fresh()]);
    }

    public function destroy(int $id)
    {
        ServerSetting::findOrFail($id)->delete();
        return response()->json(['status' => 'ok']);
    }

    public function test(int $id)
    {
        $s = ServerSetting::findOrFail($id);
        try {
            if ($s->kind === 'mail') {
                $transport = new \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport($s->host, (int)$s->port);
                $transport->start();
                $transport->stop();
                return response()->json(['status' => 'ok', 'message' => 'SMTP接続成功']);
            } elseif ($s->kind === 'file') {
                $sftp = new \phpseclib3\Net\SFTP($s->host, (int)$s->port, 10);
                $ok = $sftp->login($s->username, $s->getDecryptedPassword() ?? '');
                if (!$ok) throw new \RuntimeException('SFTP認証失敗');
                return response()->json(['status' => 'ok', 'message' => 'SFTP接続成功']);
            }
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'error' => ['message' => '接続テスト失敗: ' . $e->getMessage()]], 422);
        }
        return response()->json(['status' => 'error', 'error' => ['message' => '未対応のkindです']], 400);
    }

    private function validateSetting(Request $request, bool $required = true): array
    {
        $r = $required ? 'required' : 'sometimes';
        return $request->validate([
            'kind' => "{$r}|in:mail,file",
            'name' => "{$r}|string|max:100",
            'host' => "{$r}|string|max:255",
            'port' => "{$r}|integer",
            'protocol' => "{$r}|string",
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:500',
            'from_address' => 'nullable|email|max:255',
            'from_name' => 'nullable|string|max:100',
            'base_path' => 'nullable|string|max:500',
            'options' => 'nullable|array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);
    }
}