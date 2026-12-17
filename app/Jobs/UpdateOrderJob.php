<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Carbon\Carbon;
use App\Models\Conversion;
use App\Models\Click;
use App\Models\LinkHistory;
use App\Models\User;
use App\Models\Config;

class UpdateOrderJob implements ShouldQueue
{
  use Queueable;

  protected string $mid;
  protected array $data;

  const USD_RATE = 22500;
  const MYR_RATE = 5962.5;
  const KLOOK_ID = 1;
  const KLOOKHK_ID = 32;
  const VAT_RATE = 1.08;

  /**
   * Create a new job instance.
   */
  public function __construct(string $mid, array $data)
  {
    $this->mid = $mid;
    $this->data = $data;
  }

  /**
   * Execute the job.
   */
  public function handle(): void
  {
    $mid = $this->mid;
    $data = $this->data;

    foreach ($data as $sheet) {
      if ($mid == 'klook' || $mid == 'klookhk') {
        $ads = Config::query()
          ->where('name', 'klook_ads')
          ->pluck('value')
          ->first();

        if (empty($ads)) {
          continue;
        }

        $ads = json_decode($ads, true);

        $insertData = [];
        $updateData = self::getKlookUpdateData($sheet, $mid, $ads);
      } else if ($mid == 'tripcom') {
        $updateData = self::getTripcomUpdateData($sheet, $mid);
        // $insertData = $data['insert'] ?? [];
        // $updateData = $data['update'] ?? [];
      } else if ($mid == 'kkday') {
        $updateData = self::getKKdayUpdateData($sheet, $mid);
      } else if ($mid == 'tripcomnetwork' || $mid == 'traveloka') {
        $data = self::getInvolveUpdateData($sheet);
        $insertData = $data['insert'] ?? [];
        $updateData = $data['update'] ?? [];
        // $insertData = $updateData;
        // dd($insertData);
      } else if ($mid == 'partnerize') {
        $data = self::getPartnerizeUpdateData($sheet, $mid);
        $insertData = $data['insert'] ?? [];
        $updateData = $data['update'] ?? [];
      } else if ($mid == 'getyourguide') {
        $data = self::getGetYourGuideUpdateData($sheet, $mid);
        $insertData = $data['insert'] ?? [];
        $updateData = $data['update'] ?? [];
      }

      try {
        foreach ($updateData as $item) {
          // Conversion::upsert(
          //   [
          //     $item
          //   ],
          //   [
          //     'campaign_id',
          //     'order_code',
          //     'product_code',
          //   ],
          //   [
          //     'unit_price',
          //     'quantity',
          //     'commission_pub',
          //     'commission_sys',
          //     'comment',
          //     'updated_at',
          //   ]
          // );

          // dd($item['campaign_id'], $item['order_code'], $item['product_code'], $item['status']);

          Conversion::query()
            ->where('campaign_id', $item['campaign_id'])
            ->where('order_code', $item['order_code'])
            ->where('product_code', $item['product_code'])
            ->update([
              'status' => $item['status'],
              // 'comment' => $item['comment'],
              'updated_at' => Carbon::now()
            ]);
        }

        // Conversion::insert($insertData);

        dd('done!');
      } catch (\Exception $e) {
        \Log::error("--------------");
        \Log::error($e->getMessage());
        \Log::error("--------------");
      }
    }
  }

