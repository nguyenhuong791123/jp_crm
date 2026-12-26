<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\ServerSetting;
use App\Models\MailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MailController extends Controller
{
    public function status()
    {
        $available = ServerSetting::where('kind', 'mail')
            ->where('is_default', true)
            ->where('is_active', true)
            ->exists();
        return ApiResponse::success(['available' => $available]);
    }

    public function send(Request $request)
    {
        $validated = $request->validate([
            'from' => 'required|email',
            'to' => 'required|string',
            'cc' => 'nullable|string',
            'subject' => 'required|string|max:200',
            'body' => 'required|string|max:50000',
        ]);

        // Header injection prevention
        $subject = preg_replace('/[\r\n]/', '', $validated['subject']);
        $toAddresses = array_filter(array_map('trim', explode(',', $validated['to'])));
        $ccAddresses = $validated['cc']
            ? array_filter(array_map('trim', explode(',', $validated['cc'])))
            : [];

        foreach (array_merge($toAddresses, $ccAddresses) as $addr) {
            if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                return ApiResponse::error('無効なメールアドレスが含まれています', 400);
            }
        }

        $setting = ServerSetting::where('kind', 'mail')
            ->where('is_default', true)
            ->where('is_active', true)
            ->first();

        $status = 'sent';
        $error = null;

        try {
            if ($setting) {
                config([
                    'mail.mailers.smtp.host' => $setting->host,
                    'mail.mailers.smtp.port' => $setting->port,
                    'mail.mailers.smtp.username' => $setting->username,
                    'mail.mailers.smtp.password' => $setting->getDecryptedPassword(),
                    'mail.from.address' => $setting->from_address,
                    'mail.from.name' => $setting->from_name,
                ]);
            }

            Mail::raw($validated['body'], function ($msg) use ($validated, $subject, $toAddresses, $ccAddresses) {
                $msg->from($validated['from'])
                    ->to($toAddresses)
                    ->subject($subject);
                if ($ccAddresses) $msg->cc($ccAddresses);
            });
        } catch (\Exception $e) {
            $status = 'failed';
            $error = $e->getMessage();
        }

        MailLog::create([
            'from_address' => $validated['from'],
            'to_addresses' => $toAddresses,
            'cc_addresses' => $ccAddresses,
            'subject' => $subject,
            'body' => $validated['body'],
            'status' => $status,
            'error' => $error,
            'sent_by' => auth()->user()->name,
            'related_type' => $request->input('related_type'),
            'related_id' => $request->input('related_id'),
            'created_at' => now(),
        ]);

        if ($status === 'failed') {
            return ApiResponse::error('メール送信に失敗しました: ' . $error, 500);
        }

        return ApiResponse::success(null, 'メールを送信しました');
    }
}