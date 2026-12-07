<?php

namespace Summer\LaravelMessageNotify\Channel;

use Psr\Http\Message\ResponseInterface;
use Summer\LaravelMessageNotify\RateLimit\ChannelRateLimiter;
use Summer\MessageNotify\Channel\AbstractChannel;
use Summer\MessageNotify\Message\AbstractMessage;

class RateLimitedChannel extends AbstractChannel
{
    /**
     * @var \Summer\MessageNotify\Channel\AbstractChannel
     */
    protected $inner;

    /**
     * @var \Summer\LaravelMessageNotify\RateLimit\ChannelRateLimiter
     */
    protected $limiter;

    /**
     * @var string
     */
    protected $key;

    /**
     * @var int
     */
    protected $maxAttempts;

    /**
     * @var int
     */
    protected $decaySeconds;

    public function __construct(
        AbstractChannel $inner,
        array $config,
        ChannelRateLimiter $limiter,
        string $channelName,
        int $maxAttempts,
        int $decaySeconds
    ) {
        parent::__construct($config);

        $this->inner = $inner;
        $this->limiter = $limiter;
        $this->key = 'message_notify:' . $channelName;
        $this->maxAttempts = $maxAttempts;
        $this->decaySeconds = $decaySeconds;
    }

    public function send(AbstractMessage $message): void
    {
        if (! $this->limiter->allow($this->key, $this->maxAttempts, $this->decaySeconds)) {
            return; // 超限: 丢弃(日志已由 limiter 记录)
        }

        $this->inner->send($message);
    }

    public function notify(AbstractMessage $message): ResponseInterface
    {
        return $this->inner->notify($message);
    }

    public function handleResponse(ResponseInterface $response): void
    {
        $this->inner->handleResponse($response);
    }
}
