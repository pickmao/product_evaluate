<?php

return [
    'auth' => [
        'failed' => '用户名或密码错误。',
        'password' => '密码错误。',
        'throttle' => '尝试登录次数过多，请在 :seconds 秒后再试。',
    ],

    // 覆盖登录相关
    'login' => '登录',
    'logout' => '退出登录',
    'register' => '注册',

    // 覆盖表单标签
    'email' => '用户名',  // 重要：这里改为"用户名"
    'password' => '密码',
    'remember_me' => '记住我',
    'forgot_password' => '忘记密码？',

    // 覆盖注册相关
    'name' => '姓名',
    'confirm_password' => '确认密码',
    'already_registered' => '已有账号？',

    // 覆盖密码重置
    'reset_password' => '重置密码',
    'send_password_reset_link' => '发送重置链接',
];
