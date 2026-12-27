<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServerSetting;
use App\Models\MailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Message;

class MailController extends Controller
{
    public function status()
    {
        $available = ServerSetting::where('kind', 'mail')
            ->where('is_default', true)
            ->where('is_active', true)
            ->exists();

        return response()->json(['status' => 'ok', 'data' => ['available' => $available]]);
    }

    public function send(Request $request)
    {
        $validated = $request->validate([
            'from' => 'required|email|max:255',
            'to' => 'required|string|max:2000',
            'cc' => 'nullable|string|max:2000',
            'subject' => 'required|string|max:500',
            'body' => 'required|string|max:50000',
            'related_type' => 'nullable|string|max:100',
            'related_id' => 'nullable|integer',
        ]);

        // ヘッダーインジェクション対策
        foreach (['from', 'subject'] as $field) {
            if (preg_match('/[\r\n]/', $validated[$field])) {
                return response()->json(['status' => 'error', 'error' => ['message' => '不正な文字が含まれています']], 422);
            }
        }

        $toAddresses = array_filter(array_map('trim', explode(',', $validated['to'])));
        $ccAddresses = $validated['cc'] ? array_filter(array_map('trim', explode(',', $validated['cc']))) : [];

        // メールアドレス検証
        foreach (array_merge($toAddresses, $ccAddresses) as $addr) {
            if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                return response()->json(['status' => 'error', 'error' => ['message' => "無効なメールアドレス: {$addr}"]], 422);
            }
        }

        $user = auth('api')->user();

        try {
            Mail::raw($validated['body'], function (Message $msg) use ($validated, $toAddresses, $ccAddresses) {
                $msg->from($validated['from'])
                    ->to($toAddresses)
                    ->subject($validated['subject']);
                if ($ccAddresses) $msg->cc($ccAddresses);
            });

            MailLog::create([
                'from_address' => $validated['from'],
                'to_addresses' => $toAddresses,
                'cc_addresses' => $ccAddresses,
                'subject' => $validated['subject'],
                'body' => substr($validated['body'], 0, 5000),
                'status' => 'sent',
                'sent_by' => $user->id,
                'related_type' => $validated['related_type'] ?? null,
                'related_id' => $validated['related_id'] ?? null,
            ]);

            return response()->json(['status' => 'ok', 'message' => 'メールを送信しました']);
        } catch (\Throwable $e) {
            MailLog::create([
                'from_address' => $validated['from'],
                'to_addresses' => $toAddresses,
                'cc_addresses' => $ccAddresses,
                'subject' => $validated['subject'],
                'body' => substr($validated['body'], 0, 5000),
                'status' => 'failed',
                'error' => $e->getMessage(),
                'sent_by' => $user->id,
            ]);
            return response()->json(['status' => 'error', 'error' => ['message' => 'メール送信に失敗しました: ' . $e->getMessage()]], 500);
        }
    }
}