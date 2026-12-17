<?php

return [
    'default' => env('NOTIFY_DEFAULT_CHANNEL', 'dingtalk'),

    /*
     * 全局限流默认配置
     * 超过阈值的消息将被丢弃并记录 warning 日志, 不阻塞、不抛异常。
     * 各通道可在自己的 rate_limit 中覆盖以下任意字段, 或用 ['enabled' => false] 关闭。
     */
    'rate_limit' => [
        'enabled'       => env('NOTIFY_RATE_LIMIT_ENABLED', true),
        'max_attempts'  => env('NOTIFY_RATE_LIMIT_MAX', 5),
        'decay_seconds' => env('NOTIFY_RATE_LIMIT_DECAY', 60),
    ],

    'channels' => [
        'dingtalk' => [
            'driver' => Summer\MessageNotify\Channel\Dingtalk::class,

            /*
             * 通道开关, 默认开启
             * 关闭后不会调用钉钉接口发送消息(静默丢弃, 不抛异常、不记日志)
             */
            'enable' => env('DINGTALK_ENABLE', true),

            /*
             * 自定义机器人调用接口的凭证
             * 自定义机器人安装后webhook地址中的access_token值。详情参考获取自定义机器人 Webhook 地址。
             */
            'access_token' => env('DINGTALK_ACCESS_TOKEN', 'your access token'),

            /*
             * 安全设置
             * 添加机器人时选择的安全设置类型, 支持自定义关键词(keyword) 和 加签(sign)
             */
            'auth_type' => env('DINGTALK_AUTH_TYPE', 'keyword'),

            /*
             * When the auth type is keyword, this refers to the keyword added to the bot.
             */
            'keyword' => env('DINGTALK_KEYWORD', 'your keyword'),

            /*
             * When the auth type is sign, this refers to the secret adding the bot.
             */
            'secret' => env('DINGTALK_SECRET', 'your secret'),

            /*
             * 被@的群成员手机号
             */
            'at' => explode(',', env('DINGTALK_AT', '')),

            /*
             * 限流(可选, 与全局默认合并)
             * 'rate_limit' => ['max_attempts' => 20],   // 该通道 20 条/分
             * 'rate_limit' => ['enabled' => false],     // 关闭该通道限流
             */
        ],
        'feishu' => [
            'driver' => Summer\MessageNotify\Channel\Feishu::class,

            /*
             * 通道开关, 默认开启
             * 关闭后不会调用飞书接口发送消息(静默丢弃, 不抛异常、不记日志)
             */
            'enable' => env('FEISHU_ENABLE', true),

            'access_token' => env('FEISHU_ACCESS_TOKEN', 'your access token'),
            'auth_type' => env('FEISHU_KEYWORD', 'keyword'),
            'keyword' => env('FEISHU_KEYWORD', 'your keyword'),
            'secret' => env('FEISHU_SECRET', 'your secret'),
        ],
        'wechat' => [
            // 'driver' => Summer\MessageNotify\Channel\Wechat::class,
            'enable' => env('WECHAT_ENABLE', true),
            'access_token' => env('WECHAT_ACCESS_TOKEN', 'your access token'),
        ],
    ],
];
