<?php

namespace Summer\LaravelMessageNotify\RateLimit;

use Illuminate\Cache\RateLimiter;
use Psr\Log\LoggerInterface;

class ChannelRateLimiter
{
    /**
     * @var \Illuminate\Cache\RateLimiter
     */
    protected $limiter;

    /**
     * @var \Psr\Log\LoggerInterface|null
     */
    protected $logger;

    public function __construct(RateLimiter $limiter, ?LoggerInterface $logger = null)
    {
        $this->limiter = $limiter;
        $this->logger = $logger;
    }

    /**
     * 判断指定 key 是否放行。
     * 放行则计数一次并返回 true; 超限则记录 warning 日志并返回 false(不计数)。
     */
    public function allow(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            if ($this->logger !== null) {
                $this->logger->warning('消息通知触发限流, 消息已丢弃', [
                    'key'           => $key,
                    'max_attempts'  => $maxAttempts,
                    'decay_seconds' => $decaySeconds,
                    'retry_after'   => $this->limiter->availableIn($key),
                ]);
            }

            return false;
        }

        $this->limiter->hit($key, $decaySeconds);

        return true;
    }
}
