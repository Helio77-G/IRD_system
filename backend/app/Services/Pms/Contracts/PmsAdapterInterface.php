<?php

namespace App\Services\Pms\Contracts;

use App\Models\PmsFolioLog;
use App\Models\RoomOrder;

interface PmsAdapterInterface
{
    /**
     * Post a room charge to the external Hotel PMS folio.
     *
     * @return array{success: bool, http_status: int, transaction_id: ?string, folio_number: ?string, payload: array, error: ?string}
     */
    public function postCharge(RoomOrder $order, PmsFolioLog $log): array;
}
