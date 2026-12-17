## 消息通知组件

## 功能
* 支持多种通道(钉钉群机器人 飞书群机器人)
* 支持扩展自定义通道
* 支持按通道开关, 关闭后不发送消息

## 环境要求
* php >= 7.4
* laravel >= 6.0

## 安装
```bash
composer require wangchengtao/laravel-message-notify
```

## 配置
1. 创建配置文件:
```shell
php artisan vendor:publish --provider="Summer\LaravelMessageNotify\MessageNotifyServiceProvider"
```
2. 修改 `config/message.php` 中对应的参数即可

## 使用
```php
use Summer\MessageNotify\Message\Dingtalk\DingtalkMarkdown;
use Summer\LaravelMessageNotify\Notify;

// 文本格式
$text = new DingtalkText();
$text->setTitle('测试');
$text->setContent('异常测试');
$text->setAt([
    '187*****897',
]);

Notify::send($text);

// markdown 格式
$markdown = new DingtalkMarkdown();
$markdown->setTitle('Markdown消息标题');
$markdown->setContent("#### 这是Markdown消息内容 \n ![图片](https://example.com/image.png)");
$markdown->atAll();

Notify::send($markdown);
```

## 通道开关

每个通道可单独开关, 默认开启。关闭后不会调用钉钉/飞书等平台接口, 消息被**静默丢弃**(不抛异常、不记日志), 且不占用限流额度。

```php
'channels' => [
    'dingtalk' => [
        'driver' => Summer\MessageNotify\Channel\Dingtalk::class,
        'enable' => env('DINGTALK_ENABLE', true),   // false 时该通道不发送
        // ...
    ],
    'feishu' => [
        'driver' => Summer\MessageNotify\Channel\Feishu::class,
        'enable' => env('FEISHU_ENABLE', true),
        // ...
    ],
],
```

> 开关由核心库 `AbstractChannel::send()` 在发送前统一判断, 因此 `Notify::send()` 和 `Notify::channel('dingtalk')->send()` 两种调用方式都会被拦住。
>
> 自定义通道继承 `AbstractChannel` 后覆写 `isEnabled()` 即可获得同样能力(基类默认返回 `true`)。
>
> 注意: `notify()` 直接返回平台原始响应, 不受开关约束; 需要开关生效请走 `send()`。

## 限流(Rate Limiting)

为防止触发第三方平台的调用频率限制(如钉钉 ~20 条/分、飞书 ~100 条/分),组件默认对每个通道进行发送频率限制。超过阈值的消息会被**丢弃并记录 warning 日志**,不会阻塞或抛异常。

全局默认配置(`config/message.php`):
```php
'rate_limit' => [
    'enabled'       => env('NOTIFY_RATE_LIMIT_ENABLED', true),
    'max_attempts'  => env('NOTIFY_RATE_LIMIT_MAX', 5),      // 窗口内最多发送条数
    'decay_seconds' => env('NOTIFY_RATE_LIMIT_DECAY', 60),   // 窗口时长(秒)
],
```

按通道覆盖(`rate_limit` 恒为数组,与全局默认合并):
```php
'channels' => [
    'dingtalk' => [
        // ...
        'rate_limit' => ['max_attempts' => 20],   // 该通道 20 条/分
    ],
    'feishu' => [
        // ...
        'rate_limit' => ['enabled' => false],     // 关闭该通道限流
    ],
],
```

> 计数状态存储在应用默认缓存中(生产建议用 redis 等共享驱动),以便多服务器部署时限流全局生效。

## 效果图
![效果图](assets/text.png)
![效果图](assets/markdown.png)

## 自定义通道
* 所有自定义通道继承自 `AbstractChannel`
* 所有自定义消息继承自 `AbstractMessage`

```php
use Summer\MessageNotify\Channel\AbstractChannel;
use Summer\MessageNotify\Message\AbstractMessage;
use Summer\LaravelMessageNotify\Notify;

class CustomChannel extends AbstractChannel
{
    public function handleResponse(ResponseInterface $response): void
    {
        // TODO: Implement getBody() method.
    }
    
    public function send(string $content): ResponseInterface
    {
        // TODO: Implement getBody() method.
    }
}

class CustomMessage extends AbstractMessage
{
    public function getBody() : array
    {
        // TODO: Implement getBody() method.
    }
}

```
在 `config/message.php` 中添加相应配置
```php
return [
    'default' => env('NOTIFY_DEFAULT_CHANNEL', 'dingtalk'),
    'channels' => [
        // 已省略其它配置
        'custom' => [
            'driver' => CustomChannel::class,
            //
        ],
    ],
];

```

发送消息
```php
$message = new CustomMessage();
$message->setTitle('自定义标题');
$message->setContent('自定义消息');

Notify::channel('custom')->send($message);
```