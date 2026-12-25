<?php

namespace App\Core\Domain\Contracts\Payment;

use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

interface PaymentChannelServiceResolverInterface
{
    /** @return list<array{key:string,label:string,gateway:string}> */
    public function catalog(): array;

    /** @return array{payment_library_key:?string,is_linked:bool,is_executable:bool,link_status:string} */
    public function describeChannel(MPaymentChannel $channel): array;

    public function forChannel(MPaymentChannel $channel): PaymentChannelServiceInterface;
}
