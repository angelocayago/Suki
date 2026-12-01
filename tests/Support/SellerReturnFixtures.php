<?php

namespace Tests\Support;

use App\Models\{Address, LogisticsHub, LogisticsProvider, ReturnRefundRequest, ReturnRefundWorkflow, Rider, RiderServiceArea, User};
use App\Services\{ReturnPickupWorkflowService, ReturnRefundWorkflowService};

/** Synthetic Seller-review physical-return fixtures for disposable test databases only. */
trait SellerReturnFixtures
{
    private const RETURN_AREA = ['region_code'=>'0400000000','city_municipality_code'=>'0403426000','barangay_code'=>'0403426005'];

    /** Adds an approved Seller return address, an active destination hub and an eligible pickup Rider. */
    protected function withReturnLogistics(array $f): array
    {
        $f['order']->update(self::RETURN_AREA);
        $address = $f['seller']->pickupAddress;
        $values = ['recipient'=>'Seller contact','line1'=>'34 Return Street','barangay'=>'Seller Barangay','city'=>'Seller City','province'=>'Seller Province','province_code'=>'0403400000'] + self::RETURN_AREA;
        if ($address) $address->update(array_filter($values, fn ($key) => !filled($address->$key), ARRAY_FILTER_USE_KEY));
        else $address = Address::create(['user_id'=>$f['sellerUser']->id,'label'=>'Store pickup','phone'=>'PRIVATE-PHONE','postal_code'=>'5000'] + $values);
        $f['seller']->update(['pickup_address_id'=>$address->id]);
        $provider = LogisticsProvider::findOrFail($f['shipment']->fresh()->logistics_provider_id);
        $providerUser = User::findOrFail($provider->user_id);
        $providerUser->update(['role'=>'logistics','status'=>'active']);
        $hub = LogisticsHub::create(['logistics_provider_id'=>$provider->id,'name'=>'Return hub','region'=>'CALABARZON','province'=>'Laguna','province_code'=>'0403400000','city'=>'Santa Cruz','barangay'=>'Duhat','is_active'=>true] + self::RETURN_AREA);
        $f['shipment']->update(['destination_hub_id'=>$hub->id]);
        $riderUser = User::factory()->create(['role'=>'rider','status'=>'active']);
        $rider = Rider::create(['user_id'=>$riderUser->id,'logistics_provider_id'=>$provider->id,'logistics_hub_id'=>$hub->id,'vehicle_type'=>'motorcycle','plate_no'=>'RET-'.uniqid(),'is_active'=>true,'availability'=>'ONLINE','approved_at'=>now(),'active_assignment_capacity'=>2]);
        RiderServiceArea::create(['rider_id'=>$rider->id,'logistics_provider_id'=>$provider->id,'area_key'=>implode(':', self::RETURN_AREA),'is_active'=>true] + self::RETURN_AREA);
        return ['address'=>$address,'provider'=>$provider,'providerUser'=>$providerUser,'hub'=>$hub,'returnRiderUser'=>$riderUser,'returnRider'=>$rider] + $f;
    }

    /** Mirrors ReturnRefundController::store for direct service submissions. */
    protected function ensureReturnWorkflow(ReturnRefundRequest $r): ReturnRefundRequest
    {
        if ($r->type === 'RETURN') ReturnRefundWorkflow::firstOrCreate(['return_refund_request_id'=>$r->id], ['return_address'=>app(ReturnRefundWorkflowService::class)->returnAddress($r->item)]);
        return $r->fresh();
    }

    /** Assign → accept → pickup → hub → dispatch → deliver → Seller receipt. */
    protected function moveReturnToSeller(array $f, ReturnRefundRequest $r): void
    {
        $pickup = app(ReturnPickupWorkflowService::class);
        $reference = ReturnRefundWorkflow::where('return_refund_request_id', $r->id)->value('return_reference');
        $assignment = $pickup->assign($r, $f['providerUser'], $f['provider'], $f['returnRider']);
        $pickup->respond($assignment, $f['returnRiderUser'], true);
        $pickup->pickup($r, $f['returnRiderUser'], $reference);
        $pickup->receiveAtHub($r, $f['providerUser'], $f['provider'], $f['hub'], $reference);
        $pickup->dispatch($r, $f['providerUser'], $f['provider'], $f['hub']);
        $pickup->deliverToSeller($r, $f['returnRiderUser']);
        app(ReturnRefundWorkflowService::class)->receiveBySeller($r, $f['sellerUser']);
    }
}