  public static function getKlookUpdateData($sheet, $mid, $ads)
  {
    $updateData = [];

    foreach ($sheet as $key => $row) {
      if (in_array($row['ticket_status'], ['Full Refund'])) {
        continue;
      }
      $pubRate = 0.7;
      $sysRate = 0.3;
      $campaginId = self::KLOOK_ID;
      if ($mid == 'klookhk') {
        $pubRate = 0.8;
        $sysRate = 0.2;
        $campaginId = self::KLOOKHK_ID;
      }
      $time = Carbon::parse(trim($row['book_date']) . ' ' . trim($row['book_time']));
      $orderCode = trim($row['order_id']);
      $productCode = trim($row['ticket_id']) . "_" . trim($row['booking_number']);
      $sales = ($row['commissionable_sales_amountusd'] * self::USD_RATE) / self::VAT_RATE;
      $comAmount = trim($row['payable_commission_amt']);
      $comObject = explode(" ", $comAmount);
      if (count($comObject) == 2) {
        $sumCom = (floatval($comObject[1]) * self::USD_RATE) / self::VAT_RATE;
      } else {
        continue;
      }
      $commissionPub = $sumCom * $pubRate;
      $commissionSys = $sumCom * $sysRate;

      $status = 'Pending';
      $quantity = 1;
      $productName = str_replace("'", "''", trim($row['activity_name']));

      $adid = ($row['adid'] && strlen($row['adid']) >= 6 && isset($ads[$row['adid']])) ? $ads[$row['adid']] : '';

      if (!empty($adid)) {
        $subid = $adid['sub1'];
        $affiliate_id = 'TK20250031';
        if (!empty($subid) && strlen($subid) == 10) {
          $affiliate_id = $subid;
        }
        $sub1 = $ads[$row['adid']]['sub2'];
        $sub2 = $ads[$row['adid']]['sub3'];
      } else {
        // continue;
        $affiliate_id = 'TK20250031';
        $sub1 = $sub2 = null;
      }

      $userId = User::query()
        ->whereHas('profile', function ($query) use ($affiliate_id) {
          $query->where('affiliate_id', $affiliate_id);
        })
        ->pluck('id')->first();
      $linkHistoryId = null;

      $existLink = LinkHistory::where('sub1', $sub1)
        ->where('sub2', $sub2)
        ->where('user_id', $userId)
        ->where('campaign_id', $campaginId)
        ->first();

      if (!$existLink) {
        $link = new LinkHistory();
        $link->code = sha1(time() + $key);
        $link->sub1 = $sub1;
        $link->sub2 = $sub2;
        $link->user_id = $userId;
        $link->campaign_id = $campaginId;

        try {
          $link->save();
          $linkHistoryId = $link->id;
        } catch (\Exception $e) {
          \Log::error("--------------");
          \Log::error($e->getMessage());
          \Log::error("--------------");
        }
      } else {
        $linkHistoryId = $existLink->id;
      }

      $clickId = null;
      $click = new Click();

      $click->code = sha1(time() + $key);
      $click->link_history_id = $linkHistoryId;

      try {
        $click->save();
        $clickId = $click->id;
      } catch (\Exception $e) {
        \Log::error("--------------");
        \Log::error($e->getMessage());
        \Log::error("--------------");
      }

      if (in_array($row['ticket_status'], ['Full Refund'])) {
        $orderCode .= '_refunded';
        if ($commissionPub == 0) {
          continue;
        }
      }

      $updateData[] = [
        'code' => sha1(time() + $key),
        'order_code' => $orderCode,
        'order_time' => $time,
        'unit_price' => $sales,
        'quantity' => $quantity,
        'commission_pub' => $commissionPub,
        'commission_sys' => $commissionSys,
        'status' => $status,
        'product_code' => $productCode,
        'product_name' => $productName,
        'campaign_id' => $campaginId,
        'comment' => 'payment 202512-2',
        'click_id' => $clickId,
        'user_id' => $userId,
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now()
      ];
    }

    return $updateData;
  }

  public static function getTripcomUpdateData($sheet, $mid)
  {
    $upsertData = [];
    $pubRate = 0.85;
    $sysRate = 0.15;

    foreach ($sheet as $key => $row) {
      // $subid = $row['tripsub1'];

      // $clickData = Click::where('code', $subid)->first();

      // if (empty($clickData)) {
      //   $subid = '1152fd54f6c4da01aefe879b2477642a83b2ab12';
      //   $clickData = Click::where('code', $subid)->first();
      // }

      // $userId = $clickData->linkHistory->user_id;
      // $clickId = $clickData->id;
      // $campaginId = $clickData->linkHistory->campaign_id;

      // if ($campaginId == 31) {
      //   $pubRate = 0.8;
      //   $sysRate = 0.2;
      // }

      $subOrderCode = '';

      $time = Carbon::parse(trim($row['date_gmt8']));
      
      $productCode = $row['site_id'];
      // $quantity = 1;

      $originalSales = floatval(trim($row['amount']));

      // $sales = ($originalSales * self::USD_RATE) / self::VAT_RATE;
      // $productName = trim($row['prod_sub_type']);
      // // $sumCom = (self::convertUSD(trim($row['commission_amount']))) / self::VAT_RATE;
      // $sumCom = self::tripcomComissionRate($productType, $departureCountry, $arrivalCountry, $sales);

      if ($originalSales < 0) {
        dd('check');
        // $subOrderCode = '_refunded';
      }

      $orderCode = trim($row['booking_id']) . $subOrderCode;

      // $commissionPub = $sumCom * self::USD_RATE * $pubRate;
      // $commissionSys = $sumCom * self::USD_RATE * $sysRate;
      $status = 'Pending';
      if (trim($row['booking_status']) == 'Successful') {
        $status = 'Approved';
      } elseif (trim($row['booking_status']) == 'Canceled') {
        $status = 'Cancelled';
        // $sales = abs($sales);
        // $commissionPub = abs($commissionPub);
        // $commissionSys = abs($commissionSys);
      }

      // $upsertData[$arrayKey][] = [
      //   'code' => sha1(time() + $key),
      //   'order_code' => $orderCode . ($arrayKey == 'insert' ? '_refunded' : ''),
      //   'order_time' => $time,
      //   'unit_price' => $sales,
      //   'quantity' => $quantity,
      //   'commission_pub' => $commissionPub,
      //   'commission_sys' => $commissionSys,
      //   'status' => $status,
      //   'product_code' => $productCode,
      //   'product_name' => $productName,
      //   'campaign_id' => $campaginId,
      //   'click_id' => $clickId,
      //   'user_id' => $userId,
      //   'created_at' => Carbon::now(),
      //   'updated_at' => Carbon::now(),
      //   'comment' => 'payment 202603-1'
      // ];
      $update[] = [
        'order_code' => $orderCode,
        'order_time' => $time,
        // 'unit_price' => $sales,
        // 'quantity' => $quantity,
        // 'commission_pub' => $commissionPub,
        // 'commission_sys' => $commissionSys,
        'campaign_id' => 2,
        'status' => $status,
        'product_code' => $productCode,
        // 'product_name' => $productName,
        'updated_at' => Carbon::now(),
        // 'comment' => 'payment 202603-1'
      ];
    }

    return $update;
  }

