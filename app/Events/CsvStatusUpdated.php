<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CsvStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $batchId;
    public string|array|null $filename;
    public string $status;
    public ?string $message;
    protected string $channelName;
    protected string $eventName;

    /**
     * Unified CSV status update event
     *
     * @param string $batchId
     * @param string $status
     * @param string|array|null $filename
     * @param string|null $message
     * @param string $channelName
     * @param string $eventName
     */
    public function __construct(
        string $batchId,
        string $status,
        string|array|null $filename = null,
        ?string $message = null,
        string $channelName = 'csv-processing',
        string $eventName = 'status-updated'
    ) {
        $this->batchId = $batchId;
        $this->status = strtolower($status);
        $this->filename = $filename;
        $this->message = $message;
        $this->channelName = $channelName;
        $this->eventName = $eventName;
    }

    public function broadcastOn(): Channel
    {
        return new Channel($this->channelName);
    }

    public function broadcastAs(): string
    {
        return $this->eventName;
    }

    public function broadcastWith(): array
    {
        return [
            'batchId'  => $this->batchId,
            'filename' => $this->filename,
            'status'   => $this->status,
            'message'  => $this->message,
        ];
    }
}
