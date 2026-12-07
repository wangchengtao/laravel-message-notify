<?php

namespace Summer\LaravelMessageNotify;

use Closure;
use Summer\MessageNotify\Channel\AbstractChannel;
use Summer\MessageNotify\Message\AbstractMessage;
use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;
use Illuminate\Cache\RateLimiter;
use Summer\LaravelMessageNotify\Channel\RateLimitedChannel;
use Summer\LaravelMessageNotify\RateLimit\ChannelRateLimiter;

class MessageNotifyManager
{
    /**
     * @var \Illuminate\Contracts\Foundation\Application
     */
    protected $app;

    /**
     * @var array<string, AbstractChannel>
     */
    protected $channels;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function channel(string $name = null): AbstractChannel
    {
        $name = $name ?? $this->getDefaultChannel();

        return $this->channels[$name] = $this->channels[$name] ?? $this->resolve($name);
    }

    protected function getDefaultChannel(): string
    {
        return $this->app['config']['message.default'];
    }

    protected function resolve(string $name): AbstractChannel
    {
        $config = $this->getConfig($name);

        $channel = new $config['driver']($config);

        return $this->channels[$name] = $this->wrapWithRateLimiter($name, $channel, $config);
    }

    /**
     * 按配置决定是否用限流装饰器包裹通道; 不限流时原样返回。
     */
    protected function wrapWithRateLimiter(string $name, AbstractChannel $channel, array $config): AbstractChannel
    {
        $rateLimit = $this->resolveRateLimit($config);

        if ($rateLimit === null) {
            return $channel;
        }

        $limiter = new ChannelRateLimiter(
            $this->app->make(RateLimiter::class),
            $this->app->make('log')
        );

        return new RateLimitedChannel(
            $channel,
            $config,
            $limiter,
            $name,
            $rateLimit['max_attempts'],
            $rateLimit['decay_seconds']
        );
    }

    /**
     * 计算某通道生效的限流参数; 返回 null 表示该通道不限流。
     * rate_limit 恒为数组, 全局默认与每通道覆盖合并, enabled 控制开关。
     *
     * @return array|null
     */
    protected function resolveRateLimit(array $config): ?array
    {
        $defaults = [
            'enabled'       => true,
            'max_attempts'  => 5,
            'decay_seconds' => 60,
        ];

        $global = $this->app['config']->get('message.rate_limit', []);
        if (! is_array($global)) {
            $global = [];
        }

        $channel = isset($config['rate_limit']) && is_array($config['rate_limit'])
            ? $config['rate_limit']
            : [];

        $merged = array_merge($defaults, $global, $channel);

        if (empty($merged['enabled'])) {
            return null;
        }

        return [
            'max_attempts'  => (int) $merged['max_attempts'],
            'decay_seconds' => (int) $merged['decay_seconds'],
        ];
    }

    protected function getConfig(string $name): array
    {
        if ($this->app['config']->has("message.channels.$name")) {
            return $this->app['config']["message.channels.$name"];
        }

        throw new InvalidArgumentException("Channel [$name] is not defined.");
    }

    public function send(AbstractMessage $message): void
    {
         $this->channel()->send($message);
    }

    public function extend(string $name, Closure $callback): void
    {
        $this->channels[$name] = $callback($this->app, $this->getConfig($name));
    }
}