  public static function getKKdayUpdateData($sheet, $mid)
  {
    $upsertData = [];
    $pubRate = 0.8;
    $sysRate = 0.2;

    foreach ($sheet as $key => $row) {
      dd($row);
      $subOrderCode = '';

      $time = Carbon::parse(trim($row['crtdt']))->addHours(7);
      
      $productCode = $row['prodoid'];

      $originalSales = floatval(str_replace(",", ".", trim($row['pricetotal'])));

      if ($originalSales < 0) {
        dd('check');
      }

      $orderCode = trim($row['ordermid']);

      $status = 'Pending';
      if (trim($row['orderstatus']) == 'BACK') {
        $status = 'Approved';
      } elseif (trim($row['orderstatus']) == 'CX') {
        $status = 'Cancelled';
      }

      $update[] = [
        'order_code' => $orderCode,
        'order_time' => $time,
        'campaign_id' => 16,
        'status' => $status,
        'product_code' => $productCode,
        'updated_at' => Carbon::now(),
        // 'comment' => 'payment 202603-1'
      ];

      dd($update);
    }

    return $update;
  }

  public static function getInvolveUpdateData(array $sheet)
  {
    $upsertData = [];
    $pubRate = 0.7;
    $sysRate = 0.3;

    foreach ($sheet as $key => $row) {
      // dd($row);
      // if ($row['commission_date'] != '2025-03' && $row['commission_date'] != '2025-02') {
      //   continue;
      // }
      $subid = $row['publisher_sub_id_1'];

      if ($subid == 'TK20250011') {
        $subid = '34db1ecd9e8d3d2008fd48be54232a9b991291ed';
      }

      $clickData = Click::where('code', $subid)->first();

      if (empty($clickData)) {
        $subid = '138860e16b18008cfbfa53dc802589d95f80893b';
        $clickData = Click::where('code', $subid)->first();
      }

      $userId = $clickData->linkHistory->user_id;
      $clickId = $clickData->id;
      $campaginId = $clickData->linkHistory->campaign_id;

      $arrayKey = 'update';

      $time = Carbon::parse(trim($row['conversion_date']));
      $orderCode = trim($row['conversion_id']);
      $productCode = $row['order_id'];
      $quantity = 1;

      $originalSales = $row['sale_amount_myr'];
      if (gettype($originalSales) == 'string') {
        $originalSales = str_replace(',', '', $originalSales);
        $originalSales = floatval($originalSales);
      }

      $sales = ($originalSales * self::MYR_RATE) / self::VAT_RATE;
      $productName = '';
      $sumCom = ($row['est_earning_usd']) / self::VAT_RATE;

      // if ($sumCom < 0) {
      //   $arrayKey = 'insert';
      // }

      // $arrayKey = 'insert';

      $commissionPub = $sumCom * self::USD_RATE * $pubRate;
      $commissionSys = $sumCom * self::USD_RATE * $sysRate;
      $status = 'Pending';

      $upsertData[$arrayKey][] = [
        'code' => sha1(time() + $key),
        'order_code' => $orderCode,
        'order_time' => $time,
        'unit_price' => $sales,
        'quantity' => $quantity,
        'commission_pub' => $commissionPub,
        'commission_sys' => $commissionSys,
        'status' => $status,
        'product_code' => $productCode,
        'product_name' => $productName,
        'campaign_id' => $campaginId,
        'click_id' => $clickId,
        'user_id' => $userId,
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
        'comment' => 'payment 202608-01'
      ];
    }

    return $upsertData;
  }

