<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZetuPayController extends Controller
{
    public function initiateSTK(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:10|max:250000',
            'phone' => ['required', 'regex:/^(?:0(?:7|1)[0-9]{8}|(?:254|\\+254)(?:7|1)[0-9]{8})$/'],
        ]);

        $secret = env('ZETUPAY_SECRET_KEY');
        if (!$secret) {
            return response()->json([
                'success' => false,
                'message' => 'ZetuPay is not configured. Add ZETUPAY_SECRET_KEY to the server environment.',
            ], 500);
        }

        $phone = preg_replace('/[^0-9]/', '', $request->phone);
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }

        $reference = 'DEP' . user('id') . '-' . time() . '-' . substr(bin2hex(random_bytes(4)), 0, 8);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secret,
                'Content-Type' => 'application/json',
                'Idempotency-Key' => $reference,
            ])->post('https://pay.zetupay.co.ke/api/v1/payment/stk-push', [
                'amount' => (int) $request->amount,
                'phoneNumber' => $phone,
                'reference' => $reference,
                'identifier' => (string) user('id'),
            ]);

            $result = $response->json();
            Log::info('ZetuPay STK Response', ['status' => $response->status(), 'body' => $result]);

            $data = $result['data'] ?? null;
            if (!$response->successful() || !($result['success'] ?? false) || !$data) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'ZetuPay rejected the deposit request.',
                ], 422);
            }

            $transaction = new Transaction();
            $transaction->userid = user('id');
            $transaction->platform = 'zetupay';
            $transaction->transactionno = $reference;
            $transaction->payment_key = $data['paymentKey'] ?? null;
            $transaction->wave_transaction_id = $data['waveTransactionId'] ?? null;
            $transaction->type = 'credit';
            $transaction->amount = (string) $request->amount;
            $transaction->category = 'recharge';
            $transaction->remark = 'Processing';
            $transaction->status = '0';
            $transaction->save();

            return response()->json([
                'success' => true,
                'message' => 'Check your phone and enter your M-Pesa PIN.',
                'payment_key' => $transaction->payment_key,
                'reference' => $reference,
            ]);
        } catch (\Throwable $e) {
            Log::error('ZetuPay STK Error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Unable to contact ZetuPay. Please try again.',
            ], 500);
        }
    }

    public function checkPayment(Request $request)
    {
        $request->validate(['payment_key' => 'required|string']);

        $transaction = Transaction::where('payment_key', $request->payment_key)
            ->where('userid', user('id'))
            ->first();

        if (!$transaction) {
            return response()->json(['success' => false, 'message' => 'Deposit not found.'], 404);
        }

        if ($transaction->status === '1') {
            return response()->json([
                'success' => true,
                'message' => 'Payment successful. Balance credited.',
                'balance' => wallet(user('id'), 'num'),
            ]);
        }

        try {
            $response = Http::get('https://pay.zetupay.co.ke/api/v1/payment/' . urlencode($transaction->payment_key));
            $result = $response->json();
            Log::info('ZetuPay Status Response', ['status' => $response->status(), 'body' => $result]);

            $data = $result['data'] ?? null;
            if (($data['status'] ?? '') === 'success') {
                return $this->creditSuccessfulPayment($transaction, $data);
            }

            if (($data['status'] ?? '') === 'failed' || ($data['status'] ?? '') === 'cancelled') {
                $transaction->update(['remark' => 'Failed', 'status' => '2']);
                return response()->json(['success' => false, 'message' => 'Payment was not completed.']);
            }

            return response()->json(['success' => false, 'message' => 'Waiting for M-Pesa confirmation.', 'status' => $data['status'] ?? 'processing']);
        } catch (\Throwable $e) {
            Log::error('ZetuPay Status Error', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Unable to verify payment yet.'], 500);
        }
    }

    public function callback(Request $request)
    {
        $secret = env('ZETUPAY_SECRET_KEY');
        $signature = $request->header('x-zetupay-signature', '');

        if (!$secret || !$signature) {
            return response('Invalid signature', 401);
        }

        $parts = [];
        foreach (explode(',', $signature) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, null);
            $parts[$key] = $value;
        }

        $timestamp = (int) ($parts['t'] ?? 0);
        $provided = $parts['v1'] ?? '';
        $expected = hash_hmac('sha256', $timestamp . '.' . $request->getContent(), $secret);

        if (abs(time() - $timestamp) > 300 || !hash_equals($expected, $provided)) {
            return response('Invalid signature', 401);
        }

        $data = $request->json()->all();
        if (($data['status'] ?? '') !== 'success') {
            return response('OK', 200);
        }

        $transaction = Transaction::where('transactionno', $data['reference'] ?? '')
            ->orWhere('wave_transaction_id', $data['waveTransactionId'] ?? '')
            ->first();

        if ($transaction) {
            $this->creditSuccessfulPayment($transaction, $data);
        } else {
            Log::warning('ZetuPay callback did not match a transaction', $data);
        }

        return response('OK', 200);
    }

    private function creditSuccessfulPayment(Transaction $transaction, array $data)
    {
        return DB::transaction(function () use ($transaction, $data) {
            $locked = Transaction::where('id', $transaction->id)->lockForUpdate()->first();

            if ($locked->status === '1') {
                return response()->json([
                    'success' => true,
                    'message' => 'Balance already credited.',
                    'balance' => wallet($locked->userid, 'num'),
                ]);
            }

            $wallet = Wallet::where('userid', $locked->userid)->lockForUpdate()->first();
            if (!$wallet) {
                $wallet = new Wallet();
                $wallet->userid = $locked->userid;
                $wallet->amount = 0;
            }

            $wallet->amount = (float) $wallet->amount + (float) $locked->amount;
            $wallet->save();

            $locked->status = '1';
            $locked->remark = 'Success';
            $locked->transactionno = $data['receiptNumber'] ?? $locked->transactionno;
            $locked->wave_transaction_id = $data['waveTransactionId'] ?? $locked->wave_transaction_id;
            $locked->save();

            Log::info('ZetuPay deposit credited', [
                'userid' => $locked->userid,
                'amount' => $locked->amount,
                'payment' => $locked->payment_key,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment successful. Balance credited.',
                'balance' => (float) $wallet->amount,
            ]);
        });
    }
}
