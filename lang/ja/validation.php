<?php

return [
    'required' => ':attribute は必須です。',
    'string' => ':attribute は文字列で入力してください。',
    'email' => ':attribute は有効なメールアドレスを入力してください。',
    'unique' => ':attribute はすでに使用されています。',
    'confirmed' => ':attribute の確認が一致しません。',
    'current_password' => 'パスワードが正しくありません。',
    'array' => ':attribute は配列で入力してください。',
    'integer' => ':attribute は整数で入力してください。',
    'numeric' => ':attribute は数値で入力してください。',
    'boolean' => ':attribute は true または false で入力してください。',
    'in' => '選択された :attribute は無効です。',
    'exists' => '選択された :attribute は無効です。',
    'max' => [
        'array' => ':attribute は :max 個以下にしてください。',
        'file' => ':attribute は :max キロバイト以下にしてください。',
        'numeric' => ':attribute は :max 以下にしてください。',
        'string' => ':attribute は :max 文字以下にしてください。',
    ],
    'min' => [
        'array' => ':attribute は :min 個以上にしてください。',
        'file' => ':attribute は :min キロバイト以上にしてください。',
        'numeric' => ':attribute は :min 以上にしてください。',
        'string' => ':attribute は :min 文字以上にしてください。',
    ],
    'password' => [
        'letters' => ':attribute には少なくとも1文字の英字を含めてください。',
        'mixed' => ':attribute には大文字と小文字の両方を含めてください。',
        'numbers' => ':attribute には少なくとも1つの数字を含めてください。',
        'symbols' => ':attribute には少なくとも1つの記号を含めてください。',
        'uncompromised' => ':attribute はデータ漏洩で確認されています。別の :attribute を選んでください。',
    ],
    'attributes' => [
        'name' => '名前',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
        'current_password' => '現在のパスワード',
        'password_confirmation' => 'パスワード（確認）',
        'locale' => '言語',
    ],
];
