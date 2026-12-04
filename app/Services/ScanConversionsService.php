<?php

namespace App\Services;

use App\Models\CampaignPostback;
use App\Models\Click;
use App\Models\Conversion;
use App\Models\Profile;
use App\Models\CommissionRate;
use App\Services\Shared\CommissionService;
use Carbon\Carbon;

class ScanConversionsService
{
  const USD_VND_RATE = 22500;
  const VAT_RATE = 1.08;

  public function __construct(
    private readonly CommissionService $commissionService
  ) {}

  public function scan($id = null)
  {
    $postbackList = CampaignPostback::where('status', 0)->get();

    if ($id) {
      $postbackList = CampaignPostback::where('id', $id)->get();
    }

    foreach ($postbackList as $key => $postback) {
      $data = json_decode($postback->data);
      if ($postback->source == 'involve') {

        if ($data->status == 'pending') {
          $click = Click::query()
            ->join('link_histories', 'link_histories.id', '=', 'clicks.link_history_id')
            ->select('link_histories.*', 'clicks.id as click_id')
            ->where('clicks.code', $data->aff_sub)
            ->first();

          $accountType = Profile::where('user_id', $click->user_id)->pluck('account_type')->first();

          $foreignVAT = $this->commissionService->getForeignVAT($accountType);
          $saleVAT = $this->commissionService->getSaleVAT($accountType);

          $sales = (floatval($data->usd_sale_amount) * self::USD_VND_RATE) / ($saleVAT * $foreignVAT);
          $sumcom = (floatval($data->usd_payout) * self::USD_VND_RATE) / (self::VAT_RATE * $foreignVAT);
          
          if ($click) {
            $comRate = CommissionRate::where('user_id', $click->user_id)
              ->pluck('rate')->first();

            if (!$comRate) {
              $comRate = 0.8;
            }

            $comRate = floatval($comRate);

            Conversion::upsert([
              'code' => sha1(time() + $key),
              'order_code' => $data->conversion_id,
              'order_time' => $data->datetime_conversion,
              'unit_price' => $sales,
              'quantity' => 1,
              'commission_pub' => $sumcom * $comRate,
              'commission_sys' => $sumcom * (1 - $comRate),
              'status' => 'Pending',
              'product_code' => $data->adv_sub,
              'product_name' => $data->adv_sub2,
              'campaign_id' => $click->campaign_id,
              'click_id' => $click->click_id,
              'user_id' => $click->user_id,
              'updated_at'    => now(),
            ], [
              'campaign_id',
              'order_code',
              'product_code',
            ], [
              'unit_price',
              'quantity',
              'commission_pub',
              'commission_sys',
              'updated_at',
            ]);
          } else {
            $userId = Profile::where('affiliate_id', $data->aff_sub)->pluck('user_id')->first();
            if ($userId) {
              $comRate = CommissionRate::where('user_id', $click->user_id)
                ->pluck('rate')->first();

              if (!$comRate) {
                $comRate = 0.7;
              }

              $comRate = floatval($comRate);

              Conversion::updateOrCreate([
                'code' => sha1(time() + $key),
                'order_code' => $data->conversion_id,
                'order_time' => $data->datetime_conversion,
                'unit_price' => $sales,
                'quantity' => 1,
                'commission_pub' => $sumcom * $comRate,
                'commission_sys' => $sumcom * (1 - $comRate),
                'status' => 'Pending',
                'product_code' => $data->adv_sub,
                'product_name' => $data->adv_sub2,
                'campaign_id' => 33,
                'click_id' => 21657,
                'user_id' => $userId
              ]);
            }
          }
        } else {
          $status = $data->status == 'approved' ? 'Approved' : ($data->status == 'yet to consume' ? 'pending' : 'Rejected');

          Conversion::where('order_code', $data->conversion_id)
            ->update([
              'status' => $status
            ]);
        }
      } else if ($postback->source == 'partnerize') {
        $conversionData = collect($data)->except('items');

        $results = collect($data->items)->map(function ($item) use ($conversionData) {
          return array_merge(
            $conversionData->toArray(),
            (array) $item
          );
        });

        foreach ($results as $key => $item) {
          if ($item['conversion_type'] == 11) {
            continue;
          }
          $click = Click::query()
            ->join('link_histories', 'link_histories.id', '=', 'clicks.link_history_id')
            ->select('link_histories.*', 'clicks.id as click_id')
            ->where('clicks.code', $item['publisher_reference'])
            ->first();

          $sales = (floatval($item['item_value']) * self::USD_VND_RATE) / self::VAT_RATE;
          $sumcom = (floatval($item['item_publisher_commission']) * self::USD_VND_RATE) / self::VAT_RATE;

          if ($click) {
            $comRate = CommissionRate::where('user_id', $click->user_id)
              ->pluck('rate')->first();

            if (!$comRate) {
              $comRate = 0.7;
            }

            $comRate = floatval($comRate);

            Conversion::upsert([
              'code' => sha1(time() + $key),
              'order_code' => $item['conversion_id'],
              'order_time' => date('Y-m-d H:i:s', $item['conversion_time']),
              'unit_price' => $sales,
              'quantity' => 1,
              'commission_pub' => $sumcom * $comRate,
              'commission_sys' => $sumcom * (1 - $comRate),
              'status' => 'Pending',
              'product_code' => $item['item_id'],
              'product_name' => $item['item_category'],
              'campaign_id' => $click->campaign_id,
              'click_id' => $click->click_id,
              'user_id' => $click->user_id,
              'updated_at'    => now(),
            ], [
              'campaign_id',
              'order_code',
              'product_code',
            ], [
              'unit_price',
              'quantity',
              'commission_pub',
              'commission_sys',
              'updated_at',
            ]);
          }
        }
      } else if ($postback->source == 'vexere') {
        $click = Click::query()
          ->join('link_histories', 'link_histories.id', '=', 'clicks.link_history_id')
          ->select('link_histories.*', 'clicks.id as click_id')
          ->where('clicks.code', $data->cid)
          ->first();
        if(!$click) {
          continue;
        }
        $comRate = 0.8;
        $items = $data->products;

        $accountType = Profile::where('user_id', $click->user_id)->pluck('account_type')->first();

        $foreignVAT = $this->commissionService->getForeignVAT($accountType);
        $saleVAT = $this->commissionService->getSaleVAT($accountType);

        foreach ($items as $key => $item) {
          $sumcom = $item->amount * 0.03;
          Conversion::upsert([
            'code' => sha1(time() + $key),
            'order_code' => $data->order_code,
            'order_time' => Carbon::parse($data->event_time),
            'unit_price' => $item->amount / ($saleVAT * $foreignVAT),
            'quantity' => $item->quantity,
            'commission_pub' => $sumcom * $comRate / (self::VAT_RATE * $foreignVAT),
            'commission_sys' => $sumcom * (1 - $comRate)/ (self::VAT_RATE * $foreignVAT),
            'status' => 'Pending',
            'product_code' =>  $item->product_code,
            'product_name' => $item->product_name,
            'campaign_id' => $click->campaign_id,
            'click_id' => $click->click_id,
            'user_id' => $click->user_id,
            'updated_at'    => now(),
            'sub1' => $click->sub1,
            'sub2' => $click->sub2,
            'sub3' => $click->sub3,
            'sub4' => $click->sub4,
            'click_time' => $click->created_at
          ], [
            'campaign_id',
            'order_code',
            'product_code',
          ], [
            'unit_price',
            'quantity',
            'commission_pub',
            'commission_sys',
            'updated_at',
          ]);
        }
      }

      $postback->status = 1;
      $postback->save();
    }

    return true;
  }
}
