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
      case 'TK20250052':
        $shopeeBaseUrl = 'https://track.tkglobal.asia/d?oid=10&aid=TK20250052';
        // $shopeeUrls = [
        //   $shopeeBaseUrl.'&url=https%3A%2F%2Fshopee.vn%2Fproduct%2F796123153%2F22989632674',
        //   $shopeeBaseUrl.'&url=https%3A%2F%2Fshopee.vn%2Fproduct%2F89827191%2F28776734229',
        //   $shopeeBaseUrl.'&url=https%3A%2F%2Fshopee.vn%2Fproduct%2F1604253006%2F48804118731',
        //   $shopeeBaseUrl.'&url=https%3A%2F%2Fshopee.vn%2Fproduct%2F1146758195%2F28100658350',
        //   $shopeeBaseUrl.'&url=https%3A%2F%2Fshopee.vn%2Fproduct%2F1627471749%2F40229305578',
        //   $shopeeBaseUrl.'&url=https%3A%2F%2Fshopee.vn%2Fproduct%2F938402459%2F28818204493',
        // ];
        $shopeeUrls = [
          'https://s.shopee.vn/1159H5BVKQ',
          'https://s.shopee.vn/1159H5BVKQ',
          'https://s.shopee.vn/1159H5BVKQ',
          'https://s.shopee.vn/1159H5BVKQ',
          'https://s.shopee.vn/1159H5BVKQ',
          'https://s.shopee.vn/1159H5BVKQ'
        ];
        $tiktokUrls = ['https://track.tkglobal.asia/d?oid=75&aid=TK20250052'];
        foreach ($shopeeUrls as $key => $shopeeUrl) {
          $urls[] = $shopeeUrl;
          // if ($key % 2 == 0) {
          //   $urls[] = $tiktokUrls[0];
          // }
          $urls[] = $tiktokUrls[0];
        }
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
