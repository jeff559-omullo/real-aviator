<?php

namespace App\Http\Controllers;

use App\Models\Gameresult;
use App\Models\Setting;
use App\Models\Userbit;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Wallet;

class Gamesetting extends Controller
{
    
    public function crash_plane()
    {
        return 1;
    }
    public function game_existence(Request $r)
    {
        $event = $r->event;
        if ($event == "check") {
            $new = Setting::where('category', 'game_status')->where('value', '0')->first();
            
            if ($new || (session()->has('gamegenerate') && session()->get('gamegenerate') == 1)) {
                return array('data'=>true);
            }else{
                return array('data'=>false);
            }
            return array('data'=>false);
        }
    }
    public function new_game_generated(Request $r)
    {
        $new = Setting::where('category', 'game_status')->update(['value' => '0']);
        $r->session()->put('gamegenerate','1');
        return response()->json(array("id" => currentid()));
    }
    
    public function increamentor(Request $r)
    {
        $gamestatusdata = Setting::where('category', 'game_status')->first();

        if (!$gamestatusdata) {
            return response()->json(['status' => false, 'result' => 0]);
        }

        $game = Gameresult::find(currentid());

        // Keep the target fixed for the whole round, even if the endpoint is requested twice.
        if ($game && $game->result !== 'pending' && floatval($game->result) > 0) {
            return response()->json([
                'status' => true,
                'result' => floatval($game->result),
            ]);
        }

        $chance = random_int(1, 10000);

        // House-weighted random distribution. Low rounds occur often, while
        // medium and high rounds remain possible without creating predictable patterns.
        if ($chance <= 4500) {
            $target = random_int(100, 119) / 100;
        } elseif ($chance <= 8000) {
            $target = random_int(120, 199) / 100;
        } elseif ($chance <= 9200) {
            $target = random_int(200, 499) / 100;
        } elseif ($chance <= 9750) {
            $target = random_int(500, 999) / 100;
        } elseif ($chance <= 9950) {
            $target = random_int(1000, 3000) / 100;
        } elseif ($chance <= 9995) {
            $target = random_int(3001, 5000) / 100;
        } else {
            $target = random_int(5001, 10000) / 100;
        }

        $target = round($target, 2);

        if ($game) {
            $game->update(['result' => number_format($target, 2, '.', '')]);
        }

        return response()->json([
            'status' => true,
            'result' => $target,
        ]);
    }
    // public function increamentor(Request $r)
    // {
    //     // return 1.7;
    //     $totalbet = Userbit::where('gameid',currentid())->count();
    //     $totalamount = Userbit::where('gameid',currentid())->sum('amount');
    //     if ($totalbet == 0) {
    //         return rand(8,11);
    //     }else{
    //         $randomresult = array(1.1,1.1,1.2,1.3,1.4,1.5,1.6,1.7,1.8,1.9);
    //         $res = $randomresult[rand(0,8)];
    //         if (session()->has('result')) {
    //             return session()->get('result');
    //         }
    //         $r->session()->put('result',$res);
    //         return $res;
    //     }
    //     return rand(setting('start_range_game_timer')*10, setting('end_range_game_timer')*10) / 10;
    // }
    public function game_over(Request $r)
    {
        $r->session()->forget('result');

        $game = Gameresult::find(currentid());

        if ($game && (floatval($game->result) <= 0 || $game->result === 'pending')) {
            $game->update([
                'result' => number_format(max(1.1, floatval($r->last_time)), 2, '.', ''),
            ]);
        }

        Userbit::where('gameid', currentid())
            ->where('status', 0)
            ->update(['status' => 1]);

        Setting::where('category', 'game_status')->update(['value' => '0']);
        $r->session()->put('gamegenerate','0');

        $nextRound = new Gameresult;
        $nextRound->result = 'pending';
        $nextRound->save();

        return wallet(user('id'));
    }

