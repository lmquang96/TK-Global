<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;


class Common extends Controller
{
  public function getUrlsById(Request $request)
  {
    $id = $request->affId ?? null;
    $token = $request->token ?? null;

    if (!$this->verifyToken($token)) {
      return response([
        'status' => 'faild',
        'response' => []
      ], 400);
    }

    $urls = [];
    switch ($id) {
      case 'TK20250001':
        $urls = [
          'https://shopee.vn/',
          'https://tiki.vn/'
        ];
        $flyBanner = [
          'https://tkglobal.asia/assets/img/icons/fly/shopee-van-deal-5k.png',
          'https://tkglobal.asia/assets/img/icons/fly/tiktokshop-4k.png'
        ];
        break;
      case 'TK20250026':
        $shopeeUrl = [
          'https://track.tkglobal.asia/d?oid=10&aid=TK20250026',
        ];
        $tiktokUrls = ['https://track.tkglobal.asia/d?oid=75&aid=TK20250026'];
        $urls[] = $shopeeUrl[rand(0, count($shopeeUrl) - 1)];
        $urls[] = $tiktokUrls[0];
        $flyBanner = ['https://static.masothue.com/images/san-deal.png'];
        $mBanner = [];
        break;
      default:
        # code...
        break;
    }
    return response([
      'status' => 'success',
      'response' => [
        'urls' => $urls,
        'flyBanner' => $flyBanner
      ]
    ], 200);
  }

  public function flyIcon()
  {
    return view('content.common.flyicon');
  }

  private function verifyToken($token)
  {
    if (!$token) {
      return false;
    }

    if ($token != env('COMMON_TOKEN')) {
      return false;
    }

    return true;
  }
}
