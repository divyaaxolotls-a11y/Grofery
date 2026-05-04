<?php

namespace App\Http\Resources\User;

use App\Http\Resources\DeliveryZoneResource;
use App\Models\DeliveryTimeSlot; // 1. Use the correct existing model
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cart = $this['cart'] ?? $this;
        //  $timeSlots = TimeSlot::where('status', 'active')->get()->map(function ($slot) {
        //     return [
        //         'id' => $slot->id,
        //         'name' => $slot->name,
        //         'from' => date('h:i A', strtotime($slot->from)), // e.g. 09:00 AM
        //         'to' => date('h:i A', strtotime($slot->to)),     // e.g. 12:00 PM
        //     ];
        // });
        
      $timeSlots = DeliveryTimeSlot::where('is_active', 1)->get()->map(function ($slot) {
            return [
                'id' => $slot->id,
                'name' => $slot->title, // Database column is 'title'
                'from' => date('h:i A', strtotime($slot->start_time)), // Database column is 'start_time'
                'to' => date('h:i A', strtotime($slot->end_time)),     // Database column is 'end_time'
            ];
        });
        
        return [
            'id' => $cart->id,
            'uuid' => $cart->uuid,
            'user_id' => $cart->user_id,
            'items_count' => $cart->items->count(),
            'total_quantity' => $cart->items->sum('quantity'),
            'time_slots' => $timeSlots,
            'items' => CartItemResource::collection($cart->items),
            'payment_summary' => $this->when(isset($cart->payment_summary), function() use ($cart) {
                return new PaymentSummaryResource($cart->payment_summary);
            }),
            'removed_items' => $this['removed_items'] ?? [],
            'removed_count' => $this['removed_count'],
            'delivery_zone' =>  $this['delivery_zone'],
            'created_at' => $cart->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $cart->updated_at?->format('Y-m-d H:i:s')
        ];
    }
}