    public function betNow(Request $r)
    {
        $status = false;
        $message = 'Something went wrong!';
        $data = [];

        try {
            DB::transaction(function () use ($r, &$status, &$message, &$data) {
                $wallet = Wallet::where('userid', user('id'))->lockForUpdate()->first();
                $bets = $r->all_bets;

                if (!$wallet) {
                    $message = 'Wallet not found.';
                    return;
                }
                if (!is_array($bets) || count($bets) === 0) {
                    $message = 'No bet was submitted.';
                    return;
                }

                $gameId = currentid();
                $betsBySection = [];
                $totalStake = 0;

                foreach ($bets as $bet) {
                    $amount = floatval($bet['bet_amount'] ?? 0);
                    $sectionNo = intval($bet['section_no'] ?? -1);

                    if ($amount < 10 || $amount > 3000000) {
                        $message = 'Bet amount is outside the allowed range.';
                        return;
                    }
                    if ($sectionNo !== 0 && $sectionNo !== 1) {
                        $message = 'Invalid bet section.';
                        return;
                    }
                    if (isset($betsBySection[$sectionNo])) {
                        $message = 'Duplicate bet section.';
                        return;
                    }

                    $betsBySection[$sectionNo] = $bet;

                    $existingBet = Userbit::where('userid', user('id'))
                        ->where('gameid', $gameId)
                        ->where('section_no', $sectionNo)
                        ->where('status', 0)
                        ->lockForUpdate()
                        ->first();

                    if (!$existingBet) {
                        $totalStake += $amount;
                    }
                }

                if ($totalStake > 0 && $totalStake > floatval($wallet->amount)) {
                    $message = 'Insufficient fund!!';
                    return;
                }

                $returnbets = [];
                foreach ($bets as $bet) {
                    $sectionNo = intval($bet['section_no']);

                    $existingBet = Userbit::where('userid', user('id'))
                        ->where('gameid', $gameId)
                        ->where('section_no', $sectionNo)
                        ->where('status', 0)
                        ->first();

                    if (!$existingBet) {
                        $existingBet = new Userbit;
                        $existingBet->userid = user('id');
                        $existingBet->amount = number_format(floatval($bet['bet_amount']), 2, '.', '');
                        $existingBet->type = intval($bet['bet_type']);
                        $existingBet->gameid = $gameId;
                        $existingBet->section_no = $sectionNo;
                        $existingBet->status = 0;
                        $existingBet->cashout_multiplier = 0;
                        $existingBet->save();
                    }

                    $returnbets[] = [
                        'bet_id' => $existingBet->id,
                        'section_no' => $sectionNo,
                    ];
                }

                if ($totalStake > 0) {
                    $wallet->amount = round(floatval($wallet->amount) - $totalStake, 2);
                    $wallet->save();
                }

                $status = true;
                $message = '';
                $data = [
                    'wallet_balance' => number_format(floatval($wallet->amount), 2, '.', ''),
                    'return_bets' => $returnbets,
                ];
            });
        } catch (Throwable $exception) {
            $status = false;
            $message = 'Bet could not be placed.';
        }

        return response()->json(['isSuccess' => $status, 'data' => $data, 'message' => $message]);
    }
    public function currentlybet()
    {
        $allbets = Userbit::where("gameid", currentid())->join('users','users.id','=','userbits.userid')->get();
        $currentGameBet = $allbets;
        for ($i=0; $i < rand(400,900); $i++) { 
            $currentGameBet[]=array(
                "userid" => rand(10000,50000),
                "amount" => rand(999,9999),
				"image"  => "/images/avtar/av-".rand(1,72).".png"
            );
        }
        $currentGame = array("id"=>currentid());
        $currentGameBetCount = count($currentGameBet);
        $response = array("currentGame" => $currentGame, "currentGameBet" => $currentGameBet, "currentGameBetCount" => $currentGameBetCount);
        return response()->json($response);
    }
    public function my_bets_history(){
        $userid = user('id');
        $userbets = Userbit::where("userid", $userid)->where('status',1)->where('created_at', '>=', Carbon::today()->toDateString())->orderBy('id','desc')->get();
        return response()->json($userbets);
    }
	public function cashout(Request $r)
	{
		$response = [
			'isSuccess' => false,
			'data' => [],
			'message' => 'Unable to cash out.',
		];

		try {
			DB::transaction(function () use ($r, &$response) {
				$bet = Userbit::where('id', $r->bet_id)
					->where('userid', user('id'))
					->lockForUpdate()
					->first();

				if (!$bet || intval($bet->status) !== 0) {
					$response['message'] = 'Bet is already settled or unavailable.';
					return;
				}

				if (intval($bet->gameid) !== intval($r->game_id)) {
					$response['message'] = 'Bet does not belong to this round.';
					return;
				}

				$game = Gameresult::find($r->game_id);
				$serverResult = $game ? floatval($game->result) : 0;
				$requestedMultiplier = floatval($r->win_multiplier);

				if ($serverResult <= 0 || $serverResult === null || $serverResult < 1.01) {
					$response['message'] = 'The round result is unavailable.';
					return;
				}

				if ($requestedMultiplier < 1.01 || $requestedMultiplier > $serverResult) {
					$response['message'] = 'Cashout multiplier is outside the round result.';
					return;
				}

				$cashOutAmount = round(floatval($bet->amount) * $requestedMultiplier, 2);

				$userWallet = Wallet::where('userid', user('id'))->lockForUpdate()->first();
				if (!$userWallet) {
					$response['message'] = 'Wallet not found.';
					return;
				}

				$userWallet->amount = round(floatval($userWallet->amount) + $cashOutAmount, 2);
				$userWallet->save();

				$bet->status = 1;
				$bet->cashout_multiplier = number_format($requestedMultiplier, 2, '.', '');
				$bet->save();

				$response = [
					'isSuccess' => true,
					'data' => [
						'wallet_balance' => number_format(floatval($userWallet->amount), 2, '.', ''),
						'cash_out_amount' => number_format($cashOutAmount, 2, '.', ''),
					],
					'message' => '',
				];
			});
		} catch (Throwable $exception) {
			$response['message'] = 'Cashout could not be processed.';
		}

		return response()->json($response);
	}
	
	public function cronjob(){
	    //0 = Game end & statrting soon
	    //1 = Game start & and is in proccess
	    $gamestatusdata = Setting::where('category', 'game_status')->first();
	    $game_status = 0;
	    if($gamestatusdata){
	        $game_status = $gamestatusdata->value;
	    }
	    if($game_status == 1){
	    $last_start_time = Setting::where('category', 'game_start_time')->first()->value;
	    $last_till_time = Setting::where('category', 'game_between_time')->first()->value;
	    $bothdifference = datealgebra($last_start_time, '+', ($last_till_time/1000).' seconds', $format = "Y-m-d h:i:s");
	    if(strtotime(date('Y-m-d h:i:s')) >= strtotime($bothdifference)){
	        $gamestatusdata = Setting::where('category', 'game_status')->update([
	             "value"  => 0
	             ]);
	    }
	    }elseif($game_status == 0){
	         $gamestatusdata = Setting::where('category', 'game_status')->update(["value"  => 1]);
	       //  $gamestatusdata = Setting::where('category', 'game_start_time')->update(["value"  => date('Y-m-d h:i:s')]);
	       //  $gamestatusdata = Setting::where('category', 'game_between_time')->update(["value"  => 5000]);
	    }else{}
	}
}























