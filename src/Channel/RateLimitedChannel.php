<?php

namespace Summer\LaravelMessageNotify\Channel;

use Psr\Http\Message\ResponseInterface;
use Summer\LaravelMessageNotify\RateLimit\ChannelRateLimiter;
use Summer\MessageNotify\Channel\AbstractChannel;
use Summer\MessageNotify\Message\AbstractMessage;

class RateLimitedChannel extends AbstractChannel
{
    protected AbstractChannel $inner;

    protected ChannelRateLimiter $limiter;

    protected string $key;

    protected int $maxAttempts;

    protected int $decaySeconds;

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

    /**
     * 通道开关由被装饰的真实通道决定, 装饰器不得自行返回默认值。
     */
    public function isEnabled(): bool
    {
        return $this->inner->isEnabled();
    }

    public function send(AbstractMessage $message): void
    {
        if (! $this->isEnabled()) {
            return; // 通道已关闭: 不计数、不发送
        }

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
