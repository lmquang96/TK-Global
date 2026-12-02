<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'conversion_id' => $this->code,
            'click_id' => $this->click->code,
            'order_code' => $this->order_code,
            'order_time' => $this->order_time,
            'price' => $this->unit_price,
            'quantity' => $this->quantity,
            'commission' => $this->commission_pub,
            'status' => $this->status,
            'product_code' => $this->product_code,
            'product_name' => $this->product_name,
            'confirmed_at' => $this->confirmed_at,
            'paid_at' => $this->paid_at,
            'campaign_id' => $this->campaign_id,
            'sub1' => $this->click->linkHistory->sub1 ?? null,
            'sub2' => $this->click->linkHistory->sub2 ?? null,
            'sub3' => $this->click->linkHistory->sub3 ?? null,
            'sub4' => $this->click->linkHistory->sub4 ?? null,
        ];
    }
}