  public static function getPartnerizeUpdateData($sheet, $mid)
  {
    $upsertData = [];
    $pubRate = 0.7;
    $sysRate = 0.3;

    foreach ($sheet as $key => $row) {
      // dd($row);
      // if ($row['commission_date'] != '2025-03' && $row['commission_date'] != '2025-02') {
      //   continue;
      // }
      $subid = $row['publisher_reference'];

      $clickData = Click::where('code', $subid)->first();

      if (empty($clickData)) {
        $subid = '138860e16b18008cfbfa53dc802589d95f80893b';
        $clickData = Click::where('code', $subid)->first();
      }

      $userId = $clickData->linkHistory->user_id;
      $clickId = $clickData->id;
      $campaginId = $clickData->linkHistory->campaign_id;

      $arrayKey = 'update';

      $time = Carbon::parse(trim($row['conversion_date_time']));
      $orderCode = trim($row['conversion_id']);
      $productCode = $row['conversion_item_id'];
      $quantity = 1;

      $originalSales = $row['value'];
      if (gettype($originalSales) == 'string') {
        $originalSales = str_replace(',', '', $originalSales);
        $originalSales = floatval($originalSales);
      }

      $sales = ($originalSales * self::USD_RATE) / self::VAT_RATE;
      $productName = $row['category'];
      $sumCom = ($row['item_publisher_commission']) / self::VAT_RATE;

      if (gettype($sumCom) == 'string') {
        $sumCom = str_replace(',', '', $sumCom);
        $sumCom = floatval($sumCom);
      }

      // if ($sumCom < 0) {
      //   $arrayKey = 'insert';
      // }

      // $arrayKey = 'insert';

      $commissionPub = $sumCom * self::USD_RATE * $pubRate;
      $commissionSys = $sumCom * self::USD_RATE * $sysRate;
      $status = 'Pending';

      $upsertData[$arrayKey][] = [
        'code' => sha1(time() + $key),
        'order_code' => $orderCode,
        'order_time' => $time,
        'unit_price' => $sales,
        'quantity' => $quantity,
        'commission_pub' => $commissionPub,
        'commission_sys' => $commissionSys,
        'status' => $status,
        'product_code' => $productCode,
        'product_name' => $productName,
        'campaign_id' => $campaginId,
        'click_id' => $clickId,
        'user_id' => $userId,
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
        'comment' => 'payment 202610-03'
      ];
    }

    return $upsertData;
  }

  public static function convertUSD($usdString)
  {
    $usdObject = explode("-", $usdString);

    if (count($usdObject) == 2) {
      $usdObject2 = explode("$", $usdObject[1]);
      return 0 - floatval(str_replace(",", "", $usdObject2[1]));
    } else {
      $usdObject2 = explode("$", $usdObject[0]);
      return floatval($usdObject2[1]);
    }
  }

  public static function getGetYourGuideUpdateData(array $sheet)
  {
    $pubRate = 0.7;
    $sysRate = 0.3;

    foreach ($sheet as $key => $row) {
      $comPub = $row['commission'] * self::USD_RATE * $pubRate / self::VAT_RATE;
      $comSys = $row['commission'] * self::USD_RATE * $sysRate / self::VAT_RATE;

      Conversion::query()
        ->where('campaign_id', 43)
        ->where('order_code', $row['ocd'])
        ->update([
          'commission_pub' => $comPub,
          'commission_sys' => $comSys,
          'comment' => 'payment 202610',
          'updated_at' => Carbon::now()
        ]);
    }
    dd('done');
  }

  public function tripcomComissionRate($type, $from, $to, $sales)
  {
    $rate = 0;

    switch ($type) {
      case 'Hotels':
        // $rate = 5 / 100;
        $rate = 7 / 100;
        break;

      case 'Trains':
        $rate = 2 / 100;
        break;

      case 'Flights':
        $rate = 0.8 / 100;

        if ($from == 'China' && $to == 'China') {
          $rate = 1;
          $sales = 0.6 * self::USD_RATE;
        }
        break;

      case 'Flight + Hotel':
        $rate = 2.5 / 100;
        break;

      case 'Tours & Tickets':
        $rate = 4 / 100;
        break;

      case 'Airport Transfers':
        $rate = 5 / 100;
        break;

      case 'Car Rentals':
        $rate = 5 / 100;
        break;

      default:
        # code...
        break;
    }

    return $sales * $rate;
  }
}
