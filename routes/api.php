<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Upload;
use App\Http\Controllers\Postback;
use App\Http\Controllers\api\Common;
use App\Http\Controllers\api\publisher\AuthController;
use App\Http\Controllers\api\publisher\ReportController;
use App\Http\Controllers\links\Main as LinkMain;
use App\Models\CampaignPostback;
use App\Models\Conversion;
use App\Services\ScanConversionsService;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::prefix('uploadOrder')->group(function () {
  Route::post('/upload', [Upload::class, 'upload']);
  Route::post('/update', [Upload::class, 'update']);

  Route::post('/storeAds', [Upload::class, 'storeAds']);
});

Route::post('/uploadImage', [Upload::class, 'uploadImage']);

Route::get('/involve/postback', [Postback::class, 'involve']);
Route::get('/partnerize/postback', [Postback::class, 'partnerize']);
Route::get('/lazada/postback', [Postback::class, 'lazada']);
Route::get('/vexere/postback', [Postback::class, 'vexere']);
Route::get('/postback/scan', [Postback::class, 'scan']);

Route::get('/common/get-urls-by-id', [Common::class, 'getUrlsById']);

Route::post('/v1/token', [AuthController::class, 'getAccessToken']);
Route::get('/v1/conversions', [ReportController::class, 'getConversions']);

Route::get('/test', function () {
  $data = CampaignPostback::where('source', 'partnerize')->where('data', 'like', '%"conversion_type":"11"%')
    ->whereBetween('created_at', ['2026-05-15 00:00:00', '2026-05-20 23:59:59'])->get();
  $orderList = [];
  foreach ($data as $key => $item) {
    $itemObject = $item->data;
    $itemDetail = json_decode($itemObject);
    $orderList[] = $itemDetail->conversion_id;
  }
  // dd($orderList);
  $data = Conversion::whereIn('order_code', $orderList)->get();
  dd($data);
});

Route::get('/tiktok/callback', function (Request $request) {
  $code = $request->query('code');
  $state = $request->query('state');

  dd($code, $state);
});

Route::get('debug-postback', function (Request $request, ScanConversionsService $scan) {
  $id = data_get($request->all(), 'id');
  $scan->scan($id);
});

if (app()->environment('local')) {

    Route::match(
        ['get', 'post'],
        '/test/postback/{status}',
        function (Request $request, int $status) {

            Log::info('Test postback received', [
                'method' => $request->method(),
                'query' => $request->query(),
                'body' => $request->all(),
            ]);

            return response()->json([
                'success' => $status >= 200
                    && $status < 300,
                'message' => 'Test postback response',
            ], $status);
        }
    )->where('status', '200|400|404|429|500|503');
}

Route::get('change-code', function() {
  $start = '2026-11-01 00:00:00';
  $end   = '2026-11-30 23:59:59';

  $duplicates = DB::table('conversions')
      ->select('code', DB::raw('COUNT(*) as cnt'))
      ->whereBetween('order_time', [$start, $end])
      ->where('campaign_id', 75)
      ->whereNull('paid_at')
      ->whereNotNull('code')
      ->where('code', '!=', '')
      ->groupBy('code')
      ->havingRaw('COUNT(*) > 1')
      ->get();

  DB::transaction(function () use ($duplicates, $start, $end) {
      foreach ($duplicates as $key => $dup) {
          $items = Conversion::query()
              ->where('code', $dup->code)
              ->whereBetween('order_time', [$start, $end])
              ->where('campaign_id', 75)
              ->whereNull('paid_at')
              ->orderBy('id')
              ->get();

          // Bỏ qua bản ghi đầu tiên (giữ nguyên code gốc), chỉ đổi các bản ghi trùng sau
          foreach ($items->skip(1) as $subKey => $item) {
              $item->code = sha1(time() + $key + ($subKey * 10 + rand(0, 10000)));
              $item->save();
          }
      }
  });

  dd('check!!');
});

if (app()->environment('local')) {

    Route::match(
        ['get', 'post'],
        '/test/postback/retry-after',
        function () {
            return response()->json([
                'success' => false,
                'message' => 'Too many requests',
            ], 429)->header('Retry-After', '300');
        }
    );

}