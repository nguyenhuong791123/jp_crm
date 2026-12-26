<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\ServerSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ServerSettingController extends Controller
{
    public function index(Request $request)
    {
        $query = ServerSetting::query();
        if ($kind = $request->get('kind')) $query->where('kind', $kind);
        return ApiResponse::success($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kind' => 'required|in:mail,file',
            'name' => 'required|string',
            'host' => 'required|string',
            'port' => 'required|integer',
            'protocol' => 'required|string',
            'username' => 'nullable|string',
        ]);

        if ($request->boolean('is_default')) {
            ServerSetting::where('kind', $validated['kind'])->update(['is_default' => false]);
        }

        $setting = ServerSetting::create(array_merge($validated, [
            'is_default' => $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active', true),
            'state_version' => 1,
            'from_address' => $request->input('from_address'),
            'from_name' => $request->input('from_name'),
            'base_path' => $request->input('base_path'),
            'options' => $request->input('options', []),
        ]));

        if ($request->filled('password')) {
            $setting->password = $request->input('password');
            $setting->save();
        }

        return ApiResponse::success($setting, 'サーバー設定を保存しました', 201);
    }

    public function show(string $id)
    {
        return ApiResponse::success(ServerSetting::findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $setting = ServerSetting::findOrFail($id);

        if ($request->boolean('is_default')) {
            ServerSetting::where('kind', $setting->kind)->where('id', '!=', $id)->update(['is_default' => false]);
        }

        $setting->fill($request->except(['password_encrypted', '_method']));
        if ($request->filled('password')) {
            $setting->password = $request->input('password');
        }
        $setting->state_version = $setting->state_version + 1;
        $setting->save();

        return ApiResponse::success($setting, 'サーバー設定を更新しました');
    }

    public function destroy(string $id)
    {
        ServerSetting::findOrFail($id)->delete();
        return ApiResponse::success(null, 'サーバー設定を削除しました');
    }

    public function test(string $id)
    {
        $setting = ServerSetting::findOrFail($id);
        try {
            if ($setting->kind === 'mail') {
                config([
                    'mail.mailers.smtp.host' => $setting->host,
                    'mail.mailers.smtp.port' => $setting->port,
                    'mail.mailers.smtp.username' => $setting->username,
                    'mail.mailers.smtp.password' => $setting->getDecryptedPassword(),
                    'mail.mailers.smtp.encryption' => $setting->protocol === 'none' ? null : $setting->protocol,
                ]);
                Mail::raw('接続テスト', function ($msg) use ($setting) {
                    $msg->to($setting->from_address ?: 'test@example.com')
                        ->subject('接続テスト');
                });
                return ApiResponse::success(null, '接続テスト成功');
            }
            return ApiResponse::success(null, 'テスト完了');
        } catch (\Exception $e) {
            return ApiResponse::error('接続テスト失敗: ' . $e->getMessage(), 500);
        }
    }
}