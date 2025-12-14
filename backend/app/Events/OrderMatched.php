<?php

namespace App\Events;

use App\Models\Trade;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderMatched implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $tradeId,
        public int $buyerId,
        public int $sellerId
    ) {}

    public function broadcastOn(): array
    {
        // Deliver to both parties, privately.
        return [
            new PrivateChannel("user.{$this->buyerId}"),
            new PrivateChannel("user.{$this->sellerId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'OrderMatched';
    }

    public function broadcastWith(): array
    {
        /**
         * Keep payload small.
         * A real exchange UI would refetch authoritative state from the API anyway.
         */
        return ['trade' => Trade::findOrFail($this->tradeId)];
    }
}
