<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Transaction;
use App\Models\Wallet;

class MegaPayController extends Controller
{
    /**
     * Initiate STK Push
     */
    public function initiateSTK(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'phone'  => 'required'
        ]);

        $phone = preg_replace('/[^0-9]/', '', $request->phone);

        if (substr($phone, 0, 1) == "0") {
            $phone = "254" . substr($phone, 1);
        }

        $reference = "DEP" . time();

        try {

            $response = Http::post(env('MEGAPAY_URL'), [
                'api_key'   => env('MEGAPAY_API_KEY'),
                'email'     => env('MEGAPAY_EMAIL'),
                'amount'    => $request->amount,
                'msisdn'    => $phone,
                'reference' => $reference
            ]);
            Log::info('MegaPay STK Response', [
    'status' => $response->status(),
    'body' => $response->body(),
]);

            if (
                isset($result['success']) &&
                (
                    $result['success'] === true ||
                    $result['success'] === "200"
                )
            ) {

                $transaction = new Transaction();
                $transaction->userid = user('id');
                $transaction->platform = "megapay";
                $transaction->transactionno = $reference;
                $transaction->transaction_request_id = $result['transaction_request_id'];
                $transaction->type = "credit";
                $transaction->amount = $request->amount;
                $transaction->category = "recharge";
                $transaction->remark = "Pending";
                $transaction->status = 0;
                $transaction->save();

                return response()->json([
                    'success' => true,
                    'message' => 'STK Push sent successfully.',
                    'transaction_request_id' => $result['transaction_request_id']
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'MegaPay rejected the request.',
                'response' => $result
            ]);

        } catch (\Exception $e) {

            Log::error($e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }

    /**
     * Verify payment and credit wallet
     */
    public function verifyPayment(Request $request)
    {
        $request->validate([
            'transaction_request_id' => 'required'
        ]);

        $transaction = Transaction::where(
            'transaction_request_id',
            $request->transaction_request_id
        )->first();

        if (!$transaction) {

            return response()->json([
                'success' => false,
                'message' => 'Transaction not found.'
            ]);
        }

        // Prevent double credit
        if ($transaction->status == 1) {

            return response()->json([
                'success' => true,
                'message' => 'Already credited.'
            ]);
        }

        try {

            $response = Http::post(
                'https://megapay.co.ke/backend/v1/transactionstatus',
                [
                    'api_key' => env('MEGAPAY_API_KEY'),
                    'email' => env('MEGAPAY_EMAIL'),
                    'transaction_request_id' => $transaction->transaction_request_id
                ]
            );

            $result = $response->json();

            Log::info('MegaPay Verify Response', $result);

            if (
                isset($result['TransactionStatus']) &&
                strtoupper($result['TransactionStatus']) == 'COMPLETED'
            ) {

                $wallet = Wallet::firstOrNew([
                    'userid' => $transaction->userid
                ]);

                // Fix NULL balance
                $wallet->amount = floatval($wallet->amount);

                Log::info('Wallet Before Credit', [
                    'userid' => $transaction->userid,
                    'balance' => $wallet->amount
                ]);

                $wallet->amount += floatval($transaction->amount);
                $wallet->save();

                Log::info('Wallet After Credit', [
                    'userid' => $transaction->userid,
                    'balance' => $wallet->amount
                ]);

                $transaction->status = 1;
                $transaction->remark = "Success";

                if (isset($result['TransactionReceipt'])) {
                    $transaction->transactionno = $result['TransactionReceipt'];
                }

                $transaction->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Wallet credited successfully.',
                    'balance' => $wallet->amount
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['ResultDesc'] ?? 'Payment pending.',
                'response' => $result
            ]);

        } catch (\Exception $e) {

            Log::error('Verify Error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }

    /**
     * MegaPay Callback
     */
    public function callback(Request $request)
    {
        Log::info('MegaPay Callback', $request->all());

        return response()->json([
            'success' => true
        ]);
    }
}