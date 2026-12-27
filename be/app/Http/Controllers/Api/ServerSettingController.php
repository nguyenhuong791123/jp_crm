<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServerSetting;
use Illuminate\Http\Request;

class ServerSettingController extends Controller
{
    /**
     * プライベートIPレンジおよびSSRFリスクのあるホストを拒否する。
     * RFC1918 / RFC5735 / ループバック / リンクローカル / IPv6特殊アドレスを対象とする。
     */
    private function isAllowedHost(string $host): bool
    {
        // 許可するホワイトリスト（開発環境用）
        $allowedHosts = array_filter(
            array_map('trim', explode(',', env('SERVER_TEST_ALLOWED_HOSTS', 'mailpit,sftp')))
        );

        // ホワイトリストに含まれるホスト名は許可
        if (in_array(strtolower($host), $allowedHosts, true)) {
            return true;
        }

        // DNS解決してIPアドレスを検証
        $resolved = @gethostbyname($host);

        // DNS解決に失敗した場合（$resolved === $host のまま）は拒否する
        // 解決できないホストへの接続テストは許可しない（DNSリバインディング対策）
        if ($resolved === $host && !filter_var($host, FILTER_VALIDATE_IP)) {
            return false;
        }

        $ip = $resolved;

        // ループバック
        if ($ip === '127.0.0.1' || strtolower($ip) === 'localhost') {
            return false;
        }

        // IPv4の特殊レンジを拒否
        $privateRanges = [
            ['10.0.0.0',     '10.255.255.255'],     // RFC1918 クラスA
            ['172.16.0.0',   '172.31.255.255'],      // RFC1918 クラスB
            ['192.168.0.0',  '192.168.255.255'],     // RFC1918 クラスC
            ['127.0.0.0',    '127.255.255.255'],     // ループバック
            ['169.254.0.0',  '169.254.255.255'],     // リンクローカル（クラウドメタデータ含む）
            ['100.64.0.0',   '100.127.255.255'],     // 共有アドレス空間（RFC6598）
            ['0.0.0.0',      '0.255.255.255'],       // 無効レンジ
            ['224.0.0.0',    '255.255.255.255'],     // マルチキャスト・ブロードキャスト
        ];

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ipLong = ip2long($ip);
            foreach ($privateRanges as [$start, $end]) {
                if ($ipLong >= ip2long($start) && $ipLong <= ip2long($end)) {
                    return false;
                }
            }
            // パブリックIPv4は許可
            return true;
        }

        // IPv6特殊アドレスを拒否
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            // ループバック (::1)
            if ($ip === '::1') {
                return false;
            }
            // リンクローカル (fe80::/10)
            if (strncasecmp($ip, 'fe80', 4) === 0) {
                return false;
            }
            // ユニークローカル (fc00::/7)
            $firstByte = hexdec(substr(str_replace(':', '', $ip), 0, 2));
            if (($firstByte & 0xfe) === 0xfc) {
                return false;
            }
            // パブリックIPv6は許可
            return true;
        }

        // IPとして認識できない場合は拒否
        return false;
    }

    public function index(Request $request)
    {
        $q = ServerSetting::query();
        if ($kind = $request->get('kind')) {
            if (!in_array($kind, ['mail', 'file'], true)) {
                return response()->json(['status' => 'error', 'error' => ['message' => '無効なkindです']], 422);
            }
            $q->where('kind', $kind);
        }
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

        // SSRFガード: ホストをホワイトリスト・プライベートIPレンジでチェック
        if (!$s->host || !$this->isAllowedHost($s->host)) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'FORBIDDEN_HOST', 'message' => '接続先ホストは許可されていません'],
            ], 422);
        }

        // ポート範囲チェック（well-known以外の危険なポートを制限）
        $port = (int)$s->port;
        $allowedPorts = $s->kind === 'mail'
            ? [25, 465, 587, 1025, 2525]
            : [22];

        if (!in_array($port, $allowedPorts, true)) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'FORBIDDEN_PORT', 'message' => "このポート({$port})への接続テストは許可されていません"],
            ], 422);
        }

        try {
            if ($s->kind === 'mail') {
                $transport = new \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport($s->host, $port);
                $transport->start();
                $transport->stop();
                return response()->json(['status' => 'ok', 'message' => 'SMTP接続成功']);
            } elseif ($s->kind === 'file') {
                $sftp = new \phpseclib3\Net\SFTP($s->host, $port, 10);
                $ok = $sftp->login($s->username, $s->getDecryptedPassword() ?? '');
                if (!$ok) throw new \RuntimeException('SFTP認証失敗');
                return response()->json(['status' => 'ok', 'message' => 'SFTP接続成功']);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'error' => ['message' => '接続テスト失敗'],
            ], 422);
        }

        return response()->json(['status' => 'error', 'error' => ['message' => '未対応のkindです']], 400);
    }

    private function validateSetting(Request $request, bool $required = true): array
    {
        $r = $required ? 'required' : 'sometimes';
        return $request->validate([
            'kind'         => "{$r}|in:mail,file",
            'name'         => "{$r}|string|max:100",
            'host'         => "{$r}|string|max:255|regex:/^[a-zA-Z0-9._\-]+$/",
            'port'         => "{$r}|integer|min:1|max:65535",
            'protocol'     => "{$r}|string|in:none,ssl,tls,sftp",
            'username'     => 'nullable|string|max:255',
            'password'     => 'nullable|string|max:500',
            'from_address' => 'nullable|email|max:255',
            'from_name'    => 'nullable|string|max:100',
            'base_path'    => 'nullable|string|max:500',
            'options'      => 'nullable|array',
            'is_default'   => 'boolean',
            'is_active'    => 'boolean',
        ]);
    }
}
